<?php

namespace UikitThemeBuilder;

/**
 * Google Fonts Manager
 * Verwaltet das Herunterladen und Speichern von Google Fonts für lokale DSGVO-konforme Nutzung
 */
class GoogleFontsManager
{
    private string $fontsDir;
    private string $assetsDir;
    private string $dataFile;
    
    public function __construct()
    {
        $this->fontsDir = \rex_path::addonData('uikit_theme_builder') . 'fonts/';
        $this->assetsDir = \rex_path::assets('addons/uikit_theme_builder/fonts/');
        $this->dataFile = \rex_path::addonData('uikit_theme_builder') . 'fonts.json';
        
        // Verzeichnisse erstellen
        if (!is_dir($this->fontsDir)) {
            \rex_dir::create($this->fontsDir);
        }
        if (!is_dir($this->assetsDir)) {
            \rex_dir::create($this->assetsDir);
        }
    }
    
    /**
     * Google Font herunterladen und lokal speichern
     */
    /** Zeichensätze, die standardmäßig geladen werden (Fontsource) */
    public const DEFAULT_SUBSETS = ['latin', 'latin-ext'];

    /**
     * Quelle für Downloads: „fontsource“ (Standard: api.fontsource.org, Rückfall Google) oder „google“.
     */
    public static function source(): string
    {
        return 'google' === \rex_addon::get('uikit_theme_builder')->getConfig('font_source', 'fontsource') ? 'google' : 'fontsource';
    }

    /**
     * Schrift herunterladen und lokal ausliefern. Quelle nach Einstellung: Fontsource zuerst (saubere JSON-API mit
     * Schnitten, Zeichensätzen, Version und Lizenz), Google Fonts als Rückfall, wenn Fontsource die Schrift nicht kennt.
     *
     * @param list<string>|null $subsets Zeichensätze (nur Fontsource), null = DEFAULT_SUBSETS
     */
    public function downloadFont(string $fontFamily, array $variants = ['400'], ?array $subsets = null): array
    {
        if ('fontsource' === self::source()) {
            $result = $this->downloadFromFontsource($fontFamily, $variants, $subsets ?? self::DEFAULT_SUBSETS);
            if (null !== $result) {
                return $result;
            }
        }

        return $this->downloadFromGoogle($fontFamily, $variants);
    }

