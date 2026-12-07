# General Rules
- Ask for confirmation before proceeding with further steps that go beyond my explicit instructions.
- Do not execute any scripts (e.g., DDEV, NPM) unless they are explicitly specified in this file.
- Do not create unnecessary Markdown files. Only create them when explicitly asked to.

# Project Structure
- `ps14-typo3` (this repo) is the main project: Composer/npm setup, DDEV, site config (`config/`), build and lint tooling.
- `packages/ps14_foundation` is the base extension shared by all TYPO3 projects (ViewHelpers, DataProcessors, TCA, TypoScript, Site Sets, base templates). It is **never adapted to a specific project** — project changes belong in `ps14_site`.
- `packages/ps14_site` is the project-specific sitepackage: it overrides templates and configuration of `ps14_foundation` and contains the project's CSS/JS (`Resources/Private/Assets`, built with Vite).
- `ps14_site` is part of this repo. `ps14_foundation` and the other shared packages (`ps14_component`, `ps14_container`, `ps14_menu`) are separate git repositories, installed as tagged releases into `vendor/` and cloned to `packages/` (gitignored) only for development — branch and commit in each repository the change touches.
- `temp/` (gitignored) is the permanent place for backups, templates and intermediate states. Never delete the folder; delete its contents only after confirmation.
- `main` holds the template. Each customer project lives on a long-lived customer branch of this repo (e.g. `kist-escherich`) that takes over changes from `main` via `git merge main`.

# Allowed Commands
`php` and `composer` are not available on the host — always run them through DDEV.
The following commands are explicitly allowed (no confirmation needed):

## DDEV

| Befehl | Beschreibung |
|--------|--------------|
| `ddev describe` | Projekt-/Container-Status und URLs anzeigen |
| `ddev typo3 --version` | Installierte TYPO3-Version ausgeben |
| `ddev typo3 extension:list` | Installierte Extensions auflisten |
| `ddev typo3 extension:setup` | Extension-Setup inkl. DB-Schema anwenden |
| `ddev typo3 cache:*` | Caches leeren/aufwärmen (z. B. `cache:flush`, `cache:warmup`) |
| `ddev typo3 upgrade:*` | Upgrade-Wizards prüfen/ausführen |
| `ddev composer install` | Abhängigkeiten gemäß `composer.lock` installieren |
| `ddev composer show <package>` | Infos zu einem installierten Composer-Paket anzeigen |
| `ddev composer validate` | `composer.json` validieren |
| `ddev exec vendor/bin/phpstan analyse …` | Statische Analyse mit PHPStan |
| `ddev mysql -e "SELECT …"` | Datenbank abfragen (nur lesende Queries) |
| `ddev exec vendor/bin/rector process` | PHP-Migration/Refactoring mit Rector |
| `ddev exec vendor/bin/fractor process` | Non-PHP-Migration (TypoScript/FlexForm/XLIFF) mit Fractor |
| `ddev exec node build/build-iconfont.js` | Icon-Font (woff2 + SCSS) aus den SVGs generieren |
| `ddev vite` | Vite-Dev-Server bzw. Frontend-Build starten |
| `ddev npm run lint:css` | SCSS/CSS mit Stylelint prüfen |
| `ddev npm run lint:css-fix` | SCSS/CSS mit Stylelint prüfen und automatisch fixen |
| `ddev exec npm run lint` | Alle Linter ausführen (Stylelint, ESLint, editorconfig-checker, PHP-CS-Fixer, PHPStan) |
| `ddev exec npm run lint:*` | Einzelne Linter ausführen bzw. automatisch fixen (z. B. `lint:php`, `lint:js-fix`, `lint:fix`) |
| `ddev typo3 crawler:*` | Crawler lokal (`crawler:sync`, `crawler:invalidate`, `crawler:run`, `crawler:report`) |
| `ddev site-audit …` | Referenz/Test crawlen, Screenshots aufnehmen und vergleichen (`tools/site-audit`, inkl. `shoot`/`visual`); Crawl und Screenshots gegen Live nur auf Anweisung |
| `ddev exec npm run test:site-audit` | Tests von `tools/site-audit` (`node:test`) |

## Scripts

