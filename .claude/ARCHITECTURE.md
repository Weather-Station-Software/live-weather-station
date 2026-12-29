# Architecture

How this repository is laid out and why. For day-to-day commands see
`CLAUDE.md`.

## Repository layout

```text
.
├── .claude/                     # Claude Code: CLAUDE.md, this file, rules/, settings
├── .github/                     # CI, release and deploy workflows, their scripts, Dependabot
├── .wordpress-org/              # Banners and icons of the WordPress.org page
├── live-weather-station.php     # Plugin header, activation and deactivation hooks
├── init.php                     # Version and path constants, loads functions.php and autoload.php
├── autoload.php                 # Hand-written list: class name -> file
├── functions.php                # Global functions (visibility, rate limits, asset registration)
├── generator.php                # Redirect for the feed addresses used before 4.0.0: keep it
├── uninstall.php                # WordPress uninstall entry point
├── includes/                    # Namespaced code (WeatherStation\...), see below
├── admin/                       # wp-admin: SystemPluginAdmin.php, css, js, partials (one per screen or box)
├── public/                      # Front end: SystemPluginFrontend.php, css, js, font, partials (widgets)
├── languages/                   # .pot template, French .po and .mo
├── tests/                       # PHPUnit suite, recorded answers of the services (not shipped)
├── tools/libraries/             # Versions of the bundled libraries, read by Dependabot (not shipped)
├── changelog.txt                # The only source of the changelog
├── readme.txt / readme.md       # WordPress.org page / GitHub page
└── CONTRIBUTING.md, SPONSORS.md, THREAT-MODEL.md, VENDOR.md, props.txt
```

## `includes/` — modules

| Dir | Responsibility |
| ---- | --------------- |
| `includes/classes/` | One class per admin screen, widget, dashboard panel, or computation (analytics, ephemeris, health, history). |
| `includes/system/` | Infra shared across the plugin: caching, logging, environment detection, background jobs, storage. |
| `includes/process/` | Background jobs: exporters and importers per format, history imports per service (Netatmo, Pioupiou, WeatherFlow), one-time data migrations. |
| `includes/traits/` | Client of each service, and most of the shared code: output of the controls and charts (`DataOutput`), database (`DBQuery`, `DBStorage`), units, options, schedules. |
| `includes/libraries/` | Low-level API libraries, one folder per service (third-party copies, modified), plus `file/` (HTTP, FTP and local files) and `misc/`. Don't refactor them to house style. |

**Convention:** this plugin is class-based (`WeatherStation\...` namespace),
not procedural — the classic `if ( ! defined( 'ABSPATH' ) ) { exit; }` guard
that `rules/security.md` asks for on procedural `inc/`/`includes/` files
applies here mainly to the few standalone bootstrap files
(`live-weather-station.php`, `init.php`, `autoload.php`, `functions.php`,
`uninstall.php`) rather than to every file under `includes/classes/` — those
are pure class definitions with no top-level executable code. Many files carry
the guard anyway; a class file without it is not a gap to mass-fix.

## Design constraints to preserve

- **The live displays use two addresses.** `window.lwsQuery()` (printed by
  `live_weather_station_query_helper()`) calls the REST routes
  `live-weather-station/v1/live/…`, then the public AJAX actions when REST does
  not answer. Both go through `Frontend::live_answer()`: same visibility rules
  and same rate limit counters. A new live display needs both.

- No Composer/PSR-4 autoloader by design (Composer only installs the
  development tools) — `autoload.php` is a hand-rolled
  `spl_autoload_register`. Don't introduce a `composer.json` autoloader
  without discussing it; wordpress.org SVN deploy packages the repo as-is.
- No JS/CSS bundler — assets in `admin/{css,js}` and `public/{css,js,font}` are
  committed. Only the `.min.js` are built, by `.github/scripts/minify-js.sh`. Don't wire
  a bundler in without asking; it would change the release packaging story.
- `includes/libraries/` holds vendored third-party SDKs — treat as
  read-only/upstream code, not house style to enforce.

## CI/CD

- `.github/workflows/release.yml` — on a version tag, checks the versions, then
  creates a draft GitHub release with its notes and the plugin zip.
- `.github/workflows/deploy-new-release.yml` — on a published GitHub release,
  deploys to the wordpress.org SVN repo (`10up/action-wordpress-plugin-deploy`).
  A pre-release is not deployed.
- `.github/workflows/ci.yml` — PHP syntax on 8.2 to 8.6, PHPCompatibility,
  minified JavaScript; phpcs and PHPStan on pull requests, for information
  only. The PHPUnit suite is run locally, not in CI (see `CONTRIBUTING.md`).

## Known pitfalls

- The PHPUnit suite replays recorded answers of the weather services and does
  not check the look of pages and charts: also verify visible changes in a real
  WordPress install with at least one configured data source.
- `readme.txt` (wordpress.org format) and `readme.md` (GitHub) are both
  maintained by hand and can drift — check both when bumping the version.
