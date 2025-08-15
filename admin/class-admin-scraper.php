<?php
if (!defined('ABSPATH')) exit;

class URLCloaker_Admin_Scraper
{

 public static function render()
{
?>
    <div class="wrap cloaker-settings" style="width: 100%;">
        <h1 style="display:flex;align-items:center;gap:8px;">
            <span class="dashicons dashicons-admin-links"></span> Scraper Settings
        </h1>

        <div class="card" style="padding:20px;max-width:900px;margin-top:20px;">

            <!-- Form Pengaturan -->
            <h2 style="margin-top:0;">🔧 Pengaturan Scraper</h2>
            <p>Masukkan API Key dan domain yang ingin di-scrape.</p>
            <form method="post" action="options.php" class="cloaker-form">
                <?php
                settings_fields('url_cloaker_scraper');
                do_settings_sections('url_cloaker_scraper');
                ?>
                <table class="form-table">
                    <tr>
                        <th scope="row"><label for="cloaker_serpapi_key">🔑 SerpAPI Key</label></th>
                        <td><input type="text" name="cloaker_serpapi_key" id="cloaker_serpapi_key" value="<?php echo esc_attr(get_option('cloaker_serpapi_key')); ?>" class="regular-text code" style="width:350px;" /></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cloaker_scraper_domain">🌐 Domain untuk Scraping</label></th>
                        <td><input type="text" name="cloaker_scraper_domain" id="cloaker_scraper_domain" value="<?php echo esc_attr(get_option('cloaker_scraper_domain')); ?>" class="regular-text" placeholder="contoh: domain.com" style="width:350px;" /></td>
                    </tr>
                </table>
                <?php submit_button('💾 Simpan Pengaturan'); ?>
            </form>

            <hr style="margin:30px 0;">

            <!-- Form Scraping Manual -->
            <h2>⚡ Scraping Manual & Auto Cloaking</h2>
            <p>Tekan tombol di bawah untuk memulai scraping <strong>site:domain</strong> dan otomatis generate URL cloaking.</p>
            <form method="post" style="margin-bottom:20px;">
                <?php wp_nonce_field('do_scrape_action', 'do_scrape_nonce'); ?>
                <?php submit_button('🚀 Mulai Scraping Sekarang', 'primary', 'do_scrape'); ?>
            </form>

            <?php
            // ✅ Preview hasil scrape
            $stored_urls = get_option('cloaker_scraped_urls', []);
            if (!empty($stored_urls)) {
                echo "<h3>📄 Preview 10 Hasil Scrape Terbaru:</h3>";
                echo "<table class='widefat striped' style='margin-top:10px;'>";
                echo "<thead><tr><th style='width:50px'>No</th><th>Scraped URL</th></tr></thead><tbody>";

                foreach (array_slice($stored_urls, 0, 10) as $i => $url) {
                    echo "<tr>
                        <td>" . ($i + 1) . "</td>
                        <td><a href='" . esc_url($url) . "' target='_blank'>" . esc_html($url) . "</a></td>
                    </tr>";
                }
                echo "</tbody></table>";
            }

            // ✅ Proses scraping manual
            if (isset($_POST['do_scrape']) && check_admin_referer('do_scrape_action', 'do_scrape_nonce')) {
                $domain = get_option('cloaker_scraper_domain');
                $results = cloaker_scrape_from_domain($domain);

                echo "<div class='notice notice-info is-dismissible'><p>🔍 Berhasil scrape <strong>" . count($results) . "</strong> URL dari Google (<code>site:$domain</code>).</p></div>";

                if (!empty($results)) {
                    $masking_urls = cloaker_generate_masking_urls();
                    echo "<div class='notice notice-success is-dismissible'><p>🎭 Berhasil generate <strong>" . count($masking_urls) . "</strong> URL cloaking.</p></div>";

                    if (!empty($masking_urls)) {
                        echo "<h3>🎭 Preview URL Cloaking</h3>";
                        echo "<table class='widefat striped'>";
                        echo "<thead><tr><th>No</th><th>Original URL</th><th>Cloaked URL</th><th>Copy</th></tr></thead><tbody>";

                        foreach ($masking_urls as $index => $cloak_url) {
                            $original_url = isset($results[$index]) ? $results[$index] : '-';
                            echo "<tr>
                                <td>" . ($index + 1) . "</td>
                                <td><a style='color:#2271b1;' href='" . esc_url($original_url) . "' target='_blank'>" . esc_html($original_url) . "</a></td>
                                <td><a style='color:#1d7e1d;font-weight:bold;' href='" . esc_url($cloak_url) . "' target='_blank'>" . esc_html($cloak_url) . "</a></td>
                                <td><button type='button' class='button copy-btn' data-url='" . esc_attr($cloak_url) . "'>📋 Copy</button></td>
                            </tr>";
                        }

                        echo "</tbody></table>";

                        // JS Copy Button
                        echo "<script>
                        document.querySelectorAll('.copy-btn').forEach(btn => {
                            btn.addEventListener('click', function() {
                                navigator.clipboard.writeText(this.dataset.url).then(() => {
                                    this.textContent = '✅ Copied!';
                                    this.style.backgroundColor = '#46b450';
                                    setTimeout(() => {
                                        this.textContent = '📋 Copy';
                                        this.style.backgroundColor = '';
                                    }, 2000);
                                });
                            });
                        });
                        </script>";
                    }
                }
            }
            ?>
        </div>
    </div>
<?php
}

}

