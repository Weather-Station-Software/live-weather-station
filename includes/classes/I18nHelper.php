<?php

namespace WeatherStation\System\I18N;

/**
 * Language marks of the links which lead to a page written in another language.
 *
 * @since 3.0.0
 */
class Handling {

    /**
     * Get the language markup for links.
     *
     * @param array $langs Optional. Indicates the language in which the link is available.
     * @return string The html string of the markup.
     *
     * @since 3.5.4
     */
    public static function get_language_markup($langs=array()){
        $langs = array_map('esc_html', array_map('strval', (array)$langs));
        return '<span style="font-size:65%;vertical-align: super;line-height: 1em;">&nbsp;(' . implode('/', $langs) . ')</span>';
    }
}