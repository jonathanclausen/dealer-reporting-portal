<?php
/**
 * Plugin Name: AM Dealer Contact Form
 * Plugin URI: https://example.com/am-dealer-contact-form
 * Description: STORM dealer forms: defect reports and warranty claims
 * Version: 1.1.0
 * Author: Your Name
 * Author URI: https://example.com
 * License: GPL v2 or later
 * Text Domain: am-dealer-contact-form
 */

// Exit if accessed directly
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('AM_DCF_VERSION', '1.1.0');
define('AM_DCF_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('AM_DCF_PLUGIN_URL', plugin_dir_url(__FILE__));

// Include required files
require_once AM_DCF_PLUGIN_DIR . 'includes/class-am-dcf-database.php';
require_once AM_DCF_PLUGIN_DIR . 'includes/class-am-dcf-form-handler.php';
require_once AM_DCF_PLUGIN_DIR . 'includes/class-am-dcf-admin.php';
require_once AM_DCF_PLUGIN_DIR . 'includes/class-am-wc-database.php';
require_once AM_DCF_PLUGIN_DIR . 'includes/class-am-wc-form-handler.php';
require_once AM_DCF_PLUGIN_DIR . 'includes/class-am-wc-admin.php';

// Activation hook
register_activation_hook(__FILE__, 'am_dcf_activate');
function am_dcf_activate() {
    AM_DCF_Database::create_table();
    AM_WC_Database::create_tables();
    am_wc_seed_parts();
    am_wc_ensure_page();
    flush_rewrite_rules();
}

// Deactivation hook
register_deactivation_hook(__FILE__, 'am_dcf_deactivate');
function am_dcf_deactivate() {
    flush_rewrite_rules();
}

// Initialize plugin
add_action('plugins_loaded', 'am_dcf_init');
function am_dcf_init() {
    // Check for version change to update database
    if (get_option('am_dcf_version') !== AM_DCF_VERSION) {
        AM_DCF_Database::create_table();
        AM_WC_Database::create_tables();
        am_wc_seed_parts();
        am_wc_ensure_page();
        update_option('am_dcf_version', AM_DCF_VERSION);
    }

    // Load text domain for translations
    load_plugin_textdomain('am-dealer-contact-form', false, dirname(plugin_basename(__FILE__)) . '/languages');
    
    // Initialize form handler
    new AM_DCF_Form_Handler();
    new AM_WC_Form_Handler();
    
    // Initialize admin if in admin area
    if (is_admin()) {
        new AM_DCF_Admin();
        new AM_WC_Admin();
    }
}

// Add HEIC support to WordPress mime types
add_filter('upload_mimes', 'am_dcf_add_heic_mime_type');
function am_dcf_add_heic_mime_type($mimes) {
    $mimes['heic'] = 'image/heic';
    $mimes['heif'] = 'image/heif';
    return $mimes;
}

// Register shortcode for the form
add_shortcode('am_dealer_contact_form', 'am_dcf_display_form');
function am_dcf_display_form($atts) {
    ob_start();
    include AM_DCF_PLUGIN_DIR . 'templates/form.php';
    return ob_get_clean();
}

// Enqueue scripts and styles
add_action('wp_enqueue_scripts', 'am_dcf_enqueue_scripts');
function am_dcf_enqueue_scripts() {
    wp_enqueue_script('am-dcf-form', AM_DCF_PLUGIN_URL . 'assets/js/form.js', array('jquery'), AM_DCF_VERSION, true);
    wp_enqueue_style('am-dcf-form', AM_DCF_PLUGIN_URL . 'assets/css/form.css', array(), AM_DCF_VERSION);
    
    // Localize script for AJAX
    wp_localize_script('am-dcf-form', 'amDcfAjax', array(
        'ajaxurl' => admin_url('admin-ajax.php'),
        'nonce' => wp_create_nonce('am_dcf_nonce')
    ));
}


/**
 * Create the "Warranty claim" page once, with the form shortcode.
 * The page id is kept in am_wc_page_id; delete that option to create it again.
 */
function am_wc_ensure_page() {
    $page_id = (int) get_option('am_wc_page_id');
    if ($page_id && get_post($page_id)) {
        return;
    }
    $existing = get_page_by_path('warranty-claim');
    if ($existing) {
        update_option('am_wc_page_id', $existing->ID);
        return;
    }
    $page_id = wp_insert_post(array(
        'post_title'   => 'Warranty claim',
        'post_name'    => 'warranty-claim',
        'post_status'  => 'publish',
        'post_type'    => 'page',
        'post_content' => "<!-- wp:paragraph -->\n<p>Use this form to claim spare parts and labour for a STORM robot repaired under warranty. Choose the robot series first: the spare part list follows the series you choose, and the standard repair time is filled in for you. When you submit, you receive a full copy of the claim by email. We will let you know once the claim is accepted or declined.</p>\n<!-- /wp:paragraph -->\n\n<!-- wp:shortcode -->\n[am_warranty_claim_form]\n<!-- /wp:shortcode -->",
    ));
    if ($page_id && !is_wp_error($page_id)) {
        update_option('am_wc_page_id', $page_id);
    }
}

/**
 * Load the bundled spare part list once, when the parts table is still empty.
 */
function am_wc_seed_parts() {
    if (AM_WC_Database::get_parts(null, false)) {
        return;
    }
    $rows = AM_WC_Admin::parse_csv(AM_DCF_PLUGIN_DIR . 'data/storm-spare-parts-2025-2026.csv');
    if (is_wp_error($rows)) {
        error_log('AM WC: could not load bundled spare parts: ' . $rows->get_error_message());
        return;
    }
    foreach ($rows as $row) {
        AM_WC_Database::save_part($row);
    }
}
