<?php /* Template: Admin Dashboard v2 */ ?>
<!-- โหลด Chart.js -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<!-- โหลด SheetJS (Export Excel) -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>

<!-- Mobile header bar (แสดงเฉพาะ ≤640px ผ่าน CSS) -->
<div id="admin-mobile-header">
    <button id="admin-mobile-ham" aria-label="เปิดเมนู">&#9776;</button>
    <span id="admin-mobile-title"><?php echo esc_html(banana_get_brand_name()); ?> Admin</span>
</div>
<div id="admin-mobile-overlay"></div>

<div id="banana-admin-wrap" style="display:flex;min-height:100vh;">

    <!-- ─── Sidebar ─── -->
    <div class="admin-sidebar" id="admin-sidebar">
        <div class="sidebar-logo">
            <span class="sidebar-logo-icon">⚙️</span>
            <span class="sidebar-logo-text"><?php echo esc_html(banana_get_brand_name()); ?> Admin</span>
            <button class="sidebar-toggle" id="sidebar-toggle" title="ย่อ/ขยาย">&#9776;</button>
        </div>

        <div class="sidebar-user">
            <div class="sidebar-avatar">👤</div>
            <div class="sidebar-user-info">
                <div class="sidebar-username"><?= esc_html($admin['full_name'] ?: $admin['username']) ?></div>
                <div class="sidebar-role"><?= $admin['is_superadmin'] ? 'Superadmin' : 'Admin' ?></div>
            </div>
        </div>

        <nav class="sidebar-nav">
            <a href="#" class="sidebar-item active" data-tab="dashboard" data-tooltip="Dashboard">
                <span class="sidebar-icon">📊</span>
                <span class="sidebar-label">Dashboard</span>
            </a>

            <?php if ($admin['is_superadmin'] || !empty($admin['can_manage_orders'])): ?>
            <a href="#" class="sidebar-item" data-tab="orders" data-tooltip="ออเดอร์">
                <span class="sidebar-icon">📦</span>
                <span class="sidebar-label">ออเดอร์</span>
                <span id="new-order-badge" class="sidebar-badge" style="display:none;">0</span>
            </a>
            <?php endif; ?>

            <?php if ($admin['is_superadmin'] || !empty($admin['perm_products'])): ?>
            <a href="#" class="sidebar-item" data-tab="products" data-tooltip="จัดการสินค้า">
                <span class="sidebar-icon">🎁</span>
                <span class="sidebar-label">จัดการสินค้า</span>
            </a>
            <?php endif; ?>

            <?php if ($admin['is_superadmin'] || !empty($admin['can_add_points'])): ?>
            <a href="#" class="sidebar-item" data-tab="points" data-tooltip="เติมแต้ม">
                <span class="sidebar-icon">💎</span>
                <span class="sidebar-label">เติมแต้ม</span>
            </a>
            <?php endif; ?>

            <?php if ($admin['is_superadmin'] || !empty($admin['can_manage_customers'])): ?>
            <a href="#" class="sidebar-item" data-tab="customers" data-tooltip="จัดการลูกค้า">
                <span class="sidebar-icon">👥</span>
                <span class="sidebar-label">จัดการลูกค้า</span>
            </a>
            <?php endif; ?>

            <?php if ($admin['is_superadmin'] || !empty($admin['perm_reset'])): ?>
            <a href="#" class="sidebar-item" data-tab="reset-pass" data-tooltip="รีเซ็ตรหัส">
                <span class="sidebar-icon">🔑</span>
                <span class="sidebar-label">รีเซ็ตรหัส</span>
            </a>
            <?php endif; ?>

            <?php if ($admin['is_superadmin'] || !empty($admin['perm_export_expiring'])): ?>
            <a href="#" class="sidebar-item" data-tab="expiring" data-tooltip="Export แต้มใกล้หมด">
                <span class="sidebar-icon">📤</span>
                <span class="sidebar-label">Export แต้มใกล้หมด</span>
            </a>
            <?php endif; ?>

            <?php if ($admin['is_superadmin'] || !empty($admin['can_manage_admins'])): ?>
            <div class="sidebar-divider"></div>
            <a href="#" class="sidebar-item" data-tab="admins" data-tooltip="จัดการแอดมิน">
                <span class="sidebar-icon">👮</span>
                <span class="sidebar-label">จัดการแอดมิน</span>
            </a>
            <?php endif; ?>

            <?php $has_any_log = $admin['is_superadmin'] || !empty($admin['perm_log_points']) || !empty($admin['perm_log_admin']) || !empty($admin['perm_log_address']) || !empty($admin['perm_log_password']) || !empty($admin['perm_log_products']); ?>
            <?php if ($has_any_log): ?>
            <div class="sidebar-group">
                <a href="#" class="sidebar-item sidebar-group-toggle" data-group="logs" data-tooltip="Log ระบบ">
                    <span class="sidebar-icon">📋</span>
                    <span class="sidebar-label">Log ระบบ</span>
                    <span class="sidebar-arrow">›</span>
                </a>
                <div class="sidebar-submenu" id="submenu-logs">
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_log_points'])): ?><a href="#" class="sidebar-subitem" data-tab="log-points">⭐ แต้ม</a><?php endif; ?>
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_log_admin'])): ?><a href="#" class="sidebar-subitem" data-tab="log-admin">🛠️ แอดมิน</a><?php endif; ?>
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_log_address'])): ?><a href="#" class="sidebar-subitem" data-tab="log-address">📍 แก้ที่อยู่</a><?php endif; ?>
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_log_password'])): ?><a href="#" class="sidebar-subitem" data-tab="log-password">🔑 รีเซ็ตรหัส</a><?php endif; ?>
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_log_products'])): ?><a href="#" class="sidebar-subitem" data-tab="log-products">🎁 จัดการสินค้า</a><?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
            <?php $has_any_settings = $admin['is_superadmin'] || !empty($admin['perm_settings_brand']) || !empty($admin['perm_settings_banner']) || !empty($admin['perm_settings_tg']) || !empty($admin['perm_settings_fb']); ?>
            <?php if ($has_any_settings): ?>
            <div class="sidebar-group">
                <a href="#" class="sidebar-item sidebar-group-toggle" data-group="settings" data-tooltip="ตั้งค่า">
                    <span class="sidebar-icon">⚙️</span>
                    <span class="sidebar-label">ตั้งค่า</span>
                    <span class="sidebar-arrow">›</span>
                </a>
                <div class="sidebar-submenu" id="submenu-settings">
                    <?php if ($admin['is_superadmin']): ?><a href="#" class="sidebar-subitem" data-tab="settings-system">⚙️ ตั้งค่าระบบ</a><?php endif; ?>
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_settings_brand'])): ?><a href="#" class="sidebar-subitem" data-tab="settings-brand">🎨 Branding & สี</a><?php endif; ?>
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_settings_banner'])): ?><a href="#" class="sidebar-subitem" data-tab="settings-banner">🖼️ Banner</a><?php endif; ?>
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_settings_tg'])): ?><a href="#" class="sidebar-subitem" data-tab="settings-tg">📱 Telegram</a><?php endif; ?>
                    <?php if ($admin['is_superadmin'] || !empty($admin['perm_settings_fb'])): ?><a href="#" class="sidebar-subitem" data-tab="settings-fb">📊 Facebook CAPI</a><?php endif; ?>
                </div>
            </div>
            <?php endif; ?>
        </nav>

        <div class="sidebar-footer">
            <a href="#" id="admin-logout" class="sidebar-logout">
                <span class="sidebar-icon">🚪</span>
                <span class="sidebar-label">ออกจากระบบ</span>
            </a>
        </div>
    </div>

    <!-- ─── Main Content ─── -->
    <div class="admin-main" id="admin-main">

    <!-- ══════════════════════════════════════════
         TAB: DASHBOARD
    ══════════════════════════════════════════ -->
    <div id="tab-dashboard" class="tab-content active">

        <!-- Date Filter -->
        <div class="dashboard-filter">
            <label>จาก</label>
            <input type="date" id="dash-from" value="<?= date('Y-m-01') ?>">
            <label>ถึง</label>
            <input type="date" id="dash-to"   value="<?= date('Y-m-d') ?>">
            <button id="dash-load" class="banana-btn-primary" style="width:auto;padding:8px 20px">โหลด</button>
            <button class="banana-btn-sm dash-preset" data-preset="today">วันนี้</button>
            <button class="banana-btn-sm dash-preset" data-preset="month">เดือนนี้</button>
            <button class="banana-btn-sm dash-preset" data-preset="year">ปีนี้</button>
        </div>

        <!-- KPI Cards (9 ใบ) -->
        <div class="kpi-grid">
            <div class="kpi-card"><div class="kpi-val" id="k-total-customers">—</div><div class="kpi-label">ลูกค้าทั้งหมด (คน)</div></div>
            <div class="kpi-card"><div class="kpi-val" id="k-points-balance">—</div><div class="kpi-label">คะแนนคงเหลือรวม</div></div>
            <div class="kpi-card"><div class="kpi-val" id="k-total-orders">—</div><div class="kpi-label">จำนวนออเดอร์</div></div>
            <div class="kpi-card"><div class="kpi-val" id="k-customers-earned">—</div><div class="kpi-label">คนที่ได้รับคะแนน (คน)</div></div>
            <div class="kpi-card"><div class="kpi-val" id="k-points-earned">—</div><div class="kpi-label">คะแนนที่แจกไปรวม</div></div>
            <div class="kpi-card"><div class="kpi-val" id="k-points-used">—</div><div class="kpi-label">คะแนนที่ใช้รวม</div></div>
            <div class="kpi-card"><div class="kpi-val" id="k-customers-redeemed">—</div><div class="kpi-label">ลูกค้าที่แลก (คน)</div></div>
            <div class="kpi-card"><div class="kpi-val" id="k-points-expired">—</div><div class="kpi-label">คะแนนหมดอายุรวม</div></div>
            <div class="kpi-card"><div class="kpi-val" id="k-customers-expired">—</div><div class="kpi-label">ลูกค้าคะแนนหมดอายุ (คน)</div></div>
        </div>

        <!-- กราฟ 4 อัน -->
        <div class="charts-grid">
            <div class="chart-box"><h4>สัดส่วนสถานะออเดอร์ (%)</h4><canvas id="chart-status"></canvas></div>
            <div class="chart-box"><h4>แนวโน้มจำนวนออเดอร์</h4><canvas id="chart-trend"></canvas></div>
            <div class="chart-box"><h4>ลูกค้า: รับพ้อย vs แลกของ</h4><canvas id="chart-earn-redeem"></canvas></div>
            <div class="chart-box"><h4>พ้อยรายเดือน: แจก vs ใช้</h4><canvas id="chart-monthly"></canvas></div>
        </div>

        <!-- ตาราง Export -->
        <div class="tables-section">
            <div class="table-box">
                <div class="table-header">
                    <h4>🏆 20 อันดับพ้อยสูงสุด</h4>
                    <?php if ($admin["is_superadmin"] || !empty($admin["perm_export_dashboard"])): ?><button class="export-btn" data-table="top-balance">📥 Export</button><?php endif; ?>
                </div>
                <div id="tbl-top-balance"></div>
            </div>
            <div class="table-box">
                <div class="table-header">
                    <h4>🎁 20 อันดับใช้คะแนนสูงสุด</h4>
                    <?php if ($admin["is_superadmin"] || !empty($admin["perm_export_dashboard"])): ?><button class="export-btn" data-table="top-redeemers">📥 Export</button><?php endif; ?>
                </div>
                <div id="tbl-top-redeemers"></div>
            </div>
            <div class="table-box">
                <div class="table-header">
                    <h4>📦 สินค้าที่แลกมากที่สุด</h4>
                    <?php if ($admin["is_superadmin"] || !empty($admin["perm_export_dashboard"])): ?><button class="export-btn" data-table="top-products">📥 Export</button><?php endif; ?>
                </div>
                <div id="tbl-top-products"></div>
            </div>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         TAB: ORDERS
    ══════════════════════════════════════════ -->
    <div id="tab-orders" class="tab-content" style="display:none">
        <div class="admin-filter-bar">
            <input type="text"  id="ord-search"   placeholder="🔍 ชื่อ / เบอร์ / เลขออเดอร์ / สินค้า">
            <select id="ord-status">
                <option value="">ทุกสถานะ</option>
                <option value="pending">⏳ รอตรวจสอบ</option>
                <option value="packing">📦 กำลังแพ็ค</option>
                <option value="shipped">🚚 จัดส่งแล้ว</option>
                <option value="cancelled">❌ ยกเลิก</option>
            </select>
            <input type="date" id="ord-from">
            <input type="date" id="ord-to">
            <span class="poll-dot">● live</span>
        </div>
        <div id="orders-table-wrap">กำลังโหลด...</div>
        <div id="orders-pagination"></div>
    </div>

    <!-- ══════════════════════════════════════════
         TAB: เติมแต้ม
    ══════════════════════════════════════════ -->
    <?php if ($admin['is_superadmin'] || $admin['can_add_points'] || !empty($admin['perm_points_deduct'])): ?>
    <div id="tab-points" class="tab-content" style="display:none">
        <div class="page-header">
            <div>
                <div class="page-title">💎 เติม / หักแต้ม</div>
                <div class="page-subtitle">จัดการแต้มลูกค้าทีละคน หรือ Import จากไฟล์ CSV</div>
            </div>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:20px;max-width:900px;">

            <!-- เติมทีละคน -->
            <div class="form-card" style="max-width:none;margin-bottom:0;">
                <?php $can_deduct = $admin['is_superadmin'] || !empty($admin['perm_points_deduct']); ?>
                <h3>👤 เติม<?php if($can_deduct): ?>/หัก<?php endif; ?>ทีละคน</h3>
                <div class="admin-field">
                    <label>Username ลูกค้า</label>
                    <input type="text" id="pt-user" placeholder="กรอก Username" />
                </div>
                <div class="admin-field">
                    <label>จำนวนแต้ม <?php if($can_deduct): ?><small style="color:var(--text-3);font-weight:400;">(ติดลบ = หัก เช่น -100)</small><?php endif; ?></label>
                    <div style="position:relative;">
                        <input type="number" id="pt-pts" placeholder="เช่น 500" style="padding-right:60px;" <?php if(!$can_deduct): ?>min="0"<?php endif; ?> />
                        <span style="position:absolute;right:12px;top:50%;transform:translateY(-50%);font-size:12px;color:var(--text-3);pointer-events:none;">แต้ม</span>
                    </div>
                </div>
                <div class="admin-field">
                    <label>หมายเหตุ</label>
                    <input type="text" id="pt-note" placeholder="เหตุผล เช่น โปรโมชั่นวันเกิด" />
                </div>
                <div id="pt-result" style="display:none;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:14px;font-weight:500;"></div>
                <button id="pt-submit" class="banana-btn-primary" style="width:100%;justify-content:center;">✅ ยืนยัน</button>
            </div>

            <!-- Upload CSV -->
            <?php if ($admin['is_superadmin'] || !empty($admin['perm_points_import'])): ?>
            <div class="form-card" style="max-width:none;margin-bottom:0;">
                <h3>📤 Import แต้มจาก CSV</h3>
                <p style="font-size:12.5px;color:var(--text-3);margin-bottom:14px;line-height:1.7;">
                    ไฟล์ CSV ต้องมี header:<br>
                    <code style="background:#f1f5f9;padding:2px 8px;border-radius:4px;font-size:11px;">username,points,note</code>
                </p>
                <button class="banana-btn-secondary" id="btn-dl-points-template" style="margin-bottom:14px;font-size:12px;">⬇️ ดาวน์โหลด Template</button>
                <div class="admin-field">
                    <label>เลือกไฟล์ CSV</label>
                    <label for="pts-csv-file" style="display:flex;flex-direction:column;align-items:center;justify-content:center;gap:8px;padding:24px;border:2px dashed #cbd5e1;border-radius:10px;cursor:pointer;background:#f8fafc;transition:all .2s;" id="pts-csv-drop">
                        <span style="font-size:28px;">📂</span>
                        <span style="font-size:13px;color:var(--text-2);font-weight:500;">คลิกเพื่อเลือกไฟล์</span>
                        <span style="font-size:11px;color:var(--text-3);">รองรับ .csv เท่านั้น</span>
                        <input type="file" id="pts-csv-file" accept=".csv" style="display:none;" />
                    </label>
                </div>
                <div id="pts-csv-preview" style="display:none;margin-bottom:12px;">
                    <div style="font-size:13px;font-weight:600;color:var(--text-1);margin-bottom:8px;">ตัวอย่าง (<span id="pts-csv-count">0</span> รายการ)</div>
                    <div style="overflow-x:auto;max-height:180px;border:1px solid var(--border);border-radius:8px;">
                        <table class="admin-table" id="pts-csv-table">
                            <thead><tr><th>username</th><th>แต้ม</th><th>หมายเหตุ</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div id="pts-import-progress" style="display:none;margin-bottom:12px;">
                    <div style="font-size:13px;color:var(--text-2);margin-bottom:6px;">กำลัง import... <span id="pts-prog-text">0/0</span></div>
                    <div style="background:#e2e8f0;border-radius:20px;height:8px;overflow:hidden;">
                        <div id="pts-prog-bar" style="background:var(--red);height:100%;width:0%;transition:width .3s;border-radius:20px;"></div>
                    </div>
                </div>
                <div id="pts-import-alert" class="admin-alert"></div>
                <button id="btn-import-pts-csv" class="banana-btn-primary" style="display:none;width:100%;justify-content:center;">📥 Import แต้ม</button>
            </div>
            <?php endif; // perm_points_import ?>

        </div>
    </div>
    <?php endif; ?>

    <!-- ══════════════════════════════════════════
         TAB: รีเซ็ตรหัส
    ══════════════════════════════════════════ -->
    <div id="tab-reset-pass" class="tab-content" style="display:none">
        <div class="page-header">
            <div>
                <div class="page-title">🔑 รีเซ็ตรหัสผ่าน</div>
                <div class="page-subtitle">ตั้งรหัสผ่านใหม่ให้ลูกค้า</div>
            </div>
        </div>
        <div class="form-card" style="max-width:480px;">
            <h3>🔑 ตั้งรหัสผ่านใหม่</h3>
            <div class="admin-field">
                <label>Username ลูกค้า</label>
                <input type="text" id="rp-user" placeholder="กรอก Username" />
            </div>
            <div class="admin-field">
                <label>รหัสผ่านใหม่ <small style="color:var(--text-3);font-weight:400;">(อย่างน้อย 6 ตัวอักษร)</small></label>
                <div style="position:relative;">
                    <input type="text" id="rp-pass" placeholder="กรอกรหัสผ่านใหม่" style="padding-right:40px;" />
                    <button type="button" id="rp-gen" title="สุ่มรหัสผ่าน" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:var(--text-3);">🎲</button>
                </div>
            </div>
            <div class="admin-field">
                <label>หมายเหตุ</label>
                <input type="text" id="rp-note" placeholder="เหตุผล เช่น ลืมรหัสผ่าน" />
            </div>
            <div id="rp-result" style="display:none;padding:12px 16px;border-radius:10px;font-size:13px;margin-bottom:14px;font-weight:500;"></div>
            <button id="rp-submit" class="banana-btn-primary" style="width:100%;justify-content:center;">🔑 รีเซ็ตรหัสผ่าน</button>
        </div>
    </div>

    <!-- ══════════════════════════════════════════
         TAB: Export แต้มใกล้หมด
    ══════════════════════════════════════════ -->

    <!-- ═══════════════ Tab: customers ═══════════════ -->
    <div id="tab-customers" class="tab-content" style="display:none">

        <!-- เพิ่มลูกค้าทีละคน -->
        <div class="form-card" style="max-width:520px;margin-bottom:28px;">
            <h3>➕ เพิ่มลูกค้าใหม่</h3>
            <div id="add-cust-alert" class="admin-alert"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="admin-field">
                    <label>Username *</label>
                    <input type="text" id="cust-username" placeholder="เช่น user001" />
                </div>
                <div class="admin-field">
                    <label>เบอร์โทร *</label>
                    <input type="text" id="cust-phone" placeholder="0812345678" />
                </div>
            </div>
            <div class="admin-field">
                <label>ชื่อ-นามสกุล *</label>
                <input type="text" id="cust-name" placeholder="สมชาย ใจดี" />
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="admin-field">
                    <label>รหัสผ่าน (ว่าง = ใช้เบอร์โทร)</label>
                    <input type="text" id="cust-password" placeholder="ว่างไว้ใช้เบอร์โทร" />
                </div>
                <div class="admin-field">
                    <label>แต้มเริ่มต้น</label>
                    <input type="number" id="cust-points" value="0" min="0" />
                </div>
            </div>
            <button class="banana-btn-primary" id="btn-add-customer" style="margin-top:4px;">เพิ่มลูกค้า</button>
        </div>

        <!-- Import CSV -->
        <div class="form-card" style="max-width:680px;">
            <h3>📥 Import ลูกค้าจาก CSV</h3>
            <p style="font-size:13px;color:#64748b;margin-bottom:16px;line-height:1.6;">
                ไฟล์ CSV ต้องมี header ดังนี้ (บรรทัดแรก):<br>
                <code style="background:#f1f5f9;padding:4px 10px;border-radius:6px;font-size:12px;">username,phone,full_name,password,points</code><br>
                <span style="color:#94a3b8;font-size:12px;">* password ว่างได้ (จะใช้เบอร์โทรแทน), points ว่างได้ (จะใช้ 0)</span>
            </p>

            <!-- Download Template -->
            <button class="banana-btn-secondary" id="btn-download-template" style="margin-bottom:16px;">
                ⬇️ ดาวน์โหลด Template CSV
            </button>

            <div class="admin-field">
                <label>เลือกไฟล์ CSV</label>
                <input type="file" id="csv-file" accept=".csv" style="padding:8px;border:1.5px dashed #cbd5e1;border-radius:8px;width:100%;background:#f8fafc;cursor:pointer;" />
            </div>

            <div id="csv-preview" style="display:none;margin-bottom:16px;">
                <div style="font-size:13px;font-weight:600;color:#1e293b;margin-bottom:8px;">ตัวอย่างข้อมูล (<span id="csv-count">0</span> รายการ):</div>
                <div style="overflow-x:auto;max-height:220px;border:1px solid #e2e8f0;border-radius:8px;">
                    <table class="admin-table" id="csv-preview-table">
                        <thead><tr><th>username</th><th>phone</th><th>ชื่อ</th><th>password</th><th>แต้ม</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>

            <div id="import-alert" class="admin-alert"></div>
            <div id="import-progress" style="display:none;margin-bottom:12px;">
                <div style="font-size:13px;color:#475569;margin-bottom:6px;">กำลัง import... <span id="import-progress-text">0/0</span></div>
                <div style="background:#e2e8f0;border-radius:20px;height:8px;overflow:hidden;">
                    <div id="import-progress-bar" style="background:#e02020;height:100%;width:0%;transition:width .3s;border-radius:20px;"></div>
                </div>
            </div>

            <button class="banana-btn-primary" id="btn-import-csv" style="display:none;">
                📥 Import ลูกค้า
            </button>
        </div>

        <!-- รายชื่อลูกค้า -->
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;margin-top:8px;">
            <div class="table-header">
                <h4>👥 รายชื่อลูกค้าทั้งหมด</h4>
                <div style="display:flex;gap:8px;align-items:center;flex-wrap:wrap;">
                    <input type="text" id="cust-search" placeholder="ค้นหา..." style="padding:6px 12px;border:1px solid #e2e8f0;border-radius:6px;font-size:13px;width:160px;" />
                    <select id="cust-status-filter" style="padding:6px 10px;border:1px solid #e2e8f0;border-radius:6px;font-size:13px;">
                        <option value="">ทั้งหมด</option>
                        <option value="active">เปิดใช้งาน</option>
                        <option value="inactive">ปิดใช้งาน</option>
                    </select>
                    <?php if ($admin["is_superadmin"] || !empty($admin["perm_export_customers"])): ?><button class="export-btn" id="btn-export-customers">📥 Export</button><?php endif; ?>
                </div>
            </div>
            <div style="overflow-x:auto;">
                <table class="admin-table" id="customers-table">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>ชื่อ</th>
                            <th>เบอร์โทร</th>
                            <th>แต้ม</th>
                            <th>Login ล่าสุด</th>
                            <th>สถานะ</th>
                            <th>สมัครเมื่อ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody id="customers-tbody">
                        <tr><td colspan="9" style="text-align:center;padding:32px;color:#94a3b8;">กำลังโหลด...</td></tr>
                    </tbody>
                </table>
            </div>
            <div id="customers-pagination" style="padding:14px 18px;border-top:1px solid #f1f5f9;display:flex;gap:8px;align-items:center;flex-wrap:wrap;"></div>
        </div>
    </div>

    <div id="tab-expiring" class="tab-content" style="display:none">
        <div class="page-header">
            <div>
                <div class="page-title">📤 Export แต้มใกล้หมด</div>
                <div class="page-subtitle">ดูรายชื่อลูกค้าที่แต้มกำลังจะหมดอายุ และ Export เป็น Excel</div>
            </div>
        </div>
        <div class="form-card" style="max-width:680px;">
            <h3>📅 เลือกช่วงวันหมดอายุ</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:16px;">
                <div class="admin-field" style="margin-bottom:0;">
                    <label>ตั้งแต่วันที่</label>
                    <input type="date" id="exp-from" value="<?= date('Y-m-d') ?>" />
                </div>
                <div class="admin-field" style="margin-bottom:0;">
                    <label>ถึงวันที่</label>
                    <input type="date" id="exp-to" value="<?= date('Y-m-d', strtotime('+30 days')) ?>" />
                </div>
            </div>
            <div style="display:flex;gap:10px;align-items:center;margin-bottom:16px;">
                <button id="exp-load" class="banana-btn-primary">🔍 ค้นหา</button>
                <button id="exp-export" class="banana-btn-secondary" style="display:none;">📥 Export Excel</button>
                <span id="exp-count" style="font-size:13px;color:var(--text-3);"></span>
            </div>
            <div id="exp-table" style="overflow-x:auto;"></div>
        </div>
    </div>

    <!-- ═══════════════ Tab: Products ═══════════════ -->
    <div id="tab-products" class="tab-content" style="display:none">
        <div class="page-header">
            <div><div class="page-title">🎁 จัดการสินค้า</div><div class="page-subtitle">เพิ่ม แก้ไข และจัดการสินค้าในร้าน</div></div>
            <div style="display:flex;gap:8px;">
                <button class="banana-btn-secondary" id="btn-prod-import-toggle" style="font-size:13px;">📥 Import CSV</button>
                <button class="export-btn" id="btn-prod-export" style="font-size:13px;">📤 Export Excel</button>
                <button class="banana-btn-primary" id="btn-prod-add">+ เพิ่มสินค้า</button>
            </div>
        </div>

        <!-- Import area -->
        <div id="prod-import-area" style="display:none;background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);padding:20px 24px;margin-bottom:20px;box-shadow:var(--shadow-sm);">
            <h3 style="font-size:14px;font-weight:700;margin-bottom:12px;">📥 Import สินค้าจาก CSV</h3>
            <p style="font-size:12.5px;color:var(--text-3);margin-bottom:12px;line-height:1.7;">
                header: <code style="background:#f1f5f9;padding:2px 8px;border-radius:4px;font-size:11px;">item_id,category,name,points,stock,detail,image_url,sample_image_url,item_value,expires_at,is_active,sort_order</code><br>
                <span style="font-size:11px;">* item_id ถ้าซ้ำจะ update แทน insert | expires_at รูปแบบ YYYY-MM-DD</span>
            </p>
            <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;margin-bottom:12px;">
                <button class="banana-btn-secondary" id="btn-dl-prod-template" style="font-size:12px;">⬇️ Template CSV</button>
                <label for="prod-csv-file" style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border:1.5px dashed #cbd5e1;border-radius:8px;cursor:pointer;font-size:12.5px;color:var(--text-2);background:var(--page-bg);">
                    📂 <span id="prod-csv-filename">เลือกไฟล์ .csv</span>
                    <input type="file" id="prod-csv-file" accept=".csv" style="display:none;" />
                </label>
                <button class="banana-btn-primary" id="btn-do-prod-import" style="display:none;">📥 Import สินค้า</button>
            </div>
            <div id="prod-import-preview" style="display:none;margin-bottom:12px;">
                <div style="font-size:13px;font-weight:600;margin-bottom:6px;">ตัวอย่าง (<span id="prod-csv-count">0</span> รายการ)</div>
                <div style="overflow-x:auto;max-height:180px;border:1px solid var(--border);border-radius:8px;">
                    <table class="admin-table" id="prod-csv-table">
                        <thead><tr><th>item_id</th><th>หมวด</th><th>ชื่อสินค้า</th><th>แต้ม</th><th>stock</th><th>มูลค่า</th><th>หมดอายุ</th></tr></thead>
                        <tbody></tbody>
                    </table>
                </div>
            </div>
            <div id="prod-import-progress" style="display:none;margin-bottom:10px;">
                <div style="font-size:13px;color:var(--text-2);margin-bottom:6px;">กำลัง import... <span id="prod-prog-text">0/0</span></div>
                <div style="background:#e2e8f0;border-radius:20px;height:8px;overflow:hidden;">
                    <div id="prod-prog-bar" style="background:var(--red);height:100%;width:0%;transition:width .3s;border-radius:20px;"></div>
                </div>
            </div>
            <div id="prod-import-alert" class="admin-alert" style="margin-bottom:0;"></div>
        </div>

        <!-- Filter bar -->
        <div class="orders-filter" style="margin-bottom:16px;">
            <input type="text" id="prod-search" placeholder="🔍 ค้นหาชื่อ, item_id..." style="flex:1;min-width:160px;" />
            <select id="prod-cat-filter"><option value="">ทุกหมวด</option></select>
            <select id="prod-status-filter">
                <option value="">ทุกสถานะ</option>
                <option value="active">✅ ใช้งาน</option>
                <option value="inactive">❌ ปิด</option>
                <option value="no_stock">📭 หมด stock</option>
                <option value="flash">⚡ Flash Sale</option>
            </select>
            <button class="banana-btn-primary" id="btn-prod-search">ค้นหา</button>
        </div>

        <!-- Products table -->
        <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-sm);">
            <div style="overflow-x:auto;">
                <table class="admin-table" id="prod-table">
                    <thead><tr><th>รูป</th><th>ชื่อสินค้า</th><th>หมวด</th><th style="text-align:right;">แต้ม</th><th style="text-align:center;">Stock</th><th>Flash Sale</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
                    <tbody id="prod-tbody"><tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-3);">กำลังโหลด...</td></tr></tbody>
                </table>
            </div>
            <div id="prod-pagination" style="padding:12px 18px;border-top:1px solid #f1f5f9;display:flex;gap:8px;flex-wrap:wrap;align-items:center;"></div>
        </div>
    </div>

    <!-- Modal: เพิ่ม/แก้ไขสินค้า -->
    <div id="prod-modal-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9000;align-items:flex-start;justify-content:center;padding:20px;overflow-y:auto;">
        <div style="background:#fff;border-radius:16px;max-width:680px;width:100%;padding:28px 24px;margin:auto;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
                <h3 style="font-size:16px;font-weight:700;" id="prod-modal-title">เพิ่มสินค้าใหม่</h3>
                <button onclick="document.getElementById('prod-modal-overlay').style.display='none'" style="background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-3);">✕</button>
            </div>
            <input type="hidden" id="prod-edit-id" value="" />
            <div id="prod-modal-alert" class="admin-alert" style="margin-bottom:14px;"></div>

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="admin-field"><label>Item ID (รหัสสินค้า)</label><input type="text" id="pe-item-id" placeholder="เช่น P001" /></div>
                <div class="admin-field"><label>หมวดหมู่</label><input type="text" id="pe-category" placeholder="เช่น อาหาร, ของใช้" list="pe-cat-list" /><datalist id="pe-cat-list"></datalist></div>
            </div>
            <div class="admin-field"><label>ชื่อสินค้า *</label><input type="text" id="pe-name" placeholder="กรอกชื่อสินค้า" /></div>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;">
                <div class="admin-field"><label>แต้ม (ราคาปกติ) *</label><input type="number" id="pe-points" min="0" placeholder="0" /></div>
                <div class="admin-field"><label>Stock</label><input type="number" id="pe-stock" min="0" placeholder="0" /></div>
                <div class="admin-field"><label>มูลค่าจริง (บาท)</label><input type="number" id="pe-value" min="0" step="0.01" placeholder="0" /></div>
            </div>
            <div class="admin-field"><label>รายละเอียด</label><textarea id="pe-detail" rows="2" placeholder="รายละเอียดสินค้า"></textarea></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="admin-field"><label>URL รูปหลัก</label><input type="url" id="pe-img" placeholder="https://..." /></div>
                <div class="admin-field"><label>URL รูปตัวอย่าง</label><input type="url" id="pe-img2" placeholder="https://..." /></div>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="admin-field"><label>วันหมดอายุสินค้า</label><input type="date" id="pe-expires" /></div>
                <div class="admin-field"><label>ลำดับแสดง</label><input type="number" id="pe-sort" value="0" /></div>
            </div>

            <!-- Flash Sale -->
            <div style="background:#fffbeb;border:1px solid #fde047;border-radius:10px;padding:14px 16px;margin-bottom:14px;">
                <label style="display:flex;align-items:center;gap:8px;cursor:pointer;font-weight:600;font-size:13px;margin-bottom:10px;">
                    <input type="checkbox" id="pe-flash" style="width:16px;height:16px;accent-color:#e02020;" /> ⚡ Flash Sale
                </label>
                <div id="pe-flash-fields" style="display:none;display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                    <div class="admin-field" style="margin-bottom:0;"><label>ราคา Flash (แต้ม)</label><input type="number" id="pe-flash-price" min="0" placeholder="0" /></div>
                    <div class="admin-field" style="margin-bottom:0;"><label>โควต้า (ว่าง=ไม่จำกัด)</label><input type="number" id="pe-flash-quota" min="0" placeholder="ไม่จำกัด" /></div>
                    <div class="admin-field" style="margin-bottom:0;"><label>เริ่ม</label><input type="datetime-local" id="pe-flash-start" /></div>
                    <div class="admin-field" style="margin-bottom:0;"><label>สิ้นสุด</label><input type="datetime-local" id="pe-flash-end" /></div>
                </div>
            </div>

            <!-- Options -->
            <div style="display:flex;gap:16px;flex-wrap:wrap;margin-bottom:16px;">
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;">
                    <input type="checkbox" id="pe-active" checked style="accent-color:#e02020;" /> ✅ เปิดใช้งาน
                </label>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;">
                    <input type="checkbox" id="pe-notify-pur" style="accent-color:#e02020;" /> 📱 แจ้ง TG จัดซื้อ
                </label>
                <label style="display:flex;align-items:center;gap:6px;cursor:pointer;font-size:13px;">
                    <input type="checkbox" id="pe-notify-adm" style="accent-color:#e02020;" /> 📱 แจ้ง TG แอดมิน
                </label>
            </div>

            <div style="display:flex;gap:10px;">
                <button class="banana-btn-primary" id="btn-prod-save" style="flex:1;justify-content:center;">💾 บันทึก</button>
                <button class="banana-btn-secondary" onclick="document.getElementById('prod-modal-overlay').style.display='none'">ยกเลิก</button>
            </div>
        </div>
    </div>

    <!-- ═══════════════ Log Tabs ═══════════════ -->

    <!-- Log: แต้ม -->
    <div id="tab-log-points" class="tab-content" style="display:none">
        <div class="page-header">
            <div><div class="page-title">⭐ Log แต้ม</div><div class="page-subtitle">ประวัติการได้รับ ใช้ และปรับแต้มทุกรายการ</div></div>
        </div>
        <div class="orders-filter" style="margin-bottom:16px;">
            <input type="text" id="lp-search" placeholder="🔍 ค้นหา username, หมายเหตุ..." style="flex:1;min-width:180px;" />
            <input type="date" id="lp-from" /><span style="color:var(--text-3);">—</span><input type="date" id="lp-to" />
            <button class="banana-btn-primary" id="lp-load">ค้นหา</button>
            <button class="export-btn" id="lp-export" style="display:none;">📤 Export</button>
        </div>
        <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-sm);">
            <div style="overflow-x:auto;"><table class="admin-table" id="lp-table">
                <thead><tr><th>#</th><th>วันที่</th><th>Username</th><th>ประเภท</th><th style="text-align:right;">แต้ม</th><th style="text-align:right;">คงเหลือ</th><th>หมายเหตุ</th><th>โดย</th></tr></thead>
                <tbody id="lp-tbody"><tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-3);">กดค้นหาเพื่อโหลดข้อมูล</td></tr></tbody>
            </table></div>
            <div id="lp-pagination" style="padding:12px 18px;border-top:1px solid #f1f5f9;display:flex;gap:8px;flex-wrap:wrap;align-items:center;"></div>
        </div>
    </div>

    <!-- Log: แอดมิน -->
    <div id="tab-log-admin" class="tab-content" style="display:none">
        <div class="page-header">
            <div><div class="page-title">🛠️ Log แอดมิน</div><div class="page-subtitle">ประวัติการจัดการออเดอร์และแต้มโดยแอดมิน</div></div>
        </div>
        <div class="orders-filter" style="margin-bottom:16px;">
            <input type="text" id="la-search" placeholder="🔍 ค้นหา admin, ลูกค้า, ออเดอร์..." style="flex:1;min-width:180px;" />
            <input type="date" id="la-from" /><span style="color:var(--text-3);">—</span><input type="date" id="la-to" />
            <button class="banana-btn-primary" id="la-load">ค้นหา</button>
            <button class="export-btn" id="la-export" style="display:none;">📤 Export</button>
        </div>
        <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-sm);">
            <div style="overflow-x:auto;"><table class="admin-table" id="la-table">
                <thead><tr><th>#</th><th>วันที่</th><th>Admin</th><th>ลูกค้า</th><th>ออเดอร์</th><th>Action</th><th>Field</th><th>เดิม</th><th>ใหม่</th></tr></thead>
                <tbody id="la-tbody"><tr><td colspan="9" style="text-align:center;padding:32px;color:var(--text-3);">กดค้นหาเพื่อโหลดข้อมูล</td></tr></tbody>
            </table></div>
            <div id="la-pagination" style="padding:12px 18px;border-top:1px solid #f1f5f9;display:flex;gap:8px;flex-wrap:wrap;align-items:center;"></div>
        </div>
    </div>

    <!-- Log: แก้ที่อยู่ -->
    <div id="tab-log-address" class="tab-content" style="display:none">
        <div class="page-header">
            <div><div class="page-title">📍 Log แก้ที่อยู่</div><div class="page-subtitle">ประวัติการแก้ไขที่อยู่จัดส่งโดยลูกค้า</div></div>
        </div>
        <div class="orders-filter" style="margin-bottom:16px;">
            <input type="text" id="lad-search" placeholder="🔍 ค้นหา username, เลขออเดอร์..." style="flex:1;min-width:180px;" />
            <input type="date" id="lad-from" /><span style="color:var(--text-3);">—</span><input type="date" id="lad-to" />
            <button class="banana-btn-primary" id="lad-load">ค้นหา</button>
            <button class="export-btn" id="lad-export" style="display:none;">📤 Export</button>
        </div>
        <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-sm);">
            <div style="overflow-x:auto;"><table class="admin-table" id="lad-table">
                <thead><tr><th>#</th><th>วันที่</th><th>ออเดอร์</th><th>Username</th><th>ที่อยู่เดิม</th><th>ที่อยู่ใหม่</th></tr></thead>
                <tbody id="lad-tbody"><tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-3);">กดค้นหาเพื่อโหลดข้อมูล</td></tr></tbody>
            </table></div>
            <div id="lad-pagination" style="padding:12px 18px;border-top:1px solid #f1f5f9;display:flex;gap:8px;flex-wrap:wrap;align-items:center;"></div>
        </div>
    </div>

    <!-- Log: รีเซ็ตรหัส -->
    <div id="tab-log-password" class="tab-content" style="display:none">
        <div class="page-header">
            <div><div class="page-title">🔑 Log รีเซ็ตรหัส</div><div class="page-subtitle">ประวัติการรีเซ็ตรหัสผ่านลูกค้าโดยแอดมิน</div></div>
        </div>
        <div class="orders-filter" style="margin-bottom:16px;">
            <input type="text" id="lpw-search" placeholder="🔍 ค้นหา admin, ลูกค้า..." style="flex:1;min-width:180px;" />
            <input type="date" id="lpw-from" /><span style="color:var(--text-3);">—</span><input type="date" id="lpw-to" />
            <button class="banana-btn-primary" id="lpw-load">ค้นหา</button>
            <button class="export-btn" id="lpw-export" style="display:none;">📤 Export</button>
        </div>
        <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-sm);">
            <div style="overflow-x:auto;"><table class="admin-table" id="lpw-table">
                <thead><tr><th>#</th><th>วันที่</th><th>Admin</th><th>ลูกค้า</th><th>หมายเหตุ</th></tr></thead>
                <tbody id="lpw-tbody"><tr><td colspan="5" style="text-align:center;padding:32px;color:var(--text-3);">กดค้นหาเพื่อโหลดข้อมูล</td></tr></tbody>
            </table></div>
            <div id="lpw-pagination" style="padding:12px 18px;border-top:1px solid #f1f5f9;display:flex;gap:8px;flex-wrap:wrap;align-items:center;"></div>
        </div>
    </div>

    <!-- ═══════════════ Tab: Log จัดการสินค้า ═══════════════ -->
    <div id="tab-log-products" class="tab-content" style="display:none">
        <div class="page-header">
            <div><div class="page-title">🎁 Log จัดการสินค้า</div><div class="page-subtitle">ประวัติการเพิ่ม แก้ไข และลบสินค้าโดยแอดมิน</div></div>
        </div>
        <div class="orders-filter" style="margin-bottom:16px;">
            <input type="text" id="lprod-search" placeholder="🔍 ค้นหา admin, ชื่อสินค้า..." style="flex:1;min-width:180px;" />
            <input type="date" id="lprod-from" /><span style="color:var(--text-3);">—</span><input type="date" id="lprod-to" />
            <button class="banana-btn-primary" id="lprod-load">ค้นหา</button>
            <button class="export-btn" id="lprod-export" style="display:none;">📤 Export</button>
        </div>
        <div style="background:#fff;border:1px solid var(--border);border-radius:var(--radius-lg);overflow:hidden;box-shadow:var(--shadow-sm);">
            <div style="overflow-x:auto;"><table class="admin-table" id="lprod-table">
                <thead><tr><th>#</th><th>วันที่</th><th>Admin</th><th>Action</th><th>สินค้า</th><th>รายละเอียด</th></tr></thead>
                <tbody id="lprod-tbody"><tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-3);">กดค้นหาเพื่อโหลดข้อมูล</td></tr></tbody>
            </table></div>
            <div id="lprod-pagination" style="padding:12px 18px;border-top:1px solid #f1f5f9;display:flex;gap:8px;flex-wrap:wrap;align-items:center;"></div>
        </div>
    </div>

    <!-- ─── Modal: แก้ไขออเดอร์ ─── -->
    <div id="order-edit-modal" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9000;align-items:center;justify-content:center;padding:16px;overflow-y:auto;">
        <div style="background:#fff;border-radius:16px;max-width:560px;width:100%;padding:0;box-shadow:0 24px 64px rgba(0,0,0,.2);position:relative;margin:auto;">
            <!-- Header -->
            <div style="padding:20px 24px 16px;border-bottom:1px solid var(--border);display:flex;align-items:center;gap:12px;">
                <div style="width:36px;height:36px;background:#f0fdf4;border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">✏️</div>
                <div>
                    <div style="font-size:15px;font-weight:700;color:var(--text-1);">จัดการออเดอร์</div>
                    <div style="font-size:12px;color:var(--text-3);" id="oem-num"></div>
                </div>
                <button onclick="document.getElementById('order-edit-modal').style.display='none'" style="margin-left:auto;background:none;border:none;font-size:20px;cursor:pointer;color:var(--text-3);width:32px;height:32px;display:flex;align-items:center;justify-content:center;border-radius:8px;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='none'">✕</button>
            </div>
            <!-- Info box -->
            <div id="oem-info" style="margin:16px 24px 0;padding:12px 16px;background:var(--page-bg);border-radius:10px;font-size:13px;color:var(--text-2);line-height:1.8;"></div>
            <!-- Form -->
            <div style="padding:16px 24px 24px;">
                <input type="hidden" id="oem-id">
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
                    <div class="admin-field" style="margin-bottom:0;">
                        <label>สถานะ</label>
                        <select id="oem-status">
                            <option value="pending">⏳ รอตรวจสอบ</option>
                            <option value="packing">📦 กำลังแพ็ค</option>
                            <option value="shipped">🚚 จัดส่งแล้ว</option>
                            <option value="cancelled">❌ ยกเลิก</option>
                        </select>
                    </div>
                    <div class="admin-field" style="margin-bottom:0;">
                        <label>เบอร์ผู้รับ</label>
                        <input type="text" id="oem-phone" placeholder="08xxxxxxxx" />
                    </div>
                </div>
                <div class="admin-field">
                    <label>เลขพัสดุ</label>
                    <input type="text" id="oem-track" placeholder="Tracking Number" />
                </div>
                <div class="admin-field">
                    <label>Link ติดตามพัสดุ</label>
                    <input type="url" id="oem-link" placeholder="https://track.example.com/..." />
                </div>
                <div class="admin-field">
                    <label>หมายเหตุถึงลูกค้า <span style="font-size:11px;color:var(--text-3);font-weight:400;">(ลูกค้าจะเห็นข้อความนี้)</span></label>
                    <textarea id="oem-note" rows="2" placeholder="เช่น สินค้าจัดส่งวันจันทร์, ติดต่อผู้รับก่อนส่ง..."></textarea>
                </div>
                <!-- Warning cancelled -->
                <div id="oem-cancel-warn" style="display:none;padding:10px 14px;background:#fef2f2;border:1px solid #fca5a5;border-radius:8px;font-size:13px;color:#991b1b;margin-bottom:12px;">
                    ⚠️ การยกเลิกจะคืนแต้ม <strong id="oem-refund-pts"></strong> แต้มให้ลูกค้า และคืน stock สินค้า
                </div>
                <div id="oem-err" class="admin-alert admin-alert-error" style="display:none;margin-bottom:12px;"></div>
                <div style="display:flex;gap:10px;">
                    <button id="oem-save" class="banana-btn-primary" style="flex:1;justify-content:center;">💾 บันทึก</button>
                    <button onclick="document.getElementById('order-edit-modal').style.display='none'" class="banana-btn-secondary">ปิด</button>
                </div>
            </div>
        </div>
    </div>


    <!-- ═══════════════ Tab: Admins ═══════════════ -->
    <div id="tab-admins" class="tab-content" style="display:none">
        <div class="form-card" style="max-width:580px;margin-bottom:28px;">
            <h3>➕ เพิ่มแอดมินใหม่</h3>
            <div id="add-admin-alert" class="admin-alert"></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="admin-field"><label>Username *</label><input type="text" id="adm-new-user" placeholder="admin002" /></div>
                <div class="admin-field"><label>รหัสผ่าน *</label><input type="password" id="adm-new-pass" placeholder="รหัสผ่าน" /></div>
            </div>
            <div class="admin-field"><label>ชื่อ-นามสกุล</label><input type="text" id="adm-new-name" placeholder="ชื่อแอดมิน" /></div>
            <div class="admin-field">
                <label style="margin-bottom:8px;display:block;">ระดับสิทธิ์</label>
                <div class="role-level-selector" id="adm-role-selector">
                    <button type="button" class="role-btn active" data-level="0">ไม่มีสิทธิ์</button>
                    <button type="button" class="role-btn" data-level="1">กำหนดเอง</button>
                    <button type="button" class="role-btn" data-level="2">แอดมินเต็ม</button>
                    <?php if($admin['is_superadmin']): ?><button type="button" class="role-btn role-btn-super" data-level="3">⭐ Superadmin</button><?php endif; ?>
                </div>
            </div>
            <div id="adm-superadmin-note" style="display:none;padding:10px 14px;background:#fef3c7;border-radius:8px;border:1px solid #fbbf24;font-size:12.5px;color:#92400e;margin-bottom:12px;">⭐ Superadmin มีสิทธิ์เต็มทุกอย่าง รวมถึงเปลี่ยนแปลงการตั้งค่าระบบได้</div>
            <div id="adm-perm-area" style="display:none;">
                <?php /* ─── กลุ่มสิทธิ์ละเอียด ─── */ ?>
                <div class="perm-section-group">
                    <div class="perm-section-title">📦 ออเดอร์</div>
                    <div class="perm-grid">
                        <label class="perm-item"><input type="checkbox" id="adm-perm-orders" /><span>📦 เข้าหน้าออเดอร์</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-export-orders" /><span>📥 Export ออเดอร์</span></label>
                    </div>
                </div>
                <div class="perm-section-group">
                    <div class="perm-section-title">🎁 สินค้า</div>
                    <div class="perm-grid">
                        <label class="perm-item"><input type="checkbox" id="adm-perm-products" /><span>🎁 จัดการสินค้า</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-export-products" /><span>📥 Export สินค้า</span></label>
                    </div>
                </div>
                <div class="perm-section-group">
                    <div class="perm-section-title">💎 เติมแต้ม</div>
                    <div class="perm-grid">
                        <label class="perm-item"><input type="checkbox" id="adm-perm-points" /><span>💎 เติมแต้ม</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-points-deduct" /><span>➖ หักแต้ม</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-points-import" /><span>📤 Import CSV แต้ม</span></label>
                    </div>
                </div>
                <div class="perm-section-group">
                    <div class="perm-section-title">👥 ลูกค้า</div>
                    <div class="perm-grid">
                        <label class="perm-item"><input type="checkbox" id="adm-perm-customers" /><span>👥 จัดการลูกค้า</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-export-customers" /><span>📥 Export ลูกค้า</span></label>
                    </div>
                </div>
                <div class="perm-section-group">
                    <div class="perm-section-title">🔧 ทั่วไป</div>
                    <div class="perm-grid">
                        <label class="perm-item"><input type="checkbox" id="adm-perm-reset" /><span>🔑 รีเซ็ตรหัสลูกค้า</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-export-expiring" /><span>📤 Export แต้มใกล้หมด</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-export-dashboard" /><span>📊 Export Dashboard</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-manage-admins" /><span>👮 จัดการแอดมิน</span></label>
                    </div>
                </div>
                <div class="perm-section-group">
                    <div class="perm-section-title">📋 Log ระบบ</div>
                    <div class="perm-grid">
                        <label class="perm-item"><input type="checkbox" id="adm-perm-log-points" /><span>⭐ Log แต้ม</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-log-admin" /><span>🛠️ Log แอดมิน</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-log-address" /><span>📍 Log แก้ที่อยู่</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-log-password" /><span>🔑 Log รีเซ็ตรหัส</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-log-products" /><span>🎁 Log จัดการสินค้า</span></label>
                    </div>
                </div>
                <div class="perm-section-group">
                    <div class="perm-section-title">⚙️ ตั้งค่า</div>
                    <div class="perm-grid">
                        <label class="perm-item"><input type="checkbox" id="adm-perm-settings-brand" /><span>🎨 Branding & สี</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-settings-banner" /><span>🖼️ Banner</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-settings-tg" /><span>📱 Telegram</span></label>
                        <label class="perm-item"><input type="checkbox" id="adm-perm-settings-fb" /><span>📊 Facebook CAPI</span></label>
                    </div>
                </div>
            </div>
            <button class="banana-btn-primary" id="btn-add-admin">เพิ่มแอดมิน</button>
        </div>

        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
            <div class="table-header">
                <h4>👮 รายชื่อแอดมินทั้งหมด</h4>
                <div style="display:flex;gap:8px;">
                    <button class="banana-btn-secondary" id="btn-import-admins" style="font-size:12px;">📥 Import CSV</button>
                    <button class="export-btn" id="btn-export-admins">📤 Export Excel</button>
                </div>
            </div>
            <!-- Import admins area -->
            <div id="import-admins-area" style="display:none;padding:16px 20px;background:#f8fafc;border-bottom:1px solid #e2e8f0;">
                <p style="font-size:12.5px;color:#475569;margin-bottom:10px;line-height:1.7;">
                    ไฟล์ CSV ต้องมี header: <code style="background:#e2e8f0;padding:2px 8px;border-radius:4px;font-size:11px;">username,password,full_name,can_manage_orders,can_add_points,can_manage_customers,can_manage_admins,perm_reset,perm_export</code><br>
                    <span style="font-size:11px;color:#94a3b8;">* สิทธิ์ใส่ 0 หรือ 1, password ว่างไม่ได้</span>
                </p>
                <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap;">
                    <button class="banana-btn-secondary" id="btn-dl-admin-template" style="font-size:12px;">⬇️ Template CSV</button>
                    <label for="admins-csv-file" style="display:inline-flex;align-items:center;gap:6px;padding:7px 14px;border:1.5px dashed #cbd5e1;border-radius:8px;cursor:pointer;font-size:12.5px;color:#475569;background:#fff;transition:all .2s;">
                        📂 <span id="admins-csv-filename">เลือกไฟล์ .csv</span>
                        <input type="file" id="admins-csv-file" accept=".csv" style="display:none;" />
                    </label>
                    <button class="banana-btn-primary" id="btn-do-import-admins" style="display:none;font-size:13px;">📥 Import แอดมิน</button>
                </div>
                <div id="admins-import-preview" style="display:none;margin-top:12px;">
                    <div style="font-size:13px;font-weight:600;color:#1e293b;margin-bottom:6px;">ตัวอย่าง (<span id="admins-csv-count">0</span> รายการ)</div>
                    <div style="overflow-x:auto;max-height:160px;border:1px solid #e2e8f0;border-radius:8px;">
                        <table class="admin-table" id="admins-csv-preview-table">
                            <thead><tr><th>username</th><th>full_name</th><th>orders</th><th>points</th><th>customers</th><th>admins</th><th>reset</th><th>export</th></tr></thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
                <div id="admins-import-progress" style="display:none;margin-top:10px;">
                    <div style="font-size:13px;color:#475569;margin-bottom:6px;">กำลัง import... <span id="admins-prog-text">0/0</span></div>
                    <div style="background:#e2e8f0;border-radius:20px;height:8px;overflow:hidden;">
                        <div id="admins-prog-bar" style="background:var(--red);height:100%;width:0%;transition:width .3s;border-radius:20px;"></div>
                    </div>
                </div>
                <div id="admins-import-alert" class="admin-alert" style="margin-top:10px;margin-bottom:0;"></div>
            </div>
            <table class="admin-table" id="admins-table">
                <thead><tr><th>Username</th><th>ชื่อ</th><th>สิทธิ์</th><th>Superadmin</th><th>Login ล่าสุด</th><th>สถานะ</th><th>จัดการ</th></tr></thead>
                <tbody id="admins-tbody"><tr><td colspan="7" style="text-align:center;padding:28px;color:#94a3b8;">กำลังโหลด...</td></tr></tbody>
            </table>
        </div>

        <!-- Modal: Edit Admin Permissions -->
        <div id="edit-admin-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9000;align-items:center;justify-content:center;padding:16px;">
            <div style="background:#fff;border-radius:16px;max-width:780px;width:100%;padding:28px 24px;position:relative;max-height:90vh;overflow-y:auto;">
                <h3 style="font-size:17px;font-weight:700;margin-bottom:20px;">✏️ แก้ไขสิทธิ์แอดมิน: <span id="edit-admin-name"></span></h3>
                <input type="hidden" id="edit-admin-id" />
                <input type="hidden" id="edit-is-superadmin" value="0" />
                <div style="margin-bottom:14px;">
                    <label style="font-size:13px;font-weight:600;color:#475569;display:block;margin-bottom:8px;">ระดับสิทธิ์</label>
                    <div class="role-level-selector" id="edit-role-selector">
                        <button type="button" class="role-btn" data-level="0">ไม่มีสิทธิ์</button>
                        <button type="button" class="role-btn active" data-level="1">กำหนดเอง</button>
                        <button type="button" class="role-btn" data-level="2">แอดมินเต็ม</button>
                        <?php if($admin['is_superadmin']): ?><button type="button" class="role-btn role-btn-super" data-level="3">⭐ Superadmin</button><?php endif; ?>
                    </div>
                </div>
                <div id="edit-superadmin-note" style="display:none;padding:10px 14px;background:#fef3c7;border-radius:8px;border:1px solid #fbbf24;font-size:12.5px;color:#92400e;margin-bottom:12px;">⭐ Superadmin มีสิทธิ์เต็มทุกอย่าง รวมถึงเปลี่ยนแปลงการตั้งค่าระบบได้</div>
                <div id="edit-perm-area" style="display:block;margin-bottom:20px;">
                    <div class="perm-section-group">
                        <div class="perm-section-title">📦 ออเดอร์</div>
                        <div class="perm-grid perm-grid-sm">
                            <label class="perm-item"><input type="checkbox" id="edit-perm-orders" /><span>📦 เข้าหน้าออเดอร์</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-export-orders" /><span>📥 Export ออเดอร์</span></label>
                        </div>
                    </div>
                    <div class="perm-section-group">
                        <div class="perm-section-title">🎁 สินค้า</div>
                        <div class="perm-grid perm-grid-sm">
                            <label class="perm-item"><input type="checkbox" id="edit-perm-products" /><span>🎁 จัดการสินค้า</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-export-products" /><span>📥 Export สินค้า</span></label>
                        </div>
                    </div>
                    <div class="perm-section-group">
                        <div class="perm-section-title">💎 เติมแต้ม</div>
                        <div class="perm-grid perm-grid-sm">
                            <label class="perm-item"><input type="checkbox" id="edit-perm-points" /><span>💎 เติมแต้ม</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-points-deduct" /><span>➖ หักแต้ม</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-points-import" /><span>📤 Import CSV แต้ม</span></label>
                        </div>
                    </div>
                    <div class="perm-section-group">
                        <div class="perm-section-title">👥 ลูกค้า</div>
                        <div class="perm-grid perm-grid-sm">
                            <label class="perm-item"><input type="checkbox" id="edit-perm-customers" /><span>👥 จัดการลูกค้า</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-export-customers" /><span>📥 Export ลูกค้า</span></label>
                        </div>
                    </div>
                    <div class="perm-section-group">
                        <div class="perm-section-title">🔧 ทั่วไป</div>
                        <div class="perm-grid perm-grid-sm">
                            <label class="perm-item"><input type="checkbox" id="edit-perm-reset" /><span>🔑 รีเซ็ตรหัสลูกค้า</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-export-expiring" /><span>📤 Export แต้มใกล้หมด</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-export-dashboard" /><span>📊 Export Dashboard</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-manage-admins" /><span>👮 จัดการแอดมิน</span></label>
                        </div>
                    </div>
                    <div class="perm-section-group">
                        <div class="perm-section-title">📋 Log ระบบ</div>
                        <div class="perm-grid perm-grid-sm">
                            <label class="perm-item"><input type="checkbox" id="edit-perm-log-points" /><span>⭐ Log แต้ม</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-log-admin" /><span>🛠️ Log แอดมิน</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-log-address" /><span>📍 Log แก้ที่อยู่</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-log-password" /><span>🔑 Log รีเซ็ตรหัส</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-log-products" /><span>🎁 Log จัดการสินค้า</span></label>
                        </div>
                    </div>
                    <div class="perm-section-group">
                        <div class="perm-section-title">⚙️ ตั้งค่า</div>
                        <div class="perm-grid perm-grid-sm">
                            <label class="perm-item"><input type="checkbox" id="edit-perm-settings-brand" /><span>🎨 Branding & สี</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-settings-banner" /><span>🖼️ Banner</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-settings-tg" /><span>📱 Telegram</span></label>
                            <label class="perm-item"><input type="checkbox" id="edit-perm-settings-fb" /><span>📊 Facebook CAPI</span></label>
                        </div>
                    </div>
                </div>
                <div id="edit-admin-alert" class="admin-alert"></div>
                <div style="display:flex;gap:10px;">
                    <button class="banana-btn-primary" id="btn-save-admin-perms" style="flex:1;">บันทึก</button>
                    <button class="banana-btn-secondary" onclick="document.getElementById('edit-admin-overlay').style.display='none'">ยกเลิก</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal: เปลี่ยนรหัสผ่านแอดมิน -->
    <div id="change-pass-overlay" style="display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:9001;align-items:center;justify-content:center;padding:16px;">
        <div style="background:#fff;border-radius:16px;max-width:420px;width:100%;padding:28px 24px;position:relative;">
            <h3 style="font-size:16px;font-weight:700;margin-bottom:6px;">🔐 เปลี่ยนรหัสผ่านแอดมิน</h3>
            <div style="font-size:13px;color:var(--text-3);margin-bottom:20px;">แอดมิน: <strong id="change-pass-name"></strong></div>
            <input type="hidden" id="change-pass-id" />
            <div class="admin-field">
                <label>รหัสผ่านใหม่ <small style="color:var(--text-3);font-weight:400;">(อย่างน้อย 6 ตัวอักษร)</small></label>
                <div style="position:relative;">
                    <input type="text" id="change-pass-val" placeholder="กรอกรหัสผ่านใหม่" style="padding-right:40px;" />
                    <button type="button" id="change-pass-gen" title="สุ่มรหัสผ่าน" style="position:absolute;right:10px;top:50%;transform:translateY(-50%);background:none;border:none;cursor:pointer;font-size:16px;color:var(--text-3);">🎲</button>
                </div>
            </div>
            <div id="change-pass-alert" class="admin-alert"></div>
            <div style="display:flex;gap:10px;margin-top:4px;">
                <button class="banana-btn-primary" id="btn-do-change-pass" style="flex:1;">บันทึก</button>
                <button class="banana-btn-secondary" onclick="document.getElementById('change-pass-overlay').style.display='none'">ยกเลิก</button>
            </div>
        </div>
    </div>

    <!-- ═══════════════ Tab: Settings ═══════════════ -->
    <div id="tab-settings" class="tab-content" style="display:none">
