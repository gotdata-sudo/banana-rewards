<?php
/**
 * BANANA_Order v2
 * แลกของ, ประวัติออเดอร์, แก้ที่อยู่ (เฉพาะ pending), ต่ออายุแต้ม
 */
class BANANA_Order {

    // สถานะออเดอร์
    const STATUS = [
        'pending'   => '⏳ รอตรวจสอบ',
        'packing'   => '📦 กำลังแพ็ค',
        'shipped'   => '🚚 จัดส่งแล้ว',
        'cancelled' => '❌ ยกเลิก',
    ];

    // ═══════════════════════════════════════════════════
    // AJAX: แลกของรางวัล
    // ═══════════════════════════════════════════════════
    public static function handle_redeem() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();

        $session     = BANANA_Auth::get_current_customer();
        $customer_id = (int) $session['id'];
        $product_id  = (int) ($_POST['product_id'] ?? 0);
        $quantity    = max(1, (int) ($_POST['quantity'] ?? 1));

        // ── ที่อยู่จัดส่ง ─────────────────────────────
        $address_label    = sanitize_text_field($_POST['address_label']    ?? '');
        $recipient_name   = sanitize_text_field($_POST['recipient_name']   ?? '');
        $recipient_phone  = sanitize_text_field($_POST['recipient_phone']  ?? '');
        $address_detail   = sanitize_textarea_field($_POST['address_detail'] ?? '');
        $subdistrict    = sanitize_text_field($_POST['subdistrict']    ?? '');
        $district       = sanitize_text_field($_POST['district']       ?? '');
        $province       = sanitize_text_field($_POST['province']       ?? '');
        $zipcode        = sanitize_text_field($_POST['zipcode']        ?? '');
        $customer_note  = sanitize_textarea_field($_POST['note']       ?? '');

        if (!$product_id || !$address_detail || !$subdistrict || !$district || !$province || !$zipcode)
            wp_send_json_error(['message' => 'กรุณากรอกที่อยู่จัดส่งให้ครบถ้วน']);

        global $wpdb;

        // ── ล็อกแถวลูกค้า (ป้องกัน race condition) ────
        $customer = $wpdb->get_row($wpdb->prepare(
            "SELECT id, username, full_name, phone, total_points
             FROM {$wpdb->prefix}banana_customers WHERE id = %d FOR UPDATE",
            $customer_id
        ), ARRAY_A);

        // ── ดึงสินค้า ─────────────────────────────────
        $product = BANANA_Shop::get_product_for_redeem($product_id);
        if (!$product)
            wp_send_json_error(['message' => 'สินค้าหมดอายุหรือไม่พร้อมให้แลก']);

        $points_needed = (float) $product['effective_price'] * $quantity;

        if ($product['stock'] < $quantity)
            wp_send_json_error(['message' => "สินค้าคงเหลือไม่พอ (เหลือ {$product['stock']} ชิ้น)"]);

        if ($customer['total_points'] < $points_needed)
            wp_send_json_error(['message' => sprintf(
                'แต้มไม่พอ (มี %s แต้ม ต้องการ %s แต้ม)',
                number_format($customer['total_points'], 0),
                number_format($points_needed, 0)
            )]);

