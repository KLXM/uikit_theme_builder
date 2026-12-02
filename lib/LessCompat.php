<?php

namespace UikitThemeBuilder;

/**
 * Korrekturen für wikimedia/less.php, die UIkit ab 3.24 braucht – eingesetzt in vendor/, auch nach composer update.
 *
 * 1. Selektoren: Funktions-Pseudoklassen mit verschachtelten Klammern, z. B.
 *    `.uk-form-small:is(.uk-input, .uk-select:not([multiple]))`. less.php (Stand Less.js 3.13) kennt in
 *    Parser::parseElement() nur Klammern ohne Verschachtelung und bricht ab. Less.js kann das ab 4.2
 *    (less/less.js#4290, Issue wikimedia/less.php#136). Die Regex wird rekursiv; Ergebnis identisch mit lessc 4.2.
 * 2./3. data-uri() und image-size(): fehlende Datei ergibt null statt eines Arrays (Deprecated-Meldungen unter PHP 8.1+),
 *    siehe LESS_PHP_BUGFIX.md.
 *
 * Jede Korrektur ist an ihrem Kommentar „uikit_theme_builder“ erkennbar und wird nur einmal eingesetzt.
 */
final class LessCompat
{
    private const MARKER = '/* uikit_theme_builder: ';

    /** @var array<string, array{file: string, search: string, replace: string}> */
    private const PATCHES = [
        'nested-pseudo' => [
            'file' => 'Parser.php',
            'search' => "?? \$this->matchReg( '/\\\\G\\([^&()@]+\\)/' )",
            'replace' => "?? \$this->matchReg( '/\\\\G\\((?:[^&()@]++|(?&p))*\\)(?(DEFINE)(?<p>\\((?:[^&()@]++|(?&p))*\\)))/' ) /* uikit_theme_builder: nested-pseudo */",
        ],
        'datauri-null' => [
            'file' => 'Functions.php',
            'search' => "\t\t[ \$filePath ] = Less_FileManager::getFilePath( \$filePath, \$this->currentFileInfo );\n\n\t\t// detect the mimetype if not given",
            'replace' => "\t\t\$filePathResult = Less_FileManager::getFilePath( \$filePath, \$this->currentFileInfo ); /* uikit_theme_builder: datauri-null */\n\t\tif ( !\$filePathResult ) {\n\t\t\t\$fallback = new Less_Tree_Url( ( \$filePathNode ?: \$mimetypeNode ), \$this->currentFileInfo );\n\t\t\treturn \$fallback->compile( \$this->env );\n\t\t}\n\t\t[ \$filePath ] = \$filePathResult;\n\n\t\t// detect the mimetype if not given",
        ],
        'imagesize-null' => [
            'file' => 'Functions.php',
            'search' => "\t\t[ \$filePath ] = Less_FileManager::getFilePath( \$filePath, \$this->currentFileInfo );\n\n\t\t\$mimetype = Less_Mime::lookup( \$filePath );",
            'replace' => "\t\t\$filePathResult = Less_FileManager::getFilePath( \$filePath, \$this->currentFileInfo ); /* uikit_theme_builder: imagesize-null */\n\t\tif ( !\$filePathResult || !\$filePathResult[0] || !file_exists( \$filePathResult[0] ) ) {\n\t\t\treturn [ 'width' => 0, 'height' => 0 ];\n\t\t}\n\t\t[ \$filePath ] = \$filePathResult;\n\n\t\t\$mimetype = Less_Mime::lookup( \$filePath );",
        ],
    ];

    private static ?array $status = null;

    /**
     * Korrekturen einsetzen, falls nötig. Rückgabe je Korrektur: 'ok' (vorhanden), 'patched' (eben eingesetzt),
     * 'not-needed' (Stelle gibt es nicht mehr, z. B. neuere less.php), 'failed' (Datei nicht beschreibbar).
     *
     * @return array<string, string>
     */
    public static function ensure(): array
    {
        if (null !== self::$status) {
            return self::$status;
        }
        $dir = self::libDir();
        $status = [];
        $contents = [];
        foreach (self::PATCHES as $key => $p) {
            $file = $dir . '/' . $p['file'];
            $contents[$file] ??= is_file($file) ? (string) file_get_contents($file) : '';
            $code = $contents[$file];
            if (str_contains($code, self::MARKER . $key . ' */')) {
                $status[$key] = 'ok';
            } elseif (str_contains($code, $p['search'])) {
                $contents[$file] = str_replace($p['search'], $p['replace'], $code);
                $status[$key] = 'patched';
            } else {
                $status[$key] = 'not-needed';
            }
        }
        foreach ($contents as $file => $code) {
            if ('' === $code || (string) @file_get_contents($file) === $code) {
                continue;
            }
            if (false === @file_put_contents($file, $code)) {
                foreach (self::PATCHES as $key => $p) {
                    if ($dir . '/' . $p['file'] === $file && 'patched' === $status[$key]) {
                        $status[$key] = 'failed';
                    }
                }
                continue;
            }
            if (function_exists('opcache_invalidate')) {
                opcache_invalidate($file, true);
            }
        }

        return self::$status = $status;
    }

    /**
     * Selbsttest: kompiliert einen Selektor, den UIkit ab 3.24 nutzt. true = less.php kann es (gepatcht oder nativ).
     */
    public static function selfTest(): bool
    {
        self::ensure();
        try {
            $parser = new \Less_Parser(['compress' => true]);
            $parser->parse('.a:is(.b, .c:not([x]):not([y])){color:red}');

            return str_contains(str_replace(' ', '', $parser->getCss()), ':is(.b,.c:not([x]):not([y]))');
        } catch (\Throwable) {
            return false;
        }
    }

    /** Ordner von less.php ermitteln, ohne Less_Parser zu laden (sonst liefe in diesem Aufruf noch der alte Code) */
    private static function libDir(): string
    {
        foreach ([__DIR__ . '/../vendor/wikimedia/less.php/lib/Less', __DIR__ . '/vendor/wikimedia/less.php/lib/Less'] as $dir) {
            if (is_file($dir . '/Parser.php')) {
                return (string) realpath($dir);
            }
        }
        foreach (spl_autoload_functions() ?: [] as $loader) {
            if (is_array($loader) && $loader[0] instanceof \Composer\Autoload\ClassLoader && ($file = $loader[0]->findFile('Less_Parser'))) {
                return dirname((string) realpath($file));
            }
        }

        return dirname((string) (new \ReflectionClass(\Less_Parser::class))->getFileName());
    }
}
