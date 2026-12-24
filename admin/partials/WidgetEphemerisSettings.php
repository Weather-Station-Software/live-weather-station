<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 2.0.0
 */

use WeatherStation\System\Help\InlineHelp;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Template included from a function scope: its variables are local.
?>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'station' ) ); ?>"><?php esc_html_e( 'Station to display' , 'live-weather-station'); ?></label>
    <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'station' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'station' ) ); ?>">
        <?php foreach ($stations as $stat) { ?>
            <option value="<?php echo esc_attr($stat['device_id']) ?>"<?php selected($stat['device_id'], $station); ?>><?php echo esc_html($stat['device_name']) ?></option>
        <?php } ?>
    </select>
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'format' ) ); ?>"><?php esc_html_e( 'Format' , 'live-weather-station'); ?></label>
    <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'format' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'format' ) ); ?>">
        <option value="0"<?php selected((int) $format, 0); ?>><?php esc_html_e( 'Compact' , 'live-weather-station'); ?></option>
        <option value="1"<?php selected((int) $format, 1); ?>><?php esc_html_e( 'Standard' , 'live-weather-station'); ?></option>
        <option value="2"<?php selected((int) $format, 2); ?>><?php esc_html_e( 'Extended' , 'live-weather-station'); ?></option>
    </select>
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>"><?php esc_html_e( 'Ephemeris mode' , 'live-weather-station'); echo InlineHelp::article(8); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- InlineHelp::article() builds an icon link to a fixed weather.station.software address chosen in its own switch. ?></label>
    <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'mode' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'mode' ) ); ?>">
        <option value="0"<?php selected((int) $mode, 0); ?>><?php esc_html_e( 'Standard' , 'live-weather-station'); ?></option>
        <option value="1"<?php selected((int) $mode, 1); ?>><?php esc_html_e( 'Civil' , 'live-weather-station'); ?></option>
        <option value="2"<?php selected((int) $mode, 2); ?>><?php esc_html_e( 'Nautical' , 'live-weather-station'); ?></option>
        <option value="3"<?php selected((int) $mode, 3); ?>><?php esc_html_e( 'Astronomical' , 'live-weather-station'); ?></option>
    </select>
</p>
<hr>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Displayed name' , 'live-weather-station'); ?></label>
    <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'subtitle' ) ); ?>"><?php esc_html_e( 'Subtitle to display' , 'live-weather-station'); ?></label>
    <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'subtitle' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'subtitle' ) ); ?>">
        <option value="0"<?php selected((int) $subtitle, 0); ?>><?php esc_html_e( 'Nothing' , 'live-weather-station'); ?></option>
        <option value="1"<?php selected((int) $subtitle, 1); ?>><?php esc_html_e( 'Date and time of records' , 'live-weather-station'); ?></option>
        <option value="2"<?php selected((int) $subtitle, 2); ?>><?php esc_html_e( 'Station coordinates (if known)' , 'live-weather-station'); ?></option>
    </select>
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'width' ) ); ?>"><?php esc_html_e( 'Max width (in px)' , 'live-weather-station'); ?></label><br/>
    <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'width' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'width' ) ); ?>" type="text" value="<?php echo esc_attr( $width ); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'txt_color' ) ); ?>"><?php esc_html_e( 'Text color' , 'live-weather-station'); ?></label><br/>
    <input class="widefat wp-color-picker" id="<?php echo esc_attr( $this->get_field_id( 'txt_color' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'txt_color' ) ); ?>" type="text" value="<?php echo esc_attr( $txt_color ); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'bg_color' ) ); ?>"><?php esc_html_e( 'Background color' , 'live-weather-station'); ?></label><br/>
    <input class="widefat wp-color-picker" id="<?php echo esc_attr( $this->get_field_id( 'bg_color' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'bg_color' ) ); ?>" type="text" value="<?php echo esc_attr( $bg_color ); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'bg_opacity' ) ); ?>"><?php esc_html_e( 'Transparence of background' , 'live-weather-station'); ?></label>
    <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'bg_opacity' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'bg_opacity' ) ); ?>">
        <?php for ($i=0;$i<11;$i++) { ?>
            <option value="<?php echo (int)$i; ?>"<?php selected((int) $bg_opacity, $i); ?>><?php echo esc_html(($i*10).'%'); ?></option>
        <?php } ?>
    </select>
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('day_url') ); ?>"><?php esc_html_e( 'Image URL for day' , 'live-weather-station'); ?></label><br/>
    <input type="url" class="widefat" id="<?php echo esc_attr( $this->get_field_id('day_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('day_url') ); ?>" value="<?php echo esc_attr($day_url); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('night_url') ); ?>"><?php esc_html_e( 'Image URL for night' , 'live-weather-station'); ?></label><br/>
    <input type="url" class="widefat" id="<?php echo esc_attr( $this->get_field_id('night_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('night_url') ); ?>" value="<?php echo esc_attr($night_url); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('dawn_url') ); ?>"><?php esc_html_e( 'Image URL for dawn' , 'live-weather-station'); ?></label><br/>
    <input type="url" class="widefat" id="<?php echo esc_attr( $this->get_field_id('dawn_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('dawn_url') ); ?>" value="<?php echo esc_attr($dawn_url); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('dusk_url') ); ?>"><?php esc_html_e( 'Image URL for dusk' , 'live-weather-station'); ?></label><br/>
    <input type="url" class="widefat" id="<?php echo esc_attr( $this->get_field_id('dusk_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('dusk_url') ); ?>" value="<?php echo esc_attr($dusk_url); ?>" />
