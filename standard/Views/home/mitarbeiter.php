<?php
// standard/Views/home/mitarbeiter.php
// Mitarbeiterportal -- Login per Modal, danach Modulauswahl.
// Nur direkt per URL /mitarbeiter erreichbar.
// Reiner Content-HTML -- kein DOCTYPE, kein Layout-Include.
//
// Modul-Links werden aus dem Portal-Praefix gebaut (core/Portal.php) -- kein
// Portalpfad wird hier ausgeschrieben.

use Core\Portal;
use Core\View;

$eingeloggt = !empty($_COOKIE['jwt_token']);
$benutzer   = $_COOKIE['jwt_user'] ?? '';

$modulBasis     = Portal::praefix($portal ?? 'mitarbeiter');
$registrierLink = Portal::registrierung($portal ?? 'mitarbeiter');

// Kacheln der Module (views/components/kachel.php) -- Texte sind Klartext,
// die Komponente maskiert sie selbst.
$module = [
    ['icon' => 'bi-truck',      'titel' => 'Einsätze',             'text' => 'Alle Einsätze als Tabelle anzeigen.',               'href' => $modulBasis . '/einsatz'],
    ['icon' => 'bi-upload',     'titel' => 'Anmietimport',         'text' => 'JSON-Datei importieren (ANMIET/ANMIETPOS).',        'href' => $modulBasis . '/anmietimport'],
    ['icon' => 'bi-people',     'titel' => 'Registrierungen',      'text' => 'Portalzugänge und Rollenvorlagen verwalten.',       'href' => $modulBasis . '/registrierungen'],
    ['icon' => 'bi-ui-checks',  'titel' => 'Kartei-Konfiguration', 'text' => 'Karteien (Formulare) und ihre Felder definieren.', 'href' => $modulBasis . '/kartei-konfiguration'],
    ['icon' => 'bi-bar-chart',  'titel' => 'Fragebogen-Auswertung', 'text' => 'Verteilung der Antworten je Kartei auswerten.',    'href' => $modulBasis . '/fragebogen-auswertung'],
];
?>
<div class="px-3 py-5 py-lg-6">
    <div class="container">
        <div class="row justify-content-center text-center">
            <div class="col-12 col-lg-8">

                <div class="mb-4">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle"
                          style="width:88px;height:88px;background:var(--primary-color-light);">
                        <i class="bi bi-grid-3x3-gap-fill" style="font-size:2.4rem;color:var(--text-color);"></i>
                    </span>
                </div>

                <h1 class="display-5 fw-bold mb-3" style="color:var(--text-color);">
                    Mitarbeiterportal
                </h1>

                <?php if ($eingeloggt): ?>

                    <p class="lead text-muted mb-4">
                        Sie sind als <strong style="color:var(--primary-color-dark);"><?= htmlspecialchars($benutzer) ?></strong>
                        angemeldet. W&auml;hlen Sie ein Modul.
                    </p>
                    <?php // portal=mitarbeiter ist Pflicht -- ohne den Parameter landet
                          // der Logout im Kundenportal (Default des AuthControllers). ?>
                    <form method="POST" action="<?= APP_BASE ?>/logout?portal=mitarbeiter" class="m-0">
                        <button type="submit" class="btn btn-lg fw-semibold btn-app-primary">
                            <i class="bi bi-box-arrow-right me-1"></i>Abmelden
                        </button>
                    </form>

                    <h2 class="h6 fw-bold text-uppercase text-muted mt-5 mb-3" style="letter-spacing:.06em;">Module</h2>
                    <div class="row g-3 text-start">
                        <?php foreach ($module as $modul): ?>
                        <div class="col-12 col-md-6 col-lg-4">
                            <?= View::komponente('kachel', $modul) ?>
                        </div>
                        <?php endforeach; ?>
                    </div>

                <?php else: ?>

                    <p class="lead text-muted mb-4">
                        Interner Bereich. Melden Sie sich mit Ihrem Mitarbeiterkonto an,
                        um auf die Module zuzugreifen.
                    </p>
                    <button type="button" class="btn btn-lg fw-semibold btn-app-primary"
                            data-bs-toggle="modal" data-bs-target="#loginModal">
                        <i class="bi bi-box-arrow-in-right me-1"></i>Jetzt anmelden
                    </button>

                    <p class="text-muted mt-4 mb-0">
                        Noch kein Portalzugang?
                        <a href="<?= APP_BASE . $registrierLink ?>"
                           style="color:var(--primary-color-dark);">
                            <i class="bi bi-person-badge me-1"></i>Als Mitarbeiter registrieren
                        </a>
                    </p>

                <?php endif; ?>

            </div>
        </div>
    </div>
</div>
