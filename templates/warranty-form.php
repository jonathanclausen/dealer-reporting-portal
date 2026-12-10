<?php
/**
 * STORM warranty claim form (logged-in users only).
 *
 * @var WP_User $user
 * @var array   $models
 * @var array   $series
 */

if (!defined('ABSPATH')) {
    exit;
}

$company = get_user_meta($user->ID, 'billing_company', true);
$name    = trim($user->first_name . ' ' . $user->last_name);
if ($name === '') {
    $name = $user->display_name;
}
$t = 'am-dealer-contact-form';
?>
<div class="am-dcf-form-container am-wc">
    <?php if (empty($series)) : ?>
        <div class="am-dcf-message error"><?php esc_html_e('The spare part list is not available yet. Please contact STORM after-sales support.', $t); ?></div>
    <?php else : ?>
    <form id="am-wc-form" class="am-dcf-form am-wc-form" novalidate>
        <div class="am-dcf-section-title"><?php esc_html_e('Dealer information', $t); ?></div>

        <div class="am-wc-row">
            <div class="am-dcf-field-group">
                <label class="am-wc-label" for="am-wc-company"><?php esc_html_e('Company name', $t); ?> *</label>
                <input type="text" id="am-wc-company" name="company_name" class="am-dcf-input" value="<?php echo esc_attr($company); ?>" required />
                <span class="am-dcf-error" data-error="company_name"></span>
            </div>
            <div class="am-dcf-field-group">
                <label class="am-wc-label" for="am-wc-contact"><?php esc_html_e('Contact person', $t); ?> *</label>
                <input type="text" id="am-wc-contact" name="contact_name" class="am-dcf-input" value="<?php echo esc_attr($name); ?>" required />
                <span class="am-dcf-error" data-error="contact_name"></span>
            </div>
        </div>

        <div class="am-wc-row">
            <div class="am-dcf-field-group">
                <label class="am-wc-label" for="am-wc-email"><?php esc_html_e('Email (the claim copy is sent here)', $t); ?> *</label>
                <input type="email" id="am-wc-email" name="contact_email" class="am-dcf-input" value="<?php echo esc_attr($user->user_email); ?>" required />
                <span class="am-dcf-error" data-error="contact_email"></span>
            </div>
            <div class="am-dcf-field-group">
                <label class="am-wc-label" for="am-wc-date"><?php esc_html_e('Date', $t); ?> *</label>
                <input type="date" id="am-wc-date" name="claim_date" class="am-dcf-input" value="<?php echo esc_attr(current_time('Y-m-d')); ?>" required />
                <span class="am-dcf-error" data-error="claim_date"></span>
            </div>
        </div>

        <div class="am-dcf-section-title"><?php esc_html_e('Robot', $t); ?></div>

        <div class="am-wc-row">
            <div class="am-dcf-field-group">
                <label class="am-wc-label" for="am-wc-serial"><?php esc_html_e('Robot serial number', $t); ?> *</label>
                <input type="text" id="am-wc-serial" name="serial_number" class="am-dcf-input" required />
                <span class="am-dcf-error" data-error="serial_number"></span>
            </div>
            <div class="am-dcf-field-group">
                <label class="am-wc-label" for="am-wc-case"><?php esc_html_e('Support case number (if applicable)', $t); ?></label>
                <input type="text" id="am-wc-case" name="support_case" class="am-dcf-input" placeholder="STORM-01055" />
            </div>
        </div>

        <div class="am-wc-row">
            <div class="am-dcf-field-group">
                <label class="am-wc-label" for="am-wc-model"><?php esc_html_e('Model', $t); ?> *</label>
                <div class="am-wc-select">
                    <select id="am-wc-model" name="model" class="am-dcf-input" required>
                        <option value=""><?php esc_html_e('Select model…', $t); ?></option>
                        <?php foreach ($models as $model) : ?>
                            <option value="<?php echo esc_attr($model); ?>"><?php echo esc_html($model); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <span class="am-dcf-error" data-error="model"></span>
            </div>
            <div class="am-dcf-field-group">
                <span class="am-wc-label"><?php esc_html_e('Robot series', $t); ?> *</span>
                <div class="am-wc-seg" role="radiogroup">
                    <?php foreach (array_reverse($series) as $s) : ?>
                        <label><input type="radio" name="series" value="<?php echo esc_attr($s); ?>" /><span><?php echo esc_html($s); ?></span></label>
                    <?php endforeach; ?>
                </div>
                <small class="am-dcf-help-text"><?php esc_html_e('The spare part list below follows the series you choose', $t); ?></small>
                <span class="am-dcf-error" data-error="series"></span>
            </div>
        </div>

        <div class="am-dcf-section-title"><?php esc_html_e('Spare parts used for repair', $t); ?></div>

        <div class="am-wc-parts-head" aria-hidden="true">
            <span></span>
            <span><?php esc_html_e('Spare part', $t); ?> *</span>
            <span><?php esc_html_e('Request a spare part', $t); ?> *</span>
            <span><?php esc_html_e('Repair time', $t); ?></span>
            <span></span>
        </div>
        <div id="am-wc-parts" class="am-wc-parts"></div>
        <button type="button" id="am-wc-add-part" class="am-wc-add">+ <?php esc_html_e('Add another part', $t); ?></button>
        <span class="am-dcf-error" data-error="parts"></span>

        <div class="am-dcf-section-title"><?php esc_html_e('Additional notes or requests', $t); ?></div>
        <div class="am-dcf-field-group">
            <textarea id="am-wc-notes" name="notes" class="am-dcf-textarea"></textarea>
        </div>

        <div class="am-dcf-submit-row">
            <button type="submit" class="am-dcf-submit-button"><?php esc_html_e('Submit claim', $t); ?></button>
        </div>
        <div id="am-wc-message" class="am-dcf-message"></div>
    </form>
    <?php endif; ?>
</div>
