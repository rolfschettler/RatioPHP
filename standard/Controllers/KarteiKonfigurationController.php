<?php
/**
 * standard/Controllers/KarteiKonfigurationController.php
 *
 * Kartei-Konfiguration -- Mitarbeiterportal. Master-Detail auf einer Seite:
 * links alle Karteien (FORM_KARTEI), rechts die Felder der ausgewaehlten
 * Kartei (FORM_PAT_PROPERTY). Nachbau der Angular-Seite
 * /kartei-konfiguration (D:\angular\RATIOserver), gleiche Endpunkte.
 *
 *   index()            Seite, ?kartei=<id> waehlt eine Kartei
 *   karteiSpeichern()  Kartei anlegen (ohne id) oder aendern (mit id)
 *   karteiKopieren()   Kartei samt Feldern kopieren, Kopie auswaehlen
 *   karteiLoeschen()   Kartei loeschen
 *   feldSpeichern()    Feld anlegen (ohne id) oder aendern (mit id)
 *   feldSchnell()      Bereich ODER Sortierung direkt in der Zeile aendern
 *   feldLoeschen()     Feld loeschen
 *
 * Systemfelder (system = 1) sind gesperrt -- die View deaktiviert sie, der
 * Controller lehnt sie vor dem Endpunkt ab (ladeFeld()), der Endpunkt
 * verbindlich ein drittes Mal.
 *
 * Alle schreibenden Aktionen: POST, danach Redirect zurueck (PRG). Die
 * Auswahl reist im versteckten Feld f_kartei mit.
 *
 * Endpunkte (DataModulFragebogenClass.pas, alle unter /fragebogen/):
 *   getkartei, insertkartei, updatekartei, deletekartei, copykartei
 *   getpropertiesforkartei, insertproperty, updateproperty, deleteproperty
 *
 * Eine so definierte Kartei kann spaeter als Einladung an eine Adresse gehen
 * (/php/einladung/formular) -- der Gast fuellt sie ohne Anmeldung aus.
 */

namespace Standard\Controllers;

use Core\BaseController;
use Core\Fehler;
use Core\Portal;
use Core\Pruefung;

class KarteiKonfigurationController extends BaseController
{
    /** Portal des Moduls -- bestimmt Layout, Navigation und Routen-Praefix. */
    private const PORTAL = 'mitarbeiter';

    /** Pfad des Moduls unterhalb des Portal-Praefix. */
    public const MODUL = '/kartei-konfiguration';

    /** Spalten von FORM_KARTEI (Whitelist KARTEI_LESEN im Endpunkt). */
    private const KARTEI_LISTE = ['id', 'karteiname', 'beschreibung'];

    /**
     * Arten eines Feldes (FORM_PAT_PROPERTY.proptyp, VARCHAR(3)) mit Label
     * und Bootstrap-Icon -- dieselbe Liste wie in Angular (PROPTYP_OPTIONEN).
     */
    public const PROPTYPEN = [
        'TXT' => ['label' => 'Textfeld',                'icon' => 'bi-fonts'],
        'NUM' => ['label' => 'Zahlenfeld',              'icon' => 'bi-123'],
        'DAT' => ['label' => 'Datumsfeld',              'icon' => 'bi-calendar-date'],
        'CHK' => ['label' => 'Checkbox',                'icon' => 'bi-check-square'],
        'RDO' => ['label' => 'Optionsfeld',             'icon' => 'bi-ui-radios'],
        'SEL' => ['label' => 'Auswahlliste (einfach)',  'icon' => 'bi-menu-button-wide'],
        'MUL' => ['label' => 'Auswahlliste (mehrfach)', 'icon' => 'bi-list-check'],
    ];

    /** Arten, die eine kommagetrennte Optionsliste brauchen (prueft auch Delphi). */
    private const PROPTYP_MIT_OPTIONEN = ['RDO', 'SEL', 'MUL'];

    /** Bezeichnung der Gruppe fuer Felder ohne Bereich. */
    public const OHNE_BEREICH = '– ohne Bereich –';

    /** Wert von ?feld= fuer das Formular "neues Feld". */
    private const FELD_NEU = 'neu';

