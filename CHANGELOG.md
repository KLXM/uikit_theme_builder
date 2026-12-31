# Changelog

## [2.13.0] – 2026-12-31

Abwärtskompatibel: ja (Format der Theme-Dateien unverändert, neu ist nur das Feld `modified_by`).

### Added

- **Versionen:** Beim Speichern mit Änderungen wird der vorherige Stand eines Themes aufbewahrt, höchstens die letzten 5
  (`themes/history/<theme>/`). In der Theme-Übersicht unter **Aktionen → Versionen** stehen Zeitpunkt und Benutzer;
  **Wiederherstellen** fragt nach, übernimmt den Stand und kompiliert das CSS neu. Der aktuelle Stand wird dabei selbst
  als Version gesichert. Speichern ohne Änderung erzeugt keine Version; beim Löschen eines Themes werden seine Versionen
  mit entfernt.
- Theme-Dateien merken sich, wer zuletzt gespeichert hat (`modified_by`).
- API: `UikitThemeBuilderManager::listThemeVersions()` und `restoreThemeVersion()`.

### Changed

- README: „Versionierung“ meinte das Cache-Busting der Assets (`?v=<Dateizeit>`) – jetzt so benannt, Versionen sind
  beschrieben.

## [2.12.1] – 2026-12-06

Abwärtskompatibel: ja (Format von fonts.json unverändert).

### Fixed

- **Schriften nach einem Deploy:** `fonts.json` speichert absolute Pfade. Kam die Datei von einer anderen Installation
  (z. B. lokal `/var/www/html/public/…` nach live), suchte das Backend die Schriften dort und schrieb bei aktivem
  `open_basedir` bei jedem Aufruf Warnungen ins Log; die Backend-Schriften fehlten. Pfade werden beim Lesen jetzt auf die
  aktuelle Installation umgerechnet (`GoogleFontsManager::readFonts()`, `localPath()`), ohne den fremden Pfad anzufassen.
  Beim nächsten Speichern einer Schrift steht der richtige Pfad in der Datei.

## [2.12.0] – 2026-12-06

Abwärtskompatibel: bestehende Themes, gespeicherte Werte und das kompilierte CSS bleiben unverändert
(Speichern ohne Änderung erzeugt dasselbe Theme).

### Added

- **Theme-Editor mit Live-Vorschau:** Seitenleiste mit den Bereichen (wie Systemeinstellungen), Einstellungen in der
  Mitte, rechts eine Vorschau, die jede Änderung nach kurzer Pause zeigt – ohne zu speichern. Die ungespeicherten Werte
  werden über `rex-api-call=uikit_theme_preview` nur für die Vorschau kompiliert; Theme-JSON und veröffentlichtes CSS
  bleiben unverändert, bis „Speichern & veröffentlichen“ gedrückt wird.
- Vorschau wahlweise mit der Musterseite oder einer **Seite der Website** (Artikelauswahl über die Linkmap). Die Seite
  wird mit `?utb_live_preview=1` geladen (nur für angemeldete Benutzer mit Editor-Recht: `no-store`, `noindex`);
  ersetzt wird im Browser nur der Link auf das Theme-CSS (`themes/compiled/<name>(.min).css`).
- Musterseite deckt alle Einstellungen der Widgets ab (Abschnitte je Bereich, Klick in der Seitenleiste springt dorthin).
- Einstellungen: Seitenleiste (Backend, Schriften, Protokoll), Auswahl der Schriftquelle (`font_source`:
  Fontsource oder Google Fonts). Schriften-Liste zeigt Quelle, Version, Lizenz und Zeichensätze.
- Theme-Übersicht: Verwendung (Domains, Backend, „Nicht zugewiesen“), Datum im Format der Backend-Sprache,
  beschriftete Aktionen.