<div id="stab-system" style="display:none">
        <div class="form-card" style="max-width:560px;margin-bottom:24px;">
            <h3>⚙️ ตั้งค่าระบบ</h3>
            <div id="settings-system-alert" class="admin-alert"></div>
            <div class="admin-field">
                <label>จำนวนวันหมดอายุแต้ม</label>
                <div style="display:flex;align-items:center;gap:10px;">
                    <input type="number" id="s-expire-days" value="90" min="1" max="3650" style="width:120px;" />
                    <span style="font-size:13px;color:#64748b;">วัน</span>
                </div>
                <p style="font-size:12px;color:#94a3b8;margin-top:4px;">นับจากวันที่ลูกค้าได้รับหรือใช้แต้มล่าสุด (ค่าเดิม 90 วัน)</p>
            </div>
            <div class="admin-field">
                <label>ไอคอนหน้าโปรไฟล์ลูกค้า</label>
                <input type="text" id="s-profile-icon" value="🍌" style="width:100px;font-size:20px;text-align:center;" maxlength="8" />
                <p style="font-size:12px;color:#94a3b8;margin-top:4px;">Emoji หรือข้อความสั้น ที่แสดงมุมขวาบนการ์ดแต้ม (ค่าเดิม 🍌)</p>
            </div>
            <div class="admin-field">
                <label>คำเรียกแต้ม</label>
                <input type="text" id="s-points-label" value="แต้ม" style="width:160px;" maxlength="20" />
                <p style="font-size:12px;color:#94a3b8;margin-top:4px;">ชื่อที่ใช้เรียกแต้มทั่วทั้งระบบ เช่น แต้ม / คะแนน / เหรียญ (ค่าเดิม แต้ม)</p>
            </div>
            <button class="banana-btn-primary" id="btn-save-system">💾 บันทึกตั้งค่าระบบ</button>
        </div>
        </div><!-- /stab-system -->

        <div id="stab-brand">
        <!-- Branding -->
        <div class="form-card" style="max-width:600px;margin-bottom:24px;">
            <h3>🎨 Branding & สีธีม</h3>
            <div id="settings-brand-alert" class="admin-alert"></div>
            <div class="admin-field"><label>ชื่อแบรนด์</label><input type="text" id="s-brand-name" placeholder="Premium Rewards" /></div>
            <div class="admin-field">
                <label>Logo URL</label>
                <input type="url" id="s-logo-url" placeholder="https://yoursite.com/logo.png" />
                <div style="margin-top:8px;padding:8px 12px;background:#f8f9fa;border-radius:8px;min-height:52px;display:flex;align-items:center;gap:10px;" id="s-logo-preview"><span style="font-size:2rem;">🏆</span><span style="color:#888;font-size:0.82rem;">ตัวอย่าง Logo</span></div>
                <p style="font-size:12px;color:#94a3b8;margin-top:4px;">แนะนำ PNG/SVG ความสูง 36px — ถ้าไม่ใส่จะแสดง emoji 🏆</p>
            </div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="admin-field">
                    <label>สีหลัก</label>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="color" id="s-primary-color" value="#e02020" style="width:48px;height:36px;border:1px solid #e2e8f0;border-radius:6px;cursor:pointer;padding:2px;" />
                        <input type="text" id="s-primary-text" value="#e02020" style="flex:1;font-family:monospace;" maxlength="7" />
                    </div>
                </div>
                <div class="admin-field">
                    <label>สีเข้ม (Hover)</label>
                    <div style="display:flex;gap:8px;align-items:center;">
                        <input type="color" id="s-dark-color" value="#b91414" style="width:48px;height:36px;border:1px solid #e2e8f0;border-radius:6px;cursor:pointer;padding:2px;" />
                        <input type="text" id="s-dark-text" value="#b91414" style="flex:1;font-family:monospace;" maxlength="7" />
                    </div>
                </div>
            </div>
            <!-- Preview -->
            <div style="margin:8px 0 16px;">
                <div style="font-size:12px;color:#64748b;margin-bottom:6px;">ตัวอย่าง Navbar:</div>
                <div id="s-navbar-preview" style="background:#e02020;padding:10px 20px;border-radius:8px;color:#fff;display:flex;align-items:center;gap:16px;font-family:sans-serif;">
                    <span id="s-preview-brand" style="font-size:16px;font-weight:700;">🏆 Premium Rewards</span>
                    <span style="margin-left:auto;background:rgba(255,255,255,.2);padding:4px 14px;border-radius:20px;font-size:13px;">⭐ 1,250 แต้ม</span>
                </div>
            </div>
            <div class="admin-field">
                <label>สีพื้นหลังเว็บ</label>
                <div style="display:flex;gap:8px;align-items:center;">
                    <input type="color" id="s-bg-color" value="#f1f5f9" style="width:48px;height:36px;border:1px solid #e2e8f0;border-radius:6px;cursor:pointer;padding:2px;" />
                    <input type="text" id="s-bg-text" value="#f1f5f9" style="flex:1;font-family:monospace;" maxlength="7" />
                    <span style="font-size:12px;color:#94a3b8;">ตัวอย่างสีพื้น: <span id="s-bg-preview" style="display:inline-block;width:20px;height:20px;border-radius:4px;background:#f1f5f9;border:1px solid #e2e8f0;vertical-align:middle;"></span></span>
                </div>
            </div>
            <button class="banana-btn-primary" id="btn-save-branding">💾 บันทึก Branding</button>
        </div>

        </div><!-- /stab-brand -->

        <div id="stab-banner" style="display:none">
        <div class="form-card" style="max-width:680px;">
            <h3>🖼️ จัดการ Banner (เลื่อนอัตโนมัติ)</h3>
            <div id="settings-banner-alert" class="admin-alert"></div>
            <div id="banners-list" style="display:flex;flex-direction:column;gap:10px;margin-bottom:16px;"></div>
            <div style="border:1.5px dashed #cbd5e1;border-radius:10px;padding:20px;background:#f8fafc;">
                <div style="font-size:14px;font-weight:600;color:#1e293b;margin-bottom:14px;">➕ เพิ่ม Banner ใหม่</div>
                <div class="admin-field"><label>ชื่อ Banner</label><input type="text" id="new-banner-title" placeholder="โปรโมชัน มิ.ย." /></div>
                <div class="admin-field"><label>Image URL *</label><input type="url" id="new-banner-img" placeholder="https://yoursite.com/banner.jpg" /></div>
                <div class="admin-field"><label>ลิงก์ (ถ้ามี)</label><input type="url" id="new-banner-link" placeholder="https://yoursite.com/shop" /></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="admin-field">
                        <label>เวลาเริ่มแสดง</label>
                        <input type="datetime-local" id="new-banner-start" />
                        <p style="font-size:11px;color:#94a3b8;margin-top:3px;">ว่าง = แสดงทันที</p>
                    </div>
                    <div class="admin-field">
                        <label>เวลาหยุดแสดง</label>
                        <input type="datetime-local" id="new-banner-end" />
                        <p style="font-size:11px;color:#94a3b8;margin-top:3px;">ว่าง = ไม่มีกำหนด</p>
                    </div>
                </div>
                <div class="admin-field">
                    <label>ลำดับแสดง (น้อย = แสดงก่อน)</label>
                    <input type="number" id="new-banner-sort" value="0" min="0" style="width:120px;" />
                </div>
                <div style="display:flex;gap:10px;">
                    <button class="banana-btn-primary" id="btn-add-banner" style="flex:1;">เพิ่ม Banner</button>
                </div>
            </div>
        </div>
        </div><!-- /stab-banner -->

        <div id="stab-tg" style="display:none">
        <div class="form-card" style="max-width:560px;">
            <h3>📱 Telegram Integration</h3>
            <div id="settings-tg-alert" class="admin-alert"></div>
            <div class="admin-field">
                <label>Bot Token</label>
                <input type="password" id="s-tg-token" placeholder="110xxxxxxx:AAxxxxxxxxxxxxxxxx" />
                <p style="font-size:12px;color:#94a3b8;margin-top:4px;">ได้จาก @BotFather บน Telegram</p>
            </div>
            <div class="admin-field">
                <label>Group จัดซื้อ (Chat ID)</label>
                <input type="text" id="s-tg-purchasing" placeholder="-100xxxxxxxxxx" />
            </div>
            <div class="admin-field">
                <label>Group แอดมิน (Chat ID)</label>
                <input type="text" id="s-tg-admin" placeholder="-100xxxxxxxxxx" />
            </div>
            <button class="banana-btn-primary" id="btn-save-tg">💾 บันทึก Telegram</button>
        </div>
        </div><!-- /stab-tg -->

        <div id="stab-fb" style="display:none">
        <div class="form-card" style="max-width:560px;">
            <h3>📊 Facebook Conversions API</h3>
            <div id="settings-fb-alert" class="admin-alert"></div>
            <div class="admin-field">
                <label>Pixel ID</label>
                <input type="text" id="s-fb-pixel" placeholder="xxxxxxxxxxxxxxxxxx" />
            </div>
            <div class="admin-field">
                <label>Access Token</label>
                <input type="password" id="s-fb-token" placeholder="EAAxxxxxxxxxxxxxxxx..." />
                <p style="font-size:12px;color:#94a3b8;margin-top:4px;">System User Access Token จาก Facebook Business Manager</p>
            </div>
            <button class="banana-btn-primary" id="btn-save-fb">💾 บันทึก Facebook CAPI</button>
        </div>
        </div><!-- /stab-fb -->

    </div><!-- /tab-settings -->

    </div><!-- /.admin-main -->
