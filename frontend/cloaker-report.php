<?php
if (!defined('ABSPATH')) exit;


function cloaker_save_click_report() {
    // Cegah double log dalam satu request
    if (!empty($GLOBALS['cloaker_report_written'])) return;
    $GLOBALS['cloaker_report_written'] = 1;

    global $wpdb;
    $table = $wpdb->prefix . 'cloaker_click_reports';

    $ip          = cloaker_get_ip_address();
    $ua_raw      = $_SERVER['HTTP_USER_AGENT'] ?? '';
    $user_agent  = $ua_raw !== '' ? sanitize_textarea_field($ua_raw) : '';
    $referer     = isset($_SERVER['HTTP_REFERER']) ? esc_url_raw($_SERVER['HTTP_REFERER']) : '';
    $request_uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field($_SERVER['REQUEST_URI']) : '';

    // ✅ Ambil redirect yang AKTIF (bukan dari $GLOBALS['cloaker_redirect_url'])
    $redirect    = esc_url_raw(cloaker_get_redirect_url());

    $device      = cloaker_get_device_type();
    $country     = isset($GLOBALS['cloaker_country_code'])
        ? strtoupper(sanitize_text_field($GLOBALS['cloaker_country_code']))
        : '';

    // 🔁 Fallback: kalau country masih kosong, lookup cepat + cache per IP
    if ($country === '') {
        $geo_key = 'cloaker_geo_' . md5($ip);
        $cached  = get_transient($geo_key);
        if ($cached !== false) {
            $country = $cached;
        } else {
            $resp = wp_remote_get("http://ip-api.com/json/{$ip}?fields=status,countryCode", ['timeout' => 3]);
            if (!is_wp_error($resp)) {
                $data = json_decode(wp_remote_retrieve_body($resp), true);
                if (($data['status'] ?? '') === 'success' && !empty($data['countryCode'])) {
                    $country = strtoupper($data['countryCode']);
                    set_transient($geo_key, $country, 12 * HOUR_IN_SECONDS);
                }
            }
        }
    }

    $is_bot      = isset($GLOBALS['cloaker_is_bot']) ? (int)!!$GLOBALS['cloaker_is_bot'] : cloaker_is_bot_user_agent($ua_raw);
    $is_proxy    = isset($GLOBALS['cloaker_is_proxy']) ? (int)!!$GLOBALS['cloaker_is_proxy'] : cloaker_is_proxy_request();
    $whitelisted = isset($GLOBALS['cloaker_whitelisted']) ? (int)!!$GLOBALS['cloaker_whitelisted'] : 0;

    $matched     = cloaker_get_matched_param_name();
    $random_url  = isset($GLOBALS['cloaker_random_url']) ? (int)!!$GLOBALS['cloaker_random_url'] : 0;
    $cloaked_id  = isset($GLOBALS['cloaker_cloaked_id']) ? intval($GLOBALS['cloaker_cloaked_id']) : null;

    $wpdb->insert($table, [
        'ip'            => $ip,
        'user_agent'    => $user_agent,
        'referer'       => $referer,
        'request_uri'   => $request_uri,
        'redirect_url'  => $redirect,              // ✅ sekarang terisi
        'device'        => $device,
        'country_code'  => $country ?: null,       // ✅ fallback terpakai
        'is_bot'        => $is_bot,
        'is_proxy'      => $is_proxy,
        'whitelisted'   => $whitelisted,
        'matched_param' => $matched,
        'random_url'    => $random_url,
        'cloaked_id'    => $cloaked_id,
        'clicked_at'    => current_time('mysql'),
    ]);
}


