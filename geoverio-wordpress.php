<?php
/**
 * Plugin Name: GeoVerio IP Lookup
 * Description: Check an IP address manually from Tools without collecting visitor traffic.
 * Version: 0.1.1
 * License: GPL-2.0-or-later
 * License URI: https://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * SPDX-License-Identifier: GPL-2.0-or-later
 * Requires at least: 6.5
 * Requires PHP: 8.1
 * Author: GeoVerio
 * Plugin URI: https://www.geoverio.com/
 */
namespace GeoVerio\WordPress;

defined('ABSPATH') || exit;
const CAP = 'manage_options';
const SLUG = 'geoverio-wordpress';

add_action('admin_menu', static function () {
    add_submenu_page('tools.php', 'GeoVerio IP Lookup', 'GeoVerio IP Lookup', CAP, SLUG, __NAMESPACE__ . '\\screen');
});

function screen(): void
{
    if (!current_user_can(CAP)) {
        wp_die('Access denied.', '', ['response' => 403]);
        return;
    }
    echo '<div class="wrap"><h1>GeoVerio IP Lookup</h1>';
    if (!defined('GEOVERIO_API_KEY') || !is_string(GEOVERIO_API_KEY) ||
        GEOVERIO_API_KEY === '' || preg_match('/[^\x21-\x7e]/', GEOVERIO_API_KEY)) {
        echo '<p>Set GEOVERIO_API_KEY in wp-config.php before using this tool.</p></div>';
        return;
    }
    echo '<p>Each search sends the entered IP to GeoVerio using your API allowance. Enter a public example such as 8.8.8.8. A network signal cannot establish a visitor’s identity.</p><form method="post" autocomplete="off">';
    wp_nonce_field(SLUG);
    echo '<p><label for="gv-value">IPv4 or IPv6 address</label></p>';
    echo '<input id="gv-value" name="gv_value" type="text" maxlength="45" class="regular-text" required>';

    submit_button('Look up IP');
    echo '</form>';
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        check_admin_referer(SLUG);
        try {
            $rows = report();
            echo '<table class="widefat striped"><tbody>';
            foreach ($rows as $label => $value) {
                echo '<tr><th scope="row">' . esc_html($label) . '</th><td>' .
                    esc_html(is_scalar($value) && $value !== '' ? (string) $value : 'Unavailable') . '</td></tr>';
            }
            echo '</tbody></table>';
        } catch (\RuntimeException $error) {
            echo '<p role="alert">' . esc_html($error->getMessage()) . '</p>';
        }
    }
    echo '<p><a href="https://www.geoverio.com/docs/ip-lookup">Read the API documentation</a></p></div>';
}

function report(): array
{
    $raw = $_POST['gv_value'] ?? null;
    $query = is_string($raw) ? trim(sanitize_text_field(wp_unslash($raw))) : '';
    if (!filter_var($query, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
        throw new \RuntimeException('Enter a public IPv4 or IPv6 address.');
    }
    $bucket = SLUG . '_' . get_current_user_id();
    if (get_transient($bucket)) {
        throw new \RuntimeException('Wait five seconds before looking up another value.');
    }
    set_transient($bucket, 1, 5);
    $response = wp_safe_remote_get('https://ip.geoverio.com/v1/ip/' . rawurlencode($query), [
        'timeout' => 12,
        'redirection' => 0,
        'limit_response_size' => 262144,
        'headers' => ['Authorization' => 'Bearer ' . GEOVERIO_API_KEY, 'Accept' => 'application/json'],
    ]);
    if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
        throw new \RuntimeException('Lookup failed. Check API access and remaining quota.');
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data)) {
        throw new \RuntimeException('No usable response. Try again later.');
    }
    return [
        'IP address' => $query,
        'Organization' => $data['network']['org'] ?? null,
        'ASN' => $data['network']['asn'] ?? null,
        'Country' => $data['location']['country'] ?? null,
        'Location scope' => $data['location']['scope'] ?? null,
        'Usage' => $data['usage_type'] ?? null,
        'Risk level' => $data['risk']['level'] ?? null,
        'Risk score' => $data['risk']['score'] ?? null,
    ];
}
