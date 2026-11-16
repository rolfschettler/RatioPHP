<?php
/**
 * config/routes.php -- Routen der Standardmodule
 *
 * Wird vor routes.custom.php geladen. Custom-Routen koennen diese
 * ueberschreiben (spaeteres Laden gewinnt).
 *
 * $router->add(path, controller, action, options)
 *   options['auth']   => false          -- oeffentliche Route ohne Token
 *   options['portal'] => Router::ALLE   -- portaluebergreifende Route
 *
 * PRAEFIX-KONVENTION -- jede Portalseite liegt unter dem Praefix ihres Portals
 * (Definition der Portale und Praefixe: core/Portal.php):
 *
 *   /                  Kundenportal, oeffentlicher Einstieg (praefixlos)
 *   /kunde/...         Kundenportal
 *   /mitarbeiter/...   Mitarbeiterportal
 *   /fahrer/...        Fahrerportal
 *
 * Aus dem Praefix leitet der Router das Portal der Route ab und vergleicht es
 * mit typ aus dem Token. Eine Route OHNE Praefix (ausser den Startseiten) hat
 * kein Portal und wird abgewiesen -- die Angabe kann also nicht vergessen
 * werden. Ausnahme sind /login und /logout: sie gehoeren zu allen Portalen und
 * bekommen dafuer ausdruecklich ['portal' => Router::ALLE].
 */

use Core\Router;

// ---------------------------------------------------------------------------
// Kundenportal -- oeffentlicher Default-Einstieg
// ---------------------------------------------------------------------------

$router->add('/', 'Standard\Controllers\HomeController', 'index', ['auth' => false]);

// Die Praefix-URL selbst: das Kundenportal beginnt auf '/', nicht auf '/kunde'
// (Einstieg und Praefix fallen nur hier auseinander). Damit /kunde nicht als
// 404 endet, leitet es auf die Startseite um.
$router->add('/kunde', 'Standard\Controllers\HomeController', 'kunde', ['auth' => false]);

// Registrierung -- oeffentlich, legt Adresse (ADRESSEN) und Registrierung
// (REGISTRIERUNG) ueber /registrierung/insertregistrierunglocal an.
// username-pruefen liefert JSON fuer die Live-Verfuegbarkeitspruefung im
// Formular (bedient /registrierung/checkusernamelocal).
$router->add('/kunde/registrieren',                  'Standard\Controllers\RegistrierungController', 'index',           ['auth' => false]);
$router->add('/kunde/registrieren/absenden',         'Standard\Controllers\RegistrierungController', 'speichern',       ['auth' => false]);
$router->add('/kunde/registrieren/username-pruefen', 'Standard\Controllers\RegistrierungController', 'usernamePruefen', ['auth' => false]);

// Eigene Adresse bearbeiten -- geschuetzt (Default auth: true). Die Adresse
// ist die aus REGISTRIERUNG.kennziffer des Anmelders (Kennziffer aus dem
// Token, nie aus dem Request); geschrieben wird ueber /adressen/updateadressen.
$router->add('/kunde/adresse',           'Standard\Controllers\AdresseController', 'index');
$router->add('/kunde/adresse/speichern', 'Standard\Controllers\AdresseController', 'speichern');

// ---------------------------------------------------------------------------
// Mitarbeiterportal -- Einstieg per URL, Login laeuft ueber das Modal
// ---------------------------------------------------------------------------

$router->add('/mitarbeiter', 'Standard\Controllers\HomeController', 'mitarbeiter', ['auth' => false]);

// Mitarbeiter-Registrierung -- oeffentliche Route, aber KEIN offener Zugang:
// der Controller laesst nur durch, wer sich mit Loginname und Passwort aus der
// Tabelle USERS ausweist. Der Zugang wird also nicht per JWT geregelt, sondern
// in pruefeMitarbeiter() -- deshalb hier auth => false.
$router->add('/mitarbeiter/registrieren',          'Standard\Controllers\RegistrierungController', 'mitarbeiter',          ['auth' => false]);
$router->add('/mitarbeiter/registrieren/absenden', 'Standard\Controllers\RegistrierungController', 'mitarbeiterSpeichern', ['auth' => false]);

// EINSATZ-Liste -- geschuetzt (Default auth: true), Endpunkte unter /dispo/
$router->add('/mitarbeiter/einsatz', 'Standard\Controllers\EinsatzController', 'index');

// ANMIETIMPORT -- geschuetzt, Upload + Import nach ANMIET/ANMIETPOS ueber /anmiet/
$router->add('/mitarbeiter/anmietimport',           'Standard\Controllers\AnmietimportController', 'index');
$router->add('/mitarbeiter/anmietimport/hochladen', 'Standard\Controllers\AnmietimportController', 'hochladen');

