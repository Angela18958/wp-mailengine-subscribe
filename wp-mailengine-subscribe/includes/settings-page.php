<?php
if (!defined('ABSPATH')) {
    exit;
}

function me_subscribe_register_settings() {
    register_setting('me_subscribe_settings_group', 'me_subscribe_settings', array(
        'sanitize_callback' => 'me_subscribe_sanitize_settings',
    ));
}
add_action('admin_init', 'me_subscribe_register_settings');

function me_subscribe_sanitize_settings($input) {
    $sanitized = array();
    // Replaced ?? with standard isset checks for older PHP compatibility
    $sanitized['api_url']      = esc_url_raw(isset($input['api_url']) ? $input['api_url'] : '');
    $sanitized['api_key']      = sanitize_text_field(isset($input['api_key']) ? $input['api_key'] : '');
    $sanitized['workspace_id'] = sanitize_text_field(isset($input['workspace_id']) ? $input['workspace_id'] : '');
    $sanitized['list_id']      = sanitize_text_field(isset($input['list_id']) ? $input['list_id'] : '');
    $sanitized['button_text']  = sanitize_text_field(isset($input['button_text']) ? $input['button_text'] : 'Subscribe');
    $sanitized['success_msg']  = sanitize_text_field(isset($input['success_msg']) ? $input['success_msg'] : 'Thank you for subscribing!');
    $sanitized['error_msg']    = sanitize_text_field(isset($input['error_msg']) ? $input['error_msg'] : 'Something went wrong. Please try again.');
    $sanitized['duplicate_msg']= sanitize_text_field(isset($input['duplicate_msg']) ? $input['duplicate_msg'] : 'You are already subscribed.');
    return $sanitized;
}

function me_subscribe_add_menu() {
    add_options_page(
        'MailEngine Subscribe',
        'MailEngine Subscribe',
        'manage_options',
        'mailengine-subscribe',
        'me_subscribe_render_settings_page'
    );
}
add_action('admin_menu', 'me_subscribe_add_menu');

function me_subscribe_render_settings_page() {
    $options = me_subscribe_get_option();
    ?>
    <div class="wrap">
        <h1>MailEngine Subscribe Settings</h1>
        <form method="post" action="options.php">
            <?php settings_fields('me_subscribe_settings_group'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><label for="me_api_url">MailEngine API URL</label></th>
                    <td><input type="url" id="me_api_url" name="me_subscribe_settings[api_url]" value="<?php echo esc_attr($options['api_url']); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="me_api_key">Subscribe API Key</label></th>
                    <td><input type="text" id="me_api_key" name="me_subscribe_settings[api_key]" value="<?php echo esc_attr($options['api_key']); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="me_workspace_id">Workspace ID</label></th>
                    <td><input type="text" id="me_workspace_id" name="me_subscribe_settings[workspace_id]" value="<?php echo esc_attr($options['workspace_id']); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="me_list_id">Default List ID</label></th>
                    <td><input type="text" id="me_list_id" name="me_subscribe_settings[list_id]" value="<?php echo esc_attr($options['list_id']); ?>" class="regular-text"></td>
                </tr>
                <tr>
                    <th scope="row"><label for="me_button_text">Button Text</label></th>
                    <td><input type="text" id="me_button_text" name="me_subscribe_settings[button_text]" value="<?php echo esc_attr($options['button_text']); ?>" class="regular-text"></td>
                </tr>
            </table>
            <?php submit_button('Save Settings'); ?>
        </form>
    </div>
    <?php
}