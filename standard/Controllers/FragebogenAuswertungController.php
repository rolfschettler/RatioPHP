<?php
/**
 * standard/Controllers/FragebogenAuswertungController.php
 *
 * Fragebogen-Auswertung -- Mitarbeiterportal. Zeigt fuer eine Kartei
 * (FORM_KARTEI), wie die ausgestellten Frageboegen (FORM_KARTEI_HISTORY)
 * beantwortet wurden: je Feld (FORM_PAT_PROPERTY) die Verteilung der
 * Antworten (FORM_KARTEI_CONTENT).
 *
 *   index()  Seite, nur GET
 *
 * Parameter (GET):
 *   kartei  id der Kartei -- nur vorhandene Karteien gelten
 *   tag     YYYY-MM-DD -- nur Tage, an denen Boegen dieser Kartei ausgestellt
 *           wurden; sonst "Alle Daten". Die Uhrzeit von DATUM zaehlt nicht.
 *   umfang  'abgeschlossen' = nur Boegen mit RECEIVED, sonst alle mit Antworten
 *
 * Datenquellen:
 *   Karteien und Felder  /fragebogen/getkartei, /fragebogen/getpropertiesforkartei
 *   Boegen und Antworten /select (LocalOnly) -- dafuer gibt es keinen
 *                        /fragebogen-Endpunkt.
 *
 * Werteformate in FORM_KARTEI_CONTENT.CONTENT (DataModulPublicClass.pas):
 *   TXT Text, NUM Zahl mit Punkt, DAT YYYY-MM-DD, CHK '1'/'0',
 *   RDO/SEL genau eine Option, MUL Optionen kommagetrennt.
 *
 * Datenbank laeuft in SQL-Dialekt 1: DATE ist dort ein Zeitstempel, ein
 * CAST(.. AS DATE) schneidet die Uhrzeit NICHT ab. Der Tagesfilter ist
 * deshalb ein Bereich [Tag 00:00, Folgetag 00:00).
 */

namespace Standard\Controllers;

use Core\BaseController;
use Core\Fehler;
use Core\Portal;

class FragebogenAuswertungController extends BaseController
{
    /** Portal des Moduls -- bestimmt Layout, Navigation und Routen-Praefix. */
    private const PORTAL = 'mitarbeiter';

    /** Pfad des Moduls unterhalb des Portal-Praefix (auch fuer den Link aus der Kartei-Konfiguration). */
    public const MODUL = '/fragebogen-auswertung';

    /** Wert von ?umfang= fuer "nur abgeschlossene Boegen". */
    private const UMFANG_ABGESCHLOSSEN = 'abgeschlossen';

    /** Ausgestellte Boegen einer Kartei, mit Anzahl gespeicherter Antworten. */
    private const SQL_BOEGEN =
        'SELECT h.id, h.datum, h.received,'
        . ' (SELECT COUNT(*) FROM FORM_KARTEI_CONTENT c WHERE c.kartei_history_id = h.id) AS antworten'
        . ' FROM FORM_KARTEI_HISTORY h'
        . ' WHERE h.kartei_id = :kartei';

    /** Antworten einer Kartei -- Bedingungen fuer Tag und Umfang haengt ladeAntworten() an. */
    private const SQL_ANTWORTEN =
        'SELECT c.kartei_history_id, c.kartei_property_id, c.content'
        . ' FROM FORM_KARTEI_CONTENT c'
        . ' JOIN FORM_KARTEI_HISTORY h ON h.id = c.kartei_history_id'
        . ' WHERE h.kartei_id = :kartei';

