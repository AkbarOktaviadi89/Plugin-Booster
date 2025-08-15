<?php
/**
 * PENTING (sesuai ketentuan kamu):
 * - HTML TIDAK DIUBAH.
 * - Fungsi asli & alur utama tetap sama; hanya ditingkatkan kualitas SEO, keamanan, dan stabilitas AI.
 * - Tambahan fitur: Reading Time, Auto-Featured Image, Schema ItemList.
 */

if (!defined('ABSPATH')) exit;

add_action('wp_ajax_cloaker_run_auto_post_ai', 'cloaker_run_auto_post_ai');

/**
 * Halaman Pengaturan: Provider & API Key + Auto Posting
 * Keamanan:
 * - Cek capability.
 * - Nonce untuk penyimpanan.
 * Catatan: HTML form & JS UX dipertahankan persis seperti semula (TIDAK diubah).
 */
function cloaker_api_key_page() {
    if (!current_user_can('manage_plugin_booster') && !current_user_can('manage_options')) {
        wp_die('Akses ditolak');
    }

    // Simpan API Key & provider (nonce aman)
    if (isset($_POST['cloaker_api_key_nonce']) && wp_verify_nonce($_POST['cloaker_api_key_nonce'], 'cloaker_save_api_key')) {
        update_option('cloaker_ai_provider', sanitize_text_field($_POST['provider']));
        update_option('cloaker_ai_api_key_openrouter', sanitize_text_field($_POST['api_key_openrouter']));
        update_option('cloaker_ai_api_key_openai', sanitize_text_field($_POST['api_key_openai']));
        update_option('cloaker_ai_api_key_anthropic', sanitize_text_field($_POST['api_key_anthropic']));
        update_option('cloaker_ai_api_key_gemini', sanitize_text_field($_POST['api_key_gemini']));
        echo '<div class="notice notice-success is-dismissible"><p>✅ Pengaturan berhasil disimpan.</p></div>';
    }

    // Ambil nilai pengaturan
    $provider = get_option('cloaker_ai_provider', 'openrouter');
    $key_openrouter = get_option('cloaker_ai_api_key_openrouter', '');
    $key_openai = get_option('cloaker_ai_api_key_openai', '');
    $key_anthropic = get_option('cloaker_ai_api_key_anthropic', '');
    $key_gemini = get_option('cloaker_ai_api_key_gemini', '');

    echo '<div class="wrap"><h1 class="wp-heading-inline">⚙️ Pengaturan API & Auto Posting AI</h1><hr>';

    // ==========================
    // CARD 1: Pengaturan API Key
    // ==========================
    echo '<div class="postbox" style="max-width:800px;margin-top:20px;">
            <h2 class="hndle"><span class="dashicons dashicons-lock"></span> Pengaturan Provider & API Key</h2>
            <div class="inside">
                <form method="post" style="margin-bottom:20px;">
                    ' . wp_nonce_field('cloaker_save_api_key', 'cloaker_api_key_nonce', true, false) . '
                    <table class="form-table" style="width:100%;">
                        <tr>
                            <th scope="row"><label for="provider">Pilih Provider AI</label></th>
                            <td>
                                <select name="provider" id="provider">
                                    <option value="openrouter" ' . selected($provider, 'openrouter', false) . '>OpenRouter</option>
                                    <option value="openai" ' . selected($provider, 'openai', false) . '>OpenAI</option>
                                    <option value="anthropic" ' . selected($provider, 'anthropic', false) . '>Anthropic (Claude)</option>
                                    <option value="gemini" ' . selected($provider, 'gemini', false) . '>Google Gemini</option>
                                </select>
                                <p class="description">Pilih provider AI yang ingin digunakan untuk auto posting.</p>
                            </td>
                        </tr>
                        <tr><th>API Key OpenRouter</th><td><input type="text" name="api_key_openrouter" value="' . esc_attr($key_openrouter) . '" class="regular-text code" placeholder="Masukkan API Key OpenRouter..." /></td></tr>
                        <tr><th>API Key OpenAI</th><td><input type="text" name="api_key_openai" value="' . esc_attr($key_openai) . '" class="regular-text code" placeholder="Masukkan API Key OpenAI..." /></td></tr>
                        <tr><th>API Key Anthropic</th><td><input type="text" name="api_key_anthropic" value="' . esc_attr($key_anthropic) . '" class="regular-text code" placeholder="Masukkan API Key Anthropic..." /></td></tr>
                        <tr><th>API Key Google Gemini</th><td><input type="text" name="api_key_gemini" value="' . esc_attr($key_gemini) . '" class="regular-text code" placeholder="Masukkan API Key Google Gemini..." /></td></tr>
                    </table>';
    submit_button('💾 Simpan Pengaturan');
    echo '</form></div></div>';

    // ==========================
    // CARD 2: Auto Posting AI
    // ==========================
    echo '<div class="postbox" style="max-width:800px;margin-top:20px;">
            <h2 class="hndle"><span class="dashicons dashicons-edit"></span> Auto Posting AI</h2>
            <div class="inside">
                <p>Masukkan topik atau prompt untuk menghasilkan dan mempublikasikan postingan secara otomatis menggunakan AI.</p>
                <form id="cloaker-auto-post-form">
                    ' . wp_nonce_field('cloaker_auto_post_ai_nonce', '_wpnonce', true, false) . '
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label for="prompt">Prompt / Topik</label></th>
                            <td>
                                <input type="text" name="prompt" id="prompt" required class="regular-text" 
                                       placeholder="Contoh: 5 Tips SEO Terbaru 2025" style="width:100%;" />
                            </td>
                        </tr>
                    </table>
                    <p>
                        <button type="submit" class="button button-primary">
                            <span class="dashicons dashicons-update"></span> Generate & Publish Post AI
                        </button>
                        <span id="cloaker-auto-post-result" style="margin-left:15px;font-weight:bold;"></span>
                    </p>
                </form>
            </div>
          </div>';

    // ============ JS UX (tetap) ============
    ?>
    <script>
    jQuery(document).ready(function($) {
        $("#cloaker-auto-post-form").on("submit", function(e) {
            e.preventDefault();

            const btn = $(this).find("button");
            const prompt = $(this).find("#prompt").val();
            const nonce = $(this).find("input[name=_wpnonce]").val();
            const resultBox = $("#cloaker-auto-post-result");

            resultBox.html("");
            btn.prop("disabled", true).html('<span class="spinner is-active" style="float:none;display:inline-block;"></span> Memproses...');

            if (!prompt.trim()) {
                resultBox.html("<span style='color:red;'>❌ Prompt tidak boleh kosong.</span>");
                btn.prop("disabled", false).html('<span class="dashicons dashicons-update"></span> Generate & Publish Post AI');
                return;
            }

            $.post(ajaxurl, {
                action: "cloaker_run_auto_post_ai",
                prompt: prompt,
                _wpnonce: nonce
            }).done(function(response) {
                if (response.success) {
                    resultBox.html("<span style='color:green;'>✅ Post berhasil dibuat! <a href='"+response.data.edit_link+"' target='_blank'>Lihat post</a></span>");
                } else {
                    resultBox.html("<span style='color:red;'>❌ "+response.data+"</span>");
                }
            }).fail(function() {
                resultBox.html("<span style='color:red;'>❌ Terjadi kesalahan saat menghubungi server.</span>");
            }).always(function() {
                btn.prop("disabled", false).html('<span class="dashicons dashicons-update"></span> Generate & Publish Post AI');
            });
        });
    });
    </script>
    <?php
}

