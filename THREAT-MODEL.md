# Threat model: Live Weather Station
<!-- threat-model-format: 1 -->

## System
A WordPress plugin (PHP 8.2+, WordPress 6.0+) that collects data from personal weather stations and weather
services, stores it in its own tables, and shows it on the site through shortcodes, widgets, maps and public feeds
(YoWindow, Stickertags). It runs inside the site owner's WordPress, on a single site or on a multisite network.
The site owner operates it. `tests/`, `.github/`, `vendor/` dev packages and the files listed in `.distignore`
do not ship.

## Principals
- P1 Anonymous visitor: anyone on the internet. Controls: shortcode and widget AJAX requests (`admin-ajax.php`
  `nopriv` actions and their POST fields), `/get-weather/` feed URLs and query strings, request headers, client IP
  as seen by PHP. Trusted for: reading what the owner made public.
- P2 Remote data source: a weather service API, a station file on an HTTP or FTP server, an FTP server chosen in a
  station setting. Controls: every byte of the response, redirects, PASV replies, DNS answers of its own name.
  Trusted for: the values of its own station only.
- P3 Logged-in user without the manage capability (subscriber, author, editor). Controls: the same as P1, plus the
  authenticated `wp_ajax_` actions. Trusted for: nothing more than P1 in this plugin.
- P4 Site administrator on a multisite network who is not a super admin. Controls: every plugin setting of their
  site, station definitions (URLs, FTP hosts, local paths), configuration import files. Trusted for: their own
  site's data and the public internet; not for the server's file system or the network behind it.
- P5 Holder of the manage capability on a single site, or super admin (`live_weather_station_manage_capability()`,
  `manage_options` by default). Controls: everything in the plugin. Trusted for: everything, including local files
  and private addresses.

Deployment facts:
- Public internet site; the feed and the `nopriv` AJAX actions are reachable without login.
- Multisite with site administrators who are not super admins is supported. (assumed)
- A full-page cache plugin, a CDN or a reverse proxy may sit in front of the site, and may store any 200 response
  that does not ask not to be cached. (assumed)
- A persistent object cache may or may not exist; transients then live in `wp_options`. (assumed)
- Collection runs from WP-Cron or a system cron, without a logged-in user.
- Credentials may come from `wp-config.php` constants instead of options (`live_weather_station_config_credentials()`).

## Assets
- A1 Values of private stations and hidden modules: the owner chose not to publish them.
- A2 Service credentials: API keys, OAuth tokens and secrets, FTP and Basic-auth passwords in station settings.
- A3 The server's network position and file system: loopback, private and link-local addresses, cloud metadata,
  local files outside the WordPress uploads.
- A4 Site integrity: stored data, options, the admin's browser session (script injection).
- A5 Availability and size of the database: log rows, cache rows, transients.

## Wanted
- W1 A visitor or a remote source reads the values of a private station or a hidden module through any public
  output. Where: S1, S2. Why: A1 is the main promise of the visibility settings.
- W2 A P4 site administrator, a remote source or a redirect makes the server read a local file or reach a private,
  loopback or link-local address. Where: S3, S4. Why: A3 on shared hosting and networks.
- W3 A service credential leaves the server: in a page, a feed, an export, a log row or a redirect to another
  origin. Where: S1, S3, S4, S5. Why: A2.
- W4 Script injection from station names, remote data or shortcode attributes into a page or the admin. Where: S1,
  S2, S5. Why: A4.
- W5 Anonymous requests that make the plugin write rows without a bound (logs, caches, transients, counters).
  Where: S1, S2. Why: A5. (assumed)
- W6 A cache keeps serving a public output after the owner made it private or deleted the station. Where: S1, S2,
  S5. (assumed)

## Not wanted
- N1 The OpenWeatherMap map key that the public maps send to every visitor. Reason: by design, the settings screen
  says so and offers a dedicated map key. Source: `admin/partials/ConnectOpenWeatherMap.php`.
- N2 The shared Netatmo and Ambient application keys shipped in the plugin. Reason: accepted risk, the owners keep
  them and invite each site to register its own application. Source: owner decision, release 4.0.0.
- N3 Anything that needs P5: a single-site administrator or a super admin can already run code through WordPress.
- N4 A remote source (P2) that sends bad values for its own station or stops its own collection. Reason: it already
  decides what the station gets.

## Validation
- V1 A finding names the principal (P1 to P5), the request or the stored setting it controls, and the path from the
  entry point to the operation, with file and symbol for each step.
- V2 A visibility finding names the output and the station or module setting (private, hidden) that it ignores.
- V3 A finding that depends on a deployment fact (page cache, object cache, proxy, multisite) names it, and is
  judged against the deployment facts above, not reported back as an open question.
- V4 Check with the suites: `composer test` (single site) and `composer test:multisite` (network); the network rules
  are in `tests/integration/MultisiteTest.php`, the visibility rules in `tests/integration/VisibilityAndRequestsTest.php`.

## Surfaces
### S1 Public shortcodes, widgets and their AJAX actions
- paths: `public/**`, `includes/classes/Widget*.php`, `includes/traits/DataOutput.php`, `includes/classes/Map*.php`,
  `includes/classes/SystemPluginCore.php`, `functions.php`
- reached by: P1, P3
- input: AJAX POST fields (station, module, measurement, period, mode), shortcode attributes written by editors,
  widget instances
