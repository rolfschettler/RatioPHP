<?php
// standard/Views/einsatz/index.php
// Einsatz-Uebersicht -- reine Tabelle (nur Content-HTML, kein Layout).
// .app-main scrollt bereits horizontal -- kein table-responsive Wrapper.

/** @var array  $rows      Gefilterte und sortierte Einsaetze */
/** @var string $fFahrer   Suchbegriff Fahrer  (lowercase, fuers Highlight) */
/** @var string $fFahrzeug Suchbegriff Fahrzeug */
/** @var string $fBegriff  Suchbegriff Bezeichnung/Dienst-Nr. */
/** @var string $sortCol   Aktuelle Sortierspalte */
/** @var int    $sortDir   1 = aufsteigend, -1 = absteigend */

// Datetime-Wert ("Y-m-d H:i:s") fuer die Anzeige formatieren.
$fmt = static function (?string $val): string {
    if (empty($val)) {
        return '&ndash;';
    }
    $ts = strtotime(str_replace('T', ' ', $val));
    return $ts ? date('d.m.y, H:i', $ts) : htmlspecialchars($val, ENT_QUOTES);
};

// Treffer im Text mit <mark> umhuellen. Gibt fertiges, escaptes HTML zurueck.
// Originalschreibweise bleibt erhalten, Suche ist case-insensitive.
// Gesucht wird im ROHTEXT, escaped wird jedes Teilstueck einzeln -- sonst
// traefe der Begriff Entities wie &amp; und Sonderzeichen nie.
$highlight = static function (?string $text, string $term): string {
    $t = (string)($text ?? '');
    if ($t === '') {
        return '&ndash;';
    }
    if ($term === '') {
        return htmlspecialchars($t, ENT_QUOTES);
    }
    $teile = preg_split('/(' . preg_quote($term, '/') . ')/iu', $t, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($teile === false) {
        // z.B. kein gueltiges UTF-8 -- dann ohne Markierung
        return htmlspecialchars($t, ENT_QUOTES);
    }
    $html = '';
    foreach ($teile as $i => $teil) {
        // ungerade Indizes sind die Treffer (Delimiter)
        $html .= $i % 2 === 1
            ? '<mark>' . htmlspecialchars($teil, ENT_QUOTES) . '</mark>'
            : htmlspecialchars($teil, ENT_QUOTES);
    }
    return $html;
};

// Sortier-Link fuer den Tabellenkopf -- behaelt alle aktiven Filter (GET) bei.
$sortLink = static function (string $col) use ($sortCol, $sortDir, $modul_url): string {
    $newDir = ($col === $sortCol && $sortDir === 1) ? 'desc' : 'asc';
    $params = array_merge($_GET, ['sortcol' => $col, 'sortdir' => $newDir]);
    return htmlspecialchars(APP_BASE . $modul_url . '?' . http_build_query($params), ENT_QUOTES);
};

// Sortier-Pfeil fuer die aktive Spalte.
$sortIcon = static function (string $col) use ($sortCol, $sortDir): string {
    if ($col !== $sortCol) {
        return '<i class="bi bi-arrow-down-up ms-1 dim"></i>';
    }
    return $sortDir === 1
        ? '<i class="bi bi-arrow-up ms-1"></i>'
        : '<i class="bi bi-arrow-down ms-1"></i>';
};
?>
<table class="app-table" style="min-width:1000px;">
    <thead>
        <tr>
            <th><a href="<?= $sortLink('von') ?>" class="text-decoration-none text-reset">Von<?= $sortIcon('von') ?></a></th>
            <th><a href="<?= $sortLink('bis') ?>" class="text-decoration-none text-reset">Bis<?= $sortIcon('bis') ?></a></th>
            <th><a href="<?= $sortLink('bezeichnung') ?>" class="text-decoration-none text-reset">Bezeichnung<?= $sortIcon('bezeichnung') ?></a></th>
            <th>Fahrer 1</th>
            <th>Fahrer 2</th>
            <th>Fahrzeug</th>
            <th><a href="<?= $sortLink('dienstnr') ?>" class="text-decoration-none text-reset">Dienst-Nr.<?= $sortIcon('dienstnr') ?></a></th>
            <th><a href="<?= $sortLink('typ') ?>" class="text-decoration-none text-reset">Typ<?= $sortIcon('typ') ?></a></th>
        </tr>
    </thead>
    <tbody>
        <?php if (empty($rows)): ?>
        <tr>
            <td colspan="8" class="text-center text-muted py-4">Keine Eins&auml;tze gefunden.</td>
        </tr>
        <?php else: ?>
            <?php foreach ($rows as $e): ?>
            <tr>
                <td class="dim"><?= $fmt($e['von'] ?? null) ?></td>
                <td class="dim"><?= $fmt($e['bis'] ?? null) ?></td>
                <td><?= $highlight($e['bezeichnung'] ?? '', $fBegriff) ?></td>
                <td><?= $highlight($e['fahrer1Name'] ?? '', $fFahrer) ?></td>
                <td><?= $highlight($e['fahrer2Name'] ?? '', $fFahrer) ?></td>
                <td><?= $highlight($e['fahrzeug'] ?? '', $fFahrzeug) ?></td>
                <td><?= $highlight($e['dienstnr'] ?? '', $fBegriff) ?></td>
                <td><?= htmlspecialchars((string)($e['typ'] ?? '')) ?></td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </tbody>
</table>