/**
 * AJAX Handler: Jalankan Auto Post
 * - Cek capability & nonce
 * - Panggil AI -> validasi/repair -> buat post -> terapkan meta
 * - Otomatis set Featured Image (jika memungkinkan)
 * - Render schema kaya + reading time + related links + hardening link
 * - Update post final
 */
function cloaker_run_auto_post_ai() {
    if (!current_user_can('manage_plugin_booster') && !current_user_can('manage_options')) wp_send_json_error('Akses ditolak');
    check_admin_referer('cloaker_auto_post_ai_nonce');

    $topic = sanitize_text_field($_POST['prompt'] ?? '');
    if (empty($topic)) wp_send_json_error('Prompt tidak boleh kosong.');

    // 1) Minta konten SEO terstruktur dari AI
    $seo = cloaker_auto_post_ai($topic);
    if (is_wp_error($seo)) wp_send_json_error($seo->get_error_message());

    // 2) Minimal field judul/slug
    $post_title = sanitize_text_field($seo['title'] ?? $topic);
    $post_name  = sanitize_title($seo['slug'] ?? $post_title);

    // 3) Render awal (tanpa permalink; akan diperbarui setelah insert)
    $content_html = cloaker_render_html_from_struct($seo);

    // 4) Mapping categories/tags
    $cat_ids = [];
    if (!empty($seo['categories']) && is_array($seo['categories'])) {
        foreach ($seo['categories'] as $cat_name) {
            $cat_name = sanitize_text_field($cat_name);
            if ($cat_name === '') continue;
            $term = term_exists($cat_name, 'category');
            if (!$term) $term = wp_insert_term($cat_name, 'category');
            if (!is_wp_error($term)) $cat_ids[] = intval($term['term_id'] ?? $term);
        }
    }

    $tag_names = [];
    if (!empty($seo['tags']) && is_array($seo['tags'])) {
        foreach ($seo['tags'] as $t) {
            $t = sanitize_text_field($t);
            if ($t !== '') $tag_names[] = $t;
        }
    }

    // 5) Buat post (terbit)
    $post_id = wp_insert_post([
        'post_title'   => $post_title,
        'post_name'    => $post_name,
        'post_content' => $content_html,
        'post_excerpt' => sanitize_textarea_field($seo['excerpt'] ?? ''),
        'post_status'  => 'publish',
        'post_author'  => get_current_user_id(),
        'tags_input'   => $tag_names,
        'post_category'=> $cat_ids,
    ], true);
    if (is_wp_error($post_id)) wp_send_json_error('Gagal membuat post.');

    // 6) Terapkan meta SEO (trim aman + primary category)
    cloaker_apply_seo_meta($post_id, $seo, $cat_ids);

    // 7) Coba set Featured Image otomatis (dari konten atau fallback)
    //    - Lewati jika sudah punya thumbnail.
    if (!has_post_thumbnail($post_id)) {
        $maybe_featured = cloaker_set_featured_image_automatically($post_id, $content_html);
        if (is_wp_error($maybe_featured)) {
            // Logging saja, jangan gagalkan keseluruhan proses
            cloaker_log_event('auto_featured_error', ['post_id' => $post_id, 'error' => $maybe_featured->get_error_message()]);
        }
    }

    // 8) Render ulang dengan permalink & featured image untuk schema kaya + reading time + hardening link
    $permalink = get_permalink($post_id);
    $thumb_url = get_the_post_thumbnail_url($post_id, 'full'); // optional jika ada thumbnail
    $content_html = cloaker_render_html_from_struct($seo, $permalink, $thumb_url);

    // 9) Tambah Reading Time (estimasi) di atas TOC
    $reading_html = cloaker_render_reading_time_html($content_html);
    if ($reading_html) {
        // Sisipkan reading time di awal konten
        $content_html = $reading_html . $content_html;
    }

    // 10) Tambah "Baca Juga" (internal linking)
    $related_html = cloaker_related_links_html($post_id);
    if ($related_html) $content_html .= $related_html;

    // 11) Hardening link eksternal (rel/target)
    $content_html = cloaker_harden_links($content_html);

    // 12) Update konten final
    wp_update_post([
        'ID' => $post_id,
        'post_content' => $content_html
    ]);

    // 13) Log ringkas untuk debugging/observabilitas
    cloaker_log_event('auto_post_success', [
        'post_id' => $post_id,
        'provider' => get_option('cloaker_ai_provider', 'openrouter'),
        'title' => $post_title
    ]);

    wp_send_json_success([
        'message'   => 'Post berhasil dibuat!',
        'post_id'   => $post_id,
        'edit_link' => get_edit_post_link($post_id),
    ]);
}

