<?php
// standard/Views/adresse/index.php
// Eigene Adresse bearbeiten (Kundenportal) -- schreibt ueber
// /adressen/updateadressen. Die Kennziffer steht NICHT im Formular, der
// Controller nimmt sie aus dem Token.
// Geruest: views/components/unterseite.php.
// Reiner Content-HTML -- kein DOCTYPE, kein Layout-Include.
//
// Variablen aus dem AdresseController:
//   $felder           Feld-Definitionen (aus RegistrierungController::FELDER)
//                     -- Beschriftung, Pflicht und Grenzen jedes Feldes
//   $eingaben         aktuelle Werte (aus der Datenbank bzw. dem POST)
//   $hinweis          Text statt des Formulars, wenn es nichts zu bearbeiten gibt
//   $formular_action  Ziel des Formulars

use Core\Portal;
use Core\Pruefung;
use Core\View;

$portal   = $portal   ?? Portal::DEFAULT;
$eingaben = $eingaben ?? [];
$felder   = $felder   ?? [];
$hinweis  = $hinweis  ?? null;
$aktion   = $formular_action ?? '';

/** Gibt einen Eingabewert HTML-sicher zurueck. */
$wert = static function (string $feld) use ($eingaben): string {
    return htmlspecialchars((string)($eingaben[$feld] ?? ''), ENT_QUOTES);
};

/** Label aus der Feld-Definition -- Pflichtfelder mit Stern. */
$label = static function (string $feld, string $id) use ($felder): string {
    $def = $felder[$feld] ?? [];
    return '<label for="' . $id . '" class="form-label">'
         . htmlspecialchars($def['bezeichnung'] ?? $feld)
         . (!empty($def['pflicht']) ? ' <span class="text-danger">*</span>' : '')
         . '</label>';
};

/** maxlength und required aus der Feld-Definition. */
$attr = static fn(string $feld): string => Pruefung::htmlAttribute($felder, $feld);

ob_start();
?>
<?php if ($hinweis !== null): ?>

<section class="unter-block">
    <p class="mb-0"><i class="bi bi-info-circle me-2"></i><?= htmlspecialchars($hinweis) ?></p>
</section>

<?php else: ?>

<form method="POST" action="<?= APP_BASE . $aktion ?>">
    <section class="unter-block">
        <h2>Name</h2>
        <div class="row g-3">
            <div class="col-12 col-sm-4">
                <?= $label('anrede', 'adrAnrede') ?>
                <select class="form-select" id="adrAnrede" name="anrede"<?= $attr('anrede') ?>>
                    <option value="">Bitte w&auml;hlen</option>
                    <?php foreach ($felder['anrede']['auswahl'] as $anrede): ?>
                    <option value="<?= htmlspecialchars($anrede, ENT_QUOTES) ?>"
                        <?= ($eingaben['anrede'] ?? '') === $anrede ? 'selected' : '' ?>>
                        <?= htmlspecialchars($anrede) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-sm-4">
                <?= $label('name1', 'adrName1') ?>
                <input type="text" class="form-control" id="adrName1" name="name1"
                       value="<?= $wert('name1') ?>"<?= $attr('name1') ?> autocomplete="given-name">
            </div>
            <div class="col-12 col-sm-4">
                <?= $label('name2', 'adrName2') ?>
                <input type="text" class="form-control" id="adrName2" name="name2"
                       value="<?= $wert('name2') ?>"<?= $attr('name2') ?> autocomplete="family-name">
            </div>
        </div>
    </section>

    <section class="unter-block">
        <h2>Anschrift</h2>
        <div class="row g-3">
            <div class="col-12">
                <?= $label('strasse', 'adrStrasse') ?>
                <input type="text" class="form-control" id="adrStrasse" name="strasse"
                       value="<?= $wert('strasse') ?>"<?= $attr('strasse') ?> autocomplete="street-address">
            </div>
            <div class="col-4">
                <?= $label('plz', 'adrPlz') ?>
                <input type="text" class="form-control" id="adrPlz" name="plz"
                       value="<?= $wert('plz') ?>"<?= $attr('plz') ?> autocomplete="postal-code">
            </div>
            <div class="col-8">
                <?= $label('ort', 'adrOrt') ?>
                <input type="text" class="form-control" id="adrOrt" name="ort"
                       value="<?= $wert('ort') ?>"<?= $attr('ort') ?> autocomplete="address-level2">
            </div>
        </div>
    </section>

    <div class="unter-aktionen">
        <a class="btn btn-outline-secondary" href="<?= APP_BASE . Portal::start($portal) ?>">Abbrechen</a>
        <button type="submit" class="btn btn-app-primary">Speichern</button>
    </div>
</form>

<?php endif; ?>
<?php
echo View::komponente('unterseite', [
    'portal' => $portal,
    'titel'  => 'Meine Adresse',
    'text'   => 'Name und Anschrift prüfen und ändern.',
    'inhalt' => ob_get_clean(),
]);
