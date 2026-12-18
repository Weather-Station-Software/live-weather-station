[![New WordPress.org release](https://github.com/Weather-Station-Software/live-weather-station/actions/workflows/deploy-new-release.yml/badge.svg)](https://github.com/Weather-Station-Software/live-weather-station/actions/workflows/deploy-new-release.yml)
[![License: GPLv2](https://img.shields.io/badge/License-GPL_v2-blue.svg)](https://www.gnu.org/licenses/old-licenses/gpl-2.0.en.html)



# Weather Station
- Contributors: jaz_on
- Tags: weather, openweathermap, netatmo, weatherflow, weatherstation
- Requires at least: 4.9
- Tested up to: 7.1
- Requires PHP: 7.1
- Stable tag: 3.8.14
- License: GPLv2 or later
- License URI: https://www.gnu.org/licenses/gpl-2.0.html
- Donate link: https://buymeacoffee.com/jasonrouet

Display on your WordPress site, in many elegant ways, the meteorological data collected by public or personal weather stations.

## Description
Weather Station is a plugin that allows you to display, on your WordPress site, meteorological data from weather stations you have access to. It provides full support for [many models of weather stations and for free or paid services](https://weather.station.software/handbook/technical-specifications/)&hellip;
Whether you own a weather station or not, you can enjoy the power of Weather Station!

You can find many demos and documentation on the [official website](https://weather.station.software/).

## Download without WordPress.org
The plugin is not available on WordPress.org at the moment. Each release of this repository carries a ready to install zip, with the same files as the WordPress.org package:

[Download the latest version](https://github.com/Weather-Station-Software/live-weather-station/releases/latest/download/live-weather-station.zip)

Use the latest release only: the older versions do not have the security fixes of version 4.0.0. In your dashboard, go to Plugins, Add New Plugin, Upload Plugin, and choose this file. To receive the updates from this repository, install the [Git Updater](https://git-updater.com/) plugin: the headers of the plugin already tell it where to look.

## Simple and efficient
The use of Weather Station requires no knowledge of programming and does not require writing code.
Just set it, and insert (in a page or an article) the provided shortcodes. And it works!

## How does it work?
Once you have connected the plugin to your weather stations (via the dashboard of your WordPress site), the data you have access to is collected regularly and stored in the database of your WordPress site.
The various controls and viewers now will get their data from this database with the certainty of having fresh and cached data.

To see all available widgets, controls and viewers, please take a look at the [live demo](https://weather.station.software/weather-station-in-action/).


## Supported devices & services
Weather Station supports:

* the Netatmo station (all modules)
* the Netatmo *Healthy Home Coach*
* the Pioupiou wind stations (V1 & V2)
* the WeatherFlow station (Sky & Air modules)
* all stations published on Ambient Weather Network
* all stations published on WeatherLink Network
* all stations supported by software like Cumulus, Weather Display, WeeWX, etc. (so, yes, stations from Davis, La Crosse, Oregon Scientific, RainWise, etc. are supported)
* all stations supported by software like WeatherLink, WsWin32, MeteoBridge (with stickertags export)
* all geolocation from OpenWeatherMap

If you want, Weather Station can send outdoor data to the following services:

* [Met Office](https://wow.metoffice.gov.uk/) weather observations website
* [PWS Weather](https://www.pwsweather.com/)

## Instructions
You can find a more in-depth description and instructions to configure [in the handbook](https://weather.station.software/handbook/).

## Support
This plugin is free and provided without warranty of any kind. Use it at your own risk, I'm not responsible for any improper use of this plugin, nor for any damage it might cause to your site. Always backup all your data before installing a new plugin.
- Community support [via the support forums on wordpress.org](https://wordpress.org/support/plugin/live-weather-station/)

## Contribution
- Active development of this plugin [is handled on GitHub](https://github.com/Weather-Station-Software/live-weather-station). Pull requests are highly appreciated!
- If you want to help us translate "Weather Station" into your language, [you can do so on WordPress Translate.](https://translate.wordpress.org/projects/wp-plugins/live-weather-station/)

## Credits
- Actual maintainer (since v3.8.12): [Jason Rouet](https://profiles.wordpress.org/jaz_on/)
- Original author: [Pierre Lannoy](https://profiles.wordpress.org/pierrelannoy/) (see props.txt for more details)

## Support the Development

Weather Station is **completely free and open source**. However, maintaining and improving this plugin requires significant time and resources.

### How Your Support Helps
Your sponsorship enables me to:
- Maintain security updates and WordPress compatibility
- Purchase or upgrade weather station hardware for testing (the maintainer does not own devices for every brand/model)
- Test across a wide range of weather station models and services
- Deliver new features and continuous improvements
- Improve documentation and user support
- (Optionally) Hire external contributors for specialized tasks

### Ways to Support
- **[Buy Me a Coffee](https://buymeacoffee.com/jasonrouet)** - One-time or recurring support

### You can also contribute to the project in other valuable ways:
- [Reporting bugs](https://github.com/Weather-Station-Software/live-weather-station/issues)
- [Translating the plugin](https://translate.wordpress.org/projects/wp-plugins/live-weather-station/)
- Leaving a review on WordPress.org
- Sharing the plugin with others


## Installation

### From your WordPress dashboard

1. Visit 'Plugins > Add New'.
2. Search for 'Weather Station'.
3. Click on the 'Install Now' button.
4. Activate Weather Station.

### From WordPress.org

1. Download Weather Station.
2. Upload the `live-weather-station` directory to your `/wp-content/plugins/` directory, using your favorite method (ftp, sftp, scp, etc...).
3. Activate Weather Station from your Plugins page.

### Once Activated

1. Visit 'Weather Station' in the left-hand menu of your WP Admin to adjust settings.
2. Enjoy!

## Frequently Asked Questions

### What are the requirements for this plugin to work?

You need **WordPress 4.9** and at least **PHP 7.1**. See full [requirements](https://weather.station.software/handbook/requirements/).

PHP 8.2 and later are supported and tested with every release. Older versions of PHP may still work but are not supported: please ask your host to upgrade.

### Can this plugin work on multisite?

Yes. You can install it via the network admin plugins page, then either network activate it or activate it on a site-by-site basis. When network activated, the plugin is set up on every site, including the ones created afterwards.

### How do I connect Netatmo to my site?

Netatmo no longer accepts a login with a password from a plugin, so each site uses its own Netatmo application. Create one on [dev.netatmo.com/apps](https://dev.netatmo.com/apps) (free, with your Netatmo account), then in Weather Station, Settings, Services, Netatmo:

1. Copy the "Redirect URI" shown by the plugin and paste it in the settings of your Netatmo application.
2. Paste the Client id and the Client secret of your application in the plugin.
3. Click "Connect with Netatmo", sign in on the Netatmo page and accept: you come back to your site, connected.

If you prefer, you can paste a refresh token of your application instead (second button). The connections made with previous versions still use the Netatmo key provided by the plugin. This method will soon be deprecated: it may already have stopped working, or may stop working at any time. Follow the steps above to connect again with your own application.

### Where can I get support?

Support is provided via [the plugin's official support forum here on wordpress.org](https://wordpress.org/support/plugin/live-weather-station/).

### Where can I find documentation?

You can find instructions [here](https://weather.station.software/handbook/).

### Where can I report a bug?
 
You can report bugs and suggest ideas [via the Github repository](https://github.com/Weather-Station-Software/live-weather-station/issues).

### Where do I report security bugs found in this plugin?
Please report security bugs found in the source code of the Weather Station plugin through the [Patchstack Vulnerability Disclosure Program](https://patchstack.com/database/wordpress/plugin/live-weather-station).
The Patchstack team will assist you with verification, CVE assignment, and notify the developers of this plugin.
Alternatively, you can also [contact me directly by email](mailto:weather@station.network).

### Are there some paid services or limitations?
NO. Weather Station is a free software. That means you (the users) have the freedom to run, copy, distribute, study, change and improve the software.
Although it is not free of charge for its maintainer, I'd rather have your help to improve the plugin's code than receive money to pay for my coffee or beers. 🫶

## Changelog

See [full changelog](https://weather.station.software/handbook/changelog/).

## Upgrade Notice

Please, see [full changelog](https://weather.station.software/handbook/changelog/) and [requirements](https://weather.station.software/handbook/requirements/).

## Screenshots

To see Weather Station in action, please take a look at the [live demo](https://weather.station.software/weather-station-in-action/).
