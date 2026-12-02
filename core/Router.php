<?php
/**
 * core/Router.php -- URL-Matching, Portalgrenze und Dispatch
 *
 * Basis ist ClaudeCodePatterns/router-implementation.php. Diese Datei weicht
 * bewusst davon ab, weil das Pattern die Portalstruktur nicht kennt:
 *   - jede Route kennt ihr Portal (Option 'portal', Default aus dem Praefix)
 *   - der Auth-Redirect fuehrt zur Startseite des Portals der Route,
 *     nicht fest nach /login
 *   - Portalgrenze: Praefix der Route gegen typ aus dem Token (core/Auth.php)
 *   - Herkunftspruefung bei jedem schreibenden Request (POST usw.), siehe
 *     pruefeHerkunft() -- CSRF-Schutz ohne Token in den Formularen
 * Beim Uebernehmen einer neuen Pattern-Version diese Punkte erneut einarbeiten.
 *
 * Praefix-Konvention (Definition der Portale: core/Portal.php):
 *   /                    Kundenportal, oeffentlicher Einstieg (praefixlos)
 *   /kunde/...           Kundenportal
 *   /mitarbeiter/...     Mitarbeiterportal
 *   /fahrer/...          Fahrerportal
 *   /login, /logout      portaluebergreifend -- ['portal' => Router::ALLE]
 *
 * Zugriffsregel:
 *   typ='mitarbeiter'    darf jede Route besuchen
 *   alle anderen         nur Routen ihres eigenen Portals
 *   typ unbekannt/leer   nur portaluebergreifende und oeffentliche Routen
 */

namespace Core;

class Router
{
    /**
     * Portalwert fuer Routen, die zu allen Portalen gehoeren.
     * Ausschliesslich fuer /login und /logout -- Abmelden muss auch mit
     * kaputtem Token funktionieren.
     */
    public const ALLE = 'alle';

    private array $routes = [];

    /**
     * Registriert eine Route mit optionalen Meta-Daten.
     *
     * @param string $path       URI-Pfad, z.B. '/mitarbeiter/einsatz'
     * @param string $controller Vollqualifizierte Controller-Klasse
     * @param string $action     Name der Action-Methode im Controller
     * @param array  $options    ['auth' => false]        oeffentliche Route
     *                           ['portal' => Router::ALLE] portaluebergreifend
     */
    public function add(string $path, string $controller, string $action, array $options = []): void
    {
        $this->routes[$path] = [
            'controller' => $controller,
            'action'     => $action,
            'auth'       => $options['auth'] ?? true,     // Default: Auth erforderlich
            // Default aus dem Routen-Praefix -- eine Portalangabe kann nicht
            // vergessen werden, solange der Pfad die Konvention einhaelt.
            'portal'     => $options['portal'] ?? Portal::ausPfad($path),
        ];
    }

    /**
     * Dispatcht den Request zum entsprechenden Controller.
     *
     * Workflow:
     * 1. Routenpfad des Requests ermitteln (Core\Anfrage::pfad)
     * 2. Route nachschlagen
     * 3. Portalgrenze pruefen (Praefix der Route gegen typ aus dem Token)
     * 4. Controller instanziieren und Action aufrufen
     */
    public function dispatch(): void
    {
        // Schreibende Requests nur von dieser Anwendung -- vor jeder Route,
        // auch vor Login und Registrierung
        $this->pruefeHerkunft();

        $uri = Anfrage::pfad();

        // Route nachschlagen
        if (isset($this->routes[$uri])) {
            $route = $this->routes[$uri];

            // Portalgrenze -- beendet den Request selbst, falls nicht erlaubt
            $this->pruefePortal($uri, $route);

            // Controller laden und Action aufrufen
            $controller = new $route['controller']();
            $controller->{$route['action']}();
        } else {
            // Route nicht gefunden -- Systemfehler, Seite im passenden Portal
            Fehler::seite(404, 'Die aufgerufene Seite existiert nicht.', 'Keine Route für ' . $uri);
        }
    }

    /**
     * CSRF-Schutz: Ein schreibender Request (alles ausser GET, HEAD, OPTIONS)
     * muss von dieser Anwendung kommen, nicht von einer fremden Seite.
     *
     * Zweite Linie hinter SameSite=Strict am Token-Cookie (AuthController).
     * Ein Token in jedem Formular ist dafuer nicht noetig: Ein Browser sendet
     * bei jedem POST, den eine Seite ausloest, die Herkunft mit, und eine
     * fremde Seite kann diese Angabe nicht faelschen.
     *
     *   1. Sec-Fetch-Site (nur ueber HTTPS und von localhost gesendet):
     *      same-origin und none sind erlaubt; same-site (z.B. eine andere
     *      Subdomain) und cross-site werden abgewiesen.
     *   2. Sonst Origin gegen den eigenen Host (HTTP_HOST): Host und Port
     *      muessen passen. Das Schema zaehlt nicht -- hinter einem Proxy mit
     *      HTTPS-Abschluss sieht PHP sonst http. 'null' wird abgewiesen.
     *   3. Weder Sec-Fetch-Site noch Origin: kein Browser (curl, ein
     *      Delphi-Programm). Dort gibt es keinen CSRF-Weg, der Request laeuft
     *      durch -- der Token-Cookie wird ohnehin nur vom Browser mitgesendet.
     *
     * Beendet den Request mit 403, sonst kehrt die Methode zurueck.
     */
    private function pruefeHerkunft(): void
    {
        $methode = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($methode, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return;
        }

        $site = strtolower(trim((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? '')));
        if ($site !== '') {
            if ($site === 'same-origin' || $site === 'none') {
                return;
            }
            $this->herkunftAbgewiesen('Sec-Fetch-Site: ' . $site);
        }

        $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin === '') {
            return;
        }

