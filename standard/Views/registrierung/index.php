<?php
// standard/Views/registrierung/index.php
// Registrierungsformular fuer ALLE Portale -- legt per
// /registrierung/insertregistrierunglocal eine Adresse (ADRESSEN) und die
// Registrierung (REGISTRIERUNG) an.
// Reiner Content-HTML -- kein DOCTYPE, kein Layout-Include.
//
// Gesteuert wird die Variante ueber die Variablen aus dem Controller:
//   $formular_action      Ziel des Formulars (portalabhaengig)
//   $mitarbeiter_pruefung true -> Block mit USERS-Zugangsdaten (Nachweis).
//                         Das dort eingegebene Mitarbeiterpasswort ist
//                         gleichzeitig das Portalpasswort -- kein eigenes
//                         Passwortfeld, keine Wiederholung.
//   $personalstamm        true -> Kurzzeichen des Personalstamms abfragen
//                         (Fahrer) -- Abgleich mit name1/name2 im Endpunkt.
//   $adressdaten         true -> Anrede, Anschrift, Telefon, Kundennummer.
//                         Nur bei typ=kunde; bei jedem anderen typ legt der
//                         Endpunkt keine Adresse an und ignoriert die Felder.
//   $namensfelder         true -> Vorname und Nachname abfragen.
//   $eigenes_passwort     true -> Passwort + Wiederholung abfragen.
//   $username_aus         'email'     -> E-Mail-Feld (Kunde)
//                         'eingabe'   -> frei gewaehlter Benutzername
//                                        (Mitarbeiter, Fahrer)
//   $live_pruefung        true -> Verfuegbarkeit waehrend der Eingabe pruefen.
//   $email_optional       true -> freiwillige E-Mail-Adresse (Mitarbeiter,
//                         Fahrer) -- landet in REGISTRIERUNG.email.
//
//   $felder               Feld-Definitionen (RegistrierungController::FELDER)
//                         -- Beschriftung, Pflicht und Grenzen JEDES Feldes.
//                         Dieselben Definitionen prueft der Controller; hier
//                         steht deshalb keine Grenze und kein Label im Klartext.
//   $unterseite           true -> Unterseiten-Geruest des Kundenportals (Bloecke,
//                         Bildkopf). Aendert nur das Aussehen -- Felder und
//                         Namen sind in beiden Darstellungen dieselben.
//
// name1 = Vorname, name2 = Nachname bzw. Firma. Bei typ=kunde Adressdaten,
// bei typ=fahrer das Suchkriterium fuer den PERSONALSTAMM -- in beiden Faellen
// Pflicht, der Endpunkt lehnt leere Werte ab.

use Core\Pruefung;
use Core\View;

$eingaben        = $eingaben        ?? [];
$felder          = $felder          ?? [];
$titelText       = $titel           ?? 'Registrieren';
$untertitelText  = $untertitel      ?? 'Legen Sie ein neues Konto an.';
$aktion          = $formular_action ?? '/kunde/registrieren/absenden';
$zurueckLink     = $zurueck_link    ?? '/';
$zurueckText     = $zurueck_text    ?? 'Zurück zur Startseite';
$userspruefung   = !empty($mitarbeiter_pruefung);
$mitPersonal     = !empty($personalstamm);
$mitAdresse     = $adressdaten     ?? true;
$mitNamen        = $namensfelder    ?? true;
$mitPasswort     = $eigenes_passwort ?? true;
$livePruefung    = $live_pruefung   ?? true;
$usernameAus     = $username_aus    ?? 'email';
$mitEmail        = ($usernameAus === 'email');
$mitBenutzername = ($usernameAus === 'eingabe');
// Zugangsdaten-Block: ueberall wo ein eigenes Loginfeld oder ein eigenes
// Passwort abgefragt wird. Im Mitarbeiterportal steht dort nur der
// Benutzername -- das Passwort kommt aus dem USERS-Block.
$mitZugangsblock = ($mitEmail || $mitBenutzername || $mitPasswort);
$mitKontakt      = !empty($email_optional);
$neu             = !empty($unterseite);

