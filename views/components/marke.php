<?php
// views/components/marke.php
// Logo des Kunden (custom/assets/logo.*), ersatzweise Symbol und APP_NAME.

use Core\Asset;

$logo = Asset::url('logo');
?>
<?php if ($logo !== null): ?>
<img class="marke-logo" src="<?= htmlspecialchars($logo) ?>" alt="<?= htmlspecialchars(APP_NAME) ?>">
<?php else: ?>
<i class="bi bi-grid-3x3-gap-fill"></i>
<span><?= htmlspecialchars(APP_NAME) ?></span>
<?php endif; ?>
