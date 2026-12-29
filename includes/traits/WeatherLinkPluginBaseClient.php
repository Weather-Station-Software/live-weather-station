<?php

namespace WeatherStation\SDK\WeatherLink\Plugin;

use WeatherStation\Data\Dashboard\Handling as Dashboard_Manipulation;
use WeatherStation\Data\ID\Handling as Id_Manipulation;
use WeatherStation\Data\Type\Description;

/**
 * WeatherLink base client for Weather Station plugin.
 *
 * @since 3.8.0
 */
trait BaseClient {

    use Dashboard_Manipulation, Id_Manipulation, Description;

    protected $service_name = 'WeatherLink';
    protected static $service = 'WeatherLink';
}