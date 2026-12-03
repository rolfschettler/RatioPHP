<?php
// views/components/bildkopf.php
// Bildkopf des Kundenportals: Startbild, Logo und Konto bzw. Anmelden.
// Ersetzt den Header auf Seiten mit 'ohne_header' => true. Keine Feature-Links.
//
// Aufruf:  View::komponente('bildkopf', ['portal' => $portal])

use Core\Asset;
use Core\Portal;
use Core\View;

$portal     = Portal::name($portal ?? Portal::DEFAULT);
$eingeloggt = !empty($_COOKIE['jwt_token']);
$startbild  = Asset::url('startbild');
?>
<div class="start-kopf"<?php if ($startbild !== null): ?> style="background-image:url('<?= htmlspecialchars($startbild, ENT_QUOTES) ?>');"<?php endif; ?>>
    <div class="start-leiste">
        <a class="start-marke" href="<?= APP_BASE . Portal::start($portal) ?>">
            <?= View::komponente('marke') ?>
        </a>
        <?php if ($eingeloggt): ?>
        <div class="dropdown">
            <button type="button" class="start-konto angemeldet" data-bs-toggle="dropdown" aria-label="Konto">
                <i class="bi bi-person"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text small text-muted"><?= htmlspecialchars($_COOKIE['jwt_user'] ?? '') ?></span></li>
                <li>
                    <?php // Abmelden nur per POST (AuthController::logout) ?>
                    <form method="POST" action="<?= APP_BASE ?>/logout?portal=<?= rawurlencode($portal) ?>" class="m-0">
                        <button type="submit" class="dropdown-item">
                            <i class="bi bi-box-arrow-right me-2"></i>Abmelden
                        </button>
                    </form>
                </li>
            </ul>
        </div>
        <?php else: ?>
        <button type="button" class="start-konto" data-bs-toggle="modal" data-bs-target="#loginModal">Anmelden</button>
        <?php endif; ?>
    </div>
</div>
