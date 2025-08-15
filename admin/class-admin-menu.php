<?php
if (!defined('ABSPATH')) exit;

class URLCloaker_Admin_Menu {
    public function __construct() {
        add_action('admin_menu', [$this, 'add_plugin_menu']);
        add_action('admin_init', [$this, 'verify_license_status']);
    }

    private function is_activated() {
        $license_key = get_option('piko_plugin_license_key', '');
        if (empty($license_key)) return false;

        $domain = $_SERVER['SERVER_NAME'];
        $url = add_query_arg([
            'key' => $license_key,
            'domain' => $domain
        ], 'https://meta-tekno.web.id/api/check-license');

        $response = wp_remote_get($url, ['timeout' => 15]);

        if (is_wp_error($response)) return false;

        $data = json_decode(wp_remote_retrieve_body($response), true);
        return isset($data['valid']) && $data['valid'] === true;
    }

    public function verify_license_status() {
        // Cek status di Laravel, kalau revoked/habis → hapus dan redirect
        if (!current_user_can('manage_options')) return;

        if (isset($_GET['page']) && $_GET['page'] !== 'plugin-booster-activation') {
            if (!$this->is_activated()) {
                delete_option('piko_plugin_license_key');
                wp_safe_redirect(admin_url('admin.php?page=plugin-booster-activation'));
                exit;
            }
        }
    }

    public function add_plugin_menu() {
        if (!current_user_can('manage_options')) return;

        if (!$this->is_activated()) {
            add_menu_page(
                'Aktivasi Piko Plugin Booster',
                'Aktivasi Piko Booster',
                'manage_options',
                'plugin-booster-activation',
                ['URLCloaker_Admin_Activation', 'activation_form_page'],
                'dashicons-lock',
                90
            );
            return;
        }

        add_menu_page(
            'Piko Plugin Booster Settings',
            'Piko Plugin Booster',
            'manage_options',
            'piko-plugin-booster-settings',
            ['URLCloaker_Admin_Settings_Page', 'render'],
            'dashicons-shield',
            90
        );


        add_submenu_page(
            'piko-plugin-booster-settings',
            'Generate URL Masking',
            'Generate URL Masking',
            'manage_options',
            'piko-cloaker-scraper',
            ['URLCloaker_Admin_Scraper', 'render']
        );

         add_submenu_page(
            'piko-plugin-booster-settings',
            'Generate Posting AI - Piko Booster',
            'Generate Posting',
            'manage_options',
            'piko-ai-api-key',
            ['URLCloaker_Admin_Api', 'render']
        );

        add_submenu_page(
            'piko-plugin-booster-settings',
            'Report Klik - Piko Booster',
            'Report',
            'manage_options',
            'piko-click-report',
            'cloaker_click_report_page'
        );

         add_submenu_page(
            'piko-plugin-booster-settings',
            'Cloaker Analytics',
            'Analytics',
            'manage_options',
            'cloaker-analytics',
            ['URLCloaker_Admin_Analytics', 'render']
        );

       
    }
}
