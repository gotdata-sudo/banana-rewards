<?php
/**
 * BANANA_Auth v2
 * Login / Logout / Session
 * รองรับ: เบอร์มี 0 / ไม่มี 0 นำหน้า, Remember Me, สิทธิ์ admin
 */
class BANANA_Auth {

    public static function start_session() {
        if ( session_status() === PHP_SESSION_NONE ) session_start();
    }

    public static function get_current_customer() {
        self::start_session();
        return $_SESSION['banana_customer'] ?? null;
    }

    public static function get_current_admin() {
        self::start_session();
        return $_SESSION['banana_admin'] ?? null;
    }

    public static function is_logged_in()  { return !empty(self::get_current_customer()); }
    public static function is_admin()      { return !empty(self::get_current_admin()); }

    public static function require_login() {
        if (!self::is_logged_in())
            wp_send_json_error(['message' => 'กรุณาเข้าสู่ระบบก่อน', 'redirect' => '/login'], 401);
    }

    public static function require_admin($permission = null) {
        $admin = self::get_current_admin();
        if (!$admin)
            wp_send_json_error(['message' => 'ไม่มีสิทธิ์เข้าถึง'], 403);

        // superadmin ผ่านทุก permission
        if ($admin['is_superadmin']) return;

        if ($permission && empty($admin[$permission]))
            wp_send_json_error(['message' => 'คุณไม่มีสิทธิ์ดำเนินการนี้'], 403);
    }

    // ── normalize เบอร์โทร ──────────────────────────────
    private static function phone_variants(string $input): array {
        $input    = trim($input);
        $variants = [$input];
        if (str_starts_with($input, '0')) {
            $variants[] = substr($input, 1);
        } else {
            $variants[] = '0' . $input;
        }
        return array_unique($variants);
    }

    // ── AJAX: Login ─────────────────────────────────────
    public static function handle_login() {
        check_ajax_referer('banana_nonce', 'nonce');

        $username = sanitize_text_field($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $type     = sanitize_text_field($_POST['type']    ?? 'customer');

        if (!$username || !$password)
            wp_send_json_error(['message' => 'กรุณากรอก Username และ Password']);

        global $wpdb;

        /* ── Admin ── */
        if ($type === 'admin') {
            $admin = $wpdb->get_row($wpdb->prepare(
                "SELECT * FROM {$wpdb->prefix}banana_admins
                 WHERE username = %s AND status = 'active' LIMIT 1",
                $username
            ), ARRAY_A);

            if (!$admin || !password_verify($password, $admin['password']))
                wp_send_json_error(['message' => 'Username หรือ Password ไม่ถูกต้อง']);

            $wpdb->update("{$wpdb->prefix}banana_admins",
                ['last_login_at' => current_time('mysql')], ['id' => $admin['id']]);

            self::start_session();
            unset($admin['password']);
            $_SESSION['banana_admin'] = $admin;
            wp_send_json_success(['redirect' => '/admin-dashboard']);
        }

        /* ── Customer ── */
        $variants     = self::phone_variants($username);
        $placeholders = implode(',', array_fill(0, count($variants), '%s'));

        $customer = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}banana_customers
             WHERE username IN ($placeholders) AND active = 1 LIMIT 1",
            ...$variants
        ), ARRAY_A);

        if (!$customer || !password_verify($password, $customer['password']))
            wp_send_json_error(['message' => 'Username หรือ Password ไม่ถูกต้อง']);

        // อัปเดต last_login
        $wpdb->update("{$wpdb->prefix}banana_customers",
            ['last_login_at' => current_time('mysql')], ['id' => $customer['id']]);

        self::start_session();
        unset($customer['password']);
        $_SESSION['banana_customer'] = $customer;

        $redirect = $customer['is_profile_complete'] ? '/shop' : '/profile?require=1';
        wp_send_json_success([
            'redirect' => $redirect,
            'customer' => [
                'id'     => $customer['id'],
                'name'   => $customer['full_name'],
                'points' => (float) $customer['total_points'],
            ],
        ]);
    }

    // ── AJAX: Logout ─────────────────────────────────────
    public static function handle_logout() {
        self::start_session();
        $is_admin = !empty($_SESSION['banana_admin']);
        unset($_SESSION['banana_customer'], $_SESSION['banana_admin']);
        $redirect = $is_admin ? '/admin' : '/login';
        wp_send_json_success(['redirect' => $redirect]);
    }

    // ── Shortcode: Login Page ─────────────────────────────
    public static function shortcode_login() {
        if (self::is_logged_in()) {
            $c = self::get_current_customer();
            wp_redirect($c['is_profile_complete'] ? '/shop' : '/profile?require=1');
            exit;
        }
        ob_start();
        include BANANA_PATH . 'templates/login.php';
        return ob_get_clean();
    }
}

add_action('init', ['BANANA_Auth', 'start_session'], 1);
