<?php
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="am-dcf-form-container am-wc">
    <div class="am-wc-login">
        <h3><?php esc_html_e('Please log in', 'am-dealer-contact-form'); ?></h3>
        <p><?php esc_html_e('The warranty claim form is only available to STORM dealers. Log in with your dealer account to continue.', 'am-dealer-contact-form'); ?></p>
        <a class="am-dcf-submit-button am-wc-login-button" href="<?php echo esc_url(wp_login_url(get_permalink())); ?>"><?php esc_html_e('Log in', 'am-dealer-contact-form'); ?></a>
    </div>
</div>
