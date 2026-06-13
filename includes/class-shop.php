<?php
/**
 * BANANA_Shop v2
 * สินค้า, Flash Sale badge, ค้นหา, หมวดหมู่, เรียงลำดับ, ซ่อนหมดอายุ
 */
class BANANA_Shop {

    // ═══════════════════════════════════════════════════
    // AJAX: ดึงสินค้า
    // ═══════════════════════════════════════════════════
    public static function handle_get_products() {
        check_ajax_referer('banana_nonce', 'nonce');
        // Guest allowed — ไม่ต้อง login เพื่อดูสินค้า

        $search     = sanitize_text_field($_POST['search']   ?? '');
        $category   = sanitize_text_field($_POST['category'] ?? '');
        $sort       = sanitize_text_field($_POST['sort']     ?? 'default');
        $flash_only = !empty($_POST['flash_only']);

        global $wpdb;
        $now     = current_time('mysql');
        $today   = date('Y-m-d', strtotime($now));
        // ใช้ NOW() ของ MySQL เพื่อ timezone ตรงกับ DB
        $now_sql = 'NOW()';
        $where   = ["p.is_active = 1", "(p.expires_at IS NULL OR p.expires_at >= '$today')"];
        $params  = [];

        if ($search) {
            $where[]  = "(p.name LIKE %s OR p.detail LIKE %s OR p.item_id LIKE %s)";
            $like     = '%' . $wpdb->esc_like($search) . '%';
            $params[] = $like; $params[] = $like; $params[] = $like;
        }
        if ($category) {
            $where[]  = "p.category = %s";
            $params[] = $category;
        }
        if ($flash_only) {
            $where[]  = "p.is_flash_sale = 1 AND p.flash_start_at <= $now_sql AND p.flash_end_at >= $now_sql";
        }

        $where_sql = implode(' AND ', $where);

        // effective_price = ราคาจริงที่ใช้ (flash หรือปกติ)
        $flash_case = "CASE
            WHEN p.is_flash_sale = 1
                 AND p.flash_start_at <= $now_sql
                 AND p.flash_end_at   >= $now_sql
                 AND (p.flash_quota IS NULL OR p.flash_redeemed < p.flash_quota)
            THEN COALESCE(p.flash_price, p.points)
            ELSE p.points
        END";

        $flash_active = "CASE
            WHEN p.is_flash_sale = 1
                 AND p.flash_start_at <= $now_sql
                 AND p.flash_end_at   >= $now_sql
                 AND (p.flash_quota IS NULL OR p.flash_redeemed < p.flash_quota)
            THEN 1 ELSE 0
        END";

        $order_sql = match($sort) {
            'price_asc'  => 'effective_price ASC',
            'price_desc' => 'effective_price DESC',
            'name_asc'   => 'p.name ASC',
            'stock_desc' => 'p.stock DESC',
            default      => 'p.sort_order ASC, p.id ASC',
        };

        $sql = "SELECT p.id, p.item_id, p.category, p.name, p.points,
                       p.stock, p.detail, p.image_url, p.sample_image_url,
                       p.item_value, p.expires_at,
                       p.is_flash_sale, p.flash_price,
                       p.flash_start_at, p.flash_end_at,
                       p.flash_quota, p.flash_redeemed,
                       ($flash_case)  AS effective_price,
                       ($flash_active) AS is_flash_active
                FROM {$wpdb->prefix}banana_products p
                WHERE $where_sql
                ORDER BY $order_sql";

        $products = $params
            ? $wpdb->get_results($wpdb->prepare($sql, ...$params), ARRAY_A)
            : $wpdb->get_results($sql, ARRAY_A);

        // หมวดหมู่ทั้งหมด (สำหรับ dropdown)
        $categories = $wpdb->get_col(
            "SELECT DISTINCT category FROM {$wpdb->prefix}banana_products
             WHERE is_active = 1 AND category != '' ORDER BY category ASC"
        );

        wp_send_json_success([
            'products'   => $products,
            'categories' => $categories,
        ]);
    }

    // ─── ดึงสินค้า 1 ชิ้น ล็อกเพื่อ redeem ─────────────
    public static function get_product_for_redeem(int $product_id): ?array {
        global $wpdb;
        $today = date('Y-m-d');

        return $wpdb->get_row($wpdb->prepare(
            "SELECT *,
                CASE
                    WHEN is_flash_sale = 1
                         AND flash_start_at <= NOW() AND flash_end_at >= NOW()
                         AND (flash_quota IS NULL OR flash_redeemed < flash_quota)
                    THEN COALESCE(flash_price, points)
                    ELSE points
                END AS effective_price,
                CASE
                    WHEN is_flash_sale = 1
                         AND flash_start_at <= NOW() AND flash_end_at >= NOW()
                         AND (flash_quota IS NULL OR flash_redeemed < flash_quota)
                    THEN 1 ELSE 0
                END AS is_flash_active
             FROM {$wpdb->prefix}banana_products
             WHERE id = %d AND is_active = 1
               AND (expires_at IS NULL OR expires_at >= %s)
             LIMIT 1",
            $product_id, $today
        ), ARRAY_A) ?: null;
    }

    // ═══════════════════════════════════════════════════
    // SHORTCODE: หน้าร้านค้า
    // ═══════════════════════════════════════════════════
    public static function shortcode_shop() {
        BANANA_Auth::start_session();
        $customer = BANANA_Auth::get_current_customer();

        // ถ้า login แล้ว บังคับกรอกโปรไฟล์+ที่อยู่ก่อนใช้งาน
        if ($customer) {
            if (empty($customer['is_profile_complete'])) {
                wp_redirect('/profile?require=1'); exit;
            }
            global $wpdb;
            $addr_count = (int)$wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$wpdb->prefix}banana_customer_addresses WHERE customer_id = %d",
                $customer['id']
            ));
            if ($addr_count === 0) { wp_redirect('/profile?require=1&require_addr=1'); exit; }
        }

        // ดึงแบนเนอร์ที่ active
        global $wpdb;
        $now     = current_time('mysql');
        $banners = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$wpdb->prefix}banana_banners
             WHERE is_active = 1
               AND (start_at IS NULL OR start_at <= %s)
               AND (end_at   IS NULL OR end_at   >= %s)
             ORDER BY sort_order ASC",
            $now, $now
        ), ARRAY_A);

        ob_start();
        include BANANA_PATH . 'templates/shop.php';
        return ob_get_clean();
    }
}