- **Farbfelder mit Coloris** (lokal, MIT, `assets/vendor/coloris`) statt pickit: alle CSS-Farbschreibweisen
  (#hex mit 3/4/6/8 Stellen, rgb/hsl auch in Leerzeichen-Schreibweise, hwb, lab, lch, oklab, oklch, color(), Namen),
  LESS-Ausdrücke (`@variable`, `darken(…)`), Theme-Farben als Muster. Felder lassen sich leeren (= Standard, im
  Platzhalter angezeigt), ungültige Werte werden markiert und nicht gespeichert. Neue Klasse `ColorValue` prüft und
  wandelt für LESS um (moderne Schreibweisen → sRGB).
- **Größenfelder** mit Schieberegler, Wert und Einheit (px/rem/em/%, Umrechnung beim Wechsel, Pfeiltasten);
  freie Werte wie `calc(…)` oder `@global-gutter` bleiben möglich.
- **Schatten-Designer** neu: ein gemeinsamer Dialog mit Vorschau, Vorlagen, Inset und Spread; erkennt `drop-shadow()`,
  ändert beim Öffnen nichts.
- Neue Einstellungen mit Wirkung in UIkit: Grundschriftstärke (`base-body-font-weight`), Off-Canvas hell/dunkel,
  Abstand des Navbar-Dropdowns, Rundung der Buttons (als Hook, nur wenn gesetzt), Rundung von `.uk-border-rounded`.
- Buttons: Schreibweise als Auswahl, „Automatisch (UIkit: …)“ für Hover-Farben.

### Changed

- **Alle Texte der Backend-Seiten und Widgets übersetzbar** (de_de, en_gb), Unterseiten-Titel übersetzt.
- Kein Inline-JavaScript mehr in den Seiten: Skripte liegen unter `assets/js/` (Texte per `data`-Attribut).
- Dunkelmodus für alle Seiten (REDAXO-Einstellung und Systemeinstellung).
- YRewrite-Domains und Extra Styles mit CSRF-Schutz.
- Felder, die in UIkit nichts bewirkten, auf die richtigen Variablen umgestellt; Standardwerte wie in UIkit.
- Inline-Skripte und -Stile der Widgets in `theme-editor-widgets.js` / `theme-editor-actions.css` ausgelagert
  (Schriftvorschau lädt jede Schrift einmal).
- Erstelldatum und weitere Metadaten (`_meta`) bleiben beim Speichern erhalten.
- Editor verlustfrei: unberührte Felder (auch leere Farbfelder) werden unverändert gespeichert.
- Editor verlustfrei auch für Bereiche ohne eigenes Feld: die Schriftauswahl (`google_fonts`, Seite „Schriften“) und
  Daten aus Importen gingen beim Speichern im Editor verloren – mit der Schrift fehlte danach ihr `@import` im CSS.
- Speichern ohne Änderung: Style-Sets behalten ihre Reihenfolge (sie bestimmt die Reihenfolge im CSS), eigenes LESS
  behält seine Zeilenenden, die Komponentenauswahl und ein leerer Titel werden nicht neu ins Theme geschrieben.
- Live-Vorschau lädt die Schriften des Themes vom richtigen Pfad (vorher 404).
- Icons: Muster `[a-z0-9-]+` der Namensfelder ist in aktuellen Browsern ungültig (JS-Fehler) – jetzt `[a-z0-9\-]+`.

### Security

- CSRF-Schutz für Schriften, Icons (Import, Upload, Neuaufbau), Theme-Import und Theme-Kopie.
- Hochgeladene SVG-Icons werden per Positivliste bereinigt (`SvgSanitizer`: keine Skripte, Event-Attribute,
  externen Verweise, Entitäten).
- Theme-Namen und Dateizugriffe aus LESS geprüft, Eingaben von Buttons/Schatten/Farben ohne `; { } < >`,
  Icon-Namen in den Icon-Auswahlen maskiert.
- **CSP-Nonce wie im REDAXO-Kern:** alle `<script>`/`<style>`-Ausgaben des Builders (Backend-Seiten, Frontend-Assets
  über `TemplateHelper`, Icon-Link-Widget, Extra Styles, Vorschau-Fehlerseite) tragen
  `nonce="rex_response::getNonce()"`. Schriftnamen im Google-Fonts-Widget werden geprüft.

### Removed

- `ThemeHelper::renderMediaContent()` (Medien-Galerie mit Slideshow, Masonry, Grid): undokumentiert, ungenutzt, fügte
  CSS und JavaScript per `OUTPUT_FILTER` direkt in die Seite ein. Wer sie verwendet hat, gibt die Medien im Modul mit
  UIkit-Komponenten (`uk-slideshow`, `uk-grid`, `uk-lightbox`) selbst aus.
- Google-Fonts-Widget: das alte Formular samt eingebettetem Skript (im Editor nicht mehr angezeigt). Schriften werden
  auf der Seite „Schriften“ verwaltet; die LESS-Ausgabe gespeicherter Auswahlen bleibt unverändert.
- Toter Code (alte Schatten-Designer, Farbfeld-Hilfen, Debug-Ausgaben ins Systemlog). pickit bleibt für Fremdcode
  geladen, der Builder nutzt es nicht mehr.

## [2.11.0] – 2026-12-05

### Changed

- **Farbauswahl in Modulen in der Backend-Sprache:** `getCardStyleOptions()`, `getBackgroundOptions()` und
  `getTextColorOptions()` liefern die Standardbezeichnungen (Default, Muted, Transparent, Hell/Dunkel …) über
  `rex_i18n` (de_de, en_gb) statt fester deutscher Texte.
- Default, Muted, Primary und Secondary tragen den im Theme gepflegten Namen der Farbe (`color_label`), wenn es einen
  eigenen gibt (z. B. „Brand Green“), sonst die übersetzte Standardbezeichnung.

### Fixed

- Beim Speichern eines Themes bleiben eigene Farbbezeichnungen in `rex_uikit_theme_colors` erhalten (bisher wurden sie
  durch die Standardtexte ersetzt).

## [2.10.0] – 2026-12-04

### Added

- **`DomainContext::resolveColorClass($value, $kind, $legacy)`**: gespeicherten Farbwert eines Moduls in eine Klasse der
  aktuellen Auswahl übersetzen – Werte der Auswahl bleiben, alte Projektklassen über `$legacy`, Hex-Farben zur
  nächstliegenden Farbe (`nearestColorClass()`), unsichere Werte werden verworfen. Für die Umstellung von Modulen mit
  fest eingetragenen Farben auf die Farben des Themes.
- README: Abschnitt „Farbauswahl in Modulen (MForm)“ (Style-Sets, `getCardStyleOptions()`, `getBackgroundOptions()`,
  `getTextColorOptions()`, `resolveColorClass()`).

## [2.9.0] – 2026-12-04

### Security

- **API-Funktionen nur noch für angemeldete Backend-Benutzer mit passendem Recht.** Alle `rex_api`-Funktionen des
  AddOns (Theme speichern/löschen/kopieren/kompilieren, Import/Export, Icons, Fonts) waren als `published` markiert und
  prüften keine Anmeldung – sie ließen sich auch über das Frontend aufrufen. Jetzt `published = false` und
  `ApiGuard::check()` (Admin oder `uikit_theme_builder[]` plus das jeweilige Teilrecht). **Update empfohlen.**
- Das Google-Fonts-Widget ruft seine API über den Backend-Controller auf.

### Added

- **Import bestehender UIkit-LESS-Themes** (`.less`): Der `@import` der UIkit-Quellen wird entfernt, der Rest als
  Custom LESS übernommen und mit der UIkit-Version des AddOns kompiliert. So lassen sich ältere, mit dem UIkit-Build
  erstellte Themes (`custom/<name>.less`) ohne Node-Build weiterpflegen. Andere `@import`s werden gemeldet.
- **Konsolenbefehl** `uikit_theme_builder:import <datei> [--name=…] [--replace] [--activate]` für JSON-Exporte und
  LESS-Themes.
- Import-Dialog: `.json` oder `.less`, optionaler Theme-Name für LESS.

### Fixed

- Upload-Import erkennt den Dateityp an der Endung statt am vom Browser gemeldeten MIME-Typ.

## [2.8.1] – 2026-12-02

### Fixed

- **Akkordeon (Verhalten wie 3.23):** Plus/Minus wechselt auch, wenn der Titel in einer Überschrift steht
  (`<h3><a class="uk-accordion-title">`, sinnvoll für Screenreader). Verschachtelte Akkordeons im Inhalt bleiben unberührt.

## [2.8.0] – 2026-12-02

### Changed

- **Farben in Extra Styles optional**: Hintergrund, Text, Link und Rahmen starten leer, „keine“ entfernt eine Farbe
  (leer = keine Angabe im CSS). Vorher standen Vorgaben (#333333, #1e87f0, …) im Feld und landeten im CSS; ein leeres
  Feld zeigte Schwarz.
- **Slugs mit Unterstrich** (z. B. `custom-bg_1`) – bestehende Klassen lassen sich als Style übernehmen.
- **UIkit 3.25.31** – LESS-Quellen, Hintergrundbilder, JavaScript und Standard-CSS. Bisher passten sie nicht
  zusammen (LESS 3.23.12, JavaScript 3.25.15).
- **wikimedia/less.php 5.5.2** statt 5.4.0.
- **`update-uikit.sh`** neu: holt das npm-Paket der gewünschten Version, ersetzt Quellen, Bilder, JS und CSS und
  kompiliert `uikit.styles` neu (vorher Selbsttest). Ohne pnpm-Build, ohne projektbezogene Dateien.

### Fixed

- **Hintergrund-Auswahl im Builder** (`DomainContext::getBackgroundOptions`): Default und Muted fehlten, wenn das Theme
  sie nicht im Farben-Widget hatte, und `uk-light` erschien als Hintergrund. Jetzt immer Default/Muted/Primary/Secondary
  mit den Farben des Themes, dann Style-Sets.
- **Lokale Google Fonts im Theme**: `@import` zeigte auf `../assets/…` (Pfad aus Backend/CLI) – jetzt relativ zur
  kompilierten Theme-Datei.

### Added

- **Extra Styles als UIkit-Stile** (`StyleLess`, eine Quelle für Style-Sets und das Widget „Extra Styles“):
  Card mit Titel- und Hover-Farbe (`.uk-card-hover`), Button mit `:hover`/`:active`, neue Auswahl **Schrift**
  (wie Theme / hell / dunkel) – hell bzw. dunkel per `:extend(.uk-light all)` wie bei `uk-section-primary`.
  Links in Stilen färben keine Buttons mehr. Die Style-Sets laufen jetzt durch den LESS-Kompilierlauf (vorher
  zusätzlich als fertiges CSS angehängt – doppelt). Bestehende Stile ergeben dieselben Klassen und Eigenschaften.
- **Stil-Typ „Text“** in Extra Styles: `.uk-text-{slug}` mit `!important` wie UIkits `.uk-text-primary` (auch für Links/Hover);
  erscheint in der Textfarb-Auswahl des Builders (`DomainContext::getTextColorOptions`).
- **Themes neu kompilieren beim Speichern eines Style-Sets** (`StyleSetManager::recompileThemesUsing()`): geänderte
  Farben wirken sofort, ohne Umweg über den Theme Editor.
- **Assets des Extra-Styles-Widgets mit Version** (`?v=Dateizeit`) – nach einem Update lud der Browser sonst das alte
  JavaScript (alte Vorgabefarben im Formular).
- **`StyleLess::swatches()`** – Farben eines Style-Sets für Auswahlfelder (MForm `addRadioColorField`, Builder).
- **`DomainContext::themeVariable()`** – Wert einer UIkit-Variable im aktuellen Theme (Farben-Widget, sonst eigene
  Variablen, sonst Vorgabe).
- **Kursive Schnitte bei Google Fonts**: Varianten wie `400italic`, `700italic` (`ital,wght@…`).
- **`LessCompat`** – setzt die less.php-Korrekturen automatisch in `vendor/` ein (auch nach `composer update`):
  verschachtelte `:is()`/`:where()`/`:has()` (UIkit ab 3.24, wikimedia/less.php#136) sowie die bisherigen
  Null-Prüfungen in `data-uri()`/`image-size()`. Ergebnis identisch mit lessc 4.2. `LessCompat::selfTest()`.
- **`sources/builder.less`** – Ergänzungen des Builders liegen jetzt außerhalb der UIkit-Quellen und überstehen
  `update-uikit.sh`: Variablen `@base-h1-color` … `@base-h6-color` (Typografie-Widget) und
  `@modal-dialog-border-radius` samt Hook (Komponenten-Widget). Bisher waren sie in `components/base.less`,
  `components/modal.less` und `theme/modal.less` eingetragen und gingen beim UIkit-Update verloren.
- **Verhalten wie UIkit 3.23** (Vorgabe an, abschaltbar mit `@uikit-compat-3-23: false;`): UIkit 3.25 setzt bei
  `img`, `svg`, `video`, `canvas` `object-fit: cover` und das Seitenverhältnis aus `width`/`height` – Bilder, deren
  Box nicht genau passt (z. B. Logo mit fester Höhe und `max-width`), wurden beschnitten. Außerdem richtet 3.25
  `.uk-navbar-left/-right/-center` mit `align-items: stretch` aus, einzelne Links ohne `uk-navbar-item` wurden auf
  Navbar-Höhe gezogen. Das Akkordeon (seit 3.24 nur mit `uk-accordion-default` gestaltet) bekommt ohne diese Klasse
  wieder Schrift, Plus/Minus-Icon und Abstände von 3.23 (gleiche Spezifität per `:where()`, alte Variablen
  `@accordion-title-…` wirken wieder). `.uk-slider-container-offset` wieder mit Versatz oben/unten. Bestehende Themes
  sehen damit nach dem Update aus wie vorher (geprüft: 46 Seiten, Handy und Desktop, gegen UIkit 3.23).

## [2.7.1] – 2026-10-13

### Fixed

- **Vorschauen im Backend**: `html`, `body` und `:root` des Themes wurden in der eingegrenzten Fassung nicht auf den
  Vorschau-Bereich umgesetzt (Regex-Begrenzer `~` kollidierte mit dem Geschwister-Kombinator) – Grundschrift, Farben und
  Hintergrund des Themes fehlten in den Vorschauen.
- **Dunkelmodus**: Backend-Stile färbten Text und Tabellen in den Vorschauen dunkel bzw. hell (z. B. Builder
  „.slice-rendered p { color: #bbb }“, REDAXO „table { background-color: #202b35 }“) – unlesbar auf dem hellen Theme.
  Die Vorschauen sehen jetzt in hell und dunkel aus wie auf der Website, auch im YForm-Builder.

### Changed

- Eingegrenzte Fassung mit höherer Spezifität (nie vorhandene ID `#uikit-theme-builder-scope` in `:is()`), damit das Theme
  in Vorschauen gegen Backend-Stile gewinnt; Grundregeln für Textfarbe und Tabellenhintergrund (`CssScoper::baseReset`).
- Vorhandene `<theme>.backend.css` werden nach dem Update automatisch neu erzeugt (`CssScoper::VERSION` im Stempel).

## [2.7.0] – 2026-10-13

### Added

- **Theme im Backend eingegrenzt** (neuer Standard): Das Backend-Theme wirkt nur in Vorschauen – Inhalt der Artikel-Blöcke,
  Builder-Vorschau und Bereiche mit der Klasse `uk-theme-scope`; REDAXO selbst bleibt unverändert (`CssScoper`,
  `BackendIntegration`). Einstellungen: Modus „Nur in Vorschauen“ / „Im ganzen Backend“, eigene Vorschau-Bereiche,
  „Theme der Domain“ als Backend-Theme.
- Englische Sprachdatei (`lang/en_gb.lang`).
- Theme-Liste: Kennzeichen „Backend“ und „Domain: …“ zeigen, wo ein Theme im Einsatz ist.

### Changed

- **Theme-Editor**: bleibt nach dem Speichern geöffnet (Meldung oben), Knopf „Speichern & veröffentlichen“ mit Hinweis,
  Aktionsleiste immer sichtbar, geöffnete Bereiche werden gemerkt, Schlüssel bestehender Themes schreibgeschützt,
  kein Überschreiben eines vorhandenen Themes beim Neuanlegen. CSS/JS des Editors werden jetzt wirklich geladen.
- Vorschau-Adresse über `rex_url::frontend()` (auch in Unterordnern); Vorschau (`?previewtheme=`) nur für angemeldete Nutzer.
- Domains: Checkboxen statt Mehrfachauswahl, Entwickler-Hinweise nur im Debug-Modus.
- Dunkelmodus, Handy-Ansicht (390 px) und Barrierefreiheit (Labels, Kontraste, Knopf-Namen) auf allen Seiten.
- Texte vereinheitlicht: „UIkit“, Umlaute, Anrede „du“, deutsche Widget-Namen.
- Debug-Ausgaben in der Konsole nur mit `window.UIKIT_THEME_BUILDER_DEBUG`.

### Fixed

- `backend-overrides.css` färbte das Backend dunkel (`#1b232c !important`), Überschriften zentriert und Links in Theme-Farbe.
- CSRF-Schutz für Löschen/Kompilieren von Themes, Löschen von Icons und das Editor-Formular.
- `TemplateInstaller` liest `@name`/`@description` korrekt aus dem ersten DocBlock.

### Removed

- Altlasten: `uikit-icon-picker.js.backup`, `tinymce-debug-alert.js`, `compiled/ddd.css`, `compiled/uikit_default_copy.css`.

## [2.6.1] – 2026-10-11

### Fixed

- `.min.css` entsteht direkt aus der LESS-Quelle (`compress`), statt das fertige CSS erneut durch LESS zu schicken. Das
  scheiterte an CSS-Funktionen wie `min()`/`max()`/`clamp()` mit gemischten Einheiten, und die komprimierte Fassung fehlte.

## [2.6.0] – 2026-10-11

### Added

- **Komprimiertes Theme-CSS**: Beim Kompilieren entsteht zusätzlich `themes/compiled/{name}.min.css` (über den LESS-Parser,
  bei einem Fehler entfällt sie). `TemplateHelper::includeThemeCSS()` liefert sie aus, sofern sie zum aktuellen Stand
  gehört; `$minified = false` liefert wie bisher die lesbare Datei. Beim Löschen eines Themes wird sie mit entfernt.

## [2.5.0] – 2026-10-11

### Changed

- **Überschriften ohne `!important`**: Das Typografie-Widget schreibt keinen globalen Block `h1 … h6, .uk-heading-* { font-family …
  !important }` mehr. UIkit setzt Schrift, Gewicht und Schreibweise der Überschriften bereits über `@base-heading-*`; der Block
  verhinderte, dass Themes einzelne Überschriften (z. B. `.uk-heading-*` oder Kartentitel) per Hook anders gestalten.
- Eigene Farben je Überschrift (`base-h1-color` …) entstehen jetzt über die UIkit-Hooks `.hook-base-h1()` … statt über eigene
  Regeln – sie gelten damit wie in UIkit vorgesehen für `h1` und `.uk-h1` und lassen sich in eigenen Hooks ergänzen.

### Fixed

- Icon-Buttons: Setzt ein Theme `icon-button-background`, gilt dieser Wert; der feste Ersatzwert `#f8f8f8` greift nur noch ohne eigene Angabe.
- Kompilieren meldete „Extra Styles Integration Fehler … Unknown column 'css_styles'“: Der Rückwärtsweg für die alte
  Extra-Styles-Tabelle greift nur noch, wenn diese Spalte existiert (Tabellenpräfix wird beachtet).
- Kompilieren schrieb bei jedem Lauf „UIKit Breakpoint variable allowed …“ ins PHP-Fehlerprotokoll (bzw. auf die Konsole); jetzt nur
  noch bei aktivem `debug_log` (`UikitThemeBuilder\Log`).

## [2.4.0] – 2026-10-11

### Fixed

- **Systemlog-Flut**: Debug-Meldungen (geladenes Standard-CSS, Backend-Fonts, PathManager-Konfiguration als `print_r`,
  Google-Fonts) entstanden im REDAXO-Debug-Modus bei jedem Backend-/Frontend-Aufruf. Sie erscheinen jetzt nur noch, wenn
  zusätzlich die AddOn-Einstellung `debug_log` aktiv ist (Standard: aus) – `UikitThemeBuilder\Log`.
- Warnung „Backend Theme file not found“ wird je fehlender Datei nur noch einmal geschrieben statt bei jedem Aufruf.

### Added

- Widget „Komponenten-Auswahl“: nicht benötigte UIkit-Komponenten abwählen; sie werden beim Kompilieren nicht importiert (kleineres CSS). Gespeichert als `component_selection.disabled` im Theme, Grundbausteine bleiben immer enthalten.

## [2.3.0] – 2026-09-15

### Removed

- **Live Theme Editor** (Info-Center-Widget aus 2.2.0) komplett entfernt. Das Feature band
  eine Bridge-CSS-Datei mit `var(--tb-live-x, inherit) !important`-Regeln auf JEDER
  Frontend-Seite ein, sobald der aktuelle Besucher irgendeine gültige Backend-Login-Session
  hatte - unabhängig davon, ob der Editor gerade geöffnet war. Verließ ein Redakteur den
  Editor ohne aktiv "Verwerfen" zu klicken (Tab wechseln, Fenster schließen, wegnavigieren),
  blieben sowohl der Server-Draft als auch die per Inline-Style auf `<html>` gesetzten
  Testwerte dauerhaft bestehen - inklusive versehentlich eingegebener Werte. In der Praxis
  führte das dazu, dass die komplette öffentliche Website für jeden Request mit vorhandenem
  Backend-Login-Cookie dauerhaft falsch eingefärbt blieb, obwohl die eigentliche kompilierte
  Theme-CSS-Datei die ganze Zeit korrekt war. Das Feature war strukturell zu riskant für den
  produktiven Einsatz und wurde ersatzlos gestrichen (kein Feature-Flag, kein
  Deprecation-Pfad).
  - Entfernt: `assets/live-editor/` (JS/CSS des Frontend-Overlays und der Bridge-CSS),
    `lib/LiveThemeState.php`, `lib/InfoCenterWidgets/LiveThemeEditorWidget.php`,
    `lib/rex_api_uikit_theme_live_{push,save,discard,switch_theme}.php`
  - Entfernt: SSE-Stream-Handler, `OUTPUT_FILTER`-Registrierung der Bridge-CSS und die
    Info-Center-Widget-Registrierung aus `boot.php`
  - Entfernt: die Rechte `uikit_theme_builder[live_editor]`,
    `uikit_theme_builder[live_editor_style]`, `uikit_theme_builder[live_editor_theme]` sowie
    die zugehörige Themeauswahl-Einstellung ("Live Theme Editor: wählbare Themes")
  - Update-Routine räumt beim Update auf diese Version vorhandene alte Draft-Dateien
    (`data/live/`) automatisch auf
  - Die normale, formularbasierte Theme-Bearbeitung im Backend, der LESS-Compiler und die
    Domain-Theme-Zuordnung sind von dieser Entfernung nicht betroffen

## [2.2.0] – 2026-08-20

### Added

- **Live Theme Editor** (neues Info-Center-Widget, Frontend): Grundfarben, Schriftarten,
  Schriftgrößen, Zeilenhöhen, Abstände und Container-Breiten lassen sich jetzt direkt im
  Frontend live testen (Server-Sent Events, kein Reload nötig). Vorschau ist zunächst nur für
  die eigene Session sichtbar, per "Live schalten" für alle Besucher, per "Speichern" dauerhaft
  ins Theme übernommen (bestehende Compile-Pipeline).
  - Vollständige Farbpalette (alle ColorsWidget-Farben inkl. Success/Warning/Danger/Emphasis/
    Muted/Border/Inverse/Überschriften-Farbe), wirkt auch auf `uk-background-*`, `uk-card-*`
    und `uk-section-*`
  - Primär-/Überschriften-Schriftart inkl. bereits geladener Google Fonts
  - Schriftgrößen H1–H4 (mit Barrierefreiheits-Untergrenze: Basis-Schriftgröße nie unter 16px)
  - Zeilenhöhe für Fließtext und Überschriften
  - Maße: Standard-Margin, Padding/Gutter in drei Stufen (Small/Medium/Large), Container-
    Breite in drei Stufen (Standard/Small/Large)
  - Navigation: Navbar-Hintergrund/Text-/Hover-Farbe/Höhe sowie Dropdown-Hintergrund/Text-/
    Hover-Farbe/Breite (wirkt auf `uk-navbar-*` und `uk-navbar-dropdown*`)
  - Live-Theme-Wechsel: komplettes Theme testen und per Klick dauerhaft der Domain zuweisen;
    in den Addon-Einstellungen lässt sich einschränken, welche Themes im Wechsel-Dropdown
    überhaupt zur Auswahl stehen
  - "Bearbeitbare Elemente markieren": ein-/ausblendbare Overlay-Labels, die Container- und
    Section-Typen direkt auf der Seite kennzeichnen
  - Akkordeon-Gliederung (Typografie/Farben/Maße/Navigation), initial eingeklappt, mit
    passenden UIkit-Icons je Abschnitt und Aktion
  - Eigene, feingranulare Rechte statt des bisherigen `info_center[]`-Behelfs: Editor nutzen,
    Stile bearbeiten und Theme wechseln sind separat vergebbar (serverseitig durchgesetzt,
    nicht nur in der UI ausgeblendet)

### Changed

- Lizenz von proprietär auf **MIT** umgestellt.

### Security

- Versehentlich eingecheckten Google Fonts API Key aus dem Default von `package.yml` entfernt
  (war seit November 2025 öffentlich im Repo sichtbar). Der Default ist jetzt leer, jeder
  Nutzer trägt seinen eigenen Key über die Addon-Einstellungen ein. Der betroffene Key sollte
  in der Google Cloud Console widerrufen/rotiert werden, falls noch nicht geschehen.

## [1.4.0] – 2026-04-20

### Changed

- **UIKit auf 3.25.15 aktualisiert** – Die bisher gültige Beschränkung auf 3.23.x war durch Inkompatibilitäten mit `wikimedia/less.php` bedingt. Nach Prüfung der aktuellen less.php-Version (v5.5.1) kompiliert UIKit 3.25.15 nun fehlerfrei.
- **`update-uikit.sh` – Default-Version** von `3.23.12` → `3.25.15`
- **`update-uikit.sh` – Bug gefixt**: `git clone` holte bisher immer den neuesten `main`-Branch, unabhängig von der angegebenen Version. Der Clone nutzt nun `--branch "v$TARGET_VERSION"`.
- **`update-uikit.sh` – Kompatibilitäts-Warnung** angepasst: Warnung für `>= 3.24` entfernt (da nun kompatibel); Warnung gilt nur noch bei Major-Version `> 3`.
- **`install.php` – Tabelle `rex_uikit_style_sets`** an den `StyleSetManager` angeglichen:
  - Spalte `slug VARCHAR(255)` hinzugefügt (fehlte komplett, verursachte SQL-Fehler beim Erstellen von Style-Sets)
  - `created_date` → `created` (Manager-Konvention)
  - `updated_date` → `updated` (Manager-Konvention)
  - `created_by` / `updated_by` entfernt (werden vom Manager nicht genutzt)
  - Unique-Index von `name` auf `slug` geändert (Manager sucht per Slug)

## [1.0.0] – 2025-xx-xx

- Initial Release