/**
 * Orkestrasi AI -> JSON terstruktur
 * - Build prompt
 * - Panggil provider
 * - Validasi; jika gagal -> satu kali perbaikan (repair loop)
 * - Fallback ke struktur minimal jika tetap gagal
 */
function cloaker_auto_post_ai($prompt_topic) {
    $p = cloaker_build_seo_prompt($prompt_topic);

    // Panggilan provider dengan retry ringan (maks 2 percobaan)
    $provider = get_option('cloaker_ai_provider', 'openrouter');

    $call_fn = null;
    switch ($provider) {
        case 'openai':      $call_fn = 'cloaker_call_openai_json'; break;
        case 'anthropic':   $call_fn = 'cloaker_call_anthropic_json'; break;
        case 'gemini':      $call_fn = 'cloaker_call_gemini_json'; break;
        default:            $call_fn = 'cloaker_call_openrouter_json'; break;
    }

    $raw = cloaker_call_with_retry($call_fn, [$p], 2);
    if (is_wp_error($raw)) return $raw;

    // Coba decode & validasi
    $json = cloaker_try_decode_json($raw);
    if (!$json || !cloaker_validate_seo_json($json)) {
        // Satu kali attempt perbaikan otomatis
        $repaired = cloaker_repair_if_needed($raw, $p, $call_fn);
        if ($repaired && cloaker_validate_seo_json($repaired)) {
            return $repaired;
        }

        // Fallback minimal jika tetap tidak valid
        return [
            'title' => wp_strip_all_tags($prompt_topic),
            'meta_title' => wp_strip_all_tags($prompt_topic),
            'meta_description' => wp_strip_all_tags($prompt_topic),
            'slug' => sanitize_title($prompt_topic),
            'excerpt' => '',
            'keywords' => [],
            'categories' => [],
            'tags' => [],
            'sections' => [
                ['heading' => 'Ringkasan', 'content_html' => '<p>'.esc_html($prompt_topic).'</p>', 'subsections' => []],
            ],
            'faq' => []
        ];
    }

    return $json;
}

/**
 * Panggilan OpenRouter (mode teks generik) — dipertahankan
 */
function cloaker_call_openrouter($prompt) {
    $api_key = get_option('cloaker_ai_api_key_openrouter');
    if (empty($api_key)) return new WP_Error('no_api_key', 'API Key OpenRouter belum diatur.');

    $response = wp_remote_post('https://openrouter.ai/api/v1/chat/completions', [
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json',
            'HTTP-Referer'  => home_url(),
        ],
        'body' => json_encode([
            'model' => 'mistralai/mistral-7b-instruct',
            'messages' => [
                ['role' => 'system', 'content' => 'Kamu adalah AI penulis artikel.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 500,
            'temperature' => 0.7,
        ]),
        'timeout' => 20,
    ]);

    return cloaker_parse_ai_response($response, 'openrouter');
}

/**
 * Panggilan OpenAI (mode teks generik) — dipertahankan
 */
function cloaker_call_openai($prompt) {
    $api_key = get_option('cloaker_ai_api_key_openai');
    if (empty($api_key)) return new WP_Error('no_api_key', 'API Key OpenAI belum diatur.');

    $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json',
        ],
        'body' => json_encode([
            'model' => 'gpt-4o-mini',
            'messages' => [
                ['role' => 'system', 'content' => 'Kamu adalah AI penulis artikel.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 500,
            'temperature' => 0.7,
        ]),
        'timeout' => 20,
    ]);

    return cloaker_parse_ai_response($response, 'openai');
}

