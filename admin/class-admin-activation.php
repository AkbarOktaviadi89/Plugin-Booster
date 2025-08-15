<?php
if (!defined('ABSPATH')) exit;

class URLCloaker_Admin_Activation {
    public static function activation_form_page() {
        if (!current_user_can('manage_options')) return;

        ?>
        <div class="wrap">
            <h1 style="display:flex;align-items:center;gap:10px;">
                <span class="dashicons dashicons-lock" style="color:#2271b1;font-size:32px;"></span>
                Aktivasi Piko Plugin Booster
            </h1>
            <p>Masukkan kode lisensi yang Anda dapatkan untuk mengaktifkan semua fitur plugin ini.</p>

            <div style="max-width:500px;background:#fff;border:1px solid #ccd0d4;padding:20px;border-radius:8px;box-shadow:0 1px 2px rgba(0,0,0,0.05);">
                <?php
                if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activation_code'])) {
                    $license_key = sanitize_text_field($_POST['activation_code']);
                    $domain = $_SERVER['SERVER_NAME'];

                    // Kirim cek ke Laravel (sekalian bind domain)
                    $url = add_query_arg([
                        'key' => $license_key,
                        'domain' => $domain
                    ], 'https://meta-tekno.web.id/api/check-license');

                    $response = wp_remote_get($url, ['timeout' => 15]);

                    if (!is_wp_error($response)) {
                        $data = json_decode(wp_remote_retrieve_body($response), true);

                        if (isset($data['valid']) && $data['valid'] === true) {
                            update_option('piko_plugin_license_key', $license_key);
                            echo '<div class="notice notice-success is-dismissible"><p><strong>✅ Aktivasi berhasil!</strong> Plugin siap digunakan.</p></div>';
                            echo '<p><a href="' . esc_url(admin_url('admin.php?page=piko-plugin-booster-settings')) . '" class="button button-primary">Buka Piko Plugin Booster</a></p>';
                        } else {
                            echo '<div class="notice notice-error is-dismissible"><p><strong>❌ ' . esc_html($data['message'] ?? 'Aktivasi gagal') . '</strong></p></div>';
                        }
                    } else {
                        echo '<div class="notice notice-error is-dismissible"><p><strong>❌ Gagal menghubungi server aktivasi.</strong></p></div>';
                    }
                }
                ?>

                <form method="POST" style="margin-top:15px;">
                    <label for="activation_code" style="font-weight:600;display:block;margin-bottom:5px;">Kode Aktivasi</label>
                    <input type="text" name="activation_code" id="activation_code" placeholder="Masukkan kode lisensi Anda" required style="width:100%;padding:10px;border:1px solid #ccd0d4;border-radius:4px;margin-bottom:15px;font-family:monospace;font-size:14px;">
                    <button type="submit" class="button button-primary button-large" style="width:100%;font-size:16px;height:40px;">
                        <span class="dashicons dashicons-yes-alt" style="vertical-align:middle;margin-right:5px;"></span> Aktivasi Sekarang
                    </button>
                </form>

                <p style="margin-top:15px;font-size:13px;color:#666;">Jika belum memiliki kode aktivasi, silakan hubungi tim support kami.</p>
            </div>
        </div>
        <?php
    }
}
