# Deployment

This project runs on shared hosting at `ssh.ethera.be` under
`/web/roanbuysse/buysse.io/sgraffitobelgium`, served as
`sgraffitobelgium.buysse.io`.

## First-time setup on a new machine

1. `composer install` (packages land in `lib/external/packages`, see
   `vendor-dir` in `composer.json`). The `composer.lock` file pins the versions.
2. Copy `config/environment.php.dist` to `config/environment.php` and fill in
   the database credentials and environment settings. This file is git-ignored
   because it contains credentials. It must never be committed; its current
   values are only distributed outside git.
3. Run pending migrations (see below).
4. Create the first admin user with `php util/bin/user <email> <password> admin`
   (see below).

## Deploying an update

1. Pull the latest code in the working copy and upload the changed files with
   the same SFTP/rsync procedure used so far (the `.ftpquota` file indicates
   the FTP client in use). Files to sync: `app/`, `lib/base/`, `lib/model/`,
   `migration/`, `config/`, `composer.json`, `composer.lock`, `util/bin/`,
   `phpunit.xml`.
   Never sync `tmp/` or `store/`; they are live data and caches.
2. If `composer.json` or `composer.lock` changed, run `composer install` on the
   server (or locally and sync `lib/external/packages/`).
3. Run pending migrations.
4. Clear the Twig cache: `rm -rf tmp/twig/*`. Stale compiled templates cause
   errors after template changes.

## Migrations

Migrations are plain PHP classes in `migration/`. Run them with the Skeleton
console:

```
php util/bin/skeleton
```

and use the migrate command it exposes. Migrations run in filename order and
are tracked in the database. New environments need all migrations from the
start; existing environments only need the new ones.

## Users

The init migration historically created a user with a fixed password
(`fe.buysse@outlook.be` / `test123`). That user must not survive on
production: run `php util/bin/user fe.buysse@outlook.be <strong password>`
immediately after the first deployment to reset its password.

`php util/bin/user <email> <password> [admin]` creates a user, or updates the
password (and optionally promotes to admin) when the e-mail address already
exists.

## Password recovery e-mail

Password recovery sends mail with the PHP `mail()` function using the sender
`no-reply@sgraffitobelgium.be`. Verify that the shared hosting mail server
sends mail for that sender (check the hosting control panel SPF/DKIM setup).
The reset link is valid for two hours and can only be used once.

## Testing

Unit tests live in `tests/` and run with PHPUnit 11:

```
composer install            # installs phpunit into lib/external/packages
vendor/bin/phpunit          # or: php lib/external/packages/bin/phpunit
```

On machines without composer, a standalone phar works as well:
`php /path/to/phpunit.phar tests`.

Database-backed integration tests (migrations, model CRUD) are not in place
yet; the current suite covers the Validation, Csrf and List_Filter helpers,
which do not need a database.

## Frontend assets

`composer.json` pulls frontend packages through asset-packagist. After
changing the package list, run `composer install` and deploy
`lib/external/packages/` along with the code, otherwise the referenced assets
return 404:

- `npm-asset/select2` provides the enhanced filter dropdowns. The templates
  reference `/select2/dist/css/select2.min.css` and
  `/select2/dist/js/select2.min.js`; if the package is missing the selects
  gracefully fall back to native dropdowns.
- `base.js` is referenced with a version query string
  (`/base.js?v=20261223`). When base.js changes in a way browsers must pick
  up immediately, bump that version string in
  `app/admin/template/_default/layout.base.twig` so cached copies are
  refreshed.

## Form security

CSRF protection is enforced in `app/admin/event/Module.php` on every POST.
The token is injected server-side into every rendered form by
`app/admin/event/Rewrite.php` (a hidden `csrf_token` field after each
`<form>` tag), so it does not depend on JavaScript. AJAX requests and
Dropzone uploads send the same token as an `X-Csrf-Token` header. The
framework's replay guard is disabled by default in Skeleton web applications
(`Skeleton\Application\Web::load_config`), so form resubmits are never
silently swallowed.

## Security checklist for production

- `config/environment.php`: set `environment` to `production` and `debug` to
  `false` so errors are not displayed to visitors.
- HTTPS must be enforced on the host (the password reset links assume https).
- `store/file/` and `tmp/` must not be web-readable through anything other
  than the application (the `.htaccess` routes all requests through the
  framework; keep it intact).