    /**
     * Felder des Feld-Formulars. Grenzen aus FORM_PAT_PROPERTY (isql):
     * label VARCHAR(255) NOT NULL, proptyp VARCHAR(3) NOT NULL, options BLOB
     * (keine Laengengrenze), bereich VARCHAR(60), sortierung INTEGER.
     * Die Auswahl fuer proptyp setzt feldFelder(). Die Pflicht fuer options
     * haengt an proptyp und steht in pruefeFeld().
     * sortierung: Core\Pruefung kennt nur nicht-negative Ganzzahlen.
     */
    private const FELD_FELDER = [
        'label'      => ['bezeichnung' => 'Beschriftung', 'pflicht' => true, 'max_zeichen' => 255],
        'proptyp'    => ['bezeichnung' => 'Art des Feldes', 'pflicht' => true],
        'options'    => ['bezeichnung' => 'Optionen'],
        'bereich'    => ['bezeichnung' => 'Bereich', 'max_zeichen' => 60],
        'sortierung' => ['bezeichnung' => 'Sortierung', 'ganzzahl' => [0, 2147483647], 'max_zeichen' => 10],
    ];

    /** id eines Datensatzes (FORM_KARTEI.id, INTEGER). */
    private const ID_FELD = ['bezeichnung' => 'Nr.', 'pflicht' => true, 'ganzzahl' => [1, 2147483647], 'max_zeichen' => 10];

    /**
     * Felder des Dialogs Neue Kartei / Kartei bearbeiten. Grenzen aus
     * FORM_KARTEI (isql): karteiname VARCHAR(80) NOT NULL, beschreibung
     * VARCHAR(255). Der Endpunkt prueft dieselben Grenzen nach.
     */
    private const KARTEI_FELDER = [
        'karteiname'   => ['bezeichnung' => 'Name', 'pflicht' => true, 'max_zeichen' => 80],
        'beschreibung' => ['bezeichnung' => 'Einleitungstext', 'max_zeichen' => 255],
    ];

    /**
     * GET /mitarbeiter/kartei-konfiguration
     *
     * Parameter (GET):
     *   kartei   id der ausgewaehlten Kartei -- unbekannte ids werden ignoriert
     *   feld     id eines Feldes = Formular unter dieser Zeile,
     *            FELD_NEU = Formular "neues Feld" am Listenende
     *   zuletzt  zuletzt gespeicherter Bereich -- Vorgabe fuer ein neues Feld
     */
    public function index(): void
    {
        $this->zeige(
            (int)($_GET['kartei'] ?? 0),
            (string)($_GET['feld'] ?? ''),
            ['bereich' => mb_substr(trim((string)($_GET['zuletzt'] ?? '')), 0, 60)]
        );
    }

    /**
     * POST /mitarbeiter/kartei-konfiguration/feld-speichern
     *
     * Ohne id: neues Feld in der Kartei kartei_id anlegen. Mit id: Feld
     * aendern. Bei einem Fehler erscheint die Seite direkt wieder, das
     * Formular offen und mit den Eingaben -- kein Redirect, sonst waeren sie
     * verloren (wie bei der Registrierung).
     */
    public function feldSpeichern(): void
    {
        $this->nurPost();

        $karteiId = $this->auswahlAusPost();
        if ($karteiId === null) {
            $this->redirect($this->zurueck(null));
        }

        $neu    = trim((string)($_POST['id'] ?? '')) === '';
        $felder = $this->feldFelder();
        if (!$neu) {
            $felder = ['id' => self::ID_FELD] + $felder;
        }
        $werte = Pruefung::werteAusPost($felder);
        $werte['proptyp'] = mb_strtoupper($werte['proptyp']);
        $formular = $neu ? self::FELD_NEU : (string)(int)$werte['id'];

        if (!$this->pruefeFeld($felder, $werte)->melde()) {
            $this->zeige($karteiId, $formular, $werte);
            return;
        }

        $mitOptionen = in_array($werte['proptyp'], self::PROPTYP_MIT_OPTIONEN, true);
        $daten = [
            'label'      => $werte['label'],
            'proptyp'    => $werte['proptyp'],
            // Optionen nur, wo die Art sie braucht -- sonst blieben Reste stehen
            'options'    => $mitOptionen ? $werte['options'] : null,
            'bereich'    => $werte['bereich'] !== '' ? $werte['bereich'] : null,
            'sortierung' => (int)$werte['sortierung'],
        ];

        if ($neu) {
            $antwort = \api_post('/fragebogen/insertproperty', ['kartei_id' => $karteiId] + $daten);
            $feldId  = (int)($antwort['id'] ?? 0);
        } else {
            $feld = $this->ladeFeld($karteiId, (int)$werte['id']);
            if ($feld === null) {
                $this->redirect($this->zurueck($karteiId));
            }
            $antwort = \api_post('/fragebogen/updateproperty', ['id' => (int)$werte['id']] + $daten);
            $feldId  = (int)$werte['id'];
        }

        if (!Fehler::ok($antwort)) {
            $this->apiFehler($antwort, 'Das Feld konnte nicht gespeichert werden.');
            $this->zeige($karteiId, $formular, $werte);
            return;
        }

        $this->flashSuccess('Feld „' . $werte['label'] . '“ wurde ' . ($neu ? 'angelegt.' : 'gespeichert.'));
        $this->redirect($this->zurueck(
            $karteiId,
            $werte['bereich'] !== '' ? ['zuletzt' => $werte['bereich']] : [],
            $feldId > 0 ? 'feld-' . $feldId : ''
        ));
    }

