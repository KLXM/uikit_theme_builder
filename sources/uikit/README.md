# UIkit LESS-Quellen v3.25.31

Dieses Verzeichnis enthält nur, was für die Theme-Kompilierung nötig ist: die LESS-Dateien von UIkit und die
Hintergrundbilder, die das LESS per `data-uri()` einbettet.

```
sources/uikit/
├── less/                 # src/less aus dem npm-Paket uikit
│   ├── components/
│   ├── theme/
│   └── uikit.theme.less
└── images/backgrounds/   # src/images/backgrounds
```

Das JavaScript und das Standard-CSS liegen unter `assets/compiled_uikit/`.

## Aktualisieren

```bash
./update-uikit.sh 3.25.31     # ohne Angabe: neueste 3.x
```

Das Skript holt das npm-Paket, ersetzt Quellen, Bilder, JS und Standard-CSS und kompiliert `uikit.styles(.min).css`
neu. Vorher prüft es, ob less.php die modernen Selektoren von UIkit kann (`LessCompat::selfTest()`).

## less.php und UIkit ab 3.24

UIkit nutzt seit 3.24 Selektoren wie `.uk-form-small:is(.uk-input, .uk-select:not([multiple]))`. wikimedia/less.php
(Stand Less.js 3.13) bricht an den verschachtelten Klammern ab. `lib/LessCompat.php` setzt dafür eine Korrektur in
`vendor/` ein (siehe `LESS_PHP_BUGFIX.md`); das Ergebnis ist identisch mit dem offiziellen lessc 4.2.