/**
 * Parser respons API umum untuk OpenAI/OpenRouter
 */
function cloaker_parse_ai_response($response, $provider) {
    if (is_wp_error($response)) return $response;

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    switch ($provider) {
        case 'openai':
        case 'openrouter':
            if (!empty($data['choices'][0]['message']['content'])) {
                return trim($data['choices'][0]['message']['content']);
            }
            break;
    }

    return new WP_Error('api_error', 'Respon API tidak valid: ' . esc_html($body));
}

/**
 * Panggilan Anthropic (mode teks generik) — dipertahankan
 */
function cloaker_call_anthropic($prompt) {
    $api_key = get_option('cloaker_ai_api_key_anthropic');
    if (empty($api_key)) return new WP_Error('no_api_key', 'API Key Anthropic belum diatur.');

    $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
        'headers' => [
            'x-api-key'      => $api_key,
            'Content-Type'   => 'application/json',
            'anthropic-version' => '2023-06-01',
        ],
        'body' => json_encode([
            'model' => 'claude-3-haiku-20240307',
            'max_tokens' => 500,
            'temperature' => 0.7,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ],
        ]),
        'timeout' => 20,
    ]);

    if (is_wp_error($response)) return $response;

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (!empty($data['content'][0]['text'])) {
        return trim($data['content'][0]['text']);
    }

    return new WP_Error('api_error', 'Respon API Anthropic tidak valid: ' . esc_html($body));
}

/**
 * Panggilan Gemini (mode teks generik; robust, gabung semua parts)
 * - Upgrade model ke gemini-1.5-*
 */
function cloaker_call_gemini($prompt) {
    $api_key = get_option('cloaker_ai_api_key_gemini');
    if (empty($api_key)) return new WP_Error('no_api_key', 'API Key Google Gemini belum diatur.');

    $model = 'gemini-1.5-flash'; // bisa diganti ke 'gemini-1.5-pro'
    $url = 'https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent?key=' . $api_key;

    $payload = [
        'contents' => [[ 'parts' => [[ 'text' => $prompt ]]]],
        'generationConfig' => [
            'temperature' => 0.7,
            'maxOutputTokens' => 500,
        ]
    ];

    $response = wp_remote_post($url, [
        'headers' => [ 'Content-Type' => 'application/json' ],
        'body'    => wp_json_encode($payload),
        'timeout' => 45,
    ]);
    if (is_wp_error($response)) return $response;

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (!empty($data['candidates'][0]['content']['parts'])) {
        $texts = array_map(function($p){ return isset($p['text']) ? $p['text'] : ''; }, $data['candidates'][0]['content']['parts']);
        $out = trim(implode("\n", array_filter($texts)));
        if ($out !== '') return $out;
    }

    if (!empty($data['promptFeedback']['blockReason'])) {
        return new WP_Error('api_error', 'Gemini memblokir output: '.sanitize_text_field($data['promptFeedback']['blockReason']));
    }

    return new WP_Error('api_error', 'Respon API Gemini tidak valid: ' . esc_html($body));
}

/**
 * Prompt builder untuk output JSON SEO profesional
 * - Aturan SEO ketat + jumlah H2 minimal + FAQ 5–8 + Kesimpulan + CTA internal
 */
function cloaker_build_seo_prompt($topic) {
    return [
"system" => "Kamu adalah asisten penulis konten SEO profesional. Output WAJIB JSON valid (tanpa teks lain). Gunakan bahasa Indonesia yang natural, informatif, dan mudah dibaca.",
"user" => "Tulis artikel SEO profesional untuk topik berikut: \"$topic\".

Kembalikan **JSON VALID** dengan struktur PERSIS ini:
{
  \"title\": \"\",
  \"meta_title\": \"\",
  \"meta_description\": \"\",
  \"slug\": \"\",
  \"excerpt\": \"\",
  \"keywords\": [\"\", \"\"],
  \"categories\": [\"\"],
  \"tags\": [\"\", \"\"],
  \"sections\": [
    { \"heading\": \"\", \"content_html\": \"<p>...<\/p>\", \"subsections\": [
      { \"subheading\": \"\", \"content_html\": \"<p>...<\/p>\" }
    ]}
  ],
  \"faq\": [
    { \"question\": \"\", \"answer_html\": \"<p>...<\/p>\" }
  ],
  \"word_count_target\": 1200
}

Aturan:
- title adalah H1; meta_title maksimal 60 karakter; meta_description maksimal 155 karakter (buat menarik & tanpa clickbait berlebihan).
- slug huruf kecil, strip, tanpa karakter non-URL.
- content_html & answer_html boleh berisi <p>, <ul>, <ol>, <li>, <strong>, <em>, <code>. Hindari <script>.
- Minimal **6 H2 (sections)**. Sebagian besar section punya **1–2 H3 (subsections)**.
- Sertakan **5–8 FAQ**.
- keywords berisi **5–12** istilah (utama + LSI), lowercase, tanpa simbol.
- Tutup dengan H2 \"Kesimpulan\" yang merangkum poin penting + 1 paragraf CTA internal (tanpa hard-sell).
- Jangan tambah teks di luar JSON. Pastikan JSON VALID."
    ];
}

/**
 * Ambil JSON dari OpenRouter (mode JSON)
 */
