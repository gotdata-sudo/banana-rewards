<?php if (!defined('ABSPATH')) exit; ?>
<nav class="bn-navbar">
    <a href="/shop" class="bn-brand"><?php echo banana_navbar_logo(); ?></a>
    <div class="bn-nav-links">
        <div class="bn-points-pill">⭐ <?= number_format($customer['total_points'],0) ?> <?= esc_html(banana_get_points_label()) ?></div>
        <a href="/shop" class="bn-nav-link">ร้านค้า</a>
        <a href="/orders" class="bn-nav-link">ประวัติ</a>
        <a href="/profile" class="bn-nav-link active">โปรไฟล์</a>
        <a href="#" class="bn-nav-link" id="btn-logout">ออก</a>
    </div>

    <button class="bn-hamburger" id="bn-ham" aria-label="เมนู">&#9776;</button>
</nav>
<div class="bn-mobile-nav" id="bn-mobile-nav">
    <div class="bn-mobile-nav-panel" id="bn-mobile-panel">
        <div class="bn-mobile-points">⭐ <?= number_format($customer['total_points'],0) ?> <?= esc_html(banana_get_points_label()) ?></div>
        <a href="/shop" class="bn-mobile-nav-item">🛒 ร้านค้า</a>
        <a href="/orders" class="bn-mobile-nav-item">📦 ประวัติ</a>
        <a href="/profile" class="bn-mobile-nav-item" style="background:rgba(255,255,255,.12);">👤 โปรไฟล์</a>
        <a href="#" class="bn-mobile-nav-item" id="bn-ham-logout">🚪 ออกจากระบบ</a>
    </div>
</div>
<div class="bn-page" style="max-width:680px;">
    <?php if (!empty($require) && empty($require_addr)): ?>
    <div class="bn-alert bn-alert-warn show" style="margin-bottom:20px;">⚠️ กรุณากรอกข้อมูลส่วนตัวให้ครบก่อนใช้งานร้านค้า</div>
    <?php endif; ?>
    <?php if (!empty($require_addr)): ?>
    <div class="bn-alert bn-alert-warn show" style="margin-bottom:20px;">📍 กรุณาเพิ่มที่อยู่จัดส่งอย่างน้อย 1 ที่อยู่ก่อนใช้งานร้านค้า</div>
    <?php endif; ?>

    <div class="bn-points-bar" style="margin-bottom:24px;">
        <div>
            <div class="pbar-num"><?= number_format($customer['total_points'],0) ?></div>
            <div class="pbar-label">คะแนนสะสม</div>
            <?php if ($customer['points_expire_at']): ?>
            <div class="pbar-expire">หมดอายุ <?= date('d/m/', strtotime($customer['points_expire_at'])).(date('Y',strtotime($customer['points_expire_at']))+543) ?></div>
            <?php endif; ?>
        </div>
        <div style="margin-left:auto;font-size:36px;"><?= esc_html(banana_get_profile_icon()) ?></div>
    </div>

    <div class="bn-tabs">
        <button class="active" data-tab="profile">ข้อมูลส่วนตัว</button>
        <button data-tab="addresses">ที่อยู่จัดส่ง</button>
        <button data-tab="point-history">⭐ ประวัติ<?= esc_html(banana_get_points_label()) ?></button>
    </div>

    <!-- Tab: Profile -->
    <div id="tab-profile">
        <div id="bn-profile-alert" class="bn-alert"></div>
        <form class="bn-form" id="bn-profile-form">
            <div class="bn-field"><label>ชื่อ-นามสกุล *</label><input type="text" name="full_name" value="<?= esc_attr($customer['full_name']) ?>" required placeholder="สมชาย ใจดี" /></div>
            <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                <div class="bn-field"><label>เพศ *</label>
                    <select name="gender" required>
                        <option value="">-- เลือก --</option>
                        <option value="male"   <?= $customer['gender']==='male'  ?'selected':'' ?>>ชาย</option>
                        <option value="female" <?= $customer['gender']==='female'?'selected':'' ?>>หญิง</option>
                        <option value="other"  <?= $customer['gender']==='other' ?'selected':'' ?>>อื่นๆ</option>
                    </select>
                </div>
                <div class="bn-field"><label>วันเกิด *</label><input type="date" name="birthday" value="<?= esc_attr($customer['birthday']??'') ?>" required /></div>
            </div>
            <div class="bn-field"><label>เบอร์โทร *</label><input type="tel" name="phone" value="<?= esc_attr($customer['phone']) ?>" required placeholder="0812345678" /></div>
            <div class="bn-field"><label>อีเมล *</label><input type="email" name="email" value="<?= esc_attr($customer['email']) ?>" required placeholder="example@email.com" /></div>
            <button type="submit" class="bn-btn bn-btn-red">บันทึกข้อมูล</button>
        </form>
    </div>

    <!-- Tab: Addresses -->
    <div id="tab-addresses" style="display:none;">
        <div id="bn-addr-alert" class="bn-alert"></div>
        <div id="bn-addr-list" class="bn-addr-list"></div>
        <br>
        <button class="bn-btn bn-btn-outline" id="btn-add-addr" style="width:100%;">+ เพิ่มที่อยู่ใหม่</button>
    </div>

    <!-- Tab: Point History -->
    <div id="tab-point-history" style="display:none;">
        <div id="bn-points-history-list">
            <div style="text-align:center;padding:40px;"><div class="bn-spinner"></div></div>
        </div>
    </div>