    /**
     * POST /mitarbeiter/kartei-konfiguration/feld-schnell
     *
     * Schnellbearbeitung in der Zeile: genau EINES von bereich oder
     * sortierung. Das kleine Formular sendet bei jeder Aenderung selbst ab.
     */
    public function feldSchnell(): void
    {
        $this->nurPost();

        $karteiId = $this->auswahlAusPost();
        $spalte   = array_key_exists('bereich', $_POST) ? 'bereich'
                  : (array_key_exists('sortierung', $_POST) ? 'sortierung' : null);
        $id       = $this->idAusPost();
        if ($karteiId === null || $spalte === null || $id === null) {
            $this->redirect($this->zurueck($karteiId));
        }
        $zurueck = $this->zurueck($karteiId, [], 'feld-' . $id);

        $felder = [$spalte => self::FELD_FELDER[$spalte]];
        $werte  = Pruefung::werteAusPost($felder);
        if (!Pruefung::formular($felder, $werte)->melde() || $this->ladeFeld($karteiId, $id) === null) {
            $this->redirect($zurueck);
        }

        $wert = $spalte === 'sortierung'
            ? (int)$werte['sortierung']
            : ($werte['bereich'] !== '' ? $werte['bereich'] : null);

        $antwort = \api_post('/fragebogen/updateproperty', ['id' => $id, $spalte => $wert]);
        if (!Fehler::ok($antwort)) {
            $this->apiFehler($antwort, 'Die Änderung konnte nicht gespeichert werden.');
        }
        $this->redirect($zurueck);
    }

    /**
     * POST /mitarbeiter/kartei-konfiguration/feld-loeschen
     *
     * Gespeicherte Werte zu diesem Feld loescht die Datenbank per CASCADE
     * mit -- der Dialog warnt, wenn es welche gibt.
     */
    public function feldLoeschen(): void
    {
        $this->nurPost();

        $karteiId = $this->auswahlAusPost();
        $id       = $this->idAusPost();
        if ($karteiId === null || $id === null) {
            $this->redirect($this->zurueck($karteiId));
        }

        $feld = $this->ladeFeld($karteiId, $id);
        if ($feld === null) {
            $this->redirect($this->zurueck($karteiId));
        }

        $antwort = \api_post('/fragebogen/deleteproperty', ['id' => $id]);
        if (Fehler::ok($antwort)) {
            $this->flashSuccess('Feld „' . ($feld['label'] ?? '') . '“ wurde gelöscht.');
        } else {
            $this->apiFehler($antwort, 'Das Feld konnte nicht gelöscht werden.');
        }
        $this->redirect($this->zurueck($karteiId));
    }

    /**
     * POST /mitarbeiter/kartei-konfiguration/kartei-speichern
     *
     * Ohne id: neue Kartei anlegen und auswaehlen. Mit id: Name und
     * Einleitungstext aendern -- die Auswahl bleibt, wie sie war.
     */
    public function karteiSpeichern(): void
    {
        $this->nurPost();

        $neu    = trim((string)($_POST['id'] ?? '')) === '';
        $felder = $neu ? self::KARTEI_FELDER : ['id' => self::ID_FELD] + self::KARTEI_FELDER;
        $werte  = Pruefung::werteAusPost($felder);
        if (!Pruefung::formular($felder, $werte)->melde()) {
            $this->redirect($this->zurueck($this->auswahlAusPost()));
        }

        $daten = [
            'karteiname'   => $werte['karteiname'],
            // Leerer Einleitungstext als NULL -- wie bei Karteien, die nie einen hatten
            'beschreibung' => $werte['beschreibung'] !== '' ? $werte['beschreibung'] : null,
        ];

        if ($neu) {
            $antwort = \api_post('/fragebogen/insertkartei', $daten);
            $neueId  = (int)($antwort['id'] ?? 0);
            if (Fehler::ok($antwort) && $neueId > 0) {
                $this->flashSuccess('Kartei „' . $werte['karteiname'] . '“ wurde angelegt.');
                $this->redirect($this->zurueck($neueId));
            }
            $this->apiFehler($antwort, 'Die Kartei konnte nicht angelegt werden.');
            $this->redirect($this->zurueck($this->auswahlAusPost()));
        }

        $antwort = \api_post('/fragebogen/updatekartei', ['id' => (int)$werte['id']] + $daten);
        if (Fehler::ok($antwort)) {
            $this->flashSuccess('Kartei „' . $werte['karteiname'] . '“ wurde gespeichert.');
        } else {
            $this->apiFehler($antwort, 'Die Kartei konnte nicht gespeichert werden.');
        }
        $this->redirect($this->zurueck($this->auswahlAusPost()));
    }

