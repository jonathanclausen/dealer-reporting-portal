<?php
/**
 * Shown in place of the form after a successful submission.
 *
 * @var object $claim
 */

if (!defined('ABSPATH')) {
    exit;
}
$t       = 'am-dealer-contact-form';
$number  = AM_WC_Database::claim_number($claim->id);
$stock   = AM_WC_Form_Handler::stock_options();
?>
<div class="am-dcf-message success">
    <div class="am-dcf-success-content">
        <span class="am-dcf-success-icon">✓</span>
        <div class="am-dcf-success-text">
            <h3><?php esc_html_e('Your warranty claim has been sent', $t); ?></h3>
            <p><?php printf(esc_html__('Thank you, %s. Your claim is now being processed by STORM after-sales support.', $t), esc_html($claim->contact_name)); ?></p>
            <div class="am-dcf-case-box"><?php esc_html_e('Claim number:', $t); ?> <strong class="notranslate" translate="no" data-wg-notranslate>#<?php echo esc_html($number); ?></strong></div>
            <p class="am-wc-sent-to"><?php printf(esc_html__('A full copy of the claim has been emailed to %s. We will inform you as soon as the claim is accepted or declined.', $t), '<strong>' . esc_html($claim->contact_email) . '</strong>'); ?></p>
        </div>
    </div>
</div>

<div class="am-wc-summary">
    <div class="am-dcf-section-title"><?php esc_html_e('Your claim', $t); ?></div>
    <table class="am-wc-table">
        <tr><th><?php esc_html_e('Company', $t); ?></th><td><?php echo esc_html($claim->company_name); ?></td></tr>
        <tr><th><?php esc_html_e('Contact person', $t); ?></th><td><?php echo esc_html($claim->contact_name); ?> · <?php echo esc_html($claim->contact_email); ?></td></tr>
        <tr><th><?php esc_html_e('Date', $t); ?></th><td><?php echo esc_html(mysql2date(get_option('date_format'), $claim->claim_date)); ?></td></tr>
        <tr><th><?php esc_html_e('Robot', $t); ?></th><td><?php printf(esc_html__('STORM %1$s · %2$s series · S/N %3$s', $t), esc_html($claim->model), esc_html($claim->series), esc_html($claim->serial_number)); ?></td></tr>
        <?php if ($claim->support_case !== '') : ?>
        <tr><th><?php esc_html_e('Support case', $t); ?></th><td><?php echo esc_html($claim->support_case); ?></td></tr>
        <?php endif; ?>
    </table>
    <table class="am-wc-table am-wc-parts-table">
        <thead><tr><th><?php esc_html_e('Spare part', $t); ?></th><th><?php esc_html_e('Part no.', $t); ?></th><th><?php esc_html_e('Request', $t); ?></th><th class="r"><?php esc_html_e('Repair time', $t); ?></th></tr></thead>
        <tbody>
        <?php foreach ($claim->parts as $p) : ?>
            <tr><td><?php echo esc_html($p['name']); ?></td><td><?php echo esc_html($p['number']); ?></td><td><?php echo esc_html(isset($stock[$p['stock']]) ? $stock[$p['stock']] : $p['stock']); ?></td><td class="r"><?php echo esc_html(AM_WC_Form_Handler::format_minutes($p['minutes'])); ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($claim->notes !== '') : ?>
        <p class="am-wc-notes"><strong><?php esc_html_e('Notes:', $t); ?></strong><br><?php echo nl2br(esc_html($claim->notes)); ?></p>
    <?php endif; ?>
    <p><a href="<?php echo esc_url(wp_get_referer() ?: home_url("/")); ?>" class="am-wc-again">← <?php esc_html_e('Submit another warranty claim', $t); ?></a></p>
</div>
