<?php

namespace WeatherStation\SDK\OpenWeatherMap\Plugin;

/**
 * This class is responsible for all the croned updates from OpenWeatherMap current weather data.
 *
 * @since 2.0.0
 */
class CurrentUpdater {

    use CurrentClient;

    private $Live_Weather_Station;
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since 2.0.0
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     */
    public function __construct( $Live_Weather_Station, $version ) {
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
    }

    /**
     * Do the main job.
     *
     * @since 2.0.0
     */
    public function cron_run(){
        $this->__run('Cron Engine');
    }
}