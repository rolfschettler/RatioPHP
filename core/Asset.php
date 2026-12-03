<?php
/**
 * core/Asset.php -- kundeneigene Bilder (Logo, Startbild)
 *
 * Gesucht wird zuerst in custom/assets/ (je Kunde, update-sicher), dann in
 * public/img/ (mitgelieferter Standard). Namen und Endungen stehen fest --
 * nichts davon kommt aus einem Request.
 */

namespace Core;

class Asset
{
    private const NAMEN = [
        'logo'      => ['svg', 'png', 'webp', 'jpg'],
        'startbild' => ['webp', 'jpg', 'jpeg', 'png', 'svg'],
    ];

    private const ORDNER = ['/custom/assets/', '/public/img/'];

    /**
     * URL des Assets, oder null wenn es keine Datei gibt. Der Zeitstempel in
     * der URL sorgt dafuer, dass ein ausgetauschtes Bild sofort erscheint.
     */
    public static function url(string $name): ?string
    {
        foreach (self::ORDNER as $ordner) {
            foreach (self::NAMEN[$name] ?? [] as $endung) {
                $pfad = $ordner . $name . '.' . $endung;
                if (is_file(ROOT_PATH . $pfad)) {
                    return APP_BASE . $pfad . '?v=' . filemtime(ROOT_PATH . $pfad);
                }
            }
        }

        return null;
    }
}
