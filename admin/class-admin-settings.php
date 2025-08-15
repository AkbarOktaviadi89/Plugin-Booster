<?php
if (!defined('ABSPATH')) exit;

require_once __DIR__ . '/class-admin-menu.php';
require_once __DIR__ . '/class-admin-activation.php';
require_once __DIR__ . '/class-admin-scraper.php';
require_once __DIR__ . '/class-admin-api.php';
require_once __DIR__ . '/class-admin-settings-page.php';
require_once __DIR__ . '/class-admin-analytics.php';

class URLCloaker_Admin_Settings
{
    public function __construct()
    {
        // Inisialisasi menu admin
        new URLCloaker_Admin_Menu();

        // Daftarkan settings
        add_action('admin_init', ['URLCloaker_Admin_Settings_Page', 'register_settings']);

        // Izinkan user manage_plugin_booster simpan pengaturan
        add_filter('option_page_capability_url_cloaker_general', [$this, 'filter_capability']);
        add_filter('option_page_capability_url_cloaker_scraper', [$this, 'filter_capability']);

        // Load asset admin
        add_action('admin_enqueue_scripts', function () {
            wp_enqueue_style(
                'cloaker-admin-style',
                plugin_dir_url(dirname(__FILE__)) . 'assets/admin-style.css',
                [],
                '1.0.0'
            );
            wp_enqueue_script(
                'cloaker-admin-script',
                plugin_dir_url(dirname(__FILE__)) . 'assets/admin-script.js',
                [],
                '1.0.0',
                true
            );
        });
    }

    /**
     * Filter capability agar user non-admin bisa simpan pengaturan
     */
    public function filter_capability($capability)
    {
        return current_user_can('manage_plugin_booster') ? 'manage_plugin_booster' : 'manage_options';
    }
}
