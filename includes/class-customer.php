<?php
/**
 * BANANA_Customer v2
 * โปรไฟล์, ที่อยู่บันทึกไว้ (สูงสุด 5), บังคับกรอก, หมดอายุแต้ม
 */
class BANANA_Customer {

    // ═══════════════════════════════════════════════════
    // PROFILE
    // ═══════════════════════════════════════════════════

    public static function handle_save_profile() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();

        $c  = BANANA_Auth::get_current_customer();
        $id = (int) $c['id'];

        $full_name = sanitize_text_field($_POST['full_name'] ?? '');
        $gender    = sanitize_text_field($_POST['gender']    ?? '');
        $birthday  = sanitize_text_field($_POST['birthday']  ?? '');
        $phone     = sanitize_text_field($_POST['phone']     ?? '');
        $email     = sanitize_email($_POST['email']          ?? '');

        // ── Validation ──────────────────────────────────
        $errors = [];
        if (!$full_name) $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
        if (!in_array($gender, ['male','female','other'])) $errors[] = 'กรุณาเลือกเพศ';
        if (!$birthday) $errors[] = 'กรุณากรอกวันเกิด';
        if ($birthday && !self::valid_date($birthday)) $errors[] = 'วันเกิดไม่ถูกต้อง';
        if (!preg_match('/^[0-9]{9,10}$/', $phone)) $errors[] = 'เบอร์โทรต้องเป็นตัวเลข 9-10 หลัก';
        if (!$email) $errors[] = 'กรุณากรอกอีเมล';
        if ($email && !is_email($email)) $errors[] = 'รูปแบบอีเมลไม่ถูกต้อง';
        if (!empty($errors)) wp_send_json_error(['message' => implode('<br>', $errors)]);

        global $wpdb;
        $old = $wpdb->get_row($wpdb->prepare(
            "SELECT registered_at, is_profile_complete FROM {$wpdb->prefix}banana_customers WHERE id = %d",
            $id
        ), ARRAY_A);

        $data = [
            'full_name'           => $full_name,
            'gender'              => in_array($gender, ['male','female','other']) ? $gender : '',
            'birthday'            => $birthday ?: null,
            'phone'               => $phone,
            'email'               => $email,
            'is_profile_complete' => 1,
        ];
        if (!$old['registered_at']) $data['registered_at'] = current_time('mysql');

        $wpdb->update("{$wpdb->prefix}banana_customers", $data, ['id' => $id]);

        // refresh session
        $_SESSION['banana_customer'] = array_merge($c, $data);