</div>

<!-- Modal: Address -->
<div class="bn-overlay" id="addr-overlay">
    <div class="bn-modal">
        <div class="bn-modal-header">
            <h3 id="addr-modal-title">เพิ่มที่อยู่</h3>
            <button class="bn-modal-close" id="addr-modal-close">&times;</button>
        </div>
        <div class="bn-modal-body">
            <div id="bn-addr-modal-alert" class="bn-alert"></div>
            <form class="bn-form" id="addr-form">
                <input type="hidden" id="addr-id" name="address_id" value="" />
                <div class="bn-field"><label>ชื่อที่อยู่ *</label><input type="text" name="label" id="addr-label" placeholder="บ้าน, ที่ทำงาน..." required /></div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="bn-field"><label>ชื่อผู้รับ *</label><input type="text" name="recipient_name" id="addr-recipient-name" placeholder="สมชาย ใจดี" required /></div>
                    <div class="bn-field"><label>เบอร์โทรผู้รับ *</label><input type="tel" name="recipient_phone" id="addr-recipient-phone" placeholder="0812345678" required pattern="[0-9]{9,10}" /></div>
                </div>
                <div class="bn-field"><label>บ้านเลขที่, หมู่, ซอย, ถนน *</label><textarea name="address_detail" id="addr-detail" rows="2" required placeholder="เช่น 123/4 หมู่ 5 ซ.สุขุมวิท 71 ถ.สุขุมวิท"></textarea></div>
                <div class="bn-field bn-addr-wrap">
                    <label>ตำบล/แขวง * <span style="font-size:11px;color:var(--gray-400);font-weight:400;">(พิมพ์เพื่อค้นหาอัตโนมัติ)</span></label>
                    <input type="text" name="subdistrict" id="addr-sub" placeholder="พิมพ์ชื่อตำบล/แขวง..." autocomplete="off" required />
                    <div class="bn-suggestions" id="addr-sugg" style="display:none;"></div>
                </div>
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;">
                    <div class="bn-field"><label>อำเภอ/เขต *</label><input type="text" name="district" id="addr-dist" required /></div>
                    <div class="bn-field"><label>จังหวัด *</label><input type="text" name="province" id="addr-prov" required /></div>
                </div>
                <div class="bn-field"><label>รหัสไปรษณีย์ *</label><input type="text" name="zipcode" id="addr-zip" maxlength="5" required pattern="[0-9]{5}" placeholder="เช่น 10110" /></div>
                <div class="bn-field" style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="is_default" id="addr-default" style="width:auto;margin:0;" />
                    <label for="addr-default" style="margin:0;font-size:13px;cursor:pointer;">ตั้งเป็นที่อยู่หลัก</label>
                </div>
                <button type="submit" class="bn-btn bn-btn-red" id="addr-save-btn">บันทึกที่อยู่</button>
            </form>
        </div>
    </div>
</div>

