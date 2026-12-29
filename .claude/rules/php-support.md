# PHP and WordPress support: blocking

Since 4.0.0 the plugin requires PHP 8.2 and WordPress 6.0. Before merging (or proposing to mark ready) a PR that touches PHP code, the CI matrix, `Requires PHP`, `Requires at least` or the readme, check the rules below.

## What is supported

- **Supported** = the PHP versions still maintained by php.net at release time (https://www.php.net/supported-versions.php).
- **Tested today**: 8.2, 8.3, 8.4, 8.5 and 8.6. The `CI` workflow (`.github/workflows/ci.yml`) runs `php -l` on 8.2 to 8.6 and PHPCompatibility for `8.2-8.6`.
- **Floor**: 8.2 today; it becomes **8.3** in 2027 (when 8.2 leaves php.net security support). The 2027 version then drops 8.2 from the matrix, the readme and `init.php`.
- PHP 8.2 syntax and functions can be used freely. No guard for a WordPress function older than 6.0 (`determine_locale()`, `wp_timezone_string()`...).
- Vendored libraries may carry minimal, commented compat patches (`// PHP 8.x compat: ...`).

## Changing a minimum

- It only changes in an announced release, with a `changelog.txt` line and a `readme.txt` note (FAQ and Upgrade Notice).

## Keep consistent (all, same PR)

1. `readme.txt`: `Requires at least:`, `Requires PHP:` and the FAQ / Upgrade Notice wording.
2. `live-weather-station.php`: headers `Requires at least:` and `Requires PHP:`.
3. `init.php`: `LIVE_WEATHER_STATION_MINIMUM_WP_VERSION` and `LIVE_WEATHER_STATION_MINIMUM_PHP_VERSION`.
4. The CI matrix in `.github/workflows/ci.yml` (`php` and PHPCompatibility ranges) and `phpcs.xml.dist` (`testVersion`, `minimum_wp_version`).
5. `.claude/CLAUDE.md`: the Stack section.
6. The Requirements page of the handbook: https://weather.station.software/handbook/requirements/

## Before each release

Check https://www.php.net/supported-versions.php and, if a version entered or left the supported list, update the places above and the changelog. A new PHP release (8.7...) is added to the matrix as soon as `shivammathur/setup-php` supports it; its deprecations are fixed before the release that claims support.
