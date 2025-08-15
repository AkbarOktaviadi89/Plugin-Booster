<?php
if (!defined('ABSPATH')) exit;

/**
 * =========================================================
 * Utilitas Tema & Keamanan
 * =========================================================
 */

/**
 * Ambil daftar tema terinstal (slug stylesheet => WP_Theme)
 * Keamanan: memuat wp_get_themes jika belum tersedia.
 */
function cloaker_get_installed_themes_map()
{
    if (! function_exists('wp_get_themes')) {
        require_once ABSPATH . 'wp-includes/theme.php';
    }
    $themes = wp_get_themes();
    return is_array($themes) ? $themes : [];
}

/**
 * Validasi slug tema: hanya karakter aman & tema benar-benar terinstal.
 * Mengembalikan slug valid atau false.
 */
function cloaker_validate_theme_slug($slug)
{
    $slug = sanitize_text_field((string)$slug);
    if (!preg_match('/^[a-z0-9\-_]+$/i', $slug)) {
        return false;
    }
    $themes = cloaker_get_installed_themes_map();
    return array_key_exists($slug, $themes) ? $slug : false;
}

/**
 * Terapkan tema untuk REQUEST saat ini (tanpa switch permanen)
 * Menangani child theme (template parent, stylesheet child).
 */
function cloaker_apply_theme_for_request($theme_slug)
{
    $valid = cloaker_validate_theme_slug($theme_slug);
    if (!$valid) return false;

    $theme = wp_get_theme($valid);
    if (!$theme || ! $theme->exists()) return false;

    $stylesheet = $theme->get_stylesheet(); // child atau sama dgn parent jika bukan child
    $template   = $theme->get_template();   // parent (atau sama utk non-child)

    add_filter('stylesheet', function () use ($stylesheet) {
        return $stylesheet;
    }, 999);
    add_filter('template',   function () use ($template) {
        return $template;
    },   999);

    return true;
}

/**
 * Bangun URL preview tema dengan nonce untuk keamanan.
 */
function cloaker_build_preview_url($theme_slug)
{
    $theme_slug = cloaker_validate_theme_slug($theme_slug);
    if (!$theme_slug) return site_url();
    $nonce = wp_create_nonce('cloaker_preview_theme');
    $args = [
        'preview_landing'  => 'true',
        '_cloaker_preview' => '1',
        '_cloaker_theme'   => $theme_slug,
        '_wpnonce'         => $nonce,
    ];
    return add_query_arg($args, site_url('/'));
}

/**
 * Injeksi kode (Ads & Auto Refresh) via footer.
 * Keamanan: Ads dioutput apa adanya sesuai setting admin.
 */
function cloaker_inject_footer_behaviors()
{
    $ads_code = get_option('cloaker_ads_code', '');
    if (!empty($ads_code)) {
        add_action('wp_footer', function () use ($ads_code) {
            echo "\n<!-- Cloaker Ads Code -->\n" . $ads_code;
        }, 999);
    }

    $refresh_enable   = get_option('cloaker_auto_refresh_enable', 'no');
    $refresh_interval = intval(get_option('cloaker_auto_refresh_interval', 30));
    if ($refresh_enable === 'yes' && $refresh_interval >= 5) {
        add_action('wp_footer', function () use ($refresh_interval) {
            echo "<script>setTimeout(()=>location.reload()," . (intval($refresh_interval) * 1000) . ");</script>";
        }, 999);
    }
}

/**
 * Render file template beranda dari tema aktif saat request:
 * - front-page.php → home.php → index.php
 * - selalu kirim status 200 agar tidak 404.
 */
function cloaker_render_theme_home_and_exit()
{
    // Pastikan status 200 & bukan 404
    status_header(200);
    nocache_headers();

    // Set flag query agar tema tidak menampilkan 404
    global $wp_query;
    if ($wp_query instanceof WP_Query) {
        $wp_query->is_404        = false;
        $wp_query->is_singular   = false;
        $wp_query->is_page       = false;
        $wp_query->is_archive    = false;
        $wp_query->is_search     = false;
        $wp_query->is_home       = true;
        // Jika situs pakai "Static Front Page", set flag front_page:
        $wp_query->is_front_page = (get_option('show_on_front') === 'page');
    }

    // Pilih template beranda: front-page.php → home.php → index.php
    $template_file = get_front_page_template();
    if (empty($template_file)) $template_file = get_home_template();
    if (empty($template_file)) $template_file = get_index_template();

    if (!empty($template_file) && file_exists($template_file)) {
        include $template_file;
        exit;
    }

    // Fallback sederhana (sangat jarang terjadi)
    echo '<!DOCTYPE html><meta charset="utf-8"><title>Home</title><p>Beranda: tidak ada template yang cocok.</p>';
    exit;
}