    /**
     * GET /mitarbeiter/fragebogen-auswertung
     */
    public function index(): void
    {
        $karteien = $this->ladeKarteien();
        $karteiId = (int)($_GET['kartei'] ?? 0);
        $umfang   = ($_GET['umfang'] ?? '') === self::UMFANG_ABGESCHLOSSEN ? self::UMFANG_ABGESCHLOSSEN : '';

        // Nur eine tatsaechlich vorhandene Kartei gilt als ausgewaehlt
        $gewaehlt = null;
        foreach ($karteien as $k) {
            if ((int)$k['id'] === $karteiId) {
                $gewaehlt = $k;
                break;
            }
        }

        $daten = [
            'gewaehlt'  => $gewaehlt,
            'tage'      => [],
            'tag'       => '',
            'umfang'    => $umfang,
            'zahlen'    => null,
            'gruppen'   => [],
            'fehler'    => false,
        ];

        if ($gewaehlt !== null) {
            $daten = $this->auswerten((int)$gewaehlt['id'], (string)($_GET['tag'] ?? ''), $umfang) + $daten;
        }

        $this->render('fragebogen-auswertung/index', $daten + [
            'page_title'  => 'Fragebogen-Auswertung',
            'portal'      => self::PORTAL,
            'page_header' => $this->buildKopf($gewaehlt),
            'toolbar'     => $this->buildToolbar($karteien, $daten),
            'proptypen'   => KarteiKonfigurationController::PROPTYPEN,
            'ohneBereich' => KarteiKonfigurationController::OHNE_BEREICH,
            'konfig_url'  => Portal::praefix(self::PORTAL) . KarteiKonfigurationController::MODUL,
        ]);
    }

    // ------------------------------------------------------------------
    // Auswertung
    // ------------------------------------------------------------------

    /**
     * Laedt Boegen, Felder und Antworten der Kartei und berechnet je Feld
     * die Verteilung. Bei einem Ladefehler ist er bereits gemeldet, dann
     * 'fehler' => true.
     *
     * @return array{tage:array, tag:string, zahlen:?array, gruppen:array, fehler:bool}
     */
    private function auswerten(int $karteiId, string $tagWunsch, string $umfang): array
    {
        $boegen = $this->ladeBoegen($karteiId);
        $felder = $boegen !== null ? $this->ladeFelder($karteiId) : null;
        if ($boegen === null || $felder === null) {
            return ['fehler' => true];
        }

        // Tage mit ausgestellten Boegen, neueste zuerst: 'YYYY-MM-DD' => Anzahl
        $tage = [];
        foreach ($boegen as $b) {
            $t = substr((string)($b['datum'] ?? ''), 0, 10);
            if ($t !== '') {
                $tage[$t] = ($tage[$t] ?? 0) + 1;
            }
        }
        krsort($tage);

        // Whitelist: nur ein Tag aus der Liste, sonst alle Daten
        $tag = isset($tage[$tagWunsch]) ? $tagWunsch : '';

        // Boegen im gewaehlten Zeitraum -- Zaehler fuer den Kopf
        $imZeitraum = array_filter(
            $boegen,
            static fn($b) => $tag === '' || substr((string)($b['datum'] ?? ''), 0, 10) === $tag
        );
        $zahlen = [
            'ausgestellt'   => count($imZeitraum),
            'beantwortet'   => count(array_filter($imZeitraum, static fn($b) => (int)($b['antworten'] ?? 0) > 0)),
            'abgeschlossen' => count(array_filter($imZeitraum, static fn($b) => ($b['received'] ?? null) !== null)),
        ];
        // Grundgesamtheit N: die Boegen, die in die Auswertung eingehen
        $zahlen['basis'] = $umfang === self::UMFANG_ABGESCHLOSSEN ? $zahlen['abgeschlossen'] : $zahlen['beantwortet'];

        $antworten = $zahlen['basis'] > 0 ? $this->ladeAntworten($karteiId, $tag, $umfang) : [];
        if ($antworten === null) {
            return ['tage' => $tage, 'tag' => $tag, 'zahlen' => $zahlen, 'fehler' => true];
        }

        // Werte je Feld
        $werteJeFeld = [];
        foreach ($antworten as $a) {
            $wert = trim((string)($a['content'] ?? ''));
            if ($wert !== '') {
                $werteJeFeld[(int)$a['kartei_property_id']][] = $wert;
            }
        }

        $gruppen = KarteiKonfigurationController::gruppiere($felder);
        foreach ($gruppen as &$g) {
            foreach ($g['felder'] as &$f) {
                $f['auswertung'] = $this->verteilung($f, $werteJeFeld[(int)$f['id']] ?? []);
            }
            unset($f);
        }
        unset($g);

        return ['tage' => $tage, 'tag' => $tag, 'zahlen' => $zahlen, 'gruppen' => $gruppen, 'fehler' => false];
    }

