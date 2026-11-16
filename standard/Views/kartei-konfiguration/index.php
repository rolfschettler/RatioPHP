<?php
// standard/Views/kartei-konfiguration/index.php
// Kartei-Konfiguration -- links alle Karteien, rechts die Felder der
// ausgewaehlten Kartei. Reiner Content-HTML, kein Layout.
//
// Dialoge wie in der Registrierungsverwaltung: je EIN Modal fuer alle
// Karteien, der ausloesende Button traegt die Werte als data-Attribute, das
// Skript unten fuellt das Modal beim Oeffnen.

use Core\Pruefung;
use Core\View;

/** @var array      $karteien     FORM_KARTEI: id, karteiname, beschreibung */
/** @var array|null $gewaehlt     ausgewaehlte Kartei oder null */
/** @var array      $karteiFelder Feld-Definitionen des Kartei-Dialogs */
/** @var array      $gruppen      Felder der Kartei, gruppiert: [bereich|null, felder[]] */
/** @var bool       $felderFehler Felder konnten nicht geladen werden (gemeldet) */
/** @var array      $proptypen    proptyp => [label, icon] */
/** @var string     $ohneBereich  Gruppenname fuer Felder ohne Bereich */
/** @var string[]   $mitOptionen  proptyp-Werte, die Optionen brauchen */
/** @var string[]   $bereiche     schon verwendete Bereiche (Vorschlagsliste) */
/** @var string     $formular     offenes Feld-Formular: Feld-id, $feldNeu oder '' */
/** @var array      $formularWerte Werte des offenen Formulars */
/** @var string     $feldNeu      Wert von ?feld= fuer "neues Feld" */
/** @var string     $zuletzt      zuletzt gespeicherter Bereich (Vorgabe fuer neu) */
/** @var array      $feldFelder   Feld-Definitionen des Feld-Formulars */
/** @var string     $modul_url    Modulpfad ohne APP_BASE */
/** @var string     $auswertung_url Pfad der Fragebogen-Auswertung ohne APP_BASE */

$h = static fn($v): string => htmlspecialchars((string)($v ?? ''), ENT_QUOTES);

$gewaehltId = $gewaehlt !== null ? (int)$gewaehlt['id'] : null;

// Auswahl beim Absenden mitschicken -- sie bleibt nach der Aktion erhalten
$auswahlFeld = '<input type="hidden" name="f_kartei" value="' . $h($gewaehltId) . '">';

/**
 * Formular fuer ein Feld -- direkt unter der Zeile (bearbeiten) oder am
 * Listenende (neu, $id null). Kein Modal, wie in Angular. Das Feld Optionen
 * blendet das Skript unten je nach Art ein und aus.
 */
