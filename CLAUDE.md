# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## What this is

A plain PHP + MySQL website + CMS for a Dutch Scouting group (Scouting Voerendaal). No framework, no
build step, no package manager — just `.php` files served directly by Apache, designed to run on
ordinary shared hosting. All copy, docs, comments, and UI strings are in Dutch.

## Deployment target: old-school shared hosting

Production runs on a traditional shared hosting plan (PHP + MySQL via a control panel like
DirectAdmin/cPanel/Plesk, files uploaded over FTP/SFTP — see `INSTALL.md`). Docker is **only** for local
development (see below) and is never deployed. This constrains every implementation choice:

- No shell access, no Composer/npm, no build step, no queue/cron workers, no Redis/object cache — assume
  none of that is available. Anything the app needs must work as plain PHP files plus MySQL, executed
  per-request under standard Apache + `mod_php`/PHP-FPM.
- No control over the PHP version beyond what the host offers (assume PHP 7.4+ per `INSTALL.md`; the
  Docker image uses 8.2 but don't rely on syntax/features newer than what shared hosts commonly run).
- No CLI on the server — there's no `php artisan`-style tooling. Schema/data changes ship as plain PHP +
  SQL that runs per-request instead: a fresh install gets the full schema from `sql/install.sql` (via the
  `install.php` wizard); an existing install gets incrementally upgraded by numbered migration files in
  `sql/migrations/`, run automatically by **Beheerpaneel → Updates** (see `includes/updater.php`). **Any
  schema change needs both**: update `sql/install.sql` (so fresh installs get it) *and* add a new
  `sql/migrations/000X_*.sql`/`.php` file (so existing installs get upgraded) — the two must produce the
  same end state.
- Behavior differences between hosts must be handled defensively (e.g. don't assume specific PHP
  extensions beyond `pdo_mysql`, don't assume `.htaccess`/`mod_rewrite` semantics beyond what's already
  used, don't assume writable paths outside `assets/uploads/`).
- Deployment is "upload the files" — there's no atomic release/rollback, so avoid changes that require a
  specific multi-file update order to avoid breaking a half-deployed site.

## Running locally

There is no local PHP toolchain expected (no composer.json/package.json). Docker is a dev-only
convenience that approximates the shared-hosting environment (PHP + Apache + MySQL) — it is not how the
site is deployed:

```bash
docker compose up -d --build      # build + start web (PHP 8.2 + Apache), MySQL 8, phpMyAdmin
docker compose down               # stop, keep DB volume
docker compose down -v            # stop and wipe DB volume (full reset)
```

- Website: http://localhost:8080/
- Admin panel: http://localhost:8080/admin/
- First run: visit http://localhost:8080/install.php to create the first admin account (blocks itself once an `admin_users` row exists)
- phpMyAdmin: http://localhost:8081/ (server `db`, user/pass `root`/`root`)

The project directory is bind-mounted into the container, so PHP/CSS/JS edits are reflected immediately —
no rebuild needed unless `Dockerfile` itself changes. `sql/install.sql` is auto-imported only the first
time the `db_data` volume is created.

## Tests

A small dependency-free runner (`tests/run.php` + `tests/lib.php`, no Composer/PHPUnit, PHP 7.4+). Each
`tests/<suite>/*_test.php` file runs in its own PHP process (fresh constants, static caches, session),
registers tests with `test('…', fn)` and uses `assert_*()`/`skip()`; PHP warnings/deprecations fail a test.

```bash
docker compose exec -e XDEBUG_MODE=off web php tests/run.php              # all suites
docker compose exec -e XDEBUG_MODE=off web php tests/run.php unit db --filter=slug
```

- `unit` — pure PHP, plus repo-rule checks (`repository_test.php`): `php -l` on every file, no inline
  scripts/handlers, no bare `session_start()`, every blocked dir has the canonical `.htaccess` and is in
  `CHECK_HTACCESS_FILES`, `.htaccess` ↔ nginx snippet in `INSTALL.md` in sync, every top-level dir in
  `PAGE_RESERVED_SLUGS`, `handle_upload()` extensions ⊆ the uploads allowlist, migration naming.
- `db` — against a separate database (`TEST_DB_*`, default `scouting_test`, name **must** end in
  `_test`; dropped and re-imported from `sql/install.sql` per file). Constants like `DB_*`/`BACKUP_DIR`
  are defined by `test_bootstrap()` before `config.php`, so tests never touch the real DB or back-ups.
- `http` — against a running site (`TEST_BASE_URL`, set to `http://localhost` in the Docker web
  container): blocked paths, headers/CSP, uploads not executing, install → login → every admin screen →
  page CRUD → logout. Admin tests need `TEST_ADMIN_USER/PASS`, or `TEST_INSTALL_ADMIN=1` on a fresh DB.
- `TEST_STRICT=1` (CI) turns skipped tests/suites into failures.

CI: `.github/workflows/tests.yml` — unit + db on PHP 7.4–8.5 × MySQL 8.0 (+ MySQL 5.7, MariaDB 10.6/11.4),
and all suites inside the Docker stack. `tests/` is `export-ignore`d (`.gitattributes`) so it's not in
release zipballs, and blocked via `tests/.htaccess` + the root rewrite rule. When adding a feature, add
tests in the matching suite; when adding a sensitive dir/file, the repo checks will tell you which lists
to extend.

## Configuration

Configuration is split across two files so that an automated update (see **Updates** below) never
clobbers site-specific secrets:
- `config.php` — tracked in git, safe to overwrite on every update. Only defines fallback constants
  (environment variables for Docker, or placeholders for shared hosting) using `if (!defined(...))`
  guards, and requires `config.local.php` first if it exists.
- `config.local.php` — **not** in git, never touched by an update, created by the site owner from
  `config.local.php.example`. Holds the real DB credentials, `BACKUP_CRON_KEY`, and (optionally)
  `GITHUB_REPO` for a fork. Docker doesn't need this file — it gets its DB credentials from
  `docker-compose.yml` environment variables instead.
- Sites installed before this split existed (real credentials hardcoded directly in `config.php`) get
  auto-migrated the first time an update runs: `ensure_config_local_migrated()` in `includes/updater.php`
  writes those already-active values into a fresh `config.local.php` *before* `config.php` gets
  overwritten.

`APP_DEBUG` (env `APP_DEBUG=1`) toggles PHP error display — on in Docker, off by default in production.
`GITHUB_REPO` (`owner/repo`) is the repository **Beheerpaneel → Updates** checks/downloads releases from.
`BACKUP_DIR` (optional override in `config.local.php`) is where back-ups go — see **Back-ups**.

## Architecture

**Public front controllers plus the admin panel, no router/framework:**
- `index.php` — the public one-page site. Pulls all content from the DB via helper functions and renders
  a single long HTML page (hero → lidworden → contact).
- `programma.php` — eigen programmapagina op `/programma`, met alle actieve speltakken
  als secties (`#sk-<slug>`) en sprongnavigatie bovenaan. `includes/programma_list.php` bevat
  de lijst en feedmarkup voor deze pagina; `programma_url()` bouwt links. De headerdropdown `programme`
  verwijst vanaf elke pagina naar deze ankers. Migratie 0011 zet bestaande programmakoppelingen
  om zonder labels, zichtbaarheid, dropdowns of volgorde te veranderen.
- `verhuur.php` — vaste pagina op `/verhuur` met kruimelpad, SEO, galerij en locatie.
  `includes/verhuur.php` bevat de URL-, publicatie-, afbeeldings- en kaarthelpers.
  `main.js` stuurt oude Home-ankers voor Verhuur naar de vaste pagina, ook in een submap.
  Een uitgeschakelde pagina geeft 404 en verdwijnt uit de sitemap en footer.
- `pagina.php` — standalone informational pages (e.g. member info) that don't belong on the one-pager,
  looked up by `?slug=` against the `pages` table (see **Data model**). Public URLs are `/<slug>` via a
  `mod_rewrite` rule in the root `.htaccess` (old `pagina.php?slug=` links get a 301); build links with
  `page_url()`, and slugs matching a real top-level directory are refused (`PAGE_RESERVED_SLUGS`). Both public front controllers
  share `<head>`/header-nav/footer chrome via `includes/site_layout_top.php` /
  `includes/site_layout_bottom.php` (the public-page analog of the admin's `layout_top.php`
  /`layout_bottom.php`); `index.php` sets `$isHome = true` before including the top layout so nav anchors
  render as same-page `#fragment` links instead of `index.php#fragment`, and so the homepage-only JSON-LD
  schema block renders. The shared top layout renders the central navigation from `header_menu_items`
  (managed exclusively in Inhoud → Menu).
- `speltakken.php` (overview, `/speltakken`) and `speltak.php` (one speltak, `/speltakken/<slug>`,
  404 for unknown/inactive) — rewrite rules in the root `.htaccess` placed *before* the pages rule
  (`speltakken` is in `PAGE_RESERVED_SLUGS`; old `speltak.php?slug=`/`speltakken.php` URLs 301). Build
  links with `speltakken_url()`/`speltak_url()`. Because their URLs sit one "directory" deep, they set
  `$useBaseHref = true` so the top layout emits `<base href>` (derived from `SCRIPT_NAME`, not
  `site_url`) and every relative link (assets, uploads, `api/opkomsten.php`, `programma`) keeps
  working — any new nested public URL needs the same. Both render visible breadcrumbs via
  `breadcrumbs_html()` plus matching `breadcrumb_json_ld()` (the speltak page also `speltak_json_ld()`:
  an `Organization` whose `parentOrganization` points at the homepage NGO via the shared
  `organization_json_ld_id()`, with `PeopleAudience` ages parsed by `speltak_age_range()`), set `$activeNav`/`$gaPage`, and are listed
  in `sitemap.php`. The speltak page shows logo, leeftijd/dag_tijd/leiding, the CKEditor `inhoud`, and
  the programme (same `.prog-list[data-feed-slug]` markup as the programme page, else `toelichting`).
- `404.php` — the shared "niet gevonden" page (404 status, big "Terug naar Home" button, always
  `$useBaseHref`). Reached via a catch-all rewrite (last rule; skips existing files/dirs and `assets/`),
  and `pagina.php`/`speltak.php` `require` it + `exit` for unknown/inactive slugs (optional
  `$notFoundTitle`).
- `admin/*.php` — one PHP file per admin screen (`speltakken.php` list + `speltak_form.php` create/edit,
  same pattern for `documents`, `accounts`, `settings`, `uploads`,
  `backups`, `updates`, `controle`, `paginas`/`pagina_form`). Every admin page requires `admin/includes/auth.php` and
  calls `require_login()` first.

**Frontendbasis**: Bootstrap 5.3.8 is loaded centrally via the jsDelivr CDN by both shared public and
authenticated-admin layouts. Its bundled JavaScript includes Popper. Use its components and utilities as
the basis for new UI work. Existing custom styling is intentionally not being refactored merely to use
Bootstrap. Font Awesome 6.5.2 is loaded centrally via the cdnjs CDN (non-render-blocking, via
`font_awesome_head()` + `assets/js/async-css.js`) and is the default icon source. Do
not use emoji as ordinary UI icons or add local icon files. Use `fa_icon()` from `includes/functions.php`
for the fixed, decorative admin-navigation icons; it maps known internal names to Font Awesome classes.

**Shared includes** (`includes/`, loaded via `require_once`, not web-accessible — blocked by `.htaccess`):
- `includes/db.php` — `db(): PDO` returns a lazily-created, memoized PDO singleton (prepared statements,
  exceptions on error, no emulated prepares).
- `includes/functions.php` — everything else: the `e()` HTML-escape helper, the settings key/value store
  (`get_setting()`/`set_setting()`, request-scoped statically cached), speltakken/documents/info_cards
  data access, `handle_upload()` for safe file uploads, CSRF helpers, and flash-message helpers.
  `admin/includes/auth.php` additionally requires this file. Also requires `includes/version.php`
  (defines `APP_VERSION`, bumped per release). Link our own CSS/JS via `asset_url()`, which appends
  `?v=APP_VERSION` so browsers fetch fresh files after every update (cachebusting).
- `includes/backup.php` / `includes/updater.php` — back-up creation and the update mechanism (see
  **Back-ups** and **Updates** below).

**Data model** (`sql/install.sql`, MySQL/MariaDB, InnoDB/utf8mb4):
- `settings` — a single flat key/value table driving nearly every string on the public site (hero text,
  contact info, verhuur terms, footer, social links, feature cards, etc). This is the CMS's core: adding
  a new piece of editable copy means adding a new settings key, not a new table/column.
- `speltakken` — scouting sections/groups (name, color, age range, schedule, leader, optional external
  JSON "opkomsten" feed URL (Scoutdash), `logo` upload, `inhoud` HTML for its own page (CKEditor),
  optional `meta_omschrijving` (else `speltak_meta_description()` builds one), active flag, sort order,
  `bijgewerkt` for the sitemap). The slug follows the name (`unique_speltak_slug()`) and is also the
  public URL and the opkomsten-cache key. Public programme page renders one block per
  active speltak; if `feed_url` is set the block is populated client-side via AJAX against our own
  `api/opkomsten.php` (see below), otherwise it falls back to the static `toelichting` HTML field.
- `verhuur_fotos` — centrale uploadbestandsnaam met alt-tekst, optioneel onderschrift,
  volgorde, publicatiestatus en tijdstempels. `find_upload_usage()` beschermt alle gekoppelde
  bestanden, ook verborgen foto’s en foto’s van een uitgeschakelde pagina. De hoofdfoto
  en documentlinks blijven gedekt door de bestaande controle op instellingen.
  Sorteren via `move_content_record()`. Verwijderen uit de galerij verwijdert de rij.
- `documents` — uploaded PDFs (registration forms etc.), referenced by filename in `UPLOAD_DIR`.
- `info_cards` — the "Doe mee!" cards (title/text/image/optional linked document), grouped by `sectie`,
  manually orderable.
- `pages` — standalone informational pages rendered by `pagina.php` (title, unique `slug`, `inhoud`
  HTML, optional meta description, legacy `in_menu`, `actief` flag, sort order). `inhoud` is authored via the
  same CKEditor as other rich-text fields, extended with image upload and YouTube/media embedding (see
  **Rich-text editing** below).
- `admin_logins` — login history: one row per successful admin login (user id + username, IP,
  user agent, time), written by `admin_record_login()` in `admin/login.php` and shown (paged, plus last
  login per account) on `admin/accounts.php`. Like `login_attempts`, rows older than
  `ADMIN_LOGIN_RETENTION_MONTHS` (2) are purged by the daily cleanup job (`purge_old_admin_logins()`,
  see **Scheduled jobs**). These helpers swallow a missing table so logging in still works before
  migration 0003 has run.
- `audit_log` — audit trail of admin actions (who/what/when/IP), shown in **Beheerpaneel → Logs**
  (`admin/logs.php`, tabbed so other logs can be added later). Written via `audit_log($actie, $entiteit,
  $id, $omschrijving[, $actor])` in `includes/functions.php`; it swallows a missing table (migration 0008)
  and the actor defaults to the session user (`systeem` for cron). **Every new admin action that changes
  data (or downloads a back-up) must call `audit_log()`** right after the successful write; never put
  passwords or setting values in the description. Rows older than `AUDIT_LOG_RETENTION_MONTHS` (default 12, overridable in `config.local.php`) are
  purged by the daily cleanup job (see **Scheduled jobs**).
- `admin_users` — CMS login accounts (`password_hash`), created via `install.php` (self-disables after
  first admin exists) or `admin/accounts.php`.
- `schema_migrations` — bookkeeping for the update mechanism: one row per applied filename from
  `sql/migrations/`, so each migration runs exactly once (see **Updates** below).

**Admin CRUD pattern** — every entity list/form pair follows the same shape: GET loads existing row (or
defaults for "new"), POST checks `csrf_verify()`, validates/normalizes `$_POST`, writes via a prepared
statement, **records the action in the audit log with `audit_log()`** (see `audit_log` under **Data model**),
sets a flash message with `flash_set()`, then redirects (POST/redirect/GET). Forms render
inline in the same file below the logic, wrapped by `admin/includes/layout_top.php` /`layout_bottom.php`.
Every admin action that changes data must be logged this way — create/update/delete, reorder/toggle,
uploads, settings, back-up create/delete/download, updates/migrations — including new ones, and also
endpoints without a flash message (e.g. `admin/upload_image.php`). Fetch the name/title *before* a delete so
the description is readable, and never log passwords or setting values.

**Content trust model**: most `settings`/`info_cards`/`speltakken` text fields are stored and echoed as
raw HTML (commented inline as `/* HTML toegestaan */`) since they're only editable by trusted logged-in
admins — this is intentional, not an oversight. Only user-facing dynamic values (URLs, filenames, ids)
go through `e()`.

**File uploads** (`handle_upload()` in `includes/functions.php`): extension allowlist per call site, file
renamed to a random hex name (prevents overwrite/collision and hides original filename), stored under
`assets/uploads/` (`UPLOAD_DIR`/`UPLOAD_URL` from `config.php`). That directory is configured to never
execute scripts, so an uploaded file can't become a code-execution vector even if the extension check is
somehow bypassed.

**Rich-text editing** (`assets/js/admin.js`, CKEditor 5 **super-build** + Dutch translation loaded from
CDN in `admin/includes/layout_bottom.php`, exposed as `CKEDITOR.ClassicEditor`): every
`<textarea class="rich-text">` in the admin panel becomes a CKEditor instance with every open-source
feature enabled (fonts/colours, alignment, highlight, tables with properties, image resize/styles/captions,
code blocks, to-do lists, find & replace, source editing, HTML embed, word count, …). The super-build also
contains premium plugins that error without a licence — they must stay in `EDITOR_REMOVE_PLUGINS`.
General HTML Support allows all markup except `<script>` and `on*` attributes. Output that relies on CSS
classes (CKEditor's `image-style-*`, `marker-*`, `figure.table`, `todo-list`, and our own `cms-*` styles
from `style.definitions`) is styled globally in `assets/css/style.css`; the `cms-*` styles are mirrored as
`.ck-content` rules in `assets/css/admin.css` — keep those three places in sync when adding a style. Pasted/uploaded images go through a custom `FileRepository` upload adapter
(`CkeditorUploadAdapter`) that posts to `admin/upload_image.php` (session-auth + CSRF header check, then
`handle_upload()` with the same image-extension allowlist as elsewhere) and gets back an **absolute**
URL built from `site_url` — a relative path would resolve differently when previewed live under `/admin/`
versus when the same stored HTML is later rendered from the project root (`index.php`/`pagina.php`), so
the adapter always returns a fully-qualified URL to avoid that mismatch. `mediaEmbed.previewsInData` is
enabled so pasting a YouTube URL bakes the actual responsive iframe markup into the saved HTML, instead of
a semantic placeholder that would only render correctly inside CKEditor itself.

**Security surface**: `includes/`, `admin/includes/`, `sql/`, `tools/`, `backups/`, `docker/` and `tests/` are
blocked from direct HTTP access via per-directory `.htaccess`. Admin passwords must satisfy
`password_policy_error()` in `includes/functions.php` (12+ chars, 2+ digits, 2+ non-alphanumeric) — use
it wherever a password is set.

**`.htaccess` rules** — they must protect on as many shared hosts as possible *and never cause a 500*:
- Directory denies use the canonical dual block (`<IfModule mod_authz_core.c> Require all denied` +
  `<IfModule !mod_authz_core.c> Order/Deny`), so they work on Apache 2.2, 2.4 with or without
  `mod_access_compat`, and LiteSpeed. Never use bare `Order/Deny` (500 on 2.4 without access_compat).
- Every module-dependent directive (`Header`, `Rewrite*`, `RedirectMatch`, `RemoveHandler`, `php_flag`,
  `DirectoryIndex`) sits inside `<IfModule>` — `php_flag` outside `<IfModule mod_php*.c>` 500s under
  PHP-FPM. Assumed minimum `AllowOverride`: `AuthConfig FileInfo Indexes Limit Options` (restricted
  `Options=` list is enough); don't add directives that need more (e.g. `Options -ExecCGI` was dropped).
- A **new sensitive directory** needs both its own `.htaccess` with the canonical block *and* an entry in
  the `^(includes|admin/includes|sql|backups|tools|docker|tests)` rewrite rule in the root `.htaccess` (the
  rewrite rule is the only protection on OpenLiteSpeed). New dev/config file types go in the root
  `FilesMatch`, and in the nginx snippet in `INSTALL.md` (**Hostingvereisten en nginx**) — keep the two
  in sync.
- `assets/uploads/.htaccess` is an **allowlist** (only `^[^.]+\.(jpe?g|png|gif|webp|pdf)$` is served),
  plus PHP engine off / handler removal / sandbox CSP as further layers. Adding an upload type means
  extending that allowlist as well as the `handle_upload()` call site.
- Security headers (`nosniff`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`, conditional
  short HSTS) come from the root `.htaccess`; the **CSP comes from PHP** (see below) — don't add a second
  CSP in `.htaccess`, two policies combine restrictively.

**Admin sessions**: always start sessions with `start_secure_session()` (`includes/functions.php`), never
a bare `session_start()` — it sets the `sv_session` cookie name, HttpOnly, SameSite=Lax, Secure on HTTPS
(incl. `X-Forwarded-Proto`), strict mode and `gc_maxlifetime`. Loading `admin/includes/auth.php` runs
`admin_session_check_expired()`: 2 h idle (`ADMIN_SESSION_IDLE_TIMEOUT`), 12 h absolute
(`ADMIN_SESSION_MAX_LIFETIME`), and a password fingerprint compared against the DB, so changing/resetting
a password logs out that account's other sessions. Anything that logs a user in or changes their
password must go through `admin_session_login($user)`, or that session is treated as expired. Logout is
POST + CSRF only (`admin/logout.php`); any new logout link must be a form. Dotfiles in `assets/uploads/`
are never listed, deletable, or accepted as upload names (protects its `.htaccess`).

**Admin login geoblocking** (`includes/geoip.php`): `admin/login.php` refuses (403, no form, POST not
processed) unless `admin_login_allowed_from_ip()` passes — i.e. the IP is in a European country
(`GEO_EUROPE_COUNTRIES`, optionally narrowed by `ADMIN_LOGIN_COUNTRIES` in `config.local.php`). No external
API: lookups binary-search (`fseek`, no full load) the bundled fixed-record files
`includes/geo/europe-ipv4.bin`/`europe-ipv6.bin`, generated from the five RIRs' public delegated stats by
the dev-only CLI script `tools/build_geo_europe.php`. `.github/workflows/geo-data.yml` re-runs it on the
1st of every month (or manually via `workflow_dispatch`); when the `.bin` files changed it publishes a
**patch release** on its own (latest tag `vX.Y.Z` → `vX.Y.(Z+1)`, built on top of that tag so it contains
only geo data, release notes marked as an automatic GeoIP-only update) and brings that commit back into
`main` (fast-forward, else merge). `release.yml` also re-runs it for every release (non-fatal — on failure the release keeps the
existing ranges). To run it locally: `docker run --rm -v "$PWD":/app -w /app php:8.2-cli php tools/build_geo_europe.php`.
Deliberately fails open for private/reserved IPs (local Docker) and when the data files are missing
(half-uploaded update), so the owner can't lock themselves out; `ADMIN_GEO_BLOCK=false` in
`config.local.php` is the escape hatch for admins abroad. CSRF tokens (`csrf_field()`/`csrf_verify()`) guard all admin POST forms.
`install.php` must be gone after first use: once an admin exists it self-disables and tries to
`unlink()` itself (`install_self_delete()`; skipped in Docker, where it would delete the file from the
bind-mounted git checkout). If that fails (file permissions) it tells the owner to delete it by hand.

**Content-Security-Policy**: public pages send a CSP from `includes/site_layout_top.php`, the admin panel
from `admin/includes/auth.php` (as a PHP `header()`, so it doesn't depend on `mod_headers`). Both allow
scripts only from our own origin plus fixed CDNs (Google Tag Manager, Bootstrap and CKEditor) — **no inline `<script>`
blocks and no inline event handlers** (`onclick=`, `onsubmit=`, …); they would silently stop working. Put
JS in `assets/js/` instead: admin confirmation prompts use `<form data-confirm="...">` (handled in
`assets/js/admin.js`), and Google Analytics is initialised from `assets/js/gtag.js` (see **Google
Analytics** below). Inline `style`
attributes are allowed (CKEditor output relies on them). Adding a new external script/font/API host means
extending the relevant CSP directive.

**Google Analytics**: off unless **Systeem → Instellingen → Statistieken & cookies** (`admin/settings.php`, tab
`analytics`) has a GA4 measurement ID. Input goes through `ga_measurement_id_normalize()` (settings fields can
declare a `'normalize'` callback that throws `RuntimeException`; the whole tab is validated before anything is
saved); the public layout only uses `ga_measurement_id()`, which returns `''` for empty/invalid values. When set,
`includes/site_layout_*.php` load the cookie banner [orestbida/cookieconsent](https://github.com/orestbida/cookieconsent)
v3 from jsDelivr (`COOKIECONSENT_VERSION`), then `assets/js/gtag.js` (ID + banner texts from
`cookie_banner_texts()` passed as `data-ga-id`/`data-cc-texts` JSON attributes — no inline script), then gtag.
gtag.js runs Consent Mode v2: everything `denied` by default, `analytics_storage` granted only when the
`analytics` category is accepted (choice in `cc_cookie`; `_ga*` auto-cleared on withdrawal); ad signals always
off. The footer "Cookie-instellingen" button uses the library's `data-cc="show-preferencesModal"`. Banner text
defaults live in `COOKIE_BANNER_DEFAULTS` and must match `sql/install.sql` / migration 0004. Owner docs:
`INSTALL.md` → **Google Analytics** (incl. the table of custom events — keep it in sync).
Custom events: `assets/js/ga-events.js` (loaded after gtag.js) sends `gtag('event', …)` for clicks on elements
carrying `ga_event_attrs($event, $params)` (`data-ga-event`/`data-ga-params`; give new trackable links these),
`contact_click` for any other `mailto:`/`tel:` link (incl. CMS HTML), and one `section_view` per
`main section[id]` per page load. `page_type`/`page_slug` (`$gaPage` in `site_layout_top.php`, passed as
`data-ga-page`) go into `gtag('config')`. Never put personal data (e-mail addresses, names) in event params.

**Public JSON feed integration**: the browser never calls Scoutdash directly. `assets/js/main.js` makes a
single AJAX call to our own `api/opkomsten.php` and distributes the per-speltak results into each
`.prog-list[data-feed-slug]` block. That endpoint (`includes/scoutdash.php`) fetches every active
speltak's `feed_url` server-side in one request cycle and caches the combined result in
`includes/cache/opkomsten.json` for 10 minutes (`OPKOMSTEN_CACHE_TTL`), using `flock()` so concurrent
visitors don't all trigger a refresh at once. If a speltak's Scoutdash feed fails to load, the last
known-good items for that speltak are served from cache (marked `ok:false`) instead of breaking that
block — this also shields the site from Scoutdash downtime. Only when there's no cached data at all does
the block show the Dutch fallback error message. Unlike CMS content, feed content is **untrusted** (anyone
with edit rights in Scoutdash writes it), and `main.js` inserts each item's `omschrijving` as HTML — so it
is passed through `sanitize_feed_html()` (`includes/scoutdash.php`) before it's cached: a DOM-based cleaner
that keeps regular tags/attributes including `style`, but drops `<script>`/`<svg>`/`<object>`/etc.,
`on*` handlers, `srcdoc`, and `javascript:`/`data:` URLs, and re-serialises everything fully escaped.
Bump `OPKOMSTEN_CACHE_VERSION` when changing the sanitizer, so existing caches get re-cleaned.
`scoutdash_http_get()` fetches **https only**, on every redirect hop too (max `SCOUTDASH_MAX_REDIRECTS`),
always verifies TLS, and caps responses at `SCOUTDASH_MAX_BYTES`; without curl it follows redirects
manually because PHP's http wrapper allows https→http. `url_has_allowed_scheme()` (same file) validates
URLs in `admin/speltak_form.php` (feed: empty or https; afmeldlink: empty or http/https) — reuse it for any
admin URL field that's fetched server-side or rendered as a public link. There's deliberately no
private-IP/DNS-rebinding check (not robustly doable without curl); https + certificate validation is the
mitigation.

**Scheduled jobs** (`includes/cron.php`, `cron/cron.php`): one cronjob, called **daily**, runs everything
periodic — hosting-panel cron (PHP-CLI, no key) or a web cron such as cron-job.org (`?key=BACKUP_CRON_KEY`,
plain-text reply, HTTP 500 if a job failed). `run_cron()` walks `cron_jobs()` and runs only the jobs that
are due, based on `cron_last_run_<job>` in the `settings` table (set on success only, so failures retry on
the next call; `CRON_DUE_TOLERANCE` of 12 h keeps a daily cron from pushing a weekly job back a day). A
non-blocking `flock()` on `includes/cache/cron.lock` stops overlapping runs (web crons retry after
time-outs). Jobs: `cleanup` (daily: `purge_old_login_attempts()`, `purge_old_admin_logins()`,
`purge_old_audit_log()`, `purge_old_backups()` — **a new table/file with a retention period gets its purge
added to `run_cleanup()`**, not to a page load) and `backup` (interval from setting `backup_interval_days`,
default 7, 0 = off; options in `BACKUP_INTERVAL_OPTIONS`, set on **Back-ups**). **A new scheduled job is one
new entry in `cron_jobs()`.** Because many hosts have no cron at all, `admin/login.php` calls
`cron_run_cleanup_fallback()` (cleanup only, at most once a day) so retention (IP addresses!) is still
enforced. `cron/backup_cron.php` is a shim that just includes `cron/cron.php`, so cronjobs set up before
this existed keep working. `cron/cron.php` also stamps setting `cron_last_call` (heartbeat; the login
fallback doesn't), which `checks_cron()` in Systeemcontrole uses: ok ≤ 36 h, warn ≤ 8 days, else error. Note `get_setting()` is cached per request, so tests read `cron_last_run_*`
straight from the DB.

**Back-ups** (`includes/backup.php`, `admin/backups.php`, scheduled via `cron/cron.php`): a back-up is a single
zip `backup-<datetime>-<8 hex>.zip` (random suffix so names can't be guessed) containing a pure-PHP
database dump (`database.sql`, built via `SHOW CREATE TABLE`/`SELECT *` — no `mysqldump` CLI, per the
no-shell-access constraint above) plus the entire project directory except `BACKUP_EXCLUDES` in
`includes/backup.php` (currently `backups`, `.git`, `.claude`, OS junk files) and any known back-up
directory. Back-ups contain `config.local.php` and password hashes, so they're stored **outside the web
root** by default: `BACKUP_DIR` = `<parent of project>/<project folder name>-backups` (named after the
project folder so two sites under one hosting account don't share — and purge — each other's back-ups).
`backup_dir_status()`/`backup_dir()` resolve the directory once per request; if `BACKUP_DIR` can't be
created/written (permissions, `open_basedir`) they fall back to the in-project `backups/` (protected by
`.htaccess`, auto-written/upgraded as `BACKUP_HTACCESS`) and the admin page shows a warning. Listing,
download, delete and purge go through `backup_known_dirs()` (active dir + configured `BACKUP_DIR` +
legacy `backups/`), and downloads/deletes must resolve paths via `find_backup_path()`. The zip is built
from `backup_project_root()` — never from `dirname(BACKUP_DIR)`. Triggered manually from **Beheerpaneel →
Back-ups**, or automatically by the `backup` scheduled job (see **Scheduled jobs**). Every run — and the
daily cleanup job — deletes backups older than `BACKUP_RETENTION_MONTHS` (12). Restore is not implemented yet (deliberately — see the file
for how to manually restore in the meantime).

**When adding a new feature that introduces persistent state**, check whether it's already covered by the
back-up: new tables are automatic (the dump iterates all tables), and new files/directories under the
project root are automatic too *unless* you add them to `BACKUP_EXCLUDES`. The one case that needs
explicit handling is data stored **outside this project directory** (e.g. a call to an external storage
service, or a path outside `UPLOAD_DIR`) — that must be added to `includes/backup.php` explicitly or it
will silently be missing from every back-up.

**Updates** (`includes/updater.php`, `admin/updates.php`): checks GitHub Releases for `GITHUB_REPO`
(cached in `includes/cache/update_check.json` for `UPDATE_CHECK_CACHE_TTL`, same `flock()` pattern as the
opkomsten cache), compares the tag against `APP_VERSION` (`includes/version.php`), and renders the
release body through a small escape-first markdown-lite renderer (`render_release_notes()` — everything
is HTML-escaped before any tags we generate ourselves are added back in, so an external release body can
never inject raw HTML/JS). Applying an update (`perform_full_update()`) always:
1. Auto-migrates a pre-split `config.php` into `config.local.php` if needed (see **Configuration**).
2. Runs `run_backup()` first — a failed backup aborts the whole update, nothing gets touched.
3. Downloads the release's GitHub zipball and extracts it to `.update-tmp/` under the active back-up
   directory (`update_tmp_dir()`; normally outside the web root, otherwise `.htaccess`-protected —
   reused rather than adding another writable/protected directory). All updater HTTP is https-only with
   certificate checks and max 5 redirects (`updater_curl_options()`, or `updater_stream_get()` without
   curl).
4. Copies every file over the project **except** paths listed in `UPDATE_PRESERVE`
   (`config.local.php`, `assets/uploads/`, `backups/`, `includes/cache/`, `install.php`, `.git`,
   `.claude`) — extend this list the same way as `BACKUP_EXCLUDES` whenever a feature adds a new
   site-specific/local-only path that must survive an update.
5. Runs any not-yet-applied files from `sql/migrations/` in filename order (`run_pending_migrations()`),
   tracked in the `schema_migrations` table — `.sql` files for schema changes, `.php` files for other
   migrations (e.g. moving/renaming uploaded files, backfilling data). Stops at the first failure so later
   migrations don't build on a half-applied one; the pre-update backup is the recovery path.

**Releasing**: don't bump `APP_VERSION` by hand — push a tag `vX.Y.Z` and `.github/workflows/release.yml`
commits the matching `APP_VERSION` (plus refreshed `includes/geo/*.bin` if the ranges changed) on top of
the tagged commit, moves the tag to that commit (the
release zipball must contain the right version), fast-forwards `main` if possible, and creates the GitHub
release with generated notes if it doesn't exist yet. Check the latest tag before tagging — the monthly
GeoIP workflow may have published a patch release in the meantime, and a lower version is never offered
as an update.

There's also a "run migrations only" action on the same admin page, for hosts where automatic
download/overwrite isn't possible (no outgoing HTTPS, or file permissions) — the site owner uploads the
new release via FTP/SFTP themselves (preserving the same `UPDATE_PRESERVE` paths by hand) and then only
needs the migrations applied.

`install.php` is itself a small wizard now: test DB connectivity (with instructions to fill in
`config.local.php` if it fails) → one-click "install schema" button that runs `sql/install.sql` via PDO
and marks all migrations that already exist at that point as applied (`mark_all_migrations_applied()`,
since a fresh install already has the up-to-date schema) → the existing first-admin-account form.

**Systeemcontrole** (`includes/checks.php`, `admin/controle.php`): a read-only health page. Server-side
checks (`run_system_checks()`: PHP version/extensions/limits, DB tables + pending migrations, config
placeholders, `install.php`, HTTPS, `site_url`, geoblock data, back-up dir/age/cron heuristic, update
status from cache, write permissions, `.htaccess` presence, opkomsten cache) run on every load; outgoing
connections (GitHub, each Scoutdash feed — `checks_external()`) only on a POST button. Web-server behaviour
(rewrites, blocked directories/files, security headers) is tested **from the admin's browser** via
`<tr data-probe-url data-probe-expect>` rows handled in `assets/js/admin.js` — not by PHP loopback requests,
which are unreliable on shared hosts. When adding a new sensitive file/directory or a new hard requirement,
add it to `CHECK_BLOCKED_FILES`/`CHECK_HTACCESS_FILES` or a check function there.

## Beheer van pagina's en instellingen

**Inhoud → Pagina's** heeft één overzicht (`admin/paginas.php`) en één editor
(`admin/pagina_form.php`). Er zijn geen afzonderlijke editors of lijsten voor vaste en vrije pagina's.
Home bevat Hero, Kennismaken-strip, Doe mee!, Info-vakjes en een verwijzing naar Contact.
Programma beheert de introductie en voetnoot voor `/programma`. De intro heeft dezelfde opmaak als
op Speltakken, zonder fade. Migratie 0012 vervangt uitsluitend de oude standaardintro.
Speltakken beheert de introductie van `/speltakken`; de afzonderlijke groepen blijven bereikbaar via
het bestaande menu Speltakken. Alleen kaarten met sectie `lidworden` verschijnen op de homepage bij
Doe mee!; andere secties blijven bewaard en beheerbaar.

`admin/includes/page_definitions.php` is de centrale whitelist voor pagina's, tabbladen en hun
opslaghandlers. `page_editor_definition()` levert hetzelfde model aan overzicht en editor, inclusief
publieke URL, editlink en mogelijkheden zoals verwijderen en uitschakelen. Home, Programma, Speltakken, Verhuur en Contact hebben
geen `pages`-record en kunnen niet worden verwijderd. Home en Programma blijven altijd actief;
Speltakken en Verhuur gebruiken respectievelijk `speltakken_page_active` (0010) en
`verhuur_page_active` (0017). Contact gebruikt `contact_page_active` (0019). Records uit `pages` gebruiken dezelfde editor
met hun eigen inhoud, SEO, slug en publicatievelden.

`pagina_form.php` selecteert de pagina en het tabblad, controleert POST/CSRF en rendert één shell en
foutmelding. Alleen de configuratie kiest een handler:

- `settings`: `settings_schema.php`, `settings_editor.php` en `settings_form.php` delen het veldschema,
  validatie, uploads en opslag met **Systeem → Instellingen**. Die pagina toont uitsluitend Algemeen,
  Statistieken & cookies en Organisatie & contact als key/value-groepen. Footerinstellingen gebruiken dezelfde editor onder Inhoud → Menu → Footer.
- `page_record`: `page_record_controller.php` en `page_record_view.php` behandelen inhoud in `pages`.
- `info_cards`: de `info_cards_*`- en `info_card_form_*`-controllers en views verzorgen het kaartbeheer
  binnen Home. `content_order.php` houdt de kaartvolgorde binnen de eigen sectie.
- `verhuur_fotos`: de galerijcontroller en -view verzorgen upload, bestandskeuze, preview,
  publicatie, sortering en ontkoppeling binnen **Verhuur → Fotogalerij**.

Controllers worden pas na de centrale aanvraagcontrole ingeladen en gebruiken `$canSave` voor
mutaties; ze starten geen eigen layout. Views krijgen alleen hun veldwaarden en renderen geen
navigatieshell of algemene foutmelding. Het opgeslagen kaart-ID hoort uitsluitend bij de
kaartbewerker; een pagina-ID wordt alleen voor de `page_record`-handler gebruikt. Na opslaan volgt
POST/redirect/GET; paginainhoud keert terug naar de editor, kaartbeheer naar het actieve tabblad.
Elke mutatie blijft via `audit_log()` geregistreerd.

`page_editor_top.php` / `page_editor_bottom.php` delen de shell met `speltak_form.php`.
`$editorNavigation` bepaalt de teruglink, publieke URL en pills. Voor nieuwe of ongepubliceerde
pagina's is de publieke knop uitgeschakeld met een toelichting. De knop gebruikt altijd de
opgeslagen slug. `.page-editor` in `assets/css/admin.css` bepaalt de gezamenlijke breedte; deelviews
voegen geen eigen maximumbreedte toe. `fa_inline_icon()` rendert de navigatieknopiconen direct als
SVG in de HTML, zonder op de CDN-iconfont te wachten.

`vaste_pagina.php`, `info_cards.php` en `info_card_form.php` zijn uitsluitend compatibiliteitsredirects;
actieve links gebruiken `pagina_form.php`. Oude sectie-editors en inhoudstabbladen van `settings.php`
verwijzen naar het juiste paginatabblad. Oude Verhuur-links in Home en Instellingen openen
**Verhuur → Inhoud**. Oude POST-formulieren moeten daar opnieuw worden geopend.

**Verhuur** gebruikt de bestaande `verhuur_*`-inhoudsinstellingen. Locatie hergebruikt
`org_straat`, `org_postcode`, `org_plaats` en een geschikte `org_maps_link`.
Het tabblad Locatie toont het adres en de kaart als voorbeeld en bewerkt alleen
`verhuur_bereikbaarheid` voor beide pagina’s. `includes/clubgebouw_locatie.php` rendert
het gedeelde locatieblok. Migratie 0018 voegt de oude `verhuur_adres_tekst` hier
als ge-escapete tekst aan toe. De kaartinstellingen staan onder Organisatie & contact.
`verhuur_map_active` schakelt de kaart. `verhuur_map_url` accepteert coördinaten voor een direct
geladen interactieve OpenStreetMap-kaart of een bestaande HTTPS-insluitlink onder
`www.google.com/maps/embed`. Zonder afwijkende locatie gebruikt het bekende clubgebouw
een BAG-adrespunt. Bij andere adressen blijft Google Maps als klikoptie beschikbaar. De Google-kaartplaceholder bevat
alleen de URL als data-attribuut. `assets/js/verhuur.js` maakt de iframe pas na de klik aan
op de site en in de adminpreview, onafhankelijk van Analytics. De galerij gebruikt één
Bootstrap-modal voor alle foto’s, met knoppen en pijltjestoetsen.

Migratie `0017_verhuur_page.php` controleert de slug vóór DDL, maakt de galerijtabel
aan en verwerkt instellingen, bestaande hoofdfoto en herkenbare interne ankerlinks in
één transactie. `verhuur_migrated` wordt in dezelfde transactie geschreven en voorkomt
opnieuw importeren na een herstart, ook als een beheerder later de foto of een koppeling
verwijdert. Los een conflict op door de betreffende vrije pagina een andere slug te
geven en voer daarna de migratie opnieuw uit. Nieuwe installaties krijgen hetzelfde
schema en markeren de migratie als toegepast.

## Vrijwilligers (smoelenboek)

Tabellen (migratie 0014 + `sql/install.sql`): `vrijwilligers` (naam, foto, optioneel e-mail, actief),
`vrijwilliger_groepen` (vrije groepen zoals Bestuur: naam, unieke slug, volgorde, actief) en
`vrijwilliger_rollen` (persoon + **óf** `speltak_id` **óf** `groep_id` + functie + volgorde; PHP dwingt
"precies één van de twee" af). Eén persoon kan meerdere rollen hebben; de volgorde geldt per groep/speltak.
Verwijderen van een speltak neemt zijn rollen mee (CASCADE); een groep met rollen is niet te verwijderen
(RESTRICT, ook in `admin/vrijwilligers.php` met een Nederlandse melding). `speltakken.toon_leiding`
(standaard 1) schakelt het automatische blok "Leiding" op `speltak.php` aan/uit.
`speltakken.leiding_titel` (standaard "Leiding", migratie 0016) is de instelbare titel van dat blok én van
de regel in de feitenlijst (`Titel: Jan, Klaas en Piet`, via `speltak_leiding_namen()`/`speltak_leiding_titel()`).
Het oude tekstveld `speltakken.leiding` is verwijderd (migratie 0016 dropt de kolom).

`includes/vrijwilligers.php` (geladen door `functions.php`) bevat data-access (`get_groep_leden()`,
`save_vrijwilliger_rollen()` — transactioneel, behoudt de volgorde van ongewijzigde rollen), de weergave
(`smoelenboek_html()`) en de shortcode `render_shortcodes()`:
`[smoelenboek]` (alle groepen, dan alle speltakken), `[smoelenboek groep="slug"]`,
`[smoelenboek speltak="slug"]` en `[smoelenboek speltak="alle"]`. Hij wordt toegepast rond
`add_lazy_loading()` voor `pages.inhoud` (`pagina.php`) en voor `inhoud`/`toelichting` in `speltak.php`;
nieuwe plekken waar CMS-HTML publiek wordt getoond moeten dezelfde aanroep krijgen. De parser accepteert
de typografische aanhalingstekens van CKEditor en neemt het omringende `<p>` mee. Een onbekende of inactieve
groep geeft niets terug.

E-mailadressen staan nooit als tekst of `mailto:` in de HTML: `smoelenboek_email_attr()` levert
omgekeerd+base64 in `data-m`, en `assets/js/main.js` zet dat pas in de browser terug (geen inline script,
CSP-veilig). Zonder JavaScript staat er een `<noscript>`-melding.

Groepen hebben ook `kleur`, `logo` en `toelichting` (CKEditor-HTML, getoond onder de kop; migratie 0015).
De volgorde van `[smoelenboek]` en het tabblad Groepen is een mix van de vrije groepen en één blok
"Speltakken" (alle speltakken in hun eigen volgorde): groepen hebben `volgorde` 1..n, de setting
`vrijwilligers_speltakken_positie` zegt na hoeveel groepen het blok komt (leeg = achteraan). Gebruik
`vrijwilliger_overzicht_items()` om te lezen en `vrijwilliger_move_overzicht_item()` om te verplaatsen
(niet `move_content_record()`).

Beheer: **Inhoud → Vrijwilligers** (`vrijwilligers.php` met de tabs Per groep / Personen / Groepen,
`vrijwilliger_form.php`, `vrijwilliger_groep_form.php`). Sorteren gaat met pijlen via
`move_content_record()`, dat in `admin/includes/content_order.php` nu een config-map per tabel heeft
(`content_order_config()`: scopekolommen, NULL-veilig vergeleken met `<=>`, label en naamfunctie voor het
auditlog); een nieuwe sorteerbare tabel is één entry. Foto's gaan via `handle_upload()`;
`find_upload_usage()` kent `vrijwilligers.foto`, en bij verwijderen van een persoon wordt de foto alleen
verwijderd als hij nergens anders gebruikt wordt (`vrijwilliger_remove_photo_if_unused()`, bewust om
persoonsgegevens niet onnodig te bewaren).

## Publieke footer

**Inhoud → Menu → Footer** gebruikt dezelfde editor, acties en linktypen als de header.
De footer heeft eigen items in `footer_menu_items`. Hoofditems vormen kolommen en kunnen
een klikbare kop of een losse kolomtitel hebben. Daaronder staan handmatige of automatische
links. Adres en sociale media komen uit Organisatie & contact. De copyrighttekst blijft
opgeslagen onder `footer_copyright`. De oude link `settings.php?tab=footer` verwijst door.

Migratie 0021 neemt de bestaande websitelinks eenmalig over en behoudt de zichtbaarheid van
de website- en speltakkenkolommen. Tijdens een update blijft de oude footer beschikbaar
totdat de tabel en initialisatiemarkering klaar zijn. Het wijzigen van de header past de
footernavigatie daarna niet aan. Een gekoppelde vrije pagina kan worden uitgeschakeld, maar
kan pas worden verwijderd nadat de footerlink is verwijderd.

## Centrale publieke header

**Inhoud → Menu** (`admin/menu.php`; `settings.php?tab=header` verwijst door) is de enige eigenaar van
hoofdmenu en handmatige submenu's. `header_menu_controller.php` en `header_menu_view.php` vormen
het beheer op een eigen scherm onder Inhoud; de header staat bewust niet in het key/value-veldschema.
`includes/header_menu.php` bevat de whitelists, servervalidatie, transactionele mutaties, de alleen-lezen
fallback en URL-resolutie. Mutaties gebruiken authenticatie, CSRF, auditlogging en POST/redirect/GET.

Het menuscherm toont standaard een hiërarchisch menuoverzicht met SVG-acties, de bestemming,
zichtbaarheid en pijlen voor sortering. Handmatige submenu's staan onder hun hoofditem; automatische
lijsten zijn per item uitklapbaar. `menu.php?new=1` en `menu.php?edit=<id>` openen een afzonderlijk
formulier (`header_menu_form.php`); `&parent=<id>` opent vanuit Submenu-item toevoegen de editor voor een bestaand handmatig hoofditem.
`header_menu_presentation.php` bouwt het leesbare overzichtmodel en de correcte voorbeeldlinks vanuit
`/admin/`. `header_menu_row.php` deelt de rijweergave voor beide niveaus. Het formulier heeft geen
parent- of volgordevelden: een nieuw hoofditem komt achteraan, een nieuw submenu-item komt achteraan
bij het vanuit het overzicht gekozen hoofditem. Bij bewerken blijven parent en volgorde behouden.
De controller geeft deze context server-side door aan `header_menu_mutate()`; die bepaalt de plaatsing
tegen de vergrendelde records en negeert geposte plaatsingsvelden. Sorteren gebeurt uitsluitend met de
pijlen in het overzicht. Een ongeldige submenucontext wordt geweigerd.
Zichtbaarheid wordt in het overzicht bediend met een toegankelijke POST-schakelaar. Niet zichtbare
rijen krijgen een warme achtergrond; inactieve gekoppelde pagina's en verborgen hoofditems worden als
reden vermeld zonder de eigen zichtbaarheidsinstelling van een submenu-item te veranderen. De gedeelde adminlayout
ondersteunt daarvoor een optionele `$adminMainClass`; het menuscherm en het paginaoverzicht gebruiken de
bredere `.header-settings-main`. Formulier-JavaScript toont passende bestemmingsvelden en previews,
maar de bestaande servervalidatie blijft de autoriteit voor linktypen en relaties.

`header_menu_icon()` rendert vaste inline SVG's voor de publieke knoppen en het headerbeheer.
De publieke `.header-menu-link.is-active` kleurt de volledige combinatie van hoofdlink en dropdownknop,
met dezelfde afmetingen als hover/focus. De server zet deze status bij paginalinks en speltakroutes;
`main.js` werkt hem bij tijdens het scrollen op Home. Submenulinks beïnvloeden die scrollmarkering niet.

`header_menu_items` bevat `parent_id` (zelfverwijzing), een onafhankelijk `label`, `link_type`,
`page_id`, `link_value`, `dropdown_type`, `volgorde`, `actief` en een unieke nullable `seed_key`.
Sortering is `volgorde, id`, afzonderlijk per hoofdmenu/submenu. De pagina-editor beheert geen menuvelden
meer: de legacykolom `pages.in_menu` blijft intact; `pages.volgorde` blijft alleen behouden voor de legacy-fallback en historische migraties.
Het paginaoverzicht toont eerst Home, Programma, Speltakken, Verhuur en Contact, daarna eigen pagina’s alfabetisch.
Het overzicht deelt de headerlijststijl en biedt publicatieschakelaars zonder sorteervelden.
`admin/includes/page_actions.php` blokkeert uitschakelen en verwijderen zolang een headerkoppeling
bestaat, ook bij verborgen items, submenu’s en eigen URL’s naar die pagina. De pagina-editor
controleert dezelfde voorwaarde bij opslaan. Mutaties gebruiken CSRF, transacties en auditlogging.
Een uitgeschakeld speltakkenoverzicht geeft 404 en verdwijnt uit de sitemap en kruimelpaden;
de afzonderlijke speltakken behouden hun eigen publicatiestatus.
Paginakoppelingen verwijzen via ID naar de actuele slug. Inactieve pagina's verbergen de link zonder
de configuratie te verwijderen. Een foreign key met RESTRICT en een Nederlandse melding in het
paginaoverzicht voorkomen verwijdering van gekoppelde pagina's. Verwijderen van een menu-item raakt
nooit een pagina. Hoofditems met kinderen moeten eerst hun submenu-items laten verwijderen.

Linktypen:
- `section`: een homepage-sectie uit `HEADER_SECTIONS` (`top`, `programma`, `lidworden`, `contact`).
- `page`: een bestaand `pages.id`; de URL komt uit `page_url()`.
- `programma`: de programmapagina via `programma_url()`. Oude `section`-koppelingen naar
  `programma` blijven als compatibiliteitsalias werken.
- `speltakken`: de overzichtspagina via `speltakken_url()`.
- `verhuur`: de vaste verhuurpagina via `verhuur_url()`. Migratie 0017 zet de oude
  sectie- en herkende eigen URL-bestemmingen in bestaande rijen om.
- `url`: een gevalideerde http(s)-, mailto- of tel-URL, of een installatie-relatief pad/anker.
  `/leden` wordt bewust `./leden`, zodat een installatie in een submap blijft werken. Gebruik
  een volledige http(s)-URL voor een bestemming buiten de installatie. Onveilige schema's,
  protocolrelatieve URL's, besturingstekens, backslashes en bovenliggende paden worden geweigerd.

Dropdowntypen zijn `none`, `manual`, `programme` en `speltakken`. Alleen een hoofditem met
`manual` kan kinderen bevatten; kinderen hebben altijd `none`. Alle relaties worden bij iedere
mutatie gecontroleerd tegen de binnen de transactie vergrendelde records; cycli en verdere
nesting worden geweigerd. Automatische dropdowns slaan geen speltakkopieën op: één aanroep van
`get_speltakken(true)` levert de actuele namen, slugs en volgorde voor alle automatische menu's.
`programme` linkt naar `/programma#sk-<slug>`, `speltakken` naar `speltak_url(<slug>)`. De hoofdlink
blijft naast de afzonderlijke dropdownknop beschikbaar. De bestaande mobiele menuknop blijft in gebruik.
`main.js` verzorgt muis/touch, Tab/Enter/Spatie, pijltje omlaag, Escape, focus en buitenklik;
scrollmarkering gebruikt uitsluitend hoofdlinks en sorteert de secties op hun positie in het document.

Migratie **0009_header_menu.php** maakt eerst de tabel aan (MySQL-DDL commit impliciet), en zet
vervolgens in één transactie de zes hoofditems en alle `pages.in_menu=1`-records over, inclusief
inactieve pagina's, op `volgorde, titel, id` na de zes vaste items. De twee standaarddropdowns zijn
Programma (`programme`) en Speltakken (`speltakken`). Er worden geen oude paginawaarden gewijzigd.
`seed_key` identificeert de oorsprong; de transactionele setting `header_menu_initialized` voorkomt
herseeding, ook als een beheerder alle items heeft verwijderd. Een reeds gevulde configuratie wordt
nooit aangevuld of overschreven. Bij een fout rolt de gehele dataoverdracht terug; de lege tabel
mag blijven bestaan en de migratie kan opnieuw via Updates worden uitgevoerd. `sql/install.sql`
bevat hetzelfde schema en de initialisatiemarkering voor nieuwe installaties. Migratie 0019
zet bestaande contactsectiebestemmingen om naar `/contact` en verplaatst het bestaande
standaarditem Verhuur naar een geschikt standaarditem Contact. Verse installaties krijgen
die plaatsing direct. Migratie 0020 voegt Contact en Declareren als submenu-items toe.
De bestemming `declaratie` en de footer gebruiken dezelfde gevalideerde `declaratie_link`
uit Organisatie & contact. `#contact` op Home blijft beschikbaar als anker naar de verwijzing.

Zolang de tabel ontbreekt of de initiële dataoverdracht nog niet voltooid is, toont de publieke header alleen-lezen de zes oude links plus actieve
legacy-menupagina's. Er vindt nooit publieke seeding plaats. Na migratie wordt `in_menu` uitsluitend
nog door die tijdelijke fallback gelezen. De gedeelde layout gebruikt `$homeHref` en de bestaande
`<base href>` bij geneste routes; labels en URL's worden altijd met `e()` ge-escapet.

Nieuwe menu-items worden via Inhoud → Menu toegevoegd, niet via PHP of settings-seeds.
Een nieuw bestemmingstype vereist een uitbreiding van `HEADER_LINK_TYPES`, `header_menu_validate()`,
`header_menu_url()`, passende beheervelden en tests. Nieuwe homepage-secties horen in `HEADER_SECTIONS`.
Verander bestaande seeds niet om ingerichte productiemenu's aan te passen. Nieuwe schemawijzigingen
vereisen zoals altijd zowel install.sql als een volgende genummerde migratie.

Productie: installeer de release via **Systeem → Updates** (automatische back-up vóór bijwerken),
of upload de bestanden met behoud van de bestaande lokale configuratie en uploads en gebruik daar
**Alleen migraties uitvoeren**. Controleer dat 0009 als toegepast verschijnt, controleer daarna Home,
een losse pagina en een speltakpagina, en beheer eventuele wijzigingen via **Inhoud → Menu**.
Handmatige databasebewerking is niet nodig.

Aanvullende headercontrole zonder browserdependencies: `node tests/header_menu_js_test.js` (alleen
ontwikkeling; Node is geen site- of hostingvereiste). `node tests/verhuur_js_test.js` controleert
de uitgestelde kaart en de galerijnavigatie. De headertest controleert disclosurebediening, toetsenbord/focus,
buitenklik, mobiel sluiten en hoofdlinkmarkering bij afwijkende menuvolgorde. De PHP/db-suite bevat
ook een tijdelijke lokale HTTP-server tegen uitsluitend de wegwerp-testdatabase voor login/CSRF,
CRUD, paginaverwijdering, slugwijzigingen, fallback en routes in een subdirectory.