/** Abschnittsueberschrift in der jeweiligen Darstellung. */
$ueberschrift = static function (string $icon, string $text) use ($neu): string {
    return $neu
        ? '<h2>' . $text . '</h2>'
        : '<h2 class="h6 fw-bold mb-3" style="color:var(--primary-color-dark);"><i class="bi ' . $icon . ' me-1"></i>' . $text . '</h2>';
};
/** Trennung zweier Abschnitte: neuer Block bzw. Linie. */
$trenner = $neu
    ? "</section>\n<section class=\"unter-block\">"
    : '<hr class="my-4" style="border-color:var(--border-color);">';

/** Passwortfeld, im Unterseiten-Geruest mit Schalter zum Anzeigen. */
$auge = static function (string $id, string $feld) use ($neu): string {
    return !$neu ? $feld
        : '<div class="passwort">' . $feld
          . '<button type="button" data-zeige="' . $id . '" aria-label="Passwort anzeigen" aria-pressed="false">'
          . '<i class="bi bi-eye"></i></button></div>';
};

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

/** maxlength, minlength und required aus der Feld-Definition. */
$attr = static fn(string $feld): string => Pruefung::htmlAttribute($felder, $feld);
ob_start();
?>
<?php if (!$neu): ?>
<div class="px-3 py-5">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-12 col-md-10 col-lg-7">

                <div class="text-center mb-4">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-3"
                          style="width:72px;height:72px;background:var(--primary-color-light);">
                        <i class="bi <?= $userspruefung ? 'bi-person-badge-fill' : 'bi-person-plus-fill' ?>"
                           style="font-size:2rem;color:var(--text-color);"></i>
                    </span>
                    <h1 class="h3 fw-bold mb-1" style="color:var(--text-color);"><?= htmlspecialchars($titelText) ?></h1>
                    <p class="text-muted mb-0"><?= htmlspecialchars($untertitelText) ?></p>
                </div>