    /**
     * Verteilung der Antworten eines Feldes.
     *
     * @param array    $feld  Zeile aus getpropertiesforkartei
     * @param string[] $werte gespeicherte Werte, je Bogen einer, nicht leer
     * @return array{
     *   n:int,                   Anzahl Boegen mit Antwort -- Basis der Prozente
     *   zeilen:array,            [label, anzahl, fremd] -- je Balken
     *   kennzahlen:array,        [label, wert] -- NUM und DAT
     *   mehrfach:bool,           MUL: Summe kann ueber 100 % liegen
     *   liste:bool               TXT: Zeilen als aufklappbare Liste
     * }
     */
    private function verteilung(array $feld, array $werte): array
    {
        $proptyp = strtoupper(trim((string)($feld['proptyp'] ?? '')));
        $ergebnis = ['n' => count($werte), 'zeilen' => [], 'kennzahlen' => [], 'mehrfach' => false, 'liste' => false];

        switch ($proptyp) {
            case 'CHK':
                $zaehler = array_count_values($werte);
                $ergebnis['zeilen'] = [
                    ['label' => 'Ja',   'anzahl' => $zaehler['1'] ?? 0, 'fremd' => false],
                    ['label' => 'Nein', 'anzahl' => $zaehler['0'] ?? 0, 'fremd' => false],
                ];
                break;

            case 'RDO':
            case 'SEL':
                $ergebnis['zeilen'] = $this->optionsZeilen($feld, $werte);
                break;

            case 'MUL':
                $einzeln = [];
                foreach ($werte as $w) {
                    foreach (explode(',', $w) as $teil) {
                        if (trim($teil) !== '') {
                            $einzeln[] = trim($teil);
                        }
                    }
                }
                $ergebnis['zeilen']   = $this->optionsZeilen($feld, $einzeln);
                $ergebnis['mehrfach'] = true;
                break;

            case 'NUM':
                $zahlen = array_map('floatval', array_filter($werte, 'is_numeric'));
                sort($zahlen);
                if ($zahlen !== []) {
                    $anzahl = count($zahlen);
                    $mitte  = intdiv($anzahl, 2);
                    $median = $anzahl % 2 === 1 ? $zahlen[$mitte] : ($zahlen[$mitte - 1] + $zahlen[$mitte]) / 2;
                    $ergebnis['kennzahlen'] = [
                        ['label' => 'Minimum',    'wert' => $this->zahl($zahlen[0])],
                        ['label' => 'Maximum',    'wert' => $this->zahl($zahlen[$anzahl - 1])],
                        ['label' => 'Mittelwert', 'wert' => $this->zahl(array_sum($zahlen) / $anzahl)],
                        ['label' => 'Median',     'wert' => $this->zahl($median)],
                    ];
                }
                $ergebnis['zeilen'] = $this->haeufigkeiten($werte, static fn($a, $b) => (float)$a <=> (float)$b, fn($w) => $this->zahlText($w));
                break;

            case 'DAT':
                $daten = array_values(array_filter($werte, static fn($w) => preg_match('/^\d{4}-\d{2}-\d{2}$/', $w) === 1));
                sort($daten);
                if ($daten !== []) {
                    $ergebnis['kennzahlen'] = [
                        ['label' => 'Frühestes', 'wert' => $this->datum($daten[0])],
                        ['label' => 'Spätestes', 'wert' => $this->datum($daten[count($daten) - 1])],
                    ];
                }
                $ergebnis['zeilen'] = $this->haeufigkeiten($werte, 'strcmp', fn($w) => $this->datum($w));
                break;

            default: // TXT und unbekannte Arten: Texte nach Haeufigkeit
                $ergebnis['zeilen'] = $this->haeufigkeiten($werte, null, null);
                $ergebnis['liste']  = true;
        }

        return $ergebnis;
    }

    /**
     * Zeilen fuer Arten mit Optionsliste: jede Option in der Reihenfolge der
     * Liste (auch mit 0), danach Werte, die nicht (mehr) in der Liste stehen.
     */
    private function optionsZeilen(array $feld, array $werte): array
    {
        $zaehler = array_count_values($werte);
        $zeilen  = [];
        foreach ($this->optionen((string)($feld['options'] ?? '')) as $option) {
            $zeilen[] = ['label' => $option, 'anzahl' => $zaehler[$option] ?? 0, 'fremd' => false];
            unset($zaehler[$option]);
        }
        arsort($zaehler);
        foreach ($zaehler as $wert => $anzahl) {
            $zeilen[] = ['label' => (string)$wert, 'anzahl' => $anzahl, 'fremd' => true];
        }
        return $zeilen;
    }

