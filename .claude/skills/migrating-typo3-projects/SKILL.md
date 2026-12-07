---
name: migrating-typo3-projects
description: Use when taking over an existing TYPO3 installation of an older version (v10–v13, often classic mode) into the ps14 template (v14) - covers inventory, the two-step plan (functionality, then data and extensions), porting into ps14_site, pulling production data, the data takeover with ps14_migration, known pitfalls, verification and go-live cleanup
---

# Migrating TYPO3 Projects into the Template

> **Status:** built from the KIST + ESCHERICH migration (v12 → v14,
> 2026-11). Proven on step 1 and the step 2 points data takeover, Content
> Blocks, address, product catalog, contact search, news and search. Not
> proven yet: forms, page as PDF, further extensions, infrastructure and
> go-live — refine those parts with their first run.

## Overview

An old installation is not merged into the template, it is **ported** once:
its functionality goes into `ps14_site` of a new customer branch, its data is
taken over with the package `ps14/ps14_migration`. Afterwards the project is
kept up to date with `updating-typo3-projects`.

**Core principle:** Never lose data and never guess. Read the old project and
the production data before deciding, protect everything a later step still
needs, and prove each step (HTTP, markup, log, lint) before moving on.

References (do not repeat them, read them):
- Plan and decisions of the tool: `docs/plans/migration-tool.md`
- Package: `packages/ps14_migration/Readme.md` (repo `ps14-migration`)
- Reference project: KIST (`kist-escherich-com-v14`), plans
  `docs/plans/kist-v14-functionality.md`, `kist-v14-optimizations.md`,
  `migration-kist-v14.md`

Placeholders: **`<old>`** old project (e.g. `~/www/kist-escherich-com`),
**`<project>`** new clone (e.g. `~/www/kist-escherich-com-v14`, created with
`creating-typo3-projects`), **`<provider>`** DDEV provider for production
(e.g. `prod-v12`).

**Applies to every installation.** KIST is only the reference: steps that
belong to an optional extension or tool — e.g. ke_search (search index),
in2mcp (local MCP server), news, a DDEV pull provider — run **only if the
project has it**. Check first (`ddev typo3 extension:list`, for MCP
`claude mcp get in2mcp`) and skip the step otherwise; never install
something just to follow the skill.

## Steps

Ask before each step that goes beyond the user's request (see `CLAUDE.md`).
Plans live in `<project>/docs/plans/`, one feature branch per task.

### 1. Inventory

- Extensions of `<old>`: key, version, author (own vs. third party), git repo.
- Content in production: `CType`/`list_type` with counts, used layouts,
  frame classes, variants (read-only SQL on the **production** dump, not on
  the local old instance — its data differs).
- Old ps14_foundation fields/tables still in use, page ids for Site Settings,
  credentials in plain text (never copy them).
- **Read configuration masked**: `settings.php`, `additional.php`, `.env`,
  TypoScript constants and extension configuration of `<old>` contain
  passwords, API keys and basic auth (e.g. `warming.clientOptions`). Grep for
  the keys you need or replace values before printing
  (`sed -E 's/(password|secret|token|auth|key)(.{0,6})=>.*/\1\2=> ***/I'`);
  never print a whole configuration file.
- **v14 availability** of every third-party extension on Packagist, decided
  only by the actual `typo3/cms-core` requirement of the newest release
  (not by `ext_emconf` or the README):
  `ddev composer show -a <vendor>/<package>` (versions), then
  `ddev composer show -a <vendor>/<package> <version>` (`requires`). No v14
  release → postpone the point or plan a replacement (ask the user).
- **Core system extensions**: compare the active system extensions of
  `<old>` (`PackageStates.php`) with the `typo3/cms-*` packages in the v14
  `composer.json`. Missing ones (e.g. scheduler, redirects) do not stand
  out, because their data (`sys_redirect`, `tx_scheduler_task`) is still in
  the dump.