        // ── Transaction ───────────────────────────────
        $wpdb->query('START TRANSACTION');
        try {
            // เลขออเดอร์ รูปแบบ ORD + timestamp millisecond
            $order_number = 'ORD' . round(microtime(true) * 1000);

            // บันทึกออเดอร์
            $wpdb->insert("{$wpdb->prefix}banana_orders", [
                'order_number'   => $order_number,
                'customer_id'    => $customer_id,
                'username'       => $customer['username'],
                'product_id'     => $product_id,
                'item_name'      => $product['name'],
                'category'       => $product['category'],
                'points_used'    => $points_needed,
                'quantity'       => $quantity,
                'address_label'   => $address_label,
                'recipient_name'  => $recipient_name,
                'recipient_phone' => $recipient_phone,
                'address_detail'  => $address_detail,
                'subdistrict'    => $subdistrict,
                'district'       => $district,
                'province'       => $province,
                'zipcode'        => $zipcode,
                'customer_note'  => $customer_note,
                'is_flash_sale'  => $product['is_flash_active'],
                'status'         => 'pending',
            ]);
            $order_id = $wpdb->insert_id;

            // ตัดแต้ม
            $new_balance = $customer['total_points'] - $points_needed;
            $new_expire  = date('Y-m-d', strtotime('+3 months'));
            $notify_date = date('Y-m-d', strtotime('+2 months'));

            $wpdb->update("{$wpdb->prefix}banana_customers", [
                'total_points'      => $new_balance,
                'points_expire_at'  => $new_expire,   // ต่ออายุ 3 เดือน
                'notify_date'       => $notify_date,
            ], ['id' => $customer_id]);

            // Point Log
            $wpdb->insert("{$wpdb->prefix}banana_point_logs", [
                'customer_id'  => $customer_id,
                'username'     => $customer['username'],
                'type'         => 'redeem',
                'points'       => -$points_needed,
                'balance_after'=> $new_balance,
                'expire_date'  => $new_expire,
                'reference_id' => $order_id,
                'note'         => "แลกสินค้า: {$product['name']} x{$quantity}",
                'created_by'   => 'system',
            ]);

            // ลดสต็อก
            $wpdb->query($wpdb->prepare(
                "UPDATE {$wpdb->prefix}banana_products SET stock = stock - %d WHERE id = %d",
                $quantity, $product_id
            ));

            // เพิ่ม flash_redeemed
            if ($product['is_flash_active']) {
                $wpdb->query($wpdb->prepare(
                    "UPDATE {$wpdb->prefix}banana_products SET flash_redeemed = flash_redeemed + %d WHERE id = %d",
                    $quantity, $product_id
                ));
            }

            $wpdb->query('COMMIT');

        } catch (Exception $e) {
            $wpdb->query('ROLLBACK');
            wp_send_json_error(['message' => 'เกิดข้อผิดพลาด กรุณาลองใหม่']);
        }

        // อัปเดต session
        $_SESSION['banana_customer']['total_points'] = $new_balance;

        // Telegram
        BANANA_Integrations::notify_new_order($order_id, $product, $customer, $order_number, $customer_note, $points_needed);

        // Facebook CAPI
        BANANA_Integrations::send_fb_capi($customer_id, $points_needed, $order_number);

