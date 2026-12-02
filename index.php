<?php
// ============================================================================
// Front Controller -- einziger Einstiegspunkt der Anwendung
// ============================================================================

// ============================================================================
// 1. Session initialisieren (VOR Token-Zugriff!)
// ============================================================================

// Sitzungscookie (PHPSESSID) wie die Token-Cookies absichern -- die Sitzung
// traegt keine Anmeldung, aber Meldungen und das Einmal-Token des Anmeldeimports:
//   httponly         kein Zugriff per Skript
//   samesite=Strict  wird von fremden Seiten nie mitgesendet
//   secure           nur bei direkt in diesem Apache terminiertem HTTPS -- wie
//                    BaseController::istHttps(), nie mit isset() bestimmen
//   use_strict_mode  PHP uebernimmt keine vom Client erfundene Sitzungs-ID
// Abweichung von ClaudeCodePatterns/index-example.php, bewusst.
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
    'httponly' => true,
    'samesite' => 'Strict',
]);
ini_set('session.use_strict_mode', '1');
session_start();

// Sicherheits-Header fuer JEDE Antwort dieser Anwendung (Seiten, Fehlerseiten,
// JSON). Abweichung von ClaudeCodePatterns/index-example.php, bewusst.
//   frame-ancestors 'none'  keine fremde Seite darf die App in einen Frame
//                           laden (Clickjacking). X-Frame-Options fuer
//                           Browser, die die CSP-Direktive nicht kennen.
//                           Die CSP enthaelt bewusst NUR frame-ancestors --
//                           Skripte und Styles schraenkt sie nicht ein.
//   nosniff                 Browser nimmt den Content-Type beim Wort und
//                           fuehrt z.B. eine JSON-Antwort nie als Skript aus.
header("Content-Security-Policy: frame-ancestors 'none'");
header('X-Frame-Options: DENY');
header('X-Content-Type-Options: nosniff');

// ============================================================================
// 2. Konstanten definieren
// ============================================================================

define('ROOT_PATH', __DIR__);
define('VIEW_PATH', ROOT_PATH . '/views');

// App-Name in Header und Footer -- pro Kunde anpassen
define('APP_NAME', 'RATIOonline');

// Entwicklung: true -- Produktion: false
define('DEBUG', false);

// Rate-Limiting der Registrierung. Zum Testen auf false setzen -- dann zaehlt
// kein Versuch und keine Grenze greift.
// Sicherung: false wirkt NUR zusammen mit DEBUG = true. Ein vergessenes false
// kann die Produktion also nicht schwaechen, solange DEBUG dort false ist.
define('RATE_LIMIT_AKTIV', true);

// API_ORIGIN: Woher PHP den RATIOserver aufruft -- ein reiner Loopback.
// PHP und RATIOserver laufen im SELBEN Apache, der Aufruf verlaesst die
// Maschine also nie. Bewusst NICHT aus $_SERVER['HTTP_HOST'] gebaut: sonst
// haengt der Server-zu-Server-Aufruf am Zugriffsweg des Browsers und
// scheitert, sobald von aussen zugegriffen wird -- am selbstsignierten
// Zertifikat bei HTTPS, an DNS oder Firewall bei einem fremden Hostnamen.
//
// Schema UND Port stammen aus dem aktuellen Request. Beide Werte setzt Apache
// selbst -- anders als HTTP_HOST, das aus einem Client-Header stammt und
// deshalb nicht verwendbar ist. SERVER_PORT nennt immer den Port des Sockets,
// der diesen Request bedient, und passt damit IMMER zum Schema:
//
//   Zugriff per HTTP  auf Port 8080  ->  http://127.0.0.1:8080/ibapi
//   Zugriff per HTTPS auf Port 8443  ->  https://127.0.0.1:8443/ibapi
//
// Dadurch funktionieren beliebige Ports ohne Konfiguration. Der HTTPS-Loopback
// laeuft gegen ein selbstsigniertes Zertifikat -- core/Api.php schaltet die
// Zertifikatspruefung deshalb gezielt fuer Loopback-Ziele ab (nur dort).
$apiSchema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https' : 'http';
$apiPort   = (int)($_SERVER['SERVER_PORT'] ?? ($apiSchema === 'https' ? 443 : 80));

// Notbremse fuer Sonderfaelle, in denen die Ableitung nicht passt -- etwa wenn
// Apache nicht an 127.0.0.1 gebunden ist (Listen mit fester IP). Leer lassen,
// solange nichts dagegen spricht. Beispiel: 'http://192.168.1.5:8080'
define('API_ORIGIN_MANUELL', '');

define('API_ORIGIN', API_ORIGIN_MANUELL !== ''
    ? API_ORIGIN_MANUELL
    : $apiSchema . '://127.0.0.1:' . $apiPort);
define('BASE_URL', API_ORIGIN . '/ibapi');

// APP_BASE: Unterverzeichnis der App (z.B. /app, /myapp, /ratiophp)
// Dynamisch -- funktioniert in jedem Installationsverzeichnis
define('APP_BASE', rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'));

// TOKEN_LIFETIME: Muss mit RATIOserver-Konfiguration uebereinstimmen (900 Minuten)
define('TOKEN_LIFETIME', 900 * 60);

// ============================================================================
// 3. Autoloader und Framework laden
// ============================================================================

require ROOT_PATH . '/vendor/autoload.php';
require ROOT_PATH . '/core/Api.php';

// Nicht abgefangene Ausnahmen und fatale PHP-Fehler als Systemfehler im
// Layout anzeigen statt als weisse Seite -- siehe core/Fehler.php
Core\Fehler::registriereHandler();

// ============================================================================
// 4. Router instanziieren
// ============================================================================

use Core\Router;

$router = new Router();

// ============================================================================
// 5. Routes registrieren -- Standard zuerst, dann Custom
// ============================================================================

require ROOT_PATH . '/config/routes.php';
require ROOT_PATH . '/config/routes.custom.php';

// ============================================================================
// 6. Request dispatchen
// ============================================================================

$router->dispatch();
