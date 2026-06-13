<?php
/**
 * BANANA_Database
 * สร้างตารางทั้งหมด 11 ตาราง
 *
 * 1.  banana_customers
 * 2.  banana_customer_addresses
 * 3.  banana_products
 * 4.  banana_orders
 * 5.  banana_point_logs
 * 6.  banana_log_admin
 * 7.  banana_log_address_edit
 * 8.  banana_log_password
 * 9.  banana_banners
 * 10. banana_admins
 * 11. banana_flash_sales  (แยกออกจาก products เพื่อง่ายต่อการจัดการ)
 */
class BANANA_Database {

    public static function create_tables() {
        global $wpdb;
        $c = $wpdb->get_charset_collate(); // utf8mb4_unicode_ci
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';

        // ═══════════════════════════════════════════════════
        // 1. CUSTOMERS
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_customers (
            id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,

            -- Login
            username            VARCHAR(100) NOT NULL UNIQUE COMMENT 'username ที่ใช้ login',
            password            VARCHAR(255) NOT NULL       COMMENT 'bcrypt hash, default = เบอร์โทร',

            -- ข้อมูลส่วนตัว
            full_name           VARCHAR(200) DEFAULT ''     COMMENT 'ชื่อ-นามสกุล',
            gender              ENUM('male','female','other','') DEFAULT '' COMMENT 'เพศ',
            birthday            DATE         DEFAULT NULL   COMMENT 'วันเกิด',
            phone               VARCHAR(20)  DEFAULT ''     COMMENT 'เบอร์โทร (อาจซ้ำกับ username)',
            email               VARCHAR(200) DEFAULT ''     COMMENT 'อีเมล',

            -- แต้ม
            total_points        DECIMAL(12,2) NOT NULL DEFAULT 0  COMMENT 'แต้มคงเหลือ',
            points_expire_at    DATE          DEFAULT NULL         COMMENT 'วันหมดอายุแต้ม (ต่ออายุทุกครั้งที่ได้/ใช้แต้ม)',
            max_updated_date_point DATE       DEFAULT NULL         COMMENT 'วันที่ได้รับแต้มล่าสุด',
            notify_date         DATE          DEFAULT NULL         COMMENT 'วันที่ควรเตือน (admin download ทำ marketing)',

            -- สถานะ & วันที่
            is_profile_complete TINYINT(1)   NOT NULL DEFAULT 0,
            active              TINYINT(1)   NOT NULL DEFAULT 1   COMMENT '1=เข้าสู่ระบบได้, 0=ถูกปิด',
            registered_at       DATETIME     DEFAULT NULL          COMMENT 'วันลงทะเบียนครั้งแรก (stamp ครั้งเดียว)',
            last_login_at       DATETIME     DEFAULT NULL          COMMENT 'login ครั้งล่าสุด',
            created_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

            INDEX idx_username  (username),
            INDEX idx_phone     (phone),
            INDEX idx_expire    (points_expire_at),
            INDEX idx_notify    (notify_date),
            INDEX idx_active    (active)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 2. CUSTOMER ADDRESSES (สูงสุด 5 ที่อยู่ต่อคน)
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_customer_addresses (
            id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            customer_id     BIGINT UNSIGNED NOT NULL,

            label           VARCHAR(100) DEFAULT ''   COMMENT 'ชื่อเรียก เช่น บ้าน, ที่ทำงาน',
            recipient_name  VARCHAR(200) DEFAULT ''   COMMENT 'ชื่อผู้รับ',
            recipient_phone VARCHAR(20)  DEFAULT ''   COMMENT 'เบอร์โทรผู้รับ',
            address_detail  VARCHAR(500) DEFAULT ''   COMMENT 'บ้านเลขที่, หมู่, ซอย, ถนน',
            subdistrict     VARCHAR(100) DEFAULT ''   COMMENT 'ตำบล/แขวง',
            district        VARCHAR(100) DEFAULT ''   COMMENT 'อำเภอ/เขต',
            province        VARCHAR(100) DEFAULT ''   COMMENT 'จังหวัด',
            zipcode         VARCHAR(10)  DEFAULT ''   COMMENT 'รหัสไปรษณีย์',

            is_default      TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ที่อยู่หลัก (1 ใน 5)',
            created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

            INDEX idx_customer (customer_id),
            FOREIGN KEY (customer_id) REFERENCES {$wpdb->prefix}banana_customers(id) ON DELETE CASCADE
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 3. PRODUCTS
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_products (
            id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            item_id         VARCHAR(50)  DEFAULT ''   COMMENT 'ItemID จาก Google Sheet เดิม',
            category        VARCHAR(200) DEFAULT ''   COMMENT 'หมวดหมู่',
            name            VARCHAR(500) NOT NULL     COMMENT 'ชื่อสินค้า',
            points          DECIMAL(12,2) NOT NULL DEFAULT 0 COMMENT 'ราคาปกติ (แต้ม)',
            stock           INT          NOT NULL DEFAULT 0,
            detail          TEXT         DEFAULT ''   COMMENT 'รายละเอียดสินค้า',
            image_url       VARCHAR(1000) DEFAULT ''  COMMENT 'รูปหลัก',
            sample_image_url VARCHAR(1000) DEFAULT '' COMMENT 'รูปตัวอย่าง',
            item_value      DECIMAL(12,2) DEFAULT 0   COMMENT 'มูลค่าสินค้าจริง (บาท)',
            expires_at      DATE         DEFAULT NULL  COMMENT 'วันหมดอายุสินค้า',

            -- Flash Sale
            is_flash_sale       TINYINT(1) NOT NULL DEFAULT 0,
            flash_price         DECIMAL(12,2) DEFAULT NULL  COMMENT 'ราคา Flash Sale (แต้ม)',
            flash_start_at      DATETIME DEFAULT NULL,
            flash_end_at        DATETIME DEFAULT NULL,
            flash_quota         INT      DEFAULT NULL        COMMENT 'โควต้า null = ไม่จำกัด',
            flash_redeemed      INT      NOT NULL DEFAULT 0  COMMENT 'แลกไปแล้วกี่ชิ้น',

            -- Telegram Notification (tick แยกกลุ่ม)
            notify_purchasing   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'แจ้งกลุ่มจัดซื้อ',
            notify_admin_group  TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'แจ้งกลุ่มแอดมิน',

            is_active       TINYINT(1)   NOT NULL DEFAULT 1,
            sort_order      INT          NOT NULL DEFAULT 0,
            created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

            INDEX idx_category  (category),
            INDEX idx_active    (is_active),
            INDEX idx_expires   (expires_at),
            INDEX idx_flash     (is_flash_sale, flash_start_at, flash_end_at)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 4. ORDERS
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_orders (
            id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_number    VARCHAR(50)  NOT NULL UNIQUE COMMENT 'เช่น ORD1780904883575',
            customer_id     BIGINT UNSIGNED NOT NULL,
            username        VARCHAR(100) NOT NULL        COMMENT 'snapshot username ณ วันที่แลก',
            product_id      BIGINT UNSIGNED DEFAULT NULL,
            item_name       VARCHAR(500) NOT NULL        COMMENT 'snapshot ชื่อสินค้า',
            category        VARCHAR(200) DEFAULT ''      COMMENT 'snapshot หมวดหมู่',
            points_used     DECIMAL(12,2) NOT NULL,
            quantity        INT          NOT NULL DEFAULT 1,

            -- ที่อยู่จัดส่ง (snapshot แยกฟิลด์)
            address_label   VARCHAR(100) DEFAULT '',
            recipient_name  VARCHAR(200) DEFAULT '',
            recipient_phone VARCHAR(20)  DEFAULT '',
            address_detail  VARCHAR(500) DEFAULT '',
            subdistrict     VARCHAR(100) DEFAULT '',
            district        VARCHAR(100) DEFAULT '',
            province        VARCHAR(100) DEFAULT '',
            zipcode         VARCHAR(10)  DEFAULT '',

            -- สถานะ
            status          ENUM('pending','packing','shipped','cancelled')
                            NOT NULL DEFAULT 'pending'
                            COMMENT 'รอตรวจสอบ/กำลังแพ็ค/จัดส่งแล้ว/ยกเลิก',

            -- พัสดุ
            tracking_no     VARCHAR(200) DEFAULT '',
            tracking_link   VARCHAR(1000) DEFAULT '',

            -- หมายเหตุ
            customer_note   TEXT DEFAULT ''  COMMENT 'หมายเหตุจากลูกค้า',
            admin_note      TEXT DEFAULT ''  COMMENT 'หมายเหตุจากแอดมิน',

            is_flash_sale   TINYINT(1) NOT NULL DEFAULT 0,
            redeemed_at     DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at      DATETIME   NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

            INDEX idx_customer   (customer_id),
            INDEX idx_status     (status),
            INDEX idx_redeemed   (redeemed_at),
            INDEX idx_username   (username),
            FOREIGN KEY (customer_id) REFERENCES {$wpdb->prefix}banana_customers(id)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 5. POINT LOGS — ประวัติแต้มทุกรายการ
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_point_logs (
            id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            customer_id     BIGINT UNSIGNED NOT NULL,
            username        VARCHAR(100) NOT NULL        COMMENT 'snapshot',

            type            ENUM('earn','redeem','adjust','expire') NOT NULL
                            COMMENT 'ได้รับ/ใช้แลก/ปรับ/หมดอายุ',
            points          DECIMAL(12,2) NOT NULL       COMMENT 'บวก=ได้รับ, ลบ=ใช้/หมดอายุ',
            balance_after   DECIMAL(12,2) NOT NULL       COMMENT 'แต้มคงเหลือหลังรายการ',
            expire_date     DATE          DEFAULT NULL   COMMENT 'วันหมดอายุใหม่หลังรายการนี้',

            reference_id    BIGINT UNSIGNED DEFAULT NULL COMMENT 'order_id หรือ null',
            note            VARCHAR(500) DEFAULT ''      COMMENT 'หมายเหตุ',
            created_by      VARCHAR(100) DEFAULT 'system' COMMENT 'system หรือ username admin',
            created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_customer  (customer_id),
            INDEX idx_type      (type),
            INDEX idx_created   (created_at),
            FOREIGN KEY (customer_id) REFERENCES {$wpdb->prefix}banana_customers(id)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 6. LOG ADMIN — แอดมินจัดการ Order
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_log_admin (
            id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_id        BIGINT UNSIGNED NOT NULL,
            admin_username  VARCHAR(100) NOT NULL        COMMENT 'snapshot ชื่อแอดมิน',
            customer_id     BIGINT UNSIGNED DEFAULT NULL,
            customer_username VARCHAR(100) DEFAULT ''   COMMENT 'snapshot ชื่อลูกค้า',
            order_id        BIGINT UNSIGNED DEFAULT NULL,
            order_number    VARCHAR(50)  DEFAULT '',

            action          VARCHAR(100) NOT NULL        COMMENT 'เช่น update_status, update_tracking',
            field_changed   VARCHAR(100) DEFAULT ''      COMMENT 'ฟิลด์ที่เปลี่ยน',
            old_value       TEXT DEFAULT ''              COMMENT 'ค่าเดิม',
            new_value       TEXT DEFAULT ''              COMMENT 'ค่าใหม่',
            note            VARCHAR(500) DEFAULT '',

            created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_admin    (admin_id),
            INDEX idx_order    (order_id),
            INDEX idx_customer (customer_id),
            INDEX idx_created  (created_at)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 7. LOG ADDRESS EDIT — ลูกค้าแก้ที่อยู่จัดส่ง
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_log_address_edit (
            id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            order_id        BIGINT UNSIGNED NOT NULL,
            order_number    VARCHAR(50)  NOT NULL,
            customer_id     BIGINT UNSIGNED NOT NULL,
            customer_username VARCHAR(100) NOT NULL,

            -- ที่อยู่เดิม
            old_address_label   VARCHAR(100) DEFAULT '',
            old_address_detail  VARCHAR(500) DEFAULT '',
            old_subdistrict     VARCHAR(100) DEFAULT '',
            old_district        VARCHAR(100) DEFAULT '',
            old_province        VARCHAR(100) DEFAULT '',
            old_zipcode         VARCHAR(10)  DEFAULT '',
            old_note            TEXT         DEFAULT '',

            -- ที่อยู่ใหม่
            new_address_label   VARCHAR(100) DEFAULT '',
            new_address_detail  VARCHAR(500) DEFAULT '',
            new_subdistrict     VARCHAR(100) DEFAULT '',
            new_district        VARCHAR(100) DEFAULT '',
            new_province        VARCHAR(100) DEFAULT '',
            new_zipcode         VARCHAR(10)  DEFAULT '',
            new_note            TEXT         DEFAULT '',

            edited_at       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_order    (order_id),
            INDEX idx_customer (customer_id),
            FOREIGN KEY (order_id)    REFERENCES {$wpdb->prefix}banana_orders(id),
            FOREIGN KEY (customer_id) REFERENCES {$wpdb->prefix}banana_customers(id)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 8. LOG PASSWORD — แอดมินรีเซ็ตรหัสผ่าน
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_log_password (
            id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_id            BIGINT UNSIGNED NOT NULL,
            admin_username      VARCHAR(100) NOT NULL   COMMENT 'แอดมินที่ทำรายการ',
            customer_id         BIGINT UNSIGNED NOT NULL,
            customer_username   VARCHAR(100) NOT NULL   COMMENT 'ลูกค้าที่ถูกรีเซ็ต',
            note                VARCHAR(500) DEFAULT ''  COMMENT 'เหตุผล',
            created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            -- ไม่เก็บรหัสผ่านเก่า/ใหม่ด้วยเหตุผลด้านความปลอดภัย

            INDEX idx_admin    (admin_id),
            INDEX idx_customer (customer_id),
            INDEX idx_created  (created_at)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 9. LOG PRODUCTS — แอดมินจัดการสินค้า
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_log_products (
            id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_id        BIGINT UNSIGNED NOT NULL,
            admin_username  VARCHAR(100) NOT NULL   COMMENT 'แอดมินที่ทำรายการ',
            action          VARCHAR(50)  NOT NULL   COMMENT 'add, update, delete, import',
            product_id      BIGINT UNSIGNED DEFAULT 0,
            product_name    VARCHAR(200) DEFAULT '' COMMENT 'snapshot ชื่อสินค้า',
            detail          TEXT,
            created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_admin   (admin_id),
            INDEX idx_product (product_id),
            INDEX idx_created (created_at)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 10. BANNERS
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_banners (
            id          BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            title       VARCHAR(300) DEFAULT '',
            image_url   VARCHAR(1000) NOT NULL,
            link_url    VARCHAR(1000) DEFAULT '',
            start_at    DATETIME DEFAULT NULL   COMMENT 'เวลาเริ่มแสดง (null = แสดงเลย)',
            end_at      DATETIME DEFAULT NULL   COMMENT 'เวลาหยุดแสดง (null = ไม่มีกำหนด)',
            sort_order  INT      NOT NULL DEFAULT 0,
            is_active   TINYINT(1) NOT NULL DEFAULT 1,
            created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_active (is_active),
            INDEX idx_dates  (start_at, end_at)
        ) $c;");

        // ═══════════════════════════════════════════════════
        // 10. ADMINS
        // ═══════════════════════════════════════════════════
        dbDelta("CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_admins (
            id                  BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            username            VARCHAR(100) NOT NULL UNIQUE,
            password            VARCHAR(255) NOT NULL,
            full_name           VARCHAR(200) DEFAULT '',

            -- สิทธิ์หลัก
            is_superadmin          TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ทำได้ทุกอย่าง',

            -- ออเดอร์
            can_manage_orders      TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'เข้าหน้าออเดอร์ + จัดการ',
            perm_export_orders     TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Export ออเดอร์',

            -- สินค้า
            perm_products          TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'จัดการสินค้า',
            perm_export_products   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Export สินค้า',

            -- เติมแต้ม
            can_add_points         TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'เติมแต้ม',
            perm_points_deduct     TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'หักแต้ม',
            perm_points_import     TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Import CSV แต้ม',

            -- ลูกค้า
            can_manage_customers   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'จัดการลูกค้า',
            perm_export_customers  TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Export ลูกค้า',

            -- อื่นๆ
            perm_reset             TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'รีเซ็ตรหัสลูกค้า',
            perm_export_expiring   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Export แต้มใกล้หมด',
            perm_export_dashboard  TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Export ตาราง Dashboard',

            -- จัดการแอดมิน
            can_manage_admins      TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'จัดการแอดมิน (เพิ่ม/แก้/ลบ)',

            -- Log ระบบ
            perm_log_points        TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log แต้ม',
            perm_log_admin         TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log แอดมิน',
            perm_log_address       TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log แก้ที่อยู่',
            perm_log_password      TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log รีเซ็ตรหัส',
            perm_log_products      TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log จัดการสินค้า',

            -- ตั้งค่า
            perm_settings_brand    TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ตั้งค่า Branding & สี',
            perm_settings_banner   TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ตั้งค่า Banner',
            perm_settings_tg       TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ตั้งค่า Telegram',
            perm_settings_fb       TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ตั้งค่า Facebook CAPI',

            last_login_at       DATETIME DEFAULT NULL,
            status              ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,

            INDEX idx_username (username),
            INDEX idx_status   (status)
        ) $c;");

        // ── Seed superadmin (password: admin1234) ──────────
        $exists = $wpdb->get_var(
            "SELECT id FROM {$wpdb->prefix}banana_admins WHERE username = 'superadmin' LIMIT 1"
        );
        if (!$exists) {
            $wpdb->insert("{$wpdb->prefix}banana_admins", [
                'username'          => 'superadmin',
                'password'          => password_hash('admin1234', PASSWORD_DEFAULT),
                'full_name'         => 'Super Admin',
                'is_superadmin'     => 1,
                'can_manage_orders' => 1,
                'can_add_points'    => 1,
            ]);
        }
    }

    // ─────────────────────────────────────────────────────
    // Helper: ต่ออายุแต้ม (ใช้ค่าจาก wp_options)
    // เรียกทุกครั้งที่ลูกค้าได้รับหรือใช้แต้ม
    // ─────────────────────────────────────────────────────
    public static function renew_points_expiry($customer_id) {
        global $wpdb;
        $days        = max(1, (int) get_option('banana_points_expire_days', 90));
        $notify_days = max(1, $days - 30);
        $new_expire  = date('Y-m-d', strtotime("+{$days} days"));
        $notify_date = date('Y-m-d', strtotime("+{$notify_days} days"));
        $wpdb->update(
            "{$wpdb->prefix}banana_customers",
            [
                'points_expire_at' => $new_expire,
                'notify_date'      => $notify_date,
            ],
            ['id' => $customer_id]
        );
    }

    // ─────────────────────────────────────────────────────
    // Upgrade: เพิ่ม column ที่ขาด + ตารางที่ยังไม่มี
    // เรียกจาก plugins_loaded — มี version check ทำครั้งเดียว
    // ─────────────────────────────────────────────────────
    public static function maybe_upgrade_columns() {
        if ( version_compare( get_option('banana_db_version', '1.0'), '1.2', '>=' ) ) return;

        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $c = $wpdb->get_charset_collate();

        // ── 1. เพิ่ม column ที่ขาดใน banana_admins ──────
        $table    = $wpdb->prefix . 'banana_admins';
        $existing = $wpdb->get_col( "SHOW COLUMNS FROM `$table`" );

        $new_cols = [
            'perm_products'        => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'จัดการสินค้า'",
            'perm_export_products' => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Export สินค้า'",
            'perm_points_deduct'   => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'หักแต้ม'",
            'perm_points_import'   => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Import แต้ม'",
            'perm_log_points'      => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log แต้ม'",
            'perm_log_admin'       => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log แอดมิน'",
            'perm_log_address'     => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log ที่อยู่'",
            'perm_log_password'    => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log รหัสผ่าน'",
            'perm_log_products'    => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'Log จัดการสินค้า'",
            'perm_settings_brand'  => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ตั้งค่า Branding'",
            'perm_settings_banner' => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ตั้งค่า Banner'",
            'perm_settings_tg'     => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ตั้งค่า Telegram'",
            'perm_settings_fb'     => "TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'ตั้งค่า Facebook'",
        ];
        foreach ( $new_cols as $col => $def ) {
            if ( ! in_array( $col, $existing ) ) {
                $wpdb->query( "ALTER TABLE `$table` ADD COLUMN `$col` $def" );
            }
        }

        // ── 2. สร้างตาราง banana_log_products ถ้าไม่มี ─
        dbDelta( "CREATE TABLE IF NOT EXISTS {$wpdb->prefix}banana_log_products (
            id              BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            admin_id        BIGINT UNSIGNED NOT NULL,
            admin_username  VARCHAR(100) NOT NULL,
            action          VARCHAR(50)  NOT NULL   COMMENT 'add, update, delete, import',
            product_id      BIGINT UNSIGNED DEFAULT 0,
            product_name    VARCHAR(200) DEFAULT '' COMMENT 'snapshot ชื่อสินค้า',
            detail          TEXT,
            created_at      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_admin   (admin_id),
            INDEX idx_product (product_id),
            INDEX idx_created (created_at)
        ) $c;" );

        update_option( 'banana_db_version', '1.2' );
    }
}