    /**
     * POST /mitarbeiter/kartei-konfiguration/kartei-kopieren
     *
     * Kopiert Kartei und alle Felder serverseitig in einer Transaktion
     * (Name mit Zusatz, ausgefuellte Formulare nicht) und waehlt die Kopie aus.
     */
    public function karteiKopieren(): void
    {
        $this->nurPost();

        $id = $this->idAusPost();
        if ($id === null) {
            $this->redirect($this->zurueck($this->auswahlAusPost()));
        }

        $antwort = \api_post('/fragebogen/copykartei', ['id' => $id]);
        $neueId  = (int)($antwort['id'] ?? 0);
        if (Fehler::ok($antwort) && $neueId > 0) {
            $this->flashSuccess('Die Kartei wurde kopiert.');
            $this->redirect($this->zurueck($neueId));
        }
        $this->apiFehler($antwort, 'Die Kartei konnte nicht kopiert werden.');
        $this->redirect($this->zurueck($this->auswahlAusPost()));
    }

    /**
     * POST /mitarbeiter/kartei-konfiguration/kartei-loeschen
     *
     * Felder, ausgestellte Formulare und deren Werte loescht die Datenbank
     * per ON DELETE CASCADE mit -- der Dialog weist darauf hin.
     */
    public function karteiLoeschen(): void
    {
        $this->nurPost();

        $auswahl = $this->auswahlAusPost();
        $id      = $this->idAusPost();
        if ($id === null) {
            $this->redirect($this->zurueck($auswahl));
        }

        $antwort = \api_post('/fragebogen/deletekartei', ['id' => $id]);
        if (Fehler::ok($antwort)) {
            $this->flashSuccess('Die Kartei wurde gelöscht.');
            // War die geloeschte ausgewaehlt, ist danach keine mehr ausgewaehlt
            if ($auswahl === $id) {
                $auswahl = null;
            }
        } else {
            $this->apiFehler($antwort, 'Die Kartei konnte nicht gelöscht werden.');
        }
        $this->redirect($this->zurueck($auswahl));
    }

    // ------------------------------------------------------------------
    // Hilfsmethoden
    // ------------------------------------------------------------------

