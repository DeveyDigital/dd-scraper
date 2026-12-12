<?php
/**
 * dd-scraper
 *
 * Liest eine Webseite ein und gibt alle Texte, Bilder und Links
 * mit ihrer jeweiligen CSS-Klasse als JSON aus.
 *
 * Aufruf im Browser:     index.php                    (Formular)
 *                        index.php?domain=example.com (JSON)
 * Aufruf im Terminal:    php index.php example.com
 */

/**
 * Macht aus "example.com" eine vollständige URL ("https://example.com").
 */
function normalizeUrl(string $input): ?string
{
    $input = trim($input);
    if ($input === '') {
        return null;
    }
    if (!preg_match('#^https?://#i', $input)) {
        $input = 'https://' . $input;
    }
    return filter_var($input, FILTER_VALIDATE_URL) ? $input : null;
}

/**
 * Lädt das HTML der Seite herunter.
 */
function fetchHtml(string $url): string
{
    $context = stream_context_create([
        'http' => [
            'timeout'       => 10,
            'user_agent'    => 'dd-scraper/1.0',
            'follow_location' => 1,
        ],
    ]);
    $html = @file_get_contents($url, false, $context);
    if ($html === false) {
        throw new RuntimeException("Seite konnte nicht geladen werden: $url");
    }
    return $html;
}

/**
 * Wandelt relative Pfade ("/bild.png") in absolute URLs um.
 */
function absoluteUrl(string $base, string $path): string
{
    if ($path === '' || preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)) {
        return $path; // schon absolut (https:, mailto:, data: ...)
    }
    $parts  = parse_url($base);
    $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');
    if (str_starts_with($path, '//')) {
        return $parts['scheme'] . ':' . $path;
    }
    if (str_starts_with($path, '/')) {
        return $origin . $path;
    }
    $dir = rtrim(dirname($parts['path'] ?? '/'), '/');
    return $origin . $dir . '/' . $path;
}

/**
 * Liest Texte, Bilder und Links aus dem HTML aus.
 */
function scrape(string $url, string $html): array
{
    $dom = new DOMDocument();
    libxml_use_internal_errors(true); // echte Webseiten sind selten fehlerfreies HTML
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    libxml_clear_errors();
    $xpath = new DOMXPath($dom);

    $result = ['url' => $url, 'texts' => [], 'images' => [], 'links' => []];

    // Texte: Überschriften, Absätze, Listenpunkte usw.
    foreach ($xpath->query('//h1|//h2|//h3|//h4|//h5|//h6|//p|//li|//span|//blockquote|//td') as $el) {
        $text = trim(preg_replace('/\s+/u', ' ', $el->textContent));
        if ($text !== '') {
            $result['texts'][] = [
                'tag'   => $el->nodeName,
                'class' => $el->getAttribute('class'),
                'text'  => $text,
            ];
        }
    }

    // Bilder
    foreach ($xpath->query('//img') as $el) {
        $result['images'][] = [
            'src'   => absoluteUrl($url, $el->getAttribute('src')),
            'alt'   => $el->getAttribute('alt'),
            'class' => $el->getAttribute('class'),
        ];
    }

    // Links
    foreach ($xpath->query('//a[@href]') as $el) {
        $result['links'][] = [
            'href'  => absoluteUrl($url, $el->getAttribute('href')),
            'text'  => trim(preg_replace('/\s+/u', ' ', $el->textContent)),
            'class' => $el->getAttribute('class'),
        ];
    }

    return $result;
}

/**
 * Gibt Daten als formatiertes JSON aus.
 */
function outputJson(array $data, int $status = 200): void
{
    if (PHP_SAPI !== 'cli') {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), PHP_EOL;
}

// ---------------------------------------------------------------------------
// Programmstart
// ---------------------------------------------------------------------------

$input = PHP_SAPI === 'cli' ? ($argv[1] ?? '') : ($_GET['domain'] ?? '');

// Kein Parameter im Browser -> Formular anzeigen
if ($input === '' && PHP_SAPI !== 'cli') {
    ?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <title>dd-scraper</title>
    <style>
        body { font-family: sans-serif; max-width: 600px; margin: 60px auto; }
        input { padding: 8px; width: 70%; }
        button { padding: 8px 16px; }
    </style>
</head>
<body>
    <h1>dd-scraper</h1>
    <form method="get">
        <input type="text" name="domain" placeholder="z.B. example.com" required>
        <button type="submit">Scrapen</button>
    </form>
</body>
</html>
    <?php
    exit;
}

$url = normalizeUrl($input);
if ($url === null) {
    outputJson(['error' => 'Bitte eine gültige Domain angeben, z.B. example.com'], 400);
    exit(1);
}

try {
    outputJson(scrape($url, fetchHtml($url)));
} catch (RuntimeException $e) {
    outputJson(['error' => $e->getMessage()], 502);
    exit(1);
}
