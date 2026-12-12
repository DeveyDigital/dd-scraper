# dd-scraper

Ein kleines PHP-Script, das eine Webseite einliest und alle **Texte**, **Bilder** und **Links**
mit ihrer jeweiligen **CSS-Klasse** als JSON ausgibt.

## Voraussetzungen

- PHP 8.0 oder neuer (mit der Erweiterung `dom`, ist meist schon dabei)

## Benutzung

### Im Browser

```bash
php -S localhost:8000
```

Dann `http://localhost:8000` öffnen und eine Domain ins Textfeld eingeben,
oder direkt per Parameter: `http://localhost:8000/?domain=example.com`

### Im Terminal

```bash
php index.php example.com
```

## Beispielausgabe

```json
{
    "url": "https://example.com",
    "texts": [
        { "tag": "h1", "class": "title", "text": "Hallo" }
    ],
    "images": [
        { "src": "https://example.com/logo.png", "alt": "Logo", "class": "logo" }
    ],
    "links": [
        { "href": "https://example.com/kontakt", "text": "Kontakt", "class": "btn" }
    ]
}
```

## Hinweis

Bitte nur Seiten scrapen, bei denen das erlaubt ist (siehe `robots.txt` und Nutzungsbedingungen der Seite).