| Befehl | Beschreibung |
|--------|--------------|
| `bin/create-system.sh …` | Neues Kundenprojekt aus der Vorlage anlegen (Skill `creating-typo3-projects`), erst nach bestätigter Zusammenfassung der Projektdaten |
| `ddev exec bin/update-system.sh` | Lokal `extension:setup`, `upgrade:run`, `cache:flush`, `cache:warmup` |
| `ddev exec vendor/bin/dep build:artifact <stage>` | Deploy-Artefakt lokal bauen (`temp/deploy/package.tgz`), ohne Server-Zugriff |
| `ddev exec vendor/bin/ps14-migrate` | Datenübernahme aus einem Altprojekt (Paket `ps14/ps14_migration`, nur während einer Migration installiert): Pre-SQL, Schema-Update, Upgrade-Wizards, Post-SQL. Nur lokal auf einem frisch importierten Dump |

Any other script (destructive DB operations, deployments, etc.) still requires
confirmation.

## Deployment
- Run `vendor/bin/dep` tasks that touch a server (`deploy`, `rollback`,
  `deploy:unlock`, `ssh`, …) only on my explicit instruction, naming the
  stage. Production needs a separate confirmation even if staging was
  approved.
- Never change files in `shared/` on a server (`.env`, `additional.php`,
  `.htpasswd`) without asking; never print their secrets.

# GIT

## Branches
- Perform all changes in a dedicated branch: one branch per feature, named `feature/<feature-name>`.
- Never rewrite the branch history (no rebase, no squash on the feature branch) — the individual commits serve as proof of work.

## Staging
- Add new files that are relevant to the project on your own via `git add`.
- Never add temporary files.
- Never commit `.idea/`, `node_modules/`, `.env`, `.env.*.local`, build artifacts or other generated files — these belong in `.gitignore`. The templates `.env.dist` and `.env.ddev` are versioned and must not contain secrets.

## Commits
- Commit individual sections of a plan on your own.
- Before every commit, run `ddev exec npm run lint` and fix all findings (first `lint:fix`, then manually). Ask me before excluding a finding via disable comment or configuration.
- Write commit messages in **English** using the Conventional Commits format (`feat:`, `fix:`, `docs:`, `refactor:`, `chore:`).
- Keep commit messages concise — explain only the purpose of the commit. No line breaks in the description.

## Push & Merge
- **Never** run `git push` — I handle pushing myself.
- **Never** merge into `main` automatically. Merge only on request, via squash (`git merge --squash`), so that each feature results in exactly one commit on `main`.
- Propose the commit message for the squash commit on `main` and ask me for approval.
- After the squash merge, verify the feature branch matches `main` (`git diff --quiet main <branch>`), then delete it immediately (`git branch -D`).

# Content & Pages
- Create and change content and pages (pages, content elements, records, files) exclusively via MCP (`in2mcp`), never via SQL writes or DataHandler/CLI scripts.
- Exception: importing a complete database dump while setting up a project (e.g. via the install script).
- `ddev mysql -e "SELECT …"` stays allowed for read-only checks.
- If the `in2mcp` server is not available in the current project, tell me instead of falling back to another method.
- Use only the local DDEV server (`in2mcp`) by default. MCP servers of staging or production (e.g. `in2mcp-staging`, `in2mcp-prod`) only on my explicit instruction for the specific action.
- Register or remove MCP servers only via `claude mcp add|remove … --scope local`; never edit `~/.claude.json` directly and never print API keys.

# Example Content
- Every new module (content element, container, plugin) gets an example page below "Modules" [29], created via MCP (`in2mcp`).
- One visible page per module (`hidden = 0`), titled like the module.
- Before creating the examples, ask me which variants should be created. Propose a list based on the requirements (e.g. `tx_foundation_variant` values, FlexForm options) and mark your recommendation.
- Create one content element per agreed variant; the header names the variant. Containers and nested modules get realistic child content in every column.
- Verify the examples in the frontend (HTTP 200, expected markup) and note the page/element uids in the status section of the current plan.