function cloaker_call_openrouter_json($payload) {
    $api_key = get_option('cloaker_ai_api_key_openrouter');
    if (empty($api_key)) return new WP_Error('no_api_key', 'API Key OpenRouter belum diatur.');

    $response = wp_remote_post('https://openrouter.ai/api/v1/chat/completions', [
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json',
            'HTTP-Referer'  => home_url(),
        ],
        'body' => wp_json_encode([
            'model' => 'mistralai/mistral-7b-instruct',
            'messages' => [
                ['role' => 'system', 'content' => $payload['system']],
                ['role' => 'user',   'content' => $payload['user']]
            ],
            'max_tokens' => 2000,
            'temperature' => 0.5,
        ]),
        'timeout' => 45,
    ]);
    if (is_wp_error($response)) return $response;
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    return $data['choices'][0]['message']['content'] ?? new WP_Error('api_error', 'Respon OpenRouter tidak valid.');
}

/**
 * Ambil JSON dari OpenAI (mode JSON)
 */
function cloaker_call_openai_json($payload) {
    $api_key = get_option('cloaker_ai_api_key_openai');
    if (empty($api_key)) return new WP_Error('no_api_key', 'API Key OpenAI belum diatur.');

    $response = wp_remote_post('https://api.openai.com/v1/chat/completions', [
        'headers' => [
            'Authorization' => 'Bearer ' . $api_key,
            'Content-Type'  => 'application/json',
        ],
        'body' => wp_json_encode([
            'model' => 'gpt-4o-mini',
            'messages' => [
                ['role' => 'system', 'content' => $payload['system']],
                ['role' => 'user',   'content' => $payload['user']]
            ],
            'max_tokens' => 2000,
            'temperature' => 0.5,
        ]),
        'timeout' => 45,
    ]);
    if (is_wp_error($response)) return $response;
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    return $data['choices'][0]['message']['content'] ?? new WP_Error('api_error', 'Respon OpenAI tidak valid.');
}

/**
 * Ambil JSON dari Anthropic (mode JSON)
 */
function cloaker_call_anthropic_json($payload) {
    $api_key = get_option('cloaker_ai_api_key_anthropic');
    if (empty($api_key)) return new WP_Error('no_api_key', 'API Key Anthropic belum diatur.');

    $response = wp_remote_post('https://api.anthropic.com/v1/messages', [
        'headers' => [
            'x-api-key'      => $api_key,
            'Content-Type'   => 'application/json',
            'anthropic-version' => '2023-06-01',
        ],
        'body' => wp_json_encode([
            'model' => 'claude-3-haiku-20240307',
            'max_tokens' => 2000,
            'temperature' => 0.5,
            'messages' => [
                ['role' => 'user', 'content' => $payload['system']."\n\n".$payload['user']]
            ],
        ]),
        'timeout' => 45,
    ]);
    if (is_wp_error($response)) return $response;
    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);
    return $data['content'][0]['text'] ?? new WP_Error('api_error', 'Respon Anthropic tidak valid.');
}

/**
 * Ambil JSON dari Gemini (mode JSON murni)
 * - Paksa response_mime_type: application/json → keluaran JSON murni (tanpa backticks/teks lain)
 * - Robust: gabung semua parts
 */
function cloaker_call_gemini_json($payload) {
    $api_key = get_option('cloaker_ai_api_key_gemini');
    if (empty($api_key)) return new WP_Error('no_api_key', 'API Key Google Gemini belum diatur.');
    $model = 'gemini-1.5-flash'; // atau 'gemini-1.5-pro'
    $url   = 'https://generativelanguage.googleapis.com/v1beta/models/'.$model.':generateContent?key=' . $api_key;

    $full_text = $payload['system']."\n\n".$payload['user'];

    $request = [
        'contents' => [[ 'parts' => [[ 'text' => $full_text ]]]],
        'generationConfig' => [
            'temperature'        => 0.5,
            'maxOutputTokens'    => 2000,
            'response_mime_type' => 'application/json',
        ],
    ];

    $response = wp_remote_post($url, [
        'headers' => [ 'Content-Type' => 'application/json' ],
        'body'    => wp_json_encode($request),
        'timeout' => 45,
    ]);
    if (is_wp_error($response)) return $response;

    $body = wp_remote_retrieve_body($response);
    $data = json_decode($body, true);

    if (!empty($data['candidates'][0]['content']['parts'])) {
        $texts = array_map(function($p){ return isset($p['text']) ? $p['text'] : ''; }, $data['candidates'][0]['content']['parts']);
        $json_str = trim(implode("\n", array_filter($texts)));
        if ($json_str !== '') return $json_str;
    }

    if (!empty($data['promptFeedback']['blockReason'])) {
        return new WP_Error('api_error', 'Gemini memblokir output: '.sanitize_text_field($data['promptFeedback']['blockReason']));
    }

    return new WP_Error('api_error', 'Respon Gemini tidak valid: ' . esc_html($body));
}

/**
 * Try decode JSON dari teks AI:
 * - Trim & ekstrak blok {...} terluar
 */
function cloaker_try_decode_json($text) {
    $text = trim($text);
    $start = strpos($text, '{');
    $end   = strrpos($text, '}');
    if ($start !== false && $end !== false && $end >= $start) {
        $text = substr($text, $start, $end - $start + 1);
    }
    $json = json_decode($text, true);
    return is_array($json) ? $json : null;
}

