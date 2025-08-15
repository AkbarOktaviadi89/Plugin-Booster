<?php
if (!defined('ABSPATH')) exit;

class URLCloaker_Admin_Analytics {

    public static function render() {
        ?>
        <div class="wrap">
            <h1><span class="dashicons dashicons-chart-line"></span> Cloaker Analytics</h1>
            <p>Analitik performa URL cloaking Anda, termasuk jumlah klik harian, tabel interaktif, dan export CSV.</p>

            <!-- Filter Tanggal -->
            <div style="margin-bottom:20px;">
                <label for="start-date"><strong>📅 Dari:</strong></label>
                <input type="date" id="start-date" value="<?php echo esc_attr(date('Y-m-01')); ?>">
                <label for="end-date"><strong>📅 Sampai:</strong></label>
                <input type="date" id="end-date" value="<?php echo esc_attr(date('Y-m-d')); ?>">
                <button id="filter-btn" class="button button-secondary">Filter</button>
                <button id="clear-all" class="button button-danger" style="background:#dc3232;color:#fff;margin-left:10px;">🗑 Clear All Data</button>
            </div>

            <!-- Grafik Klik per Hari -->
            <h2>📊 Grafik Klik per Hari</h2>
            <canvas id="clickChart" height="100" style="max-width:800px;background:#fff;padding:15px;border:1px solid #ddd;border-radius:6px;"></canvas>

            <hr style="margin:30px 0;">

            <!-- DataTables untuk Analytics -->
            <h2>📄 Detail Data URL Cloaking</h2>
            <table id="cloaker-table" class="wp-list-table widefat striped" style="width:100%;">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Original URL</th>
                        <th>Cloaked URL</th>
                        <th>Clicks</th>
                        <th>Created At</th>
                    </tr>
                </thead>
            </table>

            <button id="export-csv" class="button button-primary" style="margin-top:20px;">📥 Export CSV</button>
        </div>

        <!-- Load Library -->
        <link rel="stylesheet" href="https://cdn.datatables.net/1.13.4/css/jquery.dataTables.min.css">
        <link rel="stylesheet" href="https://cdn.datatables.net/buttons/2.4.1/css/buttons.dataTables.min.css">
        <script src="https://cdn.datatables.net/1.13.4/js/jquery.dataTables.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/dataTables.buttons.min.js"></script>
        <script src="https://cdn.datatables.net/buttons/2.4.1/js/buttons.html5.min.js"></script>
        <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

        <script>
        jQuery(document).ready(function($) {
            let chartInstance = null;

            // =====================
            // 1️⃣ DataTables
            // =====================
            var table = $('#cloaker-table').DataTable({
                "processing": true,
                "serverSide": true,
                "ajax": {
                    "url": ajaxurl,
                    "type": "POST",
                    "data": function(d){
                        d.action = "cloaker_load_data";
                        d.start_date = $('#start-date').val();
                        d.end_date = $('#end-date').val();
                    }
                },
                "columns": [
                    { 
                        "data": null,
                        "render": function(data, type, row, meta) {
                            return meta.row + meta.settings._iDisplayStart + 1;
                        },
                        "orderable": false
                    },
                    { "data": "original_url",
                      "render": function(data) {
                          return '<a href="'+data+'" target="_blank">'+data+'</a>';
                      }
                    },
                    { "data": "cloaked_url",
                      "render": function(data) {
                          return '<a href="'+data+'" target="_blank" style="color:#1d7e1d;font-weight:bold;">'+data+'</a>';
                      }
                    },
                    { "data": "click_count" },
                    { "data": "created_at" }
                ],
                "pageLength": 10
            });

            // Export CSV
            $('#export-csv').on('click', function() {
                let start = $('#start-date').val();
                let end = $('#end-date').val();
                window.location.href = ajaxurl + "?action=cloaker_export_csv&start_date="+start+"&end_date="+end;
            });

            // =====================
            // 2️⃣ Load Chart
            // =====================
            function loadChart(){
                $.post(ajaxurl, { 
                    action: "cloaker_click_chart",
                    start_date: $('#start-date').val(),
                    end_date: $('#end-date').val()
                }, function(response){
                    if(response.success){
                        const ctx = document.getElementById('clickChart').getContext('2d');

                        if(chartInstance !== null){
                            chartInstance.destroy();
                        }

                        chartInstance = new Chart(ctx, {
                            type: 'line',
                            data: {
                                labels: response.data.labels,
                                datasets: [{
                                    label: 'Jumlah Klik per Hari',
                                    data: response.data.counts,
                                    borderColor: '#2271b1',
                                    backgroundColor: 'rgba(34,113,177,0.1)',
                                    fill: true,
                                    tension: 0.3,
                                    borderWidth: 2,
                                    pointBackgroundColor: '#2271b1'
                                }]
                            },
                            options: {
                                responsive: true,
                                plugins: {
                                    legend: { display: true },
                                    tooltip: { mode: 'index', intersect: false }
                                },
                                scales: {
                                    x: { title: { display: true, text: 'Tanggal' } },
                                    y: { title: { display: true, text: 'Klik' }, beginAtZero: true }
                                }
                            }
                        });
                    }
                });
            }

            // Initial load
            loadChart();

            // Filter button
            $('#filter-btn').on('click', function(){
                loadChart();
                table.ajax.reload();
            });

            // =====================
            // 3️⃣ Clear All Data
            // =====================
            $('#clear-all').on('click', function(){
                if(confirm('Apakah Anda yakin ingin menghapus SEMUA data URL Cloaker? Tindakan ini tidak dapat dibatalkan!')){
                    $.post(ajaxurl, { action: 'cloaker_clear_all' }, function(response){
                        if(response.success){
                            alert('Semua data berhasil dihapus.');
                            table.ajax.reload();
                            loadChart();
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
}

// ========================
// 4️⃣ Clear All Data
// ========================
add_action('wp_ajax_cloaker_clear_all', function() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cloaker_urls';
    $wpdb->query("TRUNCATE TABLE $table_name");
    wp_send_json_success(['message' => 'All data cleared']);
});



// ========================
// 1️⃣ DataTables Server-Side dengan Filter Tanggal
// ========================
add_action('wp_ajax_cloaker_load_data', function() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cloaker_urls';

    $start  = intval($_POST['start'] ?? 0);
    $length = intval($_POST['length'] ?? 10);

    $start_date = sanitize_text_field($_POST['start_date'] ?? '');
    $end_date = sanitize_text_field($_POST['end_date'] ?? '');

    $where = "1=1";
    if($start_date && $end_date){
        $where .= $wpdb->prepare(" AND DATE(created_at) BETWEEN %s AND %s", $start_date, $end_date);
    }

    $total = $wpdb->get_var("SELECT COUNT(*) FROM $table_name WHERE $where");

    $rows = $wpdb->get_results($wpdb->prepare(
        "SELECT * FROM $table_name WHERE $where ORDER BY created_at DESC LIMIT %d, %d",
        $start, $length
    ), ARRAY_A);

    wp_send_json([
        "draw" => intval($_POST['draw'] ?? 1),
        "recordsTotal" => $total,
        "recordsFiltered" => $total,
        "data" => $rows
    ]);
});

// ========================
// 2️⃣ Export CSV dengan Filter Tanggal
// ========================
add_action('wp_ajax_cloaker_export_csv', function() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cloaker_urls';

    $start_date = sanitize_text_field($_GET['start_date'] ?? '');
    $end_date = sanitize_text_field($_GET['end_date'] ?? '');
    $where = "1=1";
    if($start_date && $end_date){
        $where .= $wpdb->prepare(" AND DATE(created_at) BETWEEN %s AND %s", $start_date, $end_date);
    }

    $rows = $wpdb->get_results("SELECT * FROM $table_name WHERE $where ORDER BY created_at DESC", ARRAY_A);

    header('Content-Type: text/csv');
    header('Content-Disposition: attachment;filename=cloaker-urls.csv');

    $output = fopen('php://output', 'w');
    fputcsv($output, ['#', 'Original URL', 'Cloaked URL', 'Clicks', 'Created At']);

    $num = 1;
    foreach ($rows as $row) {
        fputcsv($output, [
            $num++,
            $row['original_url'],
            $row['cloaked_url'],
            $row['click_count'],
            $row['created_at']
        ]);
    }

    fclose($output);
    exit;
});

// ========================
// 3️⃣ Data untuk Chart Klik per Hari dengan Hari Kosong = 0
// ========================
add_action('wp_ajax_cloaker_click_chart', function() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cloaker_urls';

    // Ambil rentang tanggal dari filter atau default bulan ini
    $start_date = sanitize_text_field($_POST['start_date'] ?? date('Y-m-01'));
    $end_date   = sanitize_text_field($_POST['end_date'] ?? date('Y-m-d'));

    // Ambil klik per hari dari DB
    $results = $wpdb->get_results($wpdb->prepare("
        SELECT DATE(created_at) as day, SUM(click_count) as clicks
        FROM $table_name
        WHERE DATE(created_at) BETWEEN %s AND %s
        GROUP BY DATE(created_at)
        ORDER BY day ASC
    ", $start_date, $end_date), ARRAY_A);

    // Konversi hasil ke associative array: 'YYYY-MM-DD' => clicks
    $click_map = [];
    foreach($results as $row){
        $click_map[$row['day']] = (int)$row['clicks'];
    }

    // Generate semua tanggal di rentang
    $labels = [];
    $counts = [];
    $current = strtotime($start_date);
    $end = strtotime($end_date);

    while ($current <= $end) {
        $date = date('Y-m-d', $current);
        $labels[] = $date;
        $counts[] = $click_map[$date] ?? 0; // isi 0 jika tidak ada data
        $current = strtotime("+1 day", $current);
    }

    wp_send_json_success([
        'labels' => $labels,
        'counts' => $counts
    ]);
});
