<?php

namespace WeatherStation\SDK\Pioupiou;

/**
 * Dummy class extending \Exception to allow checking if it is a Pioupiou error
 * or an argument error.
 *
 * @package Includes\Libraries
 * @author Based on the OpenWeatherMap PHP API client (MIT) by Christian Flach <https://github.com/cmfcmf/OpenWeatherMap-PHP-API>.
 * @author Modified by Jason Rouet <https://jasonrouet.com/>.
 * @since 3.5.0
 * @license MIT
 */
class Exception extends \Exception
{
}
