# Known pitfalls of project migrations
All pitfalls found so far, grouped by topic. The most important ones are
repeated in `SKILL.md`. Add new ones to the matching group.

## Schema and SQL

| Symptom | Cause | Solution |
|---|---|---|
| Every TYPO3 CLI command fails with `Unknown column 'user_settings'` | `_cli_` login writes `be_users.user_settings` (TYPO3 14.2) before the schema exists | `ps14-migrate` (schema update without login) |
| Values like `container` or element types become `0` | Schema change VARCHAR → INT from TCA (select with numeric items) | Convert in pre SQL (e.g. `container` → `10`) or `MIGRATION_SKIP_COLUMNS`; fix the definition |
| `sys_reaction`: "only one auto column" | Table created by EXT:external_import without `uid` | Generic pre SQL in `ps14_migration` |
| Index error in the first schema pass | Index on a column added in the same pass | Second pass (automatic in `ps14-migrate`) |
| `Illegal mix of collations` in post SQL | New tables (`utf8mb4_unicode_520_ci`) compared with old ones (`utf8mb4_unicode_ci`) | Wizard instead of SQL; no string comparison across tables |
| Pre SQL fails on a repeated run (`Truncated incorrect DECIMAL value`) | The column is already INT after the first run | `WHERE CAST(col AS CHAR) = '…'` |
| `Truncated incorrect DECIMAL value: ''` in a wizard UPDATE | Strict mode: INT column (e.g. inline counter) compared with `''` | Conditions per field type: numbers with `0`, strings with `''` |
| Dry run of the schema update shows only `CREATE TABLE` for renamed tables | Pre SQL has not run yet on the fresh dump | Apply the pre SQL first, then `--dry-run` |

## Wizards and data takeover

| Symptom | Cause | Solution |
|---|---|---|
| A project wizard never ran but is marked done | `upgrade:run` asks `updateNecessary()` of **all** wizards before running the first and marks the others done | Load order (`ps14_site` suggests `ps14/ps14_migration`) **and** `updateNecessary()` must already be true before the package wizard created its data (e.g. count source rows whose target is still missing) |
| Wizard counts higher than expected | Wizards remove all restrictions (deleted/hidden rows included) | Expected; compare with `deleted = 0` |
| Different numbers than in the old local site | Local old instance has an older data state | Always compare against the production dump |
| Wizard copies rows, but the target only has empty records with new uids; a second run skips them (uids taken) | DBAL 4: `Table::getColumns()` returns a list without column names as keys, the intersection with the row is empty | Fixed column list per table; repeat on a fresh dump |
| Fewer migrated elements than in the inventory | Elements of a record whose parent does not exist (orphans) | Expected if the wizard joins the parent; count the inventory with the join |
| A later step needs an old column that no extension defines anymore (e.g. `tt_address.record_type` of contact persons) | Column is in no TCA/SQL and disappears when the schema is cleaned up | Keep it temporarily in `ps14_site` as `passthrough` TCA plus SQL until the step takes it over |
| `sys_refindex` lists old table names | Index of the old project | `referenceindex:update` (step of `ps14-migrate`) |
| `upgrade:run` fails on staging/production with `Unknown column` (e.g. `foreign_uid`, `list_type`) | A migration wizard reads v12 columns; that database has the v14 structure without them, and `upgrade:run` calls `updateNecessary()` of all wizards | `isAvailable()`/`updateNecessary()` check every source column they query, not only the table |
| Scheduler tasks of commands that no longer exist (e.g. `warming:cachewarmup`) after installing the scheduler | The core wizard `schedulerDatabaseStorageMigration` converts every serialized v12 task, also those of extensions that are not installed | Delete or add tasks in the post SQL (runs after the wizards, can use `tasktype`/`parameters`), not by hand — the go-live starts from a fresh dump |
| A scheduler task added by SQL never runs | `nextexecution = 0` means "not scheduled" | Set `nextexecution` (e.g. next 03:30) and write `parameters`/`execution_details` as JSON in the format of a converted task |
| Cache warmup extension of `<old>` (e.g. `warming` with basic auth in `clientOptions`) | v14 template brings `ps14_crawler` (sitemap-based, credentials only in `.env`) | Do not install `warming`; replace its tasks by `crawler:run` (every minute) and `crawler:sync` (nightly) with an upgrade wizard in the project's `ps14_site` (KIST: `CrawlerSchedulerTasksMigration`) — it runs on every deploy via `update-system.sh`, so staging/production need no SQL; it must wait until `schedulerDatabaseStorageMigration` has converted all v12 tasks (no empty `tasktype`). Put basic auth into `shared/.env` (`PS14_CRAWLER_AUTH=user:password`) |
| Scheduler task written by a wizard shows escaped JSON (`"{\"commandIdentifier\"…`) | `parameters`/`execution_details` are json columns; passing an already encoded string encodes it twice | Pass arrays and the types (`Types::JSON`) to `Connection::insert()`; plain SQL inserts take the JSON string |
| `Locale "en_GB.UTF-8" and "en_GB" not found` in `var/log` on every request (only on the server) | The site language `locale` is not installed on the host (Hetzner webhosting: only `de_DE.utf8`, `en_US.utf8`); TYPO3 calls `setlocale()` per request | Check `locale -a` on the server; use an installed locale (KIST: `en-US.UTF-8`). Compare the HTML of all pages of the language before/after (KIST: identical, dates come from translation patterns) |
| `Failed initializing storage [n] "…"` in `var/log` on every request | v12 file storages below `typo3conf/ext/<ext>/` (e.g. XO extension HTML templates) do not exist in Composer mode | Remove unreferenced storages with an upgrade wizard in `ps14_site` (files, metadata, processed files, file mounts; storage `deleted = 1`, KIST: `XoStorageMigration`). Only `var/log` shows it, not `sys_log` — the crawler report (`ps14_crawler` ≥ 14.1) lists both |

