<?php
/**
 * Plugin Name: Banana Premium Rewards
 * Description: ระบบสะสมแต้มแลกของรางวัล
 * Version:     2.0.0
 * Author:      Banana Dev Team
 */
if (!defined('ABSPATH')) exit;

define('BANANA_VERSION', '2.0.0');
define('BANANA_PATH',    plugin_dir_path(__FILE__));
define('BANANA_URL',     plugin_dir_url(__FILE__));

// ── Autoload ────────────────────────────────────────
foreach ([
    'class-database', 'class-auth',     'class-customer',
    'class-shop',     'class-order',    'class-admin',
    'class-integrations',
] as $f) {
    require_once BANANA_PATH . "includes/$f.php";
}

// ── Activation: สร้างตาราง ──────────────────────────
register_activation_hook(__FILE__, ['BANANA_Database', 'create_tables']);

// ── Upgrade: เพิ่ม column/ตารางที่ขาด (ทำครั้งเดียวต่อ version) ──
add_action('plugins_loaded', ['BANANA_Database', 'maybe_upgrade_columns']);

// ── Shortcodes ──────────────────────────────────────
add_action('init', function () {
    add_shortcode('banana_login',   ['BANANA_Auth',     'shortcode_login']);
    add_shortcode('banana_shop',    ['BANANA_Shop',     'shortcode_shop']);
    add_shortcode('banana_profile', ['BANANA_Customer', 'shortcode_profile']);
    add_shortcode('banana_orders',  ['BANANA_Order',    'shortcode_orders']);
    add_shortcode('banana_admin',   ['BANANA_Admin',    'shortcode_admin']);
});

// ── Assets ──────────────────────────────────────────
add_action('wp_enqueue_scripts', function () {
    wp_enqueue_media(); // needed for WordPress media library picker
    wp_enqueue_style('banana-style',
        BANANA_URL . 'assets/css/style.css', [], BANANA_VERSION);

    wp_enqueue_style('banana-admin-style',
        BANANA_URL . 'assets/css/admin.css', [], BANANA_VERSION);

    wp_enqueue_script('banana-app',
        BANANA_URL . 'assets/js/app.js', ['jquery'], BANANA_VERSION, true);

    wp_localize_script('banana-app', 'bananaAjax', [
        'ajaxurl'        => admin_url('admin-ajax.php'),
        'nonce'          => wp_create_nonce('banana_nonce'),
        'addressDataUrl' => BANANA_URL . 'assets/data/thailand-address.json',
    ]);
});

