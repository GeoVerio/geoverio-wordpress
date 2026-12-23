<?php
if (PHP_SAPI !== 'cli') exit;
define('ABSPATH', __DIR__);
define('GEOVERIO_API_KEY', 'fixture');
$authorized = $validNonce = $busy = false;
$requests = 0;
function add_action(...$args) {}
function current_user_can($cap) { return $GLOBALS['authorized'] && $cap === 'manage_options'; }
function wp_die(...$args) { throw new Exception('denied'); }
function check_admin_referer($action) {
    if (!$GLOBALS['validNonce'] || $action !== 'geoverio-wordpress') throw new Exception('nonce');
}
function wp_nonce_field($action) {}
function submit_button($text) {}
function get_current_user_id() { return 12; }
function get_transient($key) { return $GLOBALS['busy']; }
function set_transient($key, $value, $ttl) { $GLOBALS['busy'] = $ttl === 5; }
function wp_unslash($s) { return $s; }
function sanitize_text_field($s) { return trim(strip_tags($s)); }
function esc_html($s) { return htmlspecialchars($s); }
function wp_safe_remote_get($url, $args) {
    check($url === 'https://ip.geoverio.com/v1/ip/' . rawurlencode('8.8.8.8'));
    check($args['redirection'] === 0 && $args['headers']['Authorization'] === 'Bearer fixture');
    $GLOBALS['requests']++;
    return true;
}
function is_wp_error($response) { return false; }
function wp_remote_retrieve_response_code($r) { return 200; }
function wp_remote_retrieve_body($r) { return $GLOBALS['response']; }
function check($ok) { if (!$ok) throw new LogicException('Fixture failed'); }
require dirname(__DIR__) . '/geoverio-wordpress.php';
function render() {
    ob_start();
    try { GeoVerio\WordPress\screen(); return ob_get_contents(); }
    finally { ob_end_clean(); }
}
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST = ['gv_value'=>'8.8.8.8','gv_subtotal'=>'168.00'];
foreach (['denied','nonce'] as $expected) {
    try { render(); throw new LogicException('Expected refusal'); }
    catch (Exception $e) { check($e->getMessage() === $expected); }
    $authorized = true;
}
check($requests === 0);
$validNonce = true;
$_POST['gv_value'] = [];
render();
check($requests === 0);
$_POST['gv_value'] = '8.8.8.8';
$response = '{"network":{"org":"<script>"},"geo":{"matched_address":"<script>"},"rate":{"status":"resolved","total_rate":0.0925}}';
$html = render();
check($requests === 1 && str_contains($html, '&lt;script&gt;') && !str_contains($html, 'fixture'));
check(str_contains($html,'Risk level'));
check(str_contains(render(), 'Wait five seconds') && $requests === 1);
$busy = false;
$response = 'invalid';
check(str_contains(render(), 'No usable response'));
echo "geoverio-wordpress fixtures passed\n";
