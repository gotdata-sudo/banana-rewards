# 🚀 Banana Premium Rewards v2 — คู่มือติดตั้ง

## โครงสร้างไฟล์ทั้งหมด

```
banana-rewards/
├── banana-rewards.php
├── includes/
│   ├── class-database.php       ← 10 ตาราง SQL
│   ├── class-auth.php           ← Login / Session
│   ├── class-customer.php       ← Profile + Saved Addresses
│   ├── class-shop.php           ← สินค้า + Flash Sale
│   ├── class-order.php          ← แลกของ + ประวัติ
│   ├── class-admin.php          ← Dashboard + Logs + Export
│   └── class-integrations.php  ← Telegram + FB CAPI
├── templates/
│   ├── login.php
│   ├── profile.php
│   ├── shop.php
│   ├── orders.php
│   └── admin/dashboard.php
└── assets/
    ├── css/style.css
    ├── js/app.js
    └── data/thailand-address.json   ← ข้อมูลที่อยู่ไทย (ต้อง download)
```

---

## ตาราง SQL ที่สร้างอัตโนมัติ (10 ตาราง)

| ตาราง | คำอธิบาย |
|---|---|
| `jl88_customers` | ลูกค้าทั้งหมด + แต้ม + วันหมดอายุ |
| `jl88_customer_addresses` | ที่อยู่บันทึกไว้ (สูงสุด 5/คน) |
| `jl88_products` | สินค้า + Flash Sale + Noti Telegram |
| `banana_orders` | ออเดอร์ + snapshot ที่อยู่แยก 6 ฟิลด์ |
| `jl88_point_logs` | ประวัติแต้มทุก transaction |
| `jl88_log_admin` | แอดมินจัดการ Order |
| `jl88_log_address_edit` | ลูกค้าแก้ที่อยู่จัดส่ง |
| `jl88_log_password` | รีเซ็ตรหัสผ่าน |
| `jl88_banners` | แบนเนอร์ตั้งเวลา |
| `banana_admins` | แอดมิน + สิทธิ์ย่อย |

---

## ขั้นตอนติดตั้ง

### 1. WordPress Hosting
ต้องการ: PHP 8.0+, MySQL 5.7+ / MariaDB 10.3+, WordPress 6.0+

### 2. ติดตั้ง Plugin
1. Zip โฟลเดอร์ `banana-rewards/`
2. WP Admin → Plugins → Add New → Upload Plugin → Activate
3. ระบบสร้างตารางอัตโนมัติ พร้อม superadmin

### 3. Download ข้อมูลที่อยู่ไทย
```bash
# วางไฟล์ที่นี่
wp-content/plugins/banana-rewards/assets/data/thailand-address.json
```
Download ได้จาก: https://github.com/earthchie/jquery.Thailand.js/tree/master/jquery.Thailand.js/database

### 4. wp-config.php — เพิ่มก่อน `/* That's all */`
```php
// Telegram
define('BANANA_TG_BOT_TOKEN',     'YOUR_BOT_TOKEN');
define('BANANA_TG_PURCHASING_ID', '-100YOUR_GROUP_PURCHASING');  // กลุ่มจัดซื้อ
define('BANANA_TG_ADMIN_ID',      '-100YOUR_GROUP_ADMIN');       // กลุ่มแอดมิน

// Facebook CAPI
define('BANANA_FB_PIXEL_ID',       'YOUR_PIXEL_ID');
define('BANANA_FB_ACCESS_TOKEN',   'YOUR_ACCESS_TOKEN');
```

### 5. เพิ่มใน wp_localize_script (plugin ทำให้อัตโนมัติแล้ว)
เพิ่ม addressDataUrl ใน bananaAjax (แก้ใน banana-rewards.php):
```php
'addressDataUrl' => BANANA_URL . 'assets/data/thailand-address.json',
```

### 6. สร้างหน้า WordPress

