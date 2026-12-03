<?php
// views/components/unterseite.php
// Geruest aller Unterseiten des Kundenportals: flacher Bildkopf, Titelkarte
// mit Zurueck-Pfeil, Erfolgsmeldung, Inhalt. Controller: 'ohne_header' => true.
//
// Aufruf:  View::komponente('unterseite', [...])
//
// Variablen:
//   $portal  string  Portal der Seite
//   $titel   string  Seitentitel, Klartext
//   $text    string  ein erklaerender Satz, Klartext
//   $inhalt  string  fertiges HTML, ueblicherweise Bloecke mit .unter-block

use Core\Meldungen;
use Core\Portal;
use Core\View;
?>
<div class="start unter">
    <?= View::komponente('bildkopf', ['portal' => $portal]) ?>

    <div class="start-inhalt">
        <section class="start-karte unter-titel">
            <a class="unter-zurueck" href="<?= APP_BASE . Portal::start($portal) ?>" aria-label="Zurück zur Startseite">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h1><?= htmlspecialchars($titel) ?></h1>
                <p><?= htmlspecialchars($text) ?></p>
            </div>
        </section>

        <?php // Hier abgeholt, damit die Meldung nicht ueber dem Bild erscheint ?>
        <?= View::komponente('meldungen', ['art' => Meldungen::ERFOLG, 'klasse' => 'mt-3 mb-0', 'schliessbar' => true]) ?>

        <?= $inhalt ?>
    </div>
</div>