/**
 * Validasi struktur SEO:
 * - Field wajib
 * - Minimal 6 sections (H2)
 * - FAQ 5–8
 */
function cloaker_validate_seo_json($j) {
    if (!is_array($j)) return false;
    $required = ['title','meta_title','meta_description','slug','sections','faq'];
    foreach ($required as $k) {
        if (!array_key_exists($k, $j)) return false;
    }
    if (!is_array($j['sections']) || count($j['sections']) < 6) return false;
    if (!is_array($j['faq']) || count($j['faq']) < 5 || count($j['faq']) > 8) return false;
    return true;
}

/**
 * Render HTML dari struktur:
 * - TOC, sections H2/H3, FAQ
 * - Schema Article + FAQ + Breadcrumb + (NEW) ItemList
 * - Bisa diberi $permalink & $featured_image_url agar schema lebih kaya
 */
function cloaker_render_html_from_struct($j, $permalink = null, $featured_image_url = null) {
    // Izinkan tag aman
    $allowed = [
        'p'=>['class'=>[]], 'ul'=>[], 'ol'=>[], 'li'=>[], 'strong'=>[], 'em'=>[], 'code'=>[], 
        'a'=>['href'=>[], 'title'=>[], 'target'=>[], 'rel'=>[]],
        'h2'=>['id'=>[]], 'h3'=>['id'=>[]], 'blockquote'=>[], 'img'=>['src'=>[], 'alt'=>[]]
    ];

    // TOC
    $toc = '<div class="toc"><strong>Daftar Isi</strong><ul>';
    foreach ($j['sections'] as $s) {
        $id = sanitize_title($s['heading']);
        $toc .= '<li><a href="#'.$id.'">'.esc_html($s['heading']).'</a></li>';
    }
    $toc .= '</ul></div>';

    // Sections
    $body = '';
    foreach ($j['sections'] as $s) {
        $id = sanitize_title($s['heading']);
        $body .= '<h2 id="'.$id.'">'.esc_html($s['heading']).'</h2>';
        $body .= wp_kses($s['content_html'], $allowed);

        if (!empty($s['subsections']) && is_array($s['subsections'])) {
            foreach ($s['subsections'] as $ss) {
                $sid = sanitize_title($s['heading'].'-'.$ss['subheading']);
                $body .= '<h3 id="'.$sid.'">'.esc_html($ss['subheading']).'</h3>';
                $body .= wp_kses($ss['content_html'], $allowed);
            }
        }
    }

    // FAQ schema + HTML
    $faq_html = '';
    $faq_entities = [];
    if (!empty($j['faq'])) {
        $faq_html .= '<h2 id="faq">FAQ</h2><div class="faq">';
        foreach ($j['faq'] as $f) {
            $faq_html .= '<h3>'.esc_html($f['question']).'</h3>';
            $faq_html .= wp_kses($f['answer_html'], $allowed);
            $faq_entities[] = [
                '@type' => 'Question',
                'name' => wp_strip_all_tags($f['question']),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text'  => wp_strip_all_tags($f['answer_html'])
                ]
            ];
        }
        $faq_html .= '</div>';
    }

    // Schema JSON-LD (Article)
    $schema = [
        '@context' => 'https://schema.org',
        '@type'    => 'Article',
        'headline' => wp_strip_all_tags($j['title']),
        'description' => wp_strip_all_tags($j['meta_description']),
        'inLanguage' => 'id-ID',
        'mainEntityOfPage' => $permalink ?: home_url('/'),
        'datePublished' => get_post_time('c', true),
        'dateModified'  => get_post_modified_time('c', true),
        'author' => [
            '@type' => 'Person',
            'name' => get_bloginfo('name'),
            'url'  => home_url('/author/'.get_the_author_meta('user_nicename', get_current_user_id()).'/')
        ],
        'publisher' => [
            '@type' => 'Organization',
            'name' => get_bloginfo('name'),
            'logo' => [
                '@type' => 'ImageObject',
                'url'   => get_site_icon_url() ?: (get_theme_file_uri('assets/logo.png') ?: '')
            ]
        ],
    ];
    if ($featured_image_url) {
        $schema['image'] = [ $featured_image_url ];
        $schema['primaryImageOfPage'] = [
            '@type' => 'ImageObject',
            'url'   => $featured_image_url
        ];
    }

    // BreadcrumbList sederhana
    $breadcrumb = [
        '@context' => 'https://schema.org',
        '@type'    => 'BreadcrumbList',
        'itemListElement' => [
            [
                '@type' => 'ListItem',
                'position' => 1,
                'name' => 'Beranda',
                'item' => home_url('/')
            ],
            [
                '@type' => 'ListItem',
                'position' => 2,
                'name' => 'Blog',
                'item' => get_post_type_archive_link('post') ?: home_url('/blog/')
            ],
            [
                '@type' => 'ListItem',
                'position' => 3,
                'name' => wp_strip_all_tags($j['title']),
                'item' => $permalink ?: home_url('/')
            ]
        ]
    ];

    // (NEW) ItemList schema: daftar H2 sebagai item list (membantu pemahaman struktur konten)
    $itemlist = [
        '@context' => 'https://schema.org',
        '@type'    => 'ItemList',
        'itemListElement' => []
    ];
    $pos = 1;
    foreach ($j['sections'] as $s) {
        $id = sanitize_title($s['heading']);
        $itemlist['itemListElement'][] = [
            '@type' => 'ListItem',
            'position' => $pos++,
            'name' => wp_strip_all_tags($s['heading']),
            'url'  => ($permalink ? $permalink : home_url('/')).'#'.$id
        ];
    }

    // Gabungkan schema ke HTML
    $schema_block  = '<script type="application/ld+json">'.wp_json_encode($schema).'</script>';
    if (!empty($faq_entities)) {
        $faq_schema = [
            '@context' => 'https://schema.org',
            '@type'    => 'FAQPage',
            'mainEntity' => $faq_entities
        ];
        $schema_block .= '<script type="application/ld+json">'.wp_json_encode($faq_schema).'</script>';
    }
    $schema_block .= '<script type="application/ld+json">'.wp_json_encode($breadcrumb).'</script>';
    $schema_block .= '<script type="application/ld+json">'.wp_json_encode($itemlist).'</script>';

    // Excerpt optional
    $excerpt = '';
    if (!empty($j['excerpt'])) {
        $excerpt = '<p class="post-excerpt">'.esc_html($j['excerpt']).'</p>';
    }

    // Final content
    $html  = $excerpt . $toc . $body . $faq_html . $schema_block;
    return $html;
}

