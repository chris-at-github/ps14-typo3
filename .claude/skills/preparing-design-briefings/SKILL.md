---
name: preparing-design-briefings
description: Use when preparing files for Claude Design - step 1 (design: home page + one content page from project briefing + styleguide), step 2 (refine components and modules for TYPO3 integration) or step 3 (further page designs from the refined modules), for the base design or a feature; checks and completes the project briefing, then collects everything into an export folder ready to upload
---

# Preparing Design Briefings for Claude Design

## Overview

Designs are created in Claude Design in three steps:

1. **Design:** only the home page and one content page with a sensible
   selection of example modules. Project information + styleguide, as much
   creative freedom as possible within the design tokens: own content
   elements, further section widths and backgrounds (themes) are allowed.
   The user refines both pages in Claude Design before step 2.
2. **Integration:** the components and modules of these two pages are refined
   so their HTML and SCSS can be taken over into TYPO3 almost unchanged.
3. **Page designs:** further pages from "Seitenstruktur", built from the
   refined modules of step 2.

This skill completes the briefing and collects all files for one step into a
flat export folder that the user uploads to Claude Design. It never talks to
Claude Design itself.

**Arguments:** step (`1`, `2` or `3`), optional feature name
(`/preparing-design-briefings 1 team-page`). Ask if the step is missing.

## Files

| Path | Branch | Content |
|---|---|---|
| `docs/briefing/design/template.md` | `main` | Empty project briefing, never edited on a customer branch |
| `docs/briefing/design/styleguide.md` | `main` | Design rules and scope (content elements of the content page) for step 1 |
| `docs/briefing/integration/briefing.md` | `main` | Integration rules for steps 2 and 3 |
| `docs/briefing/design/project.md` | customer | Filled project briefing |
| `docs/briefing/design/ideas.md` | customer | Ideas, references (optional) |
| `docs/briefing/design/assets/` | customer | Logo, images, sample content |
| `packages/ps14_site/Resources/Private/Assets/Scss/bootstrap/_root.scss` | both | Token values, single source of truth |
| `packages/ps14_site/Resources/Private/Assets/Scss/components/*.scss` | both | Current component styles |

For a feature, `<base>` is `docs/briefing/features/<feature>/` with
`design.md` (instead of `project.md`), optional `ideas.md` and `assets/`.
Otherwise `<base>` is `docs/briefing/design/`. The export always goes to
`<base>export/`, which is gitignored.

## Step 1: Design

### 1. Preconditions

- `git branch --show-current` is a customer branch, not `main` and not a
  `feature/*` branch of the template. On `main`: stop and tell the user —
  project information never goes into the template.
- Check the repository visibility:
  `curl -s https://api.github.com/repos/<owner>/<repo> | grep '"visibility"'`
  (owner/repo from `git remote get-url origin`). If it is `public`, warn the
  user before anything is committed and wait for confirmation.

### 2. Complete the briefing

- If `project.md` (feature: `design.md`) is missing, copy it from
  `template.md` and replace `<Projektname>`. For a feature, keep only the
  sections that apply and describe the feature in "Auftrag".
- Go through every section. For empty or thin sections, ask the user targeted
  questions (a few at a time, not one long list) and write the answers into
  the file. Sections that stay unknown are marked `Offen: …`, never invented.
- Ideas, moodboards and references go into `ideas.md`.
- Images and the logo go into `assets/` with descriptive file names
  (`contact-person.jpg`). Ask the user for them; do not use stock images.

### 3. Commit

Commit `project.md`/`design.md`, `ideas.md` and `assets/` on the customer
branch following the Git rules in `CLAUDE.md` (lint first, Conventional
Commits, no push).

### 4. Build the export

Empty `<base>export/step-1/` (generated content only, no confirmation needed)
and fill it:

| Export file | Source |
|---|---|
| `00-prompt.md` | generated, see below |
| `01-project.md` | `project.md` / feature `design.md` |
| `02-ideas.md` | `ideas.md`, only if it exists |
| `03-styleguide.md` | `docs/briefing/design/styleguide.md` |
| `04-root.scss` | `_root.scss` |
| `assets/` | `<base>assets/`, only if it exists |

`00-prompt.md` is the first message for Claude Design, in German:

```markdown
Entwirf die Startseite und eine Unterseite für <Projektname>.

Die Startseite zeigt <Schwerpunkt aus „Auftrag“ in 01-project.md, ein Satz>.
Die Unterseite ist eine typische Inhaltsseite mit einer sinnvollen Auswahl
an Beispielmodulen (siehe „Umfang des Entwurfs“ in 03-styleguide.md).
Weitere Seiten folgen später.

Beigefügt:
- 01-project.md: Projekt, Zielgruppen, Struktur und Inhalte
- 02-ideas.md: Ideen und Referenzen
- 03-styleguide.md: Regeln für den Entwurf
- 04-root.scss: Farben, Schrift, Abstände und Radien
- assets/: Logo und Bilder

Fest sind Farben, Schrift, Abstände und Radien aus 04-root.scss.
Frei sind Layout, Komposition, Bildsprache und die Wahl der Themes je
Bereich. Eigene Inhaltselemente, weitere Laufweiten und Hintergründe für
Sections sind ausdrücklich erlaubt; liste sie am Ende auf. Verwende die
echten Inhalte aus 01-project.md statt Platzhaltertext. Zeige jede Seite bei
375 px und 1200 px Fensterbreite.
```

