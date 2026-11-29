# Manuelle Tests: Produktkatalog und Suche

Ergänzung zum automatischen Vergleich mit live (Markup, Links, Treffer und
Reihenfolge sind geprüft, siehe `docs/plans/kist-product-catalog.md` und
`docs/plans/kist-search.md`). Diese Liste deckt ab, was nur im Browser oder
im Backend prüfbar ist: JavaScript, Layout, Formulare, Speichern.

- Lokal: `https://kist-escherich-com-v14.ddev.site`
- Live zum Vergleich: `https://www.kist-escherich.com` (gleicher Pfad)
- Stand: 2026-11-29 (Daten nach `ddev pull prod-v12` und `ps14-migrate`)

## Produkte – Frontend

### Produktliste mit Filter – `/de/produkte/reinigung/reinigung-3d-bauteile`

- [ ] Layout von Liste, Karten und Karte „Individuelles Produkt“ (letzte
      Karte) wie live.
- [ ] Filteroption anklicken → Liste lädt ohne Seitenneuladen neu
      (Ausblend-/Einblend-Animation), Anzahl der Produkte stimmt.
- [ ] Mehrere Gruppen kombinieren → nur Produkte mit allen gewählten
      Kategorien.
- [ ] „Zurücksetzen“ setzt den Filter zurück, alle Produkte erscheinen
      wieder.
- [ ] Mobile Breite: „Filter einblenden/ausblenden“ öffnet und schließt den
      Filter als Modal; Schließen-Button und Klick auf den Hintergrund
      funktionieren.
- [ ] Geschwister-Navigation links markiert die aktuelle Seite, Links
      funktionieren.
- [ ] Klick auf eine Karte (nicht nur auf den Titel) öffnet die
      Detailseite.
- [ ] Dasselbe auf Englisch: `/en/products/cleaning/cleaning-of-3d-components`

### Produktliste ohne Filter – `/de/produkte/zubehoer`

- [ ] Kein Filter und kein Filter-Button; Karten wie live.

### Detailseite Standard-Layout – `/de/produkte/reinigung/reinigung-3d-bauteile/taifun-clean-015`

- [ ] Breadcrumb endet mit „TAIFUN-CLEAN® 015“; Seiten-Layout wie live
      (kein Produkt-Layout, keine Seitenspalte).
- [ ] Bild-Slider: Pfeile und Punkte wechseln die Bilder, Bildtitel (Badge)
      sichtbar.
- [ ] Akkordeon: „Produktbeschreibung“ ist offen, die anderen öffnen und
      schließen sich.
- [ ] „Druckluftverbrauch“: Diagramm zeichnet sich animiert, Hover zeigt den
      Tooltip (Betriebsdruck, Wert mit Einheit, deutsches Komma), Legende mit
      den 3 Betriebsdrücken in Rot/Grau/Blau.
- [ ] „Technische Zeichnungen“: Tabs wechseln, Klick auf eine Zeichnung
      öffnet die Lightbox (vor/zurück/schließen, Taste Esc).
- [ ] Links in den technischen Daten (z. B. „PB55“) führen zum passenden
      Produkt.
- [ ] „Downloads → Datenblatt“ öffnet die PDF-Fassung (Punkt 9 noch nicht
      migriert — Verhalten notieren).
- [ ] Technologie-Kachel unten mit Bild und Button „TAIFUN-CLEAN®“;
      „Passende Produkte“ mit „Mehr laden“ (mehr als 3 Produkte).
- [ ] Browser-Tab-Titel; im Quelltext Canonical und Hreflang de/en.
- [ ] Sprachwechsel auf Englisch →
      `/en/products/cleaning/cleaning-of-3d-components/taifun-clean-015`,
      mit Diagramm und passenden Produkten.

### Detailseite über eine Nebenkategorie – `/de/produkte/reinigung/reinigung-3d-bauteile/inline-clean-016`

- [ ] Zeigt das Produkt; Canonical zeigt auf
      `/de/produkte/reinigung/reinigung-2d-bauteile/inline-clean-016`.

### Layout „Reinigungsmaschinen“ – `/de/produkte/reinigung/reinigungsmaschinen/variomaster`

Zusätzlich mit Video: `…/reinigungsmaschinen/traymaster`,
`…/multimaster`, `…/pcb-master`.

- [ ] Reihenfolge der Abschnitte wie live (Keyfacts, Beschreibung, Video,
      technische Eigenschaften mit Icons, Technologie, Akkordeon).
- [ ] Video: spielt mit Vorschaubild und Play-Button.
- [ ] „Anlagenaufbau“: Bild mit nummerierter Legende.
- [ ] Technische Zeichnungen: v14 zeigt hier bewusst skalierte Bilder statt
      der Originaldatei (P18) — passt das so?

