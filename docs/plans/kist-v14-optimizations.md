# KIST v14: Verbesserungen und Optimierungen

Sammelliste für die Zeit nach Schritt 1 ([kist-v14-functionality.md](kist-v14-functionality.md)).
Die Punkte werden **erst später** umgesetzt, jeweils mit eigenem Plan bzw.
Feature-Branch. Neue Funde während der Migration hier ergänzen.

- Stand: 2026-11-22
- Aufwand: **S** = klein, **M** = mittel, **L** = groß

## O · Frontend-Struktur

| ID | Vorschlag | Nutzen | Aufwand |
|---|---|---|---|
| O1 | Markup und SCSS an die Vorlage angleichen (BEM-Blöcke `navigation`, `navigation-item`, `page-header`, `page-footer`, Komponenten aus `ps14_component`), KIST-Overrides in `ps14_site` schrittweise abbauen | weniger Merge-Konflikte mit `main`, Regeln aus `.claude/rules/frontend/` gelten | L |
| O2 | Vendored Bootstrap 4 (SCSS und JS `collapse`/`tab`) entfernen; Grid/Utilities durch eigenes CSS-Grid/Custom Properties ersetzen, Collapse/Tab durch `<details>` bzw. ARIA-Tabs | weniger CSS/JS, keine Altlasten | L |
| O3 | SCSS von `@import` auf `@use`/`@forward` umstellen, Sass-Deprecations beheben (`/`-Division, globale Funktionen) statt sie stummzuschalten | zukunftssicher mit Dart Sass 3 | M |
| O4 | Farben, Abstände, Typografie als CSS Custom Properties (`bootstrap/_root.scss` der Vorlage) statt Sass-Variablen | Kontext-Theming (z. B. Navigation auf farbigem Grund) | M |
| O5 | CSS-Splitting neu bewerten (D12): kritisches CSS automatisiert erzeugen oder entfallen lassen; Modul-CSS per Vite-Entrypoint vs. ein Bundle mit HTTP/2 messen | einfacherer Build, ggf. bessere Ladezeit | M |
| O6 | JS modernisieren: Helfer als echte ES-Module mit `export` statt Globals, Polyfills entfernen, Data-Attribut-Initialisierung (`bootstrap/`-Muster der Vorlage) | testbar, Tree-Shaking | M |
| O7 | tiny-slider (nicht mehr gepflegt) durch CSS-Scroll-Snap oder Embla/Swiper ersetzen (Hero-Slider, Marker, Komponenten-Slider) | Wartbarkeit, Barrierefreiheit | M |
| O8 | Iconfont-Einsatz reduzieren: Icons in eigenem Markup auf Inline-SVG aus `Svg/Embed/` umstellen — mobiles Hauptmenü (`chevron-right`, `arrow-left`, `overview` in `mixins/_navigation.scss`), CTA in den Teaser-Templates `Aside`/`Technology`, Menü-Pfeile (`menu.scss`, Mixin `link-arrow`) mit O18. Iconfont bleibt vorerst für RTE-/Typolink-Klassen (`.link--cta`, `.link--arrow`, `.link--external`, `.link--download`, `.list--check`) und den Powermail-Checkbox-Haken; dafür später `mask-image` mit den SVGs prüfen (auch im PDF-Export). Icons erst aus `Svg/Font/` entfernen, wenn sie nicht mehr genutzt werden (`close` entfernt 2026-12-04) | Barrierefreiheit, keine FOIT, Farben per `currentColor`, kleinere Font | M |
| O9 | Off-Canvas/Drilldown/Sticky-Header (D1, D3, D6) mit `<dialog>`/Popover-API, `position: sticky` und `scroll-padding-top` | weniger JS, robusteres Fokus-Management | M |
| O10 | `data-uri-target` (klickbare Karten per JS) durch Stretched-Link-Muster ersetzen | Semantik, kein JS | S |
| O12 | Lint-Ausnahmen aus Task 2 abbauen: Stylelint-Override (u. a. `& { … }`-Muster, `custom-property-pattern`, Klassen-/ID-Muster), ESLint-Globals, Ausschluss `vendors/bootstrap` | Linter ohne Sonderregeln | M |
| O13 | npm-Vendors aktualisieren: chart.js 3 → 4, tobii, micromodal; polyfills und `on-ready.js` (Duplikat von `site-inline.js`) entfernen | Sicherheit, weniger Code | S–M |
| O14 | Iconfont-Mixin und `$iconfont-create-*`-Schalter entfernen, direkt `.icon-font-*`/`var(--icon-font-*)` nutzen (oder O8) | einfacher | S |
| O15 | Aktiv-Zustände der Navigation wie in der Vorlage (H5): `is--active` für den Pfad, `is--current` und `aria-current="page"` für die aktuelle Seite; KIST-CSS/JS anpassen | Barrierefreiheit, Vorlage | S |
| O16 | Footer-Seite (`pages.footerContent`, Backend-Layout `footer`) durch Footer-Spalten auf der Startseite (colPos 20 ff., `slide = -1`) ersetzen, wie in der Vorlage | eine Pflegestelle | S–M |
| O17 | Logo-Leiste im Footer: statt Inhaltselement mit Kennung `tisax-certification` eigenes Feld/Content Block | robuster als Kennung | S |
| O18 | Menü-Inhaltselemente (`menu_pages`, `menu_subpages`) auf die Ansichten von `ps14_menu` umstellen (Varianten default/listing/icon, BEM `navigation__list`, Heading-Komponente, Option `includeNotInMenu` per FlexForm). Bis dahin überschreibt `ps14_site` die Templates mit dem v12-Markup aus ps14_foundation (`templateRootPaths.109` in `Extensions/Ps14Menu.setup.typoscript`) und entfernt `includeNotInMenu.data`; die KIST-Variante `1` („Links mit Pfeilen“) und das Sortier-FlexForm von `menu_subpages` müssen dabei in `ps14_menu` aufgehen | Vorlage statt Sonderweg, weniger Overrides | M |
| O11 | Bilder: `fo:media.picture` mit `loading="lazy"`, `fetchpriority` für Hero, AVIF/WebP prüfen | Core Web Vitals | S–M |
| O19 | Akkordeon, Tabs und Timeline auf die Templates von `ps14_modules` umstellen (Akkordeon mit `co:accordion`, Tabs/Timeline mit BEM-Markup) und die KIST-Overrides unter `Resources/Private/Extensions/Ps14Modules/` entfernen; Bootstrap-Collapse/-Tab-JS durch die Komponenten-JS der Vorlage ersetzen. Marker und Firmenwerte (Content Blocks in `ps14_site`) analog auf BEM und Komponenten | Vorlage statt Sonderweg, weniger Bootstrap | M |
| O20 | Bootstrap-JS (`collapse`, `tab` und ihre `dom/`-Helfer, v5.1.0) als npm-Paket `bootstrap` mit ES-Modulen (`bootstrap/js/src/…`) einbinden statt der UMD-Dateien unter `vendors/bootstrap/`; die Komponenten importieren die Klassen statt globaler Variablen. Zwischenschritt bis O2/O19 — ersetzt den Fix 32e70be (UMD-Kopf auf den globalen Zweig reduziert, weil der Vite-Build die UMD-Dateien als CommonJS verpackt) | kein gepatchter Fremdcode, Updates per npm, keine Globals | S |

