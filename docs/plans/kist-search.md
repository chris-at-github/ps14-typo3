# Requirements

### Überblick & Ziel

Schritt 2, Punkt 8 der KIST-Migration
([kist-v14-functionality.md](kist-v14-functionality.md), Entwurf Schritt 2):
die Volltextsuche (`tpwd/ke_search`) auf v14 heben — Suchformular und
Ergebnisliste auf der Seite „Suche“ [38], das Suchfeld im Header,
Indexierung der Seiten, PDF-Dateien und Produkte, Indexierung per Scheduler.
In v14 ist ke_search nicht installiert; Templates, TypoScript und
`modules/search.{scss,js}` sind seit Schritt 1 geparkt
(`ps14_site/Resources/Private/Extensions/KeSearch/`,
`Extensions/Step2/KeSearch.*`).

- Stand: 2026-11-29, Entscheidungen 1–7 freigegeben (Nutzer).
- Quelle der Zahlen: lokale Datenbank nach `ddev pull prod-v12` und
  `ps14-migrate` (2026-11-29), Live-Seite www.kist-escherich.com.
- Abhängigkeit: Der Produkt-Indexer braucht `kist_product` (Schritt 2.4 auf
  `feature/product-catalog`, noch nicht nach `kist-escherich` gemergt).
  Diese Planung setzt den Merge voraus.

### Bestandsaufnahme

**Code v12** (`~/www/kist-escherich-com/public/typo3conf/ext/`):

| Teil | Inhalt |
|---|---|
| `ke_search` 6.6.1 | Plugins `ke_search_pi1` (Formular + Ergebnisse, Vorlage `templateLayout = 10`), `ke_search_pi2` (Ergebnisse, lädt die FlexForm von [309]), Indexer-Konfigurationen, Command `ke_search:indexing` |
| `entity_product` `ProductIndexer` (381 Zeilen) | eigener Indexer (`Tpwd\KeSearch\Indexer\IndexerBase`), Hooks `registerIndexerConfiguration` und `customIndexer`, Index-Typ `tx_entity_domain_model_entity` |
| `ps14_site` (v12) `Classes/KeSearchIndexer/` | `ContentElementRecords` (`modifyPageContentFields`, `modifyContentFromContentElement`: hängt Titel/Texte der `tx_foundation_domain_model_elements` an das Inhaltselement), `RemoveContentFromHiddenParent` (`modifyPageContentFields`, `contentElementShouldBeIndexed`: verschachtelte Elemente nur bei aktivem Element und aktivem Eltern-Inhaltselement), `SysFileReferenceFields` (`modifyFileIndexEntryFromContentIndexer`: Titel/Beschreibung der Dateireferenz in den Index) |
| `ps14_site` (v12) TypoScript | Template-Pfade für `tx_kesearch_pi1`/`pi2` (Key 10, dazu foundation- und site-Partials), `cssFile >`, Assets `modules/search.{css,js}` per `ModuleProcessor` |
| Templates (v12, in v14 geparkt) | `Templates/SearchForm.html`, `Templates/ResultList.html`, Partials `ResultRows`, `ResultRow`, `PageBrowser`, `NoResults` |
| Header (v14 bereits vorhanden) | `Partials/Page/Layout/Search.html`: Formular an `site.settings.pages.search` mit `tx_kesearch_pi1[sword]`, `tx_kesearch_pi1[page]` |

**ke_search 7.x** (Packagist und Dokumentation, 2026-11-29):

- `tpwd/ke_search` v7.5.0 verlangt `typo3/cms-core ^13 || ^14`.
- Die klassischen Hooks (`registerIndexerConfiguration`, `customIndexer`,
  `modifyPageContentFields`, `modifyContentFromContentElement`,
  `contentElementShouldBeIndexed`, `modifyFileIndexEntryFromContentIndexer`)
  sind in 7.x weiter dokumentiert und nicht als veraltet markiert. PSR-14
  gibt es nur für `MatchColumnsEvent` und
  `ModifyFieldValuesBeforeStoringEvent` (Namespaces im Quellcode prüfen).
