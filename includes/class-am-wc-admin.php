<?php
/**
 * WP admin for STORM warranty claims: claims, spare part list, settings.
 */

if (!defined('ABSPATH')) {
    exit;
}

class AM_WC_Admin {

    const CAPABILITY = 'edit_posts';
    const PAGE       = 'am-wc-claims';

    public function __construct() {
        add_action('admin_menu', array($this, 'add_menu'));
        add_action('admin_init', array($this, 'register_settings'));
        add_filter('option_page_capability_am_wc_settings', array($this, 'capability'));
        add_action('admin_post_am_wc_save_part', array($this, 'save_part'));
        add_action('admin_post_am_wc_delete_part', array($this, 'delete_part'));
        add_action('admin_post_am_wc_import_parts', array($this, 'import_parts'));
        add_action('admin_post_am_wc_export_parts', array($this, 'export_parts'));
        add_action('admin_post_am_wc_set_status', array($this, 'set_status'));
    }

    public function capability() {
        return self::CAPABILITY;
    }

    public function add_menu() {
        add_menu_page(
            __('Warranty Claims', 'am-dealer-contact-form'),
            __('Warranty Claims', 'am-dealer-contact-form'),
            self::CAPABILITY,
            self::PAGE,
            array($this, 'render_page'),
            'dashicons-hammer',
            31
        );
    }

    public function register_settings() {
        register_setting('am_wc_settings', 'am_wc_recipient_email', array('type' => 'string', 'sanitize_callback' => 'sanitize_email'));
        register_setting('am_wc_settings', 'am_wc_models', array('type' => 'string', 'sanitize_callback' => 'sanitize_textarea_field'));
    }

    private function url($args = array()) {
        return add_query_arg(array_merge(array('page' => self::PAGE), $args), admin_url('admin.php'));
    }

    private function check($action) {
        if (!current_user_can(self::CAPABILITY)) {
            wp_die(esc_html__('You are not allowed to do this.', 'am-dealer-contact-form'));
        }
        check_admin_referer($action);
    }

    private function notice() {
        if (empty($_GET['am_wc_notice'])) {
            return;
        }
        $text = sanitize_text_field(wp_unslash($_GET['am_wc_notice']));
        $type = (!empty($_GET['am_wc_error'])) ? 'error' : 'success';
        printf('<div class="notice notice-%s is-dismissible"><p>%s</p></div>', esc_attr($type), esc_html($text));
    }

    /* ------------------------------------------------------------------
     * Page
     * ---------------------------------------------------------------- */

    public function render_page() {
        $tab  = isset($_GET['tab']) ? sanitize_key($_GET['tab']) : 'claims';
        $tabs = array(
            'claims'   => __('Claims', 'am-dealer-contact-form'),
            'parts'    => __('Spare parts', 'am-dealer-contact-form'),
            'settings' => __('Settings', 'am-dealer-contact-form'),
        );
        echo '<div class="wrap"><h1>' . esc_html__('Warranty Claims (STORM)', 'am-dealer-contact-form') . '</h1>';
        $this->notice();
        echo '<h2 class="nav-tab-wrapper">';
        foreach ($tabs as $key => $label) {
            printf('<a href="%s" class="nav-tab %s">%s</a>', esc_url($this->url(array('tab' => $key))), $tab === $key ? 'nav-tab-active' : '', esc_html($label));
        }
        echo '</h2><div style="margin-top:20px;">';
        if ($tab === 'parts') {
            $this->render_parts();
        } elseif ($tab === 'settings') {
            $this->render_settings();
        } elseif (!empty($_GET['claim'])) {
            $this->render_claim((int) $_GET['claim']);
        } else {
            $this->render_claims();
        }
        echo '</div></div>';
    }

    private static function status_labels() {
        return array(
            'new'      => __('New', 'am-dealer-contact-form'),
            'accepted' => __('Accepted', 'am-dealer-contact-form'),
            'declined' => __('Declined', 'am-dealer-contact-form'),
        );
    }

