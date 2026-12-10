<?php
/**
 * STORM warranty claim form: shortcode, submission and emails.
 *
 * Shortcode: [am_warranty_claim_form]
 * Only logged-in users can see and submit the form.
 */

if (!defined('ABSPATH')) {
    exit;
}

class AM_WC_Form_Handler {

    const NONCE = 'am_wc_nonce';

    /** Menu items with this CSS class are hidden from visitors who are not logged in. */
    const LOGGED_IN_MENU_CLASS = 'am-logged-in-only';

    public function __construct() {
        add_shortcode('am_warranty_claim_form', array($this, 'render_form'));
        add_action('wp_ajax_am_wc_submit_claim', array($this, 'handle_submission'));
        add_action('wp_ajax_nopriv_am_wc_submit_claim', array($this, 'reject_logged_out'));
        add_action('wp_enqueue_scripts', array($this, 'register_assets'));
        add_filter('wp_nav_menu_objects', array($this, 'hide_logged_in_menu_items'));
    }

    /* ------------------------------------------------------------------
     * Settings helpers
     * ---------------------------------------------------------------- */

    public static function get_models() {
        $raw = get_option('am_wc_models', "2000\n2000 (2026)\n4000\n5000\n6000\n6500");
        return array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', $raw))));
    }

    public static function get_recipient() {
        $email = get_option('am_wc_recipient_email');
        if (!$email) {
            $email = get_option('am_dcf_recipient_email', get_option('admin_email'));
        }
        return $email;
    }

    public static function stock_options() {
        return array(
            'own_stock' => __('Used from my stock', 'am-dealer-contact-form'),
            'need_part' => __('Do not have spare part in stock', 'am-dealer-contact-form'),
        );
    }

    public static function format_eur($amount) {
        return 'EUR ' . number_format_i18n((float) $amount, 2);
    }

    /** Sum of the dealer prices of the parts in a claim. */
    public static function parts_total($parts) {
        $sum = 0;
        foreach ($parts as $p) {
            $sum += isset($p['price']) && $p['price'] !== null ? (float) $p['price'] : 0;
        }
        return $sum;
    }

    public static function format_minutes($minutes) {
        $minutes = (int) $minutes;
        if ($minutes < 60) {
            return sprintf(__('%d min', 'am-dealer-contact-form'), $minutes);
        }
        return sprintf(__('%1$d h %2$02d min', 'am-dealer-contact-form'), floor($minutes / 60), $minutes % 60);
    }

    /* ------------------------------------------------------------------
     * Front end
     * ---------------------------------------------------------------- */

    public function register_assets() {
        wp_register_style('am-dcf-form', AM_DCF_PLUGIN_URL . 'assets/css/form.css', array(), AM_DCF_VERSION);
        wp_register_style('am-wc-form', AM_DCF_PLUGIN_URL . 'assets/css/warranty.css', array('am-dcf-form'), AM_DCF_VERSION);
        wp_register_script('am-wc-form', AM_DCF_PLUGIN_URL . 'assets/js/warranty.js', array('jquery'), AM_DCF_VERSION, true);
    }

    public function render_form($atts = array()) {
        wp_enqueue_style('am-wc-form');

        if (!is_user_logged_in()) {
            ob_start();
            include AM_DCF_PLUGIN_DIR . 'templates/warranty-login-required.php';
            return ob_get_clean();
        }

        wp_enqueue_script('am-wc-form');
        wp_localize_script('am-wc-form', 'amWc', array(
            'ajaxurl'      => admin_url('admin-ajax.php'),
            'nonce'        => wp_create_nonce(self::NONCE),
            'parts'        => AM_WC_Database::get_parts_for_frontend(),
            'minMinutes'   => AM_WC_Database::MIN_REPAIR_MINUTES,
            'stockOptions' => self::stock_options(),
            'i18n'         => array(
                'selectPart'   => __('Select spare part…', 'am-dealer-contact-form'),
                'selectSeries' => __('Select the robot series first', 'am-dealer-contact-form'),
                'selectStock'  => __('Request a spare part…', 'am-dealer-contact-form'),
                'minApplied'   => __('Standard time %s min, minimum %s min applied', 'am-dealer-contact-form'),
                'submitting'   => __('Submitting…', 'am-dealer-contact-form'),
                'error'        => __('An error occurred. Please try again.', 'am-dealer-contact-form'),
                'needOnePart'  => __('Add at least one spare part.', 'am-dealer-contact-form'),
            ),
        ));

        $user   = wp_get_current_user();
        $models = self::get_models();
        $series = AM_WC_Database::get_series();

        ob_start();
        include AM_DCF_PLUGIN_DIR . 'templates/warranty-form.php';
        return ob_get_clean();
    }

