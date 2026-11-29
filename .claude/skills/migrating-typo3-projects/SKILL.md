---
name: migrating-typo3-projects
description: Use when taking over an existing TYPO3 installation of an older version (v10–v13, often classic mode) into the ps14 template (v14) - covers inventory, the two-step plan (functionality, then data and extensions), porting into ps14_site, pulling production data, the data takeover with ps14_migration, known pitfalls, verification and go-live cleanup
---

# Migrating TYPO3 Projects into the Template

> **Status: first version.** Built from the KIST + ESCHERICH migration
> (v12 → v14, 2026-11). Refine it with the next project.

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
- Ask what an old field without TCA or model was for before keeping or
  dropping it; if its function is obsolete, also remove the related JS,
  SCSS and template sections that step 1 parked.

### 4. Production data

- DDEV provider `.ddev/providers/<provider>.yaml` with a dump script that
  runs on the server (credentials: `.env` first, then `additional.php`;
  password never on the command line). Reserve `prod` for the new production.
- Test the provider without a dump first (check mode, `rsync -n`).
- Every pull replaces `be_users` and with it the in2mcp API key (hash in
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
- Compare markup with the live site per element id and in every language:
  normalise whitespace, hide SVGs, compare JSON-LD as parsed data instead of
  text. Old bugs that are fixed on purpose go into the plan as deviations.
- Script the comparison: fetch every page (de/en) before and after a change
  into `temp/<topic>-reference/`, normalise random ids (`fo:randomId`),
  `cHash`, processed image paths and ±1 px image heights, then diff per
  element (`id="c<uid>"`) at tag level. Sitemaps: compare the URL lists of
  every sub-sitemap, not the index.
- AJAX plugins: POST to the form action of the live page and of the new page
  with the same arguments (several combinations, every language) and compare
  the responses; download the same files (e.g. vCard) from both.
- Browser check by the user (layout, JS); later visual regression with
  Playwright.

Structural comparison with live: normalize the `<main>` of both pages to a sequence
of tags with classes, link targets and texts (images, scripts and SVGs reduced) and
diff it per page (all detail pages, both languages). It finds wrong links, missing
captions and fallbacks that counts of elements miss; compare head data (title,
canonical, hreflang, meta tags), sitemap URLs and AJAX responses separately.

### 7. Go-live and cleanup

- Final run with `ps14-migrate --go-live` (skips `DEV*` SQL).
- Remove project wizards, `config/migration/` and
  `composer remove --dev ps14/ps14_migration` in one commit.
- Remove only the old sources that the migration replaced; keep the rest
  until its own step.
- Before the first deploy: make sure `extension:setup` (run by
  `update-system.sh`) changes no protected column.

## Known pitfalls

| Symptom | Cause | Solution |
|---|---|---|
| Every TYPO3 CLI command fails with `Unknown column 'user_settings'` | `_cli_` login writes `be_users.user_settings` (TYPO3 14.2) before the schema exists | `ps14-migrate` (schema update without login) |
| Values like `container` or element types become `0` | Schema change VARCHAR → INT from TCA (select with numeric items) | Convert in pre SQL (e.g. `container` → `10`) or `MIGRATION_SKIP_COLUMNS`; fix the definition |
| `sys_reaction`: "only one auto column" | Table created by EXT:external_import without `uid` | Generic pre SQL in `ps14_migration` |
| Index error in the first schema pass | Index on a column added in the same pass | Second pass (automatic in `ps14-migrate`) |
| HTTP 500 on pages with a CType, `Too few arguments … __construct()` | Data processor with constructor dependencies not `public` in `Services.yaml`. The message names the class that **declares** the constructor — often the parent (`TextImageProcessor extends ModuleProcessor` reports `ModuleProcessor`) | Check every subclass (`grep -rn 'extends .*Processor' Classes/DataProcessing`), make them public in the package, release |
| Menus/elements with template markup instead of the old one | Template package registers its own `templateRootPaths` | Override with a higher key in `ps14_site` |
| A project wizard never ran but is marked done | `upgrade:run` asks `updateNecessary()` of **all** wizards before running the first and marks the others done | Load order (`ps14_site` suggests `ps14/ps14_migration`) **and** `updateNecessary()` must already be true before the package wizard created its data (e.g. count source rows whose target is still missing) |
| `Illegal mix of collations` in post SQL | New tables (`utf8mb4_unicode_520_ci`) compared with old ones (`utf8mb4_unicode_ci`) | Wizard instead of SQL; no string comparison across tables |
| Pre SQL fails on a repeated run (`Truncated incorrect DECIMAL value`) | The column is already INT after the first run | `WHERE CAST(col AS CHAR) = '…'` |
| Content Block: `field "…" is missing the required "type"` | `useExistingField` on a field created in another extension's TCA overrides | Add it with `addFieldsToPalette` (see `content-blocks.md`) |
| MCP fails after `ddev pull` with `Dynamic Client Registration rejected (HTTP 404)` | API key in `be_users` was replaced by the production data; the client falls back to OAuth | New key + register again (step 4) |
| Wizard counts higher than expected | Wizards remove all restrictions (deleted/hidden rows included) | Expected; compare with `deleted = 0` |
| Different numbers than in the old local site | Local old instance has an older data state | Always compare against the production dump |
| Wizard copies rows, but the target only has empty records with new uids; a second run skips them (uids taken) | DBAL 4: `Table::getColumns()` returns a list without column names as keys, the intersection with the row is empty | Fixed column list per table; repeat on a fresh dump |
| `Truncated incorrect DECIMAL value: ''` in a wizard UPDATE | Strict mode: INT column (e.g. inline counter) compared with `''` | Conditions per field type: numbers with `0`, strings with `''` |
| Translated elements render empty, the default language works | v12 elements of a translation selected the translated record directly (e.g. address 103 instead of 14); Extbase accepted it | Processor resolves the selection via `l10n_parent` to the original, then applies the language overlay |
| `50.97784000` instead of `50.97784` in links or JSON-LD | v12 Extbase models returned floats, raw rows return the DECIMAL string | Cast to float in the processor |
| `settings.php` suddenly contains local values (e.g. in2mcp `mcpServer = 1`) | When TYPO3 writes extension configuration (e.g. after installing an extension), it stores the effective values, including those from `additional.php` | Check the diff of `settings.php` before every commit; environment values only in `additional.php` |
| A later step needs an old column that no extension defines anymore (e.g. `tt_address.record_type` of contact persons) | Column is in no TCA/SQL and disappears when the schema is cleaned up | Keep it temporarily in `ps14_site` as `passthrough` TCA plus SQL until the step takes it over |
| Extbase: `The relation information for property "…" is missing` | Select field with `itemsProcFunc` but no `foreign_table` — Extbase needs it for joins and orderings | Add `foreign_table` plus `itemsProcConfig.filter` (the processor replaces the items) |
| AJAX plugin answers with the whole content element frame | `pageType.ajaxContent` of `ps14_foundation` renders `tt_content` with `lib.contentElement` | Condition on the page type that replaces `tt_content.<CType>` by a bare `EXTBASEPLUGIN` |
| New CType changes the frame class (`ce-contact-search` → `ce-kistcontact-search`), JS/SCSS no longer match | Frame class is derived from the CType | `tt_content.<CType>.dataProcessing.100.frameTypeClass.override = ce-<old>` |
| Extbase search over a relation finds nothing in the translation | Related records exist only in the default language; the language restriction applies to the join, the strict fallback drops untranslated records | `setRespectSysLanguage(false)` plus a `LanguageAspect` with `OVERLAYS_MIXED` (as v12) |
| A value that belongs to the record (e.g. a postal code regex) is empty in the translation | Language overlay overwrites it with the empty translated field | Read it before the overlay; `l10n_mode = exclude` in the TCA |
| File download (e.g. vCard) is embedded in the page | Extbase action response is rendered into the page object | `throw new PropagateResponseException($response, 200)` |
| Dry run of the schema update shows only `CREATE TABLE` for renamed tables | Pre SQL has not run yet on the fresh dump | Apply the pre SQL first, then `--dry-run` |
| Fewer migrated elements than in the inventory | Elements of a record whose parent does not exist (orphans) | Expected if the wizard joins the parent; count the inventory with the join |
| Editors cannot edit renamed tables or new child tables | `be_groups` still contain the old table and field names | Wizard for `tables_modify`, `tables_select`, `non_exclude_fields`, `explicit_allowdeny` |
| `sys_refindex` lists old table names | Index of the old project | `referenceindex:update` (step of `ps14-migrate`) |
| Links in the RTE break after renaming a link handler | Existing links store the identifier (`t3://record?identifier=txNews`) | Keep the old identifier of the link handler |
| All pages time out, `phpstatus` shows 8 running requests, access log full of `GET /de/sitemap.xml` (user agent `TYPO3`) | A set (e.g. `typo3/seo-sitemap`, pulled in by `georgringer/news-sitemap`) adds a `PageTypeSuffix` `sitemap.xml`; a static route of type `uri` to `t3://page?type=1533906435` then requests itself | Remove the static routes; free the workers with `ddev exec "pkill -f 'php-fpm: pool www'"` |
| TypoScript of a site set has no effect (e.g. wrong sort order of news) | `sys_template` of the old project with `clear` flags discards the set TypoScript | Post SQL `0030_disable_sys_template.sql` of `ps14_migration`; the template loads TypoScript only via sets |
| A constant like `{$pageType.ajaxContent}` stays unresolved in a constants file or condition | Site settings are available in setup and conditions, not when assigning constants; page TSconfig conditions without site context (CLI) cannot use them | Use the literal value or an own setting; ignore the log error outside a site |
| An extension set modifies a foundation object (e.g. `navigation.breadcrumb.dataProcessing.20`) and it is lost | Foundation re-assigns the object (`=<`) after the extension set | Own extension sets depend on `foundation/settings`; third-party sets load before it |
| Saving a record in the backend empties a relation (e.g. key facts of a product) | The form failed to load the options (SQL error from `ORDER BY {#…}` in `foreign_table_where`), the save writes the empty selection; `l10n_mode = exclude` copies it to the translations | Fix the TCA first, then restore the values from `sys_history` (old record) via MCP |
| A copied setting (`settings.x < lib.y`) in `ps14_site/…/Extensions/<Name>.setup.typoscript` is empty | The import files load alphabetically; the source is defined in a later file (e.g. `KistProduct` before `Ps14Menu`/`Ps14Modules`) | Put the copy into the file that defines the source, with a comment |
| Fixed records (uids) show nothing in the translation; category relations are `null` | Strict language fallback: Extbase restricts the query to the translation and drops untranslated relations | `setRespectSysLanguage(false)` for uid lists of the default language (as v12); resolve page/category uids from the raw record instead of the relation |
| Images get a caption (e.g. `[English]`) that live does not show | v14 partials receive the core `FileReference` (with `description`); v12 passed the Extbase reference | Pass the Extbase reference like v12 when the partial renders `file.description` |
| Raw Fluid (`{f:translate(…) -> f:format.json()}`) in a `<script>` block | JS object braces around inline Fluid stop the parser | Build the values with `<f:variable>` and output them with `fo:json.encode` (not escaped, no `f:format.raw`) |
| Link pages (doktype 3) to records open in a new window | v14 `PageLinkBuilder` treats non-page targets as external links (`config.extTarget`) | Known deviation, decide per project |
| Search results in a different order than live after the port of ke_search hooks | v12 `modifyContentFromContentElement` ran once per indexed field (`bodytext`, `subheader`) and appended the item texts each time; the score depends on it | Keep the per-field behaviour; compare result sets **and** order for a list of terms (de/en, several pages) |
| PDFs found only by title, not by their text | `pdftotext`/`catdoc` missing in the web container | DDEV `webimage_extra_packages: [poppler-utils, catdoc]` + `ddev restart`; check the packages on the servers |
| Template paths of the ke_search result list (`tx_kesearch_pi2`) are ignored | The set copies `plugin.tx_kesearch_pi1.view` to pi2 before the project file loads | Set the paths for pi1 and pi2 in `Extensions/KeSearch.setup.typoscript` |
| Search results keep old URLs (`tx_entityproduct_frontend…`) | The index of the dump stores the typolink parameters of v12 | Rebuild the index after the data takeover (`ke_search:indexing`) |
| Remote PHP script stops after the first `exec()` | Script read from STDIN (`php -- … < file`), child consumes STDIN; `STDERR` undefined | Copy the script into a temp file on the server first |

## Common Mistakes

- Analysing the local old database instead of production.
- Running `extension:setup` "just once" on the old database.
- Implementing improvements during the port instead of listing them.
- Changing content via SQL outside the migration: content changes go
  through MCP, data migrations through `ps14-migrate` (reproducible).
- Committing secrets from the old project (`.env`, credentials in TypoScript).
- Testing a wizard only on the already migrated database — renamed tables
  and changed type values hide errors; the proof is a fresh dump.
- Copying a frame, label id or class name from the old markup without
  checking that it is unique on the page (a plugin shown twice, e.g. on the
  page and in the footer).
