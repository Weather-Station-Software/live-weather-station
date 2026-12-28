<?php

namespace WeatherStation\SDK\ThingSpeak\Plugin;

/**
 * This class is responsible for the first update from ThingSpeak stations.
 *
 * @since 4.0.0
 */
class StationInitiator {

    use PublicClient;

    private $Live_Weather_Station;
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since 4.0.0
     * @param string $Live_Weather_Station The name of this plugin.
     * @param string $version The version of this plugin.
     */
    public function __construct($Live_Weather_Station, $version) {
        $this->Live_Weather_Station = $Live_Weather_Station;
        $this->version = $version;
    }

    /**
     * Do the main job.
     *
     * @since 4.0.0
     */
    public function run(){
        $this->__run('Backend');
    }
}