### Layout „Zubehör“ – `/de/produkte/zubehoer/zubehoer-buersten`

- [ ] Kurzes Layout ohne Akkordeon; technische Daten und passende Produkte
      wie live.

### Teaser und Keyfacts auf Inhaltsseiten

- [ ] `/de/technologien/reinigung/taifun-clean`: Produkt-Teaser „Passende
      Produkte“ mit „Mehr laden“, Karten verlinken auf die Detailseiten.
- [ ] `/de/branchenloesungen/e-mobility/reinigung-von-batteriefolien`:
      Teaser-Titel sind H3 (Überschrift aus dem foundation-Feld).
- [ ] `/de/technologien/reinigung/elephant`: Keyfacts-Element mit
      Häkchen-Icons wie live.
- [ ] Hauptmenü / „Produktfamilien“: TRAYMASTER, PCB MASTER usw. verlinken
      auf das Produkt; sie öffnen in v14 in einem neuen Tab (P15) — ist das
      akzeptabel?

## Produkte – Backend

Auf einer Kopie bzw. mit Testwerten prüfen; Speichern verändert die lokale
Datenbank.

- [ ] Produkt [10] „TAIFUN-CLEAN® 015“ öffnen: alle Reiter ohne
      Fehlermeldung; Keyfacts, Kategorien, passende Produkte und
      Technologie-Seite sind befüllt.
- [ ] In Produkt [10] einen Chart-Wert aufklappen: Felder „Arbeitsbreite“,
      „1,0 bar“, „2,0 bar“, „3,5 bar“. `140,6` speichern → gespeichert als
      `140.6`, Titel des Werts = Arbeitsbreite.
- [ ] Chart-Wert in Deutsch ändern → die englische Übersetzung des Werts hat
      dieselben Zahlen.
- [ ] Neuen Chart-Wert an einem Produkt mit Diagramm anlegen: die Felder des
      Diagramms erscheinen.
- [ ] Produkt ohne Änderung öffnen, speichern, erneut öffnen → Keyfacts,
      passende Produkte und Kategorien sind vollständig.
- [ ] Element Produktliste (z. B. auf [68]): FlexForm zeigt Quelle,
      Produktreihe/Produkte, Filterkategorien und Schalter.
- [ ] Element Teaser: Wechsel der Quelle lädt die Felder neu;
      Überschriftenebene im Feld „Header Layout for Elements“.
- [ ] Element Keyfacts: Keyfacts inline anlegen und sortieren.
- [ ] RTE: „Link → Produkte“ öffnet die Produktauswahl, der Link
      funktioniert im Frontend.
- [ ] Kategorie (`sys_category`, z. B. „Reinigung 3D Bauteile“): Feld
      „Product detail page“ befüllt.
- [ ] Standort-Datensatz der Ansprechpartner (`kist_contact`) öffnet ohne
      Fehler (gleicher `ORDER BY`-Fix).

### Redaktionelle Abläufe (per MCP geprüft, 2026-11-29)

Testprodukt [269] „Testprodukt MCP“ (Übersetzung [270]) per `in2mcp`
angelegt, geprüft per `curl` und `SELECT`, danach gelöscht (Papierkorb).
Fast alle Produktlisten haben die Quelle „records“: Ein neues Produkt
erscheint dort erst nach Auswahl im Plugin. Nach Kategorie listen nur
Steuergeräte [70] und Zubehör [165].

- [x] Neues Produkt, Hauptkategorie Steuergeräte (80) → erscheint im
      Listing [70], Detailseite
      `/de/produkte/reinigung/steuergeraete/testprodukt-mcp` mit HTTP 200.
- [x] Alle Felder mit „X“ befüllt → im Frontend: Untertitel,
      Beschreibung, technische Daten, Optionen, Beschreibung der Merkmale,
      Merkmal (Titel, Beschreibung), Druckluftdaten, Bilder (Alt-Text,
      Titel), Zeichnung (Titel), Keyfacts, Technologie, passende Produkte,
      SEO-Titel, Meta-, OG- und X-Felder. Nicht ausgegeben, wie in v12:
      Variantentitel, Kurzbeschreibung, Beschreibung der Zeichnung.
      Nicht geprüft: Diagrammwerte (Chart-Werte, siehe Backend).
- [x] Übersetzung → `/en/products/cleaning/control-units/test-product-mcp`
      mit englischen Texten, englischem Merkmal und übersetzten Keyfacts;
      Canonical und Hreflang de/en/x-default korrekt.
- [x] `l10n_mode = exclude`: Keyfacts (MM), Priorität, Änderungshäufigkeit,
      `no_follow` und Hauptkategorie im Original geändert → in der
      Übersetzung übernommen.