| หน้า | URL | Shortcode |
|---|---|---|
| Login | /login | `[banana_login]` |
| ร้านค้า | /shop | `[banana_shop]` |
| โปรไฟล์ | /profile | `[banana_profile]` |
| ประวัติ | /orders | `[banana_orders]` |
| Admin | /admin-dashboard | `[banana_admin]` |

---

## Import ลูกค้าจาก Google Sheet

```php
<?php
// import-customers.php — รัน 1 ครั้งผ่าน browser หรือ WP-CLI
// วาง CSV ไว้ที่ wp-content/uploads/customers.csv
// คอลัมน์: username, total_points, full_name, phone, email,
//          gender, birthday, address_detail, subdistrict,
//          district, province, zipcode, active

require_once('wp-load.php');
global $wpdb;

$csv    = array_map('str_getcsv', file(ABSPATH . 'wp-content/uploads/customers.csv'));
$header = array_shift($csv);
$count  = 0;

foreach ($csv as $row) {
    if (empty($row[0])) continue;

    $username = trim($row[0]);
    $exists   = $wpdb->get_var($wpdb->prepare(
        "SELECT id FROM {$wpdb->prefix}jl88_customers WHERE username = %s", $username));
    if ($exists) continue;

    // วันหมดอายุแต้ม = วันที่ import + 3 เดือน (หรือตาม max_updated_date_point)
    $expire = date('Y-m-d', strtotime('+3 months'));
    $notify = date('Y-m-d', strtotime('+2 months'));

    $wpdb->insert("{$wpdb->prefix}jl88_customers", [
        'username'             => $username,
        'password'             => password_hash($row[2] ?? $username, PASSWORD_DEFAULT),
        'total_points'         => (float)  ($row[1]  ?? 0),
        'full_name'            => trim($row[2]  ?? ''),
        'phone'                => trim($row[3]  ?? ''),
        'email'                => trim($row[4]  ?? ''),
        'gender'               => trim($row[5]  ?? ''),
        'birthday'             => trim($row[6]  ?? '') ?: null,
        'address_detail'       => trim($row[7]  ?? ''),
        'subdistrict'          => trim($row[8]  ?? ''),
        'district'             => trim($row[9]  ?? ''),
        'province'             => trim($row[10] ?? ''),
        'zipcode'              => trim($row[11] ?? ''),
        'active'               => (int) ($row[12] ?? 1),
        'points_expire_at'     => $expire,
        'notify_date'          => $notify,
        'is_profile_complete'  => !empty($row[2]) ? 1 : 0,
        'registered_at'        => current_time('mysql'),
    ]);
    $count++;
}

echo "Import เสร็จสิ้น! เพิ่มลูกค้าใหม่ $count คน";
```

---

## Login เริ่มต้น

| บทบาท | Username | Password |
|---|---|---|
| Superadmin | superadmin / admin1234 |

> ⚠️ เปลี่ยนรหัสผ่านทันทีหลังติดตั้ง!

---

## กฎการทำงานสำคัญ

- **แต้มหมดอายุ 3 เดือน** — ต่ออายุอัตโนมัติทุกครั้งที่ได้รับหรือใช้แต้ม
- **วันเตือน** = วันหมดอายุ - 1 เดือน (admin download ทำ marketing)
- **Saved Addresses** สูงสุด 5 ที่อยู่ต่อลูกค้า, ที่อยู่แรก = default อัตโนมัติ
- **แก้ที่อยู่ Order** ได้เฉพาะ status = `pending` เท่านั้น
- **Flash Sale** เช็คโควต้า + เวลา ณ วินาทีที่กดแลก (ไม่ใช่ตอนโหลดหน้า)
- **Telegram** ส่งตาม tick `notify_purchasing` และ `notify_admin_group` ของสินค้านั้น
- **Auto-poll** orders ทุก 15 วินาที เฉพาะตอนอยู่ที่ Tab Orders เท่านั้น