// REGISTRIERUNG verwalten -- geschuetzt, ueber /registrierung/. Zwei Ansichten
// derselben Seite: Zugaenge (Filter/Suche, E-Mail, Sperre, Rollen, Loeschen)
// und Rollenvorlagen (?ansicht=vorlagen -- Blaupausen '@NAME' anlegen,
// Rollen pflegen, eigene unbenutzte loeschen)
$router->add('/mitarbeiter/registrierungen',                  'Standard\Controllers\RegistrierungsverwaltungController', 'index');
$router->add('/mitarbeiter/registrierungen/speichern',        'Standard\Controllers\RegistrierungsverwaltungController', 'speichern');
$router->add('/mitarbeiter/registrierungen/loeschen',         'Standard\Controllers\RegistrierungsverwaltungController', 'loeschen');
$router->add('/mitarbeiter/registrierungen/vorlage-anlegen',  'Standard\Controllers\RegistrierungsverwaltungController', 'vorlageAnlegen');
$router->add('/mitarbeiter/registrierungen/vorlage-speichern','Standard\Controllers\RegistrierungsverwaltungController', 'vorlageSpeichern');
$router->add('/mitarbeiter/registrierungen/vorlage-loeschen', 'Standard\Controllers\RegistrierungsverwaltungController', 'vorlageLoeschen');

// Kartei-Konfiguration -- geschuetzt, Karteien (FORM_KARTEI) und ihre Felder
// (FORM_PAT_PROPERTY) ueber /fragebogen/. Nachbau der Angular-Seite.
$router->add('/mitarbeiter/kartei-konfiguration',                  'Standard\Controllers\KarteiKonfigurationController', 'index');
$router->add('/mitarbeiter/kartei-konfiguration/kartei-speichern', 'Standard\Controllers\KarteiKonfigurationController', 'karteiSpeichern');
$router->add('/mitarbeiter/kartei-konfiguration/kartei-kopieren',  'Standard\Controllers\KarteiKonfigurationController', 'karteiKopieren');
$router->add('/mitarbeiter/kartei-konfiguration/kartei-loeschen',  'Standard\Controllers\KarteiKonfigurationController', 'karteiLoeschen');
$router->add('/mitarbeiter/kartei-konfiguration/feld-speichern',   'Standard\Controllers\KarteiKonfigurationController', 'feldSpeichern');
$router->add('/mitarbeiter/kartei-konfiguration/feld-schnell',     'Standard\Controllers\KarteiKonfigurationController', 'feldSchnell');
$router->add('/mitarbeiter/kartei-konfiguration/feld-loeschen',    'Standard\Controllers\KarteiKonfigurationController', 'feldLoeschen');

// Fragebogen-Auswertung -- geschuetzt, Verteilung der Antworten je Feld einer
// Kartei. Boegen und Antworten ueber /select (kein /fragebogen-Endpunkt dafuer).
$router->add('/mitarbeiter/fragebogen-auswertung', 'Standard\Controllers\FragebogenAuswertungController', 'index');

// ---------------------------------------------------------------------------
// Fahrerportal -- Einstieg per URL, Login laeuft ueber das Modal
// ---------------------------------------------------------------------------

$router->add('/fahrer', 'Standard\Controllers\HomeController', 'fahrer', ['auth' => false]);

// Fahrer-Registrierung -- oeffentliche Route. Der Identitaetsnachweis passiert
// nicht in PHP, sondern im Endpunkt selbst: insertregistrierunglocal gleicht
// bei typ=fahrer personalzeichen (= PERSONALSTAMM.zeichen), name1 und name2
// gegen den PERSONALSTAMM ab und lehnt Unbekannte ab.
$router->add('/fahrer/registrieren',          'Standard\Controllers\RegistrierungController', 'fahrer',          ['auth' => false]);
$router->add('/fahrer/registrieren/absenden', 'Standard\Controllers\RegistrierungController', 'fahrerSpeichern', ['auth' => false]);

// Meine Tour -- geschuetzt (Default auth: true). Eigene Einsaetze heute bzw.
// 7 Tage (?zeitraum=woche) ueber /select; Kuerzel aus dem Token.
$router->add('/fahrer/tour', 'Standard\Controllers\TourController', 'index');

// ---------------------------------------------------------------------------
// Portaluebergreifend
// ---------------------------------------------------------------------------

// Login (nur POST) und Logout -- oeffentlich und portaluebergreifend. Ein
// Endpunkt fuer alle Portale; das Ziel bestimmt das Feld "portal" bzw.
// ?portal=.. (Whitelist Core\Portal). Router::ALLE ist hier Pflicht: die Pfade
// tragen kein Portal-Praefix, und Abmelden muss auch mit einem Token
// funktionieren, dessen typ zu keinem Portal gehoert.
$router->add('/login',  'Standard\Controllers\AuthController', 'login',  ['auth' => false, 'portal' => Router::ALLE]);
$router->add('/logout', 'Standard\Controllers\AuthController', 'logout', ['auth' => false, 'portal' => Router::ALLE]);
