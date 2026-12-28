<?php

namespace WeatherStation\SDK\OpenWeatherMap\Plugin;

/**
 * This class is responsible for all the croned updates from OpenWeatherMap air pollution data.
 *
 * @package Includes\Classes
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 4.0.0
 */
class PollutionUpdater {

    use PollutionClient;

    private $Live_Weather_Station;
    private $version;

    /**
     * Initialize the class and set its properties.
     *
     * @since 4.0.0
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
     * @since 4.0.0
     */
    public function cron_run(){
        $this->__run('Cron Engine');
    }
}