function cloaker_click_report_page() {
    if (!current_user_can('manage_plugin_booster') && !current_user_can('manage_options')) {
        wp_die('Akses ditolak');
    }

    ?>
    <div class="wrap" style="margin-top: 30px;">
        <h1 class="wp-heading-inline">Report Clicks from Visitor</h1>
        <p>Gunakan filter berikut untuk mencari klik berdasarkan tanggal atau IP.</p>

        <div style="margin-bottom:20px;">
            <label for="date">Tanggal:</label>
            <input type="date" id="date" />
            <label for="ip" style="margin-left:10px;">IP:</label>
            <input type="text" id="ip" placeholder="Cari IP" />
            <button id="filter-btn" class="button button-secondary">Filter</button>
            <button type="button" id="clear-click-report" class="button button-danger" style="background:#dc3232;color:#fff;margin-left:10px;">
                Clear All Data
            </button>
        </div>

        <table id="click-report-table" class="wp-list-table widefat striped" style="width: 100%;">
    <thead>
    <tr>
        <th>#</th>
        <th>IP</th>
        <th>Country</th>
        <th>Device</th>
        <th>Referer</th>
        <th>Request</th>
        <th>Redirect</th>
        <th>Bot</th>
        <th>Proxy</th>
        <th>Whitelist</th>
        <th>Random</th>
        <th>User Agent</th>
        <th>Waktu Klik</th>
    </tr>
</thead>

</table>

    </div>

    <!-- Load DataTables -->
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
    <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>

    <script type="text/javascript">
    jQuery(document).ready(function($){
        var table = $('#click-report-table').DataTable({
    "processing": true,
    "serverSide": true,
    "ajax": {
        "url": ajaxurl,
        "type": "POST",
        "data": function(d){
            d.action = "cloaker_load_click_report";
            d.date = $('#date').val();
            d.ip = $('#ip').val();
        }
    },
    "columns": [
    { "data": null, "render": function(data, type, row, meta) {
            return meta.row + meta.settings._iDisplayStart + 1;
        }, "orderable": false
    },
    { "data": "ip" },
    { "data": "country_code", "defaultContent": "" },
    { "data": "device", "defaultContent": "" },
    { "data": "referer", "defaultContent": "", "render": function(v){
            if(!v) return "";
            var safe = $('<div/>').text(v).html();
            return '<a href="'+safe+'" target="_blank" rel="noopener">'+safe+'</a>';
        }
    },
    { "data": "request_uri", "defaultContent": "" },
    { "data": "redirect_url", "defaultContent": "", "render": function(v){
            if(!v) return "";
            var safe = $('<div/>').text(v).html();
            return '<a href="'+safe+'" target="_blank" rel="noopener">'+safe+'</a>';
        }
    },
    { "data": "is_bot", "render": function(v){ return v == 1 ? 'Yes' : 'No'; } },
    { "data": "is_proxy", "render": function(v){ return v == 1 ? 'Yes' : 'No'; } },
    { "data": "whitelisted", "render": function(v){ return v == 1 ? 'Yes' : 'No'; } },
    { "data": "random_url", "render": function(v){ return v == 1 ? 'Yes' : 'No'; } },
    { "data": "user_agent", "defaultContent": "", "render": function(v){
            // escape agar aman ditampilkan (hindari XSS)
            return $('<div/>').text(v || '').html();
        }
    },
    { "data": "clicked_at" }
],

    "lengthMenu": [[10, 25, 50, 100], [10, 25, 50, 100]],
    "pageLength": 10
});


        $('#filter-btn').on('click', function(){
            table.ajax.reload();
        });

        $('#clear-click-report').on('click', function(){
            if(confirm('Apakah Anda yakin ingin menghapus SEMUA data klik? Tindakan ini tidak dapat dibatalkan!')){
                $.post(ajaxurl, { action: 'cloaker_clear_click_report' }, function(response){
                    if(response.success){
                        alert('Semua data berhasil dihapus.');
                        table.ajax.reload();
                    } else {
                        alert('Gagal menghapus data!');
                    }
                });
            }
        });
    });
    </script>
    <?php
}

// ========================
// 1️⃣ AJAX Load DataTables
// ========================
add_action('wp_ajax_cloaker_load_click_report', function() {
    global $wpdb;
    $table = $wpdb->prefix . 'cloaker_click_reports';

    $start  = intval($_POST['start'] ?? 0);
    $length = intval($_POST['length'] ?? 10);

    $date_filter = sanitize_text_field($_POST['date'] ?? '');
    $ip_filter   = sanitize_text_field($_POST['ip'] ?? '');

    $where = "1=1";
    if ($date_filter) {
        $where .= $wpdb->prepare(" AND DATE(clicked_at) = %s", $date_filter);
    }
    if ($ip_filter) {
        $like = '%' . $wpdb->esc_like($ip_filter) . '%';
        $where .= $wpdb->prepare(" AND ip LIKE %s", $like);
    }

    $total = (int) $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE $where");

    // Ambil kolom baru
    $rows = $wpdb->get_results($wpdb->prepare(
    "SELECT id, ip, user_agent, referer, request_uri, redirect_url, device, country_code,
            is_bot, is_proxy, whitelisted, matched_param, random_url, cloaked_id, clicked_at
     FROM $table
     WHERE $where
     ORDER BY clicked_at DESC
     LIMIT %d OFFSET %d",
    $length, $start
), ARRAY_A);

    wp_send_json([
        "draw" => intval($_POST['draw'] ?? 1),
        "recordsTotal" => $total,
        "recordsFiltered" => $total,
        "data" => $rows
    ]);
});


// ========================
// 2️⃣ AJAX Clear All Data
// ========================
add_action('wp_ajax_cloaker_clear_click_report', function() {
    if (!current_user_can('manage_plugin_booster') && !current_user_can('manage_options')) {
        wp_send_json_error(['message' => 'Akses ditolak']);
    }

    global $wpdb;
    $table = $wpdb->prefix . 'cloaker_click_reports';
    $wpdb->query("TRUNCATE TABLE $table");
    wp_send_json_success(['message' => 'All click reports cleared']);
});
