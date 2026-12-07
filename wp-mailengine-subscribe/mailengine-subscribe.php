<?php
/**
 * Plugin Name: MailEngine Subscribe
 * Plugin URI: https://bookmyad.co.za
 * Description: Newsletter subscription form connected to your MailEngine email marketing platform.
 * Version: 1.0.0
 * Author: Lebogang Matsobe
 * License: GPL-2.0-or-later
 */

if (!defined('ABSPATH')) {
    exit;
}

define('ME_SUBSCRIBE_VERSION', '1.0.0');
define('ME_SUBSCRIBE_PATH', plugin_dir_path(__FILE__));
define('ME_SUBSCRIBE_URL', plugin_dir_url(__FILE__));

// Include settings page IMMEDIATELY (Fixes the activation crash)
require_once ME_SUBSCRIBE_PATH . 'includes/settings-page.php';

function me_subscribe_default_options() {
    return array(
        'api_url'     => 'https://bookmyad.co.za',
        'api_key'     => '',
        'workspace_id'=> '',
        'list_id'     => '',
        'button_text' => 'Subscribe',
        'success_msg' => 'Thank you for subscribing!',
        'error_msg'   => 'Something went wrong. Please try again.',
        'duplicate_msg' => 'You are already subscribed to our newsletter.',
    );
}

function me_subscribe_get_option($key = '') {
    $defaults = me_subscribe_default_options();
    $options = get_option('me_subscribe_settings', array());
    $options = wp_parse_args($options, $defaults);
    return $key ? (isset($options[$key]) ? $options[$key] : '') : $options;
}

function me_subscribe_enqueue_scripts() {
    // Only load if the shortcode is present on the page (saves speed)
    if (is_singular() && has_shortcode(get_post()->post_content, 'mailengine_subscribe')) {
        wp_enqueue_style('me-subscribe-style', ME_SUBSCRIBE_URL . 'assets/style.css', array(), ME_SUBSCRIBE_VERSION);
        wp_enqueue_script('me-subscribe-script', ME_SUBSCRIBE_URL . 'assets/script.js', array('jquery'), ME_SUBSCRIBE_VERSION, true);
        wp_localize_script('me-subscribe-script', 'meSubscribe', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('me_subscribe_nonce'),
        ));
    }
}
add_action('wp_enqueue_scripts', 'me_subscribe_enqueue_scripts');

function me_subscribe_shortcode($atts = array()) {
    $atts = shortcode_atts(array(
        'list_id' => '',
    ), $atts, 'mailengine_subscribe');

    $options = me_subscribe_get_option();
    $list_id = $atts['list_id'] ? $atts['list_id'] : $options['list_id'];

    ob_start();
    ?>
    <div class="me-subscribe-form-wrap">
        <form class="me-subscribe-form" method="post">
            <input type="hidden" name="me_list_id" value="<?php echo esc_attr($list_id); ?>">
            <div class="me-field">
                <input type="text" name="me_first_name" placeholder="First name" class="me-input" autocomplete="given-name">
            </div>
            <div class="me-field">
                <input type="text" name="me_last_name" placeholder="Last name" class="me-input" autocomplete="family-name">
            </div>
            <div class="me-field">
                <input type="email" name="me_email" placeholder="Email address" class="me-input" required autocomplete="email">
            </div>
            <div class="me-field">
                <button type="submit" class="me-submit-btn"><?php echo esc_html($options['button_text']); ?></button>
            </div>
            <div class="me-message" style="display:none;"></div>
        </form>
    </div>
    <?php
    return ob_get_clean();
}
add_shortcode('mailengine_subscribe', 'me_subscribe_shortcode');

function me_subscribe_handle() {
    check_ajax_referer('me_subscribe_nonce', 'nonce');

    $email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
    $first_name = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '';
    $last_name = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '';
    $list_id = isset($_POST['list_id']) ? sanitize_text_field($_POST['list_id']) : '';

    if (!is_email($email)) {
        wp_send_json_error(array('message' => 'Please enter a valid email address.'));
    }

    $options = me_subscribe_get_option();
    $api_url = rtrim($options['api_url'], '/') . '/api/v1/subscribe';
    $api_key = $options['api_key'];
    $workspace_id = $options['workspace_id'];

    if (empty($api_key) || empty($workspace_id)) {
        wp_send_json_error(array('message' => $options['error_msg']));
    }

    $body = array(
        'api_key'      => $api_key,
        'workspace_id' => $workspace_id,
        'email'        => $email,
        'first_name'   => $first_name,
        'last_name'    => $last_name,
    );

    if (!empty($list_id)) {
        $body['list_id'] = $list_id;
    }

    $response = wp_remote_post($api_url, array(
        'body'    => wp_json_encode($body),
        'headers' => array(
            'Content-Type' => 'application/json',
        ),
        'timeout' => 15,
    ));

    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => $options['error_msg']));
    }

    $code = wp_remote_retrieve_response_code($response);
    $body_raw = wp_remote_retrieve_body($response);
    $body_json = json_decode($body_raw, true);

    if ($code === 201 && isset($body_json['success']) && $body_json['success']) {
        wp_send_json_success(array('message' => $options['success_msg']));
    } else {
        $msg = isset($body_json['error']) ? $body_json['error'] : $options['error_msg'];
        // Check for duplicate safely
        if ($code === 400 && is_string($msg) && strpos($msg, 'already exists') !== false) {
             wp_send_json_success(array('message' => $options['duplicate_msg']));
        } else {
             wp_send_json_error(array('message' => $msg));
        }
    }

    wp_die();
}
add_action('wp_ajax_me_subscribe', 'me_subscribe_handle');
add_action('wp_ajax_nopriv_me_subscribe', 'me_subscribe_handle');