# General Coding Guidelines
- Use strict typing in PHP (`declare(strict_types=1);` is mandatory on the first line).
- Follow the PSR-12 (or PER Coding Style) standard.
- Always apply the settings from `.editorconfig` (indentation style/size, line endings, final newline, no trailing whitespace) to every file you create or modify.
- Write code that already complies with the configured linters (PHP-CS-Fixer with `typo3/coding-standards`, PHPStan incl. deprecation rules, ESLint, Stylelint, editorconfig-checker) and check changes with `ddev exec npm run lint` during implementation, not only before committing.
- Exclusively use PHP Attributes (e.g., `#[Inject]`, `#[Validate]`, `#[Route]`). Doctrine annotations are strictly forbidden.
- Prefer "Constructor Injection" for Dependency Injection. The `#[Inject]` attribute should only be used in exceptional cases.
- Utilize modern PHP 8.4+ features (e.g., Readonly Classes/Properties, Enums, Match expressions).
- Strictly avoid any deprecated functions or classes of the TYPO3 v13 and v14 Core API.
- Provide concise answers. Deliver the complete code block without unnecessary explanations unless explicitly requested.

# TYPO3 Specifics

## Extbase & Fluid
- Keep controllers lean. Business logic belongs in Domain Services or Repositories.
- Use modern Fluid syntax. Enable Strict Mode in Fluid wherever possible.
- Do not use deprecated ViewHelpers. Avoid `<f:format.raw>` to prevent XSS vulnerabilities.
- Consistently use Site Handling configuration (`config.yaml`) for routing.

## TCA (Table Configuration Array)
- Write modern, streamlined TCA for TYPO3 v14.
- Use dedicated TCA types (e.g., `type => 'email'`, `type => 'datetime'`, `type => 'color'`, `type => 'file'`) instead of complex `renderType` workarounds.
- Define palettes logically and use `showitem` clearly to keep the backend organized (e.g., Access, Hidden, Start/Stop).
- Place TCA overrides correctly in `Configuration/TCA/Overrides/`.
- When creating Custom Content Elements: Prefer using the TYPO3 Content Blocks API where applicable.

## TypoScript & TSconfig
- File extensions must be `.typoscript` or `.tsconfig` (never use `.ts` or `.txt`).
- Use the new TypoScript syntax (e.g., `@import` for file inclusions, modern assignment operators).
- Prefer Site Handling and Site Settings over maintaining endless TypoScript constants.
- Exclusively use DataProcessors (e.g., `menuProcessor`, `databaseQueryProcessor`) combined with FLUIDTEMPLATE for rendering content elements.

## Database Operations & Events
- Exclusively use the TYPO3 QueryBuilder (Doctrine DBAL) for database queries outside of Extbase repositories. Never use raw, native SQL.
- Use PSR-14 Event Registration via `Services.yaml` or `#[AsEventListener]` instead of legacy hooks.
- Never access global variables like `$_GET` or `$_POST` directly. Always use the PSR-7 Request object instead (`$request->getParsedBody()`, `$request->getQueryParams()`).

# Frontend-Konventionen
Regeln für HTML/Fluid-Markup, SCSS und JavaScript liegen in
`.claude/rules/frontend/` (Einstieg: `html-bem.md`, JavaScript:
`javascript.md`). Sie werden beim Bearbeiten passender Dateien
automatisch geladen; vor dem Erstellen neuer Templates, Komponenten oder Module
zusätzlich die jeweilige Komponenten-Spezifikation unter
`.claude/rules/frontend/components/` lesen.
Regeln für Fluid-Komponenten, Content-Templates, Übersetzungen und
Fremd-Extensions liegen in `.claude/rules/typo3/` (`fluid-components.md`,
`content-templates.md`, `translations.md`, `third-party-extensions.md`, `own-extensions.md`, `content-blocks.md`).

# File and Directory Structure
Ensure strict adherence to the directory structure of a modern TYPO3 extension when generating code:
- `Classes/` (Controller, Domain, EventListener, Service, etc.)
- `Configuration/TCA/` and `Configuration/TCA/Overrides/`
- `Configuration/TypoScript/` and `Configuration/TsConfig/`
- `Configuration/Services.yaml` for Dependency Injection and Event Listeners
- `Resources/Private/Language/` for XLIFF files
- `Resources/Private/Templates/`, `Layouts/`, `Partials/` for Fluid