- invariants:
  - I1 Every public output checks the station and the module before it reads values. Enforced: `functions.php`
    `live_weather_station_visitor_may_see`, `live_weather_station_station_is_public`;
    `includes/classes/WidgetBase.php` `visibility_attributes`.
  - I2 Every list of modules sent to a visitor drops the hidden ones. Enforced: `functions.php`
    `live_weather_station_filter_hidden_modules`.
  - I3 Each `nopriv` action is rate limited per client, and the number of new counters is bounded. Enforced:
    `functions.php` `live_weather_station_public_rate_limit`, `live_weather_station_rate_limit_new_counter_allowed`,
    `live_weather_station_shared_rate_count`.
  - I4 Cache entries are keyed by what the visitor may see (`|all` or `|public`), and public cache writes are
    budgeted. Enforced: `includes/traits/DataOutput.php` `get_widget_data`; `includes/system/Cache.php`
    `public_write_allowed`.
  - I5 Outputs meant for administrators ask page caches not to store them. Enforced: `functions.php`
    `live_weather_station_do_not_cache`.
- sinks: HTML and JSON output, cache and transient writes, log rows.

### S2 Public feeds (`/get-weather/`)
- paths: `includes/classes/PageStandalone*.php`, `includes/classes/StationHelper.php`
- reached by: P1
- input: feed path and query string (station guid, format)
- invariants:
  - I6 A feed answers only for a public station with the feed turned on, and leaves out hidden modules. Enforced:
    `includes/classes/PageStandaloneStickertagsGenerator.php`, `PageStandaloneYowindowGenerator.php`;
    `functions.php` `live_weather_station_filter_hidden_modules`.
  - I7 A feed response is not stored by page caches. Enforced: `functions.php` `live_weather_station_do_not_cache`.
  - I8 Request errors from visitors are rate limited before they are logged. Enforced:
    `includes/classes/PageStandaloneFramework.php` `may_log_request_error`, `error`.
- sinks: text and XML output, log rows.

### S3 Fetching station data (HTTP, FTP, local files)
- paths: `includes/libraries/file/**`, `includes/libraries/piou/**`, `includes/traits/*StationClient.php`,
  `includes/traits/*PluginBaseClient.php`, `includes/classes/Weather*Collector.php`
- reached by: P2 (responses), P4 and P5 (station settings)
- input: station URLs, FTP hosts and paths, local paths, remote responses, redirects, PASV replies
- invariants:
  - I9 Every URL and every redirect hop is checked before the request, and the connection is pinned to the checked
    address. Enforced: `includes/libraries/file/Fetcher/FileGetContentsFetcher.php` `validate`, `reject_link_local`,
    `pin`, `http_get`.
  - I10 FTP data connections go to the control host, never to the address of a PASV reply; no FTP read without cURL. Enforced:
    `FileGetContentsFetcher.php` `ftp_get`, `ftp_available`.
  - I11 A restricted user (P4, or a sub-site collection) reaches only public addresses and no local file. Enforced:
    `FileGetContentsFetcher.php` `restricted_user`, `check_local_path`.
  - I12 Service APIs are called through `wp_safe_remote_get`. Enforced: `includes/libraries/piou/Fetcher/WPFetcher.php`.
  - I13 Responses are bounded in size. Enforced: `FileGetContentsFetcher.php` `MAX_SIZE`.
- sinks: outgoing connections, file reads, parsed values stored in the plugin tables.

### S4 Configuration import and export
- paths: `admin/SystemPluginAdmin.php`, `includes/traits/DBQuery.php`, `includes/traits/SystemOptionsHandling.php`
- reached by: P4, P5
- input: imported configuration files (stations, modules, maps, options)
- invariants:
  - I14 Table keys are normalized before any check. Enforced: `includes/traits/DBQuery.php` `canonical_table_rows`.
  - I15 Only the network administrator imports a station that reads a local file or a private address. Enforced:
    `admin/SystemPluginAdmin.php` `imported_local_files_allowed`.
  - I16 Imported integer options get the bounds of the settings screens. Enforced:
    `includes/traits/SystemOptionsHandling.php` `imported_int_ranges`.
  - I17 Exports without credentials strip the userinfo of service ids. Enforced: `includes/traits/DBQuery.php`
    `strip_service_credentials`.
  - I18 Import and station deletion empty the frontend and page caches. Enforced: `includes/system/Cache.php`
    `flush_frontend`, `purge_page_caches`.
- sinks: plugin tables, options.

### S5 Administration screens, OAuth and background jobs
- paths: `admin/**`, `includes/classes/SystemPluginCore.php`, `includes/system/**`, `includes/classes/Weather*Pusher.php`,
  `includes/classes/HistoryCleaner.php`
- reached by: P3 (authenticated AJAX), P4, P5
- input: settings forms, `admin_post_` and `wp_ajax_` actions, OAuth callback query strings
- invariants:
  - I19 Every admin action checks the manage capability and a nonce. Enforced: `admin/SystemPluginAdmin.php`
    `get_manage_options_cap`, `check_admin_referer`.
  - I20 The Netatmo OAuth callback accepts only a single-use random state bound to the user. Enforced:
    `admin/SystemPluginAdmin.php` `netatmo_oauth_callback`.
  - I21 Background jobs update only the fields they own, never the whole station row. Enforced:
    `includes/traits/DBStorage.php` `update_station_fields`.
- sinks: options, plugin tables, outgoing pushes to services.

## Global invariants
- G1 Credentials are never printed in a page, a feed, a log row or an export without credentials.
- G2 Every value from a remote source or a station name is escaped at output (`esc_html`, `esc_attr`, `wp_json_encode`).