## P · Backend und Datenmodell

| ID | Vorschlag | Nutzen | Aufwand |
|---|---|---|---|
| P1 | Content Blocks für alle Mini-Extensions (Akkordeon, Tabs, Timeline, Hero/Slider, Marker, Werte, Downloads, Teaser) statt eigener Extensions — in Schritt 2 entschieden, hier nur die Folgearbeiten: alte Extensions, Elements-Tabelle und -Felder danach entfernen | weniger Extensions, ein Pflegeort | L |
| P2 | Seitenmedien und Teaser-Felder (B9, C8) mit Crop-Varianten vereinheitlichen | konsistente Teaser | M |
| P3 | FlexForm-Auswahllisten über Page-TSconfig `TCEFORM … addItems/removeItems` statt TypoScript-Settings (B11) | Standard-Core-Mechanismus | S–M |
| P4 | Menü „Unterseiten“ mit Sortierung: eigenen `MenuProcessor` durch Core-`alternativeSortingField` ersetzen (C9) | weniger eigener Code | S |
| P5 | ke_search-Hooks auf PSR-14-Events umstellen; prüfen, ob Core-Suche/Solr Alternativen sind | v14-konform | M |
| P6 | powermail + CleverReach-Finisher gegen Core EXT:form mit eigenem Finisher abwägen | eine Formular-Lösung | M–L |
| P7 | PDF-Export (CloudConvert-Middleware) prüfen: Print-CSS + Browser-Druck könnte reichen; sonst Zugangsdaten nur über `.env` | weniger Fremddienste | M |
| P8 | Sitzende Fremd-Extensions prüfen und ggf. ablösen: `scriptmerger` (Vite), `ps14_theme` (leer), `masi`, `warming`, `typed_extconf` | weniger Abhängigkeiten | S je Extension |
| P9 | Elements-, Readmore- und alte `tx_foundation_*`-Spalten nach den Wizards per Schemabereinigung entfernen | saubere DB | S |
| P10 | Prüfen, ob `Ps14\Foundation\DataProcessing\TextImageProcessor` (ps14_foundation) noch benötigt wird. Er erweitert die Galerie von „Text & Bild“ (`textpic`) um Media-Queries je Bild aus TypoScript (`plugin.tx_ps14foundation_textimage.settings.pictureMediaQueries`, begrenzt auf die Spaltenbreite) und erbt vom `ModuleProcessor` nur die Registrierung für die Rendering-Priorität. Alternativen: Media-Queries direkt im Template bzw. über eine Picture-Komponente, Core-`GalleryProcessor` ohne Erweiterung. Hintergrund: fehlender `public`-Eintrag führte zu HTTP 500 auf Seiten mit `textpic` (behoben in 14.0.1) | weniger eigener Code in foundation | S–M |
| P11 | Vorgaben für Inhaltselemente, die nicht über das Backend-Formular entstehen (DataHandler, MCP, Importe): `tx_foundation_variant` bekommt in der foundation-TCA `'default' => 'default'` (bisher leer → Klassen `ce-frame--variant-` / `ce-<ctype>--`). `frame_class` behält die Core-Vorgabe `default`, die KIST per TSconfig entfernt; dafür `TCAdefaults.tt_content.frame_class = 0` in `ps14_site`. Bis dahin setzen MCP-Anlagen beide Felder explizit (gefunden bei den Beispielseiten, 2026-11-25) | korrekte Klassen ohne Handarbeit | S |
| P12 | ps14_foundation: `Media/Rendering/Video` verweist auf `assets/svg/play.svg`/`pause.svg` (Altpfad, existiert nicht); KIST überschreibt das Partial mit den Icons aus `ps14_site`. Icons in foundation mitliefern oder per Argument übergeben. Außerdem `textpic`-Rendering (`TextImage.html`, `TextImageProcessor`) mit der nächsten Major aus foundation entfernen, da `ps14_textmedia` es übernimmt | weniger Overrides | S |
| P13 | Teaser (Schritt 2.2): Badges zeigen die Kategorie-Titel der Standardsprache (v12 per Extbase-Overlay übersetzt); Reihenfolge der Einträge im Kategorie-Menü (`sorting`) und Anzahl je Element gegen v12 prüfen; v12-Option `titleType` hatte keine Wirkung und entfällt; Teaser-Ansichten auf `co:card` / BEM umstellen (mit O18/O19) | Vollständigkeit, Vorlage | S–M |
| P14 | Produktkatalog (Schritt 2.4): Chart-Werte (`tx_kistproduct_domain_model_chartvalue.pi_flexform`) sind FlexForm, weil die Eingabefelder vom gewählten Chart abhängen (Datasets je Chart, dynamische Datenstruktur per Event-Listener). Prüfen, ob ein Wert-Datensatz je Dataset (Inline mit X/Y-Spalten) oder ein JSON-Feld mit eigenem Formular-Element das ersetzt; ohne Datenverlust für die 1.464 Werte | einfacheres Datenmodell, abfragbare Werte | M |
| P15 | Link-Seiten (doktype 3) mit Record-Link (z. B. `t3://record?identifier=entityProduct`, Seiten 166/258) erhalten in Menüs `target="_blank"`: der v14-`PageLinkBuilder` behandelt Ziele, die keine Seite sind, als externen Link und setzt `config.extTarget` (foundation: `_blank`). Prüfen, ob `extTarget` global zurückgenommen oder Link-Seiten auf das Produkt umgestellt werden (gefunden im Vergleich Schritt 2.4) | gleiches Verhalten wie v12 | S |
| P16 | Produktkatalog: Templates auf `co:`-Komponenten und BEM umstellen (Markup v12 übernommen: `product--*`, `card--*`, `filter-item--*`, `chart--*`), Inline-`<script>` für `xna.l10n`/`xna.settings.charts` durch Daten-Attribute ersetzen; Filter-JS (`components/filter.js`) mit dem Produkt-JS vereinfachen | Vorlage, weniger Sonderfälle | M |
| P17 | Produktkatalog: Altspalten der v12-Tabellen (`cruser_id`, `t3ver_count`, `t3ver_tstamp`, `t3ver_move_id`) per Schema-Analyzer entfernen; danach `tx_foundation_domain_model_elements` löschen (nach Schritt 2.4 ohne Nutzer, Entscheidung 5) | sauberes Schema | S |
| P18 | Produktkatalog: Technische Zeichnungen im Layout „Reinigungsmaschinen“ nutzen in v14 die Bildgrößen der anderen Layouts (v12 verlinkte wegen eines falschen Settings-Pfads das Original); mit dem Kunden abstimmen, ob das so bleibt | bewusste Abweichung bestätigen | S |
| P19 | Suche (Schritt 2.8): Der Produkt-Indexer schreibt weiter den v12-Index-Typ `tx_entity_domain_model_entity`, weil er in der Klasse `search--result-list-item-type-…` der Ergebnisliste steckt. Eigenen Typ (z. B. `kistproduct`) einführen, Indexer-Konfiguration [2], Template-Klasse und SCSS anpassen | sprechender Typ ohne v12-Tabellenname | S |
| P20 | JS-Events robuster machen: `xna.fire` (`site-inline.js`) ruft alle Callbacks eines Events in einem `forEach` auf — eine Exception (z. B. `hero.js`: `slider` vor der Zuweisung gelesen) stoppt alle folgenden Skripte (Lightbox, Diagramm, Produktfilter). Callbacks einzeln absichern (`try`/`catch` mit `console.error`) bzw. mit O6 auf ES-Module und das `bootstrap/`-Muster umstellen; die 18 Module mit `xna.on('documentLoaded')` auf Zugriffe vor der Initialisierung prüfen (gefunden 2026-11-29, `hero.js` behoben) | ein Fehler legt nicht die ganze Seite lahm | S–M |
| P21 | Listen aus Extbase-`ObjectStorage` für JSON/JS: `[...$objectStorage]` behält die Hash-Schlüssel, `json_encode` schreibt ein Objekt statt einer Liste (Diagramm: `labels.slice is not a function`, behoben mit `array_values()` in `LineChartDataProvider`). Bei neuen Datenprovidern und bei P16 (Daten-Attribute statt Inline-Script) Listen immer mit `array_values()` bauen; ein Test je Provider prüft die JSON-Form | keine stillen JS-Fehler | S |
| P22 | Relationen in Abfragen bei strikter Sprach-Fallback-Regel: v14-Extbase wertet `contains`/`equals` über Relationen an der Übersetzung aus, v12 am Original. Produktkategorien sind umgestellt (`l10n_mode = exclude` + Wizard, 2026-11-29). Noch prüfen: Kontaktsuche (`locations.country`, `locations.zip` ohne `l10n_mode`, `kist_contact`) und das generische `categories`-Kriterium im foundation-`Repository` — je Fall mit einem übersetzten Testdatensatz per MCP gegen live vergleichen | gleiche Treffer in allen Sprachen wie live | S |
| P23 | Testumgebung: `typo3/testing-framework` + PHPUnit (require-dev) einrichten und die Logik von `kist_pdf` mit Unit-Tests absichern (Fingerprint mit v12-/v14-Beispielmarkup, PDF-Prüfung, Zuordnung der v12-Schlüssel, Datumsprüfung, Regeln der Auslieferung mit dem Dummy-Konverter). Bisher geprüft über CLI-Befehle und curl (Schritt 2.9) | Regressionen ohne Credits erkennen | M |
| P24 | Seite als PDF: Bei `?pdf=1` lädt weiterhin das Modul-CSS der Templates (`vite:asset`, z. B. `teaser.scss`); v12 lud nur `pdf.css` (`cssModuleEnabled = 0`). Nach dem Sichtvergleich ggf. Modul-CSS im PDF-Modus unterdrücken oder `pdf.scss` ohne Module bauen | schlankeres, eindeutiges PDF-Styling | S |
| P25 | `kist:pdf:cleanup` täglich als Scheduler-Task, sobald der Scheduler installiert ist (Schritt 2.10); bis dahin Cron oder von Hand | keine verwaisten PDF-Dateien | S |
| P26 | ~~Cache-Warmup: statt `warming` (zwei Zusatz-Extensions) eine regelmäßig abgearbeitete Queue auf Basis der `sitemap.xml`~~ erledigt mit `ps14_crawler` 14.0.0 (Plan `crawler.md`, 2026-12-01); Tasks per Wizard `ps14Site_crawlerSchedulerTasksMigration` | warme Seitencaches ohne Fremdabhängigkeiten | – |
| P27 | Static File Cache (z. B. EXT:staticfilecache) prüfen: in v12 nicht eingesetzt, v14-Kompatibilität auf Packagist prüfen; zusammen mit der Warmup-Queue (P26) denken, eigene Session des Nutzers | schnellere Auslieferung, weniger PHP-Last | M |