$feldFormular = static function (?int $id) use ($h, $formularWerte, $feldFelder, $proptypen, $mitOptionen, $modul_url, $auswahlFeld, $gewaehltId): string {
    $w      = $formularWerte;
    $p      = 'ff' . ($id ?? 'Neu');
    $attr   = static fn(string $feld): string => Pruefung::htmlAttribute($feldFelder, $feld);
    $label  = static fn(string $feld): string => $h($feldFelder[$feld]['bezeichnung'])
                . (!empty($feldFelder[$feld]['pflicht']) ? ' <span class="text-danger">*</span>' : '');
    $abbruch = APP_BASE . $h($modul_url) . '?kartei=' . $gewaehltId . ($id !== null ? '#feld-' . $id : '');

    $typOptionen = '<option value="">–</option>';
    foreach ($proptypen as $schluessel => $typ) {
        $typOptionen .= '<option value="' . $h($schluessel) . '"' . (($w['proptyp'] ?? '') === $schluessel ? ' selected' : '') . '>'
                      . $h($typ['label']) . '</option>';
    }

    return '
<div id="' . ($id !== null ? 'feld-form-' . $id : 'feld-neu') . '" class="p-3" style="background:var(--surface-muted);border-bottom:1px solid var(--border-color);">
<form method="POST" action="' . APP_BASE . $h($modul_url) . '/feld-speichern" class="feld-formular"
      data-mit-optionen="' . $h(implode(',', $mitOptionen)) . '">
    <input type="hidden" name="id" value="' . $h($id) . '">
    ' . $auswahlFeld . '
    <div class="row g-3">
        <div class="col-12 col-md-6">
            <label class="form-label" for="' . $p . 'Label">' . $label('label') . '</label>
            <input type="text" class="form-control" id="' . $p . 'Label" name="label" autocomplete="off"
                   value="' . $h($w['label'] ?? '') . '"' . $attr('label') . '>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="' . $p . 'Typ">' . $label('proptyp') . '</label>
            <select class="form-select" id="' . $p . 'Typ" name="proptyp" required>' . $typOptionen . '</select>
        </div>
        <div class="col-12 feld-optionen">
            <label class="form-label" for="' . $p . 'Optionen">' . $h($feldFelder['options']['bezeichnung']) . ' (kommagetrennt) <span class="text-danger">*</span></label>
            <input type="text" class="form-control" id="' . $p . 'Optionen" name="options" autocomplete="off"
                   value="' . $h($w['options'] ?? '') . '">
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="' . $p . 'Bereich">' . $label('bereich') . ' (Gruppe)</label>
            <input type="text" class="form-control" id="' . $p . 'Bereich" name="bereich" list="feldBereiche" autocomplete="off"
                   value="' . $h($w['bereich'] ?? '') . '"' . $attr('bereich') . '>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="' . $p . 'Sortierung">' . $label('sortierung') . '</label>
            <input type="number" class="form-control" id="' . $p . 'Sortierung" name="sortierung" min="0" step="1"
                   value="' . $h($w['sortierung'] ?? '0') . '">
        </div>
        <div class="col-12 d-flex gap-2 justify-content-end">
            <a class="btn btn-outline-secondary" href="' . $abbruch . '">Abbrechen</a>
            <button type="submit" class="btn fw-semibold btn-app-primary"><i class="bi bi-check-lg me-1"></i>Speichern</button>
        </div>
    </div>
</form>
</div>';
};
?>
<?php // .app-main hat kein Padding -- ohne container-fluid laeuft der negative
      // Rand der row seitlich ueber und erzeugt einen Scrollbalken. ?>