        wp_send_json_success(['message' => 'บันทึกข้อมูลสำเร็จ', 'redirect' => '/shop']);
    }

    private static function valid_date(string $d): bool {
        $dt = DateTime::createFromFormat('Y-m-d', $d);
        return $dt && $dt->format('Y-m-d') === $d;
    }

    // ═══════════════════════════════════════════════════
    // SAVED ADDRESSES — ที่อยู่บันทึกไว้ (สูงสุด 5)
    // ═══════════════════════════════════════════════════

    /** ดึงที่อยู่ทั้งหมดของลูกค้า */
    public static function handle_get_addresses() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();
        $c = BANANA_Auth::get_current_customer();
        wp_send_json_success(['addresses' => self::get_addresses($c['id'])]);
    }

    public static function get_addresses(int $customer_id): array {
        global $wpdb;
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}banana_customer_addresses
             WHERE customer_id = %d ORDER BY is_default DESC, id ASC",
            $customer_id
        ), ARRAY_A) ?: [];
    }

    /** เพิ่มที่อยู่ใหม่ */
    public static function handle_add_address() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();
        $c = BANANA_Auth::get_current_customer();

        global $wpdb;
        $count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}banana_customer_addresses WHERE customer_id = %d",
            $c['id']
        ));
        if ($count >= 5)
            wp_send_json_error(['message' => 'บันทึกได้สูงสุด 5 ที่อยู่']);

        $data = self::sanitize_address_post();
        $data['customer_id'] = $c['id'];

        // ถ้าเป็นที่อยู่แรก → set default อัตโนมัติ
        if ($count === 0) $data['is_default'] = 1;

        // ถ้าเลือก set เป็น default → clear default เดิมก่อน
        if (!empty($data['is_default'])) self::clear_default($c['id']);

        $wpdb->insert("{$wpdb->prefix}banana_customer_addresses", $data);
        wp_send_json_success([
            'message'   => 'เพิ่มที่อยู่สำเร็จ',
            'addresses' => self::get_addresses($c['id']),
        ]);
    }

    /** แก้ไขที่อยู่ */
    public static function handle_update_address() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();
        $c          = BANANA_Auth::get_current_customer();
        $address_id = (int) ($_POST['address_id'] ?? 0);

        global $wpdb;
        $addr = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}banana_customer_addresses WHERE id = %d AND customer_id = %d",
            $address_id, $c['id']
        ), ARRAY_A);
        if (!$addr) wp_send_json_error(['message' => 'ไม่พบที่อยู่']);

        $data = self::sanitize_address_post();
        if (!empty($data['is_default'])) self::clear_default($c['id']);

        $wpdb->update("{$wpdb->prefix}banana_customer_addresses", $data, ['id' => $address_id]);
        wp_send_json_success([
            'message'   => 'แก้ไขที่อยู่สำเร็จ',
            'addresses' => self::get_addresses($c['id']),
        ]);
    }

    /** ลบที่อยู่ */
    public static function handle_delete_address() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();
        $c          = BANANA_Auth::get_current_customer();
        $address_id = (int) ($_POST['address_id'] ?? 0);

        global $wpdb;
        $wpdb->delete("{$wpdb->prefix}banana_customer_addresses",
            ['id' => $address_id, 'customer_id' => $c['id']]);

        // ถ้าไม่มี default เหลือ → set อันแรกที่เหลือเป็น default
        $has_default = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}banana_customer_addresses
             WHERE customer_id = %d AND is_default = 1 LIMIT 1",
            $c['id']
        ));
        if (!$has_default) {
            $first = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$wpdb->prefix}banana_customer_addresses
                 WHERE customer_id = %d ORDER BY id ASC LIMIT 1",
                $c['id']
            ));
            if ($first)
                $wpdb->update("{$wpdb->prefix}banana_customer_addresses",
                    ['is_default' => 1], ['id' => $first]);
        }

        wp_send_json_success([
            'message'   => 'ลบที่อยู่สำเร็จ',
            'addresses' => self::get_addresses($c['id']),
        ]);
    }

    /** เซ็ต default */
    public static function handle_set_default_address() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();
        $c          = BANANA_Auth::get_current_customer();
        $address_id = (int) ($_POST['address_id'] ?? 0);

        global $wpdb;
        // ตรวจว่าเป็นของลูกค้านี้
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}banana_customer_addresses
             WHERE id = %d AND customer_id = %d",
            $address_id, $c['id']
        ));
        if (!$exists) wp_send_json_error(['message' => 'ไม่พบที่อยู่']);

        self::clear_default($c['id']);
        $wpdb->update("{$wpdb->prefix}banana_customer_addresses",
            ['is_default' => 1], ['id' => $address_id]);

        wp_send_json_success([
            'message'   => 'ตั้งที่อยู่หลักสำเร็จ',
            'addresses' => self::get_addresses($c['id']),
        ]);
    }

    private static function clear_default(int $customer_id) {
        global $wpdb;
        $wpdb->update("{$wpdb->prefix}banana_customer_addresses",
            ['is_default' => 0], ['customer_id' => $customer_id]);
    }

    private static function sanitize_address_post(): array {
        return [
            'label'           => sanitize_text_field($_POST['label']          ?? ''),
            'recipient_name'  => sanitize_text_field($_POST['recipient_name'] ?? ''),
            'recipient_phone' => sanitize_text_field($_POST['recipient_phone'] ?? ''),
            'address_detail'  => sanitize_textarea_field($_POST['address_detail'] ?? ''),
            'subdistrict'     => sanitize_text_field($_POST['subdistrict']    ?? ''),
            'district'        => sanitize_text_field($_POST['district']       ?? ''),
            'province'        => sanitize_text_field($_POST['province']       ?? ''),
            'zipcode'         => sanitize_text_field($_POST['zipcode']        ?? ''),
            'is_default'      => !empty($_POST['is_default']) ? 1 : 0,
        ];
    }

    // ═══════════════════════════════════════════════════
    // SHORTCODES
    // ═══════════════════════════════════════════════════

    public static function shortcode_profile() {
        BANANA_Auth::start_session();
        if (!BANANA_Auth::is_logged_in()) { wp_redirect('/login'); exit; }

        global $wpdb;
        $customer  = BANANA_Auth::get_current_customer();
        $addresses = self::get_addresses($customer['id']);
        $require      = isset($_GET['require'])      && $_GET['require']      == '1';
        $require_addr = isset($_GET['require_addr']) && $_GET['require_addr'] == '1';

        ob_start();
        include BANANA_PATH . 'templates/profile.php';
        return ob_get_clean();
    }

    // ═══════════════════════════════════════════════════
    // HELPERS
    // ═══════════════════════════════════════════════════

    public static function get_fresh($id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare(
            "SELECT id, username, full_name, gender, birthday, phone, email,
                    total_points, points_expire_at, max_updated_date_point,
                    notify_date, is_profile_complete, active,
                    registered_at, last_login_at
             FROM {$wpdb->prefix}banana_customers WHERE id = %d",
            $id
        ), ARRAY_A);
    }
    // ── AJAX: Point History ───────────────────────────────
    public static function handle_get_point_history() {
        BANANA_Auth::start_session();
        $customer = BANANA_Auth::get_current_customer();
        if (!$customer) { wp_send_json_error(['message' => 'กรุณาเข้าสู่ระบบ']); }
        global $wpdb;
        $logs = $wpdb->get_results($wpdb->prepare(
            "SELECT type, points, balance_after, note, created_at
             FROM {$wpdb->prefix}banana_point_logs
             WHERE customer_id = %d
             ORDER BY created_at DESC LIMIT 50",
            $customer['id']
        ), ARRAY_A);
        wp_send_json_success(['logs' => $logs]);
    }


    // ── AJAX: Thailand Address Data ──────────────────────
    public static function handle_address_data() {
        check_ajax_referer('banana_nonce', 'nonce');
        $keyword = sanitize_text_field($_POST['keyword'] ?? '');
        if (strlen($keyword) < 2) { wp_send_json_success(['results' => []]); return; }

        $json_path = BANANA_PATH . 'assets/data/thailand-address.json';
        if (!file_exists($json_path)) { wp_send_json_error(['message' => 'ไม่พบไฟล์ข้อมูล']); return; }

        // อ่านแค่ที่ตรง keyword (stream อย่าง load ทั้งหมด)
        $data    = json_decode(file_get_contents($json_path), true) ?: [];
        $kw      = mb_strtolower($keyword);
        $results = [];
        foreach ($data as $row) {
            if (mb_strpos(mb_strtolower($row['subdistrict']), $kw) === 0) {
                $results[] = $row;
                if (count($results) >= 8) break;
            }
        }
        wp_send_json_success(['results' => $results]);
    }

}