    /**
     * Rendert die Seite.
     *
     * @param int    $karteiId  ausgewaehlte Kartei, 0 = keine
     * @param string $formular  offenes Feld-Formular: Feld-id, FELD_NEU oder ''
     * @param array  $werte     Werte fuer das Formular -- bei einem neuen Feld
     *                          die Vorgaben, nach einem Fehler die Eingaben.
     *                          Beim Bearbeiten ohne Eingaben: Werte des Feldes.
     */
    private function zeige(int $karteiId, string $formular, array $werte): void
    {
        $karteien = $this->ladeKarteien();

        // Nur eine tatsaechlich vorhandene Kartei gilt als ausgewaehlt
        $gewaehlt = null;
        foreach ($karteien as $k) {
            if ((int)$k['id'] === $karteiId) {
                $gewaehlt = $k;
                break;
            }
        }

        $felder = $gewaehlt !== null ? $this->ladeFelder((int)$gewaehlt['id']) : null;

        // Formular nur fuer ein vorhandenes, nicht geschuetztes Feld
        $formularWerte = null;
        if ($felder !== null && $formular === self::FELD_NEU) {
            $formularWerte = $werte + ['label' => '', 'proptyp' => '', 'options' => '', 'bereich' => '', 'sortierung' => '0'];
        } elseif ($felder !== null && $formular !== '') {
            foreach ($felder as $f) {
                if ((string)(int)$f['id'] === $formular && (int)($f['system'] ?? 0) !== 1) {
                    $formularWerte = isset($werte['label']) ? $werte : [
                        'label'      => (string)($f['label'] ?? ''),
                        'proptyp'    => (string)($f['proptyp'] ?? ''),
                        'options'    => (string)($f['options'] ?? ''),
                        'bereich'    => (string)($f['bereich'] ?? ''),
                        'sortierung' => (string)($f['sortierung'] ?? '0'),
                    ];
                    break;
                }
            }
        }

        // Vorschlagsliste fuer den Bereich: alle schon verwendeten, sortiert
        $bereiche = array_values(array_unique(array_filter(
            array_map(static fn($f) => trim((string)($f['bereich'] ?? '')), $felder ?? []),
            'strlen'
        )));
        sort($bereiche, SORT_LOCALE_STRING);

        $this->render('kartei-konfiguration/index', [
            'page_title'    => 'Kartei-Konfiguration',
            'portal'        => self::PORTAL,
            'page_header'   => $this->buildKopf(count($karteien)),
            'karteien'      => $karteien,
            'gewaehlt'      => $gewaehlt,
            'gruppen'       => $felder !== null ? self::gruppiere($felder) : [],
            'felderFehler'  => $gewaehlt !== null && $felder === null,
            'proptypen'     => self::PROPTYPEN,
            'mitOptionen'   => self::PROPTYP_MIT_OPTIONEN,
            'ohneBereich'   => self::OHNE_BEREICH,
            'bereiche'      => $bereiche,
            'formular'      => $formularWerte !== null ? $formular : '',
            'formularWerte' => $formularWerte ?? [],
            'feldNeu'       => self::FELD_NEU,
            'zuletzt'       => (string)($werte['bereich'] ?? ''),
            'karteiFelder'  => self::KARTEI_FELDER,
            'feldFelder'    => $this->feldFelder(),
            'modul_url'     => Portal::praefix(self::PORTAL) . self::MODUL,
            'auswertung_url'=> Portal::praefix(self::PORTAL) . FragebogenAuswertungController::MODUL,
        ]);
    }

    /** FELD_FELDER mit der Auswahl fuer proptyp aus PROPTYPEN. */
    private function feldFelder(): array
    {
        $felder = self::FELD_FELDER;
        $felder['proptyp']['auswahl'] = array_keys(self::PROPTYPEN);
        return $felder;
    }

    /**
     * Prueft das Feld-Formular: Definitionen plus Optionspflicht bei den
     * Arten aus PROPTYP_MIT_OPTIONEN.
     */
    private function pruefeFeld(array $felder, array $werte): Pruefung
    {
        $pruefung = Pruefung::formular($felder, $werte);
        if (in_array($werte['proptyp'], self::PROPTYP_MIT_OPTIONEN, true) && $werte['options'] === '') {
            $pruefung->fehler($felder['options']['bezeichnung'] . ': für diese Art des Feldes ist mindestens eine Option nötig.');
        }
        return $pruefung;
    }

    /**
     * Ein Feld der Kartei, das geaendert werden darf -- oder null mit
     * Benutzerfehler. Prueft vorab, was der Endpunkt sonst mit HTTP 403/404
     * ablehnen wuerde: beides erschiene als irrefuehrender Systemfehler
     * ("Berechtigung fehlt"). Zugleich muss das Feld zur Kartei gehoeren.
     */
    private function ladeFeld(int $karteiId, int $id): ?array
    {
        foreach ($this->ladeFelder($karteiId) ?? [] as $f) {
            if ((int)$f['id'] !== $id) {
                continue;
            }
            if ((int)($f['system'] ?? 0) === 1) {
                $this->flashError('„' . ($f['label'] ?? '') . '“ ist ein Systemfeld und kann nicht geändert werden.');
                return null;
            }
            return $f;
        }
        $this->flashError('Das Feld wurde nicht gefunden – vermutlich wurde es inzwischen gelöscht.');
        return null;
    }

