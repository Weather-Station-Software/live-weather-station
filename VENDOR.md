# Bundled libraries

Weather Station ships copies of third-party front-end libraries in `public/js`, `public/css` and `public/font`. They are committed as files: nothing is built or installed when the plugin is packaged.

To be warned of their updates and advisories, the npm packages behind them are declared, without being installed, in two manifests that Dependabot reads (`.github/dependabot.yml`):

- `tools/libraries/current/package.json`: libraries kept up to date. Dependabot opens a pull request when a new version is out.
- `tools/libraries/pinned/package.json`: libraries held at an old version on purpose. Dependabot opens no update pull request for them, but GitHub still raises their security advisories.

A Dependabot pull request only changes the manifest. To apply it, replace the bundled file with the one of the new version, check the pages that use it, then merge. `tools/` and this file are not shipped (`.distignore`).

| Library | Version | Bundled files | Tracked in | Licence | Notes |
|---|---|---|---|---|---|
| [Leaflet](https://leafletjs.com/) | 1.9.4 | `public/js/leaflet-194.min.js`, `public/css/leaflet.min.css`, `public/css/images/` | current | BSD-2-Clause | Default for the maps. |
| [Leaflet](https://leafletjs.com/) | 1.4.0 | `public/js/leaflet-140.min.js`, `public/css/leaflet-140.min.css` | pinned | BSD-2-Clause | Only on the pages that show a Windy map: the Windy API requires this version. |
| [d3](https://d3js.org/) | 4.13.0 | `public/js/d3.v4.min.js` | current | BSD-3-Clause | Modified: the global object is named `d4` instead of `d3`, so that it can live next to d3 3. Apply the same change to a new copy. |
| [d3](https://d3js.org/) | 3.5.17 | `public/js/d3.v3.min.js` | pinned | BSD-3-Clause | Required by NVD3 1.8.5. |
| [NVD3](https://github.com/novus/nvd3) | 1.8.5 | `public/js/nv.d3.v3.min.js`, `public/css/nv.d3.min.css` | pinned | Apache-2.0 | Works with d3 3 only. The script is 1.8.5, the styles are still those of 1.8.1. |
| [Cal-Heatmap](https://cal-heatmap.com/) | 3.6.2 | `public/js/cal-heatmap.min.js`, `public/css/cal-heatmap.min.css` | current | MIT | |
| [Raphaël](https://dmitrybaranovskiy.github.io/raphael/) | 2.1.4 | `public/js/raphael.min.js` | current | MIT | Used by JustGage. |
| [spin.js](https://spin.js.org/) | 2.3.2 | `public/js/spin.min.js` | current | MIT | |
| [Font Awesome Free](https://fontawesome.com/) | 7.3.1 | `public/css/fontawesome-7.min.css`, `public/js/fa-*.min.js`, `public/js/fontawesome*.min.js`, `public/font/fa-*` | current | CC BY 4.0 (icons), SIL OFL 1.1 (fonts), MIT (code) | The styles are the official file without its `FontAwesome` font faces and its `.fa` class: both belong to version 4 and would change the icons of a theme using it. |
| [JustGage](https://github.com/toorshia/justgage) | unknown, 1.x | `public/js/justgage.js`, `public/js/justgage.min.js` | not tracked | MIT | The bundled copy matches no published version and carries local changes. |
| [SteelSeries](https://github.com/HanSolo/SteelSeries-Canvas) | 0.14.16 | `public/js/steelseries.js`, `public/js/steelseries.min.js` | not tracked | MIT | This version was never published on npm. |
| Tween (easing equations by Robert Penner) | unknown | `public/js/tween.js`, `public/js/tween.min.js` | not tracked | BSD | Used by SteelSeries. |
| [colorbrewer](https://colorbrewer2.org/) | unknown | `public/js/colorbrewer.js`, `public/js/colorbrewer.min.js` | not tracked | Apache-2.0 | Colour schemes by Cynthia Brewer. |
| [d3-scale-radial](https://github.com/d3/d3-scale) | unknown | `public/js/d3-scale-radial.js`, `public/js/d3-scale-radial.min.js` | not tracked | BSD-3-Clause | Not published on npm under this name. |
| [Weather Icons](https://erikflowers.github.io/weather-icons/) | 2.99 | `public/css/weather-icons.min.css`, `public/css/weather-icons-wind.min.css`, `public/font/weathericons-regular-webfont.*` | not tracked | SIL OFL 1.1 (font), MIT (code) | This version was never published on npm. |
| [DSEG7](https://github.com/keshikan/DSEG) | unknown | `public/font/DSEG7Classic-*` | not tracked | SIL OFL 1.1 | See `public/font/DSEG-LICENSE.txt`. |

The other files of `public/js` (charts, wind rose, LCD display, Stamen styles served by Stadia Maps) are written for Weather Station and maintained in this repository.

The PHP clients of the weather services in `includes/libraries/` are modified copies that Composer cannot install. The Netatmo SDK is described in `includes/libraries/netatmo/README.md`.