        wp_send_json_success([
            'message'      => "แลกสินค้าสำเร็จ!\nเลขออเดอร์: $order_number",
            'order_number' => $order_number,
            'new_balance'  => $new_balance,
            'new_expire'   => $new_expire,
        ]);
    }

    // ═══════════════════════════════════════════════════
    // AJAX: ประวัติออเดอร์ + ประวัติแต้ม
    // ═══════════════════════════════════════════════════
    public static function handle_get_orders() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();
        $c = BANANA_Auth::get_current_customer();
        global $wpdb;

        // ดึงแต้มล่าสุดจาก DB (ไม่ใช่จาก session เพราะอาจ outdated)
        $fresh_points = (float)$wpdb->get_var($wpdb->prepare(
            "SELECT total_points FROM {$wpdb->prefix}banana_customers WHERE id = %d",
            $c['id']
        ));
        // อัปเดต session ให้ตรงกับ DB
        BANANA_Auth::start_session();
        $_SESSION['banana_customer']['total_points'] = $fresh_points;

        $orders = $wpdb->get_results($wpdb->prepare(
            "SELECT o.*, p.image_url, p.sample_image_url
             FROM {$wpdb->prefix}banana_orders o
             LEFT JOIN {$wpdb->prefix}banana_products p ON o.product_id = p.id
             WHERE o.customer_id = %d
             ORDER BY o.redeemed_at DESC LIMIT 200",
            $c['id']
        ), ARRAY_A);

        $point_logs = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}banana_point_logs
             WHERE customer_id = %d ORDER BY created_at DESC LIMIT 300",
            $c['id']
        ), ARRAY_A);

        wp_send_json_success([
            'orders'         => $orders,
            'point_logs'     => $point_logs,
            'current_points' => $fresh_points,
        ]);
    }

    // ═══════════════════════════════════════════════════
    // AJAX: ลูกค้าแก้ที่อยู่ (เฉพาะ status = pending)
    // ═══════════════════════════════════════════════════
    public static function handle_update_address() {
        check_ajax_referer('banana_nonce', 'nonce');
        BANANA_Auth::require_login();
        $c        = BANANA_Auth::get_current_customer();
        $order_id = (int) ($_POST['order_id'] ?? 0);

        global $wpdb;
        $order = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}banana_orders
             WHERE id = %d AND customer_id = %d AND status = 'pending' LIMIT 1",
            $order_id, $c['id']
        ), ARRAY_A);

        if (!$order)
            wp_send_json_error(['message' => 'ไม่สามารถแก้ไขได้ (ออเดอร์ไม่พบ หรือเลยขั้นตอนแล้ว)']);

        $new = [
            'address_label'  => sanitize_text_field($_POST['address_label']      ?? ''),
            'address_detail' => sanitize_textarea_field($_POST['address_detail'] ?? ''),
            'subdistrict'    => sanitize_text_field($_POST['subdistrict']        ?? ''),
            'district'       => sanitize_text_field($_POST['district']           ?? ''),
            'province'       => sanitize_text_field($_POST['province']           ?? ''),
            'zipcode'        => sanitize_text_field($_POST['zipcode']            ?? ''),
            'customer_note'  => sanitize_textarea_field($_POST['note']           ?? ''),
        ];

        // บันทึก Log
        $wpdb->insert("{$wpdb->prefix}banana_log_address_edit", [
            'order_id'           => $order_id,
            'order_number'       => $order['order_number'],
            'customer_id'        => $c['id'],
            'customer_username'  => $c['username'],
            'old_address_label'  => $order['address_label'],
            'old_address_detail' => $order['address_detail'],
            'old_subdistrict'    => $order['subdistrict'],
            'old_district'       => $order['district'],
            'old_province'       => $order['province'],
            'old_zipcode'        => $order['zipcode'],
            'old_note'           => $order['customer_note'],
            'new_address_label'  => $new['address_label'],
            'new_address_detail' => $new['address_detail'],
            'new_subdistrict'    => $new['subdistrict'],
            'new_district'       => $new['district'],
            'new_province'       => $new['province'],
            'new_zipcode'        => $new['zipcode'],
            'new_note'           => $new['customer_note'],
        ]);

        $wpdb->update("{$wpdb->prefix}banana_orders", $new, ['id' => $order_id]);
        wp_send_json_success(['message' => 'แก้ไขที่อยู่สำเร็จ']);
    }

    // ═══════════════════════════════════════════════════
    // SHORTCODE: หน้าประวัติ
    // ═══════════════════════════════════════════════════
    public static function shortcode_orders() {
        BANANA_Auth::start_session();
        if (!BANANA_Auth::is_logged_in()) { wp_redirect('/login'); exit; }
        $customer = BANANA_Auth::get_current_customer();

        // บังคับกรอกโปรไฟล์ให้ครบก่อน
        if (empty($customer['is_profile_complete'])) {
            wp_redirect('/profile?require=1'); exit;
        }
        // บังคับมีที่อยู่อย่างน้อย 1 ที่
        global $wpdb;
        $addr_count = (int)$wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$wpdb->prefix}banana_customer_addresses WHERE customer_id = %d",
            $customer['id']
        ));
        if ($addr_count === 0) { wp_redirect('/profile?require=1&require_addr=1'); exit; }

        ob_start();
        include BANANA_PATH . 'templates/orders.php';
        return ob_get_clean();
    }
}