    /* ------------------------------------------------------------------
     * Claims
     * ---------------------------------------------------------------- */

    private function render_claims() {
        $claims   = AM_WC_Database::get_claims(200);
        $statuses = self::status_labels();
        printf('<p>%s</p>', esc_html(sprintf(__('Total claims: %d', 'am-dealer-contact-form'), AM_WC_Database::count_claims())));
        ?>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr>
                <th style="width:100px;"><?php esc_html_e('Claim', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Company', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Contact', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Robot', 'am-dealer-contact-form'); ?></th>
                <th style="width:90px;"><?php esc_html_e('Parts', 'am-dealer-contact-form'); ?></th>
                <th style="width:110px;"><?php esc_html_e('Repair time', 'am-dealer-contact-form'); ?></th>
                <th style="width:90px;"><?php esc_html_e('Status', 'am-dealer-contact-form'); ?></th>
                <th style="width:140px;"><?php esc_html_e('Submitted', 'am-dealer-contact-form'); ?></th>
                <th style="width:70px;"></th>
            </tr></thead>
            <tbody>
            <?php if (!$claims) : ?>
                <tr><td colspan="9"><?php esc_html_e('No claims yet.', 'am-dealer-contact-form'); ?></td></tr>
            <?php endif; ?>
            <?php foreach ($claims as $c) : $parts = json_decode($c->parts, true) ?: array(); ?>
                <tr>
                    <td><strong><?php echo esc_html(AM_WC_Database::claim_number($c->id)); ?></strong></td>
                    <td><?php echo esc_html($c->company_name); ?></td>
                    <td><?php echo esc_html($c->contact_name); ?><br><small><?php echo esc_html($c->contact_email); ?></small></td>
                    <td><?php echo esc_html($c->model . ' · ' . $c->series); ?><br><small><?php echo esc_html($c->serial_number); ?></small></td>
                    <td><?php echo count($parts); ?></td>
                    <td><?php echo esc_html(AM_WC_Form_Handler::format_minutes($c->total_minutes)); ?></td>
                    <td><?php echo esc_html(isset($statuses[$c->status]) ? $statuses[$c->status] : $c->status); ?></td>
                    <td><?php echo esc_html($c->submitted_at); ?></td>
                    <td><a class="button button-small" href="<?php echo esc_url($this->url(array('claim' => $c->id))); ?>"><?php esc_html_e('View', 'am-dealer-contact-form'); ?></a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    private function render_claim($id) {
        $claim = AM_WC_Database::get_claim($id);
        if (!$claim) {
            echo '<p>' . esc_html__('Claim not found.', 'am-dealer-contact-form') . '</p>';
            return;
        }
        $stock    = AM_WC_Form_Handler::stock_options();
        $statuses = self::status_labels();
        ?>
        <p><a class="button" href="<?php echo esc_url($this->url()); ?>">← <?php esc_html_e('Back to list', 'am-dealer-contact-form'); ?></a></p>
        <h2><?php printf(esc_html__('Claim %s', 'am-dealer-contact-form'), esc_html(AM_WC_Database::claim_number($claim->id))); ?></h2>

        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin:10px 0 20px;">
            <?php wp_nonce_field('am_wc_set_status'); ?>
            <input type="hidden" name="action" value="am_wc_set_status" />
            <input type="hidden" name="claim" value="<?php echo (int) $claim->id; ?>" />
            <label><strong><?php esc_html_e('Status', 'am-dealer-contact-form'); ?>:</strong>
                <select name="status">
                    <?php foreach ($statuses as $key => $label) : ?>
                        <option value="<?php echo esc_attr($key); ?>" <?php selected($claim->status, $key); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <?php submit_button(__('Save status', 'am-dealer-contact-form'), 'secondary', 'submit', false); ?>
            <p class="description"><?php esc_html_e('For your own overview. Changing the status does not email the dealer.', 'am-dealer-contact-form'); ?></p>
        </form>

        <table class="form-table">
            <tr><th><?php esc_html_e('Company', 'am-dealer-contact-form'); ?></th><td><?php echo esc_html($claim->company_name); ?></td></tr>
            <tr><th><?php esc_html_e('Contact person', 'am-dealer-contact-form'); ?></th><td><?php echo esc_html($claim->contact_name); ?> · <a href="mailto:<?php echo esc_attr($claim->contact_email); ?>"><?php echo esc_html($claim->contact_email); ?></a></td></tr>
            <tr><th><?php esc_html_e('Date', 'am-dealer-contact-form'); ?></th><td><?php echo esc_html($claim->claim_date); ?></td></tr>
            <tr><th><?php esc_html_e('Serial number', 'am-dealer-contact-form'); ?></th><td><?php echo esc_html($claim->serial_number); ?></td></tr>
            <tr><th><?php esc_html_e('Model / series', 'am-dealer-contact-form'); ?></th><td><?php echo esc_html($claim->model . ' · ' . $claim->series); ?></td></tr>
            <tr><th><?php esc_html_e('Support case', 'am-dealer-contact-form'); ?></th><td><?php echo $claim->support_case !== '' ? esc_html($claim->support_case) : '–'; ?></td></tr>
            <tr><th><?php esc_html_e('Notes', 'am-dealer-contact-form'); ?></th><td><?php echo $claim->notes !== '' ? nl2br(esc_html($claim->notes)) : '–'; ?></td></tr>
            <tr><th><?php esc_html_e('Submitted', 'am-dealer-contact-form'); ?></th><td><?php echo esc_html($claim->submitted_at); ?></td></tr>
        </table>

        <h3><?php esc_html_e('Spare parts', 'am-dealer-contact-form'); ?></h3>
        <table class="widefat striped" style="max-width:900px;">
            <thead><tr>
                <th><?php esc_html_e('Spare part', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Part no.', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Request', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Standard time', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Repair time', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Dealer price', 'am-dealer-contact-form'); ?></th>
            </tr></thead>
            <tbody>
            <?php foreach ($claim->parts as $p) : ?>
                <tr>
                    <td><?php echo esc_html($p['name']); ?></td>
                    <td><?php echo esc_html($p['number']); ?></td>
                    <td><?php echo esc_html(isset($stock[$p['stock']]) ? $stock[$p['stock']] : $p['stock']); ?></td>
                    <td><?php echo esc_html(rtrim(rtrim(number_format((float) $p['standard_time'], 2, '.', ''), '0'), '.')); ?> min</td>
                    <td><?php echo esc_html(AM_WC_Form_Handler::format_minutes($p['minutes'])); ?></td>
                    <td><?php echo isset($p['price']) && $p['price'] !== null ? esc_html(AM_WC_Form_Handler::format_eur($p['price'])) : '–'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr><th colspan="4"><?php esc_html_e('Total', 'am-dealer-contact-form'); ?></th><th><?php echo esc_html(AM_WC_Form_Handler::format_minutes($claim->total_minutes)); ?></th><th><?php echo esc_html(AM_WC_Form_Handler::format_eur(AM_WC_Form_Handler::parts_total($claim->parts))); ?></th></tr>
            </tfoot>
        </table>
        <?php
    }

    public function set_status() {
        $this->check('am_wc_set_status');
        $id     = isset($_POST['claim']) ? (int) $_POST['claim'] : 0;
        $status = isset($_POST['status']) ? sanitize_key($_POST['status']) : '';
        if ($id && isset(self::status_labels()[$status])) {
            AM_WC_Database::set_status($id, $status);
        }
        wp_safe_redirect($this->url(array('claim' => $id, 'am_wc_notice' => __('Status saved.', 'am-dealer-contact-form'))));
        exit;
    }

    /* ------------------------------------------------------------------
     * Spare parts
     * ---------------------------------------------------------------- */

    private function render_parts() {
        $all_series = AM_WC_Database::get_parts(null, false);
        $series_list = array_values(array_unique(wp_list_pluck($all_series, 'series')));
        rsort($series_list, SORT_NATURAL);
        $filter = isset($_GET['series']) ? sanitize_text_field(wp_unslash($_GET['series'])) : (isset($series_list[0]) ? $series_list[0] : '');
        $parts  = $filter !== '' ? AM_WC_Database::get_parts($filter, false) : array();
        $edit   = !empty($_GET['edit']) ? AM_WC_Database::get_part((int) $_GET['edit']) : null;
        $post   = esc_url(admin_url('admin-post.php'));
        ?>
        <p><?php printf(esc_html__('Dealers pick from the active parts of the series they select. Repair times under %d minutes are rounded up to %d minutes on the form. A new series appears on the form as soon as it has parts.', 'am-dealer-contact-form'), AM_WC_Database::MIN_REPAIR_MINUTES, AM_WC_Database::MIN_REPAIR_MINUTES); ?></p>

        <div style="display:flex;gap:30px;flex-wrap:wrap;align-items:flex-start;">
            <div class="card" style="max-width:460px;margin:0;">
                <h2><?php echo $edit ? esc_html__('Edit part', 'am-dealer-contact-form') : esc_html__('Add a part', 'am-dealer-contact-form'); ?></h2>
                <form method="post" action="<?php echo $post; ?>">
                    <?php wp_nonce_field('am_wc_save_part'); ?>
                    <input type="hidden" name="action" value="am_wc_save_part" />
                    <input type="hidden" name="id" value="<?php echo $edit ? (int) $edit->id : 0; ?>" />
                    <p><label><?php esc_html_e('Series', 'am-dealer-contact-form'); ?><br><input type="text" name="series" class="regular-text" required value="<?php echo esc_attr($edit ? $edit->series : $filter); ?>" list="am-wc-series-list" /></label></p>
                    <datalist id="am-wc-series-list"><?php foreach ($series_list as $s) { echo '<option value="' . esc_attr($s) . '">'; } ?></datalist>
                    <p><label><?php esc_html_e('Part number', 'am-dealer-contact-form'); ?><br><input type="text" name="part_number" class="regular-text" value="<?php echo esc_attr($edit ? $edit->part_number : ''); ?>" /></label></p>
                    <p><label><?php esc_html_e('Name', 'am-dealer-contact-form'); ?><br><input type="text" name="name" class="regular-text" required value="<?php echo esc_attr($edit ? $edit->name : ''); ?>" /></label></p>
                    <p><label><?php esc_html_e('Standard repair time (minutes)', 'am-dealer-contact-form'); ?><br><input type="number" name="repair_minutes" min="0" step="0.5" required value="<?php echo esc_attr($edit ? (float) $edit->repair_minutes : ''); ?>" /></label></p>
                    <p><label><?php esc_html_e('Dealer price (EUR)', 'am-dealer-contact-form'); ?><br><input type="text" inputmode="decimal" name="price" value="<?php echo esc_attr($edit && $edit->price !== null ? (float) $edit->price : ''); ?>" style="width:120px;" /></label></p>
                    <p><label><input type="checkbox" name="active" value="1" <?php checked(!$edit || $edit->active); ?> /> <?php esc_html_e('Active (shown on the form)', 'am-dealer-contact-form'); ?></label></p>
                    <?php submit_button($edit ? __('Save part', 'am-dealer-contact-form') : __('Add part', 'am-dealer-contact-form'), 'primary', 'submit', false); ?>
                    <?php if ($edit) : ?> <a class="button" href="<?php echo esc_url($this->url(array('tab' => 'parts', 'series' => $edit->series))); ?>"><?php esc_html_e('Cancel', 'am-dealer-contact-form'); ?></a><?php endif; ?>
                </form>
            </div>

            <div class="card" style="max-width:520px;margin:0;">
                <h2><?php esc_html_e('Import from Excel (CSV)', 'am-dealer-contact-form'); ?></h2>
                <p><?php esc_html_e('Save the spreadsheet as CSV with the columns: series, part_number, name, repair_minutes, price. The price column is optional. The first row must be the column names. Comma or semicolon separated both work.', 'am-dealer-contact-form'); ?></p>
                <form method="post" action="<?php echo $post; ?>" enctype="multipart/form-data">
                    <?php wp_nonce_field('am_wc_import_parts'); ?>
                    <input type="hidden" name="action" value="am_wc_import_parts" />
                    <p><input type="file" name="csv" accept=".csv,text/csv" required /></p>
                    <p><label><input type="checkbox" name="replace" value="1" checked /> <?php esc_html_e('Replace the existing parts of each series in the file', 'am-dealer-contact-form'); ?></label></p>
                    <?php submit_button(__('Import', 'am-dealer-contact-form'), 'secondary', 'submit', false); ?>
                </form>
                <p style="margin-top:14px;"><a class="button" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=am_wc_export_parts'), 'am_wc_export_parts')); ?>"><?php esc_html_e('Download all parts as CSV', 'am-dealer-contact-form'); ?></a></p>
                <p class="description"><?php esc_html_e('Tip: download, edit in Excel, save as CSV and import again.', 'am-dealer-contact-form'); ?></p>
            </div>
        </div>

        <h2 style="margin-top:30px;"><?php esc_html_e('Parts', 'am-dealer-contact-form'); ?></h2>
        <?php if (!$series_list) : ?>
            <p><?php esc_html_e('No spare parts yet. Add one or import a CSV.', 'am-dealer-contact-form'); ?></p>
            <?php return; ?>
        <?php endif; ?>
        <p>
            <?php foreach ($series_list as $s) : ?>
                <a class="button <?php echo $s === $filter ? 'button-primary' : ''; ?>" href="<?php echo esc_url($this->url(array('tab' => 'parts', 'series' => $s))); ?>"><?php printf(esc_html__('Series %s', 'am-dealer-contact-form'), esc_html($s)); ?></a>
            <?php endforeach; ?>
        </p>
        <table class="wp-list-table widefat fixed striped">
            <thead><tr>
                <th style="width:150px;"><?php esc_html_e('Part no.', 'am-dealer-contact-form'); ?></th>
                <th><?php esc_html_e('Name', 'am-dealer-contact-form'); ?></th>
                <th style="width:130px;"><?php esc_html_e('Standard time', 'am-dealer-contact-form'); ?></th>
                <th style="width:130px;"><?php esc_html_e('On the form', 'am-dealer-contact-form'); ?></th>
                <th style="width:110px;"><?php esc_html_e('Dealer price', 'am-dealer-contact-form'); ?></th>
                <th style="width:80px;"><?php esc_html_e('Active', 'am-dealer-contact-form'); ?></th>
                <th style="width:130px;"></th>
            </tr></thead>
            <tbody>
            <?php foreach ($parts as $p) : ?>
                <tr>
                    <td><?php echo esc_html($p->part_number); ?></td>
                    <td><?php echo esc_html($p->name); ?></td>
                    <td><?php echo esc_html((float) $p->repair_minutes); ?> min</td>
                    <td><?php echo esc_html(AM_WC_Database::billable_minutes($p->repair_minutes)); ?> min</td>
                    <td><?php echo $p->price !== null ? esc_html(AM_WC_Form_Handler::format_eur($p->price)) : '–'; ?></td>
                    <td><?php echo $p->active ? '✓' : '–'; ?></td>
                    <td>
                        <a class="button button-small" href="<?php echo esc_url($this->url(array('tab' => 'parts', 'series' => $p->series, 'edit' => $p->id))); ?>"><?php esc_html_e('Edit', 'am-dealer-contact-form'); ?></a>
                        <a class="button button-small" onclick="return confirm('<?php echo esc_js(__('Delete this part?', 'am-dealer-contact-form')); ?>');" href="<?php echo esc_url(wp_nonce_url(admin_url('admin-post.php?action=am_wc_delete_part&id=' . $p->id), 'am_wc_delete_part')); ?>"><?php esc_html_e('Delete', 'am-dealer-contact-form'); ?></a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php
    }

    public function save_part() {
        $this->check('am_wc_save_part');
        $data = wp_unslash($_POST);
        $id   = isset($data['id']) ? (int) $data['id'] : 0;
        if (trim($data['series']) === '' || trim($data['name']) === '') {
            wp_safe_redirect($this->url(array('tab' => 'parts', 'am_wc_notice' => __('Series and name are required.', 'am-dealer-contact-form'), 'am_wc_error' => 1)));
            exit;
        }
        if ($id) {
            $existing = AM_WC_Database::get_part($id);
            $data['sort_order'] = $existing ? $existing->sort_order : 0;
        }
        AM_WC_Database::save_part($data, $id);
        wp_safe_redirect($this->url(array('tab' => 'parts', 'series' => sanitize_text_field($data['series']), 'am_wc_notice' => __('Part saved.', 'am-dealer-contact-form'))));
        exit;
    }

    public function delete_part() {
        $this->check('am_wc_delete_part');
        $part = AM_WC_Database::get_part(isset($_GET['id']) ? (int) $_GET['id'] : 0);
        if ($part) {
            AM_WC_Database::delete_part($part->id);
        }
        wp_safe_redirect($this->url(array('tab' => 'parts', 'series' => $part ? $part->series : '', 'am_wc_notice' => __('Part deleted.', 'am-dealer-contact-form'))));
        exit;
    }

    /**
     * Parse a CSV of parts. Returns rows or a WP_Error.
     */
    public static function parse_csv($path) {
        $content = file_get_contents($path);
        if ($content === false || trim($content) === '') {
            return new WP_Error('empty', __('The file is empty.', 'am-dealer-contact-form'));
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content); // UTF-8 BOM from Excel
        if (!mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }
        $lines     = preg_split('/\r\n|\r|\n/', $content);
        $first     = $lines[0];
        $delimiter = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        $header    = array_map(function ($h) {
            return strtolower(trim(str_replace(' ', '_', $h)));
        }, str_getcsv($first, $delimiter));

        $need = array('series', 'name', 'repair_minutes');
        foreach ($need as $col) {
            if (!in_array($col, $header, true)) {
                return new WP_Error('columns', sprintf(__('Column "%s" is missing in the first row.', 'am-dealer-contact-form'), $col));
            }
        }

        $rows = array();
        foreach (array_slice($lines, 1) as $n => $line) {
            if (trim($line) === '') {
                continue;
            }
            $cells = str_getcsv($line, $delimiter);
            $row   = array();
            foreach ($header as $i => $col) {
                $row[$col] = isset($cells[$i]) ? trim($cells[$i]) : '';
            }
            if ($row['name'] === '' || $row['series'] === '') {
                continue;
            }
            $row['repair_minutes'] = (float) str_replace(',', '.', $row['repair_minutes']);
            $row['part_number']    = isset($row['part_number']) ? $row['part_number'] : '';
            $row['price']          = isset($row['price']) ? $row['price'] : '';
            $row['active']         = (isset($row['active']) && $row['active'] === '0') ? 0 : 1;
            $row['sort_order']     = $n;
            $rows[] = $row;
        }
        if (!$rows) {
            return new WP_Error('rows', __('No parts found in the file.', 'am-dealer-contact-form'));
        }
        return $rows;
    }

    public function import_parts() {
        $this->check('am_wc_import_parts');
        if (empty($_FILES['csv']['tmp_name']) || !is_uploaded_file($_FILES['csv']['tmp_name'])) {
            wp_safe_redirect($this->url(array('tab' => 'parts', 'am_wc_notice' => __('Choose a CSV file.', 'am-dealer-contact-form'), 'am_wc_error' => 1)));
            exit;
        }
        $rows = self::parse_csv($_FILES['csv']['tmp_name']);
        if (is_wp_error($rows)) {
            wp_safe_redirect($this->url(array('tab' => 'parts', 'am_wc_notice' => $rows->get_error_message(), 'am_wc_error' => 1)));
            exit;
        }
        if (!empty($_POST['replace'])) {
            foreach (array_unique(wp_list_pluck($rows, 'series')) as $series) {
                AM_WC_Database::delete_series($series);
            }
        }
        foreach ($rows as $row) {
            AM_WC_Database::save_part($row);
        }
        wp_safe_redirect($this->url(array('tab' => 'parts', 'series' => $rows[0]['series'], 'am_wc_notice' => sprintf(__('%d parts imported.', 'am-dealer-contact-form'), count($rows)))));
        exit;
    }

    public function export_parts() {
        $this->check('am_wc_export_parts');
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="storm-spare-parts-' . gmdate('Y-m-d') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, array('series', 'part_number', 'name', 'repair_minutes', 'price', 'active'), ';');
        foreach (AM_WC_Database::get_parts(null, false) as $p) {
            fputcsv($out, array($p->series, $p->part_number, $p->name, str_replace('.', ',', (string) (float) $p->repair_minutes), $p->price !== null ? str_replace('.', ',', (string) (float) $p->price) : '', $p->active), ';');
        }
        fclose($out);
        exit;
    }

    /* ------------------------------------------------------------------
     * Settings
     * ---------------------------------------------------------------- */

    private function render_settings() {
        $page_id = (int) get_option('am_wc_page_id');
        ?>
        <form method="post" action="options.php">
            <?php settings_fields('am_wc_settings'); ?>
            <table class="form-table">
                <tr>
                    <th scope="row"><?php esc_html_e('Claims are sent to', 'am-dealer-contact-form'); ?></th>
                    <td>
                        <input type="email" name="am_wc_recipient_email" class="regular-text" value="<?php echo esc_attr(get_option('am_wc_recipient_email')); ?>" placeholder="<?php echo esc_attr(AM_WC_Form_Handler::get_recipient()); ?>" />
                        <p class="description"><?php esc_html_e('Leave empty to use the same address as defect reports.', 'am-dealer-contact-form'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Robot models', 'am-dealer-contact-form'); ?></th>
                    <td>
                        <textarea name="am_wc_models" rows="7" class="regular-text"><?php echo esc_textarea(implode("\n", AM_WC_Form_Handler::get_models())); ?></textarea>
                        <p class="description"><?php esc_html_e('One model per line, in the order shown on the form.', 'am-dealer-contact-form'); ?></p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><?php esc_html_e('Form page', 'am-dealer-contact-form'); ?></th>
                    <td>
                        <?php if ($page_id && get_post($page_id)) : ?>
                            <a href="<?php echo esc_url(get_permalink($page_id)); ?>" target="_blank"><?php echo esc_html(get_permalink($page_id)); ?></a>
                        <?php else : ?>
                            <?php esc_html_e('Add the shortcode [am_warranty_claim_form] to a page.', 'am-dealer-contact-form'); ?>
                        <?php endif; ?>
                        <p class="description"><?php printf(esc_html__('To show a menu item only to logged-in users, open Appearance → Menus, enable "CSS Classes" under Screen Options, and give the item the class %s.', 'am-dealer-contact-form'), '<code>' . esc_html(AM_WC_Form_Handler::LOGGED_IN_MENU_CLASS) . '</code>'); ?></p>
                    </td>
                </tr>
            </table>
            <?php submit_button(); ?>
        </form>
        <?php
    }
}