<script>
jQuery(function($){
    // Auto-switch ไปแท็บที่อยู่ถ้า require_addr
    <?php if (!empty($require_addr)): ?>
    setTimeout(function(){
        $('.bn-tabs button').removeClass('active');
        $('.bn-tabs button[data-tab="addresses"]').addClass('active');
        $('#tab-profile,#tab-point-history').hide();
        $('#tab-addresses').show();
        loadAddresses();
    }, 300);
    <?php endif; ?>

    $('.bn-tabs button').on('click', function(){
        $('.bn-tabs button').removeClass('active');
        $(this).addClass('active');
        var t=$(this).data('tab');
        $('#tab-profile,#tab-addresses,#tab-point-history').hide();
        $('#tab-'+t).show();
        if(t==='addresses') loadAddresses();
        if(t==='point-history') loadPointHistory();
    });
    $('#bn-profile-form').on('submit',function(e){
        e.preventDefault();
        var $btn=$(this).find('button[type=submit]'), $alert=$('#bn-profile-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show bn-alert-error bn-alert-success');
        var data=$(this).serializeArray();
        data.push({name:'action',value:'banana_save_profile'},{name:'nonce',value:bananaAjax.nonce});
        $.post(bananaAjax.ajaxurl,data,function(res){
            if(res.success){
                $alert.addClass('show bn-alert-success').text('✅ บันทึกข้อมูลสำเร็จ! กรุณาเพิ่มที่อยู่จัดส่ง');
                setTimeout(function(){
                    // สลับไปแท็บที่อยู่ทันที
                    $('.bn-tabs button').removeClass('active');
                    $('.bn-tabs button[data-tab="addresses"]').addClass('active');
                    $('#tab-profile,#tab-point-history').hide();
                    $('#tab-addresses').show();
                    loadAddresses();
                }, 900);
            } else {
                $alert.addClass('show bn-alert-error').html(res.data.message);
            }
            $btn.prop('disabled',false).text('บันทึกข้อมูล');
        });
    });
    function loadAddresses(){
        $.post(bananaAjax.ajaxurl,{action:'banana_get_addresses',nonce:bananaAjax.nonce},function(res){
            if(!res.success)return;
            var a=res.data.addresses,html='';
            if(!a.length){html='<div class="bn-empty"><div class="ei">📭</div><p>ยังไม่มีที่อยู่</p></div>';}
            else{$.each(a,function(i,addr){
                html+='<div class="bn-addr-card'+(addr.is_default=='1'?' default':'')+'">';
                if(addr.is_default=='1')html+='<div class="bn-default-tag">ที่อยู่หลัก</div>';
                html+='<div class="ac-label">'+(addr.label||'ที่อยู่ '+(i+1))+'</div>';
                if(addr.recipient_name||addr.recipient_phone) html+='<div class="ac-text" style="color:var(--red-dark);font-weight:500;">👤 '+(addr.recipient_name||'')+' 📱 '+(addr.recipient_phone||'')+'</div>';
                html+='<div class="ac-text">'+addr.address_detail+' ต.'+addr.subdistrict+' อ.'+addr.district+' จ.'+addr.province+' '+addr.zipcode+'</div>';
                html+='<div class="ac-actions"><button class="bn-btn bn-btn-ghost bn-btn-sm btn-edit" data-id="'+addr.id+'" data-label="'+(addr.label||'')+'" data-rname="'+(addr.recipient_name||'')+'" data-rphone="'+(addr.recipient_phone||'')+'" data-detail="'+(addr.address_detail||'')+'" data-sub="'+(addr.subdistrict||'')+'" data-dist="'+(addr.district||'')+'" data-prov="'+(addr.province||'')+'" data-zip="'+(addr.zipcode||'')+'">แก้ไข</button>';
                if(addr.is_default!='1')html+='<button class="bn-btn bn-btn-ghost bn-btn-sm btn-setdef" data-id="'+addr.id+'">ตั้งเป็นหลัก</button>';
                html+='<button class="bn-btn bn-btn-sm btn-del" data-id="'+addr.id+'" style="background:#fef2f2;color:#991b1b;">ลบ</button>';
                html+='</div></div>';
            });}
            $('#bn-addr-list').html(html);
        });
    }
    $('#btn-add-addr').on('click',function(){$('#addr-modal-title').text('เพิ่มที่อยู่');$('#addr-form')[0].reset();$('#addr-id').val('');$('#addr-overlay').addClass('show');});
    $(document).on('click','.btn-edit',function(){
        var $b = $(this);
        $('#addr-modal-title').text('แก้ไขที่อยู่');
        $('#addr-id').val($b.data('id'));
        $('#addr-label').val($b.data('label')||'');
        $('#addr-recipient-name').val($b.data('rname')||'');
        $('#addr-recipient-phone').val($b.data('rphone')||'');
        $('#addr-detail').val($b.data('detail')||'');
        $('#addr-sub').val($b.data('sub')||'');
        $('#addr-dist').val($b.data('dist')||'');
        $('#addr-prov').val($b.data('prov')||'');
        $('#addr-zip').val($b.data('zip')||'');
        $('#addr-overlay').addClass('show');
    });
    $(document).on('click','.btn-setdef',function(){$.post(bananaAjax.ajaxurl,{action:'banana_set_default_address',nonce:bananaAjax.nonce,address_id:$(this).data('id')},function(res){if(res.success)loadAddresses();});});
    $(document).on('click','.btn-del',function(){if(!confirm('ลบที่อยู่นี้ใช่ไหม?'))return;$.post(bananaAjax.ajaxurl,{action:'banana_delete_address',nonce:bananaAjax.nonce,address_id:$(this).data('id')},function(res){if(res.success)loadAddresses();});});
    $('#addr-modal-close').on('click',function(){$('#addr-overlay').removeClass('show');});
    $('#addr-overlay').on('click',function(e){if($(e.target).is(this))$(this).removeClass('show');});
    bananaBindAddressAutofill({subdistrict:'#addr-sub',district:'#addr-dist',province:'#addr-prov',zipcode:'#addr-zip',suggestions:'#addr-sugg'});
    $('#addr-form').on('submit',function(e){
        e.preventDefault();
        var $btn=$('#addr-save-btn'),$alert=$('#bn-addr-modal-alert');
        $btn.prop('disabled',true).text('กำลังบันทึก...');
        $alert.removeClass('show bn-alert-error bn-alert-success');
        var id=$('#addr-id').val();
        var data=$(this).serializeArray();
        data.push({name:'action',value:id?'banana_update_address':'banana_add_address'},{name:'nonce',value:bananaAjax.nonce});
        $.post(bananaAjax.ajaxurl,data,function(res){
            if(res.success){$('#addr-overlay').removeClass('show');loadAddresses();$('#bn-addr-alert').addClass('show bn-alert-success').text(res.data.message);}
            else{$alert.addClass('show bn-alert-error').text(res.data.message);}
            $btn.prop('disabled',false).text('บันทึกที่อยู่');
        });
    });
    $('#btn-logout').on('click',function(e){e.preventDefault();$.post(bananaAjax.ajaxurl,{action:'banana_logout',nonce:bananaAjax.nonce},function(res){if(res.success)window.location.href=res.data.redirect;});});

    function loadPointHistory(){
        var $list=$('#bn-points-history-list');
        $list.html('<div style="text-align:center;padding:40px;"><div class="bn-spinner"></div></div>');
        $.post(bananaAjax.ajaxurl,{action:'banana_get_point_history',nonce:bananaAjax.nonce},function(res){
            if(!res.success){ $list.html('<div class="bn-empty"><span class="ei">⚠️</span><p>โหลดข้อมูลไม่สำเร็จ</p></div>'); return; }
            var logs=res.data.logs, html='';
            var ptsLabel='<?= esc_js(banana_get_points_label()) ?>';
            if(!logs.length){ $list.html('<div class="bn-empty"><span class="ei">📭</span><p>ยังไม่มีประวัติ'+ptsLabel+'</p></div>'); return; }
            var typeLabel={earn:'ได้รับ'+ptsLabel,redeem:'แลกของรางวัล',adjust:'ปรับ'+ptsLabel,expire:'หมดอายุ'};
            var typeColor={earn:'#166534',redeem:'#991b1b',adjust:'#1e40af',expire:'#854d0e'};
            var typeBg={earn:'#dcfce7',redeem:'#fef2f2',adjust:'#dbeafe',expire:'#fef9c3'};
            var typeIcon={earn:'⭐',redeem:'🎁',adjust:'✏️',expire:'⏰'};
            html+='<div style="display:flex;flex-direction:column;gap:10px;">';
            $.each(logs,function(i,l){
                var pts=parseFloat(l.points);
                var sign=pts>0?'+':'';
                html+='<div style="background:#fff;border:1.5px solid #e2e8f0;border-radius:10px;padding:14px 18px;display:flex;align-items:center;gap:14px;">';
                html+='<div style="width:38px;height:38px;border-radius:50%;background:'+typeBg[l.type]+';display:flex;align-items:center;justify-content:center;font-size:18px;flex-shrink:0;">'+typeIcon[l.type]+'</div>';
                html+='<div style="flex:1;">';
                html+='<div style="font-size:14px;font-weight:600;color:#1e293b;">'+(typeLabel[l.type]||l.type)+'</div>';
                if(l.note) html+='<div style="font-size:12px;color:#64748b;margin-top:2px;">'+$('<div>').text(l.note).html()+'</div>';
                html+='<div style="font-size:11px;color:#94a3b8;margin-top:3px;">'+l.created_at.substr(0,16).replace('T',' ')+'</div>';
                html+='</div>';
                html+='<div style="text-align:right;">';
                html+='<div style="font-size:18px;font-weight:700;color:'+typeColor[l.type]+';">'+sign+parseFloat(pts).toLocaleString()+'</div>';
                html+='<div style="font-size:11px;color:#94a3b8;">คงเหลือ '+parseFloat(l.balance_after).toLocaleString()+'</div>';
                html+='</div>';
                html+='</div>';
            });
            html+='</div>';
            $list.html(html);
        });
    }
});
</script>