/**
 * Terapkan meta SEO ke berbagai plugin:
 * - Auto-trim meta title (≤60) & meta description (≤155) agar snippet rapi
 * - Set fokus kata kunci (Rank Math)
 * - Set primary category (Yoast) jika ada
 */
function cloaker_apply_seo_meta($post_id, $j, $cat_ids = []) {
    $meta_title = cloaker_trim_snippet($j['meta_title'] ?? '', 60);
    $meta_desc  = cloaker_trim_snippet($j['meta_description'] ?? '', 155);

    // Yoast SEO
    update_post_meta($post_id, '_yoast_wpseo_title', $meta_title);
    update_post_meta($post_id, '_yoast_wpseo_metadesc', $meta_desc);
    if (!empty($cat_ids)) {
        update_post_meta($post_id, '_yoast_wpseo_primary_category', $cat_ids[0]);
    }

    // Rank Math
    update_post_meta($post_id, 'rank_math_title', $meta_title);
    update_post_meta($post_id, 'rank_math_description', $meta_desc);
    if (!empty($j['keywords'])) {
        $kw = array_map('wp_strip_all_tags', (array)$j['keywords']);
        $kw = array_filter(array_map('sanitize_text_field', $kw));
        update_post_meta($post_id, 'rank_math_focus_keyword', implode(',', $kw));
    }

    // All in One SEO
    update_post_meta($post_id, '_aioseo_title', $meta_title);
    update_post_meta($post_id, '_aioseo_description', $meta_desc);
}

/**
 * Helper: Pangkas snippet dengan cerdas di batas spasi terakhir
 */
function cloaker_trim_snippet($text, $limit) {
    $t = trim( wp_strip_all_tags((string)$text) );
    if ($t === '') return '';
    if (mb_strlen($t) <= $limit) return $t;
    $t = mb_substr($t, 0, $limit);
    $last_space = mb_strrpos($t, ' ');
    if ($last_space !== false) $t = mb_substr($t, 0, $last_space);
    return rtrim($t, ".,;:!-— ").'…';
}

/**
 * Related Posts sederhana berbasis tag
 * - Tambahkan H2 "Baca Juga" + daftar tautan internal
 */
function cloaker_related_links_html($post_id, $limit = 4) {
    $tags = wp_get_post_tags($post_id, ['fields'=>'names']);
    $args = [
        'post__not_in' => [$post_id],
        'posts_per_page' => $limit,
        'orderby' => 'date',
        'order' => 'DESC'
    ];
    if ($tags) $args['tag'] = implode(',', $tags);
    $q = new WP_Query($args);
    if (!$q->have_posts()) return '';
    $html = '<h2 id="baca-juga">Baca Juga</h2><ul>';
    while ($q->have_posts()) { $q->the_post();
        $html .= '<li><a href="'.esc_url(get_permalink()).'" rel="internal">'.esc_html(get_the_title()).'</a></li>';
    }
    wp_reset_postdata();
    return $html.'</ul>';
}

/**
 * Hardening tautan eksternal:
 * - Tambahkan rel="nofollow noopener" & target="_blank" untuk link eksternal
 * - Biarkan link internal tetap bersih
 */
function cloaker_harden_links($html) {
    return preg_replace_callback('#<a\s[^>]*href=["\']([^"\']+)["\'][^>]*>#i', function($m){
        $href = $m[1];
        $is_external = (stripos($href, home_url()) === false && preg_match('#^https?://#i', $href));
        $tag = $m[0];
        if ($is_external) {
            if (stripos($tag, 'rel=') === false)  $tag = preg_replace('#<a#i', '<a rel="nofollow noopener"', $tag, 1);
            if (stripos($tag, 'target=') === false) $tag = preg_replace('#<a#i', '<a target="_blank"', $tag, 1);
        }
        return $tag;
    }, $html);
}