// ── AJAX Map ─────────────────────────────────────────
$ajax_map = [
    // Auth
    'banana_login'                 => ['BANANA_Auth',     'handle_login'],
    'banana_logout'                => ['BANANA_Auth',     'handle_logout'],
    // Customer / Addresses
    'banana_save_profile'          => ['BANANA_Customer', 'handle_save_profile'],
    'banana_get_addresses'         => ['BANANA_Customer', 'handle_get_addresses'],
    'banana_add_address'           => ['BANANA_Customer', 'handle_add_address'],
    'banana_update_address'        => ['BANANA_Customer', 'handle_update_address'],
    'banana_delete_address'        => ['BANANA_Customer', 'handle_delete_address'],
    'banana_set_default_address'   => ['BANANA_Customer', 'handle_set_default_address'],
    // Shop
    'banana_get_products'          => ['BANANA_Shop',     'handle_get_products'],
    // Order
    'banana_redeem'                => ['BANANA_Order',    'handle_redeem'],
    'banana_get_orders'            => ['BANANA_Order',    'handle_get_orders'],
    'banana_update_order_address'  => ['BANANA_Order',    'handle_update_address'],
    // Admin
    'banana_admin_get_stats'       => ['BANANA_Admin',    'handle_get_stats'],
    'banana_admin_get_orders'      => ['BANANA_Admin',    'handle_get_orders'],
    'banana_admin_update_order'    => ['BANANA_Admin',    'handle_update_order'],
    'banana_admin_add_points'      => ['BANANA_Admin',    'handle_add_points'],
    'banana_admin_reset_password'  => ['BANANA_Admin',    'handle_reset_password'],
    'banana_admin_export_expiring' => ['BANANA_Admin',    'handle_export_expiring'],
    'banana_admin_get_customers'   => ['BANANA_Admin',    'handle_get_customers'],
    'banana_admin_add_customer'      => ['BANANA_Admin',    'handle_add_customer'],
    'banana_get_point_history'       => ['BANANA_Customer', 'handle_get_point_history'],
    'banana_admin_get_admins'        => ['BANANA_Admin',    'handle_get_admins'],
    'banana_admin_add_admin'         => ['BANANA_Admin',    'handle_add_admin'],
    'banana_admin_update_admin_perms'=> ['BANANA_Admin',    'handle_update_admin_perms'],
    'banana_admin_delete_admin'      => ['BANANA_Admin',    'handle_delete_admin'],
    // Logs
    'banana_admin_get_log_points'    => ['BANANA_Admin',    'handle_get_log_points'],
    'banana_admin_get_log_admin'     => ['BANANA_Admin',    'handle_get_log_admin'],
    'banana_admin_get_log_address'   => ['BANANA_Admin',    'handle_get_log_address'],
    'banana_admin_get_log_password'  => ['BANANA_Admin',    'handle_get_log_password'],
    'banana_admin_get_log_products'      => ['BANANA_Admin', 'handle_get_log_products'],
    'banana_admin_change_admin_password' => ['BANANA_Admin', 'handle_change_admin_password'],
    'banana_admin_toggle_customer'       => ['BANANA_Admin', 'handle_toggle_customer'],
    'banana_admin_toggle_admin'          => ['BANANA_Admin', 'handle_toggle_admin'],
    // Products admin
    'banana_admin_get_products'      => ['BANANA_Admin',    'handle_get_products_admin'],
    'banana_admin_save_product'      => ['BANANA_Admin',    'handle_save_product'],
    'banana_admin_delete_product'    => ['BANANA_Admin',    'handle_delete_product'],
    'banana_admin_export_products'   => ['BANANA_Admin',    'handle_export_products'],
    'banana_admin_import_product'    => ['BANANA_Admin',    'handle_import_product'],
    // Address data
    'banana_get_address_data'        => ['BANANA_Customer', 'handle_address_data'],
    'banana_admin_get_settings'      => ['BANANA_Admin',    'handle_get_settings'],
    'banana_admin_save_settings'     => ['BANANA_Admin',    'handle_save_settings'],
    'banana_admin_get_banners'       => ['BANANA_Admin',    'handle_get_banners'],
    'banana_admin_add_banner'        => ['BANANA_Admin',    'handle_add_banner'],
    'banana_admin_delete_banner'        => ['BANANA_Admin',    'handle_delete_banner'],
    'banana_admin_update_banner_sort'   => ['BANANA_Admin',    'handle_update_banner_sort'],
];

foreach ($ajax_map as $action => [$class, $method]) {
    add_action("wp_ajax_$action",        "$class::$method");
    add_action("wp_ajax_nopriv_$action", "$class::$method");
}

// ── Admin Config Page ────────────────────────────────
add_action('admin_menu', function () {
    add_options_page(
        'Banana Rewards — ตั้งค่า',
        '🍌 Banana Rewards',
        'manage_options',
        'banana-rewards-settings',
        'banana_rewards_settings_page'
    );
});