/**
 * Fungsi scraping site:domain.com
 */
function cloaker_scrape_from_domain($domain)
{
    $api_key = get_option('cloaker_serpapi_key');
    if (!$api_key || !$domain) return [];

    $url = 'https://serpapi.com/search.json?q=' . urlencode("site:$domain") . '&hl=id&api_key=' . $api_key;
    $response = wp_remote_get($url);
    if (is_wp_error($response)) return [];

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    $results = [];
    if (!empty($data['organic_results'])) {
        foreach ($data['organic_results'] as $result) {
            if (!empty($result['link'])) {
                $results[] = $result['link'];
            }
        }
    }

    // ✅ Simpan hasil scrape di option sendiri
    update_option('cloaker_scraped_urls', $results);

    return $results;
}

/**
 * Ambil random link dari hasil scrape
 */
function cloaker_get_random_link()
{
    $urls = get_option('cloaker_scraped_urls', []);
    if (empty($urls)) return false;

    return $urls[array_rand($urls)];
}

function cloaker_get_page_title($url)
{
    $response = wp_remote_get($url, ['timeout' => 5]);
    if (is_wp_error($response)) return false;

    $body = wp_remote_retrieve_body($response);
    if (preg_match('/<title>(.*?)<\/title>/is', $body, $matches)) {
        return wp_strip_all_tags($matches[1]);
    }
    return false;
}

function cloaker_generate_slug($title, $original_url)
{
    // Buat slug dari judul halaman
    $slug = sanitize_title($title);

    // 🔹 Limit panjang slug agar rapi (maks 60 karakter)
    if (strlen($slug) > 60) {
        $slug = substr($slug, 0, 57) . '-' . substr(md5($original_url), 0, 3);
    }

    // Tambahkan prefix "go/" agar lebih natural
    return 'go/' . $slug;
}

/**
 * ================================
 * Generate URL Cloaking
 * ================================
 */
function cloaker_generate_masking_urls() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cloaker_urls';

    $urls = get_option('cloaker_scraped_urls', []);
    if (empty($urls)) return [];

    $masking_urls = [];

    foreach ($urls as $original_url) {
        $original_url = esc_url_raw($original_url);

        // Cek apakah sudah ada di DB
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT cloaked_slug FROM $table_name WHERE original_url = %s",
            $original_url
        ));

        if ($exists) {
            $slug = $exists;
        } else {
            // Generate slug
            $title = cloaker_get_page_title($original_url);
            $slug = $title ? cloaker_generate_slug($title, $original_url) : 'r/' . substr(md5($original_url), 0, 6);

            // Pastikan slug unik
            $i = 1;
            $original_slug = $slug;
            while ($wpdb->get_var($wpdb->prepare("SELECT id FROM $table_name WHERE cloaked_slug = %s", $slug))) {
                $slug = $original_slug . '-' . $i;
                $i++;
            }

            $cloak_url = home_url("/$slug");

            // Simpan ke tabel
            $wpdb->insert($table_name, [
                'original_url' => $original_url,
                'cloaked_slug' => $slug,
                'cloaked_url'  => $cloak_url,
            ]);
        }

        $masking_urls[] = home_url("/$slug");
    }

    return $masking_urls;
}





function cloaker_handle_masking_redirect() {
    global $wpdb;
    $table_name = $wpdb->prefix . 'cloaker_urls';

    $request_uri = trim($_SERVER['REQUEST_URI'], '/');

    $row = $wpdb->get_row($wpdb->prepare(
        "SELECT * FROM $table_name WHERE cloaked_slug = %s",
        $request_uri
    ));

    if ($row) {
        // Increment click count
        $wpdb->query($wpdb->prepare(
            "UPDATE $table_name SET click_count = click_count + 1 WHERE id = %d",
            $row->id
        ));

        wp_redirect($row->original_url, 301);
        exit;
    }
}
add_action('template_redirect', 'cloaker_handle_masking_redirect');




/**
 * Shortcode [cloaker_redirect]
 * Memicu proses cloaking otomatis saat shortcode ditampilkan di halaman/post
 */
function cloaker_redirect_shortcode()
{
    $random_url = cloaker_get_random_link();
    if (!$random_url) {
        return "<p>❌ Tidak ada URL untuk cloaking. Silakan lakukan scraping dahulu.</p>";
    }

    // Redirect otomatis
    wp_redirect($random_url);
    exit;
}
add_shortcode('cloaker_redirect', 'cloaker_redirect_shortcode');
