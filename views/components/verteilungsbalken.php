<?php
// views/components/verteilungsbalken.php
// Eine Zeile einer Verteilung: Bezeichnung, Balken, Anzahl und Prozent.
//
// Aufruf:  View::komponente('verteilungsbalken', [...])
//
// Variablen:
//   $label   string  Bezeichnung des Wertes, Klartext (Pflicht)
//   $anzahl  int     Haeufigkeit (Pflicht)
//   $basis   int     Bezugsgroesse der Prozente, 0 = keine Prozente (Pflicht)
//   $hinweis string  Zusatz unter der Bezeichnung, Klartext (optional)

$hinweis = (string)($hinweis ?? '');
$prozent = $basis > 0 ? (int)round($anzahl * 100 / $basis) : 0;
// Balken bei Mehrfachnennung nie breiter als die Zeile
$breite  = min(100, $prozent);
?>
<div class="mb-2">
    <div class="d-flex justify-content-between align-items-baseline gap-2 small">
        <span class="text-break<?= $anzahl === 0 ? ' text-muted' : '' ?>" style="min-width:0;">
            <?= htmlspecialchars((string)$label) ?>
            <?php if ($hinweis !== ''): ?>
            <span class="d-block text-muted fst-italic"><?= htmlspecialchars($hinweis) ?></span>
            <?php endif; ?>
        </span>
        <span class="text-nowrap fw-semibold" style="color:var(--text-color);">
            <?= (int)$anzahl ?><?php if ($basis > 0): ?> <span class="text-muted fw-normal">· <?= $prozent ?> %</span><?php endif; ?>
        </span>
    </div>
    <div class="progress" style="height:.5rem;background:var(--surface-muted);" role="progressbar"
         aria-label="<?= htmlspecialchars((string)$label) ?>" aria-valuenow="<?= $prozent ?>" aria-valuemin="0" aria-valuemax="100">
        <div class="progress-bar" style="width:<?= $breite ?>%;background:var(--primary-color);"></div>
    </div>
</div>