    /**
     * Haeufigkeit je Wert. Mit $vergleich nach Wert sortiert, sonst nach
     * Haeufigkeit (absteigend), bei Gleichstand alphabetisch.
     */
    private function haeufigkeiten(array $werte, ?callable $vergleich, ?callable $anzeige): array
    {
        $zaehler = array_count_values($werte);
        $schluessel = array_map('strval', array_keys($zaehler));

        if ($vergleich !== null) {
            usort($schluessel, $vergleich);
        } else {
            usort($schluessel, static fn($a, $b) => [$zaehler[$b], $a] <=> [$zaehler[$a], $b]);
        }

        return array_map(static fn($w) => [
            'label'  => $anzeige !== null ? $anzeige($w) : $w,
            'anzahl' => $zaehler[$w],
            'fremd'  => false,
        ], $schluessel);
    }

    /** Optionsliste wie in Delphi (FormularOptionen): getrimmt, ohne leere Eintraege. */
    private function optionen(string $options): array
    {
        return array_values(array_filter(array_map('trim', explode(',', $options)), 'strlen'));
    }

    /** Zahl deutsch formatiert, hoechstens zwei Nachkommastellen, ohne Nullen am Ende. */
    private function zahl(float $wert): string
    {
        $text = number_format($wert, 2, ',', '.');
        return rtrim(rtrim($text, '0'), ',');
    }

    /** Gespeicherter Zahlenwert (Punkt als Trenner) zur Anzeige. */
    private function zahlText(string $wert): string
    {
        return is_numeric($wert) ? $this->zahl((float)$wert) : $wert;
    }