<div class="container-fluid py-3">
<div class="row g-3">

    <!-- Linke Spalte: alle Karteien -->
    <aside class="col-12 col-md-4 col-xl-3">
        <div class="rounded" style="border:1px solid var(--frame-color);">
            <div class="px-3 py-2 small fw-bold text-uppercase text-muted"
                 style="background:var(--surface-muted);border-bottom:1px solid var(--border-color);letter-spacing:.06em;">
                Alle Karteien
            </div>

            <?php if (empty($karteien)): ?>
            <div class="text-muted small p-3">
                Keine Karteien vorhanden. Legen Sie mit „Neue Kartei“ eine an.
            </div>
            <?php else: ?>
            <div class="list-group list-group-flush">
                <?php foreach ($karteien as $k):
                    $id    = (int)$k['id'];
                    $aktiv = $id === $gewaehltId;
                ?>
                <div id="kartei-<?= $id ?>" class="list-group-item d-flex align-items-start gap-1 pe-1"
                     <?= $aktiv ? 'style="background:var(--primary-color-light);"' : '' ?>>
                    <a href="<?= APP_BASE . $h($modul_url) ?>?kartei=<?= $id ?>"
                       class="d-flex align-items-start gap-2 flex-grow-1 text-decoration-none" style="min-width:0;"
                       <?= $aktiv ? 'aria-current="true"' : '' ?>>
                        <i class="bi bi-folder2 mt-1" style="color:var(--primary-color-dark);"></i>
                        <span style="min-width:0;">
                            <span class="d-block fw-semibold text-break" style="color:var(--text-color);"><?= $h($k['karteiname']) ?></span>
                            <?php if (!empty($k['beschreibung'])): ?>
                            <span class="d-block small text-muted text-break"><?= $h($k['beschreibung']) ?></span>
                            <?php endif; ?>
                        </span>
                    </a>

                    <div class="dropdown">
                        <button type="button" class="btn btn-sm btn-link text-muted px-1"
                                data-bs-toggle="dropdown" aria-expanded="false" title="Aktionen">
                            <i class="bi bi-three-dots-vertical"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm">
                            <li>
                                <button type="button" class="dropdown-item"
                                        data-bs-toggle="modal" data-bs-target="#karteiBearbeiten"
                                        data-id="<?= $id ?>"
                                        data-karteiname="<?= $h($k['karteiname']) ?>"
                                        data-beschreibung="<?= $h($k['beschreibung']) ?>">
                                    <i class="bi bi-pencil me-2"></i>Kartei bearbeiten
                                </button>
                            </li>
                            <li>
                                <form method="POST" action="<?= APP_BASE . $h($modul_url) ?>/kartei-kopieren">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <?= $auswahlFeld ?>
                                    <button type="submit" class="dropdown-item">
                                        <i class="bi bi-copy me-2"></i>Kartei kopieren
                                    </button>
                                </form>
                            </li>
                            <li>
                                <a class="dropdown-item" href="<?= APP_BASE . $h($auswertung_url) ?>?kartei=<?= $id ?>">
                                    <i class="bi bi-bar-chart me-2"></i>Auswertung
                                </a>
                            </li>
                            <li>
                                <button type="button" class="dropdown-item text-danger"
                                        data-bs-toggle="modal" data-bs-target="#karteiLoeschen"
                                        data-id="<?= $id ?>"
                                        data-karteiname="<?= $h($k['karteiname']) ?>">
                                    <i class="bi bi-trash me-2"></i>Kartei löschen
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </aside>

    <!-- Rechte Spalte: Felder der ausgewaehlten Kartei -->
    <section class="col-12 col-md-8 col-xl-9">
        <?php if ($gewaehlt === null): ?>
        <div class="text-muted p-4 text-center rounded" style="border:1px dashed var(--border-color);">
            Bitte links eine Kartei auswählen (oder eine neue anlegen).
        </div>
        <?php else: ?>
        <h2 class="h6 fw-bold mb-3" style="color:var(--text-color);">
            Definition der Kartei <span style="color:var(--primary-color-dark);"><?= $h($gewaehlt['karteiname']) ?></span>
        </h2>
        <?php if ($felderFehler): ?>
        <div class="text-muted small">Die Felder konnten nicht geladen werden.</div>
        <?php else: ?>

        <?php if (empty($gruppen)): ?>
        <div class="text-muted small py-3">
            Es wurden noch keine Felder definiert. Klicken Sie auf <strong>„Zufügen“</strong>.
        </div>
        <?php else: ?>
        <div class="rounded" style="border:1px solid var(--frame-color);">
            <?php foreach ($gruppen as $gruppe): ?>
            <div class="px-3 py-1 small fw-bold text-uppercase text-muted"
                 style="background:var(--surface-muted);border-bottom:1px solid var(--border-color);letter-spacing:.06em;">
                <?= $h($gruppe['bereich'] ?? $ohneBereich) ?>
            </div>
            <?php foreach ($gruppe['felder'] as $f):
                $fid    = (int)$f['id'];
                $typ    = $proptypen[$f['proptyp'] ?? ''] ?? ['label' => (string)($f['proptyp'] ?? ''), 'icon' => 'bi-question-square'];
                $system = (int)($f['system'] ?? 0) === 1;
                $inuse  = (int)($f['inuse'] ?? 0);
                $gesperrt = $system ? 'disabled' : '';
                $sperrTitel = 'Systemfeld – geschützt';
            ?>
            <div id="feld-<?= $fid ?>" class="d-flex align-items-center gap-2 px-2 py-1"
                 style="border-bottom:1px solid var(--border-color);<?= $formular === (string)$fid ? 'background:var(--surface-muted);' : '' ?>">
                <?php // Ein deaktivierter Button zeigt keinen Tooltip -- deshalb der Titel am span ?>
                <span title="<?= $system ? $sperrTitel : 'Bearbeiten' ?>">
                    <?php if ($system): ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary" style="padding:.2rem .4rem;" disabled>
                        <i class="bi bi-pencil"></i>
                    </button>
                    <?php else: ?>
                    <a class="btn btn-sm btn-outline-secondary <?= $inuse > 0 ? 'border-warning' : '' ?>" style="padding:.2rem .4rem;"
                       href="<?= APP_BASE . $h($modul_url) ?>?kartei=<?= $gewaehltId ?>&amp;feld=<?= $fid ?>#feld-<?= $fid ?>">
                        <i class="bi bi-pencil"></i>
                    </a>
                    <?php endif; ?>
                </span>

                <span class="flex-grow-1 text-break" style="min-width:0;color:var(--text-color);">
                    <?= $h($f['label']) ?>
                    <?php if ($inuse > 0): ?>
                    <span class="badge text-bg-warning ms-1"
                          title="<?= $inuse ?> gespeicherte <?= $inuse === 1 ? 'Wert' : 'Werte' ?>">in Verwendung</span>
                    <?php endif; ?>
                    <?php if ($system): ?>
                    <span class="badge text-bg-secondary ms-1" title="<?= $sperrTitel ?>">
                        <i class="bi bi-lock-fill"></i> System
                    </span>
                    <?php endif; ?>
                </span>

                <i class="bi <?= $h($typ['icon']) ?> fs-5" style="color:var(--primary-color-dark);"
                   title="<?= $h($typ['label']) ?>"></i>

                <?php // Schnellbearbeitung -- je Wert ein eigenes Formular, das bei
                      // Aenderung selbst absendet. Unter lg ausgeblendet (die Beschriftung braeuchte den Platz), dort
                      // ueber das Bearbeiten-Formular erreichbar. ?>
                <form method="POST" action="<?= APP_BASE . $h($modul_url) ?>/feld-schnell" class="d-none d-lg-block">
                    <input type="hidden" name="id" value="<?= $fid ?>">
                    <?= $auswahlFeld ?>
                    <input type="text" name="bereich" class="form-control form-control-sm" style="width:11rem;"
                           placeholder="Bereich" title="Bereich für die Anzeige" list="feldBereiche" autocomplete="off"
                           value="<?= $h($f['bereich']) ?>" onchange="this.form.submit()"
                           <?= Pruefung::htmlAttribute($feldFelder, 'bereich') ?> <?= $gesperrt ?>>
                </form>
                <form method="POST" action="<?= APP_BASE . $h($modul_url) ?>/feld-schnell" class="d-none d-lg-block">
                    <input type="hidden" name="id" value="<?= $fid ?>">
                    <?= $auswahlFeld ?>
                    <input type="number" name="sortierung" class="form-control form-control-sm" style="width:5.5rem;"
                           placeholder="Sort." title="Sortier-Nummer" min="0" step="1"
                           value="<?= $h($f['sortierung'] ?? 0) ?>" onchange="this.form.submit()" <?= $gesperrt ?>>
                </form>

                <span title="<?= $system ? $sperrTitel : 'Löschen' ?>">
                    <button type="button" class="btn btn-sm btn-outline-danger" style="padding:.2rem .4rem;"
                            data-bs-toggle="modal" data-bs-target="#feldLoeschen"
                            data-id="<?= $fid ?>" data-label="<?= $h($f['label']) ?>" data-inuse="<?= $inuse ?>"
                            <?= $gesperrt ?>>
                        <i class="bi bi-trash"></i>
                    </button>
                </span>
            </div>
            <?php if ($formular === (string)$fid): ?>
            <?= $feldFormular($fid) ?>
            <?php endif; ?>
            <?php endforeach; ?>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <?php if ($formular === $feldNeu): ?>
        <div class="rounded mt-3" style="border:1px solid var(--frame-color);">
            <?= $feldFormular(null) ?>
        </div>
        <?php elseif ($formular === ''): ?>
        <?php // Waehrend ein Feld bearbeitet wird, keine weiteren Aktionen -- wie in Angular ?>
        <div class="d-flex gap-2 mt-3">
            <a class="btn btn-sm fw-semibold btn-app-primary"
               href="<?= APP_BASE . $h($modul_url) ?>?<?= $h(http_build_query(array_filter(['kartei' => $gewaehltId, 'feld' => $feldNeu, 'zuletzt' => $zuletzt], 'strlen'))) ?>#feld-neu">
                <i class="bi bi-plus-lg me-1"></i>Zufügen
            </a>
            <a class="btn btn-sm btn-outline-secondary" href="<?= APP_BASE . $h($modul_url) ?>?kartei=<?= $gewaehltId ?>">
                <i class="bi bi-arrow-clockwise me-1"></i>Auffrischen
            </a>
        </div>
        <?php endif; ?>

        <datalist id="feldBereiche">
            <?php foreach ($bereiche as $b): ?>
            <option value="<?= $h($b) ?>"></option>
            <?php endforeach; ?>
        </datalist>

        <?php endif; ?>
        <?php endif; ?>
    </section>