    /**
     * Download über Fontsource. null = Schrift dort nicht vorhanden oder API nicht erreichbar (dann Google).
     *
     * @param list<string> $subsets
     */
    private function downloadFromFontsource(string $fontFamily, array $variants, array $subsets): ?array
    {
        $id = strtolower((string) preg_replace('/[^a-z0-9]+/i', '-', trim($fontFamily)));
        $id = trim($id, '-');
        if ('' === $id) {
            return null;
        }
        $json = $this->httpGet('https://api.fontsource.org/v1/fonts/' . rawurlencode($id));
        $meta = null !== $json ? json_decode($json, true) : null;
        if (!is_array($meta) || !isset($meta['variants']) || !is_array($meta['variants'])) {
            return null;
        }

        $fontDir = $this->fontsDir . $this->sanitizeFontName($fontFamily) . '/';
        $assetsPath = $this->assetsDir . $this->sanitizeFontName($fontFamily) . '/';
        foreach ([$fontDir, $assetsPath] as $dir) {
            if (!is_dir($dir)) {
                \rex_dir::create($dir);
            }
        }

        $family = (string) ($meta['family'] ?? $fontFamily);
        $available = array_map('strval', (array) ($meta['subsets'] ?? []));
        $subsets = array_values(array_intersect($subsets, $available)) ?: [(string) ($meta['defSubset'] ?? 'latin')];
        $ranges = (array) ($meta['unicodeRange'] ?? []);
        $faces = [];
        $files = [];
        $missing = [];
        foreach ($this->normalizeVariants($variants) as [$weight, $style]) {
            $byStyle = $meta['variants'][$weight][$style] ?? null;
            if (!is_array($byStyle)) {
                $missing[] = $weight . ('italic' === $style ? 'italic' : '');
                continue;
            }
            foreach ($subsets as $subset) {
                $url = (string) ($byStyle[$subset]['url']['woff2'] ?? '');
                if ('' === $url) {
                    continue;
                }
                $fileName = $id . '-' . $subset . '-' . $weight . '-' . $style . '.woff2';
                $data = $this->httpGet($url);
                if (null === $data || '' === $data) {
                    continue;
                }
                file_put_contents($fontDir . $fileName, $data);
                copy($fontDir . $fileName, $assetsPath . $fileName);
                $files[$url] = [
                    'local_path' => $fontDir . $fileName,
                    'public_path' => $assetsPath . $fileName,
                    'url' => $this->sanitizeFontName($fontFamily) . '/' . $fileName,
                    'filename' => $fileName,
                ];
                $face = "/* {$subset} */\n@font-face {\n"
                    . "  font-family: '" . str_replace("'", '', $family) . "';\n"
                    . "  font-style: {$style};\n  font-weight: {$weight};\n  font-display: swap;\n"
                    . "  src: url('" . $this->sanitizeFontName($fontFamily) . '/' . $fileName . "') format('woff2');\n";
                if (!empty($ranges[$subset])) {
                    $face .= '  unicode-range: ' . preg_replace('/\s*,\s*/', ', ', (string) $ranges[$subset]) . ";\n";
                }
                $faces[] = $face . '}';
            }
        }
        if ([] === $faces) {
            return ['success' => false, 'message' => "Fontsource: no files for '{$fontFamily}' (" . implode(', ', $missing) . ')'];
        }

        $version = (string) ($meta['version'] ?? '');
        $license = is_array($meta['license'] ?? null) ? (string) ($meta['license']['type'] ?? '') : (string) ($meta['license'] ?? '');
        $css = "/* Local font: {$family} */\n/* Source: Fontsource (api.fontsource.org/v1/fonts/{$id}), version {$version}, license {$license} */\n"
            . '/* Downloaded: ' . date('Y-m-d H:i:s') . " */\n\n" . implode("\n\n", $faces) . "\n";
        $cssFile = $this->assetsDir . $this->sanitizeFontName($fontFamily) . '.css';
        file_put_contents($cssFile, $css);

        $this->saveFontInfo($fontFamily, [
            'variants' => $variants,
            'subsets' => $subsets,
            'files' => $files,
            'css_file' => $cssFile,
            'css_url' => \rex_url::assets('addons/uikit_theme_builder/fonts/' . $this->sanitizeFontName($fontFamily) . '.css'),
            'category' => (string) ($meta['category'] ?? $this->detectFontCategory($fontFamily)),
            'source' => 'fontsource',
            'version' => $version,
            'license' => $license,
            'downloaded' => date('Y-m-d H:i:s'),
        ]);

        $message = "Font '{$family}' downloaded from Fontsource (" . count($files) . ' files)';
        if ([] !== $missing) {
            $message .= ', not available: ' . implode(', ', $missing);
        }

        return ['success' => true, 'message' => $message, 'files' => $files, 'source' => 'fontsource'];
    }

    /**
     * Varianten wie „400“, „400italic“, „regular“, „italic“ → [[Gewicht, normal|italic], …]
     *
     * @return list<array{0: string, 1: string}>
     */
    private function normalizeVariants(array $variants): array
    {
        $out = [];
        foreach ($variants ?: ['400'] as $variant) {
            $variant = strtolower(trim((string) $variant));
            $variant = ['regular' => '400', 'italic' => '400italic'][$variant] ?? $variant;
            if (preg_match('/^(100|200|300|400|500|600|700|800|900)(italic)?$/', $variant, $m)) {
                $out[$m[1] . (isset($m[2]) ? 'i' : 'n')] = [$m[1], isset($m[2]) ? 'italic' : 'normal'];
            }
        }

        return array_values($out ?: ['400n' => ['400', 'normal']]);
    }

