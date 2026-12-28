<?php

namespace WeatherStation\SDK\OpenWeatherMap\Plugin;

/**
 * OWM air pollution collector for Weather Station plugin.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */
class PollutionCollector {

    use PollutionClient;
}
