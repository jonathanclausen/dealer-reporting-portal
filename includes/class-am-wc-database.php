<?php
/**
 * Database layer for STORM warranty claims and the spare part list.
 */

if (!defined('ABSPATH')) {
    exit;
}

class AM_WC_Database {

    /** Repair time below this many minutes is rounded up to it. */
    const MIN_REPAIR_MINUTES = 6;

    /** Claim numbers are shown as WC-00001, WC-00002, ... */
    const CLAIM_PREFIX = 'WC-';

    public static function claims_table() {
        global $wpdb;
        return $wpdb->prefix . 'am_wc_claims';
    }

    public static function parts_table() {
        global $wpdb;
        return $wpdb->prefix . 'am_wc_parts';
    }

    /**
     * Create or upgrade both tables (dbDelta is idempotent).
     */
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $claims = self::claims_table();
        $parts  = self::parts_table();

        $sql_claims = "CREATE TABLE $claims (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            user_id bigint(20) UNSIGNED NOT NULL DEFAULT 0,
            company_name varchar(255) NOT NULL,
            contact_name varchar(255) NOT NULL,
            contact_email varchar(255) NOT NULL,
            claim_date date NOT NULL,
            serial_number varchar(255) NOT NULL,
            model varchar(100) NOT NULL,
            series varchar(50) NOT NULL,
            support_case varchar(100) NOT NULL DEFAULT '',
            parts longtext NOT NULL,
            total_minutes int(11) NOT NULL DEFAULT 0,
            notes text,
            status varchar(20) NOT NULL DEFAULT 'new',
            submitted_at datetime NOT NULL,
            PRIMARY KEY  (id),
            KEY user_id (user_id)
        ) $charset_collate;";

        $sql_parts = "CREATE TABLE $parts (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            series varchar(50) NOT NULL,
            part_number varchar(100) NOT NULL DEFAULT '',
            name varchar(255) NOT NULL,
            repair_minutes decimal(8,2) NOT NULL DEFAULT 0,
            price decimal(10,2) DEFAULT NULL,
            active tinyint(1) NOT NULL DEFAULT 1,
            sort_order int(11) NOT NULL DEFAULT 0,
            PRIMARY KEY  (id),
            KEY series (series)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql_claims);
        dbDelta($sql_parts);
    }

    /* ------------------------------------------------------------------
     * Spare parts
     * ---------------------------------------------------------------- */

    /**
     * Standard repair time as charged: whole minutes, at least MIN_REPAIR_MINUTES.
     */
    public static function billable_minutes($minutes) {
        return max(self::MIN_REPAIR_MINUTES, (int) ceil((float) $minutes));
    }

    /**
     * Series that have at least one active part, newest first.
     */
    public static function get_series() {
        global $wpdb;
        $table = self::parts_table();
        $series = $wpdb->get_col("SELECT DISTINCT series FROM $table WHERE active = 1");
        rsort($series, SORT_NATURAL);
        return $series;
    }

    public static function get_parts($series = null, $active_only = true) {
        global $wpdb;
        $table = self::parts_table();
        $where = array();
        $args  = array();
        if ($series !== null) {
            $where[] = 'series = %s';
            $args[]  = $series;
        }
        if ($active_only) {
            $where[] = 'active = 1';
        }
        $sql = "SELECT * FROM $table" . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY series DESC, sort_order ASC, name ASC';
        return $args ? $wpdb->get_results($wpdb->prepare($sql, $args)) : $wpdb->get_results($sql);
    }

    public static function get_part($id) {
        global $wpdb;
        $table = self::parts_table();
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));
    }

    /**
     * Parts grouped by series, in the shape the front-end script uses.
     */
    public static function get_parts_for_frontend() {
        $out = array();
        foreach (self::get_parts() as $part) {
            $out[$part->series][] = array(
                'id'      => (int) $part->id,
                'number'  => $part->part_number,
                'name'    => $part->name,
                'minutes' => self::billable_minutes($part->repair_minutes),
                'raw'     => (float) $part->repair_minutes,
            );
        }
        return $out;
    }

    public static function save_part($data, $id = 0) {
        global $wpdb;
        $row = array(
            'series'         => sanitize_text_field($data['series']),
            'part_number'    => sanitize_text_field($data['part_number']),
            'name'           => sanitize_text_field($data['name']),
            'repair_minutes' => max(0, (float) str_replace(',', '.', $data['repair_minutes'])),
            'price'          => self::parse_price(isset($data['price']) ? $data['price'] : ''),
            'active'         => empty($data['active']) ? 0 : 1,
            'sort_order'     => isset($data['sort_order']) ? (int) $data['sort_order'] : 0,
        );
        $formats = array('%s', '%s', '%s', '%f', '%f', '%d', '%d');
        if ($id) {
            return $wpdb->update(self::parts_table(), $row, array('id' => $id), $formats, array('%d'));
        }
        $wpdb->insert(self::parts_table(), $row, $formats);
        return $wpdb->insert_id;
    }

    /** Dealer price in EUR, or null when empty. Accepts "12,50" and "12.50". */
    public static function parse_price($value) {
        $value = trim(str_replace(array(' ', ','), array('', '.'), (string) $value));
        return ($value === '' || !is_numeric($value)) ? null : round(max(0, (float) $value), 2);
    }

    public static function delete_part($id) {
        global $wpdb;
        return $wpdb->delete(self::parts_table(), array('id' => (int) $id), array('%d'));
    }

    public static function delete_series($series) {
        global $wpdb;
        return $wpdb->delete(self::parts_table(), array('series' => $series), array('%s'));
    }

    /* ------------------------------------------------------------------
     * Claims
     * ---------------------------------------------------------------- */

    public static function insert_claim($data) {
        global $wpdb;
        $ok = $wpdb->insert(
            self::claims_table(),
            array(
                'user_id'       => (int) $data['user_id'],
                'company_name'  => $data['company_name'],
                'contact_name'  => $data['contact_name'],
                'contact_email' => $data['contact_email'],
                'claim_date'    => $data['claim_date'],
                'serial_number' => $data['serial_number'],
                'model'         => $data['model'],
                'series'        => $data['series'],
                'support_case'  => $data['support_case'],
                'parts'         => wp_json_encode($data['parts']),
                'total_minutes' => (int) $data['total_minutes'],
                'notes'         => $data['notes'],
                'status'        => 'new',
                'submitted_at'  => current_time('mysql'),
            ),
            array('%d', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%s', '%d', '%s', '%s', '%s')
        );
        if ($ok === false) {
            return new WP_Error('db_insert_error', $wpdb->last_error);
        }
        return (int) $wpdb->insert_id;
    }

    public static function get_claim($id) {
        global $wpdb;
        $table = self::claims_table();
        $claim = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id = %d", $id));
        if ($claim) {
            $claim->parts = json_decode($claim->parts, true) ?: array();
        }
        return $claim;
    }

    public static function get_claims($limit = 100, $offset = 0) {
        global $wpdb;
        $table = self::claims_table();
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table ORDER BY submitted_at DESC LIMIT %d OFFSET %d",
            $limit,
            $offset
        ));
    }

    public static function count_claims() {
        global $wpdb;
        $table = self::claims_table();
        return (int) $wpdb->get_var("SELECT COUNT(*) FROM $table");
    }

    public static function set_status($id, $status) {
        global $wpdb;
        return $wpdb->update(self::claims_table(), array('status' => $status), array('id' => (int) $id), array('%s'), array('%d'));
    }

    public static function claim_number($id) {
        return self::CLAIM_PREFIX . str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }
}