## TCA, Extbase and backend

| Symptom | Cause | Solution |
|---|---|---|
| Extbase: `The relation information for property "…" is missing` | Select field with `itemsProcFunc` but no `foreign_table` — Extbase needs it for joins and orderings | Add `foreign_table` plus `itemsProcConfig.filter` (the processor replaces the items) |
| Content Block: `field "…" is missing the required "type"` | `useExistingField` on a field created in another extension's TCA overrides | Add it with `addFieldsToPalette` (see `content-blocks.md`) |
| Editors cannot edit renamed tables or new child tables | `be_groups` still contain the old table and field names | Wizard for `tables_modify`, `tables_select`, `non_exclude_fields`, `explicit_allowdeny` |
| Saving a record in the backend empties a relation (e.g. key facts of a product) | The form failed to load the options (SQL error from `ORDER BY {#…}` in `foreign_table_where`), the save writes the empty selection; `l10n_mode = exclude` copies it to the translations | Fix the TCA first, then restore the values from `sys_history` (old record) via MCP |

## Languages and translations

| Symptom | Cause | Solution |
|---|---|---|
| Translated elements render empty, the default language works | v12 elements of a translation selected the translated record directly (e.g. address 103 instead of 14); Extbase accepted it | Processor resolves the selection via `l10n_parent` to the original, then applies the language overlay |
| Extbase search over a relation finds nothing in the translation | Related records exist only in the default language; the language restriction applies to the join, the strict fallback drops untranslated records | `setRespectSysLanguage(false)` plus a `LanguageAspect` with `OVERLAYS_MIXED` (as v12) |
| A value that belongs to the record (e.g. a postal code regex) is empty in the translation | Language overlay overwrites it with the empty translated field | Read it before the overlay; `l10n_mode = exclude` in the TCA |
| A record is missing from a list or a filter result in the translation, live shows it | Strict language fallback: v14 Extbase evaluates relation constraints (`contains('categories', …)`) on the translated record, v12 on the original; relations without `l10n_mode` were maintained per language and differ | `l10n_mode = exclude` for relations used in constraints, plus a wizard that copies the relations of the original to the translations |
| Fixed records (uids) show nothing in the translation; category relations are `null` | Strict language fallback: Extbase restricts the query to the translation and drops untranslated relations | `setRespectSysLanguage(false)` for uid lists of the default language (as v12); resolve page/category uids from the raw record instead of the relation |

