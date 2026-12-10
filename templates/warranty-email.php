<?php
/**
 * HTML email for a warranty claim. Inline styles only (email clients).
 *
 * @var object $claim
 * @var string $audience 'dealer' or 'internal'
 */

if (!defined('ABSPATH')) {
    exit;
}
$t      = 'am-dealer-contact-form';
$number = AM_WC_Database::claim_number($claim->id);
$stock  = AM_WC_Form_Handler::stock_options();
$logo   = apply_filters('am_wc_email_logo', home_url('/wp-content/uploads/2025/03/Logo_AM-Robots_White_mark-left_websiteLogo.png'));
$green  = '#98c82f';
$font   = "font-family:'Open Sans',Arial,Helvetica,sans-serif;";
$h2     = "margin:24px 0 8px;padding-bottom:6px;border-bottom:2px solid #eeeeee;font-size:13px;font-weight:700;letter-spacing:.5px;text-transform:uppercase;color:#1a1a1a;";
$k      = "padding:7px 0;border-bottom:1px solid #f0f0f0;color:#888888;width:190px;vertical-align:top;";
$v      = "padding:7px 0;border-bottom:1px solid #f0f0f0;color:#333333;vertical-align:top;";
$th     = "padding:6px 0;border-bottom:1px solid #e5e5e5;color:#888888;font-size:12px;font-weight:600;text-align:left;";
$rows   = array(
    __('Dealer', $t) => array(
        __('Company', $t)        => $claim->company_name,
        __('Contact person', $t) => $claim->contact_name,
        __('Email', $t)          => $claim->contact_email,
        __('Date', $t)           => mysql2date('d-m-Y', $claim->claim_date),
    ),
    __('Robot', $t) => array(
        __('Serial number', $t)       => $claim->serial_number,
        __('Model', $t)               => $claim->model,
        __('Series', $t)              => $claim->series,
        __('Support case number', $t) => $claim->support_case !== '' ? $claim->support_case : '–',
    ),
);
?>
<!DOCTYPE html>
<html><head><meta charset="utf-8"></head>
<body style="margin:0;padding:24px 0;background:#f4f4f4;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr><td align="center">
<table role="presentation" width="640" cellpadding="0" cellspacing="0" style="max-width:640px;width:100%;background:#ffffff;border:1px solid #e5e5e5;<?php echo $font; ?>font-size:14px;line-height:1.6;color:#333333;">
    <tr><td style="background:<?php echo $green; ?>;padding:18px 28px;"><img src="<?php echo esc_url($logo); ?>" alt="AM Robots" height="38" style="display:block;height:38px;border:0;"></td></tr>
    <tr><td style="padding:28px;">

    <?php if ($audience === 'dealer') : ?>
        <p style="margin:0 0 16px;"><?php printf(esc_html__('Dear %s,', $t), esc_html($claim->contact_name)); ?></p>
        <div style="background:#faffef;border-left:4px solid <?php echo $green; ?>;padding:16px 18px;margin:0 0 8px;">
            <strong style="display:block;color:#1a1a1a;font-size:16px;margin-bottom:4px;"><?php esc_html_e('Your warranty claim has been sent and is now being processed.', $t); ?></strong>
            <?php esc_html_e('We will inform you as soon as the claim is accepted or declined. Below is a full copy of the claim for your records.', $t); ?><br>
            <span style="display:inline-block;margin-top:8px;padding:4px 10px;border:1px dashed <?php echo $green; ?>;font-weight:700;color:#1a1a1a;"><?php esc_html_e('Claim number:', $t); ?> <span style="color:<?php echo $green; ?>;">#<?php echo esc_html($number); ?></span></span>
        </div>
    <?php else : ?>
        <div style="background:#faffef;border-left:4px solid <?php echo $green; ?>;padding:16px 18px;margin:0 0 8px;">
            <strong style="display:block;color:#1a1a1a;font-size:16px;margin-bottom:4px;"><?php printf(esc_html__('New warranty claim #%s', $t), esc_html($number)); ?></strong>
            <?php printf(esc_html__('Submitted by %1$s (%2$s). The dealer has received a copy.', $t), esc_html($claim->contact_name), esc_html($claim->company_name)); ?>
        </div>
    <?php endif; ?>

    <?php foreach ($rows as $section => $fields) : ?>
        <h2 style="<?php echo $h2; ?>"><?php echo esc_html($section); ?></h2>
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
            <?php foreach ($fields as $label => $value) : ?>
                <tr><td style="<?php echo $k; ?>"><?php echo esc_html($label); ?></td><td style="<?php echo $v; ?>"><?php echo esc_html($value); ?></td></tr>
            <?php endforeach; ?>
        </table>
    <?php endforeach; ?>

    <h2 style="<?php echo $h2; ?>"><?php esc_html_e('Spare parts used for repair', $t); ?></h2>
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0">
        <tr>
            <th style="<?php echo $th; ?>"><?php esc_html_e('Spare part', $t); ?></th>
            <th style="<?php echo $th; ?>"><?php esc_html_e('Part no.', $t); ?></th>
            <th style="<?php echo $th; ?>"><?php esc_html_e('Request', $t); ?></th>
            <th style="<?php echo $th; ?>text-align:right;white-space:nowrap;padding-left:14px;"><?php esc_html_e('Repair time', $t); ?></th>
            <?php if ($audience === 'internal') : ?><th style="<?php echo $th; ?>text-align:right;white-space:nowrap;padding-left:14px;"><?php esc_html_e('Dealer price', $t); ?></th><?php endif; ?>
        </tr>
        <?php foreach ($claim->parts as $p) : ?>
        <tr>
            <td style="<?php echo $v; ?>"><?php echo esc_html($p['name']); ?></td>
            <td style="<?php echo $v; ?>white-space:nowrap;padding:7px 12px;"><?php echo esc_html($p['number']); ?></td>
            <td style="<?php echo $v; ?>"><?php echo esc_html(isset($stock[$p['stock']]) ? $stock[$p['stock']] : $p['stock']); ?></td>
            <td style="<?php echo $v; ?>text-align:right;white-space:nowrap;padding-left:14px;"><?php echo esc_html(AM_WC_Form_Handler::format_minutes($p['minutes'])); ?></td>
            <?php if ($audience === 'internal') : ?><td style="<?php echo $v; ?>text-align:right;white-space:nowrap;padding-left:14px;"><?php echo isset($p['price']) && $p['price'] !== null ? esc_html(AM_WC_Form_Handler::format_eur($p['price'])) : '–'; ?></td><?php endif; ?>
        </tr>
        <?php endforeach; ?>
        <?php if ($audience === 'internal') : ?>
        <tr>
            <td colspan="3" style="<?php echo $v; ?>font-weight:700;color:#1a1a1a;"><?php esc_html_e('Total', $t); ?></td>
            <td style="<?php echo $v; ?>font-weight:700;color:#1a1a1a;text-align:right;white-space:nowrap;padding-left:14px;"><?php echo esc_html(AM_WC_Form_Handler::format_minutes($claim->total_minutes)); ?></td>
            <td style="<?php echo $v; ?>font-weight:700;color:#1a1a1a;text-align:right;white-space:nowrap;padding-left:14px;"><?php echo esc_html(AM_WC_Form_Handler::format_eur(AM_WC_Form_Handler::parts_total($claim->parts))); ?></td>
        </tr>
        <?php endif; ?>
    </table>

    <h2 style="<?php echo $h2; ?>"><?php esc_html_e('Additional notes or requests', $t); ?></h2>
    <p style="margin:6px 0 0;"><?php echo $claim->notes !== '' ? nl2br(esc_html($claim->notes)) : '–'; ?></p>

    <?php if ($audience === 'dealer') : ?>
        <p style="margin:28px 0 0;"><?php esc_html_e('Kind regards,', $t); ?><br><strong>STORM – After sales support</strong></p>
    <?php else : ?>
        <p style="margin:28px 0 0;text-align:center;"><a href="<?php echo esc_url(admin_url('admin.php?page=am-wc-claims&claim=' . $claim->id)); ?>" style="display:inline-block;background:<?php echo $green; ?>;color:#ffffff;padding:12px 25px;text-decoration:none;border-radius:5px;font-weight:700;"><?php esc_html_e('Open claim in WordPress', $t); ?></a></p>
    <?php endif; ?>
    </td></tr>
    <tr><td style="background:#f7f7f7;padding:16px 28px;font-size:12px;color:#888888;">
        AM ROBOTS ApS · AA. Louis-Hansens Allé 4, 3060 Espergærde · (+45) 81 40 12 21 · info@am-robots.com
        <?php if ($audience === 'dealer') : ?><br><?php esc_html_e('Questions about the claim? Reply to this email and quote the claim number.', $t); ?><?php endif; ?>
    </td></tr>
</table>
</td></tr></table>
</body></html>