</div>
</div>

<?php
// ---------------------------------------------------------------------------
// Dialoge: Neue Kartei / Kartei bearbeiten -- gleicher Inhalt, nur die id
// (leer = neu) und der Titel unterscheiden sich
// ---------------------------------------------------------------------------
$karteiInhalt = static fn(string $praefix): string => '
    <input type="hidden" name="id" data-feld="id">
    ' . $auswahlFeld . '
    <div class="mb-3">
        <label class="form-label" for="' . $praefix . 'Name">' . $h($karteiFelder['karteiname']['bezeichnung']) . ' <span class="text-danger">*</span></label>
        <input type="text" class="form-control" id="' . $praefix . 'Name" name="karteiname" data-feld="karteiname"
               autocomplete="off"' . Pruefung::htmlAttribute($karteiFelder, 'karteiname') . '>
    </div>
    <div class="mb-0">
        <label class="form-label" for="' . $praefix . 'Beschreibung">' . $h($karteiFelder['beschreibung']['bezeichnung']) . ' für den Empfänger des Formulars</label>
        <input type="text" class="form-control" id="' . $praefix . 'Beschreibung" name="beschreibung" data-feld="beschreibung"
               autocomplete="off" aria-describedby="' . $praefix . 'Hinweis"' . Pruefung::htmlAttribute($karteiFelder, 'beschreibung') . '>
        <div class="form-text" id="' . $praefix . 'Hinweis">
            <i class="bi bi-eye me-1"></i>Der Empfänger sieht auf dem Formular den Namen dieser Kartei
            als Überschrift und direkt darunter diesen Einleitungstext.
        </div>
    </div>';

