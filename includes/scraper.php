<?php

if (!defined('ABSPATH')) exit;

/**
 * Scraper SerpAPI untuk mengambil URL dari hasil pencarian Google
 */

function cloaker_scrape_from_serpapi($keyword) {
    $api_key = get_option('cloaker_serpapi_key');
    if (!$api_key || !$keyword) return [];

    $url = 'https://serpapi.com/search.json?q=' . urlencode($keyword) . '&hl=id&api_key=' . $api_key;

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

    return $results;
}
