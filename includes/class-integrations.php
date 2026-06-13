<?php
/**
 * BANANA_Integrations v2
 * Telegram (2 กลุ่ม: จัดซื้อ / แอดมิน) + Facebook CAPI
 *
 * ตั้งค่าใน wp-config.php:
 *   define('BANANA_FB_PIXEL_ID',        'xxxxxxxxxx');
 *   define('BANANA_FB_ACCESS_TOKEN',    'xxxxxxxxxx');
 *   define('BANANA_TG_BOT_TOKEN',       'xxxxxxxxxx:xxxxxxxxxx');
 *   define('BANANA_TG_PURCHASING_ID',   '-100xxxxxxxxxx'); // กลุ่มจัดซื้อ
 *   define('BANANA_TG_ADMIN_ID',        '-100xxxxxxxxxx'); // กลุ่มแอดมิน
 */
class BANANA_Integrations {

    // ═══════════════════════════════════════════════════
    // TELEGRAM — แจ้งเตือนออเดอร์ใหม่
    // ═══════════════════════════════════════════════════
    public static function notify_new_order(
        int    $order_id,
        array  $product,
        array  $customer,
        string $order_number,
        string $customer_note,
        float  $points_used
    ) {
        if (!defined('BANANA_TG_BOT_TOKEN')) return;

        $flash_tag = $product['is_flash_active'] ? '⚡ [FLASH SALE]\n' : '';
        $note_line = $customer_note
            ? "📝 หมายเหตุ: $customer_note\n"
            : '';

        $msg = implode('', [
            "📢 มีการแลกสินค้าใหม่!\n",
            $flash_tag,
            "👤 ผู้แลก: {$customer['username']}\n",
            "🎁 สินค้า: {$product['name']}\n",
            "💰 แต้มที่ใช้: " . number_format($points_used, 0) . " คะแนน\n",
            $note_line,
            "🏷 ออเดอร์: $order_number",
        ]);

        // ส่งตาม tick ของสินค้า
        if (!empty($product['notify_purchasing']) && defined('BANANA_TG_PURCHASING_ID')) {
            self::send_tg(BANANA_TG_PURCHASING_ID, $msg);
        }
        if (!empty($product['notify_admin_group']) && defined('BANANA_TG_ADMIN_ID')) {
            self::send_tg(BANANA_TG_ADMIN_ID, $msg);
        }
    }

    private static function send_tg(string $chat_id, string $text) {
        wp_remote_post(
            'https://api.telegram.org/bot' . BANANA_TG_BOT_TOKEN . '/sendMessage',
            [
                'body'    => ['chat_id' => $chat_id, 'text' => $text],
                'timeout' => 8,
            ]
        );
    }

    // ═══════════════════════════════════════════════════
    // FACEBOOK CAPI
    // ═══════════════════════════════════════════════════
    public static function send_fb_capi(int $customer_id, float $value, string $order_number) {
        if (!defined('BANANA_FB_PIXEL_ID') || !defined('BANANA_FB_ACCESS_TOKEN')) return;

        global $wpdb;
        $c = $wpdb->get_row($wpdb->prepare(
            "SELECT phone, email FROM {$wpdb->prefix}banana_customers WHERE id = %d", $customer_id
        ), ARRAY_A);
        if (!$c) return;

        $user_data = [
            'ph' => hash('sha256', preg_replace('/\D/', '', $c['phone'])),
        ];
        if ($c['email']) {
            $user_data['em'] = hash('sha256', strtolower(trim($c['email'])));
        }

        $payload = ['data' => [[
            'event_name'       => 'Purchase',
            'event_time'       => time(),
            'event_source_url' => home_url('/shop'),
            'action_source'    => 'website',
            'user_data'        => $user_data,
            'custom_data'      => [
                'currency' => 'THB',
                'value'    => $value,
                'order_id' => $order_number,
            ],
        ]]];

        wp_remote_post(
            sprintf('https://graph.facebook.com/v18.0/%s/events?access_token=%s',
                BANANA_FB_PIXEL_ID, BANANA_FB_ACCESS_TOKEN),
            [
                'headers' => ['Content-Type' => 'application/json'],
                'body'    => wp_json_encode($payload),
                'timeout' => 10,
            ]
        );
    }
}
