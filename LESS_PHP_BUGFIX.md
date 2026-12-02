# less.php – Korrekturen für UIkit

Seit 2.8.0 setzt `lib/LessCompat.php` alle Korrekturen automatisch in `vendor/wikimedia/less.php` ein, vor jedem
Kompilieren und auch nach einem `composer update`. Jede Korrektur trägt den Kommentar `/* uikit_theme_builder: … */`
und wird nur einmal eingesetzt. Fehlt die Stelle in einer künftigen less.php-Version, meldet `LessCompat::ensure()`
„not-needed“. `LessCompat::selfTest()` prüft, ob moderne Selektoren kompilieren.

## 1. Verschachtelte Funktions-Pseudoklassen (UIkit ab 3.24)

UIkit nutzt z. B. `.uk-form-small:is(.uk-input, .uk-search-input, .uk-select:not([multiple]):not([size]))`.
less.php 5.5 (Stand Less.js 3.13) bricht ab: „ParseError: Unexpected input in form.less on line 542“.

Ursache in `Parser::parseElement()`: Klammer-Argumente in Selektoren werden mit `\([^&()@]+\)` erkannt – ohne
verschachtelte Klammern. Die Korrektur macht den Ausdruck rekursiv:

```php
?? $this->matchReg( '/\\G\((?:[^&()@]++|(?&p))*\)(?(DEFINE)(?<p>\((?:[^&()@]++|(?&p))*\)))/' )
```

Die Rekursion steht in einem `DEFINE`-Block, damit `matchReg()` weiter einen String liefert (eine Gruppe würde ein
Array ergeben). Geprüft: UIkit 3.25.31 (`uikit.theme.less`) kompiliert damit identisch zu lessc 4.2.2 (bis auf
`data-uri()`, das less.php einbettet). Upstream: wikimedia/less.php#136, in Less.js behoben mit less/less.js#4290.

## 2. data-uri() und 3. image-size() bei fehlender Datei


Die `Less_FileManager::getFilePath()` Funktion kann `null` zurückgeben, wenn keine gültige Datei gefunden wird. In `Functions.php` wurde das Ergebnis jedoch direkt destructured:

```php
[ $filePath ] = Less_FileManager::getFilePath( $filePath, $this->currentFileInfo );
```

Dies führte dazu, dass `$filePath` zu `null` wurde und anschließend an `file_exists()` übergeben wurde.

### Lösung
Zwei Fixes in `vendor/wikimedia/less.php/lib/Less/Functions.php`:

### 1. data-uri() Funktion (Zeile ~1001)
```php
$filePathResult = Less_FileManager::getFilePath( $filePath, $this->currentFileInfo );
if ( !$filePathResult ) {
    $fallback = new Less_Tree_Url( ( $filePathNode ?: $mimetypeNode ), $this->currentFileInfo );
    return $fallback->compile( $this->env );
}
[ $filePath ] = $filePathResult;
```

### 2. getImageSize() Funktion (Zeile ~1145)
```php
$filePathResult = Less_FileManager::getFilePath( $filePath, $this->currentFileInfo );
if ( !$filePathResult ) {
    return [ "width" => 0, "height" => 0 ];
}
[ $filePath ] = $filePathResult;

if ( !$filePath || !file_exists( $filePath ) ) {
    return [ "width" => 0, "height" => 0 ];
}
```

## Validierung
Der Test `test_less_fix.php` validiert beide Fixes und bestätigt, dass keine Deprecated Warnings mehr auftreten.

## Status
- ✅ Alle PHP 8.1+ Deprecated Warnings behoben
- ✅ Funktionalität bleibt vollständig erhalten
- ✅ Graceful Fallbacks für ungültige Dateipfade
- ✅ Test-Validierung erfolgreich