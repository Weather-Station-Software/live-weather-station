# CLAUDE.md

This file provides guidance to Claude Code when working with code in this repository.

## What this is

**Weather Station** (`live-weather-station`) — a WordPress plugin that displays
meteorological data from public or personal weather stations (Netatmo,
WeatherFlow, OpenWeatherMap, Pioupiou, and others) on a WordPress site, via
widgets and shortcodes (no block yet). Published on wordpress.org
(`live-weather-station`), maintained solo by Jason Rouet.

## Stack

- WordPress 6.0+, PHP 8.2+ since 4.0.0 (`Requires at least` and `Requires PHP`). PHP 8.2 to
  8.6 are tested by CI (`php -l` and PHPCompatibility `8.2-8.6`); the floor becomes 8.3 in
  2027. Policy in `.claude/rules/php-support.md`.
- No JS/CSS bundler — assets under `admin/{css,js}` and `public/{css,js,font}`
  are committed, minified copies included.
- Composer is for the development tools only (`phpcs`, `phpstan`, `phpunit`):
  the plugin has no runtime dependency. No `package.json` at the root: the ones in
  `tools/libraries/` only declare the bundled libraries to Dependabot (see `VENDOR.md`).
- No PSR-4 autoloader — `autoload.php` at the repo root implements a
  hand-rolled `spl_autoload_register` for the `WeatherStation\` namespace.
- Architecture is namespace-based (`WeatherStation\<Area>\<Sub>\ClassName`),
  not a global function-prefix convention — see Architecture below.

## Commands

Install the tools once with `composer install`, then run before pushing:

- `composer lint`: PHP syntax of every file.
- `composer phpcs`: WordPress coding standards and security rules. The code
  base is not clean yet: compare before and after, add no new alert.
- `composer phpstan`: static analysis in two passes, known alerts in
  `phpstan-baseline.neon`. The second pass (`phpstan-traits.neon.dist`) reads
  each trait through one class which uses it. PHPStan checks nothing in a trait
  given alone: never conclude from `phpstan analyse includes/traits/X.php`.
- `composer test`: the PHPUnit suite, which needs a WordPress install and an
  empty test database (see `CONTRIBUTING.md`).
- `composer test:multisite`: the same suite on a network, before a release.

The tests do not check how pages and charts look: open the changed screen in a
real WordPress install too.

## Architecture

- One-liner pointer to `.claude/ARCHITECTURE.md` for the full repo layout.
- Namespace root: `WeatherStation\` — every class lives under it
  (`WeatherStation\System\...`, `WeatherStation\UI\...`,
  `WeatherStation\Data\...`, etc.).
- Global names (functions, constants, public hooks) use the prefix
  `live_weather_station_` (constants: `LIVE_WEATHER_STATION_`), bootstrap
  functions included (`live_weather_station_run()`,
  `live_weather_station_activate()`...). Never a three-letter prefix: the
  wordpress.org guidance rejects it. Keep this for any new global name.
- Text-domain: `live-weather-station`.

## Files never to modify

- `wp-config*.php`.
- Generated files: every `.min.js` with a source next to it (rebuild with
  `.github/scripts/minify-js.sh`), `languages/*.pot` and `*.mo`, and the Changelog
  section of `readme.txt` (`.github/scripts/readme-changelog.sh`).
- Third-party plugins/dependencies.
- `wp-admin/**`, `wp-includes/**`, `vendor/**`, `node_modules/**` — also
  denied in `.claude/settings.json`.

## Git workflow

Default branch: `main`. Public repo (Weather-Station-Software org) — no
issue-first requirement.

One branch and one draft PR per version: `release/X.Y.Z`, PR titled with
the branch name. All the work of that version is committed there (no swarm of
independent PRs; external PRs are folded into it). When everything is ready
and verified: flip the PR to ready, merge, tag `X.Y.Z` (the `Release` workflow
creates a draft GitHub release), edit the notes, publish (this triggers the
wordpress.org deploy).

Issues fixed in a version stay open until its release: never close them by
hand after a merge into `release/X.Y.Z` (GitHub only closes them from `main`).
Add `closes Weather-Station-Software/live-weather-station#N` to the text of the
PR of the version instead, after reading its current text (several sessions
edit it). An issue goes there only when all of it is done and its milestone is
this version: otherwise split it, and give the rest its own issue in the right
milestone.

Always check which PR/branch is current before
assuming `main` is the most advanced code.

## Pointers

- **Always loaded**: `.claude/rules/security.md`, `.claude/rules/a11y.md`,
  `.claude/rules/changelog.md`, `.claude/rules/version-bump.md`,
  `.claude/rules/php-support.md`, `.claude/rules/comments.md` — blocking.
- **Architecture**: `.claude/ARCHITECTURE.md`.
- **Skills** (on demand, add as needed): none yet — list them here as
  they're created, don't duplicate their content in this file.