Leave out lines for files that are not in the export. For a feature, keep
the first line as before (`Entwirf <Auftrag aus 01-project.md, ein Satz>.`)
and drop the paragraph about home page and content page — the scope comes
from `design.md`.

### 5. Report

Print the absolute path of the export folder, the file list and the content
of `00-prompt.md`. Name the sections still marked `Offen`.

## Step 2: Integration

### 1. Preconditions

- Same branch and visibility checks as in step 1.
- `project.md` (feature: `design.md`) exists. If not, run step 1 first.
- Ask the user to confirm that the home page and the content page are
  refined in Claude Design. If not, stop — step 2 only starts after the
  refinements.

### 2. Choose the modules

Ask which modules of the home page and the content page should be refined.
Propose a list based on the modules the two pages actually show (selected
from "Umfang des Entwurfs" in `styleguide.md` or added by the design) and the
modules
already present in `packages/ps14_site/Resources/Private/Assets/Scss/modules/`,
and mark which ones are new and which extend an existing module. Ask the user
for new section widths and themes from the design and add them to the list.

### 3. Build the export

Empty `<base>export/step-2/` and fill it:

| Export file | Source |
|---|---|
| `00-prompt.md` | generated, see below |
| `01-briefing.md` | `docs/briefing/integration/briefing.md` |
| `02-root.scss` | `_root.scss` |
| `03-components/` | all files from `…/Scss/components/`, without the leading `_` |

`00-prompt.md`, in German:

```markdown
Verfeinere den Entwurf für die Umsetzung im CMS nach 01-briefing.md.

Module:
- <Modul>: <neu | erweitert vorhandenes Modul <name>>
- …

Laufweiten und Themes:
- <Laufweite oder Theme>: <neu>
- …

Beigefügt:
- 01-briefing.md: Regeln für HTML, CSS, Zustände und Komponenten
- 02-root.scss: Farben, Schrift, Abstände und Radien
- 03-components/: aktuelles SCSS der vorhandenen Komponenten; verwende und
  erweitere diese statt neue zu bauen

Gestaltung und Inhalte bleiben. Liefere das Ergebnis wie in 01-briefing.md
unter „Ergebnis“ beschrieben.
```

### 4. Report

Print the absolute path of the export folder, the file list and the content
of `00-prompt.md`.

## Step 3: Page designs

### 1. Preconditions

- Same branch and visibility checks as in step 1.
- Ask the user to confirm that step 2 is done in Claude Design (overview page
  with all modules exists). If not, stop.

### 2. Choose the pages

Ask which pages should be designed. Propose the pages from "Seitenstruktur"
in `project.md` (feature: `design.md`) without the home page, one per page
type (e.g. one service, not all services), and mark your recommendation.

### 3. Build the export

Empty `<base>export/step-3/` and fill it:

| Export file | Source |
|---|---|
| `00-prompt.md` | generated, see below |
| `01-project.md` | `project.md` / feature `design.md` |
| `02-briefing.md` | `docs/briefing/integration/briefing.md` |
| `03-root.scss` | `_root.scss` |
| `assets/` | `<base>assets/`, only if it exists |

`00-prompt.md`, in German:

```markdown
Entwirf weitere Seiten aus den verfeinerten Modulen der Übersichtsseite.

Seiten:
- <Seite>: <Zweck, ein Satz>
- …

Beigefügt:
- 01-project.md: Projekt, Zielgruppen, Struktur und Inhalte
- 02-briefing.md: Regeln für HTML, CSS, Zustände und Komponenten
- 03-root.scss: Farben, Schrift, Abstände und Radien
- assets/: Logo und Bilder

Baue die Seiten aus den vorhandenen Modulen, Laufweiten und Themes. Neue
Module oder Varianten nur, wenn eine Seite sie wirklich braucht; baue sie
nach 02-briefing.md, zeige sie zusätzlich auf der Übersichtsseite und liste
sie am Ende auf. Verwende die echten Inhalte aus 01-project.md statt
Platzhaltertext. Zeige jede Seite bei 375 px und 1200 px Fensterbreite.
```

Leave out lines for files that are not in the export.

### 4. Report

Print the absolute path of the export folder, the file list and the content
of `00-prompt.md`.

## Not covered yet

- Taking the result from Claude Design back into TYPO3. Add it here after the
  first real run. Known so far: write the header heights from the result
  (mobile and desktop, rem) into `--page-header-height` in `_root.scss`
  (mobile in the Page Header block, desktop in the media query at the end of
  `:root`).
- The rendered component page from TYPO3 as an additional export file for
  step 2 (planned, not built yet).
