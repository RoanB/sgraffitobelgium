# AGENTS.md

Project-specific instructions for this repository. The global instructions in
`~/.config/opencode/AGENTS.md` still apply; this file adds the conventions
already used in the Sgraffito Belgium codebase.

## Project

Sgraffito Belgium is a PHP 8 application on the Tigron Skeleton framework. It
has a public read-only front (`/`), an IIIF application (`/iiif`) and a
private admin application (`/admin`). Data lives in MySQL/MariaDB through
Skeleton models and versioned migrations.

Useful entry points:

- `README.md`: feature overview, routes, layout, assets and checks.
- `docs/public-front.md`, `docs/iiif-app.md`,
  `docs/admin-galleries-visibility-search.md`: behaviour details.
- `DEPLOY.md`: shared-hosting deployment procedure.
- `app/{front,admin,iiif}/`: applications, each with its own `config/`,
  `module/`, `template/` (or `media/`) and `event/`.
- `lib/model/`: Skeleton object models.
- `lib/base/`: shared helpers such as `Public_View`, `Validation`, `Csrf`,
  `List_Filter` and the IIIF classes.
- `migration/`: numbered migrations and their assets.
- `tests/`: PHPUnit 11 unit tests.
- `po/`: Dutch, English and French translations.

## Communication

- Reply in English unless the user explicitly asks for Dutch.
- Be direct, explain the underlying idea and say when a change only patches a
  symptom instead of the root cause.
- No em dashes or en dashes as sentence punctuation. Use a full stop.
- Use concrete paths when describing changes.

## Coding style

The codebase follows these conventions even where they differ from generic
PHP recommendations:

- Indent with tabs in PHP, JavaScript, Twig and CSS.
- `snake_case` for variables, functions and methods. Class names are either
  namespaced `StudlyCase` (new application modules) or legacy global
  `Class_Name` with underscores (`Public_View`, `List_Filter`). Follow the
  surrounding file and match existing model and helper names.
- Always use braces for `if`, `for`, `foreach` and `while`, even for a single
  statement. No inline control structures.
- No useless `else` after `return`, `throw`, `continue` or `break`.
- No empty `catch` blocks. When an exception is intentionally ignored, say why
  in a short comment.
- Use `===` and `!==`, never `==` and `!=`, unless there is a documented
  reason. Cast request input explicitly before using it.
- Early returns and guard clauses over deep nesting.
- Keep SQL parameterised with `?` placeholders. Never interpolate request
  input into a query; validate fixed values and cast ids in the module.
- Add doc blocks on classes, properties and methods in the existing style
  (`@access`, `@param`, `@return`, `@var`). Comments explain why, not what the
  line already says.
- Newer tests and migrations use `declare(strict_types=1);`; keep it in new
  test files and migrations. Strict types in application modules is optional
  and should match the file.
- Prefer single quotes for strings without interpolation. Double quotes are
  fine in SQL strings when they improve readability.
- Use `[]` short array syntax.

JavaScript conventions:

- Plain ES5-style JavaScript with `var`, `function` declarations and
  `'use strict';` inside an IIFE, as in `app/front/media/javascript/map.js`
  and `app/front/media/javascript/base.js`.
- `snake_case` for variables and functions, not camelCase.
- Keep the files small and dependency-light; they are loaded directly, not
  bundled. Check them with `node --check`.
- Bump the asset version query string in the layout template when a CSS or JS
  file changes in a way browsers must pick up immediately.

Twig conventions:

- Templates extend the relevant layout and use the existing translation and
  URL helper patterns.
- Prefer passing computed, already translated values from the module or a
  model/helper method over long Twig expressions.
- Only public templates use `Public_View`; admin templates can use model
  methods directly.

## Public data rules

Visibility is a first-class rule, not a template detail. Every public
sgraffito, building and actor output must go through `Public_View` for
translated text, names, addresses, picture URLs and visibility flags. A hidden
building address must not leak through display names, navigation links, the
map or JSON endpoints. Put shared rules in `lib/base/Public/` or
`lib/base/Public_View.php`, not in individual templates.

IIIF endpoints must apply the same visibility and language rules as the public
front. See `docs/iiif-app.md` and `docs/public-front.md` before changing
either.

Translations: interface strings live in `po/`; object text fields use
`text_<language>_<label>` with the fallback order handled by `Public_View`.
Update all three languages when adding an interface string.

## Framework and modules

- Controllers extend `Skeleton\Application\Web\Module` in namespace
  `App\<App>\Module`, for example `App\Front\Module`.
- Routes live in `app/<app>/config/routes.php`.
- Application event hooks live in `app/<app>/event/`.
- Models live in `lib/model/` and use Skeleton object traits, for example
  `\Skeleton\Object\Model`, `Get`, `Save`, `Delete` and
  `\Skeleton\Pager\Page`.
- Shared helpers live in `lib/base/` and are loaded through the Skeleton
  bootstrap. Do not add loose files to the project root.
- When changing a shared helper or model method, check every caller,
  especially across front, admin and IIIF.

## Migrations

- New migrations go in `migration/` as `YYYYMMDD_HHMMSS_description.php` with
  class `Migration_YYYYMMDD_HHMMSS_Description`.
- Every migration has both `up()` and `down()` and should be safe to inspect
  and rerun where the existing code makes that possible (check column or
  table existence before altering).
- Migration assets go in `migration/assets/`.
- Run `php util/bin/skeleton migrate:status` and
  `php util/bin/skeleton migrate:up`. Never edit an applied migration; add a
  new one.

## Security

- CSRF is enforced in `app/admin/event/Module.php` on POST requests, and the
  token is injected server-side by `app/admin/event/Rewrite.php`. AJAX and
  Dropzone requests send it as an `X-Csrf-Token` header. Keep that mechanism
  working when adding forms or endpoints.
- Escape everything rendered into Twig; do not mark user or database content
  as raw HTML unless it was already sanitised and the existing code does so.
- Never commit `config/environment.php`, credentials, or the git-ignored
  `app/front/media/doc/robots.txt`.
- `store/` and `tmp/` are runtime directories. Do not commit them.

## Verification

Run the relevant checks before finishing:

```sh
php lib/external/packages/bin/phpunit
php util/bin/lint-templates
php -l path/to/changed.php
node --check app/front/media/javascript/<file>.js
```

After template changes, clear the compiled Twig cache:

```sh
rm -rf tmp/twig/*
```

Existing tests cover helpers that do not need a database. Database-backed
integration tests are not in place yet; verify model, migration and admin
changes manually or with targeted PHP scripts, and say what was not verified.

## Deployment

Production runs on shared hosting over SFTP at `ssh.ethera.be` under
`/web/roanbuysse/buysse.io/sgraffitobelgium`, served as
`sgraffitobelgium.buysse.io`. Follow `DEPLOY.md`: sync `app/`, `lib/base/`,
`lib/model/`, `migration/`, `config/`, `composer.json`, `composer.lock`,
`util/bin/` and `phpunit.xml`, never `tmp/` or `store/`. Run pending
migrations and clear `tmp/twig/*` after deployment.

## Dependencies

Prefer open source solutions first. Composer installs packages into
`lib/external/packages` (see `vendor-dir` in `composer.json`); frontend
packages come through asset-packagist. When changing `composer.json` or
`composer.lock`, run `composer install` and include the resulting asset
changes where deployment expects them.

## Knowledge base

Follow the global knowledge-base rules. Before storing anything in Chroma,
distil it into a short, labelled note in the right topic. Never store
credentials or transient tool output.
