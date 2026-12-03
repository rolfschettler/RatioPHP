<?php
// standard/Views/home/index.php
// Kundenportal -- Startbildschirm: Bildkopf (Logo, Konto), Begruessung,
// Schnellzugriff und Funktionslisten (beides nur angemeldet).
// Ersetzt auf dieser Seite den Header (HomeController: ohne_header).
// Kein Verweis auf das Mitarbeiterportal.
// Reiner Content-HTML -- kein DOCTYPE, kein Layout-Include.

use Core\Meldungen;
use Core\Portal;
use Core\View;

$portal     = $portal ?? Portal::DEFAULT;
$eingeloggt = !empty($_COOKIE['jwt_token']);

$stunde = (int)(new DateTime('now', new DateTimeZone('Europe/Berlin')))->format('G');
$gruss  = $stunde < 11 ? 'Guten Morgen' : ($stunde < 18 ? 'Guten Tag' : 'Guten Abend');

// Funktionen des Portals. Neues Modul: hier 'pfad' (unterhalb des Praefix)
// eintragen. pfad null = noch nicht vorhanden, Anzeige "bald" ohne Link.
$funktionen = [
    'angebote'   => ['icon' => 'bi-compass',   'titel' => 'Reiseangebote',    'kurz' => 'Angebote', 'text' => 'Neue Ziele und Termine',        'pfad' => null],
    'kontakt'    => ['icon' => 'bi-chat',      'titel' => 'Kontakt',          'kurz' => 'Kontakt',  'text' => 'Fragen an unser Reisebüro',     'pfad' => null],
    'reisen'     => ['icon' => 'bi-bus-front', 'titel' => 'Meine Reisen',     'kurz' => 'Reisen',   'text' => 'Gebuchte und frühere Reisen',   'pfad' => null],
    'daten'      => ['icon' => 'bi-person',    'titel' => 'Meine Daten',      'kurz' => 'Daten',    'text' => 'Anschrift prüfen und ändern',   'pfad' => '/adresse'],
    'unterlagen' => ['icon' => 'bi-file-text', 'titel' => 'Meine Unterlagen', 'kurz' => 'Belege',   'text' => 'Bestätigungen und Rechnungen',  'pfad' => null],
];
$url = static fn(array $f): string => APP_BASE . Portal::praefix($portal) . $f['pfad'];

$schnell = ['angebote', 'reisen', 'daten', 'kontakt'];
$gruppen = [
    'Entdecken'   => ['angebote', 'kontakt'],
    'Ihr Bereich' => ['reisen', 'daten', 'unterlagen'],
];
?>
<div class="start">

    <?= View::komponente('bildkopf', ['portal' => $portal]) ?>

    <?php
    // Erfolgsmeldung fuer einen Gast = gerade registriert, aber NICHT angemeldet.
    // Das muss unuebersehbar sein: die Begruessungskarte selbst sagt es, statt
    // einer Meldung darunter.
    $neuRegistriert = !$eingeloggt && Meldungen::hat(Meldungen::ERFOLG)
        ? array_keys(Meldungen::hole(Meldungen::ERFOLG))
        : [];
    ?>
    <div class="start-inhalt">
        <section class="start-karte<?= $neuRegistriert ? ' start-karte-anmelden' : '' ?>">
            <?php if ($neuRegistriert): ?>
            <h1>Bitte melden Sie sich jetzt an</h1>
            <p role="status">
                <?php foreach ($neuRegistriert as $meldung): ?>
                <span class="start-erfolg"><i class="bi bi-check-circle-fill me-1"></i><?= htmlspecialchars($meldung) ?></span>
                <?php endforeach; ?>
                Sie sind noch nicht angemeldet.
            </p>
            <div class="start-zutritt">
                <button type="button" class="btn btn-app-primary" data-bs-toggle="modal" data-bs-target="#loginModal">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Jetzt anmelden
                </button>
            </div>
            <?php elseif ($eingeloggt): ?>
            <h1><?= $gruss ?></h1>
            <p>Was möchten Sie heute erledigen?</p>
            <nav class="start-schnell" aria-label="Schnellzugriff">
                <?php foreach ($schnell as $key): $f = $funktionen[$key]; ?>
                <?php if ($f['pfad'] !== null): ?>
                <a href="<?= $url($f) ?>"><i class="bi <?= $f['icon'] ?>"></i><?= $f['kurz'] ?></a>
                <?php else: ?>
                <div><i class="bi <?= $f['icon'] ?>"></i><?= $f['kurz'] ?><small>bald</small></div>
                <?php endif; ?>
                <?php endforeach; ?>
            </nav>
            <?php else: ?>
            <h1>Ihre Reisen, immer dabei</h1>
            <p>Angebote ansehen, Buchungen im Blick behalten, Daten selbst pflegen.</p>
            <div class="start-zutritt">
                <button type="button" class="btn btn-app-primary" data-bs-toggle="modal" data-bs-target="#loginModal">Anmelden</button>
                <a class="btn btn-outline-secondary" href="<?= APP_BASE . Portal::registrierung($portal) ?>">Konto anlegen</a>
            </div>
            <?php endif; ?>
        </section>

        <?php // Hier abgeholt, damit die Meldung nicht ueber dem Bild erscheint ?>
        <?= View::komponente('meldungen', ['art' => Meldungen::ERFOLG, 'klasse' => 'mt-3 mb-0', 'schliessbar' => true]) ?>

        <?php // Funktionslisten nur fuer angemeldete Kunden ?>
        <?php if ($eingeloggt): ?>
        <div class="start-spalten">
            <?php foreach ($gruppen as $ueberschrift => $keys): ?>
            <section>
                <h2><?= $ueberschrift ?></h2>
                <div class="start-liste">
                    <?php foreach ($keys as $key): $f = $funktionen[$key]; $link = $f['pfad'] !== null; ?>
                    <<?= $link ? 'a href="' . $url($f) . '"' : 'div' ?> class="start-zeile">
                        <i class="bi <?= $f['icon'] ?>"></i>
                        <span><b><?= $f['titel'] ?></b><small><?= $f['text'] ?></small></span>
                        <?php if (!$link): ?><em>bald</em>
                        <?php else: ?><i class="bi bi-chevron-right text-muted"></i>
                        <?php endif; ?>
                    </<?= $link ? 'a' : 'div' ?>>
                    <?php endforeach; ?>
                </div>
            </section>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>