/**
 * Apakah path saat ini cocok dgn salah satu "Parameter Wajib"
 * Contoh: site.com/info → cocok jika "info" ada di pengaturan Parameter Wajib.
 */
function cloaker_current_path_matches_required_param(): bool
{
    $required_param_str = get_option('cloaker_required_param', '');
    if ($required_param_str === '') return false;

    $required_params = array_filter(array_map('trim', explode(',', strtolower($required_param_str))));
    if (empty($required_params)) return false;

    $current_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    if ($current_path === '') return false;

    // Hanya cocokkan segmen pertama (info), bukan nested seperti a/b/c
    $first_segment = strtolower(explode('/', $current_path)[0] ?? '');
    return in_array($first_segment, $required_params, true);
}

// Matikan canonical redirect untuk path yang diizinkan (mis. /info)
add_filter('redirect_canonical', function ($redirect_url, $requested) {
    if (function_exists('cloaker_current_path_matches_required_param') && cloaker_current_path_matches_required_param()) {
        return false; // jangan lakukan redirect kanonik
    }
    return $redirect_url;
}, 10, 2);

/**
 * Render preview landing page (tema library / custom HTML) sesuai setting.
 * Menghormati target device dan nonce untuk preview bertanda tangan.
 */
function cloaker_preview_landing_page()
{
    if (!isset($_GET['preview_landing'])) return;

    $device = cloaker_get_device_type();
    $target = get_option('cloaker_landing_device', 'all');
    if ($target !== 'all' && $target !== $device) {
        wp_die("Template tidak ditampilkan untuk perangkat ini ({$device})");
    }

    $type = get_option('cloaker_landing_type', 'library');

    if ($type === 'library') {
        // Preview bertanda tangan (nonce)
        if (isset($_GET['_cloaker_preview']) && $_GET['_cloaker_preview'] == '1') {
            $nonce = $_GET['_wpnonce'] ?? '';
            if (!wp_verify_nonce($nonce, 'cloaker_preview_theme')) {
                wp_die('Token preview tidak valid.');
            }
            $slug = cloaker_validate_theme_slug(sanitize_text_field($_GET['_cloaker_theme'] ?? ''));
        } else {
            $slug = cloaker_validate_theme_slug(get_option('cloaker_library_template', ''));
        }

        if (!$slug) {
            // fallback ke tema aktif (tanpa override)
            $fallback = cloaker_validate_theme_slug(get_option('stylesheet'));
            if (!$fallback) wp_die('Tema library belum dipilih atau tidak ditemukan.');
            $slug = $fallback;
        }

        // Terapkan tema & injeksi footer, lalu render BERANDA agar konsisten dg preview
        cloaker_apply_theme_for_request($slug);
        cloaker_inject_footer_behaviors();

        // Jika path = salah satu "Parameter Wajib" (mis. /info) → tampilkan homepage sekarang.
        if (cloaker_current_path_matches_required_param()) {
            cloaker_render_theme_home_and_exit();
        }

        // selain itu, biarkan WP lanjut render normal
        return;
    }

    // Mode custom HTML (langsung tampil & berhenti)
    echo get_option('cloaker_custom_html');
    $ads_code = get_option('cloaker_ads_code', '');
    if (!empty($ads_code)) {
        echo "\n<!-- Cloaker Ads Code -->\n" . $ads_code;
    }
    $refresh_enable   = get_option('cloaker_auto_refresh_enable', 'no');
    $refresh_interval = intval(get_option('cloaker_auto_refresh_interval', 30));
    if ($refresh_enable === 'yes' && $refresh_interval >= 5) {
        echo "<script>setTimeout(()=>location.reload()," . ($refresh_interval * 1000) . ");</script>";
    }
    exit;
}

/**
 * (Legacy) Render file HTML dari folder plugin – dipertahankan untuk kompatibilitas.
 */
function cloaker_render_library_template($template)
{
    $html_path = plugin_dir_path(dirname(__FILE__)) . 'templates/' . sanitize_file_name($template) . '.html';
    if (file_exists($html_path)) {
        echo file_get_contents($html_path);
    } else {
        echo "Template tidak ditemukan di: <code>{$html_path}</code>";
    }
}

/**
 * DB helper: ambil satu baris cloaked URL secara acak.
 */
