<?php
namespace WPStoreDashboard\Admin;
defined( 'ABSPATH' ) || exit;

class SettingsFields {

    public static function tracker_type() {
        $val = get_option('wsd_tracker_type','php');
        ?>
        <div class="wsd-radio-group">
            <label class="wsd-radio-option <?php echo 'php'===$val?'active':''; ?>">
                <input type="radio" name="wsd_tracker_type" value="php" <?php checked($val,'php'); ?>>
                <span class="wsd-radio-icon">🔧</span>
                <span class="wsd-radio-content"><strong><?php esc_html_e('Built-in PHP Tracker','wp-store-dashboard'); ?></strong><small><?php esc_html_e('No third-party dependencies. Uses a JS beacon. GDPR-friendly.','wp-store-dashboard'); ?></small></span>
            </label>
            <label class="wsd-radio-option <?php echo 'ga4'===$val?'active':''; ?>">
                <input type="radio" name="wsd_tracker_type" value="ga4" <?php checked($val,'ga4'); ?>>
                <span class="wsd-radio-icon">📊</span>
                <span class="wsd-radio-content"><strong><?php esc_html_e('Google Analytics 4','wp-store-dashboard'); ?></strong><small><?php esc_html_e('Pulls data from your GA4 property via the Data API.','wp-store-dashboard'); ?></small></span>
            </label>
        </div>
        <?php
    }

    public static function ga4_property_id() {
        $val  = esc_attr(get_option('wsd_ga4_property_id',''));
        $type = get_option('wsd_tracker_type','php');
        echo '<div class="wsd-ga4-field"'.('ga4'!==$type?' style="display:none"':'').'>';
        echo '<input type="text" name="wsd_ga4_property_id" value="'.$val.'" class="regular-text" placeholder="123456789">';
        echo '<p class="description">'.esc_html__('Your GA4 numeric property ID.','wp-store-dashboard').'</p></div>';
    }

    public static function ga4_credentials() {
        $type   = get_option('wsd_tracker_type','php');
        $stored = get_option('wsd_ga4_credentials','');
        echo '<div class="wsd-ga4-field"'.('ga4'!==$type?' style="display:none"':'').'>';
        if ( ! empty($stored) ) echo '<p class="wsd-creds-saved">✅ '.esc_html__('Credentials saved (encrypted). Paste new JSON to replace.','wp-store-dashboard').'</p>';
        echo '<textarea name="wsd_ga4_credentials" rows="8" class="large-text code" placeholder=\'{"type":"service_account","project_id":"..."}\'></textarea>';
        echo '<p class="description">'.esc_html__('Paste your Google service account JSON key file contents. Stored encrypted.','wp-store-dashboard').'</p></div>';
    }

    public static function exclude_roles() {
        $selected = (array)get_option('wsd_exclude_roles',['administrator']);
        $roles    = wp_roles()->get_names();
        echo '<fieldset><div class="wsd-checkbox-group">';
        foreach ( $roles as $role => $name ) {
            printf('<label><input type="checkbox" name="wsd_exclude_roles[]" value="%s" %s> %s</label>', esc_attr($role), checked(in_array($role,$selected,true),true,false), esc_html($name));
        }
        echo '</div></fieldset>';
    }

    public static function bot_filtering() {
        $val = (bool)get_option('wsd_bot_filtering',true);
        echo '<label><input type="checkbox" name="wsd_bot_filtering" value="1" '.checked($val,true,false).'> '.esc_html__('Filter known bots and crawlers','wp-store-dashboard').'</label>';
    }

    public static function abandoned_timeout() {
        $val = (int)get_option('wsd_abandoned_timeout',60);
        echo '<input type="number" name="wsd_abandoned_timeout" value="'.esc_attr($val).'" min="5" max="1440" class="small-text"> <span>'.esc_html__('minutes','wp-store-dashboard').'</span>';
        echo '<p class="description">'.esc_html__('Cart is marked abandoned after this many minutes of inactivity.','wp-store-dashboard').'</p>';
    }

    public static function cache_ttl() {
        $val = (int)get_option('wsd_cache_ttl',15);
        echo '<input type="number" name="wsd_cache_ttl" value="'.esc_attr($val).'" min="1" max="1440" class="small-text"> <span>'.esc_html__('minutes','wp-store-dashboard').'</span>';
    }

    public static function data_retention() {
        $val = (int)get_option('wsd_data_retention_days',90);
        echo '<input type="number" name="wsd_data_retention_days" value="'.esc_attr($val).'" min="7" max="365" class="small-text"> <span>'.esc_html__('days','wp-store-dashboard').'</span>';
    }
}
