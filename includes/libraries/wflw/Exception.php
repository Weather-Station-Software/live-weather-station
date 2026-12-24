<?php

namespace WeatherStation\SDK\WeatherFlow;

/**
 * Dummy class extending \Exception to allow checking if it is a WeatherFlow error
 * or an argument error.
 *
 * @package Includes\Libraries
 * @author Based on the OpenWeatherMap PHP API client (MIT) by Christian Flach <https://github.com/cmfcmf/OpenWeatherMap-PHP-API>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.3.0
 * @license MIT
 */
class Exception extends \Exception
{
}
