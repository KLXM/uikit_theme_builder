<?php

/**
 * Live-Vorschau im Theme-Editor.
 *
 * - action=css: kompiliert die ungespeicherten Formularwerte des Editors zu CSS und gibt es als JSON zurück.
 *   Es wird nichts gespeichert: kein Theme-JSON, keine Datei unter themes/compiled, kein Fonts-Cache –
 *   nur eine temporäre LESS-Datei, die sofort wieder gelöscht wird.
 * - action=url: liefert die Frontend-Adresse eines Artikels (für „Seite der Website“ in der Vorschau).
 *
 * Nur für angemeldete Backend-Benutzer mit dem Recht uikit_theme_builder[editor], mit CSRF-Token.
 */
class rex_api_uikit_theme_preview extends rex_api_function
{
    protected $published = false;

    public const CSRF_KEY = 'uikit-theme-preview';

    /** Parameter, mit dem das Frontend eine Seite als Live-Vorschau ausliefert (siehe boot.php) */
    public const FRONTEND_PARAM = 'utb_live_preview';

    public function execute()
    {
        rex_response::cleanOutputBuffers();

        try {
            \UikitThemeBuilder\ApiGuard::check(['editor']);
        } catch (rex_api_exception $e) {
            $this->send(['success' => false, 'error' => rex_i18n::rawMsg('uikit_theme_builder_live_error_perm')], rex_response::HTTP_FORBIDDEN);
        }

        if (!rex_csrf_token::factory(self::CSRF_KEY)->isValid()) {
            $this->send(['success' => false, 'error' => rex_i18n::rawMsg('csrf_token_invalid')], rex_response::HTTP_FORBIDDEN);
        }

        $action = rex_request('action', 'string', 'css');
        if ('url' === $action) {
            $this->send($this->articleUrl(rex_request('article_id', 'int', 0), rex_request('clang', 'int', 0)));
        }

        $this->send($this->compile());
    }

    /**
     * @return array<string, mixed>
     */
    private function compile(): array
    {
        $themeKey = (string) rex_post('theme_key', 'string', '');
        if (!preg_match('/^[a-z0-9_]+$/', $themeKey)) {
            $themeKey = 'new_theme';
        }

        // Dieselben Widgets wie im Editor (pages/editor.php)
        $widgets = [
            new \UikitThemeBuilder\Widget\ColorsWidget(),
            new \UikitThemeBuilder\Widget\TypographyWidget(),
            new \UikitThemeBuilder\Widget\FormWidget(),
            new \UikitThemeBuilder\Widget\CardWidget(),
            new \UikitThemeBuilder\Widget\SearchWidget(),
            new \UikitThemeBuilder\Widget\BreakpointsWidget(),
            new \UikitThemeBuilder\Widget\BorderWidget(),
            new \UikitThemeBuilder\Widget\ShadowWidget(),
            new \UikitThemeBuilder\Widget\ContainerWidget(),
            new \UikitThemeBuilder\Widget\NavbarWidget(),
            new \UikitThemeBuilder\Widget\ComponentsWidget(),
            new \UikitThemeBuilder\Widget\ComponentSelectionWidget(),
            new \UikitThemeBuilder\Widget\CustomStylesWidget(),
            new \UikitThemeBuilder\Widget\StyleSetSelectionWidget(),
        ];

        // wie beim Speichern: bei bestehenden Themes keine nie gesetzten, unveränderten Standardwerte
        $stored = 'new_theme' !== $themeKey ? (new \UikitThemeBuilder\UikitThemeBuilderManager())->loadTheme($themeKey) : null;
        $themeData = \UikitThemeBuilder\ThemeFormData::collect(
            $widgets,
            $_POST,
            is_array($stored['data'] ?? null) ? $stored['data'] : null,
        );
        $themeData['_meta'] = ['title' => (string) rex_post('theme_title', 'string', ''), 'key' => $themeKey];

        $manager = new \UikitThemeBuilder\UikitThemeBuilderManager();
        // Die Kompilier-Schritte des Managers ohne dessen Speichern (saveCssFile, Fonts-Cache) –
        // der Manager selbst bleibt unverändert, daher der Aufruf über Reflection.
        $call = static function (string $method, mixed ...$args) use ($manager): mixed {
            $reflection = new ReflectionMethod($manager, $method);
            return $reflection->invoke($manager, ...$args);
        };

        $tempFile = null;
        $start = microtime(true);
        try {
            $variables = (string) $call('generateLessVariables', $themeData);
            $customLess = $manager->generateCustomLess($themeData);
            $user = rex::getUser();
            $tempName = 'livepreview_' . ($user ? $user->getId() : 0) . '_' . bin2hex(random_bytes(4));
            $tempFile = (string) $call(
                'createTempLessFile',
                $variables,
                $customLess,
                $tempName,
                \UikitThemeBuilder\Widget\ComponentSelectionWidget::disabledFrom($themeData),
            );
            $css = (string) $call('fixAssetPaths', (string) $call('compileLess', $tempFile, true));

            $legacy = $call('getExtraStylesCss', $themeKey, $themeData);
            if (is_string($legacy) && '' !== $legacy) {
                $css .= "\n" . $legacy;
            }
        } catch (Throwable $e) {
            return [
                'success' => false,
                'error' => rex_i18n::rawMsg('uikit_theme_builder_live_error_compile', $e->getMessage()),
            ];
        } finally {
            if (null !== $tempFile && is_file($tempFile)) {
                @unlink($tempFile);
            }
        }

        // Im Backend erzeugte Adressen beginnen mit "../assets/" – in einer Frontend-Seite (auch in Unterordnern)
        // brauchen sie den absoluten Pfad der Installation
        $basePath = rtrim((string) (parse_url(rex::getServer(), PHP_URL_PATH) ?: '/'), '/') . '/';
        $css = str_replace(['url("../assets/', "url('../assets/", 'url(../assets/'], ['url("' . $basePath . 'assets/', "url('" . $basePath . 'assets/', 'url(' . $basePath . 'assets/'], $css);

        return [
            'success' => true,
            'css' => $css,
            'time' => round(microtime(true) - $start, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function articleUrl(int $articleId, int $clangId): array
    {
        $article = $articleId > 0 ? rex_article::get($articleId, $clangId > 0 ? $clangId : null) : null;
        if (!$article instanceof rex_article) {
            return ['success' => false, 'error' => rex_i18n::rawMsg('uikit_theme_builder_live_error_article')];
        }

        // Relative Adressen (gleiche Domain) löst das Skript im Backend gegen die aktuelle Adresse auf
        $url = rex_getUrl($article->getId(), $article->getClangId(), [self::FRONTEND_PARAM => 1], '&');

        return [
            'success' => true,
            'url' => $url,
            'name' => $article->getName(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    private function send(array $data, string $status = rex_response::HTTP_OK): never
    {
        rex_response::cleanOutputBuffers();
        rex_response::setStatus($status);
        rex_response::setHeader('Cache-Control', 'no-store');
        rex_response::sendJson($data);
        exit;
    }
}
