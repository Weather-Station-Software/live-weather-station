<?php
/**
 * @package Admin\Partials
 * @author Jason Rouet <https://jasonrouet.com/>.
 * @license http://www.gnu.org/licenses/gpl-2.0.html GPLv2 or later
 * @since 3.1.0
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
            <option value="<?php echo esc_attr($stat['device_id']) ?>"<?php if ($stat['device_id']==$station):?> selected="selected"<?php endif;?>><?php echo esc_html($stat['device_name']) ?></option>;
        <?php } ?>
    </select>
</p>
<p>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('show_current') ); ?>" name="<?php echo esc_attr( $this->get_field_name('show_current') ); ?>"<?php checked( $show_current ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('show_current') ); ?>"><?php esc_html_e( 'Display current fire risks (if available)' , 'live-weather-station'); echo InlineHelp::article(9) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- InlineHelp::article() returns a help link built from a fixed list of constant URLs, no dynamic part.
    ?></label>
    <br/>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('show_cbi') ); ?>" name="<?php echo esc_attr( $this->get_field_name('show_cbi') ); ?>"<?php checked( $show_cbi ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('show_cbi') ); ?>"><?php esc_html_e( 'Display Chandler burning index (if available)' , 'live-weather-station'); echo InlineHelp::article(9) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- InlineHelp::article() returns a help link built from a fixed list of constant URLs, no dynamic part.
    ?></label>
    <br/>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('show_temperature') ); ?>" name="<?php echo esc_attr( $this->get_field_name('show_temperature') ); ?>"<?php checked( $show_temperature ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('show_temperature') ); ?>"><?php esc_html_e( 'Display temperatures (if available)' , 'live-weather-station'); ?></label>
    <br/>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('show_humidity') ); ?>" name="<?php echo esc_attr( $this->get_field_name('show_humidity') ); ?>"<?php checked( $show_humidity ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('show_humidity') ); ?>"><?php esc_html_e( 'Display humidity (if available)' , 'live-weather-station'); echo InlineHelp::article(12) // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- InlineHelp::article() returns a help link built from a fixed list of constant URLs, no dynamic part.
    ?></label>
    <br/>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('show_rain') ); ?>" name="<?php echo esc_attr( $this->get_field_name('show_rain') ); ?>"<?php checked( $show_rain ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('show_rain') ); ?>"><?php esc_html_e( 'Display rainfall (if available)' , 'live-weather-station'); ?></label>
    <br/>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('show_wind') ); ?>" name="<?php echo esc_attr( $this->get_field_name('show_wind') ); ?>"<?php checked( $show_wind ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('show_wind') ); ?>"><?php esc_html_e( 'Display wind (if available)' , 'live-weather-station'); ?></label>
    <br/>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('hide_obsolete') ); ?>" name="<?php echo esc_attr( $this->get_field_name('hide_obsolete') ); ?>"<?php checked( $hide_obsolete ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('hide_obsolete') ); ?>"><?php esc_html_e( 'Hide obsolete measurements' , 'live-weather-station'); ?></label>
</p>
<hr>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>"><?php esc_html_e( 'Displayed name' , 'live-weather-station'); ?></label>
    <input class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'title' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'title' ) ); ?>" type="text" value="<?php echo esc_attr( $title ); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id( 'subtitle' ) ); ?>"><?php esc_html_e( 'Subtitle to display' , 'live-weather-station'); ?></label>
    <select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'subtitle' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'subtitle' ) ); ?>">
        <option value="0"<?php if ($subtitle ==0) {echo ' selected="selected"';}?>><?php esc_html_e( 'Nothing' , 'live-weather-station'); ?></option>;
        <option value="1"<?php if ($subtitle ==1) {echo ' selected="selected"';}?>><?php esc_html_e( 'Date and time of records' , 'live-weather-station'); ?></option>;
        <option value="2"<?php if ($subtitle ==2) {echo ' selected="selected"';}?>><?php esc_html_e( 'Station coordinates (if known)' , 'live-weather-station'); ?></option>;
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
<label for="<?php echo esc_attr( $this->get_field_id( 'bg_opacity' ) ); ?>"><?php esc_html_e( 'Transparence of background' , 'live-weather-station'); ?></label>
<select class="widefat" id="<?php echo esc_attr( $this->get_field_id( 'bg_opacity' ) ); ?>" name="<?php echo esc_attr( $this->get_field_name( 'bg_opacity' ) ); ?>">
    <?php for ($i=0;$i<11;$i++) { ?>
        <option value="<?php echo (int) $i ?>"<?php if ($bg_opacity==$i):?> selected="selected"<?php endif;?>><?php echo esc_html( ($i*10).'%' ) ?></option>;
    <?php } ?>
</select>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('low_url') ); ?>"><?php esc_html_e( 'Image URL for low risk' , 'live-weather-station'); ?></label><br/>
    <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id('low_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('low_url') ); ?>" value="<?php echo esc_attr($low_url); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('moderate_url') ); ?>"><?php esc_html_e( 'Image URL for moderate risk' , 'live-weather-station'); ?></label><br/>
    <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id('moderate_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('moderate_url') ); ?>" value="<?php echo esc_attr($moderate_url); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('high_url') ); ?>"><?php esc_html_e( 'Image URL for high risk' , 'live-weather-station'); ?></label><br/>
    <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id('high_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('high_url') ); ?>" value="<?php echo esc_attr($high_url); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('very_high_url') ); ?>"><?php esc_html_e( 'Image URL for very high risk' , 'live-weather-station'); ?></label><br/>
    <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id('very_high_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('very_high_url') ); ?>" value="<?php echo esc_attr($very_high_url); ?>" />
</p>
<p>
    <label for="<?php echo esc_attr( $this->get_field_id('extreme_url') ); ?>"><?php esc_html_e( 'Image URL for extreme risk' , 'live-weather-station'); ?></label><br/>
    <input type="text" class="widefat" id="<?php echo esc_attr( $this->get_field_id('extreme_url') ); ?>" name="<?php echo esc_attr( $this->get_field_name('extreme_url') ); ?>" value="<?php echo esc_attr($extreme_url); ?>" />
</p>
<p>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('fixed_background') ); ?>" name="<?php echo esc_attr( $this->get_field_name('fixed_background') ); ?>"<?php checked( $fixed_background ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('fixed_background') ); ?>"><?php esc_html_e( 'Fixed background' , 'live-weather-station'); ?></label>
</p>
<p>
    <input type="checkbox" class="checkbox" id="<?php echo esc_attr( $this->get_field_id('follow_risk') ); ?>" name="<?php echo esc_attr( $this->get_field_name('follow_risk') ); ?>"<?php checked( $follow_risk ); ?> />
    <label for="<?php echo esc_attr( $this->get_field_id('follow_risk') ); ?>"><?php esc_html_e( 'Color hue follows current risk' , 'live-weather-station'); ?></label>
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