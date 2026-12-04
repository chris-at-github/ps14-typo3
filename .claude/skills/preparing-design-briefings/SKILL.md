---
name: preparing-design-briefings
description: Use when preparing files for Claude Design - step 1 (design: project briefing + styleguide) or step 2 (refine for TYPO3 integration), for the base design or a feature; checks and completes the project briefing, then collects everything into an export folder ready to upload
---

# Preparing Design Briefings for Claude Design

## Overview

Designs are created in Claude Design in two steps:

1. **Design:** project information + styleguide, as much creative freedom as
   possible within the design tokens.
2. **Integration:** the design is refined so its HTML and SCSS can be taken
   over into TYPO3 almost unchanged.

This skill completes the briefing and collects all files for one step into a
flat export folder that the user uploads to Claude Design. It never talks to
Claude Design itself.

**Arguments:** step (`1` or `2`), optional feature name
(`/preparing-design-briefings 1 team-page`). Ask if the step is missing.

## Files

| Path | Branch | Content |
|---|---|---|
| `docs/briefing/design/template.md` | `main` | Empty project briefing, never edited on a customer branch |
| `docs/briefing/design/styleguide.md` | `main` | Design rules for step 1 |
| `docs/briefing/integration/briefing.md` | `main` | Integration rules for step 2 |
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
Entwirf <Auftrag aus 01-project.md, ein Satz>.

Beigefügt:
- 01-project.md: Projekt, Zielgruppen, Struktur und Inhalte
- 02-ideas.md: Ideen und Referenzen
- 03-styleguide.md: Regeln für den Entwurf
- 04-root.scss: Farben, Schrift, Abstände und Radien
- assets/: Logo und Bilder

Fest sind Farben, Schrift, Abstände und Radien aus 04-root.scss.
Frei sind Layout, Komposition, Bildsprache und die Wahl der Themes je
Bereich. Verwende die echten Inhalte aus 01-project.md statt Platzhaltertext.
Zeige jede Seite bei 375 px und 1200 px Fensterbreite.
```

Leave out lines for files that are not in the export.

### 5. Report

Print the absolute path of the export folder, the file list and the content
of `00-prompt.md`. Name the sections still marked `Offen`.

## Step 2: Integration

### 1. Preconditions

- Same branch and visibility checks as in step 1.
- `project.md` (feature: `design.md`) exists. If not, run step 1 first.

### 2. Choose the modules

Ask which pages or modules of the design should be refined. Propose a list
based on "Seitenstruktur" in the briefing and the modules already present in
`packages/ps14_site/Resources/Private/Assets/Scss/modules/`, and mark which
ones are new and which extend an existing module.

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

## Not covered yet

- Taking the result from Claude Design back into TYPO3 (step 3). Add it here
  after the first real run.
- The rendered component page from TYPO3 as an additional export file for
  step 2 (planned, not built yet).
