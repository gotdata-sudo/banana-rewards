<?php if (!defined('ABSPATH')) exit; ?>
<nav class="bn-navbar">
    <a href="/shop" class="bn-brand"><?php echo banana_navbar_logo(); ?></a>
    <div class="bn-nav-links">
        <div class="bn-points-pill">⭐ <?= number_format($customer['total_points'],0) ?> แต้ม</div>
        <a href="/shop" class="bn-nav-link">ร้านค้า</a>
        <a href="/orders" class="bn-nav-link active">ประวัติ</a>
        <a href="/profile" class="bn-nav-link">โปรไฟล์</a>
        <a href="#" class="bn-nav-link" id="btn-logout">ออก</a>
    </div>

    <button class="bn-hamburger" id="bn-ham" aria-label="เมนู">&#9776;</button>
</nav>
<div class="bn-mobile-nav" id="bn-mobile-nav">
    <div class="bn-mobile-nav-panel" id="bn-mobile-panel">
        <div class="bn-mobile-points">⭐ <?= number_format($customer['total_points'],0) ?> แต้ม</div>
        <a href="/shop" class="bn-mobile-nav-item">🛒 ร้านค้า</a>
        <a href="/orders" class="bn-mobile-nav-item" style="background:rgba(255,255,255,.12);">📦 ประวัติ</a>
        <a href="/profile" class="bn-mobile-nav-item">👤 โปรไฟล์</a>
        <a href="#" class="bn-mobile-nav-item" id="bn-ham-logout">🚪 ออกจากระบบ</a>
    </div>
</div>
<div class="bn-page" style="max-width:800px;">
    <div class="bn-section-title">📦 ประวัติการแลกของรางวัล</div>
    <div id="bn-orders-alert" class="bn-alert"></div>
    <div id="bn-orders-list" class="bn-orders-list">
        <div style="text-align:center;padding:48px;"><div class="bn-spinner"></div></div>
    </div>
</div>

<!-- Modal: Edit Address -->
<!-- Modal: ดูรายละเอียดออเดอร์ -->
<div class="bn-overlay" id="order-detail-overlay">
    <div class="bn-modal" style="max-width:420px;padding:0;overflow:hidden;">
        <div style="display:flex;align-items:center;justify-content:space-between;padding:16px 20px;border-bottom:1px solid #f1f5f9;">
            <div style="font-size:15px;font-weight:700;color:#1e293b;">📋 รายละเอียดออเดอร์</div>
            <button id="order-detail-close" style="background:none;border:none;font-size:20px;cursor:pointer;color:#94a3b8;line-height:1;">✕</button>
        </div>
        <div id="order-detail-content" style="padding:20px;max-height:70vh;overflow-y:auto;"></div>
    </div>
</div>

<div class="bn-overlay" id="edit-addr-overlay">
    <div class="bn-modal">
        <div class="bn-modal-header">
            <h3>แก้ไขที่อยู่จัดส่ง</h3>
            <button class="bn-modal-close" id="edit-addr-close">&times;</button>
        </div>
        <div class="bn-modal-body">
            <div id="edit-addr-alert" class="bn-alert"></div>
            <form class="bn-form" id="edit-addr-form">
                <input type="hidden" id="edit-order-id" name="order_id" />
                <div class="bn-field"><label>บ้านเลขที่, หมู่, ซอย, ถนน *</label><textarea name="address_detail" id="edit-addr-detail" rows="2"></textarea></div>
                <div class="bn-field bn-addr-wrap">
                    <label>ตำบล/แขวง *</label>
                    <input type="text" name="subdistrict" id="edit-sub" autocomplete="off" />
                    <div class="bn-suggestions" id="edit-sugg" style="display:none;"></div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="bn-field"><label>อำเภอ/เขต *</label><input type="text" name="district" id="edit-dist" /></div>
                    <div class="bn-field"><label>จังหวัด *</label><input type="text" name="province" id="edit-prov" /></div>
                </div>
                <div class="bn-field"><label>รหัสไปรษณีย์ *</label><input type="text" name="zipcode" id="edit-zip" maxlength="5" /></div>
                <button type="submit" class="bn-btn bn-btn-red" id="edit-addr-save">บันทึกที่อยู่</button>
            </form>
        </div>
    </div>
</div>