add_action('admin_init', function () {
    // Branding
    register_setting('banana_rewards_options', 'banana_brand_name',      ['sanitize_callback' => 'sanitize_text_field', 'default' => 'Premium Rewards']);
    register_setting('banana_rewards_options', 'banana_logo_url',        ['sanitize_callback' => 'esc_url_raw']);
    register_setting('banana_rewards_options', 'banana_bg_color',       ['sanitize_callback' => 'sanitize_hex_color', 'default' => '#f1f5f9']);
    register_setting('banana_rewards_options', 'banana_primary_color',   ['sanitize_callback' => 'sanitize_hex_color', 'default' => '#e02020']);
    register_setting('banana_rewards_options', 'banana_dark_color',      ['sanitize_callback' => 'sanitize_hex_color', 'default' => '#b91414']);
    // System
    register_setting('banana_rewards_options', 'banana_profile_icon',    ['sanitize_callback' => 'sanitize_text_field', 'default' => '🍌']);
    register_setting('banana_rewards_options', 'banana_points_label',    ['sanitize_callback' => 'sanitize_text_field', 'default' => 'แต้ม']);
    // Integrations
    register_setting('banana_rewards_options', 'banana_tg_bot_token',    ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('banana_rewards_options', 'banana_tg_purchasing_id',['sanitize_callback' => 'sanitize_text_field']);
    register_setting('banana_rewards_options', 'banana_tg_admin_id',     ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('banana_rewards_options', 'banana_fb_pixel_id',     ['sanitize_callback' => 'sanitize_text_field']);
    register_setting('banana_rewards_options', 'banana_fb_access_token', ['sanitize_callback' => 'sanitize_text_field']);
});

function banana_rewards_settings_page() {
    if (!current_user_can('manage_options')) wp_die('Access denied');
    $primary = get_option('banana_primary_color', '#e02020');
    $dark    = get_option('banana_dark_color',    '#b91414');
    ?>
    <div class="wrap">
        <h1>🍌 Banana Premium Rewards — ตั้งค่า</h1>
        <?php settings_errors(); ?>
        <?php if (defined('BANANA_TG_BOT_TOKEN') || defined('BANANA_FB_PIXEL_ID')): ?>
        <div class="notice notice-info"><p>✅ ตรวจพบค่า <code>define()</code> ใน <strong>wp-config.php</strong> — ค่าในนั้นจะ override ค่าที่บันทึกในหน้านี้</p></div>
        <?php endif; ?>

        <form method="post" action="options.php">
            <?php settings_fields('banana_rewards_options'); ?>

            <h2>🎨 Branding & ธีมสี</h2>
            <table class="form-table">
                <tr>
                    <th>ชื่อแบรนด์</th>
                    <td>
                        <input type="text" name="banana_brand_name"
                               value="<?php echo esc_attr(get_option('banana_brand_name', 'Premium Rewards')); ?>"
                               class="regular-text" placeholder="Premium Rewards" />
                        <p class="description">ชื่อที่แสดงใน Navbar และหัวเว็บ</p>
                    </td>
                </tr>
                <tr>
                    <th>Logo URL</th>
                    <td>
                        <input type="url" name="banana_logo_url"
                               value="<?php echo esc_attr(get_option('banana_logo_url', '')); ?>"
                               class="regular-text" placeholder="https://yoursite.com/wp-content/uploads/logo.png" />
                        <p class="description">URL รูป logo (PNG/SVG แนะนำ height 36px) — ถ้าไม่ใส่จะแสดง emoji 🍌 แทน</p>
                        <?php $logo = get_option('banana_logo_url',''); if($logo): ?>
                        <br><img src="<?php echo esc_url($logo); ?>" style="max-height:48px;margin-top:8px;border:1px solid #ddd;padding:4px;border-radius:4px;" />
                        <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <th>สีหลัก</th>
                    <td>
                        <input type="color" name="banana_primary_color"
                               value="<?php echo esc_attr($primary); ?>"
                               style="width:60px;height:36px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
                        <input type="text" id="primary_color_text"
                               value="<?php echo esc_attr($primary); ?>"
                               style="width:100px;margin-left:8px;font-family:monospace;" maxlength="7"
                               oninput="document.querySelector('[name=banana_primary_color]').value=this.value" />
                        <p class="description">สีปุ่ม, navbar, ไฮไลต์ (เช่น #e02020 = แดง, #1a56db = น้ำเงิน, #047857 = เขียว)</p>
                    </td>
                </tr>
                <tr>
                    <th>สีเข้ม (Hover)</th>
                    <td>
                        <input type="color" name="banana_dark_color"
                               value="<?php echo esc_attr($dark); ?>"
                               style="width:60px;height:36px;cursor:pointer;border:1px solid #ddd;border-radius:4px;" />
                        <input type="text"
                               value="<?php echo esc_attr($dark); ?>"
                               style="width:100px;margin-left:8px;font-family:monospace;" maxlength="7"
                               oninput="document.querySelector('[name=banana_dark_color]').value=this.value" />
                        <p class="description">สีเข้มกว่าสีหลัก ใช้ตอน hover (แนะนำ: เอาสีหลักมาทำให้เข้มขึ้น ~20%)</p>
                    </td>
                </tr>
            </table>
            <div style="margin:8px 0 24px;padding:16px 20px;background:#f9fafb;border-radius:8px;border:1px solid #e5e7eb;max-width:500px;">
                <strong>ตัวอย่าง Navbar:</strong><br><br>
                <div id="navbar-preview" style="background:<?php echo esc_attr($primary); ?>;padding:10px 20px;border-radius:8px;color:#fff;display:flex;align-items:center;gap:16px;font-family:sans-serif;">
                    <span style="font-size:18px;font-weight:700;" id="preview-brand">
                        <?php $logo=get_option('banana_logo_url',''); echo $logo ? '<img src="'.esc_url($logo).'" style="height:28px;vertical-align:middle;" />' : '🍌'; ?>
                        <?php echo esc_html(get_option('banana_brand_name','Premium Rewards')); ?>
                    </span>
                    <span style="margin-left:auto;background:rgba(255,255,255,.2);padding:4px 14px;border-radius:20px;font-size:13px;">⭐ 1,250 แต้ม</span>
                </div>
                <script>
                document.querySelector('[name=banana_primary_color]').addEventListener('input',function(){
                    document.getElementById('navbar-preview').style.background=this.value;
                    document.getElementById('primary_color_text').value=this.value;
                });
                </script>
            </div>

            <h2>📱 Telegram</h2>
            <table class="form-table">
                <tr>
                    <th>Bot Token</th>
                    <td><input type="password" name="banana_tg_bot_token" value="<?php echo esc_attr(get_option('banana_tg_bot_token')); ?>" class="regular-text" placeholder="110xxxxxxx:AAxxxxxxxxxxxxxxxx" /><p class="description">ได้จาก @BotFather บน Telegram</p></td>
                </tr>
                <tr>
                    <th>Group จัดซื้อ (Chat ID)</th>
                    <td><input type="text" name="banana_tg_purchasing_id" value="<?php echo esc_attr(get_option('banana_tg_purchasing_id')); ?>" class="regular-text" placeholder="-100xxxxxxxxxx" /></td>
                </tr>
                <tr>
                    <th>Group แอดมิน (Chat ID)</th>
                    <td><input type="text" name="banana_tg_admin_id" value="<?php echo esc_attr(get_option('banana_tg_admin_id')); ?>" class="regular-text" placeholder="-100xxxxxxxxxx" /></td>
                </tr>
            </table>

            <h2>📊 Facebook Conversions API</h2>
            <table class="form-table">
                <tr>
                    <th>Pixel ID</th>
                    <td><input type="text" name="banana_fb_pixel_id" value="<?php echo esc_attr(get_option('banana_fb_pixel_id')); ?>" class="regular-text" /></td>
                </tr>
                <tr>
                    <th>Access Token</th>
                    <td><input type="password" name="banana_fb_access_token" value="<?php echo esc_attr(get_option('banana_fb_access_token')); ?>" class="regular-text" placeholder="EAAxxxxxxxxxxxxxxxx..." /></td>
                </tr>
            </table>

            <?php submit_button('💾 บันทึกการตั้งค่า'); ?>
        </form>
    </div>
    <?php
}

// ── Fallback: load config from DB if not defined in wp-config ─────
add_action('plugins_loaded', function () {
    if (!defined('BANANA_TG_BOT_TOKEN')     && ($v = get_option('banana_tg_bot_token')))     define('BANANA_TG_BOT_TOKEN',     $v);
    if (!defined('BANANA_TG_PURCHASING_ID') && ($v = get_option('banana_tg_purchasing_id'))) define('BANANA_TG_PURCHASING_ID', $v);
    if (!defined('BANANA_TG_ADMIN_ID')      && ($v = get_option('banana_tg_admin_id')))      define('BANANA_TG_ADMIN_ID',      $v);
    if (!defined('BANANA_FB_PIXEL_ID')      && ($v = get_option('banana_fb_pixel_id')))      define('BANANA_FB_PIXEL_ID',      $v);
    if (!defined('BANANA_FB_ACCESS_TOKEN')  && ($v = get_option('banana_fb_access_token')))  define('BANANA_FB_ACCESS_TOKEN',  $v);
}, 5);

// ── Branding helpers ───────────────────────────────────────────────
function banana_get_brand_name()    { return get_option('banana_brand_name', 'Premium Rewards'); }
function banana_get_logo_url()      { return get_option('banana_logo_url', ''); }
function banana_get_primary_color() { return get_option('banana_primary_color', '#e02020'); }
function banana_get_dark_color()    { return get_option('banana_dark_color', '#b91414'); }
function banana_get_profile_icon()  { return get_option('banana_profile_icon', '🍌'); }
function banana_get_points_label()  { return get_option('banana_points_label', 'แต้ม'); }

function banana_navbar_logo() {
    $logo = banana_get_logo_url();
    $name = esc_html(banana_get_brand_name());
    if ($logo) {
        return '<img src="' . esc_url($logo) . '" alt="' . $name . '" style="height:34px;vertical-align:middle;margin-right:8px;" /> ' . $name;
    }
    return '🍌 ' . $name;
}

// ── Inject dynamic CSS variables (colors) into front-end ──────────
add_action('wp_head', function () {
    $primary = sanitize_hex_color(get_option('banana_primary_color', '#e02020'));
    $dark    = sanitize_hex_color(get_option('banana_dark_color',    '#b91414'));
    // Derive light version (hex → rgba)
    list($r,$g,$b) = sscanf($primary, '#%02x%02x%02x');
    $light = "rgba($r,$g,$b,0.08)";
    $mid   = "rgba($r,$g,$b,0.35)";
    $bg = get_option('banana_bg_color', '#f1f5f9');
    echo "<style>:root{--red:$primary;--red-dark:$dark;--red-light:$light;--red-mid:$mid;--bg-color:$bg;}</style>\n";
});
