<?php
if (!defined('ABSPATH')) exit;

class URLCloaker_Admin_Settings_Page
{
    public static function render()
    {
?>
        <div class="wrap cloaker-settings">
            <h1>PLUGIN BOOSTER</h1>
            <form method="post" action="options.php">
                <?php
                // ✅ Halaman ini hanya untuk general
                settings_fields('url_cloaker_general');
                do_settings_sections('url_cloaker_general');
                ?>

                <!-- 🔒 General Settings -->
                <div class="cloaker-card" style="margin-top: 30px;">
                    <h2>🔒 General Settings</h2>
                    <div class="cloaker-grid">
                        <!-- Whitelist IP -->
                        <label for="cloaker_whitelist_ip">Whitelist IP</label>
                        <div>
                            <input type="text" name="cloaker_whitelist_ip" id="cloaker_whitelist_ip"
                                value="<?php echo esc_attr(get_option('cloaker_whitelist_ip', '')); ?>" />
                            <p class="description">
                                Pisahkan dengan koma untuk beberapa IP. IP di sini akan dilewati semua pengecekan.
                            </p>
                            <p><strong>IP Anda saat ini:</strong>
                                <?php echo esc_html(cloaker_get_ip_address()); ?>
                            </p>
                        </div>


                        <!-- Redirect URL -->
                        <label for="cloaker_redirect_url">Redirect URL</label>
                        <div>
                            <input type="url" name="cloaker_redirect_url" id="cloaker_redirect_url"
                                value="<?php echo esc_attr(get_option('cloaker_redirect_url')); ?>" style="width: 80%; transition: all 0.3s ease;" />
                        </div>

                        <!-- Gunakan URL Random dari Cloaking -->
                        <label for="cloaker_use_random_url">Gunakan URL Random dari Hasil Cloaking</label>
                        <div>
                            <input type="checkbox" name="cloaker_use_random_url" id="cloaker_use_random_url" value="1"
                                <?php checked(1, get_option('cloaker_use_random_url', 0)); ?> />
                            <p class="description">
                                Jika dicentang, pengunjung akan di-redirect ke salah satu URL cloaking secara acak dari database.
                                <br><em>Input Redirect URL di atas akan otomatis nonaktif.</em>
                            </p>
                        </div>

                        <!-- Parameter Wajib -->
                        <label for="cloaker_required_param">Parameter Wajib</label>
                        <div>
                            <input type="text" name="cloaker_required_param" id="cloaker_required_param"
                                value="<?php echo esc_attr(get_option('cloaker_required_param')); ?>" />
                            <p class="description">Pisahkan dengan koma: <code>info,utm,ref,token</code></p>

                            <?php
                            $param_list = array_map('trim', explode(',', get_option('cloaker_required_param', '')));
                            $param_list = array_filter($param_list); // hapus kosong
                            if (!empty($param_list)) {
                                echo '<div style="margin-top:10px;"><strong>🔗 Preview URL:</strong><br>';
                                $site_url = site_url();
                                foreach ($param_list as $p) {
                                    $url = esc_url(trailingslashit($site_url) . $p);
                                    echo '<a href="' . $url . '" target="_blank" style="display:inline-block;margin:2px 0;">' . $url . '</a><br>';
                                }
                                echo '</div>';
                            }
                            ?>
                        </div>

                        <!-- Blacklist Negara -->
                        <label for="cloaker_blacklist_country">Blacklist Negara</label>
                        <div>
                            <?php
                            $blacklist_raw = get_option('cloaker_blacklist_country', '');
                            $preselected = array_filter(array_map('trim', explode(',', strtoupper($blacklist_raw))));
                            $groups = [
                                'EU'    => ['AT', 'BE', 'BG', 'HR', 'CY', 'CZ', 'DK', 'EE', 'FI', 'FR', 'DE', 'GR', 'HU', 'IE', 'IT', 'LV', 'LT', 'LU', 'MT', 'NL', 'PL', 'PT', 'RO', 'SK', 'SI', 'ES', 'SE'],
                                'ASEAN' => ['ID', 'MY', 'SG', 'TH', 'PH', 'VN', 'KH', 'LA', 'MM', 'BN', 'TL'],
                                'GCC'   => ['AE', 'SA', 'KW', 'QA', 'OM', 'BH'],
                            ];
                            $countries = [
                                'US' => 'United States',
                                'GB' => 'United Kingdom',
                                'ID' => 'Indonesia',
                                'SG' => 'Singapore',
                                'MY' => 'Malaysia',
                                'TH' => 'Thailand',
                                'PH' => 'Philippines',
                                'VN' => 'Vietnam',
                                'KH' => 'Cambodia',
                                'LA' => 'Laos',
                                'MM' => 'Myanmar',
                                'BN' => 'Brunei',
                                'TL' => 'Timor-Leste',
                                'CN' => 'China',
                                'JP' => 'Japan',
                                'KR' => 'South Korea',
                                'IN' => 'India',
                                'PK' => 'Pakistan',
                                'AE' => 'United Arab Emirates',
                                'SA' => 'Saudi Arabia',
                                'QA' => 'Qatar',
                                'OM' => 'Oman',
                                'KW' => 'Kuwait',
                                'BH' => 'Bahrain',
                                'RU' => 'Russia',
                                'TR' => 'Türkiye',
                                'FR' => 'France',
                                'DE' => 'Germany',
                                'ES' => 'Spain',
                                'IT' => 'Italy',
                                'NL' => 'Netherlands',
                                'BE' => 'Belgium',
                                'SE' => 'Sweden',
                                'NO' => 'Norway',
                                'DK' => 'Denmark',
                                'FI' => 'Finland',
                                'PL' => 'Poland',
                                'PT' => 'Portugal',
                                'IE' => 'Ireland',
                                'CH' => 'Switzerland',
                                'AT' => 'Austria',
                                'RO' => 'Romania',
                                'CZ' => 'Czechia',
                                'SK' => 'Slovakia',
                                'HU' => 'Hungary',
                                'GR' => 'Greece',
                                'HR' => 'Croatia',
                                'SI' => 'Slovenia',
                                'BG' => 'Bulgaria',
                                'EE' => 'Estonia',
                                'LV' => 'Latvia',
                                'LT' => 'Lithuania',
                                'LU' => 'Luxembourg',
                                'MT' => 'Malta',
                                'CY' => 'Cyprus',
                                'AU' => 'Australia',
                                'NZ' => 'New Zealand',
                                'CA' => 'Canada',
                                'MX' => 'Mexico',
                                'BR' => 'Brazil',
                                'AR' => 'Argentina',
                                'CL' => 'Chile',
                                'CO' => 'Colombia',
                                'ZA' => 'South Africa',
                                'EG' => 'Egypt',
                            ];
                            ?>
                            <input type="text" id="cloaker_blacklist_search" placeholder="Cari negara/grup…" style="min-width:280px; margin-bottom:8px;">
                            <select id="cloaker_blacklist_select" multiple size="10" style="width: 100%; max-width: 560px;">
                                <optgroup label="Groups / Regions">
                                    <?php foreach ($groups as $gcode => $list): ?>
                                        <option value="<?php echo esc_attr($gcode); ?>" <?php selected(in_array($gcode, $preselected, true)); ?>>
                                            <?php echo esc_html($gcode); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                                <optgroup label="Countries">
                                    <?php foreach ($countries as $code => $name): ?>
                                        <option value="<?php echo esc_attr($code); ?>" <?php selected(in_array($code, $preselected, true)); ?>>
                                            <?php echo esc_html($name . ' (' . $code . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </optgroup>
                            </select>
                            <input type="text" name="cloaker_blacklist_country" id="cloaker_blacklist_country"
                                value="<?php echo esc_attr($blacklist_raw); ?>" style="margin-top:8px; width:100%; max-width:560px;">
                            <p class="description">
                                Pilih via dropdown (bisa multi pilih) atau ketik manual. Format disimpan tetap koma-separated, contoh:
                                <code>EU, RU, CN, US</code>.
                            </p>
                        </div>

                        <!-- Batas Hit/IP -->
                        <label for="cloaker_ip_limit">Batas Hit/IP</label>
                        <div>
                            <input type="number" name="cloaker_ip_limit" id="cloaker_ip_limit"
                                value="<?php echo esc_attr(get_option('cloaker_ip_limit', 5)); ?>" min="1" />
                            <p class="description">Jumlah maksimal request dari satu IP</p>
                            <input type="text" name="cloaker_ip_limit_interval" id="cloaker_ip_limit_interval"
                                value="<?php echo esc_attr(get_option('cloaker_ip_limit_interval', 86400)); ?>" />
                            <p class="description">
                                Masukkan waktu dalam detik. Bisa pecahan: <code>0.5</code>, <code>1</code>, <code>5</code>. Default: <code>86400</code>.
                            </p>
                        </div>

                        <!-- Referer -->
                        <label for="cloaker_valid_referer">Referer Diizinkan</label>
                        <div>
                            <input type="text" name="cloaker_valid_referer" id="cloaker_valid_referer"
                                value="<?php echo esc_attr(get_option('cloaker_valid_referer')); ?>" />
                            <p class="description">Pisahkan dengan koma: facebook.com, twitter.com</p>
                        </div>

                        <!-- Perangkat -->
                        <label>Perangkat yang Diizinkan</label>
                        <div class="inline-options">
                            <?php $selected = (array) get_option('cloaker_allowed_devices', ['desktop', 'mobile', 'tablet']); ?>
                            <label><input type="checkbox" name="cloaker_allowed_devices[]" value="desktop" <?php checked(in_array('desktop', $selected)); ?>> Desktop</label>
                            <label><input type="checkbox" name="cloaker_allowed_devices[]" value="mobile" <?php checked(in_array('mobile',  $selected)); ?>> Mobile</label>
                            <label><input type="checkbox" name="cloaker_allowed_devices[]" value="tablet" <?php checked(in_array('tablet',  $selected)); ?>> Tablet</label>
                        </div>
                    </div>
                </div>

                <!-- Bot & Proxy Detection -->
                <div class="cloaker-card" style="margin-top: 30px;">
                    <h2>🤖 Bot & Proxy Detection</h2>
                    <div class="cloaker-grid">

                        <!-- Aktifkan Pengecekan Bot -->
                        <label for="cloaker_check_bot_enable">Aktifkan Pengecekan Bot</label>
                        <div>
                            <input type="checkbox" name="cloaker_check_bot_enable" id="cloaker_check_bot_enable" value="1"
                                <?php checked(1, get_option('cloaker_check_bot_enable', 0)); ?> />
                            <p class="description">
                                Jika dicentang, sistem akan mendeteksi bot berdasarkan daftar User-Agent di bawah.
                            </p>
                        </div>

                        <!-- Daftar Bot Keywords -->
                        <label>Daftar Bot Keywords</label>
                        <div>
                            <?php
                            $bot_keywords = [
                                'googlebot',
                                'google-inspectiontool',
                                'googleother',
                                'adsbot-google',
                                'bingbot',
                                'slurp',
                                'duckduckbot',
                                'baiduspider',
                                'yandex(bot)?',
                                'sogou',
                                'exabot',
                                'facebot',
                                'ia_archiver',
                                'ahrefs(bot)?',
                                'semrush(bot)?',
                                'mj12(bot)?',
                                'dotbot',
                                'gigabot',
                                'petalbot',
                                'applebot',
                                'twitterbot',
                                'linkedinbot',
                                'pinterest',
                                'whatsapp',
                                'telegram(bot)?',
                                'discord(bot)?',
                                'byte[dD]ance(spider)?',
                                'seznambot',
                                'ccbot'
                            ];
                            echo '<ul style="margin-top:0;">';
                            foreach ($bot_keywords as $bot) {
                                echo '<li><code>' . esc_html($bot) . '</code></li>';
                            }
                            echo '</ul>';
                            ?>
                        </div>

                        <!-- Aktifkan Pengecekan Proxy -->
                        <label for="cloaker_check_proxy_enable">Aktifkan Pengecekan Proxy</label>
                        <div>
                            <input type="checkbox" name="cloaker_check_proxy_enable" id="cloaker_check_proxy_enable" value="1"
                                <?php checked(1, get_option('cloaker_check_proxy_enable', 0)); ?> />
                            <p class="description">
                                Jika dicentang, sistem akan mendeteksi proxy berdasarkan header umum berikut.
                            </p>
                        </div>

                        <!-- Daftar Proxy Headers -->
                        <label>Daftar Proxy Headers</label>
                        <div>
                            <?php
                            $proxy_headers = [
                                'HTTP_VIA',
                                'HTTP_FORWARDED',
                                'HTTP_CLIENT_IP',
                                'HTTP_X_PROXY_ID',
                                'HTTP_X_REAL_IP',
                                'HTTP_CF_CONNECTING_IP',
                                'HTTP_X_FORWARDED_FOR'
                            ];
                            echo '<ul style="margin-top:0;">';
                            foreach ($proxy_headers as $header) {
                                echo '<li><code>' . esc_html($header) . '</code></li>';
                            }
                            echo '</ul>';
                            ?>
                        </div>
                    </div>
                </div>


                <!-- 🖼️ Template Settings -->
                <div class="cloaker-card" style="margin-top: 30px;">
                    <h2>🖼️ Template Landing Page</h2>
                    <div class="cloaker-grid">
                        <label>Sumber Template</label>
                        <div class="inline-options">
                            <?php $type = get_option('cloaker_landing_type', 'library'); ?>
                            <label><input type="radio" name="cloaker_landing_type" value="library" <?php checked($type, 'library'); ?>> Template Library</label>
                            <label><input type="radio" name="cloaker_landing_type" value="custom" <?php checked($type, 'custom');  ?>> HTML Custom</label>
                        </div>

                        <label for="cloaker_library_template">Pilih Template</label>
                        <div>
                            <?php
                            $installed = cloaker_get_installed_themes_map();
                            $selected_theme = get_option('cloaker_library_template', '');
                            ?>
                            <select name="cloaker_library_template" id="cloaker_library_template">
                                <?php if (empty($installed)): ?>
                                    <option value="">(Tidak ada tema terinstal)</option>
                                <?php else: ?>
                                    <?php foreach ($installed as $slug => $theme_obj): ?>
                                        <option value="<?php echo esc_attr($slug); ?>" <?php selected($selected_theme, $slug); ?>>
                                            <?php echo esc_html($theme_obj->get('Name') . ' (' . $slug . ')'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>

                        <label for="cloaker_custom_html">HTML Custom</label>
                        <div>
                            <?php $html = get_option('cloaker_custom_html'); ?>
                            <textarea name="cloaker_custom_html" id="cloaker_custom_html" rows="8" class="large-text code"><?php echo esc_textarea($html); ?></textarea>
                        </div>

                        <label for="cloaker_landing_device">Target Device</label>
                        <div>
                            <?php $device = get_option('cloaker_landing_device', 'all'); ?>
                            <select name="cloaker_landing_device" id="cloaker_landing_device">
                                <option value="all" <?php selected($device, 'all'); ?>>Semua</option>
                                <option value="desktop" <?php selected($device, 'desktop'); ?>>Desktop</option>
                                <option value="mobile" <?php selected($device, 'mobile');  ?>>Mobile</option>
                                <option value="tablet" <?php selected($device, 'tablet');  ?>>Tablet</option>
                            </select>
                        </div>

                        <label>&nbsp;</label>
                        <div>
                            <?php
                            $preview_url = '#';
                            if ($selected_theme && cloaker_validate_theme_slug($selected_theme)) {
                                $preview_url = cloaker_build_preview_url($selected_theme);
                            }
                            ?>
                            <a href="<?php echo esc_url($preview_url); ?>" class="button button-secondary" target="_blank" rel="noopener noreferrer">👁 Preview Template</a>
                        </div>

                        <label for="cloaker_ads_code">Kode Iklan (HTML/JS)</label>
                        <div>
                            <?php $ads = get_option('cloaker_ads_code'); ?>
                            <textarea name="cloaker_ads_code" id="cloaker_ads_code" rows="6" class="large-text code"><?php echo esc_textarea($ads); ?></textarea>
                            <p class="description">
                                Masukkan script seperti AdSense atau PopAds.<br>
                                ⚠️ Google AdSense mungkin tidak tampil di preview admin. Cek di halaman publik.
                            </p>

                            <button type="button" class="button button-secondary" onclick="insertSampleAdCode()">Gunakan Sample Ad Code</button>
                            <button type="button" class="button" onclick="previewAdCode()">👁 Preview Iklan</button>

                            <div id="ads-preview" style="margin-top: 15px; padding: 10px; border: 1px dashed #ccc;">
                                <strong>Preview akan muncul di sini</strong>
                            </div>
                        </div>

                        <label for="cloaker_auto_refresh_enable">Auto Refresh Halaman</label>
                        <div>
                            <?php $enable = get_option('cloaker_auto_refresh_enable', 'no'); ?>
                            <select name="cloaker_auto_refresh_enable" id="cloaker_auto_refresh_enable">
                                <option value="no" <?php selected($enable, 'no');  ?>>Tidak</option>
                                <option value="yes" <?php selected($enable, 'yes'); ?>>Ya</option>
                            </select>
                        </div>

                        <label for="cloaker_auto_refresh_interval">Interval (detik)</label>
                        <div>
                            <?php $interval = get_option('cloaker_auto_refresh_interval', 30); ?>
                            <input type="number" name="cloaker_auto_refresh_interval" id="cloaker_auto_refresh_interval"
                                value="<?php echo esc_attr($interval); ?>" min="5" max="3600" />
                            <p class="description">Waktu tunggu sebelum halaman refresh otomatis.</p>
                        </div>
                    </div>
                </div>

                <?php submit_button('💾 Simpan Pengaturan'); ?>
            </form>
            <script type="text/javascript">
                document.addEventListener('DOMContentLoaded', function() {
                    const checkbox = document.getElementById('cloaker_use_random_url');
                    const inputUrl = document.getElementById('cloaker_redirect_url');

                    function toggleInput(animated = true) {
                        if (checkbox.checked) {
                            inputUrl.disabled = true;
                            inputUrl.style.backgroundColor = '#f0f0f0';
                            inputUrl.style.opacity = '0.6';
                            inputUrl.style.transform = animated ? 'scale(0.98)' : '';
                        } else {
                            inputUrl.disabled = false;
                            inputUrl.style.backgroundColor = '';
                            inputUrl.style.opacity = '1';
                            inputUrl.style.transform = animated ? 'scale(1)' : '';
                        }
                    }
                    toggleInput(false);
                    checkbox.addEventListener('change', function() {
                        toggleInput(true);
                        setTimeout(() => inputUrl.style.transform = '', 300);
                    });
                });
            </script>
            <script>
                (function() {
                    const selectEl = document.getElementById('cloaker_blacklist_select');
                    const inputEl = document.getElementById('cloaker_blacklist_country');
                    const searchEl = document.getElementById('cloaker_blacklist_search');

                    function syncToInput() {
                        const values = Array.from(selectEl.selectedOptions).map(o => o.value.toUpperCase());
                        const manual = (inputEl.value || '').split(',').map(s => s.trim().toUpperCase()).filter(Boolean);
                        const merged = Array.from(new Set([...manual.filter(v => !v), ...values]));
                        inputEl.value = (values.length ? values.join(', ') : manual.join(', ')).trim();
                    }

                    function preselectFromInput() {
                        const picked = (inputEl.value || '').split(',').map(s => s.trim().toUpperCase()).filter(Boolean);
                        Array.from(selectEl.options).forEach(opt => {
                            opt.selected = picked.includes(opt.value.toUpperCase());
                        });
                    }

                    function filterOptions() {
                        const q = (searchEl.value || '').toLowerCase();
                        Array.from(selectEl.options).forEach(opt => {
                            const text = opt.textContent.toLowerCase();
                            const val = opt.value.toLowerCase();
                            opt.style.display = (q === '' || text.includes(q) || val.includes(q)) ? '' : 'none';
                        });
                    }
                    selectEl.addEventListener('change', syncToInput);
                    searchEl.addEventListener('input', filterOptions);
                    preselectFromInput();
                })();

                function insertSampleAdCode() {
                    const ta = document.getElementById('cloaker_ads_code');
                    if (!ta) return;
                    ta.value = '<div style="padding:20px;border:1px solid #ddd;text-align:center">Sample Ad Box 300x250</div>';
                }

                function previewAdCode() {
                    const ta = document.getElementById('cloaker_ads_code');
                    const box = document.getElementById('ads-preview');
                    if (!ta || !box) return;
                    box.innerHTML = ta.value || '<em>(kosong)</em>';
                }
            </script>
        </div>
<?php
    }

    public static function register_settings()
    {
        /** =========================
         *  General Page
         * ========================= */
        register_setting('url_cloaker_general', 'cloaker_redirect_url');
        register_setting('url_cloaker_general', 'cloaker_required_param');
        register_setting('url_cloaker_general', 'cloaker_blacklist_country');
        register_setting('url_cloaker_general', 'cloaker_ip_limit');
        register_setting('url_cloaker_general', 'cloaker_valid_referer');
        register_setting('url_cloaker_general', 'cloaker_allowed_devices');
        register_setting('url_cloaker_general', 'cloaker_landing_type');
        register_setting('url_cloaker_general', 'cloaker_library_template'); // menyimpan slug tema
        register_setting('url_cloaker_general', 'cloaker_custom_html');
        register_setting('url_cloaker_general', 'cloaker_landing_device');
        register_setting('url_cloaker_general', 'cloaker_ads_code');
        register_setting('url_cloaker_general', 'cloaker_auto_refresh_enable');
        register_setting('url_cloaker_general', 'cloaker_auto_refresh_interval');
        register_setting('url_cloaker_general', 'cloaker_use_random_url');
        register_setting('url_cloaker_general', 'cloaker_ip_limit_interval');
        register_setting('url_cloaker_general', 'cloaker_whitelist_ip');

        register_setting('url_cloaker_general', 'cloaker_check_bot_enable');
        register_setting('url_cloaker_general', 'cloaker_check_proxy_enable');

        /** =========================
         *  Scraper Page
         * ========================= */
        register_setting('url_cloaker_scraper', 'cloaker_serpapi_key');
        register_setting('url_cloaker_scraper', 'cloaker_scraper_keyword');
        register_setting('url_cloaker_scraper', 'cloaker_scraped_urls');
        register_setting('url_cloaker_scraper', 'cloaker_scraper_domain');
    }
}