- Änderungen 6.6 → 7.5: Frontend-CSS geändert (7.0.0, eigenes CSS
  ohnehin), `Db` kein Singleton mehr (7.1.0, `setPluginbase()` veraltet),
  neue `SearchService` (7.1.0), Indexer-Konfiguration auch als YAML
  (7.2.0), Datenbankänderung (7.5.0, Schema-Update).

**Daten:**

| Was | Anzahl / Wert |
|---|---|
| Indexer-Konfigurationen (Ordner 235) | [1] „Pages“: Typ `page`, rekursiv, Doktypes 1,2,5, CTypes `text, header, ps14_accordion, ps14_downloads, ps14_hero, ps14_marker`, Felder `bodytext, subheader`, Dateireferenzen `tx_foundation_file, media`, Dateitypen pdf/ppt/doc/xls/docx/xlsx/pptx; [2] „Products“: Typ `tx_entity_domain_model_entity`, Ordner 51, Zielseite 52 |
| Index `tx_kesearch_index` | 447: Seiten 139 + 138, PDF 6 + 2, Produkte 81 + 81 |
| Filter / Filteroptionen | 0 / 0 |
| Plugins | `ke_search_pi1` [309] + [2669] en, `ke_search_pi2` [310] + [2670] en, alle auf Seite 38 |
| Einstellungen [309] | Sortierung `score desc` (ohne Suchwort `sortdate desc`), 20 Treffer je Seite, Treffer hervorheben, Vorschau `hit` (200 Zeichen), Nummerierung, Blätterleiste unten, keine Bilder/Datum/Typ-Icons |
| Scheduler | [4] `ke_search:indexing` (voll), [3] deaktiviert (`FileStorageIndexingTask`); [5]/[6] `warming:cachewarmup` (Punkt 10) |
| Markup live | Ergebnis-Einträge `search--result-list-item search--result-list-item-type-<Index-Typ>`, Formular `search--form*` |

### Scope

- ke_search 7.5, Formular und Ergebnisliste im v12-Markup, Suchfeld im
  Header, Indexierung von Seiten, PDFs und Produkten (de/en),
  Scheduler-Task für die Indexierung.
- Ersatz der Element-Hooks für die Content Blocks aus Schritt 2.1
  (Collections statt `tx_foundation_domain_model_elements`).
- Datenübernahme der Indexer-Konfigurationen und Plugins (Wizards bzw.
  Pre/Post-SQL), Index neu aufbauen.

Nicht im Scope: Suchfilter (keine vorhanden), neue Indexer-Typen (z. B.
News — prüfen, ob v12 News indexierte: nein, nur über die Seiten),
Gestaltung der Ergebnisliste.

### Key Decisions (freigegeben 2026-11-29)

1. **ke_search 7.5** per `composer require tpwd/ke_search:^7.5` (Rückfrage
   nach `third-party-extensions.md`), Site Set der Extension prüfen, sonst
   Importdateien `KeSearch.{constants,setup}.typoscript` (aus Step2
   übernehmen), Template-Pfade auf Key `110`.
2. **Hooks bleiben Hooks**, wo ke_search kein PSR-14-Event anbietet (wie der
   DataHandler-Hook in `kist_news`/`kist_product`); Registrierung in
   `ext_localconf.php` der jeweiligen Extension.
3. **Produkt-Indexer in `kist_product`** (`Kist\Product\Indexer\ProductIndexer`
   auf `IndexerBase`), liest `tx_kistproduct_domain_model_product`, Link wie
   der LinkHandler (`ProductLinkService`, Seite der Hauptkategorie). Der
   Index-Typ bleibt **`tx_entity_domain_model_entity`**, damit Klasse
   `search--result-list-item-type-…`, CSS und die Indexer-Konfiguration [2]
   unverändert bleiben. Ein eigener Typ (`kistproduct`) steht als
   Verbesserung in der Optimierungsliste (Nutzer, 2026-11-29).
