<?php
/**
 * BANANA_Admin v2
 * Dashboard, จัดการ Order, เติมพ้อย, รีเซ็ตรหัส, Logs, Export
 */
class BANANA_Admin {

    // ═══════════════════════════════════════════════════
    // DASHBOARD STATS
    // ═══════════════════════════════════════════════════
    public static function handle_get_stats() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();

        $date_from = sanitize_text_field($_POST['date_from'] ?? date('Y-m-01'));
        $date_to   = sanitize_text_field($_POST['date_to']   ?? date('Y-m-d'));
        $df        = $date_from . ' 00:00:00';
        $dt        = $date_to   . ' 23:59:59';

        global $wpdb;
        $c  = $wpdb->prefix . 'banana_customers';
        $o  = $wpdb->prefix . 'banana_orders';
        $pl = $wpdb->prefix . 'banana_point_logs';

        // ── 9 KPI Cards ───────────────────────────────
        $stats = [
            // 1. จำนวนลูกค้าทั้งหมด
            'total_customers'       => (int) $wpdb->get_var("SELECT COUNT(*) FROM $c WHERE active = 1"),

            // 2. คะแนนคงเหลือรวม
            'total_points_balance'  => (float) $wpdb->get_var("SELECT COALESCE(SUM(total_points),0) FROM $c WHERE active = 1"),

            // 3. จำนวนออเดอร์ (ช่วงวัน)
            'total_orders'          => (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM $o WHERE redeemed_at BETWEEN %s AND %s AND status != 'cancelled'", $df, $dt)),

            // 4. จำนวนคนที่ได้รับคะแนน (ช่วงวัน)
            'customers_earned'      => (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT customer_id) FROM $pl WHERE type = 'earn' AND created_at BETWEEN %s AND %s", $df, $dt)),

            // 5. คะแนนที่แจกไปรวม (ช่วงวัน)
            'points_earned'         => (float) $wpdb->get_var($wpdb->prepare(
                "SELECT COALESCE(SUM(points),0) FROM $pl WHERE type IN('earn','adjust') AND points > 0 AND created_at BETWEEN %s AND %s", $df, $dt)),

            // 6. คะแนนที่ใช้รวม (ช่วงวัน)
            'points_used'           => (float) $wpdb->get_var($wpdb->prepare(
                "SELECT COALESCE(SUM(ABS(points)),0) FROM $pl WHERE type = 'redeem' AND created_at BETWEEN %s AND %s", $df, $dt)),

            // 7. จำนวนลูกค้าที่แลก (ช่วงวัน)
            'customers_redeemed'    => (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT customer_id) FROM $o WHERE redeemed_at BETWEEN %s AND %s AND status != 'cancelled'", $df, $dt)),

            // 8. ยอดคะแนนที่หมดอายุ (ช่วงวัน)
            'points_expired'        => (float) $wpdb->get_var($wpdb->prepare(
                "SELECT COALESCE(SUM(ABS(points)),0) FROM $pl WHERE type = 'expire' AND created_at BETWEEN %s AND %s", $df, $dt)),

            // 9. จำนวนลูกค้าที่คะแนนหมดอายุ (ช่วงวัน)
            'customers_expired'     => (int) $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(DISTINCT customer_id) FROM $pl WHERE type = 'expire' AND created_at BETWEEN %s AND %s", $df, $dt)),
        ];

        // ── กราฟ 1: สัดส่วนสถานะออเดอร์ ─────────────
        $status_chart = $wpdb->get_results($wpdb->prepare(
            "SELECT status, COUNT(*) AS count FROM $o
             WHERE redeemed_at BETWEEN %s AND %s GROUP BY status",
            $df, $dt
        ), ARRAY_A);

        // ── กราฟ 2: แนวโน้มออเดอร์รายวัน ────────────
        $order_trend = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(redeemed_at) AS day, COUNT(*) AS count
             FROM $o WHERE redeemed_at BETWEEN %s AND %s AND status != 'cancelled'
             GROUP BY DATE(redeemed_at) ORDER BY day ASC",
            $df, $dt
        ), ARRAY_A);

        // ── กราฟ 3: รับพ้อย vs แลกของ (รายวัน) ─────
        $earn_vs_redeem = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE(created_at) AS day,
                    SUM(CASE WHEN type='earn' THEN 1 ELSE 0 END) AS earned,
                    SUM(CASE WHEN type='redeem' THEN 1 ELSE 0 END) AS redeemed
             FROM $pl WHERE created_at BETWEEN %s AND %s
             GROUP BY DATE(created_at) ORDER BY day ASC",
            $df, $dt
        ), ARRAY_A);

        // ── กราฟ 4: พ้อยรายเดือน แจก vs ใช้ ────────
        $points_monthly = $wpdb->get_results($wpdb->prepare(
            "SELECT DATE_FORMAT(created_at,'%Y-%m') AS month,
                    SUM(CASE WHEN type IN('earn','adjust') AND points > 0 THEN points ELSE 0 END) AS given,
                    SUM(CASE WHEN type='redeem' THEN ABS(points) ELSE 0 END) AS used
             FROM $pl WHERE created_at BETWEEN %s AND %s
             GROUP BY DATE_FORMAT(created_at,'%Y-%m') ORDER BY month ASC",
            $df, $dt
        ), ARRAY_A);

        // ── ตาราง 1: 20 อันดับพ้อยสูงสุด ─────────────
        $top_balance = $wpdb->get_results(
            "SELECT username, full_name, total_points, last_login_at
             FROM $c WHERE active = 1
             ORDER BY total_points DESC LIMIT 20",
            ARRAY_A
        );

        // ── ตาราง 2: 20 อันดับใช้คะแนนสูงสุด ─────────
        $top_redeemers = $wpdb->get_results($wpdb->prepare(
            "SELECT c.username, c.full_name,
                    SUM(ABS(pl.points)) AS total_used,
                    COUNT(pl.id)        AS redeem_count
             FROM $pl pl
             JOIN $c c ON pl.customer_id = c.id
             WHERE pl.type = 'redeem' AND pl.created_at BETWEEN %s AND %s
             GROUP BY pl.customer_id ORDER BY total_used DESC LIMIT 20",
            $df, $dt
        ), ARRAY_A);

        // ── ตาราง 3: สินค้าที่แลกมากที่สุด ──────────
        $top_products = $wpdb->get_results($wpdb->prepare(
            "SELECT item_name, category, COUNT(*) AS redeem_count,
                    SUM(points_used) AS total_points_used
             FROM $o
             WHERE redeemed_at BETWEEN %s AND %s AND status != 'cancelled'
             GROUP BY item_name, category
             ORDER BY redeem_count DESC LIMIT 20",
            $df, $dt
        ), ARRAY_A);

        wp_send_json_success(compact(
            'stats','status_chart','order_trend',
            'earn_vs_redeem','points_monthly',
            'top_balance','top_redeemers','top_products'
        ));
    }

    // ═══════════════════════════════════════════════════
    // ORDERS — ดึง (Auto-poll)
    // ═══════════════════════════════════════════════════
    public static function handle_get_orders() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();

        $status    = sanitize_text_field($_POST['status']    ?? '');
        $search    = sanitize_text_field($_POST['search']    ?? '');
        $date_from = sanitize_text_field($_POST['date_from'] ?? '');
        $date_to   = sanitize_text_field($_POST['date_to']   ?? '');
        $page      = max(1, (int) ($_POST['page']            ?? 1));
        $per_page  = 30;

        global $wpdb;
        $where  = ['1=1'];
        $params = [];

        if ($status) { $where[] = 'o.status = %s'; $params[] = $status; }
        if ($date_from) { $where[] = 'o.redeemed_at >= %s'; $params[] = $date_from . ' 00:00:00'; }
        if ($date_to)   { $where[] = 'o.redeemed_at <= %s'; $params[] = $date_to   . ' 23:59:59'; }
        if ($search) {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where[]  = '(c.username LIKE %s OR c.full_name LIKE %s OR o.order_number LIKE %s OR o.item_name LIKE %s)';
            $params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
        }

        $w   = implode(' AND ', $where);
        $new = (int) $wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->prefix}banana_orders WHERE status = 'pending'");
        $tot = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}banana_orders o
             JOIN {$wpdb->prefix}banana_customers c ON o.customer_id = c.id WHERE $w", ...$params));

        $offset = ($page - 1) * $per_page;
        $orders = $wpdb->get_results($wpdb->prepare(
            "SELECT o.*, c.full_name, c.phone
             FROM {$wpdb->prefix}banana_orders o
             JOIN {$wpdb->prefix}banana_customers c ON o.customer_id = c.id
             WHERE $w ORDER BY o.redeemed_at DESC LIMIT %d OFFSET %d",
            ...array_merge($params, [$per_page, $offset])
        ), ARRAY_A);

        wp_send_json_success([
            'orders'    => $orders,
            'new_count' => $new,
            'total'     => $tot,
            'pages'     => (int) ceil($tot / $per_page),
        ]);
    }

    // ═══════════════════════════════════════════════════
    // ORDERS — อัปเดต
    // ═══════════════════════════════════════════════════
    public static function handle_update_order() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin('can_manage_orders');

        $admin    = BANANA_Auth::get_current_admin();
        $order_id = (int) ($_POST['order_id'] ?? 0);

        global $wpdb;
        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}banana_orders WHERE id = %d LIMIT 1", $order_id), ARRAY_A);
        if (!$order) wp_send_json_error(['message' => 'ไม่พบออเดอร์']);

        $allowed = ['pending','packing','shipped','cancelled'];
        $status  = sanitize_text_field($_POST['status']          ?? '');
        $track   = sanitize_text_field($_POST['tracking_no']     ?? '');
        $link    = esc_url_raw($_POST['tracking_link']           ?? '');
        $note    = sanitize_textarea_field($_POST['admin_note']  ?? '');

        if ($status && !in_array($status, $allowed))
            wp_send_json_error(['message' => 'สถานะไม่ถูกต้อง']);

        $data = [];
        $logs = [];

        if ($status && $status !== $order['status']) {
            $data['status'] = $status;
            $logs[] = ['field_changed'=>'status','old_value'=>$order['status'],'new_value'=>$status];
        }
        if ($track !== '' && $track !== $order['tracking_no']) {
            $data['tracking_no'] = $track;
            $logs[] = ['field_changed'=>'tracking_no','old_value'=>$order['tracking_no'],'new_value'=>$track];
        }
        if ($link !== '' && $link !== $order['tracking_link']) {
            $data['tracking_link'] = $link;
            $logs[] = ['field_changed'=>'tracking_link','old_value'=>$order['tracking_link'],'new_value'=>$link];
        }
        if ($note !== '' && $note !== $order['admin_note']) {
            $data['admin_note'] = $note;
            $logs[] = ['field_changed'=>'admin_note','old_value'=>$order['admin_note'],'new_value'=>$note];
        }

        if ($data) {
            $wpdb->update("{$wpdb->prefix}banana_orders", $data, ['id' => $order_id]);

            // ── คืนแต้มเมื่อยกเลิก order ──────────────────
            if (isset($data['status']) && $data['status'] === 'cancelled'
                && $order['status'] !== 'cancelled'
            ) {
                $customer = $wpdb->get_row($wpdb->prepare(
                    "SELECT id, username, total_points FROM {$wpdb->prefix}banana_customers WHERE id = %d LIMIT 1",
                    $order['customer_id']
                ), ARRAY_A);

                if ($customer) {
                    $refund      = (float) $order['points_used'];
                    $new_balance = $customer['total_points'] + $refund;
                    $new_expire  = date('Y-m-d', strtotime('+3 months'));

                    $wpdb->update("{$wpdb->prefix}banana_customers", [
                        'total_points'      => $new_balance,
                        'points_expire_at'  => $new_expire,
                        'notify_date'       => date('Y-m-d', strtotime('+2 months')),
                    ], ['id' => $customer['id']]);

                    $wpdb->insert("{$wpdb->prefix}banana_point_logs", [
                        'customer_id'   => $customer['id'],
                        'username'      => $customer['username'],
                        'type'          => 'adjust',
                        'points'        => $refund,
                        'balance_after' => $new_balance,
                        'expire_date'   => $new_expire,
                        'reference_id'  => $order_id,
                        'note'          => 'คืนแต้มจากการยกเลิกออเดอร์ ' . $order['order_number'],
                        'created_by'    => $admin['username'],
                    ]);

                    // คืน stock สินค้า
                    if ($order['product_id']) {
                        $wpdb->query($wpdb->prepare(
                            "UPDATE {$wpdb->prefix}banana_products
                             SET stock = stock + %d
                             WHERE id = %d",
                            (int) $order['quantity'],
                            (int) $order['product_id']
                        ));
                        // คืน flash_redeemed ถ้าเป็น flash sale
                        if ($order['is_flash_sale']) {
                            $wpdb->query($wpdb->prepare(
                                "UPDATE {$wpdb->prefix}banana_products
                                 SET flash_redeemed = GREATEST(0, flash_redeemed - %d)
                                 WHERE id = %d",
                                (int) $order['quantity'],
                                (int) $order['product_id']
                            ));
                        }
                    }

                    $logs[] = [
                        'field_changed' => 'refund_points',
                        'old_value'     => $customer['total_points'],
                        'new_value'     => $new_balance,
                        'note'          => "คืนแต้ม {$refund} แต้ม",
                    ];
                }
            }

            foreach ($logs as $l) {
                $wpdb->insert("{$wpdb->prefix}banana_log_admin", array_merge([
                    'admin_id'           => $admin['id'],
                    'admin_username'     => $admin['username'],
                    'customer_id'        => $order['customer_id'],
                    'customer_username'  => $order['username'],
                    'order_id'           => $order_id,
                    'order_number'       => $order['order_number'],
                    'action'             => 'update_order',
                ], $l));
            }
        }

        $msg = 'อัปเดตออเดอร์สำเร็จ';
        if (isset($data['status']) && $data['status'] === 'cancelled' && $order['status'] !== 'cancelled') {
            $msg .= ' — คืนแต้ม ' . number_format((float)$order['points_used'], 0) . ' แต้มแล้ว';
        }
        wp_send_json_success(['message' => $msg]);
    }

    // ═══════════════════════════════════════════════════
    // POINTS — เติม/ลด
    // ═══════════════════════════════════════════════════
    public static function handle_add_points() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin('can_add_points');

        $admin    = BANANA_Auth::get_current_admin();
        $username = sanitize_text_field($_POST['username']    ?? '');
        $points   = (float) ($_POST['points']                 ?? 0);
        $note     = sanitize_text_field($_POST['note']        ?? '');

        if (!$username || $points == 0)
            wp_send_json_error(['message' => 'กรุณากรอก Username และจำนวนแต้ม']);

        // ตรวจสิทธิ์หักแต้ม
        if ($points < 0 && empty($admin['is_superadmin']) && empty($admin['perm_points_deduct']))
            wp_send_json_error(['message' => 'คุณไม่มีสิทธิ์หักแต้ม']);

        global $wpdb;
        $customer = $wpdb->get_row($wpdb->prepare(
            "SELECT id, username, full_name, total_points
             FROM {$wpdb->prefix}banana_customers WHERE username = %s LIMIT 1", $username), ARRAY_A);
        if (!$customer) wp_send_json_error(['message' => "ไม่พบลูกค้า: $username"]);

        $new_balance = $customer['total_points'] + $points;
        if ($new_balance < 0) wp_send_json_error(['message' => 'แต้มติดลบไม่ได้']);

        $new_expire  = date('Y-m-d', strtotime('+3 months'));
        $notify_date = date('Y-m-d', strtotime('+2 months'));

        $wpdb->update("{$wpdb->prefix}banana_customers", [
            'total_points'           => $new_balance,
            'points_expire_at'       => $new_expire,
            'max_updated_date_point' => date('Y-m-d'),
            'notify_date'            => $notify_date,
        ], ['id' => $customer['id']]);

        $wpdb->insert("{$wpdb->prefix}banana_point_logs", [
            'customer_id'  => $customer['id'],
            'username'     => $customer['username'],
            'type'         => $points > 0 ? 'earn' : 'adjust',
            'points'       => $points,
            'balance_after'=> $new_balance,
            'expire_date'  => $new_expire,
            'note'         => $note ?: ($points > 0 ? 'เติมแต้มโดยแอดมิน' : 'หักแต้มโดยแอดมิน'),
            'created_by'   => $admin['username'],
        ]);

        // Log Admin
        $wpdb->insert("{$wpdb->prefix}banana_log_admin", [
            'admin_id'          => $admin['id'],
            'admin_username'    => $admin['username'],
            'customer_id'       => $customer['id'],
            'customer_username' => $customer['username'],
            'action'            => 'add_points',
            'field_changed'     => 'total_points',
            'old_value'         => $customer['total_points'],
            'new_value'         => $new_balance,
            'note'              => $note,
        ]);

        wp_send_json_success([
            'message'     => sprintf('%s → %s แต้ม (%+.0f)', $customer['full_name'], number_format($new_balance), $points),
            'new_balance' => $new_balance,
        ]);
    }

    // ═══════════════════════════════════════════════════
    // PASSWORD — รีเซ็ต
    // ═══════════════════════════════════════════════════
    public static function handle_reset_password() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();

        $admin       = BANANA_Auth::get_current_admin();
        $username    = sanitize_text_field($_POST['username']     ?? '');
        $new_pass    = $_POST['new_password']                     ?? '';
        $note        = sanitize_text_field($_POST['note']         ?? '');

        if (!$username || strlen($new_pass) < 6)
            wp_send_json_error(['message' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร']);

        global $wpdb;
        $customer = $wpdb->get_row($wpdb->prepare(
            "SELECT id, username FROM {$wpdb->prefix}banana_customers WHERE username = %s LIMIT 1", $username), ARRAY_A);
        if (!$customer) wp_send_json_error(['message' => "ไม่พบลูกค้า: $username"]);

        $wpdb->update("{$wpdb->prefix}banana_customers",
            ['password' => password_hash($new_pass, PASSWORD_DEFAULT)],
            ['id' => $customer['id']]);

        $wpdb->insert("{$wpdb->prefix}banana_log_password", [
            'admin_id'           => $admin['id'],
            'admin_username'     => $admin['username'],
            'customer_id'        => $customer['id'],
            'customer_username'  => $customer['username'],
            'note'               => $note,
        ]);

        wp_send_json_success(['message' => "รีเซ็ตรหัสผ่านสำเร็จ: $username"]);
    }

    // ═══════════════════════════════════════════════════
    // EXPORT: รายชื่อลูกค้าแต้มใกล้หมด → Excel (CSV)
    // ═══════════════════════════════════════════════════
    public static function handle_export_expiring() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();

        $from = sanitize_text_field($_POST['expire_from'] ?? date('Y-m-d'));
        $to   = sanitize_text_field($_POST['expire_to']   ?? date('Y-m-d', strtotime('+30 days')));

        global $wpdb;
        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT username, full_name, phone, email, total_points,
                    points_expire_at, notify_date, last_login_at
             FROM {$wpdb->prefix}banana_customers
             WHERE active = 1
               AND points_expire_at BETWEEN %s AND %s
             ORDER BY points_expire_at ASC",
            $from, $to
        ), ARRAY_A);

        // ส่งกลับเป็น JSON → ฝั่ง JS แปลงเป็น CSV/Excel
        wp_send_json_success([
            'rows'  => $rows,
            'count' => count($rows),
        ]);
    }

    // ═══════════════════════════════════════════════════
    // SHORTCODE: Admin Dashboard
    // ═══════════════════════════════════════════════════
    public static function shortcode_admin() {
        BANANA_Auth::start_session();
        if (!BANANA_Auth::is_admin()) {
            ob_start(); ?>
            <div style="max-width:400px;margin:60px auto;padding:0 16px;">
                <div style="background:#fff;border:1px solid #e5e7eb;border-radius:12px;padding:32px 28px;box-shadow:0 1px 4px rgba(0,0,0,.06);">
                    <h2 style="text-align:center;font-size:20px;font-weight:700;margin-bottom:24px;color:#1f2937;">⚙️ Admin Login</h2>
                    <div id="adm-alert" style="display:none;padding:10px 14px;border-radius:8px;font-size:14px;margin-bottom:14px;background:#fef2f2;color:#991b1b;border:1px solid #fca5a5;"></div>
                    <div style="margin-bottom:14px;">
                        <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:5px;">Username</label>
                        <input type="text" id="adm-user" style="width:100%;padding:10px 13px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:15px;" />
                    </div>
                    <div style="margin-bottom:20px;">
                        <label style="display:block;font-size:13px;font-weight:600;color:#374151;margin-bottom:5px;">Password</label>
                        <input type="password" id="adm-pass" style="width:100%;padding:10px 13px;border:1.5px solid #e5e7eb;border-radius:8px;font-size:15px;" />
                    </div>
                    <button id="adm-login-btn" style="width:100%;padding:11px;background:#1f2937;color:#fff;border:none;border-radius:8px;font-size:15px;font-weight:600;cursor:pointer;">เข้าสู่ระบบแอดมิน</button>
                </div>
            </div>
            <script>
            jQuery(function($){
                function doLogin(){
                    var $btn=$('#adm-login-btn'),$alert=$('#adm-alert');
                    $btn.prop('disabled',true).text('กำลังเข้าสู่ระบบ...');
                    $alert.hide();
                    $.post(bananaAjax.ajaxurl,{action:'banana_login',nonce:bananaAjax.nonce,username:$('#adm-user').val(),password:$('#adm-pass').val(),type:'admin'},function(res){
                        if(res.success){window.location.reload();}
                        else{$alert.text(res.data.message).show();$btn.prop('disabled',false).text('เข้าสู่ระบบแอดมิน');}
                    });
                }
                $('#adm-login-btn').on('click',doLogin);
                $('#adm-pass').on('keypress',function(e){if(e.which===13)doLogin();});
            });
            </script>
            <?php return ob_get_clean();
        }
        $admin_session = BANANA_Auth::get_current_admin();
        global $wpdb;
        $admin = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}banana_admins WHERE id = %d LIMIT 1",
            intval($admin_session['id'])
        ), ARRAY_A);
        if (!$admin) { echo '<script>location.reload();</script>'; return ''; }
        $_SESSION['banana_admin'] = $admin; // refresh session
        ob_start();
        include BANANA_PATH . 'templates/admin/dashboard.php';
        return ob_get_clean();
    }
    // ── AJAX: Get Customers ──────────────────────────────
    public static function handle_get_customers() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        global $wpdb;
        $page   = max(1, intval($_POST['page'] ?? 1));
        $search = sanitize_text_field($_POST['search'] ?? '');
        $export = !empty($_POST['export']);
        $limit  = $export ? 9999 : 20;
        $offset = ($page - 1) * $limit;

        $where = $search
            ? $wpdb->prepare("WHERE username LIKE %s OR full_name LIKE %s OR phone LIKE %s",
                "%$search%", "%$search%", "%$search%")
            : '';

        $status_filter = sanitize_text_field($_POST['status_filter'] ?? '');
        $conds = ['1=1']; $qparams = [];
        if ($search) {
            $conds[] = '(username LIKE %s OR full_name LIKE %s OR phone LIKE %s)';
            $qparams[] = "%$search%"; $qparams[] = "%$search%"; $qparams[] = "%$search%";
        }
        if ($status_filter === 'active')   $conds[] = 'active = 1';
        elseif ($status_filter === 'inactive') $conds[] = 'active = 0';
        $w = implode(' AND ', $conds);
        $t = "{$wpdb->prefix}banana_customers";
        $total = $qparams ? $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE $w", ...$qparams)) : $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $w");
        $select = "SELECT id, username, full_name, phone, email, total_points, active, last_login_at, created_at FROM $t WHERE $w ORDER BY id DESC LIMIT $limit OFFSET $offset";
        $customers = $qparams ? $wpdb->get_results($wpdb->prepare($select, ...$qparams), ARRAY_A) : $wpdb->get_results($select, ARRAY_A);
        wp_send_json_success(['customers' => $customers, 'total' => (int)$total]);
    }

    // ── AJAX: Toggle Customer Active ─────────────────────
    public static function handle_toggle_customer() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        global $wpdb;
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) wp_send_json_error(['message' => 'ไม่พบลูกค้า']);
        $current = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT active FROM {$wpdb->prefix}banana_customers WHERE id=%d", $id
        ));
        $new = $current ? 0 : 1;
        $wpdb->update("{$wpdb->prefix}banana_customers", ['active' => $new], ['id' => $id]);
        wp_send_json_success(['active' => $new, 'message' => $new ? 'เปิดใช้งานแล้ว' : 'ปิดใช้งานแล้ว']);
    }

    // ── AJAX: Toggle Admin Status ─────────────────────────
    public static function handle_toggle_admin() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        $current_admin = BANANA_Auth::get_current_admin();
        if (empty($current_admin['is_superadmin'])) wp_send_json_error(['message' => 'ต้องเป็น Superadmin เท่านั้น']);
        global $wpdb;
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) wp_send_json_error(['message' => 'ไม่พบแอดมิน']);
        if ($id === (int)$current_admin['id']) wp_send_json_error(['message' => 'ไม่สามารถปิดตัวเองได้']);
        $current_status = $wpdb->get_var($wpdb->prepare(
            "SELECT status FROM {$wpdb->prefix}banana_admins WHERE id=%d", $id
        ));
        $new_status = ($current_status === 'active') ? 'inactive' : 'active';
        $wpdb->update("{$wpdb->prefix}banana_admins", ['status' => $new_status], ['id' => $id]);
        wp_send_json_success(['status' => $new_status, 'message' => $new_status === 'active' ? 'เปิดใช้งานแล้ว' : 'ปิดใช้งานแล้ว']);
    }

    // ── AJAX: Add Customer ───────────────────────────────
    public static function handle_add_customer() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        global $wpdb;

        $username = sanitize_text_field($_POST['username'] ?? '');
        $phone    = sanitize_text_field($_POST['phone'] ?? '');
        $name     = sanitize_text_field($_POST['full_name'] ?? '');
        $password = sanitize_text_field($_POST['password'] ?? '');
        $points   = max(0, intval($_POST['initial_points'] ?? 0));

        if (!$username || !$phone || !$name) {
            wp_send_json_error(['message' => 'กรุณากรอกข้อมูลให้ครบ']);
        }

        // Check duplicate username
        $exists = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$wpdb->prefix}banana_customers WHERE username = %s", $username
        ));
        if ($exists) {
            wp_send_json_error(['message' => "Username '$username' มีอยู่แล้ว"]);
        }

        $hash = password_hash($password ?: $phone, PASSWORD_BCRYPT);
        $result = $wpdb->insert("{$wpdb->prefix}banana_customers", [
            'username'     => $username,
            'password'     => $hash,
            'full_name'    => $name,
            'phone'        => $phone,
            'total_points' => $points,
            'created_at'   => current_time('mysql'),
            'updated_at'   => current_time('mysql'),
        ]);

        if (!$result) {
            wp_send_json_error(['message' => 'เกิดข้อผิดพลาดในการบันทึก: ' . $wpdb->last_error]);
        }

        $customer_id = $wpdb->insert_id;

        // Log initial points
        if ($points > 0) {
            $wpdb->insert("{$wpdb->prefix}banana_point_logs", [
                'customer_id' => $customer_id,
                'username'    => $username,
                'type'        => 'earn',
                'points'      => $points,
                'balance_after' => $points,
                'note'        => 'แต้มเริ่มต้น (เพิ่มโดยแอดมิน)',
                'created_by'  => BANANA_Auth::get_current_admin()['username'] ?? 'admin',
                'created_at'  => current_time('mysql'),
            ]);
        }

        wp_send_json_success(['message' => "รหัสผ่าน: " . ($password ?: $phone)]);
    }

    // ── AJAX: Get/Add/Delete Admins ──────────────────────
    public static function handle_get_admins() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        global $wpdb;
        $admins_raw = $wpdb->get_results("SELECT * FROM {$wpdb->prefix}banana_admins ORDER BY id", ARRAY_A);
        // Normalize: ensure all permission fields default to 0 if column doesn't exist yet
        $perm_fields = ['can_manage_orders','perm_export_orders','perm_products','perm_export_products',
            'can_add_points','perm_points_deduct','perm_points_import',
            'can_manage_customers','perm_export_customers','perm_reset',
            'perm_export_expiring','perm_export_dashboard','can_manage_admins',
            'perm_log_points','perm_log_admin','perm_log_address','perm_log_password','perm_log_products',
            'perm_settings_brand','perm_settings_banner','perm_settings_tg','perm_settings_fb'];
        $admins = array_map(function($row) use ($perm_fields) {
            foreach ($perm_fields as $f) {
                if (!isset($row[$f])) $row[$f] = 0;
                else $row[$f] = intval($row[$f]);
            }
            return $row;
        }, $admins_raw ?: []);
        wp_send_json_success(['admins' => $admins]);
    }

    public static function handle_add_admin() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        $current = BANANA_Auth::get_current_admin();
        if (empty($current['is_superadmin']) && empty($current['can_manage_admins'])) wp_send_json_error(['message'=>'ไม่มีสิทธิ์']);
        global $wpdb;
        $username = sanitize_text_field($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $name     = sanitize_text_field($_POST['full_name'] ?? '');
        if (!$username || !$password) wp_send_json_error(['message'=>'กรุณากรอก username และรหัสผ่าน']);
        $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM {$wpdb->prefix}banana_admins WHERE username=%s",$username));
        if ($exists) wp_send_json_error(['message'=>"Username '$username' มีอยู่แล้ว"]);
        $wpdb->insert("{$wpdb->prefix}banana_admins",[
            'username'               => $username,
            'password'               => password_hash($password, PASSWORD_BCRYPT),
            'full_name'              => $name,
            'is_superadmin'          => (!empty($current['is_superadmin']) && !empty($_POST['is_superadmin'])) ? 1 : 0,
            'can_manage_orders'      => intval($_POST['can_manage_orders'] ?? 0),
            'perm_export_orders'     => intval($_POST['perm_export_orders'] ?? 0),
            'perm_products'          => intval($_POST['perm_products'] ?? 0),
            'perm_export_products'   => intval($_POST['perm_export_products'] ?? 0),
            'can_add_points'         => intval($_POST['can_add_points'] ?? 0),
            'perm_points_deduct'     => intval($_POST['perm_points_deduct'] ?? 0),
            'perm_points_import'     => intval($_POST['perm_points_import'] ?? 0),
            'can_manage_customers'   => intval($_POST['can_manage_customers'] ?? 0),
            'perm_export_customers'  => intval($_POST['perm_export_customers'] ?? 0),
            'perm_reset'             => intval($_POST['perm_reset'] ?? 0),
            'perm_export_expiring'   => intval($_POST['perm_export_expiring'] ?? 0),
            'perm_export_dashboard'  => intval($_POST['perm_export_dashboard'] ?? 0),
            'can_manage_admins'      => intval($_POST['can_manage_admins'] ?? 0),
            'perm_log_points'        => intval($_POST['perm_log_points'] ?? 0),
            'perm_log_admin'         => intval($_POST['perm_log_admin'] ?? 0),
            'perm_log_address'       => intval($_POST['perm_log_address'] ?? 0),
            'perm_log_password'      => intval($_POST['perm_log_password'] ?? 0),
            'perm_log_products'      => intval($_POST['perm_log_products'] ?? 0),
            'perm_settings_brand'    => intval($_POST['perm_settings_brand'] ?? 0),
            'perm_settings_banner'   => intval($_POST['perm_settings_banner'] ?? 0),
            'perm_settings_tg'       => intval($_POST['perm_settings_tg'] ?? 0),
            'perm_settings_fb'       => intval($_POST['perm_settings_fb'] ?? 0),
            'created_at'             => current_time('mysql'),
        ]);
        if ($wpdb->last_error) wp_send_json_error(['message' => 'DB error: ' . $wpdb->last_error]);
        wp_send_json_success(['message'=>'เพิ่มแอดมินสำเร็จ']);
    }

    public static function handle_update_admin_perms() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        $current = BANANA_Auth::get_current_admin();
        if (empty($current['is_superadmin']) && empty($current['can_manage_admins'])) wp_send_json_error(['message'=>'ไม่มีสิทธิ์']);
        global $wpdb;
        $target_id = intval($_POST['admin_id']);
        $update_data = [
            'can_manage_orders'     => intval($_POST['can_manage_orders'] ?? 0),
            'perm_export_orders'    => intval($_POST['perm_export_orders'] ?? 0),
            'perm_products'         => intval($_POST['perm_products'] ?? 0),
            'perm_export_products'  => intval($_POST['perm_export_products'] ?? 0),
            'can_add_points'        => intval($_POST['can_add_points'] ?? 0),
            'perm_points_deduct'    => intval($_POST['perm_points_deduct'] ?? 0),
            'perm_points_import'    => intval($_POST['perm_points_import'] ?? 0),
            'can_manage_customers'  => intval($_POST['can_manage_customers'] ?? 0),
            'perm_export_customers' => intval($_POST['perm_export_customers'] ?? 0),
            'perm_reset'            => intval($_POST['perm_reset'] ?? 0),
            'perm_export_expiring'  => intval($_POST['perm_export_expiring'] ?? 0),
            'perm_export_dashboard' => intval($_POST['perm_export_dashboard'] ?? 0),
            'can_manage_admins'     => intval($_POST['can_manage_admins'] ?? 0),
            'perm_log_points'       => intval($_POST['perm_log_points'] ?? 0),
            'perm_log_admin'        => intval($_POST['perm_log_admin'] ?? 0),
            'perm_log_address'      => intval($_POST['perm_log_address'] ?? 0),
            'perm_log_password'     => intval($_POST['perm_log_password'] ?? 0),
            'perm_log_products'     => intval($_POST['perm_log_products'] ?? 0),
            'perm_settings_brand'   => intval($_POST['perm_settings_brand'] ?? 0),
            'perm_settings_banner'  => intval($_POST['perm_settings_banner'] ?? 0),
            'perm_settings_tg'      => intval($_POST['perm_settings_tg'] ?? 0),
            'perm_settings_fb'      => intval($_POST['perm_settings_fb'] ?? 0),
        ];
        // Only superadmins can change is_superadmin, and not for themselves
        if (!empty($current['is_superadmin']) && $target_id !== intval($current['id'])) {
            $update_data['is_superadmin'] = intval($_POST['is_superadmin'] ?? 0);
        }
        $wpdb->update("{$wpdb->prefix}banana_admins", $update_data, ['id' => $target_id]);
        if ($wpdb->last_error) wp_send_json_error(['message' => 'DB error: ' . $wpdb->last_error]);
        wp_send_json_success(['message'=>'อัปเดตสิทธิ์สำเร็จ']);
    }

    public static function handle_delete_admin() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        $current = BANANA_Auth::get_current_admin();
        if (empty($current['is_superadmin']) && empty($current['can_manage_admins'])) wp_send_json_error(['message'=>'ไม่มีสิทธิ์']);
        global $wpdb;
        $id = intval($_POST['admin_id']);
        $admin = $wpdb->get_row($wpdb->prepare("SELECT is_superadmin FROM {$wpdb->prefix}banana_admins WHERE id=%d",$id));
        if (!$admin) wp_send_json_error(['message'=>'ไม่พบแอดมิน']);
        if ($admin->is_superadmin) wp_send_json_error(['message'=>'ไม่สามารถลบ Superadmin ได้']);
        $wpdb->delete("{$wpdb->prefix}banana_admins",['id'=>$id]);
        wp_send_json_success(['message'=>'ลบสำเร็จ']);
    }

    // ── AJAX: Settings ───────────────────────────────────
    public static function handle_get_settings() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        wp_send_json_success([
            'brand_name'          => get_option('banana_brand_name','Premium Rewards'),
            'logo_url'            => get_option('banana_logo_url',''),
            'primary_color'       => get_option('banana_primary_color','#e02020'),
            'dark_color'          => get_option('banana_dark_color','#b91414'),
            'bg_color'            => get_option('banana_bg_color','#f1f5f9'),
            'tg_bot_token'        => get_option('banana_tg_bot_token','') ? '••••••••' : '',
            'tg_purchasing_id'    => get_option('banana_tg_purchasing_id',''),
            'tg_admin_id'         => get_option('banana_tg_admin_id',''),
            'fb_pixel_id'         => get_option('banana_fb_pixel_id',''),
            'fb_access_token'     => get_option('banana_fb_access_token','') ? '••••••••' : '',
            'points_expire_days'  => (int) get_option('banana_points_expire_days', 90),
            'profile_icon'        => get_option('banana_profile_icon', '🍌'),
            'points_label'        => get_option('banana_points_label', 'แต้ม'),
        ]);
    }

    public static function handle_save_settings() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        if (empty(BANANA_Auth::get_current_admin()['is_superadmin'])) wp_send_json_error(['message'=>'ไม่มีสิทธิ์']);
        update_option('banana_logo_url',    esc_url_raw($_POST['logo_url'] ?? ''));
        if (isset($_POST['bg_color']) && $_POST['bg_color'])
            update_option('banana_bg_color', sanitize_hex_color($_POST['bg_color']));
        // TG
        if (!empty($_POST['tg_bot_token']) && $_POST['tg_bot_token'] !== '••••••••')
            update_option('banana_tg_bot_token', sanitize_text_field($_POST['tg_bot_token']));
        if (isset($_POST['tg_purchasing_id']))
            update_option('banana_tg_purchasing_id', sanitize_text_field($_POST['tg_purchasing_id']));
        if (isset($_POST['tg_admin_id']))
            update_option('banana_tg_admin_id', sanitize_text_field($_POST['tg_admin_id']));
        // FB
        if (isset($_POST['fb_pixel_id']))
            update_option('banana_fb_pixel_id', sanitize_text_field($_POST['fb_pixel_id']));
        if (!empty($_POST['fb_access_token']) && $_POST['fb_access_token'] !== '••••••••')
            update_option('banana_fb_access_token', sanitize_text_field($_POST['fb_access_token']));
        if (isset($_POST['primary_color']) && $_POST['primary_color'])
            update_option('banana_primary_color', sanitize_hex_color($_POST['primary_color']));
        if (isset($_POST['dark_color']) && $_POST['dark_color'])
            update_option('banana_dark_color', sanitize_hex_color($_POST['dark_color']));
        if (isset($_POST['points_expire_days']))
            update_option('banana_points_expire_days', max(1, intval($_POST['points_expire_days'])));
        if (isset($_POST['profile_icon']))
            update_option('banana_profile_icon', sanitize_text_field($_POST['profile_icon']) ?: '🍌');
        if (isset($_POST['points_label']))
            update_option('banana_points_label', sanitize_text_field($_POST['points_label']) ?: 'แต้ม');
        wp_send_json_success(['message'=>'บันทึกสำเร็จ']);
    }

    // ── AJAX: Banners ────────────────────────────────────
    public static function handle_get_banners() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        global $wpdb;
        $banners = $wpdb->get_results("SELECT id,title,image_url,link_url,sort_order,is_active,start_at,end_at FROM {$wpdb->prefix}banana_banners ORDER BY sort_order ASC, id ASC", ARRAY_A);
        wp_send_json_success(['banners' => $banners]);
    }

    public static function handle_add_banner() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        global $wpdb;
        $img = esc_url_raw($_POST['image_url'] ?? '');
        if (!$img) wp_send_json_error(['message'=>'กรุณาใส่ Image URL']);
        $start = !empty($_POST['start_at']) ? sanitize_text_field($_POST['start_at']) : null;
        $end   = !empty($_POST['end_at'])   ? sanitize_text_field($_POST['end_at'])   : null;
        $sort  = intval($_POST['sort_order'] ?? 0);
        $wpdb->insert("{$wpdb->prefix}banana_banners",[
            'title'      => sanitize_text_field($_POST['title'] ?? ''),
            'image_url'  => $img,
            'link_url'   => esc_url_raw($_POST['link_url'] ?? ''),
            'sort_order' => $sort,
            'is_active'  => 1,
            'start_at'   => $start,
            'end_at'     => $end,
            'created_at' => current_time('mysql'),
        ]);
        wp_send_json_success(['message'=>'เพิ่ม Banner สำเร็จ']);
    }

    public static function handle_delete_banner() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        global $wpdb;
        $wpdb->delete("{$wpdb->prefix}banana_banners",['id'=>intval($_POST['banner_id'])]);
        wp_send_json_success(['message'=>'ลบสำเร็จ']);
    }

    // ── AJAX: Update Banner Sort ─────────────────────────
    public static function handle_update_banner_sort() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        global $wpdb;
        $wpdb->update(
            "{$wpdb->prefix}banana_banners",
            ['sort_order' => intval($_POST['sort_order'] ?? 0)],
            ['id' => intval($_POST['banner_id'])]
        );
        wp_send_json_success(['message' => 'อัปเดตลำดับสำเร็จ']);
    }


    // ═══════════════════════════════════════════════════
    // LOGS
    // ═══════════════════════════════════════════════════

    private static function log_params(): array {
        return [
            'search'    => sanitize_text_field($_POST['search']    ?? ''),
            'date_from' => sanitize_text_field($_POST['date_from'] ?? ''),
            'date_to'   => sanitize_text_field($_POST['date_to']   ?? ''),
            'page'      => max(1, (int)($_POST['page'] ?? 1)),
            'per_page'  => 50,
        ];
    }

    private static function log_query(string $table, array $search_fields, string $date_field, array $p): array {
        global $wpdb;
        $where = ['1=1']; $params = [];
        if ($p['search']) {
            $like = '%' . $wpdb->esc_like($p['search']) . '%';
            $conds = [];
            foreach ($search_fields as $f) { $conds[] = "$f LIKE %s"; $params[] = $like; }
            $where[] = '(' . implode(' OR ', $conds) . ')';
        }
        if ($p['date_from']) { $where[] = "$date_field >= %s"; $params[] = $p['date_from'] . ' 00:00:00'; }
        if ($p['date_to'])   { $where[] = "$date_field <= %s"; $params[] = $p['date_to']   . ' 23:59:59'; }
        $w = implode(' AND ', $where);
        $total = (int)($params
            ? $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $table WHERE $w", ...$params))
            : $wpdb->get_var("SELECT COUNT(*) FROM $table WHERE $w"));
        $offset = ($p['page'] - 1) * $p['per_page'];
        $rows = $params
            ? $wpdb->get_results($wpdb->prepare("SELECT * FROM $table WHERE $w ORDER BY $date_field DESC LIMIT %d OFFSET %d", ...array_merge($params, [$p['per_page'], $offset])), ARRAY_A)
            : $wpdb->get_results("SELECT * FROM $table WHERE $w ORDER BY $date_field DESC LIMIT {$p['per_page']} OFFSET $offset", ARRAY_A);
        return ['rows' => $rows ?: [], 'total' => $total, 'pages' => (int)ceil($total / $p['per_page'])];
    }

    public static function handle_get_log_points() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        $p = self::log_params();
        wp_send_json_success(self::log_query(
            $GLOBALS['wpdb']->prefix . 'banana_point_logs',
            ['username', 'note', 'type', 'created_by'],
            'created_at', $p
        ));
    }

    public static function handle_get_log_admin() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        $p = self::log_params();
        wp_send_json_success(self::log_query(
            $GLOBALS['wpdb']->prefix . 'banana_log_admin',
            ['admin_username', 'customer_username', 'order_number', 'action', 'field_changed'],
            'created_at', $p
        ));
    }

    public static function handle_get_log_address() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        $p = self::log_params();
        wp_send_json_success(self::log_query(
            $GLOBALS['wpdb']->prefix . 'banana_log_address_edit',
            ['customer_username', 'order_number'],
            'edited_at', $p
        ));
    }

    public static function handle_get_log_password() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        $p = self::log_params();
        wp_send_json_success(self::log_query(
            $GLOBALS['wpdb']->prefix . 'banana_log_password',
            ['admin_username', 'customer_username', 'note'],
            'created_at', $p
        ));
    }


    // ═══════════════════════════════════════════════════
    // PRODUCTS — จัดการสินค้า
    // ═══════════════════════════════════════════════════

    public static function handle_get_products_admin() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        global $wpdb;
        $search   = sanitize_text_field($_POST['search']   ?? '');
        $category = sanitize_text_field($_POST['category'] ?? '');
        $status   = sanitize_text_field($_POST['status']   ?? '');
        $page     = max(1, (int)($_POST['page'] ?? 1));
        $per_page = 20;
        $t        = $wpdb->prefix . 'banana_products';

        $where = ['1=1']; $params = [];
        if ($search) {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where[] = '(name LIKE %s OR item_id LIKE %s OR category LIKE %s)';
            $params[] = $like; $params[] = $like; $params[] = $like;
        }
        if ($category) { $where[] = 'category = %s'; $params[] = $category; }
        if ($status === 'active')   $where[] = 'is_active = 1';
        if ($status === 'inactive') $where[] = 'is_active = 0';
        if ($status === 'no_stock') $where[] = 'stock <= 0';
        if ($status === 'flash')    $where[] = 'is_flash_sale = 1';

        $w      = implode(' AND ', $where);
        $total  = (int)($params ? $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM $t WHERE $w", ...$params)) : $wpdb->get_var("SELECT COUNT(*) FROM $t WHERE $w"));
        $offset = ($page - 1) * $per_page;
        $rows   = $params
            ? $wpdb->get_results($wpdb->prepare("SELECT * FROM $t WHERE $w ORDER BY sort_order ASC, id ASC LIMIT %d OFFSET %d", ...array_merge($params, [$per_page, $offset])), ARRAY_A)
            : $wpdb->get_results("SELECT * FROM $t WHERE $w ORDER BY sort_order ASC, id ASC LIMIT $per_page OFFSET $offset", ARRAY_A);

        $categories = $wpdb->get_col("SELECT DISTINCT category FROM $t WHERE category != '' ORDER BY category ASC");

        wp_send_json_success(['rows' => $rows ?: [], 'total' => $total, 'pages' => (int)ceil($total / $per_page), 'categories' => $categories]);
    }

    public static function handle_save_product() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        global $wpdb;
        $t  = $wpdb->prefix . 'banana_products';
        $id = (int)($_POST['id'] ?? 0);

        $data = [
            'item_id'         => sanitize_text_field($_POST['item_id']   ?? ''),
            'category'        => sanitize_text_field($_POST['category']   ?? ''),
            'name'            => sanitize_text_field($_POST['name']       ?? ''),
            'points'          => (float)($_POST['points']                 ?? 0),
            'stock'           => (int)($_POST['stock']                    ?? 0),
            'detail'          => sanitize_textarea_field($_POST['detail'] ?? ''),
            'image_url'       => esc_url_raw($_POST['image_url']          ?? ''),
            'sample_image_url'=> esc_url_raw($_POST['sample_image_url']   ?? ''),
            'item_value'      => (float)($_POST['item_value']             ?? 0),
            'expires_at'      => !empty($_POST['expires_at']) ? sanitize_text_field($_POST['expires_at']) : null,
            'is_flash_sale'   => (int)($_POST['is_flash_sale']            ?? 0),
            'flash_price'     => !empty($_POST['flash_price']) ? (float)$_POST['flash_price'] : null,
            'flash_start_at'  => !empty($_POST['flash_start_at']) ? date('Y-m-d H:i:s', strtotime(sanitize_text_field($_POST['flash_start_at']))) : null,
            'flash_end_at'    => !empty($_POST['flash_end_at'])   ? date('Y-m-d H:i:s', strtotime(sanitize_text_field($_POST['flash_end_at'])))   : null,
            'flash_quota'     => !empty($_POST['flash_quota'])    ? (int)$_POST['flash_quota'] : null,
            'notify_purchasing'  => (int)($_POST['notify_purchasing']  ?? 0),
            'notify_admin_group' => (int)($_POST['notify_admin_group'] ?? 0),
            'is_active'       => (int)($_POST['is_active']              ?? 1),
            'sort_order'      => (int)($_POST['sort_order']             ?? 0),
        ];

        if (!$data['name']) wp_send_json_error(['message' => 'กรุณากรอกชื่อสินค้า']);

        $admin = BANANA_Auth::get_current_admin();
        if ($id) {
            $wpdb->update($t, $data, ['id' => $id]);
            self::log_product_action($admin, 'update', $id, $data['name'], 'แก้ไขสินค้า: '.$data['name']);
            wp_send_json_success(['message' => 'อัปเดตสินค้าสำเร็จ', 'id' => $id]);
        } else {
            $wpdb->insert($t, $data);
            $new_id = $wpdb->insert_id;
            self::log_product_action($admin, 'add', $new_id, $data['name'], 'เพิ่มสินค้าใหม่: '.$data['name']);
            wp_send_json_success(['message' => 'เพิ่มสินค้าสำเร็จ', 'id' => $new_id]);
        }
    }

    public static function handle_delete_product() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        global $wpdb;
        $id = (int)($_POST['id'] ?? 0);
        if (!$id) wp_send_json_error(['message' => 'ไม่พบสินค้า']);
        $prod = $wpdb->get_row($wpdb->prepare("SELECT name FROM {$wpdb->prefix}banana_products WHERE id=%d", $id), ARRAY_A);
        $wpdb->update($wpdb->prefix . 'banana_products', ['is_active' => 0], ['id' => $id]);
        $admin = BANANA_Auth::get_current_admin();
        self::log_product_action($admin, 'delete', $id, $prod['name'] ?? '', 'ลบ/ปิดสินค้า: '.($prod['name'] ?? ''));
        wp_send_json_success(['message' => 'ปิดสินค้าแล้ว (soft delete)']);
    }

    public static function handle_export_products() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        global $wpdb;
        $rows = $wpdb->get_results(
            "SELECT id,item_id,category,name,points,stock,detail,image_url,sample_image_url,
                    item_value,expires_at,is_flash_sale,flash_price,flash_start_at,flash_end_at,
                    flash_quota,flash_redeemed,notify_purchasing,notify_admin_group,is_active,sort_order
             FROM {$wpdb->prefix}banana_products ORDER BY sort_order ASC, id ASC", ARRAY_A
        );
        wp_send_json_success(['rows' => $rows ?: []]);
    }

    public static function handle_import_product() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        global $wpdb;
        $t = $wpdb->prefix . 'banana_products';

        $item_id  = sanitize_text_field($_POST['item_id']   ?? '');
        $name     = sanitize_text_field($_POST['name']       ?? '');
        if (!$name) wp_send_json_error(['message' => 'ชื่อสินค้าห้ามว่าง']);

        // ถ้ามี item_id ให้ upsert
        $existing = $item_id ? $wpdb->get_var($wpdb->prepare("SELECT id FROM $t WHERE item_id = %s LIMIT 1", $item_id)) : null;

        $data = [
            'item_id'         => $item_id,
            'category'        => sanitize_text_field($_POST['category']      ?? ''),
            'name'            => $name,
            'points'          => (float)($_POST['points']                    ?? 0),
            'stock'           => (int)($_POST['stock']                       ?? 0),
            'detail'          => sanitize_textarea_field($_POST['detail']    ?? ''),
            'image_url'       => esc_url_raw($_POST['image_url']             ?? ''),
            'sample_image_url'=> esc_url_raw($_POST['sample_image_url']      ?? ''),
            'item_value'      => (float)($_POST['item_value']                ?? 0),
            'expires_at'      => !empty($_POST['expires_at']) ? sanitize_text_field($_POST['expires_at']) : null,
            'is_flash_sale'   => (int)($_POST['is_flash_sale']               ?? 0),
            'flash_price'     => !empty($_POST['flash_price']) ? (float)$_POST['flash_price'] : null,
            'flash_start_at'  => !empty($_POST['flash_start_at']) ? date('Y-m-d H:i:s', strtotime(sanitize_text_field($_POST['flash_start_at']))) : null,
            'flash_end_at'    => !empty($_POST['flash_end_at'])   ? date('Y-m-d H:i:s', strtotime(sanitize_text_field($_POST['flash_end_at'])))   : null,
            'flash_quota'     => !empty($_POST['flash_quota'])    ? (int)$_POST['flash_quota'] : null,
            'notify_purchasing'  => (int)($_POST['notify_purchasing']  ?? 0),
            'notify_admin_group' => (int)($_POST['notify_admin_group'] ?? 0),
            'is_active'       => (int)($_POST['is_active']               ?? 1),
            'sort_order'      => (int)($_POST['sort_order']              ?? 0),
        ];

        $admin = BANANA_Auth::get_current_admin();
        if ($existing) {
            $wpdb->update($t, $data, ['id' => $existing]);
            self::log_product_action($admin, 'import', (int)$existing, $name, 'Import อัปเดต: '.$name);
            wp_send_json_success(['message' => 'อัปเดต', 'id' => $existing]);
        } else {
            $wpdb->insert($t, $data);
            $new_id = $wpdb->insert_id;
            self::log_product_action($admin, 'import', $new_id, $name, 'Import เพิ่มใหม่: '.$name);
            wp_send_json_success(['message' => 'เพิ่มใหม่', 'id' => $new_id]);
        }
    }

    // ── helper: เขียน log สินค้า ──────────────────────────
    private static function log_product_action($admin, string $action, int $product_id, string $product_name, string $detail = ''): void {
        global $wpdb;
        if (!$admin) return;
        $wpdb->insert("{$wpdb->prefix}banana_log_products", [
            'admin_id'       => (int)$admin['id'],
            'admin_username' => $admin['username'],
            'action'         => $action,
            'product_id'     => $product_id,
            'product_name'   => mb_substr($product_name, 0, 200),
            'detail'         => $detail,
            'created_at'     => current_time('mysql'),
        ]);
    }

    // ── AJAX: Log สินค้า ──────────────────────────────────
    public static function handle_get_log_products() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_admin();
        $p = self::log_params();
        wp_send_json_success(self::log_query(
            $GLOBALS['wpdb']->prefix . 'banana_log_products',
            ['admin_username', 'product_name', 'detail'],
            'created_at', $p
        ));
    }

    // ── AJAX: เปลี่ยนรหัสผ่านแอดมิน ──────────────────────
    public static function handle_change_admin_password() {
        BANANA_Auth::start_session();
        BANANA_Auth::require_admin();
        $current = BANANA_Auth::get_current_admin();
        if (empty($current['is_superadmin'])) wp_send_json_error(['message' => 'ต้องเป็น Superadmin เท่านั้น']);
        global $wpdb;
        $target_id = (int)($_POST['admin_id'] ?? 0);
        $new_pass  = sanitize_text_field($_POST['new_password'] ?? '');
        if (!$target_id) wp_send_json_error(['message' => 'ไม่พบแอดมิน']);
        if (mb_strlen($new_pass) < 6) wp_send_json_error(['message' => 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร']);
        $hashed = password_hash($new_pass, PASSWORD_BCRYPT);
        $wpdb->update("{$wpdb->prefix}banana_admins", ['password' => $hashed], ['id' => $target_id]);
        wp_send_json_success(['message' => 'เปลี่ยนรหัสผ่านสำเร็จ']);
    }

}
