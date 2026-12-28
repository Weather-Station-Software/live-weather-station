=== Weather Station ===
Contributors: jaz_on
Tags: weather, openweathermap, netatmo, weatherflow, weatherstation
Requires at least: 6.0
Tested up to: 7.2
Requires PHP: 8.2
Stable tag: 4.0.0-beta.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html
Donate link: https://buymeacoffee.com/jasonrouet

Display on your WordPress site, in many elegant ways, the meteorological data collected by public or personal weather stations.

== Description ==
Weather Station is a plugin that allows you to display, on your WordPress site, meteorological data from weather stations you have access to. It provides full support for [many models of weather stations and for free or paid services](https://weather.station.software/handbook/technical-specifications/)&hellip;
Whether you own a weather station or not, you can enjoy the power of Weather Station!

You can find many demos and documentation on the [official website](https://weather.station.software/).

= Simple and efficient =
The use of Weather Station requires no knowledge of programming and does not require writing code.
Just set it and insert (in a page or an article) the provided shortcodes. And it works!

= How does it work? =
Once you have connected the plugin to your weather stations (via the dashboard of your WordPress site), the data you have access to is collected regularly and stored in the database of your WordPress site.
The various controls and viewers now will get their data from this database with the certainty of having fresh and cached data.

To see all available widgets, controls and viewers, please take a look at the [live demo](https://weather.station.software/weather-station-in-action/).


= Supported devices & services =
Weather Station supports:

* the Netatmo station (all modules)
* the Netatmo *Healthy Home Coach*
* the Pioupiou wind stations (V1 & V2)
* the WeatherFlow stations (Tempest, Sky & Air)
* all stations published on Ambient Weather Network
* all stations published on WeatherLink Network
* ThingSpeak channels, public or private (you choose the measurement carried by each field)
* all stations supported by software like Cumulus, Weather Display, WeeWX, etc. (so, yes, stations from Davis, La Crosse, Oregon Scientific, RainWise, etc. are supported)
* all stations supported by software like WeatherLink, WsWin32, MeteoBridge (with stickertags export)
* all geolocation from OpenWeatherMap
* air quality (index, fine particles and gases) from OpenWeatherMap, for the stations which have coordinates

If you want, Weather Station can send outdoor data to the following services:

* [PWS Weather](https://www.pwsweather.com/)
* [WOW-BE](https://wow.meteo.be/)
* [OpenWeatherMap](https://openweathermap.org/)

Sharing with Weather Underground is not available in this version.

= Instructions =
You can find a more in-depth description and instructions to configure [in the handbook](https://weather.station.software/handbook/).

= Support =
This plugin is free and provided without warranty of any kind. Use it at your own risk, I'm not responsible for any improper use of this plugin, nor for any damage it might cause to your site. Always backup all your data before installing a new plugin.
- Community support [via the support forums on wordpress.org](https://wordpress.org/support/plugin/live-weather-station/)

= Contribution =
- Active development of this plugin [is handled on GitHub](https://github.com/Weather-Station-Software/live-weather-station). Pull requests are highly appreciated!
- If you want to help us translate "Weather Station" into your language, [you can do so on WordPress Translate.](https://translate.wordpress.org/projects/wp-plugins/live-weather-station/)

= Credits =
- Current maintainer (since v3.8.12): [Jason Rouet](https://jasonrouet.com/), WordPress developer and consultant
- Original author: [Pierre Lannoy](https://profiles.wordpress.org/pierrelannoy/) (see props.txt for more details)

= Bundled libraries =
Weather Station ships these front-end libraries, all free software, loaded only on the pages that need them:
- Leaflet 1.9.4 (maps), and Leaflet 1.4.0 only on the pages which show a Windy map, because the Windy API requires this version (on such a page, the other maps use Leaflet 1.4.0 too). Map popups only show text escaped by Weather Station.
- d3 3.5.17 and d3 4.13.0, NVD3 1.8.5, Cal-Heatmap 3.6.2, colorbrewer, d3-scale-radial (charts)
- SteelSeries 0.14.16, Tween.js, Raphaël 2.1.4 and JustGage (gauges)
- spin.js 2.3.2 (loading indicator)
- Font Awesome Free 7.3.1 (icons, fonts in woff2 format), Weather Icons 2.99
- DSEG7 by keshikan (LCD displays, SIL Open Font License 1.1, https://github.com/keshikan/DSEG)

Weather Station also bundles, in PHP, a modified copy of the Netatmo PHP SDK (https://github.com/Netatmo/Netatmo-API-PHP, in includes/libraries/netatmo/). The SDK repository has no licence file. It is distributed under the licence that Netatmo's API terms (https://dev.netatmo.com/legal) grant "to use the Netatmo APIs (Netatmo Smart Home API and Netatmo Weather API) in order to develop and distribute applications that interoperate with Netatmo's products and services". See includes/libraries/netatmo/README.md for the origin, the changes and the full clause.

= Support the Development =
Weather Station is completely free and open source, but your support helps maintain and improve it!

Your sponsorship enables:
- Security updates and WordPress compatibility
- Purchase or upgrade of weather station hardware for testing (the maintainer does not own devices for every brand/model)
- Testing across a wide range of station models and services
- New features and continuous improvements
- Better documentation and user support
- Optional external contributors for specialized tasks

- Buy Me a Coffee: https://buymeacoffee.com/jasonrouet

You can also help by reporting bugs, translating, or sharing the plugin with others.


== Installation ==

= From your WordPress dashboard =

1. Visit 'Plugins > Add New'.
2. Search for 'Weather Station'.
3. Click on the 'Install Now' button.
4. Activate Weather Station.

= From WordPress.org =

1. Download Weather Station.
2. Upload the `live-weather-station` directory to your `/wp-content/plugins/` directory, using your favorite method (ftp, sftp, scp, etc...).
3. Activate Weather Station from your Plugins page.

= From GitHub =

1. Download `live-weather-station.zip` from the [latest release](https://github.com/Weather-Station-Software/live-weather-station/releases/latest) of the repository.
2. In 'Plugins > Add New Plugin', click 'Upload Plugin' and choose the file.
3. Activate Weather Station.

Use the latest release only: the older versions do not have the security fixes of version 4.0.0.

= Once Activated =

1. Visit 'Weather Station' in the left-hand menu of your WP Admin to adjust settings.
2. Enjoy!

== External services ==

Every call to a third party service is under the control of the administrator of the site. Weather Station does not track or monitor its users or the visitors of the site, and it contacts no weather platform by itself: a call exists only because the administrator, on his own initiative, connected a weather platform or a device to display its data, chose to share a station, selected a map provider, or subscribed to the newsletter. A service which is not configured is never contacted. Weather Station needs no service of its own to work: the project runs no server, no account and no subscription for it. Two small reads, which do not depend on a station and which the plugin does not need to work, are described in the last part: the public RSS feed of the blog of the project (only after you agree, from the dashboard) and the translation level of your language, asked to WordPress.org, which every WordPress site already contacts. The plugin does not send any data about the visitors of your site to the weather services: they only receive what is described here, from your server. For the map providers, it is the browser of your visitors which contacts them.

= Weather services which provide your measurements =

Netatmo and Netatmo Healthy Home Coach (api.netatmo.com): reads the measurements of your stations. Your server sends the client id and secret of your Netatmo application and its access and refresh tokens at each collection (every few minutes), and when you connect. When you click "Connect with Netatmo", your browser goes to the authorization page of Netatmo and comes back. [Terms](https://legals.netatmo.com/?goto=terms), [developer terms](https://dev.netatmo.com/legal), [privacy policy](https://legals.netatmo.com/?goto=privacy).

WeatherFlow Tempest (swd.weatherflow.com): reads your station. Your server sends the station id and your personal access token at each collection. [Terms](https://help.tempest.earth/hc/en-us/articles/206504298-Terms-Conditions-for-Non-Commercial-Services), [privacy policy](https://tempest.earth/privacy-policy/).

WeatherLink by Davis Instruments (api.weatherlink.com): reads your station. Your server sends the identifier of the device, the owner password and the API token (version 1 of the API only accepts them in the address) at each collection. [Service agreement](https://www.davisinstruments.com/pages/service-agreement), [privacy policy](https://www.davisinstruments.com/policies/privacy-policy).

ThingSpeak by MathWorks (api.thingspeak.com): reads the last entry of the channel you add as a station. Your server sends the channel id, with its read API key when the channel is private, at each collection, and when you add or edit the station. [Terms](https://www.mathworks.com/company/aboutus/policies_statements/online-services-agreement.html), [privacy policy](https://thingspeak.mathworks.com/pages/privacy).

Ambient Weather (api.ambientweather.net): reads your station. Your server sends your application key and your API key at each collection (sites connected before 4.0.0 keep the shared key of the plugin for now). [Terms](https://ambientweather.com/terms), [privacy policy](https://privacy.nkhome.com/privacy-policy).

Pioupiou / OpenWindMap (api.pioupiou.fr): reads the public data of a station. Your server sends the id of the station at each collection (no account, no key). The service publishes no terms or privacy page.

OpenWeatherMap (api.openweathermap.org): reads the current weather of a place, and the air quality at each of your stations which has coordinates. Your server sends your API key and the place (identifier or coordinates) at each collection, and your API key and the coordinates of these stations once an hour for the air quality. The data of the maps layers is requested by the browser of your visitors (see below). [Terms](https://openweathermap.org/terms), [privacy policy](https://openweather.co.uk/privacy-policy).

BloomSky stopped its service in 2022: the plugin does not contact it anymore.

= Services which receive your measurements (sharing) =

Only if you enable the sharing of a station, at each upload (every few minutes), your server sends the measurements of the station with its identifier and its key or password to:

* PWS Weather (www.pwsweather.com): [terms](https://www.xweather.com/terms-of-use), [privacy policy](https://www.xweather.com/privacy).
* WOW-BE (wow.meteo.be): [disclaimer](https://wow.meteo.be/en/disclaimer-en/). The service publishes no privacy page.
* OpenWeatherMap (openweathermap.org): [terms](https://openweathermap.org/terms), [privacy policy](https://openweather.co.uk/privacy-policy).

= Stations you declare yourself =

For the Clientraw, Realtime and Stickertags stations, your server reads the address you give, at each collection. It can be your own server or any public station feed.

= Maps =

A map loads its tiles or its script from the provider you choose. It is the browser of the visitor which contacts the provider: the provider receives the IP address and the user agent of the visitor, and, for the providers which need a key, the key of your site in the address of the tiles. The plugin loads nothing from these providers on a page without a map.

* OpenStreetMap tiles: [tile usage policy](https://operations.osmfoundation.org/policies/tiles/), [privacy policy](https://osmfoundation.org/wiki/Privacy_Policy).
* CARTO basemaps: [legal](https://carto.com/legal/), [privacy policy](https://carto.com/privacy/index.html).
* Mapbox: [terms](https://www.mapbox.com/legal/tos), [privacy policy](https://www.mapbox.com/legal/privacy).
* MapTiler: [terms](https://www.maptiler.com/terms/), [privacy policy](https://www.maptiler.com/privacy-policy/).
* Thunderforest: [terms](https://www.thunderforest.com/terms/), [privacy policy](https://www.thunderforest.com/privacy/).
* OpenWeatherMap weather layers (tile.openweathermap.org, with your key for the maps, or your OpenWeatherMap API key if you did not set one): [terms](https://openweathermap.org/terms), [privacy policy](https://openweather.co.uk/privacy-policy).
* Stadia Maps (Stamen maps): [terms](https://stadiamaps.com/terms-of-service/), [privacy policy](https://stadiamaps.com/privacy/privacy-policy/).
* Windy (script api.windy.com, only on a page with a Windy map, with your Windy key): [terms](https://account.windy.com/agreements/windy-terms-of-use), [privacy policy](https://account.windy.com/agreements/windy-privacy-policy).

= The project and WordPress.org =

Newsletter (Mailchimp): only if you subscribe from the plugin screens, the e-mail address you type is sent to the Mailchimp list of the project. [Terms](https://mailchimp.com/legal/terms/), [privacy policy](https://www.intuit.com/privacy/statement/).

News of the project: the dashboard of the plugin shows the latest articles of the public RSS feed of the blog of the project, https://weather.station.software/feed/, like the news boxes of the WordPress dashboard do. It is a plain feed, read with the feed functions of WordPress (WordPress keeps the answer in cache). Nothing is requested until an administrator clicks the button of the news box of the dashboard of the plugin, and the same box lets you stop it at any time. Nothing is sent but the usual request, so the site of the project sees the address of your server.

Translations (WordPress.org): WordPress.org is the platform every WordPress site already contacts for its updates and language packs. WordPress itself downloads the language packs of the plugin. The screens of the plugin also ask translate.wordpress.org, the translation platform of WordPress.org, for the translation level of your language (the slug of the plugin is sent), and download the unfinished translation of your language from it if you turn on partial translations in the settings. [Privacy policy](https://wordpress.org/about/privacy/).

== Frequently Asked Questions ==

= What are the requirements for this plugin to work? =

You need **WordPress 6.0** and at least **PHP 8.2**. See full [requirements](https://weather.station.software/handbook/requirements/).

PHP 8.2 to 8.5 are tested with every release. If your site runs an older PHP, ask your host to upgrade before installing 4.0.0: the plugin will not activate.

= Can this plugin work on multisite? =

Yes. You can install it via the network admin plugins page, then either network activate it or activate it on a site by site basis. When network activated, the plugin is set up on every site, including the ones created afterwards.

= Where can I get support? =

Support is provided via [the plugin's official support forum here on wordpress.org](https://wordpress.org/support/plugin/live-weather-station/).

= Where can I find documentation? =

You can find instructions [here](https://weather.station.software/handbook/).

= Where can I report a bug? =
 
You can report bugs and suggest ideas [via the Github repository](https://github.com/Weather-Station-Software/live-weather-station/issues).

= Where do I report security bugs found in this plugin? =
Please report security bugs found in the source code of the Weather Station plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/wordpress/plugin/live-weather-station).
The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.
Alternatively, you can also [contact me directly by email](mailto:weather@station.network).

= Where are the credentials of the weather services stored? =
The passwords and access tokens that the plugin needs to talk to the services (for example the Netatmo tokens, or the identifiers used to share your data with PWS Weather or WOW-BE) are stored in the database of your site, in clear, like the secrets stored by WordPress itself and by most plugins. The configuration export only contains them if you tick the option to include the credentials.
Protect your database and its backups like you protect your site. When a service gives you a key dedicated to your station or to an application, use it instead of the password of your main account: if it leaks, you can replace it without changing your account password.

To keep the keys of the services out of the database, define them in `wp-config.php`, before the line `/* That's all, stop editing! */`. Each constant has the name of the option in upper case, for example:

`define( 'LIVE_WEATHER_STATION_OWM_APIKEY', 'your-key' );`

Available constants: `LIVE_WEATHER_STATION_NETATMO_CLIENT_ID`, `LIVE_WEATHER_STATION_NETATMO_CLIENT_SECRET`, `LIVE_WEATHER_STATION_NETATMOHC_CLIENT_ID`, `LIVE_WEATHER_STATION_NETATMOHC_CLIENT_SECRET`, `LIVE_WEATHER_STATION_AMBIENT_KEY`, `LIVE_WEATHER_STATION_AMBIENT_APPLICATION_KEY`, `LIVE_WEATHER_STATION_OWM_APIKEY`, `LIVE_WEATHER_STATION_OWM_TILES_APIKEY` (OpenWeatherMap key for the maps), `LIVE_WEATHER_STATION_WINDY_APIKEY`, `LIVE_WEATHER_STATION_THUNDERFOREST_APIKEY`, `LIVE_WEATHER_STATION_MAPBOX_APIKEY`, `LIVE_WEATHER_STATION_MAPTILER_APIKEY`, `LIVE_WEATHER_STATION_STADIA_APIKEY`. A value defined there always wins: the settings show it as defined in `wp-config.php`, the copy stored in the database is deleted, and it is never exported. If you remove the constant later, enter the key again in the settings. The Netatmo tokens and the credentials of each station (sharing with PWS Weather or WOW-BE, WeatherFlow token) stay in the database.

= Is the API key of my maps visible on my site? =
Yes. The maps are drawn by the browser of your visitors, which downloads the tiles directly from the map service (Mapbox, Maptiler, Thunderforest, OpenWeatherMap, Windy, Stadia) with your key in the address, so anyone can read it in the code of the page. It is the same for every map plugin. Use a key restricted to your domain name, as these services let you do in their dashboard: the key then only works on your site. For OpenWeatherMap, you can also set a second key for the maps only (Settings, Services), so that the key used to collect your data is not sent to your visitors.

= What do I have to do after updating to 4.0.0? =
It depends on the services you use:

* Netatmo and Healthy Home Coach (Settings, Services): connect again with your own application, as described in the next question. The keys provided by the plugin will be removed in the near future.
* Ambient Weather (Settings, Services): disconnect, then connect again with your own application key. The shared key will be removed in the near future.
* WOW: the Met Office service is replaced by WOW-BE. Register your station again on [wow.meteo.be](https://wow.meteo.be/), then enter its new station ID and authentication key in the sharing settings of your station.
* WeatherFlow: edit each station saved without a personal access token and enter yours. Only the stations of your own account can be read.
* Stamen maps (Settings, Services): enter a Stadia Maps key.

The stations you already have stay public. A station added after the update is private until you tick its "Public" box.

= How do I connect Netatmo to my site? =
Netatmo no longer accepts a login with a password from a plugin, so each site uses its own Netatmo application. Create one on [dev.netatmo.com/apps](https://dev.netatmo.com/apps) (free, with your Netatmo account), then in Weather Station, Settings, Services, Netatmo:
1. Copy the "Redirect URI" shown by the plugin and paste it in the settings of your Netatmo application.
2. Paste the Client id and the Client secret of your application in the plugin.
3. Click "Connect with Netatmo", sign in on the Netatmo page and accept: you come back to your site, connected.

If you prefer, you can paste a refresh token of your application instead (second button). The connections made with previous versions still use the Netatmo key provided by the plugin. This key will be removed in the near future, and Netatmo may refuse it before. Follow the steps above to connect again with your own application.

= What is the admin analytics shortcode? =
The Analytics screens of the plugin (API quotas, events, cache, database, scheduled tasks) are drawn by the shortcode `[live-weather-station-admin-analytics item="quota" metric="service_short"]` (and its variants). It shows internal statistics of your site, so it only displays something to an administrator: for any other visitor it returns nothing. You can put it in a page to see these charts on the front of your site, but do not publish it on a page that is served to visitors through a full-page cache (cache plugin, host cache, CDN page cache): if the page is cached while an administrator is logged in, the charts would be kept in the cache and shown to everyone. Exclude that page from the cache, or keep these statistics in the Analytics screens of the dashboard.

= Can I show two Windy maps on the same page? =
No. The Windy library looks for one element with the identifier `windy` and refuses to start without it, so it can only draw one map per page. Use one Windy map per page, and a map of another provider (Mapbox, MapTiler, OpenWeatherMap...) for the others.

= Why do my visitors see nothing of a station? =
Each station has a "Public" box in the Visibility box of its screen. When it is not ticked, the visitors of the site see nothing of this station: its shortcodes, widgets, charts, controls, maps and public feeds stay empty, and an unknown station and a private one cannot be told apart. You, as an administrator, always see everything, so the previews keep working. The stations which existed when you updated to 4.0.0 are public; a station added afterwards is private until you tick the box. If your site uses a full-page cache, do not let it keep pages rendered while an administrator is logged in: such a page would show the station to everyone.

= Can I show a station only to some people, with private pages? =
Yes, you can combine the "Public" box with the private pages of WordPress, but they do not protect the same thing:

* A **private page** (or a password protected page) of WordPress hides the page itself, with the shortcodes and widgets it contains, from the people who are not allowed to read it. It is the right tool to show a page of weather data only to the members of your site, to the editors, or to the people who know a password.
* The **"Public" box** of the station decides if the data of the station can be read by the visitors at all. Tick it off and only the administrators see the station, on any page.

A private page does not hide the data requests made by the browser: someone who knows the identifier of a public station could still ask them directly. So use a private page to choose who sees a page, and untick "Public" when the data itself must stay private. Note that a station which is not public is shown to the administrators only: a member who is not an administrator sees nothing of it, even on a private page.

= Are the exports of the plugin protected? =
The exports (configuration, data) are stored in the folder `wp-content/uploads/live-weather-station/`. Their names contain a random identifier, the plugin never shows their address, and an administrator downloads them through a protected link. In addition the plugin protects the folder for Apache (`.htaccess`) and IIS (`web.config`). nginx ignores these files: if your site runs on nginx, add this to its configuration and reload it:

`location ^~ /wp-content/uploads/live-weather-station/ { deny all; }`

The Site Health screen of WordPress (Tools, Site Health) tells you if the folder can be read from the web.

= Can a station be on my local network? =
Yes. The stations which are read from a file or a feed (Clientraw, Realtime, Stickertags) can be at an address of your local network (192.168.x.x, 10.x.x.x, a name of your LAN), because many personal stations live there. For this reason the plugin does not block private addresses when it reads a station: only an administrator can add a station, so only enter addresses you trust.

On a network of sites (multisite), only the network administrator can set such a station or a file of the server, and only the main site collects it; the filter `live_weather_station_sites_reach_server_network` lets the other sites collect theirs.

A file of the server must be in the WordPress folder; the filter `live_weather_station_file_allowed_folders` adds other folders.

= My site is behind a CDN or a reverse proxy: do the request limits still work? =
The plugin limits the number of requests per minute that a visitor can make to its live controls, charts and feeds (see "Public requests limit" in the system settings: 120 per minute on the controls and charts, 60 on the feeds by default, 0 removes a limit). A visitor is identified by the address the server sees. Behind a CDN or a reverse proxy (Cloudflare, a load balancer...) this address is the one of the proxy, so all your visitors would share the same counter. In that case give the plugin the real address of the visitor, with a few lines in a small plugin or in the functions.php of your child theme. Example for Cloudflare:

`add_filter( 'live_weather_station_public_rate_limit_ip', function ( $ip ) { return isset( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ? $_SERVER['HTTP_CF_CONNECTING_IP'] : $ip; } );`

Only use a header that your proxy sets itself and that visitors cannot forge: the plugin never trusts forwarded headers by default. The other filters are `live_weather_station_public_rate_limit` (the limit, 0 disables it) and `live_weather_station_public_rate_window` (the length of the window in seconds, 60 by default).

= Are there some paid services or limitations? =
NO. Weather Station is a free software. That means you (the users) have the freedom to run, copy, distribute, study, change and improve the software.
Although it is not free of charge for its maintainer, I'd rather have your help to improve the plugin's code than receive money to pay for my coffee or beers. 🫶

== Changelog ==

= 4.0.0 =

**Before you update**

* **Changed** · The icons come from Font Awesome 7.3.1 only. Font Awesome 4 is no longer shipped nor supported: a site set to it, which was the default, moves to version 7 on its own. If your theme or your content uses the Font Awesome 4 icons loaded by the plugin (class "fa"), load them from your theme.
* **Improved** · Weather Station now requires PHP 8.2 and WordPress 6.0, the versions it is tested with (PHP 8.2 to 8.5).
* **Improved** · A new Ambient Weather connection needs the application key of the site; the shared keys still used by older Netatmo, Healthy Home Coach and Ambient connections are announced as removed in the near future.
* **Improved** · The keys built in the plugin are only used by the Netatmo connections made before this version, which should be made again with your own application: Netatmo may refuse these keys at any time, and they will be removed in the near future.
* **Improved** · A notice on the dashboard and on the screens of the plugin asks to connect Netatmo again while a connection still uses the shared keys.
* **Fix** · WOW uploads now target WOW-BE (wow.meteo.be), which replaces the Met Office WOW; a notice asks you to register your station again and enter its new station ID and authentication key.
* **Fix** · WeatherFlow stations are read with the personal access token of their owner (WeatherFlow no longer lets you read the stations of other people); stations saved without a token show a clear message.
* **Fix** · BloomSky, stopped in 2022, is no longer offered when adding a station; existing BloomSky stations are marked as no longer available, are no longer requested and keep their stored data.
* **Fix** · Stamen maps load again: the tiles are now served by Stadia Maps, which needs an API key (new "Stadia Maps (Stamen)" box in the Services settings); the Toner Hybrid and Terrain (classical) styles, which have no raster version anymore, are removed.
* **Improved** · The Windy settings and help now state that a Windy Professional key is required in production (the free Testing version is not allowed).
* **Removed** · The Navionics map type and its API key setting, as the Navionics Web API v2 is retired; existing Navionics maps are displayed with OpenStreetMap and the stored key is deleted on update.
* **New** · Each station has a "Public" setting (Visibility box). A station which is not public shows nothing to the visitors of the site (shortcodes, widgets, charts, controls, maps and feeds); the administrators always see everything. The stations which exist when you update stay public; a station added afterwards is private until the box is ticked.
* **New** · The live controls and charts (120 requests per minute and per visitor) and the /get-weather/ feeds (60) now have a request limit, also on updated sites; both can be changed in the system settings and 0 removes the limit. A visitor over the limit receives a 429 answer with a Retry-After header; users who can edit posts are not limited. Behind a CDN or a proxy, visitors may share the same counter (see the readme).
* **Changed** · The configuration export no longer contains the keys, tokens and passwords; the "Export Configuration with Credentials" button includes them.
* **Changed** · Deleting the plugin from WordPress now removes its settings, service keys, tokens and widgets (it removed nothing before). The data tables are kept unless "keep tables" is unchecked.
* **Fix** · In a network, a site administrator can no longer set or import a station which reads a local file or a private address. On a site other than the main site, existing stations of this kind are no longer collected unless the filter `live_weather_station_sites_reach_server_network` allows it.
* **Changed** · The local file of a station must be in the WordPress folder (for example in wp-content/uploads); the live_weather_station_file_allowed_folders filter adds other folders.
* **Changed** · An internationalized domain name in the address of a station file has to be typed in its xn-- form.
* **Changed** · A station file is read up to 2 MB.
* **Changed** · The internal statistics shortcode (live-weather-station-admin-analytics) and the Weather Station widget of the WordPress dashboard are only displayed to the users who can manage the plugin.
* **Improved** · Global functions, constants and hooks now carry the unique prefix `live_weather_station_` (wordpress.org naming rules). The filter `lws_manage_options_capability` is renamed `live_weather_station_manage_options_capability`; the old name is still honoured.
* **Improved** · The languages and statistics shortcodes, the flags and the "Display plugin statistics" setting (with its daily task reading WordPress.org) are removed: they only served the plugin website, which now has them itself; the two shortcodes still exist but display nothing, and the plugin is 3 MB lighter.
* **Changed** · The changelog shortcode (live-weather-station-changelog) is removed: it only served the plugin website, which now shows the changelog itself; the Changelog screen of the plugin does not need it.
* **Improved** · The public CDN option (jsDelivr) is removed: scripts and styles are always served by the plugin itself.
* **Improved** · The plugin no longer forces its own automatic update. Sites that relied on it (the default) are moved to the automatic update setting of WordPress, visible and changeable on the Plugins screen. On a multisite this setting is the one of the whole network, and the network administrator can change it at any time.
* **Improved** · The PHP configuration screen (phpinfo) and the hoster lookup through ip-api.com (plain HTTP only) are removed.

And every other change of this version, grouped by theme, in the [full changelog](https://weather.station.software/handbook/changelog/).

== Upgrade Notice ==

= 4.0.0 =
Weather Station now requires PHP 8.2 and WordPress 6.0. On an older PHP or WordPress, keep 3.8.x until your host upgrades.

After updating: connect Netatmo again with your own application, register your station again on WOW-BE, enter your WeatherFlow token, add a Stadia Maps key for the Stamen maps. A station added from now on is private by default. Details in the FAQ.

Please, see [full changelog](https://weather.station.software/handbook/changelog/) and [requirements](https://weather.station.software/handbook/requirements/).

== Screenshots ==

To see Weather Station in action, please take a look at the [live demo](https://weather.station.software/weather-station-in-action/).