    /** Schreibende Aktionen nur per POST -- sonst zurueck zur Seite. */
    private function nurPost(): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->redirect($this->zurueck(null));
        }
    }

    /** Geprueftes Feld id aus dem POST, oder null (Fehler ist gemeldet). */
    private function idAusPost(): ?int
    {
        $felder = ['id' => self::ID_FELD];
        $werte  = Pruefung::werteAusPost($felder);
        return Pruefung::formular($felder, $werte)->melde() ? (int)$werte['id'] : null;
    }

    /**
     * Die beim Absenden ausgewaehlte Kartei (verstecktes Feld f_kartei),
     * damit die Auswahl nach der Aktion erhalten bleibt. index() prueft
     * ohnehin, ob es sie gibt.
     */
    private function auswahlAusPost(): ?int
    {
        $id = (int)($_POST['f_kartei'] ?? 0);
        return $id > 0 ? $id : null;
    }

    /**
     * Ruecksprung zur Seite, optional mit ausgewaehlter Kartei, weiteren
     * Parametern und Sprungmarke (z.B. 'feld-12'). Nur bekannte Parameter --
     * kein Pfad aus dem Request.
     */
    private function zurueck(?int $kartei, array $parameter = [], string $anker = ''): string
    {
        $query = http_build_query(($kartei !== null ? ['kartei' => $kartei] : []) + $parameter);

        return Portal::praefix(self::PORTAL) . self::MODUL
            . ($query !== '' ? '?' . $query : '')
            . ($anker !== '' ? '#' . $anker : '');
    }

    /**
     * Alle Karteien, sortiert nach Name. Bei einem Fehler ist er bereits
     * gemeldet (Systemfehler) -- dann eine leere Liste.
     *
     * @return array<int, array{id:int, karteiname:string, beschreibung:?string}>
     */
    private function ladeKarteien(): array
    {
        $antwort = \api_post('/fragebogen/getkartei', [
            'fields'  => self::KARTEI_LISTE,
            'orderby' => 'karteiname',
        ]);

        if (isset($antwort['data']) && is_array($antwort['data'])) {
            return $antwort['data'];
        }
        $this->apiFehler($antwort, 'Die Karteien konnten nicht geladen werden.');
        return [];
    }

    /**
     * Felder einer Kartei (Endpunkt sortiert nach sortierung, id), inklusive
     * inuse = Anzahl gespeicherter Werte. null = Fehler, bereits gemeldet.
     */
    private function ladeFelder(int $karteiId): ?array
    {
        $antwort = \api_post('/fragebogen/getpropertiesforkartei', ['kartei_id' => $karteiId]);

        if (isset($antwort['data']) && is_array($antwort['data'])) {
            return $antwort['data'];
        }
        $this->apiFehler($antwort, 'Die Felder der Kartei konnten nicht geladen werden.');
        return null;
    }

    /**
     * Gruppiert die Felder nach bereich -- Gruppen in der Reihenfolge ihres
     * ersten Vorkommens, innerhalb der Gruppe nach sortierung (stabil, bei
     * Gleichstand bleibt die Reihenfolge des Endpunkts). Wie in Angular.
     *
     * @return array<int, array{bereich:?string, felder:array}>
     */
    public static function gruppiere(array $felder): array
    {
        $gruppen = [];
        foreach ($felder as $f) {
            $bereich = trim((string)($f['bereich'] ?? ''));
            $gruppen[$bereich][] = $f;
        }

        $ergebnis = [];
        foreach ($gruppen as $bereich => $liste) {
            // usort ist ab PHP 8 stabil
            usort($liste, static fn($a, $b) => (int)($a['sortierung'] ?? 0) <=> (int)($b['sortierung'] ?? 0));
            $ergebnis[] = ['bereich' => $bereich !== '' ? (string)$bereich : null, 'felder' => $liste];
        }
        return $ergebnis;
    }

    /**
     * Seitenkopf: Titel mit Anzahl der Karteien, rechts "Neue Kartei"
     * (oeffnet den Dialog #karteiNeu aus der View).
     */
    private function buildKopf(int $anzahl): string
    {
        $zaehler = $anzahl === 1 ? '1 Kartei' : $anzahl . ' Karteien';

        return '
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 w-100">
                <div class="d-flex align-items-center gap-2">
                    <h1 class="h5 fw-bold mb-0" style="color:var(--text-color);">Kartei-Konfiguration</h1>
                    <span class="badge rounded-pill"
                          style="background:var(--primary-color-light);color:var(--text-color);">
                        ' . htmlspecialchars($zaehler) . '
                    </span>
                </div>
                <button type="button" class="btn btn-sm fw-semibold btn-app-primary"
                        data-bs-toggle="modal" data-bs-target="#karteiNeu">
                    <i class="bi bi-folder-plus me-1"></i>Neue Kartei
                </button>
            </div>';
    }
}