## R · Altlasten in den geparkten Dateien (Task 6)

Bewusst nicht angepasst; spätestens beim Aktivieren der jeweiligen Extension
in Schritt 2 umsetzen.

| ID | Vorschlag | Betrifft | Aufwand |
|---|---|---|---|
| R1 | `fo:settings.get` durch Settings aus dem Template-Kontext bzw. Site Settings ersetzen (Marker und Timeline erledigt mit den Content Blocks: `settings` am Inhaltselement) | Partials Hero, Teaser; Powermail `Form.html` (`pageType.ajaxContent` → `site.settings`) | S–M |
| R2 | Labels aus `EXT:xo` und `EXT:ps14_kist_news` in die Sprachdateien von `ps14_site` (Domain-Syntax) überführen (News erledigt mit Schritt 2.6, 2026-11-27; offen: `Components/Person.html`) | `Components/Person.html` | S |
| R3 | ~~`xo:`-Namespace (Altlast der XO-Extension) entfernen~~ erledigt mit dem Content Block Timeline (2026-11-24) | `Partials/Timeline/Elements.html` | – |
| R4 | `f:format.raw` in den ke_search-Templates prüfen und, wo möglich, durch sichere Ausgabe ersetzen | `Extensions/KeSearch/Templates/*`, `Partials/*` | S |
| R5 | `/assets/...`-Pfade im geparkten TypoScript auf Vite umstellen (`vite:asset` im Template statt `importCss`/`importJs`) (News erledigt mit Schritt 2.6) | `Configuration/TypoScript/Extensions/Step2/{KeSearch,Powermail,Pdf}` | S–M |

## Q · Betrieb und Qualität

| ID | Vorschlag | Nutzen | Aufwand |
|---|---|---|---|
| Q1 | Backup- und Sync-Skripte (Prod → Staging) für das Composer-/Deployer-Layout neu (G1) | Betrieb | S–M |
| Q2 | ~470 `.htaccess`-Redirects nach `sys_redirect` übernehmen (G2) | Pflege im Backend | M |
| Q3 | Tracking (etracker) nur noch über Site Settings, nicht im Development-Kontext (D14) | keine festen IDs im Code | S |
| Q4 | Visuelle Regressionstests mit Playwright (Screenshots) für Kernseiten: v12 gegen v14 nach der Datenübernahme, danach vor und nach Optimierungen | sichere Migration und Refactorings | M |
| Q5 | Barrierefreiheit prüfen (Kontraste, Fokus, ARIA der Navigationen) nach `interaction-states.md` | BFSG | M |