<?php endif; ?>

                <form method="POST" action="<?= APP_BASE . $aktion ?>" id="regForm"
                      <?php if (!$neu): ?>class="p-4 rounded" style="background:var(--surface-muted);border:1px solid var(--border-color);"<?php endif; ?>>

                    <!-- Honeypot -- fuer echte Nutzer unsichtbar, nur einfache Formular-Bots fuellen es aus -->
                    <div style="position:absolute;left:-9999px;top:-9999px;" aria-hidden="true">
                        <label for="regHomepage">Homepage</label>
                        <input type="text" id="regHomepage" name="homepage" tabindex="-1" autocomplete="off">
                    </div>

                    <?php if ($neu): ?>
                    <section class="unter-block">
                    <?php endif; ?>

                    <?php if ($userspruefung): ?>
                    <!-- ---------------------------------------------------- -->
                    <!-- Identitaetsnachweis -- Zugangsdaten aus USERS         -->
                    <!-- ---------------------------------------------------- -->
                    <?= $ueberschrift('bi-shield-check', 'Ihre Mitarbeiter-Zugangsdaten') ?>
                    <div class="row g-3">
                        <div class="col-12 col-sm-6">
                            <?= $label('loginname', 'regLoginname') ?>
                            <input type="text" class="form-control" id="regLoginname" name="loginname"
                                   value="<?= $wert('loginname') ?>"<?= $attr('loginname') ?>
                                   autocomplete="off" autofocus>
                        </div>
                        <div class="col-12 col-sm-6">
                            <?= $label('login_password', 'regLoginPassword') ?>
                            <input type="password" class="form-control" id="regLoginPassword" name="login_password"
                                   <?= $attr('login_password') ?> autocomplete="off">
                        </div>
                        <div class="col-12">
                            <div class="form-text">
                                Nur wer im System bereits als Mitarbeiter angelegt ist, kann sich hier
                                registrieren. Das Passwort ist anschlie&szlig;end auch Ihr Portalpasswort
                                &ndash; diese Eingabe meldet Sie aber noch nicht an. Ihr Zugang muss nach
                                der Registrierung erst noch freigeschaltet werden.
                            </div>
                        </div>
                    </div>
                    <?php if ($mitAdresse || $mitNamen || $mitZugangsblock || $mitKontakt): ?>
                    <?= $trenner ?>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($mitAdresse): ?>
                    <!-- ---------------------------------------------------- -->
                    <!-- Bestandskunde -- optionale Kundennummer (kennziffer)  -->
                    <!-- ---------------------------------------------------- -->
                    <div class="<?= $neu ? '' : 'mb-4' ?>">
                        <label for="regKennziffer" class="form-label">
                            Wenn Sie schon Kunde sind: Ihre <?= htmlspecialchars($felder['kennziffer']['bezeichnung']) ?>
                        </label>
                        <input type="text" class="form-control" id="regKennziffer" name="kennziffer"
                               value="<?= $wert('kennziffer') ?>" inputmode="numeric" pattern="[0-9]*"
                               <?= $attr('kennziffer') ?> placeholder="optional">
                        <div class="form-text">
                            Damit ordnen wir Ihre Anmeldung Ihren bestehenden Kundendaten zu.
                            Vor- und Nachname m&uuml;ssen dazu mit Ihren hinterlegten Daten
                            &uuml;bereinstimmen -- sonst brechen wir die Registrierung mit einer
                            Fehlermeldung ab. Feld einfach leer lassen, wenn Sie neu bei uns sind.
                        </div>
                    </div>
                    <?php if ($neu) { echo $trenner; } ?>

                    <?php endif; ?>

                    <?php if ($mitAdresse || $mitNamen): ?>
                    <!-- ---------------------------------------------------- -->
                    <!-- Persoenliche Daten                                   -->
                    <!-- ---------------------------------------------------- -->
                    <?= $ueberschrift('bi-person-vcard', $neu ? 'Name' : 'Ihre Daten') ?>

                    <div class="row g-3">
                        <?php if ($mitAdresse): ?>
                        <div class="col-12 col-sm-4">
                            <?= $label('anrede', 'regAnrede') ?>
                            <select class="form-select" id="regAnrede" name="anrede"<?= $attr('anrede') ?>>
                                <option value="">Bitte w&auml;hlen</option>
                                <?php foreach ($felder['anrede']['auswahl'] as $anrede): ?>
                                <option value="<?= htmlspecialchars($anrede, ENT_QUOTES) ?>"
                                    <?= ($eingaben['anrede'] ?? '') === $anrede ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($anrede) ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <?php endif; ?>

                        <?php if ($mitPersonal): ?>
                        <div class="col-12">
                            <?= $label('personalzeichen', 'regPersonalzeichen') ?>
                            <input type="text" class="form-control text-uppercase" id="regPersonalzeichen"
                                   name="personalzeichen" value="<?= $wert('personalzeichen') ?>"<?= $attr('personalzeichen') ?>
                                   autocomplete="off" autocapitalize="characters" spellcheck="false" autofocus>
                        </div>
                        <?php endif; ?>

                        <?php if ($mitNamen): ?>
                        <div class="col-12 <?= $mitAdresse ? 'col-sm-4' : 'col-sm-6' ?>">
                            <?= $label('name1', 'regName1') ?>
                            <input type="text" class="form-control" id="regName1" name="name1"
                                   value="<?= $wert('name1') ?>"<?= $attr('name1') ?>
                                   <?= ($userspruefung || $mitPersonal) ? '' : 'autofocus' ?>>
                        </div>
                        <div class="col-12 <?= $mitAdresse ? 'col-sm-4' : 'col-sm-6' ?>">
                            <?= $label('name2', 'regName2') ?>
                            <input type="text" class="form-control" id="regName2" name="name2"
                                   value="<?= $wert('name2') ?>"<?= $attr('name2') ?>>
                        </div>
                        <?php endif; ?>

                        <?php if ($mitPersonal): ?>
                        <div class="col-12">
                            <div class="form-text">
                                Kurzzeichen, Vor- und Nachname m&uuml;ssen mit Ihren im Personalstamm
                                hinterlegten Daten &uuml;bereinstimmen &ndash; sonst k&ouml;nnen wir Sie nicht
                                zuordnen. Ihr Zugang muss nach der Registrierung erst noch freigeschaltet werden.
                            </div>
                        </div>
                        <?php endif; ?>

                        <?php if ($mitAdresse): ?>
                        <?php if ($neu): ?>
                    </div>
                    <?= $trenner ?>
                    <h2>Anschrift und Telefon</h2>
                    <div class="row g-3">
                        <?php endif; ?>
                        <div class="col-12">
                            <?= $label('strasse', 'regStrasse') ?>
                            <input type="text" class="form-control" id="regStrasse" name="strasse"
                                   value="<?= $wert('strasse') ?>"<?= $attr('strasse') ?>>
                        </div>
                        <div class="col-12 col-sm-4">
                            <?= $label('plz', 'regPlz') ?>
                            <input type="text" class="form-control" id="regPlz" name="plz"
                                   value="<?= $wert('plz') ?>"<?= $attr('plz') ?>>
                        </div>
                        <div class="col-12 col-sm-8">
                            <?= $label('ort', 'regOrt') ?>
                            <input type="text" class="form-control" id="regOrt" name="ort"
                                   value="<?= $wert('ort') ?>"<?= $attr('ort') ?>>
                        </div>
                        <div class="col-12 <?= $neu ? '' : 'col-sm-6' ?>">
                            <?= $label('telefon1', 'regTelefon') ?>
                            <input type="tel" class="form-control" id="regTelefon" name="telefon1"
                                   value="<?= $wert('telefon1') ?>"<?= $attr('telefon1') ?>>
                        </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($mitZugangsblock): ?>
                    <?= $trenner ?>
                    <?php endif; ?>
                    <?php endif; ?>

                    <?php if ($mitZugangsblock): ?>
                    <!-- ---------------------------------------------------- -->
                    <!-- Zugangsdaten des neuen Portalkontos                  -->
                    <!-- ---------------------------------------------------- -->
                    <?= $ueberschrift('bi-key', $neu ? 'Ihr Zugang' : ($mitAdresse ? 'Zugangsdaten' : 'Portalzugang')) ?>

                    <div class="row g-3">
                        <?php if ($mitEmail): ?>
                        <div class="col-12">
                            <?= $label('username', 'regUsername') ?>
                            <input type="email" class="form-control" id="regUsername" name="username"
                                   value="<?= $wert('username') ?>"<?= $attr('username') ?>
                                   autocomplete="username">
                            <div class="form-text">
                                Ihre E-Mail-Adresse ist gleichzeitig Ihr Benutzername.
                            </div>
                            <!-- Ergebnis der Verfuegbarkeitspruefung (per fetch gefuellt) -->
                            <div id="regUsernameHinweis" class="small mt-1" role="status" aria-live="polite"></div>
                        </div>
                        <?php elseif ($mitBenutzername): ?>
                        <div class="col-12">
                            <?= $label('username', 'regUsername') ?>
                            <input type="text" class="form-control" id="regUsername" name="username"
                                   value="<?= $wert('username') ?>"<?= $attr('username') ?>
                                   autocomplete="username" spellcheck="false">
                            <div class="form-text">
                                Mit diesem Benutzernamen und Ihrem
                                <?= $mitPasswort ? 'Portalpasswort' : 'Mitarbeiter-Passwort' ?> melden Sie sich
                                k&uuml;nftig am Portal an. Gro&szlig;- und Kleinschreibung spielt
                                keine Rolle.
                            </div>
                        </div>
                        <?php endif; ?>
                        <?php if ($mitPasswort): ?>
                        <div class="col-12 col-sm-6">
                            <?= $label('password', 'regPassword') ?>
                            <?= $auge('regPassword', '<input type="password" class="form-control" id="regPassword" name="password" ' . $attr('password') . ' autocomplete="new-password">') ?>
                            <div class="form-text">
                                Mindestens <?= (int)$felder['password']['min_bytes'] ?>,
                                h&ouml;chstens <?= (int)$felder['password']['max_bytes'] ?> Zeichen.
                            </div>
                        </div>
                        <div class="col-12 col-sm-6">
                            <?= $label('password_wdh', 'regPasswordWdh') ?>
                            <?= $auge('regPasswordWdh', '<input type="password" class="form-control" id="regPasswordWdh" name="password_wdh" ' . $attr('password_wdh') . ' autocomplete="new-password">') ?>
                        </div>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($mitKontakt): ?>
                    <!-- ---------------------------------------------------- -->
                    <!-- Freiwillige Kontaktangabe                            -->
                    <!-- ---------------------------------------------------- -->
                    <?php if ($mitZugangsblock): ?>
                    <?= $trenner ?>
                    <?php endif; ?>
                    <?= $ueberschrift('bi-envelope', 'Kontakt') ?>
                    <div class="row g-3">
                        <div class="col-12">
                            <?= $label('email', 'regEmail') ?>
                            <input type="email" class="form-control" id="regEmail" name="email"
                                   value="<?= $wert('email') ?>"<?= $attr('email') ?>
                                   autocomplete="email" placeholder="optional">
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($neu): ?>
                    </section>
                    <div class="unter-aktionen">
                        <a class="btn btn-outline-secondary" href="<?= APP_BASE . $zurueckLink ?>">Abbrechen</a>
                        <button type="submit" class="btn btn-app-primary"><?= htmlspecialchars($titelText) ?></button>
                    </div>
                    <?php else: ?>
                    <button type="submit" class="btn fw-semibold w-100 btn-app-primary mt-4">
                        <i class="bi bi-person-plus me-1"></i><?= htmlspecialchars($titelText) ?>
                    </button>
                    <?php endif; ?>
                </form>