</div><!-- /.banana-admin-wrap -->

<script>
jQuery(function($){
    var currentIsSuperadmin = <?php echo $admin['is_superadmin'] ? 'true' : 'false'; ?>;
    var STATUS_LABEL = { pending:'⏳ รอตรวจสอบ', packing:'📦 กำลังแพ็ค', shipped:'🚚 จัดส่งแล้ว', cancelled:'❌ ยกเลิก' };
    var charts = {};
    var pollTimer = null;
    var exportData = { 'top-balance':[], 'top-redeemers':[], 'top-products':[] };
    var expRows = [];

    // ─── Tab switching (Sidebar) ─────────────────────
    window.switchTab = function(tab) {
        var $ = jQuery;
        $('.sidebar-item, .sidebar-subitem').removeClass('active');
        $('.sidebar-item[data-tab="'+tab+'"], .sidebar-subitem[data-tab="'+tab+'"]').addClass('active');
        var $sub = $('.sidebar-subitem[data-tab="'+tab+'"]');
        if ($sub.length) $sub.closest('.sidebar-group').find('.sidebar-group-toggle').addClass('active');

        var settingsTabs = ['settings','settings-system','settings-brand','settings-banner','settings-tg','settings-fb'];
        if (settingsTabs.indexOf(tab) >= 0) {
            $('.tab-content').hide();
            $('#tab-settings').show();
            var stabMap = {'settings':'brand','settings-system':'system','settings-brand':'brand','settings-banner':'banner','settings-tg':'tg','settings-fb':'fb'};
            var stab = stabMap[tab] || 'brand';
            $('#stab-system,#stab-brand,#stab-banner,#stab-tg,#stab-fb').hide();
            $('#stab-'+stab).show();
            $('.settings-subtab').removeClass('active');
            $('.settings-subtab[data-stab="'+stab+'"]').addClass('active');
            setTimeout(function(){ if (window.loadSettings) window.loadSettings(); }, 50);
        } else {
            $('.tab-content').hide();
            $('#tab-' + tab).show();
            setTimeout(function(){
                if (tab === 'admins'    && window.loadAdmins)      window.loadAdmins();
                if (tab === 'customers' && window.loadCustomers)   window.loadCustomers(1);
                if (tab === 'orders'    && window.startPoll)       window.startPoll();
                else if (tab !== 'orders' && window.stopPoll)      window.stopPoll();
                if (tab === 'products'     && window.loadProducts)    window.loadProducts(1);
                if (tab === 'log-points'   && window.loadLogPoints)   window.loadLogPoints(1);
                if (tab === 'log-admin'    && window.loadLogAdmin)    window.loadLogAdmin(1);
                if (tab === 'log-address'  && window.loadLogAddress)  window.loadLogAddress(1);
                if (tab === 'log-password' && window.loadLogPassword) window.loadLogPassword(1);
                if (tab === 'log-products' && window.loadLogProducts) window.loadLogProducts(1);
            }, 50);
        }
    };;

    $(document).on('click', '.sidebar-item[data-tab], .sidebar-subitem[data-tab]', function(e){
        e.preventDefault();
        window.switchTab($(this).data('tab'));
    });

    $(document).on('click', '.sidebar-group-toggle', function(e){
        e.preventDefault();
        var group = $(this).data('group');
        $('#submenu-'+group).toggleClass('open');
        $(this).find('.sidebar-arrow').toggleClass('open');
    });

    // ── Sidebar toggle with localStorage ──
    var sidebarCollapsed = localStorage.getItem('banana_sidebar_collapsed') === '1';
    if (sidebarCollapsed) $('#admin-sidebar').addClass('collapsed');
    $('#sidebar-toggle').on('click', function(){
        $('#admin-sidebar').toggleClass('collapsed');
        var isCollapsed = $('#admin-sidebar').hasClass('collapsed');
        localStorage.setItem('banana_sidebar_collapsed', isCollapsed ? '1' : '0');
        $(this).attr('title', isCollapsed ? 'ขยาย Sidebar' : 'ย่อ Sidebar');
    });

    // ── Mobile sidebar drawer ──
    function isMobile() { return window.innerWidth <= 640; }
    function openMobileSidebar() {
        $('#admin-sidebar').addClass('mobile-open');
        $('#admin-mobile-overlay').addClass('active');
        $('#admin-mobile-ham').html('✕');
    }
    function closeMobileSidebar() {
        $('#admin-sidebar').removeClass('mobile-open');
        $('#admin-mobile-overlay').removeClass('active');
        $('#admin-mobile-ham').html('&#9776;');
    }
    $(window).on('resize', function(){
        if (!isMobile()) closeMobileSidebar();
    });
    $('#admin-mobile-ham').on('click', function(){
        if ($('#admin-sidebar').hasClass('mobile-open')) closeMobileSidebar();
        else openMobileSidebar();
    });
    $('#admin-mobile-overlay').on('click', closeMobileSidebar);
    // ปิด sidebar เมื่อกดเมนู (บนมือถือ)
    $('#admin-sidebar').on('click', '.sidebar-item:not(.sidebar-group-toggle), .sidebar-logout', function(){
        if (isMobile()) closeMobileSidebar();
    });

    // Keep old .admin-tab support
    $('.admin-tab').on('click', function(){
        var tab = $(this).data('tab');
        window.switchTab(tab);
    });

    // ─── DASHBOARD ───────────────────────────────────
    $('#dash-load').on('click', function(){ window.loadDashboard(); });

    $('.dash-preset').on('click', function(){
        var p = $(this).data('preset'), now = new Date();
        if (p === 'today') {
            var d = now.toISOString().slice(0,10);
            $('#dash-from, #dash-to').val(d);
        } else if (p === 'month') {
            $('#dash-from').val(now.getFullYear()+'-'+String(now.getMonth()+1).padStart(2,'0')+'-01');
            $('#dash-to').val(now.toISOString().slice(0,10));
        } else {
            $('#dash-from').val(now.getFullYear()+'-01-01');
            $('#dash-to').val(now.toISOString().slice(0,10));
        }
        window.loadDashboard();
    });

    window.loadDashboard = function(){
        $.post(bananaAjax.ajaxurl, {
            action:    'banana_admin_get_stats',
            nonce:     bananaAjax.nonce,
            date_from: $('#dash-from').val(),
            date_to:   $('#dash-to').val(),
        }, function(res){
            if (!res.success) return;
            var d = res.data;
            // KPI
            var s = d.stats;
            $('#k-total-customers').text(fmt(s.total_customers));
            $('#k-points-balance').text(fmt(s.total_points_balance));
            $('#k-total-orders').text(fmt(s.total_orders));
            $('#k-customers-earned').text(fmt(s.customers_earned));
            $('#k-points-earned').text(fmt(s.points_earned));
            $('#k-points-used').text(fmt(s.points_used));
            $('#k-customers-redeemed').text(fmt(s.customers_redeemed));
            $('#k-points-expired').text(fmt(s.points_expired));
            $('#k-customers-expired').text(fmt(s.customers_expired));
            // กราฟ
            drawStatusChart(d.status_chart);
            drawTrendChart(d.order_trend);
            drawEarnRedeemChart(d.earn_vs_redeem);
            drawMonthlyChart(d.points_monthly);
            // ตาราง
            renderTopBalance(d.top_balance);
            renderTopRedeemers(d.top_redeemers);
            renderTopProducts(d.top_products);
            exportData['top-balance']   = d.top_balance;
            exportData['top-redeemers'] = d.top_redeemers;
            exportData['top-products']  = d.top_products;
        });
    }

    function drawStatusChart(data){
        destroyChart('chart-status');
        if (!data.length) return;
        var labels = data.map(function(r){ return STATUS_LABEL[r.status]||r.status; });
        var values = data.map(function(r){ return parseInt(r.count); });
        charts['chart-status'] = new Chart(document.getElementById('chart-status'), {
            type: 'doughnut',
            data: { labels: labels, datasets:[{ data: values, backgroundColor: ['#f39c12','#3498db','#9b59b6','#e74c3c'] }] },
            options: { plugins:{ legend:{ labels:{ color:'#fff' } } } }
        });
    }

    function drawTrendChart(data){
        destroyChart('chart-trend');
        if (!data.length) return;
        charts['chart-trend'] = new Chart(document.getElementById('chart-trend'), {
            type: 'line',
            data: { labels: data.map(function(r){return r.day;}), datasets:[{
                label:'ออเดอร์', data: data.map(function(r){return r.count;}),
                borderColor:'#d4a843', backgroundColor:'rgba(212,168,67,.15)', tension:.3, fill:true
            }]},
            options: baseChartOpts()
        });
    }

    function drawEarnRedeemChart(data){
        destroyChart('chart-earn-redeem');
        if (!data.length) return;
        charts['chart-earn-redeem'] = new Chart(document.getElementById('chart-earn-redeem'), {
            type: 'bar',
            data: { labels: data.map(function(r){return r.day;}), datasets:[
                { label:'รับพ้อย', data: data.map(function(r){return r.earned;}), backgroundColor:'#27ae60' },
                { label:'แลกของ',  data: data.map(function(r){return r.redeemed;}), backgroundColor:'#e74c3c' },
            ]},
            options: baseChartOpts()
        });
    }

    function drawMonthlyChart(data){
        destroyChart('chart-monthly');
        if (!data.length) return;
        charts['chart-monthly'] = new Chart(document.getElementById('chart-monthly'), {
            type: 'bar',
            data: { labels: data.map(function(r){return r.month;}), datasets:[
                { label:'แจก', data: data.map(function(r){return r.given;}), backgroundColor:'#27ae60' },
                { label:'ใช้',  data: data.map(function(r){return r.used;}),  backgroundColor:'#e74c3c' },
            ]},
            options: baseChartOpts()
        });
    }

    function baseChartOpts(){
        return { scales:{ x:{ ticks:{color:'#aaa'} }, y:{ ticks:{color:'#aaa'} } }, plugins:{ legend:{ labels:{color:'#fff'} } } };
    }
    function destroyChart(id){ if (charts[id]) { charts[id].destroy(); delete charts[id]; } }

    function renderTopBalance(rows){
        var h = '<table class="admin-table"><thead><tr><th>#</th><th>Username</th><th>ชื่อ</th><th>แต้มคงเหลือ</th><th>Login ล่าสุด</th></tr></thead><tbody>';
        $.each(rows, function(i,r){ h += '<tr><td>'+(i+1)+'</td><td>'+r.username+'</td><td>'+r.full_name+'</td><td>'+fmt(r.total_points)+'</td><td>'+(r.last_login_at||'-')+'</td></tr>'; });
        $('#tbl-top-balance').html(h+'</tbody></table>');
    }
    function renderTopRedeemers(rows){
        var h = '<table class="admin-table"><thead><tr><th>#</th><th>Username</th><th>ชื่อ</th><th>แต้มที่ใช้</th><th>จำนวนครั้ง</th></tr></thead><tbody>';
        $.each(rows, function(i,r){ h += '<tr><td>'+(i+1)+'</td><td>'+r.username+'</td><td>'+r.full_name+'</td><td>'+fmt(r.total_used)+'</td><td>'+r.redeem_count+'</td></tr>'; });
        $('#tbl-top-redeemers').html(h+'</tbody></table>');
    }
    function renderTopProducts(rows){
        var h = '<table class="admin-table"><thead><tr><th>#</th><th>สินค้า</th><th>หมวดหมู่</th><th>แลกทั้งหมด</th><th>แต้มรวม</th></tr></thead><tbody>';
        $.each(rows, function(i,r){ h += '<tr><td>'+(i+1)+'</td><td>'+r.item_name+'</td><td>'+r.category+'</td><td>'+r.redeem_count+'</td><td>'+fmt(r.total_points_used)+'</td></tr>'; });
        $('#tbl-top-products').html(h+'</tbody></table>');
    }

    // ─── Export Excel ──────────────────────────────────
    $(document).on('click', '.export-btn', function(){
        var key  = $(this).data('table');
        var rows = exportData[key];
        if (!rows || !rows.length) return alert('ไม่มีข้อมูล');
        var ws = XLSX.utils.json_to_sheet(rows);
        var wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, key);
        XLSX.writeFile(wb, 'banana-' + key + '-' + new Date().toISOString().slice(0,10) + '.xlsx');
    });

    // ─── ORDERS ───────────────────────────────────────
    var st;
    $('#ord-search').on('input', function(){ clearTimeout(st); st = setTimeout(function(){ loadOrders(1); }, 400); });
    $('#ord-status, #ord-from, #ord-to').on('change', function(){ loadOrders(1); });

    window.startPoll = function(){
        window.loadOrders(1);
        window.stopPoll();
        pollTimer = setInterval(function(){ window.loadOrders(); }, 15000);
    }
    window.stopPoll = function(){ if (pollTimer) { clearInterval(pollTimer); pollTimer = null; } }

    var curPage = 1;
    window.loadOrders = function(page){
        page = page || curPage;
        $.post(bananaAjax.ajaxurl, {
            action:    'banana_admin_get_orders',
            nonce:     bananaAjax.nonce,
            status:    $('#ord-status').val(),
            search:    $('#ord-search').val(),
            date_from: $('#ord-from').val(),
            date_to:   $('#ord-to').val(),
            page:      page,
        }, function(res){
            if (!res.success) return;
            curPage = page;
            var d = res.data;
            if (d.new_count > 0) $('#new-order-badge').text('🔴 ' + d.new_count + ' ออเดอร์ใหม่').show();
            else $('#new-order-badge').hide();
            renderOrders(d.orders);
            renderPagination(d.pages, page);
        });
    }

    function renderOrders(orders){
        if (!orders.length){ $('#orders-table-wrap').html('<p style="padding:20px">ไม่พบออเดอร์</p>'); return; }
        var h = '<table class="admin-table"><thead><tr><th>เลขออเดอร์</th><th>ลูกค้า</th><th>สินค้า</th><th>แต้ม</th><th>ที่อยู่</th><th>สถานะ</th><th>พัสดุ</th><th>วันที่</th><th></th></tr></thead><tbody>';
        $.each(orders, function(i,o){
            var addr = [o.subdistrict, o.district, o.province, o.zipcode].filter(Boolean).join(' ');
            var isCancelled = o.status === 'cancelled';
            h += '<tr style="'+(isCancelled?'opacity:.55;':'')+'">' +
                '<td><strong>'+o.order_number+'</strong>'+(o.is_flash_sale=='1'?' ⚡':'')+'</td>' +
                '<td>'+esc(o.username)+'<br><small style="color:var(--text-3);">'+esc(o.full_name)+'</small><br><small style="color:var(--text-3);">📱 '+esc(o.phone||'—')+'</small></td>' +
                '<td>'+esc(o.item_name)+(parseInt(o.quantity)>1?' ×'+o.quantity:'')+'</td>' +
                '<td style="font-weight:700;color:var(--red);">'+fmt(o.points_used)+'</td>' +
                '<td style="font-size:12px;max-width:160px;" title="'+esc(o.address_detail)+' '+esc(addr)+'">'+esc(addr)+'</td>' +
                '<td><span class="badge s-'+o.status+'">'+(STATUS_LABEL[o.status]||o.status)+'</span></td>' +
                '<td style="font-size:12px;">'+(o.tracking_no?'<a href="'+(o.tracking_link||'#')+'" target="_blank" style="color:var(--red);">'+esc(o.tracking_no)+'</a>':'-')+'</td>' +
                '<td style="font-size:12px;white-space:nowrap;">'+o.redeemed_at.slice(0,10)+'</td>' +
                '<td><button class="banana-btn-sm edit-ord-btn" data-id="'+o.id+'" data-num="'+o.order_number+'" data-status="'+o.status+'" data-track="'+(o.tracking_no||'')+'" data-link="'+(o.tracking_link||'')+'" data-note="'+(o.admin_note||'')+'" data-pts="'+o.points_used+'" data-phone="'+(o.phone||'')+'" data-name="'+esc(o.full_name)+'" data-item="'+esc(o.item_name)+'" data-addr="'+esc(o.address_detail+' '+addr)+'" '+(isCancelled?'title="ออเดอร์ถูกยกเลิกแล้ว"':'')+'>✏️</button></td>' +
            '</tr>';
        });
        $('#orders-table-wrap').html(h+'</tbody></table>');
    }

    function renderPagination(pages, cur){
        var h = '';
        for (var i=1; i<=pages; i++) h += '<button class="page-btn'+(i==cur?' active':'')+'" data-page="'+i+'">'+i+'</button>';
        $('#orders-pagination').html(h);
    }
    $(document).on('click', '.page-btn', function(){ loadOrders($(this).data('page')); });

    // Modal แก้ออเดอร์
    $(document).on('click', '.edit-ord-btn', function(){
        var b=$(this), st=b.data('status');
        $('#oem-id').val(b.data('id'));
        $('#oem-num').text(b.data('num'));
        $('#oem-status').val(st);
        $('#oem-track').val(b.data('track')||'');
        $('#oem-link').val(b.data('link')||'');
        $('#oem-note').val(b.data('note')||'');
        $('#oem-phone').val(b.data('phone')||'');
        $('#oem-err').hide().removeClass('show');
        // info box
        $('#oem-info').html(
            '👤 <strong>'+esc(b.data('name')||'')+'</strong> | 📱 '+(b.data('phone')||'—')+
            '<br>🎁 '+esc(b.data('item')||'')+
            '<br>📍 '+esc(b.data('addr')||'')
        );
        // cancelled warning
        $('#oem-cancel-warn').hide();
        $('#oem-refund-pts').text(fmt(b.data('pts')));
        $('#oem-status').off('change.warn').on('change.warn', function(){
            $('#oem-cancel-warn').toggle($(this).val()==='cancelled' && st!=='cancelled');
        });
        // ถ้า order cancelled แล้ว ปิด status select (ไม่ให้แก้)
        if (st === 'cancelled') {
            $('#oem-status').prop('disabled', true);
            $('#oem-info').append('<br><span style="color:#991b1b;font-size:12px;">⚠️ ออเดอร์นี้ถูกยกเลิกแล้ว ไม่สามารถเปลี่ยนสถานะได้</span>');
        } else {
            $('#oem-status').prop('disabled', false);
        }
        $('#order-edit-modal').css('display','flex');
    });
    $('#oem-save').on('click', function(){
        var $btn=$(this);
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $('#oem-err').hide().removeClass('show');
        $.post(bananaAjax.ajaxurl, {
            action:        'banana_admin_update_order',
            nonce:         bananaAjax.nonce,
            order_id:      $('#oem-id').val(),
            status:        $('#oem-status').prop('disabled') ? undefined : $('#oem-status').val(),
            tracking_no:   $('#oem-track').val(),
            tracking_link: $('#oem-link').val(),
            admin_note:    $('#oem-note').val(),
        }, function(res){
            if (res.success) {
                $('#order-edit-modal').css('display','none');
                window.loadOrders();
                // แสดง toast
                var $toast = $('<div>').text('✅ '+res.data.message).css({
                    position:'fixed',bottom:'24px',left:'50%',transform:'translateX(-50%)',
                    background:'#166534',color:'#fff',padding:'12px 24px',borderRadius:'12px',
                    fontSize:'14px',fontWeight:'600',zIndex:99999,boxShadow:'0 8px 24px rgba(0,0,0,.2)',
                    whiteSpace:'nowrap'
                }).appendTo('body').hide().fadeIn(200);
                setTimeout(function(){ $toast.fadeOut(400, function(){ $toast.remove(); }); }, 3500);
            } else {
                $('#oem-err').addClass('show').text(res.data.message).show();
            }
            $btn.prop('disabled',false).text('💾 บันทึก');
        });
    });

    // ─── เติมแต้ม ──────────────────────────────────────
    $('#pt-submit').on('click', function(){
        var $btn=$(this), $res=$('#pt-result');
        $btn.prop('disabled',true).text('กำลังดำเนินการ...');
        $res.hide();
        $.post(bananaAjax.ajaxurl,{ action:'banana_admin_add_points', nonce:bananaAjax.nonce,
            username:$('#pt-user').val(), points:$('#pt-pts').val(), note:$('#pt-note').val()
        }, function(r){
            if(r.success){
                $res.css({background:'#f0fdf4',color:'#166534',border:'1px solid #86efac'}).text('✅ '+r.data.message).show();
                $('#pt-user,#pt-pts,#pt-note').val('');
            } else {
                $res.css({background:'#fef2f2',color:'#991b1b',border:'1px solid #fca5a5'}).text('❌ '+r.data.message).show();
            }
            $btn.prop('disabled',false).text('✅ ยืนยัน');
        });
    });

    // ─── Upload CSV เติมแต้ม ────────────────────────────
    var ptsCsvRows = [];
    $('#btn-dl-points-template').on('click', function(){
        var csv = '\uFEFF' + 'username,points,note\nuser001,500,โปรโมชั่น\nuser002,-100,หักแต้ม\n';
        var blob = new Blob([csv], {type:'text/csv;charset=utf-8'});
        var a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'points-template.csv';
        a.click();
    });
    $('#pts-csv-file').on('change', function(){
        var file = this.files[0]; if (!file) return;
        $('#pts-csv-drop span:nth-child(2)').text(file.name);
        var reader = new FileReader();
        reader.onload = function(e){
            var text = e.target.result;
            // ถ้ายังเพี้ยน ลอง decode ด้วย windows-874
            if (/[^\x00-\x7F]/.test(text) && text.indexOf('�') !== -1) {
                var reader2 = new FileReader();
                reader2.onload = function(e2){ parsePtsCsv(e2.target.result); };
                reader2.readAsText(file, 'windows-874');
                return;
            }
            parsePtsCsv(text);
        };
        reader.readAsText(file, 'UTF-8');
    });
    function parsePtsCsv(text){
        if (text.charCodeAt(0) === 0xFEFF) text = text.slice(1);
        var rows = parseCSV(text);
        if (rows.length < 2) return;
        var headers = rows[0].map(function(h){ return h.trim().toLowerCase(); });
        var iU = headers.indexOf('username'), iP = headers.indexOf('points'), iN = headers.indexOf('note');
        ptsCsvRows = [];
        var tbody = '';
        for (var i=1;i<rows.length;i++){
            var c = rows[i];
            if (!c[iU] || !c[iU].trim()) continue;
            var pts = (iP>=0 ? c[iP] : '').trim().replace(/,/g,'');
            var note = (iN>=0 ? c[iN] : '').trim();
            var row = {username:c[iU].trim(), points:pts, note:note};
            ptsCsvRows.push(row);
            tbody += '<tr><td>'+row.username+'</td><td style="color:'+(parseFloat(row.points)<0?'#991b1b':'#166534')+';">'+row.points+'</td><td>'+esc(row.note)+'</td></tr>';
        }
        $('#pts-csv-count').text(ptsCsvRows.length);
        $('#pts-csv-table tbody').html(tbody);
        $('#pts-csv-preview').show();
        if (ptsCsvRows.length) $('#btn-import-pts-csv').show();
    }
    $('#btn-import-pts-csv').on('click', async function(){
        if (!ptsCsvRows.length) return;
        var $btn=$(this), $alert=$('#pts-import-alert'), $prog=$('#pts-import-progress');
        $btn.hide(); $prog.show();
        $alert.removeClass('show admin-alert-error admin-alert-success');
        var ok=0, fail=0;
        for (var i=0;i<ptsCsvRows.length;i++){
            $('#pts-prog-text').text((i+1)+'/'+ptsCsvRows.length);
            $('#pts-prog-bar').css('width',((i+1)/ptsCsvRows.length*100)+'%');
            var r = ptsCsvRows[i];
            var res = await $.post(bananaAjax.ajaxurl,{action:'banana_admin_add_points',nonce:bananaAjax.nonce,username:r.username,points:r.points,note:r.note||'Import CSV'});
            if (res.success) ok++; else fail++;
        }
        $prog.hide();
        $alert.addClass('show '+(fail?'admin-alert-error':'admin-alert-success'))
              .text('✅ สำเร็จ '+ok+' รายการ'+(fail?' ❌ ล้มเหลว '+fail+' รายการ':''));
        $alert.show();
    });

    // ─── รีเซ็ตรหัส ────────────────────────────────────
    $('#rp-gen').on('click', function(){
        var chars = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789';
        var pw = '';
        for (var i=0;i<8;i++) pw += chars[Math.floor(Math.random()*chars.length)];
        $('#rp-pass').val(pw).attr('type','text');
    });
    $('#rp-submit').on('click', function(){
        var $btn=$(this), $res=$('#rp-result');
        $btn.prop('disabled',true).text('กำลังรีเซ็ต...');
        $res.hide();
        $.post(bananaAjax.ajaxurl,{ action:'banana_admin_reset_password', nonce:bananaAjax.nonce,
            username:$('#rp-user').val(), new_password:$('#rp-pass').val(), note:$('#rp-note').val()
        }, function(r){
            if(r.success){
                $res.css({background:'#f0fdf4',color:'#166534',border:'1px solid #86efac'}).text('✅ '+r.data.message).show();
                $('#rp-user,#rp-pass,#rp-note').val('');
            } else {
                $res.css({background:'#fef2f2',color:'#991b1b',border:'1px solid #fca5a5'}).text('❌ '+r.data.message).show();
            }
            $btn.prop('disabled',false).text('🔑 รีเซ็ตรหัสผ่าน');
        });
    });

    // ─── Export แต้มใกล้หมด ────────────────────────────
    $('#exp-load').on('click', function(){
        expRows = [];
        $('#exp-export').hide();
        $('#exp-table').html('กำลังโหลด...');
        $.post(bananaAjax.ajaxurl,{ action:'banana_admin_export_expiring', nonce:bananaAjax.nonce,
            expire_from:$('#exp-from').val(), expire_to:$('#exp-to').val()
        }, function(r){
            if (!r.success) return;
            expRows = r.data.rows;
            $('#exp-count').text('พบ ' + r.data.count + ' คน');
            if (!expRows.length){ $('#exp-table').html('<p>ไม่พบข้อมูล</p>'); return; }
            var h = '<table class="admin-table"><thead><tr><th>Username</th><th>ชื่อ</th><th>เบอร์</th><th>อีเมล</th><th>แต้ม</th><th>หมดอายุ</th><th>วันเตือน</th></tr></thead><tbody>';
            $.each(expRows, function(i,r){ h += '<tr><td>'+r.username+'</td><td>'+r.full_name+'</td><td>'+r.phone+'</td><td>'+r.email+'</td><td>'+fmt(r.total_points)+'</td><td>'+r.points_expire_at+'</td><td>'+r.notify_date+'</td></tr>'; });
            $('#exp-table').html(h+'</tbody></table>');
            $('#exp-export').show();
        });
    });

    $('#exp-export').on('click', function(){
        if (!expRows.length) return;
        var ws = XLSX.utils.json_to_sheet(expRows);
        var wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'expiring');
        XLSX.writeFile(wb, 'banana-expiring-' + new Date().toISOString().slice(0,10) + '.xlsx');
    });

    // ─── Logout ───────────────────────────────────────
    $('#admin-logout').on('click', function(e){
        e.preventDefault();
        $.post(bananaAjax.ajaxurl,{action:'banana_logout',nonce:bananaAjax.nonce},function(r){ if(r.success) location.href=r.data.redirect; });
    });

    window.fmt = function(n){ return parseFloat(n||0).toLocaleString('th-TH',{maximumFractionDigits:0}); }

    // ══════════════════════════════════════════════
    // Tab: Customers
    // ══════════════════════════════════════════════
    var custPage = 1, custSearch = '', custStatusFilter = '', allCsvRows = [];

    window.loadCustomers = function(page) {
        page = page || 1; custPage = page;
        $('#customers-tbody').html('<tr><td colspan="9" style="text-align:center;padding:28px;"><div class="admin-spinner"></div></td></tr>');
        $.post(bananaAjax.ajaxurl, {
            action: 'banana_admin_get_customers',
            nonce: bananaAjax.nonce,
            page: page,
            search: custSearch,
            status_filter: custStatusFilter,
        }, function(res) {
            if (!res.success) return;
            var rows = res.data.customers, html = '';
            if (!rows.length) {
                html = '<tr><td colspan="9" style="text-align:center;padding:28px;color:#94a3b8;">ไม่พบข้อมูล</td></tr>';
            } else {
                $.each(rows, function(i, c) {
                    var isActive = c.active == '1';
                    var badge = isActive
                        ? '<span style="background:#f0fdf4;color:#166534;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;">เปิด</span>'
                        : '<span style="background:#fef2f2;color:#991b1b;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;">ปิด</span>';
                    var toggleBtn = '<button class="banana-btn-sm" style="'+(isActive?'background:#fef3c7;color:#92400e;':'background:#f0fdf4;color:#166534;')+'" data-id="'+c.id+'" onclick="toggleCustomer(this)">'+(isActive?'🔒 ปิด':'🔓 เปิด')+'</button>';
                    html += '<tr>';
                    html += '<td style="color:#94a3b8;">' + c.id + '</td>';
                    html += '<td><strong>' + esc(c.username) + '</strong></td>';
                    html += '<td>' + esc(c.full_name || '—') + '</td>';
                    html += '<td>' + esc(c.phone || '—') + '</td>';
                    html += '<td style="color:#e02020;font-weight:700;">' + fmt(c.total_points) + '</td>';
                    html += '<td style="color:#94a3b8;font-size:12px;">' + (c.last_login_at ? c.last_login_at.substr(0,16) : '—') + '</td>';
                    html += '<td>' + badge + '</td>';
                    html += '<td style="color:#94a3b8;font-size:12px;">' + (c.created_at ? c.created_at.substr(0,10) : '—') + '</td>';
                    html += '<td style="white-space:nowrap;">';
                    html += '<button class="banana-btn-sm" style="background:#fef2f2;color:#991b1b;margin-right:4px;" data-id="'+c.id+'" data-user="'+esc(c.username)+'" onclick="resetPassFromTable(this)">รีเซ็ตรหัส</button>';
                    html += toggleBtn;
                    html += '</td>';
                    html += '</tr>';
                });
            }
            $('#customers-tbody').html(html);

            // Pagination
            var total = res.data.total, pages = Math.ceil(total / 20), pHtml = '';
            pHtml += '<span style="font-size:13px;color:#64748b;">ทั้งหมด ' + total + ' คน</span>';
            if (pages > 1) {
                for (var p = 1; p <= pages; p++) {
                    pHtml += '<button class="banana-btn-sm ' + (p===page?'banana-btn-primary':'banana-btn-secondary') + '" data-p="'+p+'" onclick="loadCustomers('+p+')">' + p + '</button>';
                }
            }
            $('#customers-pagination').html(pHtml);
        });
    }

    window.toggleCustomer = function(btn) {
        var id = $(btn).data('id');
        $(btn).prop('disabled', true).text('...');
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_toggle_customer',nonce:bananaAjax.nonce,id:id}, function(res){
            if (res.success) loadCustomers(custPage);
            else { alert('❌ '+res.data.message); $(btn).prop('disabled',false); }
        });
    };

    // Load when tab opens
    $(document).on('click', '.admin-tab[data-tab="customers"]', function() {
        loadCustomers(1);
    });

    // Search + status filter
    var custSearchTimer;
    $('#cust-search').on('input', function() {
        custSearch = $(this).val();
        clearTimeout(custSearchTimer);
        custSearchTimer = setTimeout(function(){ loadCustomers(1); }, 400);
    });
    $('#cust-status-filter').on('change', function() {
        custStatusFilter = $(this).val();
        loadCustomers(1);
    });

    // Add single customer
    $('#btn-add-customer').on('click', function() {
        var $btn = $(this), $alert = $('#add-cust-alert');
        var username = $('#cust-username').val().trim();
        var phone    = $('#cust-phone').val().trim();
        var name     = $('#cust-name').val().trim();
        var password = $('#cust-password').val().trim();
        var points   = parseInt($('#cust-points').val()) || 0;
        if (!username || !phone || !name) {
            $alert.addClass('show admin-alert-error').text('กรุณากรอก username, เบอร์โทร และชื่อ');
            return;
        }
        $btn.prop('disabled', true).text('กำลังเพิ่ม...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        $.post(bananaAjax.ajaxurl, {
            action: 'banana_admin_add_customer',
            nonce: bananaAjax.nonce,
            username: username, phone: phone,
            full_name: name, password: password,
            initial_points: points,
        }, function(res) {
            if (res.success) {
                $alert.addClass('show admin-alert-success').text('✅ เพิ่มลูกค้าสำเร็จ! ' + res.data.message);
                $('#cust-username,#cust-phone,#cust-name,#cust-password').val('');
                $('#cust-points').val('0');
                loadCustomers(1);
            } else {
                $alert.addClass('show admin-alert-error').text('❌ ' + res.data.message);
            }
            $btn.prop('disabled', false).text('เพิ่มลูกค้า');
        });
    });

    // Download CSV Template
    $('#btn-download-template').on('click', function() {
        var csv = "username,phone,full_name,password,points\n";
        csv += "user001,0812345678,สมชาย ใจดี,,500\n";
        csv += "user002,0898765432,สมหญิง รักดี,mypass123,1000\n";
        var blob = new Blob(["﻿" + csv], {type:'text/csv;charset=utf-8'});
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url; a.download = 'banana-customers-template.csv';
        document.body.appendChild(a); a.click();
        document.body.removeChild(a); URL.revokeObjectURL(url);
    });

    // CSV File Preview
    $('#csv-file').on('change', function(e) {
        var file = e.target.files[0];
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function(ev) {
            var lines = ev.target.result.split(/\r?\n/).filter(function(l){ return l.trim(); });
            var headers = lines[0].split(',').map(function(h){ return h.trim().toLowerCase(); });
            allCsvRows = [];
            var tbody = '';
            for (var i = 1; i < lines.length; i++) {
                var cols = lines[i].split(',');
                var row = {
                    username:  (cols[0]||'').trim(),
                    phone:     (cols[1]||'').trim(),
                    full_name: (cols[2]||'').trim(),
                    password:  (cols[3]||'').trim(),
                    points:    parseInt((cols[4]||'0').trim()) || 0,
                };
                if (!row.username || !row.phone) continue;
                allCsvRows.push(row);
                if (i <= 6) { // preview 5 rows
                    tbody += '<tr><td>'+esc(row.username)+'</td><td>'+esc(row.phone)+'</td><td>'+esc(row.full_name)+'</td><td>'+(row.password?'***':'ใช้เบอร์โทร')+'</td><td>'+row.points+'</td></tr>';
                }
            }
            if (allCsvRows.length > 5) tbody += '<tr><td colspan="5" style="text-align:center;color:#94a3b8;font-size:12px;">... และอีก '+(allCsvRows.length-5)+' รายการ</td></tr>';
            $('#csv-count').text(allCsvRows.length);
            $('#csv-preview-table tbody').html(tbody);
            $('#csv-preview').show();
            $('#btn-import-csv').show();
            $('#import-alert').removeClass('show');
        };
        reader.readAsText(file, 'UTF-8');
    });

    // Import CSV
    $('#btn-import-csv').on('click', function() {
        if (!allCsvRows.length) return;
        var $btn = $(this), $alert = $('#import-alert');
        $btn.prop('disabled', true).text('กำลัง import...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        $('#import-progress').show();
        var total = allCsvRows.length, done = 0, errors = [];

        function importNext(idx) {
            if (idx >= allCsvRows.length) {
                // Done
                $('#import-progress-bar').css('width','100%');
                $('#import-progress-text').text(total+'/'+total);
                var msg = '✅ Import สำเร็จ ' + done + '/' + total + ' รายการ';
                if (errors.length) msg += ' | ❌ ซ้ำ/ผิดพลาด ' + errors.length + ' รายการ: ' + errors.slice(0,3).join(', ') + (errors.length>3?'...':'');
                $alert.addClass('show ' + (errors.length?'admin-alert-error':'admin-alert-success')).text(msg);
                $btn.prop('disabled', false).text('📥 Import ลูกค้า');
                loadCustomers(1);
                return;
            }
            var row = allCsvRows[idx];
            $('#import-progress-text').text((idx+1)+'/'+total);
            $('#import-progress-bar').css('width', Math.round((idx+1)/total*100)+'%');
            $.post(bananaAjax.ajaxurl, {
                action: 'banana_admin_add_customer',
                nonce: bananaAjax.nonce,
                username: row.username, phone: row.phone,
                full_name: row.full_name, password: row.password,
                initial_points: row.points,
            }, function(res) {
                if (res.success) done++;
                else errors.push(row.username);
                importNext(idx + 1);
            });
        }
        importNext(0);
    });

    // Export customers
    $('#btn-export-customers').on('click', function() {
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_customers',nonce:bananaAjax.nonce,page:1,search:custSearch,export:1}, function(res){
            if (!res.success) return;
            var rows = res.data.customers;
            var csv = "\uFEFFid,username,ชื่อ,เบอร์โทร,อีเมล,แต้ม,สมัครเมื่อ\n";
            $.each(rows, function(i,c){
                csv += [c.id,c.username,c.full_name||'',c.phone||'',c.email||'',c.total_points,c.created_at||''].join(',')+"\n";
            });
            var blob = new Blob([csv],{type:'text/csv;charset=utf-8'});
            var url = URL.createObjectURL(blob);
            var a = document.createElement('a'); a.href=url; a.download='customers.csv';
            document.body.appendChild(a); a.click(); document.body.removeChild(a);
        });
    });

    window.resetPassFromTable = function(btn) {
        var id=$(btn).data('id'), user=$(btn).data('user');
        if (!confirm('รีเซ็ตรหัสผ่านของ '+user+' เป็นเบอร์โทรใช่ไหม?')) return;
        $.post(bananaAjax.ajaxurl,{action:'banana_admin_reset_password',nonce:bananaAjax.nonce,customer_id:id},function(res){
            alert(res.success ? '✅ รีเซ็ตสำเร็จ รหัสใหม่ = เบอร์โทรของลูกค้า' : '❌ '+res.data.message);
        });
    };

    window.esc = function(str) {
        return $('<div>').text(str||'').html();
    }


    // ══════════════════════════════════════════════
    // Tab: Admins
    // ══════════════════════════════════════════════

    // ─── Permission field list ────────────────────
    var PERM_KEYS = [
        'orders','export-orders','products','export-products',
        'points','points-deduct','points-import',
        'customers','export-customers',
        'reset','export-expiring','export-dashboard','manage-admins',
        'log-points','log-admin','log-address','log-password','log-products',
        'settings-brand','settings-banner','settings-tg','settings-fb'
    ];
    // "แอดมินเต็ม" checks all except manage-admins and settings
    var FULL_ADMIN_KEYS = [
        'orders','export-orders','products','export-products',
        'points','points-deduct','points-import',
        'customers','export-customers',
        'reset','export-expiring','export-dashboard',
        'log-points','log-admin','log-address','log-password','log-products'
    ];

    // ─── Role level helpers ──────────────────────
    function detectRoleLevel(data, isSuperadmin) {
        if (isSuperadmin) return 3;
        var hasAny = false, missingFull = false;
        $.each(PERM_KEYS, function(i, k) { if (data[k]) hasAny = true; });
        $.each(FULL_ADMIN_KEYS, function(i, k) { if (!data[k]) missingFull = true; });
        if (!hasAny) return 0;
        if (!missingFull) return 2;
        return 1;
    }
    function applyRoleLevel(prefix, level, data) {
        var $selector = $('#'+prefix+'-role-selector');
        $selector.find('.role-btn').removeClass('active');
        $selector.find('.role-btn[data-level="'+level+'"]').addClass('active');
        var $permArea = $('#'+prefix+'-perm-area');
        var $superNote = $('#'+prefix+'-superadmin-note');
        if (level === 3) {
            $permArea.hide(); $superNote.show();
            if (prefix === 'edit') $('#edit-is-superadmin').val(1);
        } else if (level === 0) {
            $permArea.hide(); $superNote.hide();
            if (prefix === 'edit') $('#edit-is-superadmin').val(0);
            $.each(PERM_KEYS, function(i,k){ $('#'+prefix+'-perm-'+k).prop('checked', false); });
        } else {
            $permArea.show(); $superNote.hide();
            if (prefix === 'edit') $('#edit-is-superadmin').val(0);
            if (level === 2) {
                $.each(PERM_KEYS, function(i,k){
                    $('#'+prefix+'-perm-'+k).prop('checked', $.inArray(k, FULL_ADMIN_KEYS) >= 0);
                });
            } else if (data) {
                $.each(PERM_KEYS, function(i,k){
                    $('#'+prefix+'-perm-'+k).prop('checked', !!data[k]);
                });
            }
        }
    }
    $(document).on('click', '.role-level-selector .role-btn', function(){
        var level = parseInt($(this).data('level'));
        var prefix = $(this).closest('.role-level-selector').attr('id') === 'adm-role-selector' ? 'adm' : 'edit';
        applyRoleLevel(prefix, level, null);
    });

    window.loadAdmins = function() {
        $.post(bananaAjax.ajaxurl,{action:'banana_admin_get_admins',nonce:bananaAjax.nonce},function(res){
            if(!res.success) return;
            var rows=res.data.admins, html='';
            $.each(rows,function(i,a){
                var perms=[];
                if(a.can_manage_orders=='1') perms.push('📦 ออเดอร์');
                if(a.can_add_points=='1') perms.push('💎 เติมแต้ม');
                if(a.perm_points_deduct=='1') perms.push('➖ หักแต้ม');
                if(a.perm_products=='1') perms.push('🎁 สินค้า');
                if(a.can_manage_customers=='1') perms.push('👥 ลูกค้า');
                if(a.perm_reset=='1') perms.push('🔑 รีเซ็ต');
                if(a.perm_export_expiring=='1') perms.push('📤 Export');
                if(a.can_manage_admins=='1') perms.push('👮 แอดมิน');
                var hasLog = a.perm_log_points=='1'||a.perm_log_admin=='1'||a.perm_log_address=='1'||a.perm_log_password=='1'||a.perm_log_products=='1';
                if(hasLog) perms.push('📋 Log');
                var hasSettings = a.perm_settings_brand=='1'||a.perm_settings_banner=='1'||a.perm_settings_tg=='1'||a.perm_settings_fb=='1';
                if(hasSettings) perms.push('⚙️ ตั้งค่า');
                html+='<tr>';
                html+='<td><strong>'+esc(a.username)+'</strong></td>';
                html+='<td>'+esc(a.full_name||'—')+'</td>';
                html+='<td style="font-size:12px;">'+( perms.length?perms.join(', '):'<span style="color:#94a3b8;">ไม่มี</span>')+'</td>';
                html+='<td>'+( a.is_superadmin=='1'?'<span class="badge badge-red">Superadmin</span>':'—')+'</td>';
                var isActive = a.status !== 'inactive';
                var statusBadge = isActive
                    ? '<span style="background:#f0fdf4;color:#166534;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;">เปิด</span>'
                    : '<span style="background:#fef2f2;color:#991b1b;padding:2px 8px;border-radius:20px;font-size:11px;font-weight:600;">ปิด</span>';
                html+='<td style="color:#94a3b8;font-size:12px;">'+(a.last_login_at ? a.last_login_at.substr(0,16) : '—')+'</td>';
                html+='<td>'+statusBadge+'</td>';
                html+='<td style="white-space:nowrap;">';
                var canEdit = currentIsSuperadmin || a.is_superadmin!='1';
                if(canEdit){
                    var dAttrs = ' data-id="'+a.id+'" data-name="'+esc(a.username)+'"'
                        +' data-superadmin="'+a.is_superadmin+'"'
                        +' data-orders="'+a.can_manage_orders+'"'
                        +' data-export-orders="'+a.perm_export_orders+'"'
                        +' data-products="'+a.perm_products+'"'
                        +' data-export-products="'+a.perm_export_products+'"'
                        +' data-points="'+a.can_add_points+'"'
                        +' data-points-deduct="'+a.perm_points_deduct+'"'
                        +' data-points-import="'+a.perm_points_import+'"'
                        +' data-customers="'+a.can_manage_customers+'"'
                        +' data-export-customers="'+a.perm_export_customers+'"'
                        +' data-reset="'+a.perm_reset+'"'
                        +' data-export-expiring="'+a.perm_export_expiring+'"'
                        +' data-export-dashboard="'+a.perm_export_dashboard+'"'
                        +' data-manage-admins="'+a.can_manage_admins+'"'
                        +' data-log-points="'+a.perm_log_points+'"'
                        +' data-log-admin="'+a.perm_log_admin+'"'
                        +' data-log-address="'+a.perm_log_address+'"'
                        +' data-log-password="'+a.perm_log_password+'"'
                        +' data-log-products="'+a.perm_log_products+'"'
                        +' data-settings-brand="'+a.perm_settings_brand+'"'
                        +' data-settings-banner="'+a.perm_settings_banner+'"'
                        +' data-settings-tg="'+a.perm_settings_tg+'"'
                        +' data-settings-fb="'+a.perm_settings_fb+'"';
                    html+='<button class="banana-btn-sm banana-btn-secondary btn-edit-admin"'+dAttrs+' style="margin-right:4px;">แก้ไขสิทธิ์</button>';
                    <?php if ($admin['is_superadmin']): ?>
                    html+='<button class="banana-btn-sm" style="background:#f0fdf4;color:#166534;margin-right:4px;" data-id="'+a.id+'" data-name="'+esc(a.username)+'" onclick="openChangePass(this)">🔐 รหัสผ่าน</button>';
                    if(a.is_superadmin!='1'){
                        html+='<button class="banana-btn-sm" style="'+(isActive?'background:#fef3c7;color:#92400e;':'background:#dcfce7;color:#166534;')+' margin-right:4px;" data-id="'+a.id+'" onclick="toggleAdmin(this)">'+(isActive?'🔒 ปิด':'🔓 เปิด')+'</button>';
                    }
                    <?php endif; ?>
                    if(a.is_superadmin!='1') html+='<button class="banana-btn-sm" style="background:#fef2f2;color:#991b1b;" data-id="'+a.id+'" data-user="'+esc(a.username)+'" onclick="deleteAdmin(this)">ลบ</button>';
                }
                html+='</td></tr>';
            });
            $('#admins-tbody').html(html||'<tr><td colspan="7" style="text-align:center;padding:20px;color:#94a3b8;">ไม่มีแอดมิน</td></tr>');
        });
    }
    // loadAdmins handled by switchTab

    window.toggleAdmin = function(btn) {
        var id = $(btn).data('id');
        $(btn).prop('disabled', true).text('...');
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_toggle_admin',nonce:bananaAjax.nonce,id:id}, function(res){
            if (res.success) window.loadAdmins();
            else { alert('❌ '+res.data.message); $(btn).prop('disabled',false); }
        });
    };

    // ─── Export แอดมิน ──────────────────────────────────
    $('#btn-export-admins').on('click', function(){
        var rows = [];
        $('#admins-tbody tr').each(function(){
            var $tds = $(this).find('td');
            if ($tds.length < 4) return;
            var $btn = $(this).find('.btn-edit-admin');
            if (!$btn.length) return; // superadmin — skip or include as-is
            rows.push({
                username:           $btn.data('name'),
                full_name:          $tds.eq(1).text().trim(),
                can_manage_orders:  $btn.data('orders'),
                can_add_points:     $btn.data('points'),
                can_manage_customers: $btn.data('customers'),
                can_manage_admins:  $btn.data('manage-admins'),
                perm_reset:         $btn.data('reset'),
                perm_export:        $btn.data('export'),
                is_superadmin:      0,
            });
        });
        // เพิ่ม superadmin rows ที่ไม่มีปุ่มแก้ไข
        $('#admins-tbody tr').each(function(){
            var $tds = $(this).find('td');
            if ($tds.length < 4) return;
            if (!$(this).find('.btn-edit-admin').length && $tds.eq(3).text().trim()) {
                rows.push({ username: $tds.eq(0).text().trim(), full_name: $tds.eq(1).text().trim(), is_superadmin: 1 });
            }
        });
        if (!rows.length) { alert('ไม่มีข้อมูล'); return; }
        var ws = XLSX.utils.json_to_sheet(rows);
        var wb = XLSX.utils.book_new();
        XLSX.utils.book_append_sheet(wb, ws, 'admins');
        XLSX.writeFile(wb, 'banana-admins-' + new Date().toISOString().slice(0,10) + '.xlsx');
    });

    // ─── Import แอดมิน ──────────────────────────────────
    var adminCsvRows = [];
    $('#btn-import-admins').on('click', function(){
        $('#import-admins-area').toggle();
    });
    $('#btn-dl-admin-template').on('click', function(){
        var csv = '\uFEFF' + 'username,password,full_name,can_manage_orders,can_add_points,can_manage_customers,can_manage_admins,perm_reset,perm_export\n';
        csv += 'admin002,pass1234,ชื่อแอดมิน,1,0,0,0,0,0\n';
        csv += 'admin003,pass5678,แอดมิน 2,1,1,0,0,1,1\n';
        var blob = new Blob([csv], {type:'text/csv;charset=utf-8'});
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
        a.download = 'admin-template.csv'; a.click();
    });
    $('#admins-csv-file').on('change', function(){
        var file = this.files[0]; if (!file) return;
        $('#admins-csv-filename').text(file.name);
        var reader = new FileReader();
        reader.onload = function(e){ parseAdminCsv(e.target.result); };
        reader.readAsText(file, 'UTF-8');
    });
    function parseAdminCsv(text) {
        if (text.charCodeAt(0) === 0xFEFF) text = text.slice(1);
        var rows = parseCSV(text);
        if (rows.length < 2) return;
        var headers = rows[0].map(function(h){ return h.trim().toLowerCase(); });
        var fi = function(k){ return headers.indexOf(k); };
        adminCsvRows = [];
        var tbody = '';
        for (var i=1; i<rows.length; i++) {
            var c = rows[i];
            var g = function(k){ var ix=fi(k); return ix>=0&&c[ix]!==undefined ? c[ix].trim() : ''; };
            if (!g('username') || !g('password')) continue;
            var row = {
                username: g('username'), password: g('password'), full_name: g('full_name'),
                can_manage_orders:   parseInt(g('can_manage_orders'))||0,
                can_add_points:      parseInt(g('can_add_points'))||0,
                can_manage_customers:parseInt(g('can_manage_customers'))||0,
                can_manage_admins:   parseInt(g('can_manage_admins'))||0,
                perm_reset:          parseInt(g('perm_reset'))||0,
                perm_export:         parseInt(g('perm_export'))||0,
            };
            adminCsvRows.push(row);
            var badge = function(v){ return v?'<span style="color:#166534;">✓</span>':'<span style="color:#cbd5e1;">—</span>'; };
            tbody += '<tr><td>'+esc(row.username)+'</td><td>'+esc(row.full_name)+'</td>'
                   + '<td>'+badge(row.can_manage_orders)+'</td><td>'+badge(row.can_add_points)+'</td>'
                   + '<td>'+badge(row.can_manage_customers)+'</td><td>'+badge(row.can_manage_admins)+'</td>'
                   + '<td>'+badge(row.perm_reset)+'</td><td>'+badge(row.perm_export)+'</td></tr>';
        }
        $('#admins-csv-count').text(adminCsvRows.length);
        $('#admins-csv-preview-table tbody').html(tbody);
        $('#admins-import-preview').show();
        if (adminCsvRows.length) $('#btn-do-import-admins').show();
    }
    $('#btn-do-import-admins').on('click', async function(){
        if (!adminCsvRows.length) return;
        var $btn=$(this), $alert=$('#admins-import-alert'), $prog=$('#admins-import-progress');
        $btn.hide(); $prog.show();
        $alert.removeClass('show admin-alert-error admin-alert-success');
        var ok=0, fail=0, failList=[];
        for (var i=0; i<adminCsvRows.length; i++) {
            $('#admins-prog-text').text((i+1)+'/'+adminCsvRows.length);
            $('#admins-prog-bar').css('width', ((i+1)/adminCsvRows.length*100)+'%');
            var r = adminCsvRows[i];
            var res = await $.post(bananaAjax.ajaxurl, {
                action:'banana_admin_add_admin', nonce:bananaAjax.nonce,
                username:r.username, password:r.password, full_name:r.full_name,
                can_manage_orders:r.can_manage_orders, can_add_points:r.can_add_points,
                can_manage_customers:r.can_manage_customers, can_manage_admins:r.can_manage_admins,
                perm_reset:r.perm_reset, perm_export:r.perm_export,
            });
            if (res.success) ok++; else { fail++; failList.push(r.username+': '+(res.data.message||'error')); }
        }
        $prog.hide();
        var msg = '✅ เพิ่มสำเร็จ '+ok+' คน';
        if (fail) msg += ' | ❌ ล้มเหลว '+fail+' คน: '+failList.join(', ');
        $alert.addClass('show '+(fail?'admin-alert-error':'admin-alert-success')).text(msg).show();
        window.loadAdmins();
        $btn.show();
    });

    // Add admin
    $('#btn-add-admin').on('click',function(){
        var $btn=$(this),$alert=$('#add-admin-alert');
        var user=$('#adm-new-user').val().trim(), pass=$('#adm-new-pass').val().trim(), name=$('#adm-new-name').val().trim();
        if(!user||!pass){ $alert.addClass('show admin-alert-error').text('กรุณากรอก username และรหัสผ่าน'); return; }
        $btn.prop('disabled',true).text('กำลังเพิ่ม...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        var roleLevel = parseInt($('#adm-role-selector .role-btn.active').data('level')) || 0;
        var isSuperadmin = (roleLevel === 3) ? 1 : 0;
        var p = function(id){ return $('#adm-perm-'+id).is(':checked')?1:0; };
        $.post(bananaAjax.ajaxurl,{
            action:'banana_admin_add_admin', nonce:bananaAjax.nonce,
            username:user, password:pass, full_name:name,
            is_superadmin:isSuperadmin,
            can_manage_orders:p('orders'),
            perm_export_orders:p('export-orders'),
            perm_products:p('products'),
            perm_export_products:p('export-products'),
            can_add_points:p('points'),
            perm_points_deduct:p('points-deduct'),
            perm_points_import:p('points-import'),
            can_manage_customers:p('customers'),
            perm_export_customers:p('export-customers'),
            perm_reset:p('reset'),
            perm_export_expiring:p('export-expiring'),
            perm_export_dashboard:p('export-dashboard'),
            can_manage_admins:p('manage-admins'),
            perm_log_points:p('log-points'),
            perm_log_admin:p('log-admin'),
            perm_log_address:p('log-address'),
            perm_log_password:p('log-password'),
            perm_log_products:p('log-products'),
            perm_settings_brand:p('settings-brand'),
            perm_settings_banner:p('settings-banner'),
            perm_settings_tg:p('settings-tg'),
            perm_settings_fb:p('settings-fb'),
        },function(res){
            if(res.success){
                $alert.addClass('show admin-alert-success').text('✅ เพิ่มแอดมินสำเร็จ');
                $('#adm-new-user,#adm-new-pass,#adm-new-name').val('');
                applyRoleLevel('adm', 0, null);
                loadAdmins();
            } else { $alert.addClass('show admin-alert-error').text('❌ '+res.data.message); }
            $btn.prop('disabled',false).text('เพิ่มแอดมิน');
        });
    });

    // Edit admin permissions
    $(document).on('click','.btn-edit-admin',function(){
        var $btn=$(this);
        var b = function(k){ return $btn.data(k)=='1'||$btn.data(k)===1; };
        var isSuperadmin = b('superadmin');
        var permData = {};
        $.each(PERM_KEYS, function(i,k){ permData[k] = b(k); });
        $('#edit-admin-id').val($btn.data('id'));
        $('#edit-admin-name').text($btn.data('name'));
        var level = detectRoleLevel(permData, isSuperadmin);
        applyRoleLevel('edit', level, permData);
        $('#edit-admin-alert').removeClass('show');
        $('#edit-admin-overlay').css('display','flex');
    });
    $('#btn-save-admin-perms').on('click',function(){
        var $btn=$(this),$alert=$('#edit-admin-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        var roleLevel = parseInt($('#edit-role-selector .role-btn.active').data('level')) || 0;
        var isSuperadmin = (roleLevel === 3) ? 1 : parseInt($('#edit-is-superadmin').val()) || 0;
        var ep = function(id){ return $('#edit-perm-'+id).is(':checked')?1:0; };
        $.post(bananaAjax.ajaxurl,{
            action:'banana_admin_update_admin_perms', nonce:bananaAjax.nonce,
            admin_id:$('#edit-admin-id').val(),
            is_superadmin:isSuperadmin,
            can_manage_orders:ep('orders'),
            perm_export_orders:ep('export-orders'),
            perm_products:ep('products'),
            perm_export_products:ep('export-products'),
            can_add_points:ep('points'),
            perm_points_deduct:ep('points-deduct'),
            perm_points_import:ep('points-import'),
            can_manage_customers:ep('customers'),
            perm_export_customers:ep('export-customers'),
            perm_reset:ep('reset'),
            perm_export_expiring:ep('export-expiring'),
            perm_export_dashboard:ep('export-dashboard'),
            can_manage_admins:ep('manage-admins'),
            perm_log_points:ep('log-points'),
            perm_log_admin:ep('log-admin'),
            perm_log_address:ep('log-address'),
            perm_log_password:ep('log-password'),
            perm_log_products:ep('log-products'),
            perm_settings_brand:ep('settings-brand'),
            perm_settings_banner:ep('settings-banner'),
            perm_settings_tg:ep('settings-tg'),
            perm_settings_fb:ep('settings-fb'),
        },function(res){
            if(res.success){ $('#edit-admin-overlay').css('display','none'); loadAdmins(); }
            else{ $alert.addClass('show admin-alert-error').text('❌ '+res.data.message); }
            $btn.prop('disabled',false).text('บันทึก');
        });
    });
    window.deleteAdmin=function(btn){
        if(!confirm('ลบแอดมิน '+$(btn).data('user')+' ใช่ไหม?')) return;
        $.post(bananaAjax.ajaxurl,{action:'banana_admin_delete_admin',nonce:bananaAjax.nonce,admin_id:$(btn).data('id')},function(res){
            if(res.success) loadAdmins();
            else alert('❌ '+res.data.message);
        });
    };

    // ══════════════════════════════════════════════
    // Tab: Settings
    // ══════════════════════════════════════════════
    window.loadSettings = function(){
        // Default show brand subtab
        if ($('#stab-system').is(':hidden') && $('#stab-brand').is(':hidden') && $('#stab-banner').is(':hidden') && $('#stab-tg').is(':hidden') && $('#stab-fb').is(':hidden')) {
            $('#stab-brand').show();
            $('.settings-subtab[data-stab="brand"]').addClass('active');
        }
        $.post(bananaAjax.ajaxurl,{action:'banana_admin_get_settings',nonce:bananaAjax.nonce},function(res){
            if(!res.success) return;
            var s=res.data;
            // ตั้งค่าระบบ fields
            $('#s-expire-days').val(s.points_expire_days||90);
            $('#s-profile-icon').val(s.profile_icon||'🍌');
            $('#s-points-label').val(s.points_label||'แต้ม');
            // Branding fields
            $('#s-brand-name').val(s.brand_name||'Premium Rewards');
            // TG fields
            if(s.tg_bot_token) $('#s-tg-token').val(s.tg_bot_token);
            if(s.tg_purchasing_id) $('#s-tg-purchasing').val(s.tg_purchasing_id);
            if(s.tg_admin_id) $('#s-tg-admin').val(s.tg_admin_id);
            // FB fields
            if(s.fb_pixel_id) $('#s-fb-pixel').val(s.fb_pixel_id);
            if(s.fb_access_token) $('#s-fb-token').val(s.fb_access_token);
            $('#s-bg-color').val(s.bg_color||'#f1f5f9');
            $('#s-bg-text').val(s.bg_color||'#f1f5f9');
            $('#s-bg-preview').css('background',s.bg_color||'#f1f5f9');
            $('#s-logo-url').val(s.logo_url||'');
            $('#s-primary-color').val(s.primary_color||'#e02020');
            $('#s-primary-text').val(s.primary_color||'#e02020');
            $('#s-dark-color').val(s.dark_color||'#b91414');
            $('#s-dark-text').val(s.dark_color||'#b91414');
            $('#s-navbar-preview').css('background',s.primary_color||'#e02020');
            $('#s-preview-brand').text((s.logo_url?'':'🏆 ')+(s.brand_name||'Premium Rewards'));
            $('#s-logo-preview').html(s.logo_url ? '<img src="'+s.logo_url+'" style="max-height:48px;max-width:120px;border-radius:4px;object-fit:contain;" onerror="this.style.display=\'none\'">' : '<span style="font-size:2rem;">🏆</span><span style="color:#888;font-size:0.82rem;margin-left:8px;">ตัวอย่าง Logo</span>');
        });
        loadBanners();
    }
    // loadSettings handled by switchTab

    // ── Save ตั้งค่าระบบ ─────────────────────────────────
    $('#btn-save-system').on('click', function(){
        var $btn=$(this), $alert=$('#settings-system-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        $.post(bananaAjax.ajaxurl, {
            action:'banana_admin_save_settings', nonce:bananaAjax.nonce,
            points_expire_days:$('#s-expire-days').val(),
            profile_icon:$('#s-profile-icon').val(),
            points_label:$('#s-points-label').val(),
        }, function(res){
            $btn.prop('disabled',false).text('💾 บันทึกตั้งค่าระบบ');
            $alert.addClass('show '+(res.success?'admin-alert-success':'admin-alert-error'));
            $alert.text(res.success?'✅ บันทึกสำเร็จ':'❌ '+res.data.message);
        });
    });

    // Color preview
    $('#s-primary-color').on('input',function(){ $('#s-primary-text').val($(this).val()); $('#s-navbar-preview').css('background',$(this).val()); });
    $('#s-primary-text').on('input',function(){ if($(this).val().match(/^#[0-9a-f]{6}$/i)){ $('#s-primary-color').val($(this).val()); $('#s-navbar-preview').css('background',$(this).val()); } });
    $('#s-dark-color').on('input',function(){ $('#s-dark-text').val($(this).val()); });
    $('#s-dark-text').on('input',function(){ if($(this).val().match(/^#[0-9a-f]{6}$/i)) $('#s-dark-color').val($(this).val()); });
    $('#s-bg-color').on('input',function(){ $('#s-bg-text').val($(this).val()); $('#s-bg-preview').css('background',$(this).val()); });
    $('#s-bg-text').on('input',function(){ if($(this).val().match(/^#[0-9a-f]{6}$/i)){ $('#s-bg-color').val($(this).val()); $('#s-bg-preview').css('background',$(this).val()); } });
    $('#s-logo-url').on('input',function(){
        var url=$(this).val().trim();
        if(url) $('#s-logo-preview').html('<img src="'+url+'" style="max-height:48px;max-width:120px;border-radius:4px;object-fit:contain;" onerror="this.style.display=\'none\'">');
        else $('#s-logo-preview').html('<span style="font-size:2rem;">🏆</span><span style="color:#888;font-size:0.82rem;margin-left:8px;">ตัวอย่าง Logo</span>');
    });
    $('#s-brand-name').on('input',function(){ $('#s-preview-brand').text(($('#s-logo-url').val()?'':'🏆 ')+$(this).val()); });

    // Save branding
    $('#btn-save-branding').on('click',function(){
        var $btn=$(this),$alert=$('#settings-brand-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        $.post(bananaAjax.ajaxurl,{
            action:'banana_admin_save_settings', nonce:bananaAjax.nonce,
            brand_name:$('#s-brand-name').val(),
            logo_url:$('#s-logo-url').val(),
            primary_color:$('#s-primary-color').val(),
            dark_color:$('#s-dark-color').val(),
            bg_color:$('#s-bg-color').val(),
        },function(res){
            if(res.success) $alert.addClass('show admin-alert-success').text('✅ บันทึกสำเร็จ — reload หน้าเพื่อดูผล');
            else $alert.addClass('show admin-alert-error').text('❌ '+res.data.message);
            $btn.prop('disabled',false).text('💾 บันทึก Branding');
        });
    });

    // ── Banners ──
    window.loadBanners = function(){
        $.post(bananaAjax.ajaxurl,{action:'banana_admin_get_banners',nonce:bananaAjax.nonce},function(res){
            if(!res.success) return;
            var banners=res.data.banners, html='';
            if(!banners.length){ html='<div style="text-align:center;padding:20px;color:#94a3b8;font-size:13px;">ยังไม่มี Banner</div>'; }
            else {
                $.each(banners,function(i,b){
                    var now = new Date();
                    var startOk = !b.start_at || new Date(b.start_at) <= now;
                    var endOk   = !b.end_at   || new Date(b.end_at)   >= now;
                    var isLive  = startOk && endOk && b.is_active=='1';
                    html+='<div style="background:#fff;border:1.5px solid '+(isLive?'#86efac':'#e2e8f0')+';border-radius:8px;padding:12px 16px;display:flex;align-items:center;gap:14px;">';
                    if(b.image_url) html+='<img src="'+b.image_url+'" style="width:90px;height:54px;object-fit:cover;border-radius:6px;flex-shrink:0;" onerror="$(this).hide()" />';
                    html+='<div style="flex:1;">';
                    html+='<div style="display:flex;align-items:center;gap:8px;margin-bottom:4px;">';
                    html+='<span style="font-size:14px;font-weight:600;">'+esc(b.title||'ไม่มีชื่อ')+'</span>';
                    html+='<span style="font-size:11px;font-weight:700;padding:2px 8px;border-radius:10px;background:'+(isLive?'#dcfce7':'#f1f5f9')+';color:'+(isLive?'#166534':'#94a3b8')+';">'+(isLive?'🟢 แสดงอยู่':'⚫ ไม่แสดง')+'</span>';
                    html+='<span style="font-size:11px;color:#94a3b8;">ลำดับ: '+b.sort_order+'</span>';
                    html+='</div>';
                    if(b.start_at||b.end_at){
                        html+='<div style="font-size:11px;color:#94a3b8;">';
                        if(b.start_at) html+='เริ่ม: '+b.start_at.substr(0,16)+' ';
                        if(b.end_at)   html+='หยุด: '+b.end_at.substr(0,16);
                        html+='</div>';
                    }
                    if(b.link_url) html+='<div style="font-size:11px;color:#94a3b8;margin-top:2px;">🔗 '+esc(b.link_url)+'</div>';
                    html+='</div>';
                    html+='<div style="display:flex;flex-direction:column;gap:6px;">';
                    html+='<input type="number" class="banner-sort-input" data-id="'+b.id+'" value="'+b.sort_order+'" min="0" style="width:60px;padding:4px 8px;border:1px solid #e2e8f0;border-radius:6px;font-size:13px;text-align:center;" title="ลำดับ (กด Enter เพื่อบันทึก)" />';
                    html+='<button class="banana-btn-sm" style="background:#fef2f2;color:#991b1b;" data-id="'+b.id+'" onclick="deleteBanner(this)">ลบ</button>';
                    html+='</div>';
                    html+='</div>';
                });
            }
            $('#banners-list').html(html);
        });
    }
    $('#btn-add-banner').on('click',function(){
        var img=$('#new-banner-img').val().trim();
        var $alert=$('#settings-banner-alert');
        if(!img){ $alert.addClass('show admin-alert-error').text('กรุณาใส่ Image URL'); return; }
        var $btn=$(this);
        $btn.prop('disabled',true).text('กำลังเพิ่ม...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        $.post(bananaAjax.ajaxurl,{
            action:'banana_admin_add_banner', nonce:bananaAjax.nonce,
            title:$('#new-banner-title').val(),
            image_url:img,
            link_url:$('#new-banner-link').val(),
            start_at:$('#new-banner-start').val(),
            end_at:$('#new-banner-end').val(),
            sort_order:$('#new-banner-sort').val()||0,
        },function(res){
            if(res.success){ $alert.addClass('show admin-alert-success').text('✅ เพิ่ม Banner สำเร็จ'); $('#new-banner-title,#new-banner-img,#new-banner-link').val(''); loadBanners(); }
            else{ $alert.addClass('show admin-alert-error').text('❌ '+res.data.message); }
            $btn.prop('disabled',false).text('เพิ่ม Banner');
        });
    });
    // Update banner sort order
    $(document).on('change','.banner-sort-input',function(){
        var id=$(this).data('id'), val=$(this).val();
        $.post(bananaAjax.ajaxurl,{action:'banana_admin_update_banner_sort',nonce:bananaAjax.nonce,banner_id:id,sort_order:val},function(res){
            if(res.success) loadBanners();
        });
    });

    window.deleteBanner=function(btn){
        if(!confirm('ลบ Banner นี้ใช่ไหม?')) return;
        $.post(bananaAjax.ajaxurl,{action:'banana_admin_delete_banner',nonce:bananaAjax.nonce,banner_id:$(btn).data('id')},function(res){
            if(res.success) loadBanners();
        });
    };

    // ── Telegram Save ──
    $('#btn-save-tg').on('click',function(){
        var $btn=$(this),$alert=$('#settings-tg-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        $.post(bananaAjax.ajaxurl,{
            action:'banana_admin_save_settings',nonce:bananaAjax.nonce,
            tg_bot_token:$('#s-tg-token').val(),
            tg_purchasing_id:$('#s-tg-purchasing').val(),
            tg_admin_id:$('#s-tg-admin').val(),
        },function(res){
            if(res.success) $alert.addClass('show admin-alert-success').text('✅ บันทึกสำเร็จ');
            else $alert.addClass('show admin-alert-error').text('❌ '+res.data.message);
            $btn.prop('disabled',false).text('💾 บันทึก Telegram');
        });
    });

    // ── Facebook Save ──
    $('#btn-save-fb').on('click',function(){
        var $btn=$(this),$alert=$('#settings-fb-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        $.post(bananaAjax.ajaxurl,{
            action:'banana_admin_save_settings',nonce:bananaAjax.nonce,
            fb_pixel_id:$('#s-fb-pixel').val(),
            fb_access_token:$('#s-fb-token').val(),
        },function(res){
            if(res.success) $alert.addClass('show admin-alert-success').text('✅ บันทึกสำเร็จ');
            else $alert.addClass('show admin-alert-error').text('❌ '+res.data.message);
            $btn.prop('disabled',false).text('💾 บันทึก Facebook CAPI');
        });
    });

    // ── Settings subtab click ──
    $(document).on('click','.settings-subtab',function(){
        $('.settings-subtab').removeClass('active');
        $(this).addClass('active');
        var st=$(this).data('stab');
        $('#stab-brand,#stab-banner,#stab-tg,#stab-fb').hide();
        $('#stab-'+st).show();
    });
    // ─── PRODUCTS ──────────────────────────────────────
    var prodPage = 1, prodCsvRows = [];

    window.loadProducts = function(page) {
        prodPage = page || prodPage;
        $('#prod-tbody').html('<tr><td colspan="8" style="text-align:center;padding:24px;"><span class="admin-spinner"></span></td></tr>');
        $.post(bananaAjax.ajaxurl, {
            action:'banana_admin_get_products', nonce:bananaAjax.nonce,
            search:$('#prod-search').val(), category:$('#prod-cat-filter').val(),
            status:$('#prod-status-filter').val(), page:prodPage
        }, function(res) {
            if (!res.success) return;
            // update category dropdown
            var curCat = $('#prod-cat-filter').val();
            var catHtml = '<option value="">ทุกหมวด</option>';
            $.each(res.data.categories, function(i,c){ catHtml += '<option value="'+esc(c)+'"'+(c===curCat?' selected':'')+'>'+esc(c)+'</option>'; });
            $('#prod-cat-filter').html(catHtml);
            // update datalist
            var dlHtml = '';
            $.each(res.data.categories, function(i,c){ dlHtml += '<option value="'+esc(c)+'">'; });
            $('#pe-cat-list').html(dlHtml);

            var rows = res.data.rows, h = '';
            if (!rows.length) { $('#prod-tbody').html('<tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-3);">ไม่พบสินค้า</td></tr>'); return; }
            $.each(rows, function(i,p) {
                var flashBadge = p.is_flash_sale=='1' ? '<span class="badge badge-yellow">⚡ Flash</span>' : '—';
                var activeBadge = p.is_active=='1'
                    ? '<span class="badge badge-green">✅ ใช้งาน</span>'
                    : '<span class="badge badge-gray">❌ ปิด</span>';
                var stockClass = parseInt(p.stock) <= 0 ? 'color:#991b1b;font-weight:700;' : parseInt(p.stock) <= 5 ? 'color:#854d0e;font-weight:700;' : '';
                h += '<tr>';
                h += '<td>'+(p.image_url ? '<img src="'+esc(p.image_url)+'" style="width:44px;height:44px;object-fit:cover;border-radius:8px;border:1px solid var(--border);" onerror="this.style.display=\'none\'">' : '<div style="width:44px;height:44px;background:#f1f5f9;border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:20px;">🎁</div>')+'</td>';
                h += '<td><div style="font-weight:600;font-size:13px;">'+esc(p.name)+'</div><div style="font-size:11px;color:var(--text-3);">'+esc(p.item_id||'')+'</div></td>';
                h += '<td style="font-size:12px;">'+esc(p.category||'—')+'</td>';
                h += '<td style="text-align:right;font-weight:700;color:var(--red);">'+fmt(p.points)+'</td>';
                h += '<td style="text-align:center;'+stockClass+'">'+p.stock+'</td>';
                h += '<td>'+flashBadge+'</td>';
                h += '<td>'+activeBadge+'</td>';
                h += '<td><button class="banana-btn-sm banana-btn-secondary" onclick="prodEdit('+p.id+')" style="margin-right:4px;">แก้ไข</button>'
                   + '<button class="banana-btn-sm" style="background:#fef2f2;color:#991b1b;" onclick="prodDelete('+p.id+',\''+esc(p.name)+'\')">ปิด</button></td>';
                h += '</tr>';
            });
            $('#prod-tbody').html(h);
            // pagination
            var pagesHtml = '<span style="font-size:12px;color:var(--text-3);margin-right:8px;">ทั้งหมด '+res.data.total+' รายการ</span>';
            for (var pg=1; pg<=res.data.pages; pg++) {
                pagesHtml += '<button onclick="window.loadProducts('+pg+')" style="padding:4px 10px;border-radius:6px;border:1px solid var(--border);background:'+(pg===prodPage?'var(--red)':'#fff')+';color:'+(pg===prodPage?'#fff':'var(--text-2)')+';cursor:pointer;font-size:12px;">'+pg+'</button>';
            }
            $('#prod-pagination').html(pagesHtml);
        });
    };

    $('#btn-prod-search').on('click', function(){ prodPage=1; window.loadProducts(1); });
    $('#prod-search').on('keypress', function(e){ if(e.which===13){ prodPage=1; window.loadProducts(1); } });
    $('#prod-cat-filter, #prod-status-filter').on('change', function(){ prodPage=1; window.loadProducts(1); });

    // ── Add/Edit product ──
    $('#btn-prod-add').on('click', function(){
        $('#prod-edit-id').val('');
        $('#prod-modal-title').text('เพิ่มสินค้าใหม่');
        $('#pe-item-id,#pe-category,#pe-name,#pe-detail,#pe-img,#pe-img2').val('');
        $('#pe-points,#pe-stock,#pe-value').val('0');
        $('#pe-sort').val('0');
        $('#pe-expires').val('');
        $('#pe-flash,#pe-notify-pur,#pe-notify-adm').prop('checked',false);
        $('#pe-active').prop('checked',true);
        $('#pe-flash-price,#pe-flash-quota,#pe-flash-start,#pe-flash-end').val('');
        $('#pe-flash-fields').hide();
        $('#prod-modal-alert').removeClass('show');
        $('#prod-modal-overlay').css('display','flex');
    });

    window.prodEdit = function(id) {
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_products', nonce:bananaAjax.nonce, search:'', page:1, per_page:9999}, function(res){
            // หาจาก list ที่โหลดอยู่แทนการ query แยก
        });
        // ดึงจาก row ใน DOM ไม่ได้ ต้อง query ผ่านตาราง — ใช้ AJAX อีกครั้ง
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_products', nonce:bananaAjax.nonce, search:id, page:1}, function(res){
            // fallback: เปิด modal แล้วให้ user แก้ empty
        });
        // วิธีที่ดีกว่า: เก็บ data ไว้ใน dataset ของ row
        var $row = $('#prod-tbody tr').filter(function(){ return $(this).find('button[onclick*="prodEdit('+id+')"]').length; });
        // ดึงผ่าน AJAX action แยก
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_products', nonce:bananaAjax.nonce, _id:id, page:1}, function(res){
            if (!res.success || !res.data.rows.length) return;
            var p = null;
            $.each(res.data.rows, function(i,r){ if (r.id==id){ p=r; return false; } });
            if (!p) return;
            $('#prod-edit-id').val(p.id);
            $('#prod-modal-title').text('แก้ไขสินค้า: '+esc(p.name));
            $('#pe-item-id').val(p.item_id);
            $('#pe-category').val(p.category);
            $('#pe-name').val(p.name);
            $('#pe-points').val(p.points);
            $('#pe-stock').val(p.stock);
            $('#pe-value').val(p.item_value);
            $('#pe-detail').val(p.detail);
            $('#pe-img').val(p.image_url);
            $('#pe-img2').val(p.sample_image_url);
            $('#pe-expires').val(p.expires_at||'');
            $('#pe-sort').val(p.sort_order);
            $('#pe-flash').prop('checked', p.is_flash_sale=='1');
            $('#pe-flash-fields').toggle(p.is_flash_sale=='1');
            $('#pe-flash-price').val(p.flash_price||'');
            $('#pe-flash-quota').val(p.flash_quota||'');
            $('#pe-flash-start').val((p.flash_start_at||'').replace(' ','T').substr(0,16));
            $('#pe-flash-end').val((p.flash_end_at||'').replace(' ','T').substr(0,16));
            $('#pe-active').prop('checked', p.is_active=='1');
            $('#pe-notify-pur').prop('checked', p.notify_purchasing=='1');
            $('#pe-notify-adm').prop('checked', p.notify_admin_group=='1');
            $('#prod-modal-alert').removeClass('show');
            $('#prod-modal-overlay').css('display','flex');
        });
    };

    $('#pe-flash').on('change', function(){ $('#pe-flash-fields').toggle($(this).is(':checked')); });

    $('#btn-prod-save').on('click', function(){
        var $btn=$(this), $alert=$('#prod-modal-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show admin-alert-error admin-alert-success');
        var flashStart = $('#pe-flash-start').val().replace('T',' ');
        var flashEnd   = $('#pe-flash-end').val().replace('T',' ');
        $.post(bananaAjax.ajaxurl, {
            action:'banana_admin_save_product', nonce:bananaAjax.nonce,
            id:$('#prod-edit-id').val(),
            item_id:$('#pe-item-id').val(), category:$('#pe-category').val(), name:$('#pe-name').val(),
            points:$('#pe-points').val(), stock:$('#pe-stock').val(), item_value:$('#pe-value').val(),
            detail:$('#pe-detail').val(), image_url:$('#pe-img').val(), sample_image_url:$('#pe-img2').val(),
            expires_at:$('#pe-expires').val(), sort_order:$('#pe-sort').val(),
            is_flash_sale:$('#pe-flash').is(':checked')?1:0,
            flash_price:$('#pe-flash-price').val(), flash_quota:$('#pe-flash-quota').val(),
            flash_start_at:flashStart, flash_end_at:flashEnd,
            is_active:$('#pe-active').is(':checked')?1:0,
            notify_purchasing:$('#pe-notify-pur').is(':checked')?1:0,
            notify_admin_group:$('#pe-notify-adm').is(':checked')?1:0,
        }, function(res){
            if (res.success) {
                $alert.addClass('show admin-alert-success').text('✅ '+res.data.message);
                setTimeout(function(){ $('#prod-modal-overlay').css('display','none'); window.loadProducts(); }, 800);
            } else {
                $alert.addClass('show admin-alert-error').text('❌ '+res.data.message);
            }
            $btn.prop('disabled',false).text('💾 บันทึก');
        });
    });

    window.prodDelete = function(id, name) {
        if (!confirm('ปิดสินค้า "'+name+'" ใช่ไหม?\n(สินค้าจะไม่แสดงในร้านแต่ข้อมูลยังอยู่)')) return;
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_delete_product', nonce:bananaAjax.nonce, id:id}, function(res){
            if (res.success) window.loadProducts();
        });
    };

    // ── Export products ──
    $('#btn-prod-export').on('click', function(){
        $(this).prop('disabled',true).text('กำลัง export...');
        var $btn = $(this);
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_export_products', nonce:bananaAjax.nonce}, function(res){
            if (!res.success || !res.data.rows.length) { alert('ไม่มีข้อมูล'); $btn.prop('disabled',false).text('📤 Export Excel'); return; }
            var ws = XLSX.utils.json_to_sheet(res.data.rows);
            var wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, 'products');
            XLSX.writeFile(wb, 'banana-products-' + new Date().toISOString().slice(0,10) + '.xlsx');
            $btn.prop('disabled',false).text('📤 Export Excel');
        });
    });

    // ── Import products CSV ──
    $('#btn-prod-import-toggle').on('click', function(){ $('#prod-import-area').toggle(); });
    $('#btn-dl-prod-template').on('click', function(){
        var csv = '\uFEFF' + 'item_id,category,name,points,stock,detail,image_url,sample_image_url,item_value,expires_at,is_active,sort_order\n';
        csv += 'P001,อาหาร,ข้าวกล่องพรีเมียม,500,100,อร่อยมาก,https://example.com/img.jpg,,150,2026-12-31,1,0\n';
        var blob = new Blob([csv], {type:'text/csv;charset=utf-8'});
        var a = document.createElement('a'); a.href = URL.createObjectURL(blob);
        a.download = 'products-template.csv'; a.click();
    });
    $('#prod-csv-file').on('change', function(){
        var file = this.files[0]; if (!file) return;
        $('#prod-csv-filename').text(file.name);
        var reader = new FileReader();
        reader.onload = function(e){
            var text = e.target.result;
            // ลบ BOM ถ้ามี
            if (text.charCodeAt(0) === 0xFEFF) text = text.slice(1);
            parseProdCsv(text);
        };
        // ลองอ่าน UTF-8 ก่อน ถ้าเพี้ยนค่อยลอง TIS-620
        reader.readAsText(file, 'UTF-8');
    });

    // ─── RFC 4180 CSV parser ─────────────────────────────
    function parseCSV(text) {
        var rows = [], row = [], field = '', inQuote = false;
        // normalize line endings
        text = text.replace(/\r\n/g, '\n').replace(/\r/g, '\n');
        for (var i = 0; i < text.length; i++) {
            var ch = text[i];
            if (inQuote) {
                if (ch === '"') {
                    if (text[i+1] === '"') { field += '"'; i++; }
                    else inQuote = false;
                } else {
                    field += ch;
                }
            } else {
                if (ch === '"') {
                    inQuote = true;
                } else if (ch === ',') {
                    row.push(field); field = '';
                } else if (ch === '\n') {
                    row.push(field); field = '';
                    if (row.some(function(f){ return f.trim(); })) rows.push(row);
                    row = [];
                } else {
                    field += ch;
                }
            }
        }
        if (field || row.length) { row.push(field); if (row.some(function(f){ return f.trim(); })) rows.push(row); }
        return rows;
    }

    function parseProdCsv(text) {
        var rows = parseCSV(text);
        if (rows.length < 2) {
            $('#prod-import-alert').addClass('show admin-alert-error').text('ไม่พบข้อมูลในไฟล์ หรือไฟล์ไม่ถูกรูปแบบ').show();
            return;
        }
        // map header
        var headers = rows[0].map(function(h){ return h.trim().toLowerCase(); });
        var idx = {};
        ['item_id','category','name','points','stock','detail','image_url','sample_image_url','item_value','expires_at','is_active','sort_order'].forEach(function(k){
            idx[k] = headers.indexOf(k);
        });
        if (idx['name'] < 0) {
            $('#prod-import-alert').addClass('show admin-alert-error').text('ไม่พบ column "name" ใน header').show();
            return;
        }

        prodCsvRows = [];
        var tbody = '';
        for (var i = 1; i < rows.length; i++) {
            var c = rows[i];
            var get = function(k){ return idx[k] >= 0 && c[idx[k]] !== undefined ? c[idx[k]].trim() : ''; };
            if (!get('name')) continue;
            // ลบ comma ออกจากตัวเลข เช่น "1,300" → "1300"
            var cleanNum = function(v){ return v.replace(/,/g, ''); };
            var row = {
                item_id: get('item_id'), category: get('category'), name: get('name'),
                points: cleanNum(get('points')), stock: cleanNum(get('stock')),
                detail: get('detail'), image_url: get('image_url'),
                sample_image_url: get('sample_image_url'),
                item_value: cleanNum(get('item_value')), expires_at: get('expires_at'),
                is_active: get('is_active') !== '' ? get('is_active') : '1',
                sort_order: get('sort_order') || '0',
            };
            prodCsvRows.push(row);
            tbody += '<tr><td>'+esc(row.item_id)+'</td><td>'+esc(row.category)+'</td>'
                   + '<td>'+esc(row.name)+'</td><td>'+row.points+'</td><td>'+row.stock+'</td>'
                   + '<td>'+row.item_value+'</td><td>'+esc(row.expires_at||'—')+'</td></tr>';
        }
        $('#prod-import-alert').removeClass('show admin-alert-error admin-alert-success').hide();
        $('#prod-csv-count').text(prodCsvRows.length);
        $('#prod-csv-table tbody').html(tbody);
        $('#prod-import-preview').show();
        if (prodCsvRows.length) {
            $('#btn-do-prod-import').show();
        } else {
            $('#prod-import-alert').addClass('show admin-alert-error').text('ไม่พบแถวข้อมูล ตรวจสอบว่า column "name" มีค่า').show();
        }
    }
    $('#btn-do-prod-import').on('click', async function(){
        if (!prodCsvRows.length) return;
        var $btn=$(this), $alert=$('#prod-import-alert'), $prog=$('#prod-import-progress');
        $btn.hide(); $prog.show(); $alert.removeClass('show admin-alert-error admin-alert-success');
        var ok=0, fail=0, failList=[];
        for (var i=0; i<prodCsvRows.length; i++) {
            $('#prod-prog-text').text((i+1)+'/'+prodCsvRows.length);
            $('#prod-prog-bar').css('width', ((i+1)/prodCsvRows.length*100)+'%');
            var r = prodCsvRows[i];
            var res = await $.post(bananaAjax.ajaxurl, {action:'banana_admin_import_product', nonce:bananaAjax.nonce, ...r});
            if (res.success) ok++; else { fail++; failList.push(r.name); }
        }
        $prog.hide();
        var msg = '✅ สำเร็จ '+ok+' รายการ';
        if (fail) msg += ' | ❌ ล้มเหลว '+fail+' รายการ: '+failList.join(', ');
        $alert.addClass('show '+(fail?'admin-alert-error':'admin-alert-success')).text(msg).show();
        window.loadProducts(1); $btn.show();
    });

    // ─── LOG HELPERS ───────────────────────────────────
    function logPagination(containerId, total, pages, curPage, loadFn) {
        if (pages <= 1) { $('#'+containerId).html('<span style="font-size:12px;color:var(--text-3);">ทั้งหมด '+total+' รายการ</span>'); return; }
        var h = '<span style="font-size:12px;color:var(--text-3);margin-right:8px;">ทั้งหมด '+total+' รายการ</span>';
        for (var i=1;i<=pages;i++) {
            h += '<button class="page-btn'+(i===curPage?' active':'')+'" data-page="'+i+'" onclick="('+loadFn.toString()+')('+i+')" style="padding:4px 10px;border-radius:6px;border:1px solid var(--border);background:'+(i===curPage?'var(--red)':'#fff')+';color:'+(i===curPage?'#fff':'var(--text-2)')+';cursor:pointer;font-size:12px;">'+i+'</button>';
        }
        $('#'+containerId).html(h);
    }

    // ─── LOG: แต้ม ──────────────────────────────────────
    var lpPage = 1, lpData = [];
    window.loadLogPoints = function(page) {
        lpPage = page || lpPage;
        var typeColor = {earn:'#166534',redeem:'#991b1b',adjust:'#1e40af',expire:'#854d0e'};
        var typeLabel = {earn:'ได้รับ',redeem:'แลกของ',adjust:'ปรับ',expire:'หมดอายุ'};
        $('#lp-tbody').html('<tr><td colspan="8" style="text-align:center;padding:24px;"><span class="admin-spinner"></span></td></tr>');
        $('#lp-export').hide();
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_log_points', nonce:bananaAjax.nonce,
            search:$('#lp-search').val(), date_from:$('#lp-from').val(), date_to:$('#lp-to').val(), page:lpPage
        }, function(res) {
            if (!res.success) return;
            lpData = res.data.rows;
            if (lpData.length) $('#lp-export').show();
            var rows = lpData, h = '';
            if (!rows.length) { $('#lp-tbody').html('<tr><td colspan="8" style="text-align:center;padding:32px;color:var(--text-3);">ไม่พบข้อมูล</td></tr>'); return; }
            $.each(rows, function(i,r) {
                var pts = parseFloat(r.points);
                var col = pts >= 0 ? '#166534' : '#991b1b';
                h += '<tr><td style="color:var(--text-3);font-size:11px;">'+r.id+'</td>';
                h += '<td style="white-space:nowrap;font-size:12px;">'+r.created_at.substr(0,16)+'</td>';
                h += '<td><strong>'+esc(r.username)+'</strong></td>';
                h += '<td><span class="badge" style="background:'+(typeColor[r.type]||'#f1f5f9')+'1a;color:'+(typeColor[r.type]||'#64748b')+';">'+(typeLabel[r.type]||r.type)+'</span></td>';
                h += '<td style="text-align:right;font-weight:700;color:'+col+';">'+(pts>0?'+':'')+fmt(pts)+'</td>';
                h += '<td style="text-align:right;color:var(--text-2);">'+fmt(r.balance_after)+'</td>';
                h += '<td style="max-width:200px;font-size:12px;color:var(--text-2);">'+esc(r.note||'—')+'</td>';
                h += '<td style="font-size:12px;color:var(--text-3);">'+esc(r.created_by||'system')+'</td></tr>';
            });
            $('#lp-tbody').html(h);
            logPagination('lp-pagination', res.data.total, res.data.pages, lpPage, window.loadLogPoints);
        });
    };
    $('#lp-load').on('click', function(){ lpPage=1; window.loadLogPoints(1); });
    $('#lp-search').on('keypress', function(e){ if(e.which===13){ lpPage=1; window.loadLogPoints(1); } });
    $('#lp-export').on('click', function(){
        if (!lpData.length) return;
        var ws = XLSX.utils.json_to_sheet(lpData);
        var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'point_logs');
        XLSX.writeFile(wb, 'log-points-'+new Date().toISOString().slice(0,10)+'.xlsx');
    });

    // ─── LOG: แอดมิน ────────────────────────────────────
    var laPage = 1, laData = [];
    window.loadLogAdmin = function(page) {
        laPage = page || laPage;
        $('#la-tbody').html('<tr><td colspan="9" style="text-align:center;padding:24px;"><span class="admin-spinner"></span></td></tr>');
        $('#la-export').hide();
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_log_admin', nonce:bananaAjax.nonce,
            search:$('#la-search').val(), date_from:$('#la-from').val(), date_to:$('#la-to').val(), page:laPage
        }, function(res) {
            if (!res.success) return;
            laData = res.data.rows;
            if (laData.length) $('#la-export').show();
            var rows = laData, h = '';
            if (!rows.length) { $('#la-tbody').html('<tr><td colspan="9" style="text-align:center;padding:32px;color:var(--text-3);">ไม่พบข้อมูล</td></tr>'); return; }
            $.each(rows, function(i,r) {
                h += '<tr><td style="color:var(--text-3);font-size:11px;">'+r.id+'</td>';
                h += '<td style="white-space:nowrap;font-size:12px;">'+r.created_at.substr(0,16)+'</td>';
                h += '<td><span class="badge badge-blue">'+esc(r.admin_username)+'</span></td>';
                h += '<td>'+esc(r.customer_username||'—')+'</td>';
                h += '<td style="font-size:12px;">'+esc(r.order_number||'—')+'</td>';
                h += '<td><span class="badge badge-gray">'+esc(r.action)+'</span></td>';
                h += '<td style="font-size:12px;color:var(--text-3);">'+esc(r.field_changed||'—')+'</td>';
                h += '<td style="max-width:120px;font-size:12px;color:#991b1b;">'+esc(r.old_value||'—')+'</td>';
                h += '<td style="max-width:120px;font-size:12px;color:#166534;">'+esc(r.new_value||'—')+'</td></tr>';
            });
            $('#la-tbody').html(h);
            logPagination('la-pagination', res.data.total, res.data.pages, laPage, window.loadLogAdmin);
        });
    };
    $('#la-load').on('click', function(){ laPage=1; window.loadLogAdmin(1); });
    $('#la-search').on('keypress', function(e){ if(e.which===13){ laPage=1; window.loadLogAdmin(1); } });
    $('#la-export').on('click', function(){
        if (!laData.length) return;
        var ws = XLSX.utils.json_to_sheet(laData);
        var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'log_admin');
        XLSX.writeFile(wb, 'log-admin-'+new Date().toISOString().slice(0,10)+'.xlsx');
    });

    // ─── LOG: แก้ที่อยู่ ────────────────────────────────
    var ladPage = 1, ladData = [];
    window.loadLogAddress = function(page) {
        ladPage = page || ladPage;
        $('#lad-tbody').html('<tr><td colspan="6" style="text-align:center;padding:24px;"><span class="admin-spinner"></span></td></tr>');
        $('#lad-export').hide();
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_log_address', nonce:bananaAjax.nonce,
            search:$('#lad-search').val(), date_from:$('#lad-from').val(), date_to:$('#lad-to').val(), page:ladPage
        }, function(res) {
            if (!res.success) return;
            ladData = res.data.rows;
            if (ladData.length) $('#lad-export').show();
            var rows = ladData, h = '';
            if (!rows.length) { $('#lad-tbody').html('<tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-3);">ไม่พบข้อมูล</td></tr>'); return; }
            $.each(rows, function(i,r) {
                var oldAddr = [r.old_address_detail, r.old_subdistrict, r.old_district, r.old_province, r.old_zipcode].filter(Boolean).join(' ');
                var newAddr = [r.new_address_detail, r.new_subdistrict, r.new_district, r.new_province, r.new_zipcode].filter(Boolean).join(' ');
                h += '<tr><td style="color:var(--text-3);font-size:11px;">'+r.id+'</td>';
                h += '<td style="white-space:nowrap;font-size:12px;">'+r.edited_at.substr(0,16)+'</td>';
                h += '<td style="font-size:12px;font-weight:600;">'+esc(r.order_number)+'</td>';
                h += '<td>'+esc(r.customer_username)+'</td>';
                h += '<td style="max-width:180px;font-size:12px;color:#991b1b;">'+esc(oldAddr||'—')+'</td>';
                h += '<td style="max-width:180px;font-size:12px;color:#166534;">'+esc(newAddr||'—')+'</td></tr>';
            });
            $('#lad-tbody').html(h);
            logPagination('lad-pagination', res.data.total, res.data.pages, ladPage, window.loadLogAddress);
        });
    };
    $('#lad-load').on('click', function(){ ladPage=1; window.loadLogAddress(1); });
    $('#lad-search').on('keypress', function(e){ if(e.which===13){ ladPage=1; window.loadLogAddress(1); } });
    $('#lad-export').on('click', function(){
        if (!ladData.length) return;
        var ws = XLSX.utils.json_to_sheet(ladData);
        var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'log_address');
        XLSX.writeFile(wb, 'log-address-'+new Date().toISOString().slice(0,10)+'.xlsx');
    });

    // ─── LOG: รีเซ็ตรหัส ────────────────────────────────
    var lpwPage = 1, lpwData = [];
    window.loadLogPassword = function(page) {
        lpwPage = page || lpwPage;
        $('#lpw-tbody').html('<tr><td colspan="5" style="text-align:center;padding:24px;"><span class="admin-spinner"></span></td></tr>');
        $('#lpw-export').hide();
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_log_password', nonce:bananaAjax.nonce,
            search:$('#lpw-search').val(), date_from:$('#lpw-from').val(), date_to:$('#lpw-to').val(), page:lpwPage
        }, function(res) {
            if (!res.success) return;
            lpwData = res.data.rows;
            if (lpwData.length) $('#lpw-export').show();
            var rows = lpwData, h = '';
            if (!rows.length) { $('#lpw-tbody').html('<tr><td colspan="5" style="text-align:center;padding:32px;color:var(--text-3);">ไม่พบข้อมูล</td></tr>'); return; }
            $.each(rows, function(i,r) {
                h += '<tr><td style="color:var(--text-3);font-size:11px;">'+r.id+'</td>';
                h += '<td style="white-space:nowrap;font-size:12px;">'+r.created_at.substr(0,16)+'</td>';
                h += '<td><span class="badge badge-blue">'+esc(r.admin_username)+'</span></td>';
                h += '<td><strong>'+esc(r.customer_username)+'</strong></td>';
                h += '<td style="font-size:13px;color:var(--text-2);">'+esc(r.note||'—')+'</td></tr>';
            });
            $('#lpw-tbody').html(h);
            logPagination('lpw-pagination', res.data.total, res.data.pages, lpwPage, window.loadLogPassword);
        });
    };
    $('#lpw-load').on('click', function(){ lpwPage=1; window.loadLogPassword(1); });
    $('#lpw-search').on('keypress', function(e){ if(e.which===13){ lpwPage=1; window.loadLogPassword(1); } });
    $('#lpw-export').on('click', function(){
        if (!lpwData.length) return;
        var ws = XLSX.utils.json_to_sheet(lpwData);
        var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'log_password');
        XLSX.writeFile(wb, 'log-password-'+new Date().toISOString().slice(0,10)+'.xlsx');
    });

    // ─── LOG: จัดการสินค้า ──────────────────────────────
    var lprodPage = 1, lprodData = [];
    var actionLabel = {add:'➕ เพิ่ม', update:'✏️ แก้ไข', delete:'🗑️ ลบ', import:'📥 Import'};
    window.loadLogProducts = function(page) {
        lprodPage = page || lprodPage;
        $('#lprod-tbody').html('<tr><td colspan="6" style="text-align:center;padding:24px;"><span class="admin-spinner"></span></td></tr>');
        $('#lprod-export').hide();
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_get_log_products', nonce:bananaAjax.nonce,
            search:$('#lprod-search').val(), date_from:$('#lprod-from').val(), date_to:$('#lprod-to').val(), page:lprodPage
        }, function(res) {
            if (!res.success) return;
            lprodData = res.data.rows;
            if (lprodData.length) $('#lprod-export').show();
            var rows = lprodData, h = '';
            if (!rows.length) { $('#lprod-tbody').html('<tr><td colspan="6" style="text-align:center;padding:32px;color:var(--text-3);">ไม่พบข้อมูล</td></tr>'); return; }
            $.each(rows, function(i,r) {
                var act = actionLabel[r.action] || r.action;
                h += '<tr><td style="color:var(--text-3);font-size:11px;">'+r.id+'</td>';
                h += '<td style="white-space:nowrap;font-size:12px;">'+r.created_at.substr(0,16)+'</td>';
                h += '<td><span class="badge badge-blue">'+esc(r.admin_username)+'</span></td>';
                h += '<td><span style="font-size:12px;font-weight:600;">'+act+'</span></td>';
                h += '<td style="font-size:13px;font-weight:600;">'+esc(r.product_name||'—')+'</td>';
                h += '<td style="font-size:12px;color:var(--text-2);">'+esc(r.detail||'—')+'</td></tr>';
            });
            $('#lprod-tbody').html(h);
            logPagination('lprod-pagination', res.data.total, res.data.pages, lprodPage, window.loadLogProducts);
        });
    };
    $('#lprod-load').on('click', function(){ lprodPage=1; window.loadLogProducts(1); });
    $('#lprod-search').on('keypress', function(e){ if(e.which===13){ lprodPage=1; window.loadLogProducts(1); } });
    $('#lprod-export').on('click', function(){
        if (!lprodData.length) return;
        var ws = XLSX.utils.json_to_sheet(lprodData);
        var wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, 'log_products');
        XLSX.writeFile(wb, 'log-products-'+new Date().toISOString().slice(0,10)+'.xlsx');
    });

    // ─── เปลี่ยนรหัสผ่านแอดมิน ─────────────────────────
    window.openChangePass = function(btn) {
        var $b = $(btn);
        $('#change-pass-id').val($b.data('id'));
        $('#change-pass-name').text($b.data('name'));
        $('#change-pass-val').val('');
        $('#change-pass-alert').removeClass('show admin-alert-error admin-alert-success').text('');
        $('#change-pass-overlay').css('display','flex');
    };
    $('#change-pass-gen').on('click', function(){
        var chars = 'abcdefghijkmnpqrstuvwxyz23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        var pass = '';
        for (var i=0; i<10; i++) pass += chars[Math.floor(Math.random()*chars.length)];
        $('#change-pass-val').val(pass);
    });
    $('#btn-do-change-pass').on('click', function(){
        var $btn=$(this), $alert=$('#change-pass-alert');
        var pass = $('#change-pass-val').val().trim();
        if (pass.length < 6) { $alert.addClass('show admin-alert-error').text('❌ รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร'); return; }
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show admin-alert-error admin-alert-success').text('');
        $.post(bananaAjax.ajaxurl, {action:'banana_admin_change_admin_password', nonce:bananaAjax.nonce,
            admin_id:$('#change-pass-id').val(), new_password:pass
        }, function(res) {
            if (res.success) {
                $alert.addClass('show admin-alert-success').text('✅ '+res.data.message);
                $('#change-pass-val').val('');
                setTimeout(function(){ $('#change-pass-overlay').css('display','none'); }, 1200);
            } else {
                $alert.addClass('show admin-alert-error').text('❌ '+res.data.message);
            }
            $btn.prop('disabled',false).text('บันทึก');
        });
    });

    // ─── Initial load ─────────────────────────────────
    window.loadDashboard();
});
</script>