4. **Element-Hooks neu in `ps14_site`** (`Ps14\Site\KeSearchIndexer\*`):
   Texte der Collections (`ps14_accordion_items`, `ps14_tabs_items`,
   `ps14_timeline_items`, `tx_site_marker_items`, `tx_site_kistvalues_items`
   — Felder prüfen) an das Inhaltselement hängen, verschachtelte
   Inhaltselemente (Akkordeon/Tabs mit `tx_foundation_parent`) nur
   indexieren, wenn Item und Eltern sichtbar sind; `SysFileReferenceFields`
   unverändert übernehmen (Signatur der 7er-Hooks prüfen).
5. **Indexer-Konfiguration [1]**: CType-Liste an v14 anpassen (Content
   Blocks behalten ihre CTypes; prüfen, ob `ps14_tabs`, `ps14_timeline`,
   `textmedia` und die Firmenwerte in v12 bewusst fehlen — Vorschlag: Liste
   wie v12 übernehmen, Erweiterung als Optimierung), Dateireferenzfeld
   `tx_foundation_file` prüfen (Downloads aus Schritt 2.1).
6. **Index neu aufbauen**: alte Zeilen nicht übernehmen; nach der
   Datenübernahme `ke_search:indexing` laufen lassen. Scheduler-Task [4]
   bleibt (Command-Name unverändert), [3] (deaktiviert) per Post-SQL
   löschen (Rückfrage).
7. **Templates**: die geparkten v12-Templates aktivieren, Assets per
   `vite:asset` (`modules/search.scss`, `modules/search.js`), Texte nach
   `translations.md`; Vergleich mit live über Suchbegriffe.

### Risks

- Trefferzahl und Reihenfolge weichen ab, wenn die Indexer-Texte anders
  zusammengesetzt werden (Collections statt Elements) oder die
  Volltext-Gewichtung von ke_search 7 anders ist.
- Vorschautexte (Auszug um den Treffer) hängen am indexierten Inhalt —
  Vergleich nur nach vollständigem Indexlauf.
- Signaturen der Hooks können sich in 7.x geändert haben (Quellcode prüfen,
  PHPStan).
- `ke_search:indexing` braucht ein Frontend für Links (Site-Konfiguration,
  Basis-URL der DDEV-Umgebung).

### Validierungsansatz

- Indexlauf ohne Fehler; Anzahl je Typ und Sprache gegen die Zahlen oben
  (Seiten, PDF, Produkte 81 + 81).
- Liste von Suchbegriffen (Produktnamen, Begriffe aus Akkordeons, Tabs,
  Marker, PDFs, englische Begriffe) gegen live: Trefferzahl, Reihenfolge der
  ersten Treffer, Links, Markup (Strukturvergleich wie in 2.4).
- Suchfeld im Header (de/en) führt auf die Ergebnisse.

# Tasks

### Task 1: Plan
Bestandsaufnahme, Entscheidungen 1–7 freigeben, Suchbegriffe für den
Vergleich festlegen.

### Task 2: Extension und Frontend
Installation (Rückfrage), TypoScript/Set, Templates und Assets, Plugins
[309]/[310] prüfen (FlexForm-Schlüssel 7.x), Suchfeld im Header.

### Task 3: Indexer
Seiten/PDF mit Konfiguration [1], Element-Hooks neu, Produkt-Indexer in
`kist_product`, Scheduler; Wizards/SQL für die Konfigurationen.

### Task 4: Datenübernahme
`ps14-migrate` auf frischem Dump (Schema 7.5, Wizards), Indexlauf.

### Task 5: Vergleich mit live und Doku
Suchbegriffe gegen live, Plan, Optimierungsliste, Skill-Learnings, Merge
nach Freigabe.

# Status