<?php if (!$neu): ?>
                <p class="text-center text-muted mt-4 mb-0">
                    <a href="<?= APP_BASE . $zurueckLink ?>" style="color:var(--primary-color-dark);">
                        <i class="bi bi-arrow-left me-1"></i><?= htmlspecialchars($zurueckText) ?>
                    </a>
                </p>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?php
$formular = ob_get_clean();

echo $neu
    ? View::komponente('unterseite', ['portal' => $portal, 'titel' => $titelText, 'text' => $untertitelText, 'inhalt' => $formular])
    : $formular;
?>

<?php if ($neu): ?>
<script>
// Passwort ein- und ausblenden -- reine Anzeige
document.querySelectorAll('[data-zeige]').forEach(function (knopf) {
    knopf.addEventListener('click', function () {
        var feld   = document.getElementById(knopf.dataset.zeige);
        var zeigen = feld.type === 'password';
        feld.type  = zeigen ? 'text' : 'password';
        knopf.setAttribute('aria-pressed', String(zeigen));
        knopf.firstElementChild.className = zeigen ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
});
</script>
<?php endif; ?>
<?php if ($livePruefung && $mitEmail): ?>
<script>
// Verfuegbarkeitspruefung der E-Mail-Adresse ueber
// /kunde/registrieren/username-pruefen (bedient /registrierung/checkusernamelocal).
// Dieselbe Route fuer beide Portale. Rein informativ -- die verbindliche
// Pruefung passiert serverseitig beim Absenden. Keine JS-Standard-Dialoge,
// nur Inline-Hinweis am Feld.
(function () {
    var feld    = document.getElementById('regUsername');
    var hinweis = document.getElementById('regUsernameHinweis');
    if (!feld || !hinweis) { return; }

    var timer   = null;
    var geprueft = '';

    function zeige(text, klasse) {
        hinweis.textContent = text;
        hinweis.className   = 'small mt-1 ' + klasse;
    }

    function pruefen() {
        var username = feld.value.trim();

        if (username === '' || !feld.checkValidity()) {
            zeige('', '');
            feld.classList.remove('is-valid', 'is-invalid');
            geprueft = '';
            return;
        }
        if (username === geprueft) { return; }
        geprueft = username;

        zeige('Prüfe Verfügbarkeit …', 'text-muted');

        var daten = new URLSearchParams();
        daten.append('username', username);

        fetch('<?= APP_BASE . ($pruef_url ?? '') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: daten.toString()
        })
        .then(function (r) { return r.json(); })
        .then(function (d) {
            // Antwort verwerfen, wenn der Nutzer inzwischen weitergetippt hat
            if (feld.value.trim() !== username) { return; }

            if (d.frei === true) {
                feld.classList.remove('is-invalid');
                feld.classList.add('is-valid');
                zeige(d.message || '', 'text-success');
            } else if (d.frei === false) {
                feld.classList.remove('is-valid');
                feld.classList.add('is-invalid');
                zeige(d.message || '', 'text-danger');
            } else {
                feld.classList.remove('is-valid', 'is-invalid');
                zeige(d.message || '', 'text-muted');
            }
        })
        .catch(function () {
            // Netzwerkfehler -- keine Aussage treffen, Formular bleibt nutzbar
            feld.classList.remove('is-valid', 'is-invalid');
            zeige('', '');
            geprueft = '';
        });
    }

    feld.addEventListener('input', function () {
        window.clearTimeout(timer);
        timer = window.setTimeout(pruefen, 600);
    });
    feld.addEventListener('blur', function () {
        window.clearTimeout(timer);
        pruefen();
    });
})();
</script>
<?php endif; ?>