## TypoScript, templates and frontend

| Symptom | Cause | Solution |
|---|---|---|
| HTTP 500 on pages with a CType, `Too few arguments … __construct()` | Data processor with constructor dependencies not `public` in `Services.yaml`. The message names the class that **declares** the constructor — often the parent (`TextImageProcessor extends ModuleProcessor` reports `ModuleProcessor`) | Check every subclass (`grep -rn 'extends .*Processor' Classes/DataProcessing`), make them public in the package, release |
| Menus/elements with template markup instead of the old one | Template package registers its own `templateRootPaths` | Override with a higher key in `ps14_site` |
| An extension set modifies a foundation object (e.g. `navigation.breadcrumb.dataProcessing.20`) and it is lost | Foundation re-assigns the object (`=<`) after the extension set | Own extension sets depend on `foundation/settings`; third-party sets load before it |
| A copied setting (`settings.x < lib.y`) in `ps14_site/…/Extensions/<Name>.setup.typoscript` is empty | The import files load alphabetically; the source is defined in a later file (e.g. `KistProduct` before `Ps14Menu`/`Ps14Modules`) | Put the copy into the file that defines the source, with a comment |
| TypoScript of a site set has no effect (e.g. wrong sort order of news) | `sys_template` of the old project with `clear` flags discards the set TypoScript | Post SQL `0030_disable_sys_template.sql` of `ps14_migration`; the template loads TypoScript only via sets |
| A constant like `{$pageType.ajaxContent}` stays unresolved in a constants file or condition | Site settings are available in setup and conditions, not when assigning constants; page TSconfig conditions without site context (CLI) cannot use them | Use the literal value or an own setting; ignore the log error outside a site |
| `50.97784000` instead of `50.97784` in links or JSON-LD | v12 Extbase models returned floats, raw rows return the DECIMAL string | Cast to float in the processor |
| AJAX plugin answers with the whole content element frame | `pageType.ajaxContent` of `ps14_foundation` renders `tt_content` with `lib.contentElement` | Condition on the page type that replaces `tt_content.<CType>` by a bare `EXTBASEPLUGIN` |
| New CType changes the frame class (`ce-contact-search` → `ce-kistcontact-search`), JS/SCSS no longer match | Frame class is derived from the CType | `tt_content.<CType>.dataProcessing.100.frameTypeClass.override = ce-<old>` |
| File download (e.g. vCard) is embedded in the page | Extbase action response is rendered into the page object | `throw new PropagateResponseException($response, 200)` |
| Links in the RTE break after renaming a link handler | Existing links store the identifier (`t3://record?identifier=txNews`) | Keep the old identifier of the link handler |
| Images get a caption (e.g. `[English]`) that live does not show | v14 partials receive the core `FileReference` (with `description`); v12 passed the Extbase reference | Pass the Extbase reference like v12 when the partial renders `file.description` |
| Raw Fluid (`{f:translate(…) -> f:format.json()}`) in a `<script>` block | JS object braces around inline Fluid stop the parser | Build the values with `<f:variable>` and output them with `fo:json.encode` (not escaped, no `f:format.raw`) |
| Several unrelated JS features fail on one page (slider, lightbox, chart) | An exception in one callback of a shared event (e.g. `xna.on('documentLoaded')`, callbacks run in one `forEach`) stops all following callbacks; e.g. a slider callback that reads `let slider` while `tns()` still runs | Fix the first error in the console; read the instance only after the constructor returned |
| JS fails with `….slice is not a function`, the JSON looks complete | `[...$objectStorage]` keeps the hash keys of the Extbase `ObjectStorage`, `json_encode` writes an object instead of a list | `array_values([...$values])` before building lists |
| Link pages (doktype 3) to records open in a new window | v14 `PageLinkBuilder` treats non-page targets as external links (`config.extTarget`) | Known deviation, decide per project |
| A middleware or processor that should accept "only these parameters" also sees route arguments | The router merges the arguments of route enhancers (e.g. Extbase) into `getQueryParams()` | Check the query string of the request URI instead |
| A page type copy (`pdfGenerate < page`) renders without the changes of later sets | The copy is taken when its TypoScript is parsed; sets loaded after it are missing | Swap the page type in a middleware (before `prepare-tsfe-rendering`) instead of copying `page` |

