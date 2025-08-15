<?php
if (!defined('ABSPATH')) exit;

/**
 * =========================================================
 * Main Check & Rules
 * =========================================================
 */

add_action('template_redirect', 'cloaker_main_check');

/**
 * Entry point utama untuk semua pengecekan cloaker di sisi frontend.
 * - Menangani preview landing
 * - Menetapkan flag awal (bot/proxy)
 * - Menghormati whitelist IP
 * - Menentukan redirect URL aktif (static/random)
 * - Menjalankan seluruh rules berurutan
 * - Menyajikan landing page jika semua lolos
 */
function cloaker_main_check()
{
    if (is_admin()) return;

    // Preview landing (khusus admin/preview)
    if (isset($_GET['preview_landing'])) {
        cloaker_preview_landing_page();
        return;
    }

    $ip = cloaker_get_ip_address();
    $geo_key = 'cloaker_geo_' . md5($ip);
    $cc = get_transient($geo_key);
    if ($cc !== false) {
        $GLOBALS['cloaker_country_code'] = $cc;
    }


    // Flag default dihitung sejak awal request
    $GLOBALS['cloaker_is_bot']   = cloaker_is_bot_user_agent($_SERVER['HTTP_USER_AGENT'] ?? '');
    $GLOBALS['cloaker_is_proxy'] = cloaker_is_proxy_request();

    // ✅ Cek whitelist IP (lewati semua rules jika cocok)
    $whitelist_ips = array_map('trim', explode(',', get_option('cloaker_whitelist_ip', '')));
    $user_ip = cloaker_get_ip_address();
    if (in_array($user_ip, $whitelist_ips, true)) {
        $GLOBALS['cloaker_whitelisted'] = 1;
        // Langsung tampilkan landing page, skip semua rules
        cloaker_serve_landing_page();
        return;
    }

    // 1️⃣ Tentukan URL Redirect yang Aktif
    $redirect_url = get_option('cloaker_redirect_url', '');
    $redirect_row = null;

    if (get_option('cloaker_use_random_url', 0)) {
        $redirect_row = cloaker_get_random_cloaked_url();
        if ($redirect_row && !empty($redirect_row->cloaked_url)) {
            $redirect_url = $redirect_row->cloaked_url;
            cloaker_increment_click($redirect_row->id);
        }
    }

    // Simpan ke global untuk dipakai oleh semua fungsi check
    $GLOBALS['cloaker_current_redirect'] = $redirect_url;

    // 2️⃣ Jalankan Semua Rules Cloaker (urutan penting)
    cloaker_check_parameter();
    cloaker_check_bot();
    cloaker_check_proxy();
    cloaker_check_country();
    cloaker_check_ip_limit();
    cloaker_check_referer();
    cloaker_check_device();

    // 3️⃣ Semua rules lolos → tampilkan landing page
    cloaker_serve_landing_page();
}

/**
 * Ambil URL redirect yang sedang aktif (dari global jika ada, fallback ke option).
 */
function cloaker_get_redirect_url()
{
    return $GLOBALS['cloaker_current_redirect'] ?? get_option('cloaker_redirect_url');
}

/**
 * =========================================================
 * 3️ Filter dan Validasi Pengunjung
 * =========================================================
 */

/**
 * Validasi parameter/path wajib:
 * - Jika pengunjung tidak membawa path/GET yang sesuai → redirect (log dulu).
 * Catatan: fungsi ini TIDAK merender. Rendering dilakukan di cloaker_serve_landing_page().
 */
function cloaker_check_parameter()
{
    if (is_admin()) return;

    $required_param_str = get_option('cloaker_required_param');
    $redirect_url       = cloaker_get_redirect_url();

    if (empty($required_param_str) || empty($redirect_url)) return;

    // List parameter wajib
    $required_params = array_map('trim', explode(',', $required_param_str));

    // 1️⃣ Cek jika URL path (tanpa query) mengandung salah satu parameter (segmen pertama)
    $current_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $first_seg = $current_path !== '' ? explode('/', $current_path)[0] : '';
    if ($first_seg !== '' && in_array($first_seg, $required_params, true)) {
        // Lolos → tidak redirect (render akan ditangani nanti)
        return;
    }

    // 2️⃣ Cek jika parameter GET yang sesuai ada
    foreach ($required_params as $param) {
        if ($param !== '' && isset($_GET[$param]) && $_GET[$param] !== '') return; // Lolos jika ada param valid
    }

    // 3️⃣ Tidak ada yang cocok → redirect (log lalu redirect)
    if ($redirect_url) {
        $GLOBALS['cloaker_matched_param_failed'] = 1;
        cloaker_log_then_redirect();
    }
}