- **Assets**: TYPO3 14 removed the concatenation and compression of CSS/JS
  (Breaking #108055). `scriptmerger` and `config.concatenate*`/`compress*`
  are replaced by Vite (one entry per module, included with `vite:asset` in
  the module template, only where the module is rendered); compression is
  done by the web server. No runtime replacement is needed.
- Write the findings into the plan (feature inventory, field mapping).

### 2. Plan with two steps

- **Step 1 – functionality**: port into `ps14_site`; data migration only
  prepared (wizards, SQL).
- **Step 2 – data and extensions**: data takeover, third-party and own
  extensions, Content Blocks instead of Elements, optimisation.
- Ask for the decisions up front: old markup vs. template markup, asset
  structure (Vite entrypoint per old file?), field prefix `tx_site_`,
  wizards for every data change. Collect improvements in a separate
  optimisation list instead of implementing them.

### 3. Port the functionality (step 1)

- Assets: old SCSS/JS to `Resources/Private/Assets/`, one Vite entrypoint per
  old file, critical CSS inline (`vite:asset inlineCss`, absolute URLs via
  `renderBuiltUrl`), JS to ES modules, globals declared in ESLint.
- Templates: old markup overrides foundation v14; take template parts only
  where they fit without effort. Park extension files (templates under
  `Resources/Private/Extensions/`, TypoScript in a subfolder that is not
  imported) until step 2.
- Check every template package of the template that registers its own
  `templateRootPaths` (e.g. `ps14_menu` with key 108): override with a higher
  key if the old markup is required.
- TSconfig: `[field('CType') …]` → `….types.<CType>`; fixed page ids → Site
  Settings (own set in `ps14_site`).

- Project-specific old extensions (e.g. a contact search) become own
  extensions in the main repo: `packages/<vendor>_<name>`, versioned like
  `ps14_site` (exception in `.gitignore`, path install, no releases), with a
  site set that depends on `foundation/settings`. Rename tables and fields
  to the new key prefix (`tx_<vendor><name>_*`) by pre SQL
  (`RENAME TABLE IF EXISTS`, `RENAME COLUMN IF EXISTS`), drop leftovers
  (backup tables, columns without TCA) by post SQL.
- Plugins of the old extension: `list_type` → CType with a wizard that
  extends the core `AbstractListTypeToCTypeUpdate` (also migrates
  `be_groups`). A type field with Extbase class names (`record_type`) gets
  its own wizard to the new type values. A renamed **CType** (not a
  `list_type`) needs its own wizard; plugins without content elements are
  not registered again — remove their `explicit_allowdeny` entries.
- Several old extensions that build on each other (e.g. a base `entity`, a
  type `entity_product`, an add-on `chart`) may become **one** project
  extension with one table per record type and no type field. Keep the
  FlexForm field names of the plugins (`settings.*`, sheet `main`), so the
  stored values stay valid, and keep link handler identifiers.
- Renamed tables and fields also live in the backend groups:
  `tables_modify`/`tables_select` (table names), `non_exclude_fields`
  (`table:field`) and `explicit_allowdeny` (CTypes). Migrate them with a
  wizard; give new child tables (e.g. former Elements) the permissions the
  group had for the old table. Touch only groups that contain old names.
- Permissions for fields of third-party extensions that stay (e.g. masi
  `pages:exclude_slug_for_subpages`) come with `non_exclude_fields` of the
  old groups — check them before writing a permission wizard.
- Ask what an old field without TCA or model was for before keeping or
  dropping it; if its function is obsolete, also remove the related JS,
  SCSS and template sections that step 1 parked.

### 4. Production data

- DDEV provider `.ddev/providers/<provider>.yaml` with a dump script that
  runs on the server (credentials: `.env` first, then `additional.php`;
  password never on the command line). Reserve `prod` for the new production.
- Test the provider without a dump first (check mode, `rsync -n`).
- If the project uses in2mcp: every pull replaces `be_users` and with it the
  in2mcp API key (hash in
  `be_users.in2mcp_apikey`). Afterwards create a new key and register the
  server again, passing the key through a shell variable — never print it:
  `KEY=$(ddev typo3 in2mcp:apikey <user> | tr -d '\r' | grep -oE
  '^1\.[^[:space:]]+')` (the key contains special characters), then
  `claude mcp remove in2mcp -s local` and `claude mcp add --transport http
  --scope local in2mcp <url>/typo3/mcp --header "X-Api-Key: $KEY"`. A running
  session needs a restart.

### 5. Data takeover

```bash
ddev composer require --dev 'ps14/ps14_migration:^14.0@dev'   # once
ddev pull <provider> --skip-files -y                           # fresh dump
ddev exec vendor/bin/ps14-migrate
```

- **Never** run `extension:setup` or `update-system.sh` on an old database
  first (see pitfalls).
- `ddev snapshot --name <step>-<date>` before every pull. Pull and migrate
  as soon as the backend part of a step (TCA, pre/post SQL, wizards) exists —
  the frontend part needs the real data (renamed tables are empty
  otherwise).
- Before the first real run: `ddev typo3 ps14:migration:update-schema
  --dry-run` and compare every type change with the data (VARCHAR → INT,
  shorter columns). Convert values in `config/migration/sql/pre/`, or protect
  the column in `MIGRATION_SKIP_COLUMNS`. With renamed tables, apply the pre
  SQL to the fresh dump first (package, then project, all files are
  repeatable) — otherwise the dry run only shows `CREATE TABLE` for the new
  names and hides type changes of the renamed tables.
- Define the columns of renamed tables explicitly in `ext_tables.sql` with
  the old types; the types TYPO3 v14 derives from the TCA (e.g. `group` →
  `text`) would change them.
- The TypoScript records (`sys_template`) of the old project are deleted by
  the generic post SQL of `ps14_migration`
  (`0030_disable_sys_template.sql`); the template loads its TypoScript via
  site sets. Port their content into `ps14_site` before (inventory).
- Generic wizards/SQL belong into `ps14_migration`, project-specific ones into
  `ps14_site/Classes/Upgrades/` and `config/migration/sql/`.
- Project wizards never extend or use classes of `ps14_migration`: the
  package is require-dev, the deployment installs `--no-dev`, and a missing
  parent class breaks the DI container. Copy a base class into `ps14_site`
  instead (e.g. `AbstractElementsMigration`).
- Every field change is a **wizard**, even a plain column-to-column copy.
  SQL only for steps before the schema update (pre) and for cleanup (post).
- Project wizards run after the package wizards only if `ps14_site` suggests
  the package (`"suggest": {"ps14/ps14_migration": "…"}` in its
  `composer.json`, then `ddev composer update ps14/ps14_site`); check the order
  with `ddev typo3 upgrade:list --all`.
- Elements (`tx_foundation_domain_model_elements`) → Content Block
  Collection: keep the element uid as item uid, so nested content
  (`tt_content.tx_foundation_parent`) and file references stay valid; set the
  parent table (`tx_foundation_parent_table`) and recalculate the counter of
  the inline field (old counters can be wrong). See
  `.claude/rules/typo3/content-blocks.md`.
- Elements of a **record** (not `tt_content`, e.g. technical features of a
  product: `foreign_uid` + `foreign_field`) → own inline tables of the
  project extension, same uid, parent field to the record, counters at the
  record recalculated. Join the parent and skip elements whose parent is
  missing or deleted (orphans) — count the inventory the same way.
- `ps14-migrate` rebuilds the reference index after the post SQL
  (`referenceindex:update`); renamed tables and changed `tablenames` leave
  the old index outdated otherwise.
- A run always starts from a fresh dump; a second run on a migrated database
  is refused. The marker is written at the end, so a **failed** run can be
  repeated on the same database — keep every SQL file repeatable.

### 6. Verify

- Script output: no failed wizard, `upgrade:list` empty, check URLs 200.
- While developing a wizard, test it without a fresh dump:
  `ddev typo3 ps14:migration:update-schema --skip=<table>.<column>` (same
  skips as `MIGRATION_SKIP_COLUMNS`), `ddev typo3 upgrade:run <identifier>`,
  `ddev typo3 upgrade:mark:undone <identifier>` to repeat it. The final proof
  is always `ps14-migrate` on a fresh dump (wizard order, `updateNecessary()`
  before other wizards ran).
- HTTP status of all pages of the main, meta and footer navigation, old vs.
  new; open every page type and every used CType at least once.
- Markup samples per CType against the old site; TYPO3 log without errors.
  Cover every used CType on at least one compared page, core types too
  (e.g. `image`: a missing project template falls back to the core markup
  without any error).
- Compare markup with the live site per element id and in every language:
  normalise whitespace, hide SVGs, compare JSON-LD as parsed data instead of
  text. Old bugs that are fixed on purpose go into the plan as deviations.
- Script the comparison (structural): fetch every page (de/en, all detail
  pages) from live and new into `temp/<topic>-reference/`, normalise the
  `<main>` to a sequence of tags with classes, link targets and texts
  (scripts and SVGs reduced; random ids, `cHash`, processed image paths and
  ±1 px image heights ignored) and diff per page or per element
  (`id="c<uid>"`). It finds wrong links, missing captions and fallbacks that
  counts of elements miss. Compare
  inline JSON (e.g. `xna.settings.*` in `<script>`) as parsed data: a list
  that turned into an object breaks the JS without changing the markup.
  A reusable markup comparison is not part of `site-audit` yet; keep the
  script of the step in `temp/`.
- URLs, status, redirects and head data of all pages: `ddev site-audit`
  (`tools/site-audit/README.md`, configuration `config/site-audit.json`).
  Crawl the live site once as reference (only on the user's instruction,
  throttled, outside business hours) and compare the local or staging
  site as often as needed (`ddev site-audit run`). Document intended
  differences as `normalize` rules with `why`.
- AJAX plugins: send the request the JS sends (form action plus
  `type=<pageType>`, all form fields as multipart POST) to the live page and
  to the new page with the same arguments (several combinations, every
  language) and compare the responses; check that the response shows the
  sent option as selected. A POST to the plain page URL is answered from the
  page cache (key without POST data), so every combination returns the first
  result. Download the same files (e.g. vCard) from both.
- Editorial workflows, if the project uses in2mcp: create a test record per
  record type of the point via MCP, fill every field with a marker, translate
  it, change `l10n_mode = exclude` fields and relations (categories, filter
  categories, main category) in the original, then check frontend (lists,
  filters, detail, canonical, hreflang, sitemap) and the translation
  (`SELECT`). Delete the test records afterwards. It finds sync and
  relation errors that a comparison of existing data cannot show.
- Look: `ddev site-audit shoot reference|test` and `ddev site-audit visual`
  (screenshots per viewport with Playwright, pixel diff, `report.html`
  side by side). List representative pages in `visual.pages` (home page,
  one page per page type, the module example pages, every language); use
  `--all --viewport desktop` once for outliers. Capture JS states
  (off-canvas, accordion, dropdown) as `scenarios`; selectors per side
  (`{reference, test}`) where the old markup differs. Mask what changes by
  itself (dates, sliders, maps). Screenshots of the live site only on the
  user's instruction. Then the browser check by the user (layout, JS).
- Data that only lives in `cache_*` tables (e.g. hashes of generated files)
  is missing in the dump (`prod-db-dump.php`): export it separately before
  the go-live. Files under `var/` are not shared by the Deployer deploy —
  give them an own `shared_dirs` entry.

### 7. Go-live and cleanup

- Before the switch: freeze the site-audit reference of the old live site
  (`ddev site-audit crawl reference`, then copy
  `var/site-audit/reference.json` to
  `reports/site-audit/reference-<date>.json` and commit it if < 10 MB) and
  the screenshots (`ddev site-audit shoot reference`, copy
  `var/site-audit/visual/reference.json` and `reference/` to
  `temp/site-audit/`, not into git) — after the switch the old site cannot
  be crawled any more.
- Final run with `ps14-migrate --go-live` (skips `DEV*` SQL).
- Remove project wizards, `config/migration/` and
  `composer remove --dev ps14/ps14_migration` in one commit.
- Remove only the old sources that the migration replaced; keep the rest
  until its own step.
- Before the first deploy: make sure `extension:setup` (run by
  `update-system.sh`) changes no protected column.

## Procedure per point of step 2

Every point (e.g. product catalog, search) runs the same way; tick it off in
the status table of its plan.

1. **Plan** on `feature/<point>` (from the customer branch): inventory
   (code, data, v14 availability), decisions, tasks — wait for approval.
2. **Backend and data**: extension/TCA, pre/post SQL, wizards; lint.
3. **Fresh data**: `ddev snapshot --name <point>-<task>-<date>`,
   `ddev pull <provider> -y`, `ddev exec vendor/bin/ps14-migrate`; check the
   numbers against the inventory.
4. **After every pull**, if the project uses in2mcp: register a new API key
   (step 4) — the pull replaced `be_users`.
5. **Frontend** on the real data; lint and commit per section.
6. **Indexes and caches**: the reference index is rebuilt by
   `ps14-migrate`; rebuild other indexes the point depends on, only if the
   extension is installed (e.g. `ke_search:indexing` with ke_search), and
   flush caches.
7. **Compare with live** (step 6): structurally per page and language, head
   data, sitemaps, inline JSON, AJAX, editorial workflows via MCP (if
   in2mcp is installed); fix or document every deviation in the plan.
8. **Before every commit**: `ddev exec npm run lint` and the diff of
   `config/system/settings.php` (TYPO3 writes effective local values, e.g.
   of in2mcp if installed) — commit only the intended blocks.
9. **Docs**: plan status, optimisation list, skill learnings (on `main`, then
   `git merge main` into the customer branch and the feature branch).
10. **Merge** into the customer branch only after approval: squash, check
    `git diff --quiet <customer> feature/<point>`, delete the branch.

## Known pitfalls

The ten that cost the most time; all others, grouped by topic, are in
[pitfalls.md](pitfalls.md) — read it before each step and add new ones
there.

| Symptom | Cause | Solution |
|---|---|---|
| Every TYPO3 CLI command fails with `Unknown column 'user_settings'` | `_cli_` login writes `be_users.user_settings` (TYPO3 14.2) before the schema exists | `ps14-migrate` (schema update without login) |
| Values like `container` or element types become `0` | Schema change VARCHAR → INT from TCA (select with numeric items) | Convert in pre SQL (e.g. `container` → `10`) or `MIGRATION_SKIP_COLUMNS`; fix the definition |
| A project wizard never ran but is marked done | `upgrade:run` asks `updateNecessary()` of **all** wizards before running the first and marks the others done | Load order (`ps14_site` suggests `ps14/ps14_migration`) **and** `updateNecessary()` must already be true before the package wizard created its data (e.g. count source rows whose target is still missing) |
| Saving a record in the backend empties a relation (e.g. key facts of a product) | The form failed to load the options (SQL error from `ORDER BY {#…}` in `foreign_table_where`), the save writes the empty selection; `l10n_mode = exclude` copies it to the translations | Fix the TCA first, then restore the values from `sys_history` (old record) via MCP |
| MCP fails after `ddev pull` with `Dynamic Client Registration rejected (HTTP 404)` | API key in `be_users` was replaced by the production data; the client falls back to OAuth | New key + register again (step 4) |
| `settings.php` suddenly contains local values (e.g. in2mcp `mcpServer = 1`) | When TYPO3 writes extension configuration (e.g. after installing an extension), it stores the effective values, including those from `additional.php` | Check the diff of `settings.php` before every commit; environment values only in `additional.php` |
| An extension set modifies a foundation object (e.g. `navigation.breadcrumb.dataProcessing.20`) and it is lost | Foundation re-assigns the object (`=<`) after the extension set | Own extension sets depend on `foundation/settings`; third-party sets load before it |
| A copied setting (`settings.x < lib.y`) in `ps14_site/…/Extensions/<Name>.setup.typoscript` is empty | The import files load alphabetically; the source is defined in a later file (e.g. `KistProduct` before `Ps14Menu`/`Ps14Modules`) | Put the copy into the file that defines the source, with a comment |
| Fixed records (uids) show nothing in the translation; category relations are `null` | Strict language fallback: Extbase restricts the query to the translation and drops untranslated relations | `setRespectSysLanguage(false)` for uid lists of the default language (as v12); resolve page/category uids from the raw record instead of the relation |
| All pages time out, `phpstatus` shows 8 running requests, access log full of `GET /de/sitemap.xml` (user agent `TYPO3`) | A set (e.g. `typo3/seo-sitemap`, pulled in by `georgringer/news-sitemap`) adds a `PageTypeSuffix` `sitemap.xml`; a static route of type `uri` to `t3://page?type=1533906435` then requests itself | Remove the static routes; free the workers with `ddev exec "pkill -f 'php-fpm: pool www'"` |

## Common Mistakes

- Filtering the lint output before checking it (`npm run lint | grep … |
  tail`): the pipe returns the exit status of `tail`, a failed lint looks
  fine and gets committed. Check the exit status of `npm run lint` itself.
- Analysing the local old database instead of production.
- Running `extension:setup` "just once" on the old database.
- Implementing improvements during the port instead of listing them.
- Changing content via SQL outside the migration: content changes go
  through MCP, data migrations through `ps14-migrate` (reproducible).
- Committing secrets from the old project (`.env`, credentials in TypoScript).
- Printing a configuration file of the old project unmasked — secrets end up
  in the session output even if they never reach the repository.
- Testing a wizard only on the already migrated database — renamed tables
  and changed type values hide errors; the proof is a fresh dump.
- Copying a frame, label id or class name from the old markup without
  checking that it is unique on the page (a plugin shown twice, e.g. on the
  page and in the footer).