</p>
<p>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('fixed_background') ); ?>" name="<?php echo esc_attr( $this->get_field_name('fixed_background') ); ?>"<?php checked( $fixed_background ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('fixed_background') ); ?>"><?php esc_html_e( 'Fixed background' , 'live-weather-station'); ?></label>
</p>
<p>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('follow_light') ); ?>" name="<?php echo esc_attr( $this->get_field_name('follow_light') ); ?>"<?php checked( $follow_light ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('follow_light') ); ?>"><?php esc_html_e( 'Luminosity follows current light' , 'live-weather-station'); ?></label>
</p>
<p>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('show_borders') ); ?>" name="<?php echo esc_attr( $this->get_field_name('show_borders') ); ?>"<?php checked( $show_borders ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('show_borders') ); ?>"><?php esc_html_e( 'Show borders' , 'live-weather-station'); ?></label>
</p>
<p>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('show_tooltip') ); ?>" name="<?php echo esc_attr( $this->get_field_name('show_tooltip') ); ?>"<?php checked( $show_tooltip ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('show_tooltip') ); ?>"><?php esc_html_e( 'Show tooltips' , 'live-weather-station'); ?></label>
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('flat_design') ); ?>"><?php esc_html_e( 'Style' , 'live-weather-station'); ?></label>
    <select class="widefat" id="<?php echo esc_attr( $this->get_field_id('flat_design') ); ?>" name="<?php echo esc_attr( $this->get_field_name('flat_design') ); ?>">
        <?php foreach (\WeatherStation\UI\Widget\WidgetHelper::style_options() as $lws_style_value => $lws_style_label) { ?>
        <option value="<?php echo esc_attr($lws_style_value); ?>"<?php selected( \WeatherStation\UI\Widget\WidgetHelper::sanitize_style($flat_design), $lws_style_value ); ?>><?php echo esc_html($lws_style_label); ?></option>
        <?php } ?>
    </select>
</p>
<script>
    ( function( $ ){
        function initColorPicker( widget ) {
            widget.find( '.wp-color-picker' ).wpColorPicker( {
                change: _.throttle( function() {
                    $(this).trigger( 'change' );
                }, 3000 )
            });
        }

        function onFormUpdate( event, widget ) {
            initColorPicker( widget );
        }

        $( document ).on( 'widget-added widget-updated', onFormUpdate );

        $( document ).ready( function() {
            if ( $( "#widgets-right" ).length ) {
                $('#widgets-right .widget:has(.wp-color-picker)').each(function () {
                    initColorPicker($(this));
                });
            }
            else {
                $('.wp-color-picker').wpColorPicker();
            }
        } );
    }( jQuery ) );
</script>
<hr>