        $teile = parse_url($origin);
        if ($origin === 'null' || !is_array($teile) || !isset($teile['host'])) {
            $this->herkunftAbgewiesen('Origin: ' . $origin);
        }

        $eigen = parse_url('//' . (string)($_SERVER['HTTP_HOST'] ?? ''));
        if (!is_array($eigen) || !isset($eigen['host'])) {
            $this->herkunftAbgewiesen('Origin: ' . $origin . ', Host fehlt');
        }

        $gleicherHost = strtolower($teile['host']) === strtolower($eigen['host']);

        // Port nur ohne Angabe gleichsetzen mit den Standardports -- ein
        // anderer Port auf demselben Rechner ist eine andere Anwendung
        $portOrigin = $teile['port'] ?? null;
        $portEigen  = $eigen['port'] ?? null;
        $gleicherPort = $portOrigin === $portEigen
            || ($portOrigin === null && in_array($portEigen, [80, 443], true))
            || ($portEigen === null && in_array($portOrigin, [80, 443], true));

        if (!$gleicherHost || !$gleicherPort) {
            $this->herkunftAbgewiesen('Origin: ' . $origin . ', Host: ' . (string)($_SERVER['HTTP_HOST'] ?? ''));
        }
    }

    /** Beendet den Request: 403, die Einzelheiten stehen nur bei DEBUG auf der Seite. */
    private function herkunftAbgewiesen(string $grund): never
    {
        error_log('ratiophp: Herkunftspruefung abgewiesen (' . ($_SERVER['REQUEST_METHOD'] ?? '') . ' ' . Anfrage::pfad() . '): ' . $grund);
        Fehler::seite(403, 'Die Anfrage kam nicht von dieser Anwendung und wurde abgewiesen.', $grund);
    }

    /**
     * Prueft, ob der Token die Route besuchen darf. Kehrt nur zurueck, wenn
     * der Zugriff erlaubt ist -- sonst wird umgeleitet bzw. abgewiesen und der
     * Request mit exit beendet.
     */
    private function pruefePortal(string $uri, array $route): void
    {
        $routePortal = $route['portal'];

        // Konventionsverstoss: Route ohne Portal-Praefix. Nie durchlassen --
        // sonst haette ein vergessenes Praefix stillschweigend keinen Schutz.
        if ($routePortal === null) {
            $this->konfigurationsfehler($uri);
        }

        // Portal des Anmelders -- lokal aus dem Token, kein Backend-Aufruf.
        // null = kein Token, kaputter Payload oder typ ohne Portal.
        $tokenPortal = Auth::portal();

        if ($tokenPortal === null) {
            if ($route['auth']) {
                // Login des Zielportals anbieten
                Anfrage::umleiten(Portal::login($routePortal === self::ALLE ? Portal::DEFAULT : $routePortal));
            }

            // Oeffentliche Route ohne Token -- normal rendern
            return;
        }

        // Portaluebergreifende Routen stehen jedem Angemeldeten offen
        if ($routePortal === self::ALLE) {
            return;
        }

        // Mitarbeiter duerfen jede Route besuchen
        if (Portal::darfAlles($tokenPortal)) {
            return;
        }

        if ($tokenPortal !== $routePortal) {
            // Systemfehler, kein Benutzerfehler: der Benutzer hat nichts falsch
            // eingegeben. Erscheint auf der Zielseite im reservierten Bereich.
            Fehler::system('Diese Seite gehört nicht zu Ihrem Portal.', 'Route ' . $uri . ', Portal ' . $tokenPortal);
            Anfrage::umleiten(Portal::start($tokenPortal));
        }
    }

    /**
     * Route ohne Portalangabe -- ein Fehler in config/routes.php.
     * In der Entwicklung im Klartext, in der Produktion als 404.
     */
    private function konfigurationsfehler(string $uri): void
    {
        if (defined('DEBUG') && DEBUG) {
            $praefixe = array_map([Portal::class, 'praefix'], Portal::alle());
            Fehler::seite(
                500,
                'Konfigurationsfehler: Die Route ' . $uri . ' hat kein Portal-Präfix.',
                'Erlaubt sind die Präfixe ' . implode(', ', $praefixe)
                . " sowie 'portal' => Router::ALLE für portalübergreifende Routen."
            );
        }
        Fehler::seite(404, 'Die aufgerufene Seite existiert nicht.');
    }
}