<script>
jQuery(function($){
    var pollTimer;
    var statusLabel={pending:'รอดำเนินการ',packing:'กำลังแพ็ค',shipped:'จัดส่งแล้ว',cancelled:'ยกเลิก'};
    var statusClass={pending:'st-pending',packing:'st-packing',shipped:'st-shipped',cancelled:'st-cancelled'};
    var statusIcon={pending:'⏳',packing:'📦',shipped:'🚚',cancelled:'❌'};

    function loadOrders(){
        $.post(bananaAjax.ajaxurl,{action:'banana_get_orders',nonce:bananaAjax.nonce},function(res){
            if(!res.success)return;
            if(res.data.current_points !== undefined){
                var pts = res.data.current_points;
                $('.bn-points-pill').html('⭐ '+bananaFormat(pts)+' แต้ม');
                $('.bn-mobile-points').html('⭐ '+bananaFormat(pts)+' แต้ม');
            }
            var orders=res.data.orders,html='';
            if(!orders.length){html='<div class="bn-empty"><div class="ei">📭</div><p>ยังไม่มีประวัติการแลก</p></div>';}
            else{$.each(orders,function(i,o){
                var canEdit=o.status==='pending';
                var hasTrack=o.tracking_no && o.tracking_no.trim();
                var hasLink=o.tracking_link && o.tracking_link.trim();
                html+='<div class="bn-order-card">';
                // Header
                html+='<div class="oc-head">';
                html+='<span class="oc-num">'+o.order_number+'</span>';
                html+='<span style="flex:1;font-size:13px;font-weight:600;color:#1e293b;">'+o.item_name+'</span>';
                html+='<span class="bn-status '+statusClass[o.status]+'">'+statusIcon[o.status]+' '+statusLabel[o.status]+'</span>';
                html+='</div>';
                // Body
                html+='<div class="oc-body">';
                html+='<div style="display:flex;justify-content:space-between;align-items:start;gap:12px;">';
                html+='<div style="font-size:13px;color:#6b7280;line-height:1.8;flex:1;">';
                html+='<strong style="color:#374151;">📍 ที่อยู่จัดส่ง:</strong><br>';
                html+=o.address_detail+' ต.'+o.subdistrict+' อ.'+o.district+' จ.'+o.province+' '+o.zipcode;
                if(o.admin_note)html+='<br><span style="color:#1e40af;font-weight:600;">💬 ข้อความจากร้าน:</span> <span style="color:#1e40af;">'+o.admin_note+'</span>';
                html+='</div>';
                html+='<div style="text-align:right;flex-shrink:0;">';
                html+='<div style="font-size:20px;font-weight:700;color:#e02020;">'+bananaFormat(o.points_used)+' แต้ม</div>';
                html+='<div style="font-size:12px;color:#9ca3af;margin-top:2px;">'+bananaFormatDate(o.redeemed_at)+'</div>';
                html+='</div></div>';
                // Action buttons
                html+='<div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap;">';
                // ปุ่มดูรายละเอียด
                var od = encodeURIComponent(JSON.stringify({
                    num:o.order_number, item:o.item_name, pts:o.points_used, date:o.redeemed_at,
                    status:o.status, track:o.tracking_no||'', link:o.tracking_link||'',
                    addr:o.address_detail+' ต.'+o.subdistrict+' อ.'+o.district+' จ.'+o.province+' '+o.zipcode,
                    rname:o.recipient_name||'', rphone:o.recipient_phone||'',
                    note:o.customer_note||'', admin_note:o.admin_note||'',
                    img:o.image_url||''
                }));
                html+='<button class="bn-btn bn-btn-outline bn-btn-sm btn-order-detail" data-order="'+od+'">🔍 ดูรายละเอียด</button>';
                // ปุ่มเช็คพัสดุ (แสดงเมื่อมีเลข tracking)
                if(hasTrack){
                    var trackUrl = hasLink ? o.tracking_link : 'https://www.thailand-post.com/trackingDetail?barcode='+encodeURIComponent(o.tracking_no);
                    html+='<a class="bn-btn bn-btn-red bn-btn-sm" href="'+trackUrl+'" target="_blank" rel="noopener">🚚 เช็คพัสดุ</a>';
                }
                // ปุ่มแก้ที่อยู่
                if(canEdit)html+='<button class="bn-btn bn-btn-ghost bn-btn-sm btn-edit-addr" data-id="'+o.id+'" style="margin-left:auto;">✏️ แก้ที่อยู่</button>';
                html+='</div>';
                html+='</div></div>';
            });}
            $('#bn-orders-list').html(html);
        });
    }
    loadOrders();
    pollTimer=setInterval(loadOrders,15000);
    $(window).on('beforeunload',function(){clearInterval(pollTimer);});

    // ── Modal: ดูรายละเอียดออเดอร์ ──────────────────────
    $(document).on('click','.btn-order-detail',function(){
        var o = JSON.parse(decodeURIComponent($(this).data('order')));
        var sIcon = statusIcon[o.status]||'';
        var sLabel = statusLabel[o.status]||o.status;
        var sColor = {pending:'#92400e',packing:'#1e40af',shipped:'#166534',cancelled:'#991b1b'}[o.status]||'#374151';
        var sBg    = {pending:'#fef3c7',packing:'#dbeafe',shipped:'#dcfce7',cancelled:'#fef2f2'}[o.status]||'#f8fafc';

        var html = '';
        if(o.img) html+='<img src="'+o.img+'" style="width:100%;height:160px;object-fit:cover;border-radius:10px;margin-bottom:16px;" onerror="this.style.display=\'none\'">';
        html+='<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">';
        html+='<div style="font-size:13px;color:#6b7280;">'+o.num+'</div>';
        html+='<span style="background:'+sBg+';color:'+sColor+';padding:4px 12px;border-radius:20px;font-size:13px;font-weight:600;">'+sIcon+' '+sLabel+'</span>';
        html+='</div>';
        html+='<div style="font-size:17px;font-weight:700;color:#1e293b;margin-bottom:4px;">'+o.item+'</div>';
        html+='<div style="font-size:22px;font-weight:800;color:#e02020;margin-bottom:16px;">'+bananaFormat(o.pts)+' แต้ม</div>';
        html+='<div style="background:#f8fafc;border-radius:10px;padding:14px 16px;font-size:13px;color:#374151;line-height:2;margin-bottom:12px;">';
        html+='<div>📅 <strong>วันที่แลก:</strong> '+bananaFormatDate(o.date)+'</div>';
        if(o.rname||o.rphone) html+='<div>👤 <strong>ผู้รับ:</strong> '+(o.rname||'—')+' 📱 '+(o.rphone||'—')+'</div>';
        html+='<div>📍 <strong>ที่อยู่:</strong> '+o.addr+'</div>';
        if(o.track) html+='<div>📦 <strong>เลขพัสดุ:</strong> <span style="font-family:monospace;font-size:14px;font-weight:700;color:#e02020;">'+o.track+'</span></div>';
        if(o.note) html+='<div>📝 <strong>หมายเหตุของคุณ:</strong> '+o.note+'</div>';
        html+='</div>';
        if(o.admin_note) html+='<div style="background:#eff6ff;border:1px solid #bfdbfe;border-radius:10px;padding:12px 16px;font-size:13px;color:#1e40af;margin-bottom:12px;">💬 <strong>ข้อความจากร้าน:</strong> '+o.admin_note+'</div>';
        if(o.track){
            var trackUrl = o.link || 'https://www.thailand-post.com/trackingDetail?barcode='+encodeURIComponent(o.track);
            html+='<a class="bn-btn bn-btn-red" href="'+trackUrl+'" target="_blank" rel="noopener" style="display:flex;align-items:center;justify-content:center;gap:8px;width:100%;box-sizing:border-box;">🚚 เช็คสถานะพัสดุ</a>';
        }
        $('#order-detail-content').html(html);
        $('#order-detail-overlay').addClass('show');
    });
    $('#order-detail-close,#order-detail-overlay').on('click',function(e){
        if(e.target===this)$('#order-detail-overlay').removeClass('show');
    });

    // Edit address
    $(document).on('click','.btn-edit-addr',function(){
        $('#edit-order-id').val($(this).data('id'));
        $('#edit-addr-form')[0].reset();
        $('#edit-order-id').val($(this).data('id'));
        $('#edit-addr-overlay').addClass('show');
    });
    $('#edit-addr-close').on('click',function(){$('#edit-addr-overlay').removeClass('show');});
    $('#edit-addr-overlay').on('click',function(e){if($(e.target).is(this))$(this).removeClass('show');});
    bananaBindAddressAutofill({subdistrict:'#edit-sub',district:'#edit-dist',province:'#edit-prov',zipcode:'#edit-zip',suggestions:'#edit-sugg'});
    $('#edit-addr-form').on('submit',function(e){
        e.preventDefault();
        var $btn=$('#edit-addr-save'),$alert=$('#edit-addr-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show bn-alert-error bn-alert-success');
        var data=$(this).serializeArray();
        data.push({name:'action',value:'banana_update_order_address'},{name:'nonce',value:bananaAjax.nonce});
        $.post(bananaAjax.ajaxurl,data,function(res){
            if(res.success){$('#edit-addr-overlay').removeClass('show');loadOrders();$('#bn-orders-alert').addClass('show bn-alert-success').text(res.data.message);}
            else{$alert.addClass('show bn-alert-error').text(res.data.message);}
            $btn.prop('disabled',false).text('บันทึกที่อยู่');
        });
    });
    $('#btn-logout').on('click',function(e){e.preventDefault();$.post(bananaAjax.ajaxurl,{action:'banana_logout',nonce:bananaAjax.nonce},function(res){if(res.success)window.location.href=res.data.redirect;});});
});
</script>