| Task | Stand | Commit |
|---|---|---|
| 1 Plan | erledigt 2026-11-29: Entscheidungen 1–7 freigegeben, eigener Index-Typ als Optimierung | siehe Commits |
| 2 Extension und Frontend | erledigt 2026-11-29: `tpwd/ke_search` 7.5.0, Set `tpwd/ke_search` in `site/settings` vor `foundation/settings`, `Extensions/KeSearch.setup.typoscript` (Template-Pfade Key 110 für pi1 und pi2, `cssFile >`), `vite:asset` im Formular, Step2-Dateien entfernt, `settings.php` nur mit dem `ke_search`-Block (Werte wie v12; lokale in2mcp-Werte nicht übernommen). Plugins [309]/[310] unverändert lauffähig | siehe Commits |
| 3 Indexer | erledigt 2026-11-29: `Kist\Product\Indexer\ProductIndexer` (Hooks `registerIndexerConfiguration`/`customIndexer`, Typ `tx_entity_domain_model_entity`, Texte, Keyfacts, Merkmale, Legende, Link über `ProductLinkService` mit der uid der Standardsprache), `ke_search` als `suggest` in `kist_product` und `ps14_site`; `Ps14\Site\KeSearchIndexer\{CollectionTexts, RemoveContentFromHiddenParent, SysFileReferenceFields}` (Collections statt Elements; die Texte werden wie in v12 je indexiertem Feld angehängt, sonst ändert sich die Reihenfolge); Wizard `ps14Site_keSearchIndexerConfigMigration` (`ps14_downloads` → `uploads`, `tx_foundation_file` → `media`). Index 447 Einträge wie v12 (Seiten 139 + 138, PDF 6 + 2, Produkte 81 + 81) | siehe Commits |
| 4 Datenübernahme | erledigt 2026-11-29: Snapshot `search-task4-20261129`, frischer `ddev pull prod-v12` + `ps14-migrate` ohne Fehler (Schema ke_search 7.5, Wizard `ps14Site_keSearchIndexerConfigMigration`), Indexlauf 447 Einträge wie v12. MCP braucht nach dem Pull wieder einen API-Key | siehe Commits |
| 5 Vergleich und Doku | erledigt bis auf Merge 2026-11-29: Vergleich (siehe unten), Plan, Optimierung P19 (eigener Index-Typ), Skill-Learnings (`main` 9e181d5 → `kist-escherich` a9fa004 → Feature fbc4a72). Offen: Merge nach `kist-escherich` (Freigabe); `.ddev/config.yaml` (poppler-utils, catdoc) ggf. auch in die Vorlage | siehe Commits |

# Vergleich mit live (Task 3/4)

Suchbegriffe (de: taifun, ionisation, reinigung, absaugung, filter, statik,
bahnreinigung, tech center, begleitformular, karriere, folie,
leiterplatte, esd, messe; en: cleaning, ionisation, static, suction,
sample, film; jeweils bis Seite 3): Treffermengen identisch, Reihenfolge
identisch, Markup strukturell identisch (Stand nach frischem Pull,
`ps14-migrate` und Indexlauf). Abweichungen:

- **PDF-Volltext**: braucht `pdftotext`/`catdoc`; in DDEV seit 2026-11-29
  über `webimage_extra_packages: [poppler-utils, catdoc]` installiert
  (vorher nur Titel indexiert). Auf Staging/Produktion die Pakete prüfen
  (Punkt 11). Bei „tech center“ rutschen einzelne PDFs um wenige Plätze
  (Textextraktion der poppler-Version), Treffermenge gleich.
- Vorschautext (200 Zeichen) endet gelegentlich ein Wort früher als live
  (Kürzung in ke_search 7).
- Scheduler-Task [4] `ke_search:indexing` braucht die Systemextension
  `scheduler` (Punkt 10, `kist-extensions.md`); bis dahin Index per
  `ddev typo3 ke_search:indexing` bzw. Deploy-Schritt.