    /** YYYY-MM-DD als TT.MM.JJJJ, anderes unveraendert. */
    private function datum(string $wert): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $wert, $m) === 1 ? $m[3] . '.' . $m[2] . '.' . $m[1] : $wert;
    }

    // ------------------------------------------------------------------
    // Laden
    // ------------------------------------------------------------------

    /** Alle Karteien, sortiert nach Name. Fehler ist gemeldet -- dann leer. */
    private function ladeKarteien(): array
    {
        $antwort = \api_post('/fragebogen/getkartei', [
            'fields'  => ['id', 'karteiname'],
            'orderby' => 'karteiname',
        ]);

        if (isset($antwort['data']) && is_array($antwort['data'])) {
            return $antwort['data'];
        }
        $this->apiFehler($antwort, 'Die Karteien konnten nicht geladen werden.');
        return [];
    }

    /** Felder der Kartei. null = Fehler, bereits gemeldet. */
    private function ladeFelder(int $karteiId): ?array
    {
        $antwort = \api_post('/fragebogen/getpropertiesforkartei', ['kartei_id' => $karteiId]);

        if (isset($antwort['data']) && is_array($antwort['data'])) {
            return $antwort['data'];
        }
        $this->apiFehler($antwort, 'Die Felder der Kartei konnten nicht geladen werden.');
        return null;
    }

    /** Ausgestellte Boegen der Kartei. null = Fehler, bereits gemeldet. */
    private function ladeBoegen(int $karteiId): ?array
    {
        $antwort = \api_post('/select', [
            'sql'    => self::SQL_BOEGEN,
            'params' => ['kartei' => $karteiId],
        ]);

        if (isset($antwort['data']) && is_array($antwort['data'])) {
            return $antwort['data'];
        }
        $this->apiFehler($antwort, 'Die ausgestellten Fragebögen konnten nicht geladen werden.');
        return null;
    }

    /**
     * Antworten der Kartei im gewaehlten Zeitraum und Umfang.
     * null = Fehler, bereits gemeldet.
     */
    private function ladeAntworten(int $karteiId, string $tag, string $umfang): ?array
    {
        $sql    = self::SQL_ANTWORTEN;
        $params = ['kartei' => $karteiId];

        if ($tag !== '') {
            // Bereich statt CAST(.. AS DATE) -- siehe Dateikopf (Dialekt 1)
            $sql .= ' AND h.datum >= :von AND h.datum < :bis';
            $params['von'] = $tag . ' 00:00';
            $params['bis'] = date('Y-m-d', strtotime($tag . ' +1 day')) . ' 00:00';
        }
        if ($umfang === self::UMFANG_ABGESCHLOSSEN) {
            $sql .= ' AND h.received IS NOT NULL';
        }

        $antwort = \api_post('/select', ['sql' => $sql, 'params' => $params]);

        if (isset($antwort['data']) && is_array($antwort['data'])) {
            return $antwort['data'];
        }
        $this->apiFehler($antwort, 'Die Antworten konnten nicht geladen werden.');
        return null;
    }

    // ------------------------------------------------------------------
    // Layout-Zonen
    // ------------------------------------------------------------------

    /** Seitenkopf: Titel, bei Auswahl der Name der Kartei. */
    private function buildKopf(?array $gewaehlt): string
    {
        $name = $gewaehlt !== null
            ? ' <span style="color:var(--primary-color-dark);">' . htmlspecialchars((string)$gewaehlt['karteiname']) . '</span>'
            : '';

        return '<h1 class="h5 fw-bold mb-0" style="color:var(--text-color);">Fragebogen-Auswertung' . $name . '</h1>';
    }

    /**
     * Toolbar: Kartei, Datum, Umfang. GET-Formular, jede Auswahl sendet
     * selbst ab. Datum und Umfang erst, wenn eine Kartei gewaehlt ist.
     */
    private function buildToolbar(array $karteien, array $daten): string
    {
        $h        = static fn($v): string => htmlspecialchars((string)$v, ENT_QUOTES);
        $action   = APP_BASE . $h(Portal::praefix(self::PORTAL) . self::MODUL);
        $gewaehlt = $daten['gewaehlt'];
        $karteiId = $gewaehlt !== null ? (int)$gewaehlt['id'] : 0;

        $karteiOptionen = $gewaehlt === null ? '<option value="">Bitte wählen …</option>' : '';
        foreach ($karteien as $k) {
            $karteiOptionen .= '<option value="' . (int)$k['id'] . '"' . ((int)$k['id'] === $karteiId ? ' selected' : '') . '>'
                             . $h($k['karteiname']) . '</option>';
        }

        $html = '
<form method="get" action="' . $action . '" class="w-100">
<div class="row g-2 align-items-end">
    <div class="col-12 col-sm-6 col-lg-auto">
        <label class="filter-label" for="auswKartei">Kartei</label>
        <select id="auswKartei" class="form-select form-select-sm" name="kartei" onchange="this.form.submit()">
            ' . $karteiOptionen . '
        </select>
    </div>';

        if ($gewaehlt !== null) {
            $tagOptionen = '<option value="">Alle Daten</option>';
            foreach ($daten['tage'] as $tag => $anzahl) {
                $tagOptionen .= '<option value="' . $h($tag) . '"' . ($tag === $daten['tag'] ? ' selected' : '') . '>'
                              . $h($this->datum((string)$tag)) . ' (' . (int)$anzahl . ')</option>';
            }
            $abgeschlossen = $daten['umfang'] === self::UMFANG_ABGESCHLOSSEN;

            $html .= '
    <div class="col-12 col-sm-6 col-lg-auto">
        <label class="filter-label" for="auswTag">Ausgestellt am</label>
        <select id="auswTag" class="form-select form-select-sm" name="tag" onchange="this.form.submit()">
            ' . $tagOptionen . '
        </select>
    </div>
    <div class="col-12 col-sm-6 col-lg-auto">
        <label class="filter-label" for="auswUmfang">Umfang</label>
        <select id="auswUmfang" class="form-select form-select-sm" name="umfang" onchange="this.form.submit()">
            <option value=""' . ($abgeschlossen ? '' : ' selected') . '>Alle mit Antworten</option>
            <option value="' . self::UMFANG_ABGESCHLOSSEN . '"' . ($abgeschlossen ? ' selected' : '') . '>Nur abgeschlossene</option>
        </select>
    </div>';
        }

        return $html . '
</div>
</form>';
    }
}