$fussSpeichern = '
    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Abbrechen</button>
    <button type="submit" class="btn fw-semibold btn-app-primary"><i class="bi bi-check-lg me-1"></i>Speichern</button>';

echo View::komponente('modal', [
    'id'          => 'karteiNeu',
    'titel'       => 'Neue Kartei',
    'icon'        => 'bi-folder-plus',
    'kopfPrimaer' => true,
    'formAction'  => $modul_url . '/kartei-speichern',
    'inhalt'      => $karteiInhalt('karteiNeu'),
    'fuss'        => $fussSpeichern,
]);

echo View::komponente('modal', [
    'id'          => 'karteiBearbeiten',
    'titel'       => 'Kartei bearbeiten',
    'icon'        => 'bi-pencil-square',
    'kopfPrimaer' => true,
    'formAction'  => $modul_url . '/kartei-speichern',
    'inhalt'      => $karteiInhalt('karteiBearbeiten'),
    'fuss'        => $fussSpeichern,
]);

// ---------------------------------------------------------------------------
// Dialog: Kartei loeschen bestaetigen
// ---------------------------------------------------------------------------
echo View::komponente('modal', [
    'id'          => 'karteiLoeschen',
    'titel'       => 'Kartei löschen',
    'icon'        => 'bi-trash',
    'iconKlasse'  => 'text-danger',
    'formAction'  => $modul_url . '/kartei-loeschen',
    'inhalt'      => '
        <input type="hidden" name="id" data-feld="id">
        ' . $auswahlFeld . '
        <p class="mb-0">Soll die Kartei <strong data-feld="karteiname"></strong> wirklich gelöscht werden?
        Alle Felder dieser Kartei und alle dazu ausgefüllten Formulare werden mitgelöscht.</p>',
    'fuss'        => '
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Abbrechen</button>
        <button type="submit" class="btn btn-danger fw-semibold"><i class="bi bi-trash me-1"></i>Löschen</button>',
]);