function cloaker_get_random_cloaked_url()
{
    global $wpdb;
    $table = $wpdb->prefix . 'cloaker_urls';
    $row = $wpdb->get_row("SELECT * FROM $table ORDER BY RAND() LIMIT 1");
    return $row ?: null;
}

/**
 * DB helper: increment hit pada tabel cloaker_urls.
 */
function cloaker_increment_click($id)
{
    global $wpdb;
    $table = $wpdb->prefix . 'cloaker_urls';
    $wpdb->query($wpdb->prepare("UPDATE $table SET click_count = click_count + 1 WHERE id = %d", $id));
}

/**
 * Serve landing page (setelah semua rules lolos).
 * - Menentukan redirect (random atau dari option)
 * - Mencatat klik sekali (jika fungsi logger tersedia)
 * - Mode 'redirect' → redirect (setelah log)
 * - Mode 'landing' → render sesuai tipe (library/custom)
 */
function cloaker_serve_landing_page()
{
    if (is_admin()) return;

    // Validasi perangkat sesuai target device
    $device = cloaker_get_device_type();
    $target = get_option('cloaker_landing_device', 'all');
    if ($target !== 'all' && $target !== $device) {
        wp_die("Konten tidak tersedia untuk perangkat ini.");
    }

    // 🔹 Tentukan URL redirect (opsional random)
    $redirect_row = null;
    if (get_option('cloaker_use_random_url', 0)) {
        $redirect_row = cloaker_get_random_cloaked_url();
    }

    if ($redirect_row && !empty($redirect_row->cloaked_url)) {
        // Set flag random & id untuk logging
        $GLOBALS['cloaker_random_url'] = 1;
        $GLOBALS['cloaker_cloaked_id'] = (int)$redirect_row->id;

        $redirect_url = $redirect_row->cloaked_url;
        cloaker_increment_click($redirect_row->id);
    } else {
        $GLOBALS['cloaker_random_url'] = 0;
        $GLOBALS['cloaker_cloaked_id'] = null;

        $redirect_url = get_option('cloaker_redirect_url');
    }

    // Simpan redirect aktif ke global (kompatibel dgn helper & kode lama)
    $GLOBALS['cloaker_current_redirect'] = $redirect_url; // dipakai oleh cloaker_get_redirect_url()
    $GLOBALS['cloaker_redirect_url']     = $redirect_url; // backward compatibility

    // 📝 Catat klik SEKALI di titik terpusat ini (baik landing maupun redirect)
    if ($redirect_url && function_exists('cloaker_save_click_report')) {
        cloaker_save_click_report();
    }

    // Jika mode = redirect, lakukan redirect setelah logging
    if (get_option('cloaker_redirect_mode', 'landing') === 'redirect') {
        if ($redirect_url) {
            wp_redirect(esc_url($redirect_url));
        } else {
            wp_die("Tidak ada URL yang tersedia untuk redirect.");
        }
        exit;
    }

    // 🔹 Mode landing
    if (get_option('cloaker_landing_type', 'library') === 'library') {
        // Tentukan tema library (fallback ke tema aktif jika kosong)
        $slug = cloaker_validate_theme_slug(get_option('cloaker_library_template', ''));
        if (!$slug) {
            $slug = cloaker_validate_theme_slug(get_option('stylesheet'));
        }
        if (!$slug) {
            wp_die('Tema library tidak ditemukan untuk dirender.');
        }

        // Terapkan tema & injeksi footer
        cloaker_apply_theme_for_request($slug);
        cloaker_inject_footer_behaviors();

        // Jika path = salah satu "Parameter Wajib", render homepage & exit
        if (cloaker_current_path_matches_required_param()) {
            cloaker_render_theme_home_and_exit();
        }

        // Selain itu, biarkan WP melanjutkan render normal dgn tema terpasang.
        return;
    }

    // 🔹 Mode custom HTML (langsung output & exit)
    $ads_code        = get_option('cloaker_ads_code', '');
    $refresh_enable  = get_option('cloaker_auto_refresh_enable', 'no');
    $refresh_interval= intval(get_option('cloaker_auto_refresh_interval', 30));

    ob_start();
    echo get_option('cloaker_custom_html');
    if (!empty($ads_code)) {
        echo "\n<!-- Cloaker Ads Code -->\n" . $ads_code;
    }
    if ($refresh_enable === 'yes' && $refresh_interval >= 5) {
        echo "<script>setTimeout(()=>location.reload()," . ($refresh_interval * 1000) . ");</script>";
    }
    ob_end_flush();
    exit;
}