## Search (ke_search)

Only for projects with ke_search.

| Symptom | Cause | Solution |
|---|---|---|
| Search results in a different order than live after the port of ke_search hooks | v12 `modifyContentFromContentElement` ran once per indexed field (`bodytext`, `subheader`) and appended the item texts each time; the score depends on it | Keep the per-field behaviour; compare result sets **and** order for a list of terms (de/en, several pages) |
| PDFs found only by title, not by their text | `pdftotext`/`catdoc` missing in the web container | DDEV `webimage_extra_packages: [poppler-utils, catdoc]` + `ddev restart`; check the packages on the servers |
| Template paths of the ke_search result list (`tx_kesearch_pi2`) are ignored | The set copies `plugin.tx_kesearch_pi1.view` to pi2 before the project file loads | Set the paths for pi1 and pi2 in `Extensions/KeSearch.setup.typoscript` |
| Search results keep old URLs (`tx_entityproduct_frontend…`) | The index of the dump stores the typolink parameters of v12 | Rebuild the index after the data takeover (`ke_search:indexing`) |

## Environment and operations

| Symptom | Cause | Solution |
|---|---|---|
| MCP fails after `ddev pull` with `Dynamic Client Registration rejected (HTTP 404)` | API key in `be_users` was replaced by the production data; the client falls back to OAuth | New key + register again (step 4) |
| `settings.php` suddenly contains local values (e.g. in2mcp `mcpServer = 1`) | When TYPO3 writes extension configuration (e.g. after installing an extension), it stores the effective values, including those from `additional.php` | Check the diff of `settings.php` before every commit; environment values only in `additional.php` |
| All pages time out, `phpstatus` shows 8 running requests, access log full of `GET /de/sitemap.xml` (user agent `TYPO3`) | A set (e.g. `typo3/seo-sitemap`, pulled in by `georgringer/news-sitemap`) adds a `PageTypeSuffix` `sitemap.xml`; a static route of type `uri` to `t3://page?type=1533906435` then requests itself | Remove the static routes; free the workers with `ddev exec "pkill -f 'php-fpm: pool www'"` |
| Remote PHP script stops after the first `exec()` | Script read from STDIN (`php -- … < file`), child consumes STDIN; `STDERR` undefined | Copy the script into a temp file on the server first |
| A `while read` loop around `ddev typo3 …` handles only the first line | The command reads STDIN and consumes the rest of the list | Call it with `< /dev/null` |
| The deploy build fails in a clean checkout (`ENOENT` when writing a generated file) | The target directory only contains gitignored generated files, so `git archive` does not create it | Add a `.gitkeep` to the directory |
| An external service (e.g. a capture or PDF service) cannot open the staging site behind Basic Auth | Credentials in the URL end up in logs and messages, and browsers drop them for subresources | Send an `Authorization` header (option of the service, e.g. CloudConvert `headers`), only to the own host; keep the credentials in an own `.env` variable |
