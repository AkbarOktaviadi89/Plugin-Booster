<?php
/**
 * Plugin Name: Plugin Booster
 * Description: Plugin untuk cloaking URL, validasi parameter, blacklist, IP limit, dan referer check.
 * Version: 1.0
 * Author: Akbar Oktaviadi
 */

if (!defined('ABSPATH')) exit;

// =========================================================
// 1️⃣ Load Admin
// =========================================================
require_once plugin_dir_path(__FILE__) . 'admin/class-admin-settings.php';

// =========================================================
// 2️⃣ Load Frontend
// =========================================================
require_once plugin_dir_path(__FILE__) . 'frontend/cloaker-checks.php';
require_once plugin_dir_path(__FILE__) . 'frontend/cloaker-landing.php';
require_once plugin_dir_path(__FILE__) . 'frontend/cloaker-report.php';

// =========================================================
// 3️⃣ Load Includes (AI & Scraper)
// =========================================================
require_once plugin_dir_path(__FILE__) . 'includes/cloaker-ai.php';
require_once plugin_dir_path(__FILE__) . 'includes/scraper.php';




// =========================================================
// 4️⃣ Hook Aktivasi untuk Tabel Aktivasi
// =========================================================
register_activation_hook(__FILE__, function () {
    global $wpdb;
    $table = $wpdb->prefix . 'plugin_booster_activations';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table (
        id INT AUTO_INCREMENT PRIMARY KEY,
        activation_code VARCHAR(255) UNIQUE,
        is_used TINYINT(1) DEFAULT 0,
        used_by BIGINT UNSIGNED DEFAULT NULL,
        used_at DATETIME DEFAULT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
});

register_activation_hook(__FILE__, 'cloaker_create_table');
function cloaker_create_table() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cloaker_urls';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id BIGINT(20) UNSIGNED NOT NULL AUTO_INCREMENT,
        original_url TEXT NOT NULL,
        cloaked_slug VARCHAR(255) NOT NULL UNIQUE,
        cloaked_url TEXT NOT NULL,
        click_count BIGINT(20) DEFAULT 0,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}

register_activation_hook(__FILE__, 'cloaker_create_click_report_table');

function cloaker_create_click_report_table() {
    global $wpdb;
    $table = $wpdb->prefix . 'cloaker_click_reports';
    $charset_collate = $wpdb->get_charset_collate();

    // NOTE:
    // - redirect_url & matched_param diset ke VARCHAR(255) agar bisa diindex.
    // - extra diset LONGTEXT untuk JSON UTM dan data tambahan lain.
    $sql = "CREATE TABLE $table (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
        ip VARCHAR(45) NOT NULL,
        user_agent TEXT,
        referer TEXT NULL,
        request_uri TEXT NULL,
        redirect_url VARCHAR(255) NULL,
        device VARCHAR(20) NULL,
        country_code CHAR(2) NULL,
        is_bot TINYINT(1) DEFAULT 0,
        is_proxy TINYINT(1) DEFAULT 0,
        whitelisted TINYINT(1) DEFAULT 0,
        matched_param VARCHAR(255) NULL,
        random_url TINYINT(1) DEFAULT 0,
        cloaked_id BIGINT UNSIGNED NULL,
        extra LONGTEXT NULL,
        clicked_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id),
        KEY idx_clicked_at (clicked_at),
        KEY idx_ip_clicked (ip, clicked_at),
        KEY idx_redirect (redirect_url)
    ) $charset_collate;";

    require_once ABSPATH . 'wp-admin/includes/upgrade.php';
    dbDelta($sql);
}



// =========================================================
// 5️⃣ Jalankan Setting Admin
// =========================================================
if (is_admin() && class_exists('URLCloaker_Admin_Settings')) {
    if (!isset($GLOBALS['urlcloaker_admin_loaded'])) {
        $GLOBALS['urlcloaker_admin_loaded'] = true;
        new URLCloaker_Admin_Settings();
    }
}