/**
 * Repair loop (sekali) jika JSON tidak valid:
 * - Tambahkan instruksi perbaikan singkat
 * - Panggil ulang provider sekali
 */
function cloaker_repair_if_needed($json_raw, $payload, $provider_cb) {
    $j = cloaker_try_decode_json($json_raw);
    if ($j && cloaker_validate_seo_json($j)) return $j;

    $why = 'Struktur tidak valid. Wajib JSON valid dengan minimal 6 sections (H2) dan 5-8 FAQ. Pastikan tidak ada teks di luar blok JSON.';
    $payload_fix = $payload;
    $payload_fix['user'] .= "\n\nPERBAIKI KESALAHAN BERIKUT, JANGAN TAMBAH TEKS DI LUAR JSON:\n".$why;

    $raw2 = call_user_func($provider_cb, $payload_fix);
    $j2 = cloaker_try_decode_json($raw2);
    return ($j2 && cloaker_validate_seo_json($j2)) ? $j2 : false;
}

/**
 * Retry ringan untuk panggilan provider:
 * - $times percobaan total (default 2)
 * - Backoff linear sederhana
 */
function cloaker_call_with_retry($callable, $args = [], $times = 2) {
    $attempt = 0;
    do {
        $attempt++;
        $res = call_user_func_array($callable, $args);
        if (!is_wp_error($res)) return $res;
        // log & backoff
        cloaker_log_event('ai_retry', ['attempt' => $attempt, 'error' => $res->get_error_message(), 'fn' => $callable]);
        if ($attempt < $times) usleep(300000); // 300ms
    } while ($attempt < $times);
    return $res; // terakhir (WP_Error)
}

/**
 * Logging ringkas ke error_log untuk debugging
 */
function cloaker_log_event($event, $data = []) {
    $msg = '[CLOAKER] '.$event.' | '. wp_json_encode($data);
    error_log($msg);
}

/**
 * (NEW) Estimasi reading time berbasis jumlah kata:
 * - Asumsi 200 kata/menit (standar umum).
 * - Menghasilkan snippet kecil HTML untuk ditempel di atas TOC.
 * - Aman: strip tag sebelum hitung.
 */
function cloaker_render_reading_time_html($html, $wpm = 200) {
    $text = trim( wp_strip_all_tags( $html ) );
    if ($text === '') return '';
    // Hitung kata (multibyte aware)
    $words = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY);
    $count = is_array($words) ? count($words) : 0;
    if ($count === 0) return '';

    $minutes = max(1, (int)ceil($count / max(1, (int)$wpm)));
    // Snippet sederhana (tidak mengubah HTML admin/front-end tema)
    return '<p class="reading-time" style="opacity:.85;"><em>Waktu baca: ~'.$minutes.' menit</em></p>';
}

/**
 * (NEW) Auto-Featured Image:
 * - Jika post belum punya thumbnail, coba:
 *   1) Ambil <img src="..."> pertama di konten dan sideload → set thumbnail.
 *   2) Kalau tidak ada, pakai fallback:
 *      - site icon jika ada (URL)
 *      - atau gambar default dari tema (assets/featured-default.jpg) jika tersedia.
 * - Mengembalikan true/attachment_id atau WP_Error.
 */
function cloaker_set_featured_image_automatically($post_id, $content_html) {
    if (has_post_thumbnail($post_id)) return true;

    // Cari <img> pertama di konten
    $img_url = '';
    if (preg_match('#<img[^>]+src=["\']([^"\']+)["\']#i', $content_html, $m)) {
        $img_url = esc_url_raw($m[1]);
    }

    // Jika tidak ada di konten, coba fallback (site icon / theme asset)
    if (!$img_url) {
        $site_icon = get_site_icon_url();
        if ($site_icon) {
            $img_url = esc_url_raw($site_icon);
        } else {
            $theme_default = get_theme_file_uri('assets/featured-default.jpg');
            if ($theme_default && $theme_default !== get_theme_file_uri()) {
                $img_url = esc_url_raw($theme_default);
            }
        }
    }

    if (!$img_url) {
        return new WP_Error('no_image_found', 'Tidak ada image untuk dijadikan Featured Image.');
    }

    // Sideload & set thumbnail
    $attach_id = cloaker_sideload_image_to_media($img_url, $post_id);
    if (is_wp_error($attach_id)) return $attach_id;

    set_post_thumbnail($post_id, intval($attach_id));
    return intval($attach_id);
}

/**
 * (NEW) Sideload image ke Media Library dengan aman:
 * - Menggunakan download_url + media_handle_sideload.
 * - Menangani pembersihan file temp bila gagal.
 */
function cloaker_sideload_image_to_media($url, $post_id = 0) {
    if (!function_exists('download_url') || !function_exists('media_handle_sideload')) {
        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';
    }

    // Unduh ke file temporer
    $tmp = download_url($url, 30);
    if (is_wp_error($tmp)) return $tmp;

    // Bangun array 'file' untuk media_handle_sideload
    $file_array = [
        'name'     => basename(parse_url($url, PHP_URL_PATH)),
        'tmp_name' => $tmp
    ];

    // Sideload
    $att_id = media_handle_sideload($file_array, $post_id);
    if (is_wp_error($att_id)) {
        @unlink($tmp);
        return $att_id;
    }

    return $att_id;
}