/**
 * Deteksi bot berdasarkan user-agent sederhana.
 * - Jika bot → redirect (log lalu redirect).
 */
function cloaker_log_then_redirect_once() {
    static $done = false;
    if ($done) { return; }
    $done = true;

    $redirect_url = cloaker_get_redirect_url();
    if (empty($redirect_url)) { return; }

    // Gunakan wp_safe_redirect dan hentikan eksekusi
    wp_safe_redirect($redirect_url, 302);
    exit;
}


function cloaker_check_bot() {
    // --- ON/OFF dari Settings (harus paling atas dan di dalam fungsi) ---
    if (!get_option('cloaker_check_bot_enable')) return;

    // Skip di admin / ajax / cron / rest
    if (is_admin() || (defined('DOING_AJAX') && DOING_AJAX) || cloaker_safe_is_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    $redirect_url = function_exists('cloaker_get_redirect_url') ? cloaker_get_redirect_url() : '';
    if (empty($redirect_url)) return;

    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    if ($ua === '') return;

    // Pola bot (ringkas)
    $patterns = [
        'googlebot', 'google-inspectiontool', 'googleother', 'adsbot-google',
        'bingbot', 'slurp', 'duckduckbot', 'baiduspider', 'yandex(bot)?',
        'sogou', 'exabot', 'facebot', 'ia_archiver', 'ahrefs(bot)?',
        'semrush(bot)?', 'mj12(bot)?', 'dotbot', 'gigabot', 'petalbot',
        'applebot', 'twitterbot', 'linkedinbot', 'pinterest', 'whatsapp',
        'telegram(bot)?', 'discord(bot)?', 'byte[dD]ance(spider)?', 'seznambot',
        'ccbot'
    ];

    $pattern = '/(' . implode('|', $patterns) . ')/i';
    if (preg_match($pattern, $ua)) {
        $GLOBALS['cloaker_is_bot'] = 1;
        cloaker_log_then_redirect_once();
    }
}

function cloaker_check_proxy() {
    if (!get_option('cloaker_check_proxy_enable')) return;
    // Skip di admin area / ajax / cron / rest
    if (is_admin() || (defined('DOING_AJAX') && DOING_AJAX) || wp_doing_cron() || (defined('REST_REQUEST') && REST_REQUEST)) {
        return;
    }

    $redirect_url = cloaker_get_redirect_url();
    if (empty($redirect_url)) { return; }

    // Ambil IP klien yang dianggap paling akurat (Cloudflare-aware)
    $client_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    if (!empty($_SERVER['HTTP_CF_CONNECTING_IP']) && filter_var($_SERVER['HTTP_CF_CONNECTING_IP'], FILTER_VALIDATE_IP)) {
        $client_ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
    }

    $proxy_headers = [
        'HTTP_VIA',
        'HTTP_FORWARDED',
        'HTTP_CLIENT_IP',
        'HTTP_X_PROXY_ID',
        'HTTP_X_REAL_IP',
        'HTTP_CF_CONNECTING_IP',
        'HTTP_X_FORWARDED_FOR'
    ];

    foreach ($proxy_headers as $header) {
        if (empty($_SERVER[$header])) { continue; }

        // Ambil IP pertama dari daftar, validasi format
        $first = trim(explode(',', $_SERVER[$header])[0]);
        $first_ip = filter_var($first, FILTER_VALIDATE_IP) ? $first : '';

        // Kasus khusus X-Forwarded-For bisa membawa private IP; tidak otomatis jelek
        if ($first_ip && $client_ip && $first_ip !== $client_ip) {
            // Hindari false positive: kalau header ini dari Cloudflare, justru normal.
            // Jika ingin lebih presisi, integrasikan IP intelligence (opsional).
            $GLOBALS['cloaker_is_proxy'] = 1;
            cloaker_log_then_redirect_once();
        }
    }
}
/**
 * Blacklist negara:
 * - Ambil countryCode via ip-api.com (HTTP)
 * - Jika termasuk blacklist → redirect (log lalu redirect)
 */
function cloaker_check_country()
{
    if (is_admin()) return;

    $redirect_url  = cloaker_get_redirect_url();
    $blacklist_str = get_option('cloaker_blacklist_country');
    if (empty($redirect_url) || empty($blacklist_str)) return;

    $blacklisted = array_map('strtoupper', array_map('trim', explode(',', $blacklist_str)));
    $user_ip     = cloaker_get_ip_address();

    // Catatan: HTTP; pertimbangkan layanan geolokasi via HTTPS untuk produksi
    $response = wp_remote_get("http://ip-api.com/json/{$user_ip}?fields=status,countryCode", ['timeout' => 5]);
    if (is_wp_error($response)) return;

    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (($data['status'] ?? '') !== 'success') return;

    // Simpan country code ke global untuk keperluan logging
    if (!empty($data['countryCode'])) {
        $GLOBALS['cloaker_country_code'] = strtoupper($data['countryCode']);
    }

    // Jika diblacklist → log lalu redirect
    if (!empty($data['countryCode']) && in_array(strtoupper($data['countryCode']), $blacklisted, true)) {
        cloaker_log_then_redirect();
    }
}

/**
 * Ambil IP address aman dari beberapa header umum.
 */
function cloaker_get_ip_address()
{
    $headers = [
        'HTTP_CF_CONNECTING_IP',
        'HTTP_X_FORWARDED_FOR',
        'HTTP_CLIENT_IP',
        'HTTP_X_REAL_IP',
        'REMOTE_ADDR'
    ];

    foreach ($headers as $header) {
        if (!empty($_SERVER[$header])) {
            return trim(explode(',', $_SERVER[$header])[0]);
        }
    }
    return '0.0.0.0';
}

/**
 * Batasi jumlah hit per IP dalam interval tertentu (rate limit sederhana).
 * - Jika melebihi → redirect (log lalu redirect)
 */
function cloaker_check_ip_limit()
{
    if (is_admin()) return;

    $redirect_url = cloaker_get_redirect_url();
    $limit        = intval(get_option('cloaker_ip_limit', 5));
    $interval_sec = floatval(get_option('cloaker_ip_limit_interval', 86400));

    if (!$redirect_url || !$limit || !$interval_sec) return;

    $ip  = cloaker_get_ip_address();
    $key = 'cloaker_hits_' . md5($ip);

    $hits_data    = get_transient($key);
    $current_time = microtime(true);

    if (is_array($hits_data) && isset($hits_data['count'], $hits_data['time'])) {
        if (($current_time - $hits_data['time']) > $interval_sec) {
            $hits_data = ['count' => 1, 'time' => $current_time];
        } else {
            $hits_data['count']++;
        }
    } else {
        $hits_data = ['count' => 1, 'time' => $current_time];
    }

    set_transient($key, $hits_data, (int)$interval_sec);

    if ($hits_data['count'] >= $limit) {
        cloaker_log_then_redirect();
    }
}

/**
 * Validasi referer:
 * - Hanya izinkan referer yang mengandung salah satu substring pada setting
 * - Jika tidak memenuhi → redirect (log lalu redirect)
 */
function cloaker_check_referer()
{
    if (is_admin()) return;

    $redirect_url     = cloaker_get_redirect_url();
    $allowed_referers = get_option('cloaker_valid_referer');

    if (empty($redirect_url) || empty($allowed_referers)) return;

    $referer = strtolower($_SERVER['HTTP_REFERER'] ?? '');
    if (!$referer) {
        cloaker_log_then_redirect();
    }

    foreach (array_map('trim', explode(',', strtolower($allowed_referers))) as $item) {
        if ($item !== '' && strpos($referer, $item) !== false) return;
    }

    cloaker_log_then_redirect();
}

/**
 * Validasi perangkat:
 * - Jika perangkat tidak ada dalam daftar allowed → redirect (log lalu redirect)
 */
function cloaker_check_device()
{
    if (is_admin()) return;

    $redirect_url = cloaker_get_redirect_url();
    $allowed      = get_option('cloaker_allowed_devices', ['desktop', 'mobile', 'tablet']);

    if (empty($redirect_url) || empty($allowed)) return;

    $device = cloaker_get_device_type();
    if (!in_array($device, (array)$allowed, true)) {
        cloaker_log_then_redirect();
    }
}

/**
 * Deteksi device sederhana dari User-Agent.
 * Mengembalikan 'desktop' | 'mobile' | 'tablet'
 */
function cloaker_get_device_type()
{
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    return (strpos($ua, 'tablet') !== false || strpos($ua, 'ipad') !== false) ? 'tablet'
        : ((strpos($ua, 'mobile') !== false || strpos($ua, 'iphone') !== false || strpos($ua, 'android') !== false) ? 'mobile' : 'desktop');
}

/**
 * Helper: deteksi apakah UA termasuk bot berdasarkan keyword sederhana.
 * Return 1 jika bot, 0 jika bukan/unknown.
 */
function cloaker_is_bot_user_agent($ua)
{
    $ua = strtolower($ua ?? '');
    if ($ua === '') return 0;
    $bot_keywords = [
        'googlebot',
        'bingbot',
        'slurp',
        'duckduckbot',
        'baiduspider',
        'yandexbot',
        'sogou',
        'exabot',
        'facebot',
        'ia_archiver',
        'ahrefsbot',
        'semrushbot',
        'mj12bot',
        'dotbot',
        'gigabot',
        'petalbot'
    ];
    foreach ($bot_keywords as $bot) {
        if (strpos($ua, $bot) !== false) return 1;
    }
    return 0;
}

/**
 * Helper: deteksi indikasi proxy berdasarkan header umum.
 * Return 1 jika indikasi proxy, 0 jika tidak.
 */
function cloaker_is_proxy_request()
{
    $client_ip = $_SERVER['REMOTE_ADDR'] ?? '';
    $proxy_headers = [
        'HTTP_VIA',
        'HTTP_FORWARDED',
        'HTTP_CLIENT_IP',
        'HTTP_X_PROXY_ID',
        'HTTP_X_REAL_IP',
        'HTTP_CF_CONNECTING_IP',
        'HTTP_X_FORWARDED_FOR'
    ];
    foreach ($proxy_headers as $header) {
        if (!empty($_SERVER[$header])) {
            $first_ip = trim(explode(',', $_SERVER[$header])[0]);
            if ($client_ip && $first_ip !== $client_ip) return 1;
        }
    }
    return 0;
}

/**
 * Helper: kembalikan nama parameter/path yang match dengan "Parameter Wajib".
 * - Cek segmen pertama path
 * - Jika tidak ada, cek parameter GET
 * - Jika tidak ada yang cocok, kembalikan string kosong
 */
function cloaker_get_matched_param_name()
{
    $required_param_str = get_option('cloaker_required_param', '');
    if ($required_param_str === '') return '';

    $required_params = array_filter(array_map('trim', explode(',', strtolower($required_param_str))));
    if (empty($required_params)) return '';

    // Cek segmen pertama path
    $current_path = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH), '/');
    $first_segment = strtolower(explode('/', $current_path)[0] ?? '');
    if ($first_segment !== '' && in_array($first_segment, $required_params, true)) {
        return $first_segment;
    }

    // Cek parameter GET
    foreach ($required_params as $p) {
        if ($p !== '' && isset($_GET[$p]) && $_GET[$p] !== '') return $p;
    }
    return '';
}

/**
 * Helper: kumpulkan UTM/klik id menjadi JSON (opsional untuk penyimpanan).
 */
function cloaker_collect_tracking_params_json()
{
    $keys = ['utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'gclid', 'fbclid'];
    $found = [];
    foreach ($keys as $k) {
        if (isset($_GET[$k]) && $_GET[$k] !== '') {
            $found[$k] = sanitize_text_field(wp_unslash($_GET[$k]));
        }
    }
    return empty($found) ? null : wp_json_encode($found);
}

/**
 * Helper: tulis log klik (jika fungsi tersedia) lalu lakukan redirect aman.
 * Wajib dipakai menggantikan wp_redirect langsung di rules agar data tercatat.
 */
if (!function_exists('cloaker_log_then_redirect')) {
    function cloaker_log_then_redirect()
    {
        // Tulis log jika tersedia
        if (function_exists('cloaker_save_click_report')) {
            cloaker_save_click_report();
        }
        // Ambil URL redirect aktif dari global/opsi
        $redirect_url = cloaker_get_redirect_url();
        if ($redirect_url) {
            wp_redirect(esc_url($redirect_url));
        }
        exit;
    }
}