- [x] Zusätzliche Kategorie Zubehör (11) → erscheint im Listing [165]
      (Quelle Kategorien), nicht im records-Listing 2D.
      Befund (wie v12): Die Übersetzung behielt ihre alten Kategorien, das
      Produkt fehlte im englischen Listing. **Geändert:** `categories` mit
      `l10n_mode` `exclude` plus Wizard
      `kistProduct_categoryTranslationMigration` (7 Übersetzungen
      angeglichen); erneut per MCP geprüft → Übersetzung übernimmt die
      Kategorie, Produkt erscheint im englischen Listing.
- [x] Filterkategorie: Filter mit 31 bzw. 32 abgeschickt → Liste zeigt nur
      das Testprodukt (plus Karte „Individuelles Produkt“).
- [x] Filteroptionen: eine Option (31) → kein Filter; zwei Optionen (31,
      32) → Gruppe „Absaugung“ mit beiden Optionen.
- [x] Hauptkategorie bestimmt Canonical (de/en) und Sitemap-URL; Wechsel
      auf Zubehör → Canonical `/de/produkte/zubehoer/testprodukt-mcp`.
- [x] Fremdverlinkung: Aus dem Listing einer Nebenkategorie wird auf die
      Seite dieses Listings verlinkt, der Canonical zeigt auf die
      Hauptkategorie — identisch mit live (`taifun-clean-015` über 2D).
- [ ] Nur im Browser/Backend: Backend-Formular (Kategoriebaum, Anzeige der
      `l10n_mode`-Felder in der Übersetzung), Filter per Klick.

## Suche

### Suchfeld im Header

- [ ] Lupe anklicken → Feld öffnet sich; „taifun“ + Enter → `/de/suche` mit
      Ergebnissen. Schließen-Button schließt das Feld.
- [ ] Dasselbe auf einer englischen Seite → `/en/search`.

### Ergebnisseite – `/de/suche`

- [ ] „taifun“: 18 Treffer, Suchbegriff hervorgehoben, Vorschautext (ca. 200
      Zeichen), Nummerierung.
- [ ] Produkt-Treffer verlinken auf die Detailseite des Produkts (z. B.
      `/de/produkte/reinigung/reinigung-3d-bauteile/taifun-clean-015`).
- [ ] „reinigung“: Blätterleiste unten, Seite 2 und 3 funktionieren,
      Zähler „Ergebnisse x bis y von z“.
- [ ] „begleitformular“: das TECH-Center-PDF wird über seinen Inhalt
      gefunden, Link öffnet das PDF in einem neuen Tab.
- [ ] Begriff aus einem Akkordeon-Eintrag (z. B. eine Frage aus den TECH
      Center FAQ): die Seite mit dem Akkordeon wird gefunden.
- [ ] Begriff ohne Treffer (z. B. „xyzxyz“): Text „keine Ergebnisse“ wie
      live.
- [ ] Begriff mit weniger als 4 Zeichen (z. B. „ab“): Hinweis zur
      Mindestlänge.
- [ ] Zurücksetzen (X) im Suchfeld leert den Begriff.
- [ ] Englisch: `/en/search` mit „cleaning“, „sample“ (PDF), „static“.

### Backend / Index

- [ ] Web → ke_search: Indexer-Konfigurationen „Pages“ (Inhaltstypen inkl.
      `uploads`, Dateifeld `media`) und „Products“ (Typ „Produkt-Indexer
      (kist_product)“).
- [ ] Indexierung im ke_search-Modul starten → Bericht mit Seiten, 12
      Dateien und 162 Produkten ohne Fehler.
- [ ] Produkttitel ändern, neu indexieren, danach suchen → der neue Titel
      erscheint.

## Ergebnis

| Bereich | Getestet am | Von | Auffälligkeiten |
|---|---|---|---|
| Produkte Frontend | 2026-11-29 | Nutzer | Bilder auf „Individuelles Produkt“ unbegrenzt (Typ `image` mit Core-Markup); Hero-Slider, Lightbox und Diagramm ohne Funktion (`hero.js` brach alle folgenden `documentLoaded`-Skripte ab); danach Diagramm mit `labels.slice is not a function` (Labels als JSON-Objekt statt Liste, `LineChartDataProvider`) — behoben auf `feature/product-frontend-fixes`, Diagrammdaten aller 26 Detailseiten de/en identisch mit live, erneut prüfen |
| Produkte Redaktion (MCP) | 2026-11-29 | Claude | Kategorien der Übersetzung wurden nicht synchronisiert (wie v12) — jetzt vom Original übernommen |
| Produkte Backend | | | |
| Suche | | | |
