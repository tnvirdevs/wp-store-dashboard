<?php
namespace WPStoreDashboard\Admin;
defined( 'ABSPATH' ) || exit;
use WPStoreDashboard\Helpers\Security;
use WPStoreDashboard\Helpers\Cache;

class Settings {
    const PAGE_SLUG    = 'wsd-settings';
    const OPTION_GROUP = 'wsd_settings_group';

    public function add_page() {
        add_submenu_page('index.php',__('Store Dashboard Settings','wp-store-dashboard'),__('Dashboard Settings','wp-store-dashboard'),'manage_options',self::PAGE_SLUG,[$this,'render_page']);
    }

    public function render_page() {
        if ( ! current_user_can('manage_options') ) wp_die('No permission.');
        require_once WSD_PATH . 'templates/settings.php';
    }

    public function register_settings() {
        register_setting(self::OPTION_GROUP,'wsd_tracker_type',['type'=>'string','sanitize_callback'=>function($v){return in_array($v,['php','ga4'],true)?$v:'php';}]);
        register_setting(self::OPTION_GROUP,'wsd_ga4_property_id',['type'=>'string','sanitize_callback'=>'sanitize_text_field']);
        register_setting(self::OPTION_GROUP,'wsd_ga4_credentials',['type'=>'string','sanitize_callback'=>function($v){
            $clean = sanitize_textarea_field($v);
            if ( empty($clean) ) return get_option('wsd_ga4_credentials','');
            $decoded = json_decode($clean,true);
            if ( json_last_error()!==JSON_ERROR_NONE ) { add_settings_error('wsd_ga4_credentials','invalid_json',__('GA4 credentials must be valid JSON.','wp-store-dashboard')); return get_option('wsd_ga4_credentials',''); }
            return Security::encrypt($clean);
        }]);
        register_setting(self::OPTION_GROUP,'wsd_abandoned_timeout',['type'=>'integer','sanitize_callback'=>function($v){return max(5,min(1440,absint($v)));}]);
        register_setting(self::OPTION_GROUP,'wsd_cache_ttl',['type'=>'integer','sanitize_callback'=>function($v){return max(1,min(1440,absint($v)));}]);
        register_setting(self::OPTION_GROUP,'wsd_exclude_roles',['type'=>'array','sanitize_callback'=>function($v){return is_array($v)?array_map('sanitize_text_field',$v):['administrator'];}]);
        register_setting(self::OPTION_GROUP,'wsd_bot_filtering',['type'=>'boolean','sanitize_callback'=>'rest_sanitize_boolean']);
        register_setting(self::OPTION_GROUP,'wsd_data_retention_days',['type'=>'integer','sanitize_callback'=>function($v){return max(7,min(365,absint($v)));}]);

        add_settings_section('wsd_tracking_section',__('Tracking','wp-store-dashboard'),'__return_false',self::PAGE_SLUG);
        add_settings_section('wsd_performance_section',__('Performance & Data','wp-store-dashboard'),'__return_false',self::PAGE_SLUG);

        add_settings_field('wsd_tracker_type',__('Traffic Tracker','wp-store-dashboard'),['WPStoreDashboard\Admin\SettingsFields','tracker_type'],self::PAGE_SLUG,'wsd_tracking_section');
        add_settings_field('wsd_ga4_property_id',__('GA4 Property ID','wp-store-dashboard'),['WPStoreDashboard\Admin\SettingsFields','ga4_property_id'],self::PAGE_SLUG,'wsd_tracking_section');
        add_settings_field('wsd_ga4_credentials',__('GA4 Service Account JSON','wp-store-dashboard'),['WPStoreDashboard\Admin\SettingsFields','ga4_credentials'],self::PAGE_SLUG,'wsd_tracking_section');
        add_settings_field('wsd_exclude_roles',__('Exclude Roles','wp-store-dashboard'),['WPStoreDashboard\Admin\SettingsFields','exclude_roles'],self::PAGE_SLUG,'wsd_tracking_section');
        add_settings_field('wsd_bot_filtering',__('Bot Filtering','wp-store-dashboard'),['WPStoreDashboard\Admin\SettingsFields','bot_filtering'],self::PAGE_SLUG,'wsd_tracking_section');
        add_settings_field('wsd_abandoned_timeout',__('Abandoned Cart Timeout','wp-store-dashboard'),['WPStoreDashboard\Admin\SettingsFields','abandoned_timeout'],self::PAGE_SLUG,'wsd_performance_section');
        add_settings_field('wsd_cache_ttl',__('Cache Duration','wp-store-dashboard'),['WPStoreDashboard\Admin\SettingsFields','cache_ttl'],self::PAGE_SLUG,'wsd_performance_section');
        add_settings_field('wsd_data_retention_days',__('Data Retention','wp-store-dashboard'),['WPStoreDashboard\Admin\SettingsFields','data_retention'],self::PAGE_SLUG,'wsd_performance_section');
    }

    public function enqueue_assets( $hook ) {
        if ( strpos($hook,self::PAGE_SLUG)===false ) return;
        wp_enqueue_style('wsd-settings',WSD_URL.'assets/css/settings.css',[],WSD_VERSION);
    }

    public function action_links( $links ) {
        array_unshift($links,'<a href="'.esc_url(admin_url('admin.php?page='.self::PAGE_SLUG)).'">'.__('Settings','wp-store-dashboard').'</a>');
        return $links;
    }
}