    /**
     * Hide menu items marked "logged in only" (and their children) from visitors.
     */
    public function hide_logged_in_menu_items($items) {
        if (is_user_logged_in()) {
            return $items;
        }
        $removed = array();
        foreach ($items as $key => $item) {
            $classes = is_array($item->classes) ? $item->classes : array();
            if (in_array(self::LOGGED_IN_MENU_CLASS, $classes, true) || in_array((int) $item->menu_item_parent, $removed, true)) {
                $removed[] = (int) $item->ID;
                unset($items[$key]);
            }
        }
        return $items;
    }

    /* ------------------------------------------------------------------
     * Submission
     * ---------------------------------------------------------------- */

    public function reject_logged_out() {
        wp_send_json_error(array('message' => __('Please log in to submit a warranty claim.', 'am-dealer-contact-form')), 403);
    }

    public function handle_submission() {
        if (!isset($_POST['nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['nonce'])), self::NONCE)) {
            wp_send_json_error(array('message' => __('Your session has expired. Please reload the page and try again.', 'am-dealer-contact-form')));
        }

        $post   = wp_unslash($_POST);
        $errors = array();

        $field = function ($key) use ($post) {
            return isset($post[$key]) ? sanitize_text_field($post[$key]) : '';
        };

        $data = array(
            'user_id'       => get_current_user_id(),
            'company_name'  => $field('company_name'),
            'contact_name'  => $field('contact_name'),
            'contact_email' => sanitize_email(isset($post['contact_email']) ? $post['contact_email'] : ''),
            'claim_date'    => $field('claim_date'),
            'serial_number' => $field('serial_number'),
            'model'         => $field('model'),
            'series'        => $field('series'),
            'support_case'  => $field('support_case'),
            'notes'         => isset($post['notes']) ? sanitize_textarea_field($post['notes']) : '',
        );

        $required = array(
            'company_name'  => __('Company name is required.', 'am-dealer-contact-form'),
            'contact_name'  => __('Contact person is required.', 'am-dealer-contact-form'),
            'serial_number' => __('Serial number is required.', 'am-dealer-contact-form'),
        );
        foreach ($required as $key => $message) {
            if ($data[$key] === '') {
                $errors[$key] = $message;
            }
        }
        if (!is_email($data['contact_email'])) {
            $errors['contact_email'] = __('Enter a valid email address.', 'am-dealer-contact-form');
        }
        $date = DateTime::createFromFormat('Y-m-d', $data['claim_date']);
        if (!$date || $date->format('Y-m-d') !== $data['claim_date']) {
            $errors['claim_date'] = __('Enter a valid date.', 'am-dealer-contact-form');
        }
        if (!in_array($data['model'], self::get_models(), true)) {
            $errors['model'] = __('Select the robot model.', 'am-dealer-contact-form');
        }
        if (!in_array($data['series'], AM_WC_Database::get_series(), true)) {
            $errors['series'] = __('Select the robot series.', 'am-dealer-contact-form');
        }

        // Spare parts: repair times always come from the database, never from the browser.
        $parts      = array();
        $total      = 0;
        $stock_opts = self::stock_options();
        $part_ids   = isset($post['part_id']) && is_array($post['part_id']) ? $post['part_id'] : array();
        $stocks     = isset($post['part_stock']) && is_array($post['part_stock']) ? $post['part_stock'] : array();
        foreach ($part_ids as $i => $part_id) {
            $part_id = (int) $part_id;
            if (!$part_id) {
                continue;
            }
            $part  = AM_WC_Database::get_part($part_id);
            $stock = isset($stocks[$i]) ? sanitize_key($stocks[$i]) : '';
            if (!$part || !$part->active || $part->series !== $data['series']) {
                $errors['parts'] = __('One of the selected parts does not belong to this series. Please select it again.', 'am-dealer-contact-form');
                continue;
            }
            if (!isset($stock_opts[$stock])) {
                $errors['parts'] = __('Choose "Request a spare part" for every part.', 'am-dealer-contact-form');
                continue;
            }
            $minutes = AM_WC_Database::billable_minutes($part->repair_minutes);
            $total  += $minutes;
            $parts[] = array(
                'id'            => (int) $part->id,
                'number'        => $part->part_number,
                'name'          => $part->name,
                'standard_time' => (float) $part->repair_minutes,
                'minutes'       => $minutes,
                'price'         => $part->price !== null ? (float) $part->price : null,
                'stock'         => $stock,
            );
        }
        if (!$parts && empty($errors['parts'])) {
            $errors['parts'] = __('Add at least one spare part.', 'am-dealer-contact-form');
        }

        if ($errors) {
            wp_send_json_error(array(
                'errors'  => $errors,
                'message' => __('Please check the highlighted fields.', 'am-dealer-contact-form'),
            ));
        }

        $data['parts']         = $parts;
        $data['total_minutes'] = $total;

        $id = AM_WC_Database::insert_claim($data);
        if (is_wp_error($id)) {
            error_log('AM WC: database error: ' . $id->get_error_message());
            wp_send_json_error(array('message' => __('The claim could not be saved. Please try again or contact us.', 'am-dealer-contact-form')));
        }

        $claim = AM_WC_Database::get_claim($id);
        $this->send_internal_email($claim);
        $this->send_dealer_email($claim);

        ob_start();
        include AM_DCF_PLUGIN_DIR . 'templates/warranty-confirmation.php';
        wp_send_json_success(array(
            'html'         => ob_get_clean(),
            'claim_number' => AM_WC_Database::claim_number($id),
        ));
    }

    /* ------------------------------------------------------------------
     * Emails
     * ---------------------------------------------------------------- */

    private function mail_headers($reply_to = '') {
        $headers = array('Content-Type: text/html; charset=UTF-8');
        if ($reply_to && is_email($reply_to)) {
            $headers[] = 'Reply-To: ' . $reply_to;
        }
        return $headers;
    }

    /**
     * Full copy of the claim to the dealer.
     */
    public function send_dealer_email($claim) {
        $number  = AM_WC_Database::claim_number($claim->id);
        $subject = sprintf(__('Your warranty claim [#%s] has been received', 'am-dealer-contact-form'), $number);
        $message = self::render_email($claim, 'dealer');
        return wp_mail($claim->contact_email, $subject, $message, $this->mail_headers(self::get_recipient()));
    }

    /**
     * The claim to AM Robots, with a link to it in WP admin.
     */
    public function send_internal_email($claim) {
        $number  = AM_WC_Database::claim_number($claim->id);
        $subject = sprintf(__('New warranty claim [#%1$s] - %2$s', 'am-dealer-contact-form'), $number, $claim->company_name);
        $message = self::render_email($claim, 'internal');
        return wp_mail(self::get_recipient(), $subject, $message, $this->mail_headers($claim->contact_email));
    }

    /**
     * @param object $claim    Claim row with decoded parts.
     * @param string $audience 'dealer' or 'internal'.
     */
    public static function render_email($claim, $audience) {
        ob_start();
        include AM_DCF_PLUGIN_DIR . 'templates/warranty-email.php';
        return ob_get_clean();
    }
}