    private function httpGet(string $url): ?string
    {
        $context = stream_context_create(['http' => ['method' => 'GET', 'timeout' => 30, 'ignore_errors' => true,
            'header' => ['User-Agent: REDAXO uikit_theme_builder', 'Accept: application/json, font/woff2, */*']]]);
        $data = @file_get_contents($url, false, $context);
        if (false === $data) {
            return null;
        }
        $status = 0;
        foreach (($http_response_header ?? []) as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', $line, $m)) {
                $status = (int) $m[1];
            }
        }

        return $status >= 200 && $status < 300 ? $data : null;
    }

    /**
     * Download über die Google-Fonts-API (bisheriger Weg)
     */
    private function downloadFromGoogle(string $fontFamily, array $variants = ['400']): array
    {
        try {
            // Google Fonts CSS URL erstellen
            $fontUrl = $this->buildGoogleFontsUrl($fontFamily, $variants);
            
            // Debug: URL loggen
            \rex_logger::factory()->log('info', 'GoogleFontsManager: Attempting to fetch ' . $fontUrl, [], 'uikit_theme_builder');
            
            // CSS-Inhalt von Google abrufen
            $cssContent = $this->fetchGoogleFontsCss($fontUrl);
            
            if (!$cssContent) {
                return ['success' => false, 'message' => 'Konnte Font-CSS nicht abrufen'];
            }
            
            // Font-Dateien aus CSS extrahieren und herunterladen
            $downloadedFiles = $this->downloadFontFiles($cssContent, $fontFamily);
            
            if (empty($downloadedFiles)) {
                return ['success' => false, 'message' => 'Keine Font-Dateien gefunden'];
            }
            
            // Lokale CSS-Datei erstellen
            $localCss = $this->createLocalCss($cssContent, $downloadedFiles, $fontFamily, $variants);
            $cssFile = $this->assetsDir . $this->sanitizeFontName($fontFamily) . '.css';
            file_put_contents($cssFile, $localCss);

            $cssUrl = \rex_url::assets('addons/uikit_theme_builder/fonts/' . $this->sanitizeFontName($fontFamily) . '.css');
            
            // Font-Info speichern
            $this->saveFontInfo($fontFamily, [
                'variants' => $variants,
                'files' => $downloadedFiles,
                'css_file' => $cssFile,
                'css_url' => $cssUrl,
                'category' => $this->detectFontCategory($fontFamily),
                'source' => 'google',
                'downloaded' => date('Y-m-d H:i:s')
            ]);
            
            return [
                'success' => true, 
                'message' => "Font '{$fontFamily}' erfolgreich heruntergeladen",
                'files' => $downloadedFiles
            ];
            
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * Google Fonts URL erstellen
     */
    private function buildGoogleFontsUrl(string $fontFamily, array $variants): string
    {
        // Font-Familie bereinigen und URL-encodieren
        $family = trim($fontFamily);
        $family = str_replace(' ', '+', $family);
        
        // Standard-Varianten falls leer
        if (empty($variants)) {
            $variants = ['400'];
        }
        
        // Gültige Varianten: Gewicht (400) oder Gewicht + „italic“ (400italic, „italic“ = 400italic, „regular“ = 400)
        $pairs = [];
        foreach ($variants as $variant) {
            $variant = strtolower(trim((string) $variant));
            $variant = ['regular' => '400', 'italic' => '400italic'][$variant] ?? $variant;
            if (preg_match('/^(100|200|300|400|500|600|700|800|900)(italic)?$/', $variant, $m)) {
                $pairs[(isset($m[2]) ? '1' : '0') . ',' . $m[1]] = true;
            }
        }
        if ([] === $pairs) {
            $pairs = ['0,400' => true];
        }
        $pairs = array_keys($pairs);
        sort($pairs);

        // nur aufrecht: bisherige Form (wght@400;700), sonst ital,wght@0,400;1,400
        if (!array_filter($pairs, static fn (string $p): bool => str_starts_with($p, '1,'))) {
            $weights = implode(';', array_map(static fn (string $p): string => substr($p, 2), $pairs));

            return "https://fonts.googleapis.com/css2?family={$family}:wght@{$weights}&display=swap";
        }

        return "https://fonts.googleapis.com/css2?family={$family}:ital,wght@" . implode(';', $pairs) . "&display=swap";
    }
    
    /**
     * CSS-Inhalt von Google Fonts abrufen
     */
    private function fetchGoogleFontsCss(string $url): string
    {
        // Debug: URL ausgeben
        error_log("GoogleFontsManager: Fetching URL: " . $url);
        
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'header' => [
                    // User-Agent für moderne Browser (wichtig für woff2)
                    'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36'
                ],
                'timeout' => 30,
                'ignore_errors' => true // Um HTTP-Fehler-Details zu erhalten
            ]
        ]);
        
        $css = file_get_contents($url, false, $context);
        
        if ($css === false) {
            // Detaillierte Fehlermeldung
            $error = error_get_last();
            $errorMsg = 'Konnte Google Fonts CSS nicht abrufen';
            if ($error && isset($error['message'])) {
                $errorMsg .= ': ' . $error['message'];
            }
            throw new \Exception($errorMsg . ' (URL: ' . $url . ')');
        }
        
        return $css;
    }
    
    /**
     * Test-Methode für URL-Generierung (Debug)
     */
    public function testUrlGeneration(string $fontFamily, array $variants = ['400']): string
    {
        return $this->buildGoogleFontsUrl($fontFamily, $variants);
    }
    
    /**
     * Font-Dateien aus CSS extrahieren und herunterladen
     */
    private function downloadFontFiles(string $css, string $fontFamily): array
    {
        $downloadedFiles = [];
        $fontDir = $this->fontsDir . $this->sanitizeFontName($fontFamily) . '/';
        
        if (!is_dir($fontDir)) {
            \rex_dir::create($fontDir);
        }
        
        // URLs aus CSS extrahieren (woff2 und woff)
        preg_match_all('/url\((https:\/\/fonts\.gstatic\.com\/[^)]+)\)/', $css, $matches);
        
        foreach ($matches[1] as $fontUrl) {
            $fileName = basename(parse_url($fontUrl, PHP_URL_PATH));
            $localPath = $fontDir . $fileName;
            
            // Font-Datei herunterladen
            $fontData = file_get_contents($fontUrl);
            
            if ($fontData !== false) {
                file_put_contents($localPath, $fontData);
                
                // Auch in Assets-Verzeichnis kopieren (öffentlich zugänglich)
                $assetsPath = $this->assetsDir . $this->sanitizeFontName($fontFamily) . '/';
                if (!is_dir($assetsPath)) {
                    \rex_dir::create($assetsPath);
                }
                copy($localPath, $assetsPath . $fileName);
                
                $downloadedFiles[$fontUrl] = [
                    'local_path' => $localPath,
                    'public_path' => $assetsPath . $fileName,
                    'url' => $this->sanitizeFontName($fontFamily) . '/' . $fileName, // Relativer Pfad von CSS-Datei aus
                    'filename' => $fileName
                ];
            }
        }
        
        return $downloadedFiles;
    }
    
    /**
     * Lokale CSS-Datei erstellen (ersetzt Google URLs durch lokale)
     */
    private function createLocalCss(string $originalCss, array $downloadedFiles, string $fontFamily, array $variants = ['400']): string
    {
        $localCss = $originalCss;
        
        // Google URLs durch lokale URLs ersetzen
        foreach ($downloadedFiles as $originalUrl => $fileInfo) {
            $localCss = str_replace($originalUrl, $fileInfo['url'], $localCss);
        }
        
        // Header hinzufügen
        $header = "/* Local Google Font: {$fontFamily} */\n";
        $header .= "/* Downloaded: " . date('Y-m-d H:i:s') . " */\n";
        $header .= "/* Original URL: " . $this->buildGoogleFontsUrl($fontFamily, $variants) . " */\n\n";
        
        return $header . $localCss;
    }
    
    /**
     * Font-Info in JSON-Datei speichern
     */
    private function saveFontInfo(string $fontFamily, array $info): void
    {
        $fonts = $this->getDownloadedFonts();
        $fonts[$fontFamily] = $info;
        
        file_put_contents($this->dataFile, json_encode($fonts, JSON_PRETTY_PRINT));
    }
    
    /**
     * Alle heruntergeladenen Fonts abrufen
     */
    public function getDownloadedFonts(): array
    {
        if (!file_exists($this->dataFile)) {
            return [];
        }
        
        return self::readFonts($this->dataFile);
    }

    /**
     * fonts.json lesen, Pfade auf diese Installation umgerechnet (siehe localPath()).
     *
     * @return array<string, array<string, mixed>>
     */
    public static function readFonts(?string $file = null): array
    {
        $file ??= \rex_path::addonData('uikit_theme_builder') . 'fonts.json';
        if (!is_file($file)) {
            return [];
        }
        $fonts = json_decode((string) file_get_contents($file), true);
        if (!is_array($fonts)) {
            return [];
        }
        foreach ($fonts as $family => $info) {
            if (!is_array($info)) {
                continue;
            }
            if (isset($info['css_file']) && is_string($info['css_file'])) {
                $fonts[$family]['css_file'] = self::localPath($info['css_file']);
            }
            foreach ((array) ($info['files'] ?? []) as $key => $entry) {
                foreach (['local_path', 'public_path'] as $field) {
                    if (is_array($entry) && isset($entry[$field]) && is_string($entry[$field])) {
                        $fonts[$family]['files'][$key][$field] = self::localPath($entry[$field]);
                    }
                }
            }
        }

        return $fonts;
    }

    /**
     * Absoluter Pfad aus fonts.json für diese Installation: fonts.json kann von einer anderen Installation stammen
     * (Deploy von lokal nach live, z. B. /var/www/html/public/…). Solche Pfade werden über den Teil ab
     * „data/addons/uikit_theme_builder/“ bzw. „assets/addons/uikit_theme_builder/“ neu gebildet – ohne den fremden Pfad
     * anzufassen (is_file() darauf löst bei open_basedir eine Warnung aus).
     */
    public static function localPath(string $path): string
    {
        if ('' === $path || str_starts_with($path, \rex_path::base())) {
            return $path;
        }
        foreach (['/data/addons/uikit_theme_builder/' => \rex_path::addonData('uikit_theme_builder'), '/assets/addons/uikit_theme_builder/' => \rex_path::addonAssets('uikit_theme_builder')] as $marker => $base) {
            $pos = strrpos($path, $marker);
            if (false !== $pos) {
                return $base . substr($path, $pos + strlen($marker));
            }
        }

        return $path;
    }
    
    /**
     * Font löschen
     */
    public function deleteFont(string $fontFamily): array
    {
        try {
            $fonts = $this->getDownloadedFonts();
            
            if (!isset($fonts[$fontFamily])) {
                return ['success' => false, 'message' => 'Font nicht gefunden'];
            }
            
            $fontInfo = $fonts[$fontFamily];
            
            // Dateien löschen
            $fontDir = $this->fontsDir . $this->sanitizeFontName($fontFamily) . '/';
            $assetsDir = $this->assetsDir . $this->sanitizeFontName($fontFamily) . '/';
            
            if (is_dir($fontDir)) {
                \rex_dir::delete($fontDir);
            }
            
            if (is_dir($assetsDir)) {
                \rex_dir::delete($assetsDir);
            }
            
            // CSS-Datei löschen
            if (isset($fontInfo['css_file']) && file_exists($fontInfo['css_file'])) {
                unlink($fontInfo['css_file']);
            }
            
            // Aus JSON entfernen
            unset($fonts[$fontFamily]);
            file_put_contents($this->dataFile, json_encode($fonts, JSON_PRETTY_PRINT));
            
            return ['success' => true, 'message' => "Font '{$fontFamily}' wurde gelöscht"];
            
        } catch (\Exception $e) {
            return ['success' => false, 'message' => $e->getMessage()];
        }
    }
    
    /**
     * System-Fonts abrufen (Fallback-Liste)
     */
    public function getSystemFonts(): array
    {
        return [
            ['family' => 'Arial', 'category' => 'sans-serif'],
            ['family' => 'Helvetica', 'category' => 'sans-serif'],
            ['family' => 'Times New Roman', 'category' => 'serif'],
            ['family' => 'Times', 'category' => 'serif'],
            ['family' => 'Courier New', 'category' => 'monospace'],
            ['family' => 'Courier', 'category' => 'monospace'],
            ['family' => 'Verdana', 'category' => 'sans-serif'],
            ['family' => 'Georgia', 'category' => 'serif'],
            ['family' => 'Palatino', 'category' => 'serif'],
            ['family' => 'Garamond', 'category' => 'serif'],
            ['family' => 'Bookman', 'category' => 'serif'],
            ['family' => 'Comic Sans MS', 'category' => 'cursive'],
            ['family' => 'Trebuchet MS', 'category' => 'sans-serif'],
            ['family' => 'Arial Black', 'category' => 'sans-serif'],
            ['family' => 'Impact', 'category' => 'sans-serif']
        ];
    }
    
    /**
     * Alle verfügbaren Fonts (heruntergeladen + System) für Typography Widget
     */
    public function getAllAvailableFonts(): array
    {
        $availableFonts = [];
        
        // Heruntergeladene Google Fonts
        $downloadedFonts = $this->getDownloadedFonts();
        foreach ($downloadedFonts as $fontFamily => $info) {
            $availableFonts[] = [
                'family' => $fontFamily,
                'category' => $info['category'] ?? 'sans-serif',
                'source' => 'google',
                'variants' => $info['variants'] ?? ['400'],
                'css_file' => $info['css_file'] ?? null
            ];
        }
        
        // System Fonts
        foreach ($this->getSystemFonts() as $font) {
            $availableFonts[] = [
                'family' => $font['family'],
                'category' => $font['category'],
                'source' => 'system',
                'variants' => ['400', '700'], // Standard Annahme für System-Fonts
                'css_file' => null
            ];
        }
        
        return $availableFonts;
    }
    
    /**
     * CSS für verwendete Fonts generieren
     */
    public function generateFontCss(array $usedFonts): string
    {
        $css = "/* UIKit Theme Builder - Font CSS */\n";
        $css .= "/* Generated: " . date('Y-m-d H:i:s') . " */\n\n";
        
        $downloadedFonts = $this->getDownloadedFonts();
        
        foreach ($usedFonts as $fontFamily) {
            if (isset($downloadedFonts[$fontFamily])) {
                $fontInfo = $downloadedFonts[$fontFamily];
                if (isset($fontInfo['css_file']) && file_exists($fontInfo['css_file'])) {
                    $css .= "/* {$fontFamily} */\n";
                    $css .= file_get_contents($fontInfo['css_file']) . "\n\n";
                }
            }
        }
        
        return $css;
    }
    
    /**
     * Font-Namen für Dateisystem bereinigen
     */
    private function sanitizeFontName(string $fontName): string
    {
        return preg_replace('/[^a-zA-Z0-9_-]/', '_', $fontName);
    }
    
    /**
     * Font-Kategorie erkennen (sehr basic)
     */
    private function detectFontCategory(string $fontFamily): string
    {
        $serifIndicators = ['serif', 'times', 'georgia', 'garamond', 'baskerville', 'playfair', 'merriweather', 'lora'];
        $monospaceIndicators = ['mono', 'code', 'courier', 'consolas', 'fira', 'source code'];
        
        $lowerName = strtolower($fontFamily);
        
        foreach ($serifIndicators as $indicator) {
            if (strpos($lowerName, $indicator) !== false) {
                return 'serif';
            }
        }
        
        foreach ($monospaceIndicators as $indicator) {
            if (strpos($lowerName, $indicator) !== false) {
                return 'monospace';
            }
        }
        
        return 'sans-serif'; // Standard-Annahme
    }
}