// ---------------------------------------------------------------------------
// Dialog: Feld loeschen bestaetigen -- Zusatzhinweis, wenn es gespeicherte
// Werte gibt (data-inuse > 0)
// ---------------------------------------------------------------------------
echo View::komponente('modal', [
    'id'          => 'feldLoeschen',
    'titel'       => 'Feld löschen',
    'icon'        => 'bi-trash',
    'iconKlasse'  => 'text-danger',
    'formAction'  => $modul_url . '/feld-loeschen',
    'inhalt'      => '
        <input type="hidden" name="id" data-feld="id">
        ' . $auswahlFeld . '
        <p class="mb-0">Das Feld <strong data-feld="label"></strong> wirklich löschen?</p>
        <div class="text-danger small mt-2 d-none" data-inuse-hinweis>
            <i class="bi bi-exclamation-triangle me-1"></i>Für dieses Feld liegen bereits ausgefüllte
            Werte vor – sie werden mitgelöscht.
        </div>',
    'fuss'        => '
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Abbrechen</button>
        <button type="submit" class="btn btn-danger fw-semibold"><i class="bi bi-trash me-1"></i>Löschen</button>',
]);
?>
<script>
// Feld-Formular: Optionen nur bei den Arten, die welche brauchen -- dann Pflicht
document.querySelectorAll('.feld-formular').forEach(function (form) {
    var arten   = form.dataset.mitOptionen.split(',');
    var typ     = form.querySelector('[name="proptyp"]');
    var bereich = form.querySelector('.feld-optionen');
    var feld    = bereich.querySelector('input');
    function abgleichen() {
        var noetig = arten.indexOf(typ.value) !== -1;
        bereich.classList.toggle('d-none', !noetig);
        feld.required = noetig;
    }
    typ.addEventListener('change', abgleichen);
    abgleichen();
    // Geoeffnetes Formular sichtbar machen und Fokus setzen
    form.closest('[id]').scrollIntoView({ block: 'nearest' });
    form.querySelector('[name="label"]').focus();
});

// Loeschdialog Feld: Hinweis nur bei gespeicherten Werten
document.getElementById('feldLoeschen').addEventListener('show.bs.modal', function (event) {
    var d = event.relatedTarget.dataset;
    this.querySelectorAll('[data-feld]').forEach(function (el) {
        if (el.tagName === 'INPUT') { el.value = d[el.dataset.feld] || ''; } else { el.textContent = d[el.dataset.feld] || ''; }
    });
    this.querySelector('[data-inuse-hinweis]').classList.toggle('d-none', !(parseInt(d.inuse, 10) > 0));
});

// Fuellt die Dialoge aus den data-Attributen des ausloesenden Buttons.
// "Neue Kartei" hat keine -- alle Felder werden dann geleert.
document.querySelectorAll('#karteiNeu, #karteiBearbeiten, #karteiLoeschen').forEach(function (modal) {
    modal.addEventListener('show.bs.modal', function (event) {
        var d = (event.relatedTarget && event.relatedTarget.dataset) || {};
        modal.querySelectorAll('[data-feld]').forEach(function (el) {
            if (el.tagName === 'INPUT') {
                el.value = d[el.dataset.feld] || '';
            } else {
                el.textContent = d[el.dataset.feld] || '';
            }
        });
    });
    // Fokus ins erste Eingabefeld, sobald der Dialog offen ist
    modal.addEventListener('shown.bs.modal', function () {
        var erstes = modal.querySelector('input[type="text"]');
        if (erstes) { erstes.focus(); }
    });
});
</script>
