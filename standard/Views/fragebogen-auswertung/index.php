<?php
// standard/Views/fragebogen-auswertung/index.php
// Fragebogen-Auswertung -- je Feld der Kartei die Verteilung der Antworten.
// Reiner Content-HTML, kein Layout. Auswahl (Kartei, Datum, Umfang) steht
// in der Toolbar.

use Core\View;

/** @var array|null $gewaehlt    ausgewaehlte Kartei oder null */
/** @var string     $tag         gewaehlter Tag YYYY-MM-DD, '' = alle Daten */
/** @var string     $umfang      'abgeschlossen' oder '' (alle mit Antworten) */
/** @var array|null $zahlen      ausgestellt, beantwortet, abgeschlossen, basis */
/** @var array      $gruppen     [bereich|null, felder[]] -- je Feld 'auswertung' */
/** @var bool       $fehler      Daten konnten nicht geladen werden (gemeldet) */
/** @var array      $proptypen   proptyp => [label, icon] */
/** @var string     $ohneBereich Gruppenname fuer Felder ohne Bereich */
/** @var string     $konfig_url  Pfad der Kartei-Konfiguration ohne APP_BASE */

$h = static fn($v): string => htmlspecialchars((string)($v ?? ''), ENT_QUOTES);

$hinweisBox = static fn(string $text): string =>
    '<div class="text-muted p-4 text-center rounded" style="border:1px dashed var(--border-color);">' . $text . '</div>';

$basis = (int)($zahlen['basis'] ?? 0);
?>
<div class="container-fluid py-3" style="max-width:1600px;">

<?php if ($gewaehlt === null): ?>
    <?= $hinweisBox('Bitte oben eine Kartei auswählen.') ?>

<?php elseif ($fehler): ?>
    <?= $hinweisBox('Die Auswertung konnte nicht geladen werden.') ?>

<?php else: ?>

    <!-- Kennzahlen des gewaehlten Zeitraums -->
    <div class="row g-2 mb-3">
        <?php foreach ([
            ['Ausgestellt',     $zahlen['ausgestellt'],   'bi-envelope'],
            ['Mit Antworten',   $zahlen['beantwortet'],   'bi-pencil-square'],
            ['Abgeschlossen',   $zahlen['abgeschlossen'], 'bi-check2-circle'],
        ] as [$titel, $wert, $icon]): ?>
        <div class="col-4 col-lg-3 col-xxl-2">
            <div class="rounded px-3 py-2 h-100" style="background:var(--surface-muted);border:1px solid var(--border-color);">
                <div class="small text-muted"><i class="bi <?= $icon ?> me-1"></i><?= $h($titel) ?></div>
                <div class="fs-4 fw-bold" style="color:var(--text-color);"><?= (int)$wert ?></div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <?php if ($basis === 0): ?>
        <?= $hinweisBox($umfang === 'abgeschlossen'
            ? 'Für diese Auswahl gibt es noch keine abgeschlossenen Fragebögen.'
            : 'Für diese Auswahl gibt es noch keine beantworteten Fragebögen.') ?>

    <?php elseif ($gruppen === []): ?>
        <?= $hinweisBox('Diese Kartei hat keine Felder. <a href="' . APP_BASE . $h($konfig_url) . '?kartei=' . (int)$gewaehlt['id'] . '">Zur Kartei-Konfiguration</a>') ?>

    <?php else: ?>
    <p class="small text-muted mb-3">
        Ausgewertet: <strong><?= $basis ?></strong> <?= $basis === 1 ? 'Fragebogen' : 'Fragebögen' ?>
        <?= $umfang === 'abgeschlossen' ? '(nur abgeschlossene)' : '(alle mit Antworten)' ?>.
        Prozentwerte beziehen sich jeweils auf die Fragebögen, in denen das Feld beantwortet wurde.
    </p>

    <?php foreach ($gruppen as $gruppe): ?>
    <h2 class="h6 fw-bold text-uppercase text-muted mt-4 mb-2" style="letter-spacing:.06em;">
        <?= $h($gruppe['bereich'] ?? $ohneBereich) ?>
    </h2>
    <div class="row g-3">
        <?php foreach ($gruppe['felder'] as $feld):
            $a    = $feld['auswertung'];
            $typ  = $proptypen[strtoupper((string)($feld['proptyp'] ?? ''))] ?? ['label' => (string)($feld['proptyp'] ?? ''), 'icon' => 'bi-question-square'];
            $n    = (int)$a['n'];
        ?>
        <div class="col-12 col-lg-6 col-xxl-4">
            <div class="rounded h-100" style="border:1px solid var(--frame-color);">
                <div class="px-3 py-2 d-flex justify-content-between align-items-start gap-2"
                     style="background:var(--surface-muted);border-bottom:1px solid var(--border-color);">
                    <div style="min-width:0;">
                        <div class="fw-semibold text-break" style="color:var(--text-color);"><?= $h($feld['label']) ?></div>
                        <div class="small text-muted">
                            <i class="bi <?= $h($typ['icon']) ?> me-1"></i><?= $h($typ['label']) ?>
                        </div>
                    </div>
                    <span class="badge rounded-pill text-nowrap" style="background:var(--primary-color-light);color:var(--text-color);"
                          title="beantwortet in <?= $n ?> von <?= $basis ?> Fragebögen">
                        <?= $n ?> / <?= $basis ?>
                    </span>
                </div>

                <div class="p-3">
                <?php if ($n === 0): ?>
                    <div class="small text-muted">Keine Antworten.</div>
                <?php else: ?>

                    <?php if ($a['kennzahlen'] !== []): ?>
                    <div class="d-flex flex-wrap gap-3 mb-3">
                        <?php foreach ($a['kennzahlen'] as $k): ?>
                        <div>
                            <div class="small text-muted"><?= $h($k['label']) ?></div>
                            <div class="fw-bold" style="color:var(--text-color);"><?= $h($k['wert']) ?></div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($a['liste']): ?>
                    <details>
                        <summary class="small" style="color:var(--primary-color-dark);cursor:pointer;">
                            <?= count($a['zeilen']) === 1 ? '1 Antwort anzeigen' : count($a['zeilen']) . ' verschiedene Antworten anzeigen' ?>
                        </summary>
                        <ul class="list-unstyled small mt-2 mb-0">
                            <?php foreach ($a['zeilen'] as $z): ?>
                            <li class="d-flex justify-content-between gap-2 py-1" style="border-bottom:1px solid var(--border-color);">
                                <span class="text-break" style="min-width:0;"><?= nl2br($h($z['label'])) ?></span>
                                <?php if ($z['anzahl'] > 1): ?>
                                <span class="badge rounded-pill align-self-start" style="background:var(--primary-color-light);color:var(--text-color);"><?= (int)$z['anzahl'] ?>×</span>
                                <?php endif; ?>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </details>
                    <?php else: ?>
                        <?php foreach ($a['zeilen'] as $z): ?>
                        <?= View::komponente('verteilungsbalken', [
                            'label'   => $z['label'],
                            'anzahl'  => (int)$z['anzahl'],
                            'basis'   => $n,
                            'hinweis' => $z['fremd'] ? 'nicht mehr in der Optionsliste' : '',
                        ]) ?>
                        <?php endforeach; ?>
                        <?php if ($a['mehrfach']): ?>
                        <div class="small text-muted mt-2">Mehrfachauswahl – die Summe kann über 100 % liegen.</div>
                        <?php endif; ?>
                    <?php endif; ?>

                <?php endif; ?>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
    <?php endforeach; ?>
    <?php endif; ?>

<?php endif; ?>
</div>
