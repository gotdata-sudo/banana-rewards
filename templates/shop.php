<?php if (!defined('ABSPATH')) exit;
$logged_in = BANANA_Auth::is_logged_in();
$customer  = $logged_in ? BANANA_Auth::get_current_customer() : null;
?>

<!-- Navbar -->
<nav class="bn-navbar">
    <a href="/shop" class="bn-brand"><?php echo banana_navbar_logo(); ?></a>
    <div class="bn-nav-links">
        <?php if ($logged_in): ?>
            <div class="bn-points-pill">⭐ <?= number_format($customer['total_points'], 0) ?> แต้ม</div>
            <a href="/orders" class="bn-nav-link">ประวัติ</a>
            <a href="/profile" class="bn-nav-link">โปรไฟล์</a>
            <a href="#" class="bn-nav-link" id="btn-logout">ออกจากระบบ</a>
        <?php else: ?>
            <a href="/login" class="bn-btn-login">เข้าสู่ระบบ</a>
        <?php endif; ?>
    </div>

    <button class="bn-hamburger" id="bn-ham" aria-label="เมนู">&#9776;</button>
</nav>
<div class="bn-mobile-nav" id="bn-mobile-nav">
    <div class="bn-mobile-nav-panel" id="bn-mobile-panel">
        <?php if ($logged_in): ?>
        <div class="bn-mobile-points">⭐ <?= number_format($customer['total_points'],0) ?> แต้ม</div>
        <a href="/orders" class="bn-mobile-nav-item">📦 ประวัติการแลก</a>
        <a href="/profile" class="bn-mobile-nav-item">👤 โปรไฟล์</a>
        <a href="#" class="bn-mobile-nav-item" id="bn-ham-logout">🚪 ออกจากระบบ</a>
        <?php else: ?>
        <a href="/login" class="bn-mobile-nav-item">🔐 เข้าสู่ระบบ</a>
        <?php endif; ?>
    </div>
</div>

<div class="bn-page">
    <!-- Hero -->
    <?php if (!$logged_in): ?>
    <div class="bn-hero" style="margin-bottom:28px;">
        <div>
            <h1>แลกของรางวัลที่คุณชื่นชอบ</h1>
            <p>สะสมแต้มแล้วแลกเป็นสินค้าได้เลย — <a href="/login" style="color:#fff;font-weight:700;text-decoration:underline;">เข้าสู่ระบบ</a>เพื่อเริ่มแลก</p>
        </div>
    </div>
    <?php else: ?>
    <div class="bn-points-bar">
        <div>
            <div class="pbar-num"><?= number_format($customer['total_points'], 0) ?></div>
            <div class="pbar-label">คะแนนสะสม</div>
            <?php if ($customer['points_expire_at']): ?>
            <div class="pbar-expire">หมดอายุ <?= date('d/m/', strtotime($customer['points_expire_at'])) . (date('Y', strtotime($customer['points_expire_at'])) + 543) ?></div>
            <?php endif; ?>
        </div>
        <div class="pbar-actions">
            <a href="/orders">ประวัติการแลก</a>
            <a href="/profile">แก้ไขโปรไฟล์</a>
        </div>
    </div>
    <?php endif; ?>

    <!-- Banners Slider -->
    <?php if (!empty($banners)): ?>
    <div class="bn-slider-wrap" id="bn-slider-wrap">
        <?php $bi=0; foreach ($banners as $b): if(!$b['image_url']) continue; ?>
        <div class="bn-slide<?php echo $bi===0?' active':''; ?>" data-link="<?php echo esc_url($b['link_url']??''); ?>">
            <img src="<?php echo esc_url($b['image_url']); ?>" alt="<?php echo esc_attr($b['title']??''); ?>" />
        </div>
        <?php $bi++; endforeach; ?>
        <?php if (count($banners) > 1): ?>
        <button class="bn-slider-btn bn-slider-prev" id="bn-slider-prev">&#8249;</button>
        <button class="bn-slider-btn bn-slider-next" id="bn-slider-next">&#8250;</button>
        <div class="bn-slider-dots" id="bn-slider-dots">
            <?php $bi=0; foreach ($banners as $b): if(!$b['image_url']) continue; ?>
            <span class="bn-dot<?php echo $bi===0?' active':''; ?>" data-idx="<?php echo $bi; ?>"></span>
            <?php $bi++; endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <!-- Toolbar -->
    <div class="bn-toolbar">
        <input type="text" id="shop-search" placeholder="🔍 ค้นหาสินค้า..." />
        <select id="shop-category"><option value="">ทุกหมวดหมู่</option></select>
        <select id="shop-sort">
            <option value="default">เรียงค่าเริ่มต้น</option>
            <option value="price_asc">แต้มน้อย → มาก</option>
            <option value="price_desc">แต้มมาก → น้อย</option>
            <option value="name_asc">ชื่อ A–Z</option>
        </select>
        <label class="bn-flash-toggle" id="flash-toggle-label">
            <input type="checkbox" id="shop-flash-only" /> ⚡ Flash Sale
        </label>
    </div>

    <div id="bn-shop-alert" class="bn-alert"></div>
    <div id="bn-products-grid" class="bn-grid"></div>
</div>


<!-- Toast notification -->
<div id="bn-toast" style="display:none;position:fixed;bottom:24px;left:50%;transform:translateX(-50%);background:#166534;color:#fff;padding:14px 24px;border-radius:12px;font-size:14px;font-weight:600;z-index:9999;box-shadow:0 8px 24px rgba(0,0,0,.2);max-width:90vw;text-align:center;line-height:1.5;"></div>

<!-- Modal: Product Detail + Redeem -->
<div class="bn-overlay" id="redeem-overlay">
    <div class="bn-modal">
        <div class="bn-modal-header">
            <h3 id="modal-product-name">สินค้า</h3>
            <button class="bn-modal-close" id="modal-close">&times;</button>
        </div>
        <div class="bn-modal-body">
            <img id="modal-product-img" class="bn-modal-img" src="" alt="" style="display:none;" />
            <p id="modal-product-detail" style="font-size:14px;color:#4b5563;margin-bottom:14px;display:none;"></p>
            <div class="bn-modal-price">
                <span class="mp-main" id="modal-price-main"></span>
                <span class="mp-unit">แต้ม</span>
                <span class="mp-old" id="modal-price-old" style="display:none;"></span>
            </div>

            <?php if (!$logged_in): ?>
            <!-- Guest: ให้ login ก่อน -->
            <div class="bn-login-prompt">
                <p>เข้าสู่ระบบเพื่อแลกของรางวัลนี้</p>
                <a href="/login" class="bn-btn bn-btn-red">เข้าสู่ระบบ / สมัครสมาชิก</a>
            </div>
            <?php else: ?>
            <!-- Logged in: redeem form -->
            <div id="redeem-modal-alert" class="bn-alert"></div>
            <div class="bn-form">
                <div class="bn-field">
                    <label>ที่อยู่จัดส่ง</label>
                    <select id="redeem-address-select"></select>
                    <div style="margin-top:6px;">
                        <a href="/profile" style="font-size:12px;color:var(--red);">+ จัดการที่อยู่</a>
                    </div>
                </div>
                <div class="bn-field">
                    <label>หมายเหตุ (ไม่บังคับ)</label>
                    <textarea id="redeem-note" rows="2" placeholder="ระบุข้อความพิเศษถ้ามี"></textarea>
                </div>
                <button class="bn-btn bn-btn-red" id="btn-confirm-redeem">✅ ยืนยันแลกของรางวัล</button>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
jQuery(function($){
    var currentProductId = null;
    var myPoints = <?= $logged_in ? (float)$customer['total_points'] : 0 ?>;
    var isLoggedIn = <?= $logged_in ? 'true' : 'false' ?>;

    // Flash toggle style
    $('#shop-flash-only').on('change', function(){
        $('#flash-toggle-label').toggleClass('on', $(this).is(':checked'));
        loadProducts();
    });

    function loadProducts() {
        $('#bn-products-grid').html('<div style="text-align:center;padding:56px;"><div class="bn-spinner"></div></div>');
        $.ajax({
            url: bananaAjax.ajaxurl,
            method: 'POST',
            timeout: 15000,
            data: {
                action:     'banana_get_products',
                nonce:      bananaAjax.nonce,
                search:     $('#shop-search').val(),
                category:   $('#shop-category').val(),
                sort:       $('#shop-sort').val(),
                flash_only: $('#shop-flash-only').is(':checked') ? 1 : '',
            },
            success: function(res){
                if (!res.success) {
                    $('#bn-products-grid').html('<div class="bn-empty"><div class="ei">⚠️</div><p>โหลดสินค้าไม่สำเร็จ</p><button onclick="location.reload()" style="margin-top:12px;padding:10px 24px;background:var(--red);color:#fff;border:none;border-radius:8px;cursor:pointer;">ลองใหม่</button></div>');
                    return;
                }
                var cats = res.data.categories, cur = $('#shop-category').val();
                var catHtml = '<option value="">ทุกหมวดหมู่</option>';
                $.each(cats, function(i,c){ catHtml += '<option value="'+c+'"'+(c===cur?' selected':'')+'>'+c+'</option>'; });
                $('#shop-category').html(catHtml);
                var prods = res.data.products;
                if (!prods.length) {
                    $('#bn-products-grid').html('<div class="bn-empty"><div class="ei">🛒</div><p>ไม่พบสินค้า</p></div>');
                    return;
                }
                var html = '';
                $.each(prods, function(i, p){
                    var outOfStock = p.stock !== null && parseInt(p.stock) <= 0;
                    html += '<div class="bn-card" data-id="'+p.id+'" data-name="'+$('<div>').text(p.name).html()+'" data-price="'+p.effective_price+'" data-oldprice="'+(p.is_flash_active=='1'?p.points:'')+'" data-detail="'+$('<div>').text(p.detail||'').html()+'" data-img="'+(p.image_url||'')+'">';
                    if (p.is_flash_active=='1') html += '<div class="bn-flash-badge">⚡ FLASH</div>';
                    if (!isLoggedIn) html += '<div class="bn-lock-overlay">🔒 login</div>';
                    if (p.image_url) html += '<img class="bn-card-img" src="'+p.image_url+'" alt="'+$('<div>').text(p.name).html()+'" loading="lazy" onerror="this.style.display=\'none\'" />';
                    else html += '<div class="bn-card-img-placeholder">🎁</div>';
                    html += '<div class="bn-card-body">';
                    html += '<div class="bn-card-name">'+$('<div>').text(p.name).html()+'</div>';
                    html += '<div class="bn-card-price"><span class="bn-price-main">'+bananaFormat(p.effective_price)+'</span><span class="bn-price-unit">แต้ม</span>';
                    if (p.is_flash_active=='1' && p.flash_price) html += '<span class="bn-price-old">'+bananaFormat(p.points)+'</span>';
                    html += '</div>';
                    if (p.stock !== null) {
                        var low = parseInt(p.stock) <= 5;
                        html += '<div class="bn-stock'+(low?' low':'')+'">'+( parseInt(p.stock)<=0 ? 'หมด' : 'เหลือ '+p.stock+' ชิ้น')+'</div>';
                    }
                    html += '<button class="bn-redeem-btn"'+(outOfStock?' disabled':'')+'>'+( outOfStock ? 'สินค้าหมด' : (isLoggedIn ? 'แลกเลย' : '🔒 เข้าสู่ระบบเพื่อแลก'))+'</button>';
                    html += '</div></div>';
                });
                $('#bn-products-grid').html(html);
            },
            error: function(xhr, status){
                var msg = status === 'timeout' ? 'หมดเวลา กรุณาลองใหม่' : 'เชื่อมต่อไม่ได้ กรุณาตรวจสอบอินเทอร์เน็ต';
                $('#bn-products-grid').html('<div class="bn-empty"><div class="ei">📡</div><p>'+msg+'</p><button onclick="location.reload()" style="margin-top:12px;padding:10px 24px;background:var(--red);color:#fff;border:none;border-radius:8px;cursor:pointer;">รีเฟรช</button></div>');
            }
        });
    }
    loadProducts();
    var searchTimer;
    $('#shop-search').on('input', function(){ clearTimeout(searchTimer); searchTimer = setTimeout(loadProducts, 400); });
    $('#shop-category, #shop-sort').on('change', loadProducts);

    // Open modal
    $(document).on('click', '.bn-card', function(){
        var p = $(this).data();
        currentProductId = p.id;
        $('#modal-product-name').text(p.name);
        $('#modal-price-main').text(bananaFormat(p.price));
        if (p.oldprice) { $('#modal-price-old').text(bananaFormat(p.oldprice)+' แต้ม').show(); }
        else { $('#modal-price-old').hide(); }
        if (p.img) { $('#modal-product-img').attr('src', p.img).show(); }
        else { $('#modal-product-img').hide(); }
        if (p.detail) { $('#modal-product-detail').text(p.detail).show(); }
        else { $('#modal-product-detail').hide(); }
        if (isLoggedIn) {
            $('#redeem-modal-alert').removeClass('show bn-alert-error bn-alert-success');
            $('#redeem-note').val('');
            loadRedeemAddresses();
        }
        $('#redeem-overlay').addClass('show');
    });

    var redeemAddressData = {};
    function loadRedeemAddresses() {
        $.post(bananaAjax.ajaxurl, {action:'banana_get_addresses', nonce:bananaAjax.nonce}, function(res){
            if (!res.success) return;
            var addrs = res.data.addresses;
            redeemAddressData = {};
            var html = '<option value="">-- เลือกที่อยู่จัดส่ง --</option>';
            $.each(addrs, function(i,a){
                redeemAddressData[a.id] = a;
                var rinfo = a.recipient_name ? ' | 👤 '+a.recipient_name+(a.recipient_phone?' 📱 '+a.recipient_phone:'') : '';
                var lbl = (a.label||'ที่อยู่ '+(i+1))+rinfo+' — '+a.address_detail+' '+a.zipcode;
                html += '<option value="'+a.id+'"'+(a.is_default=='1'?' selected':'')+'>'+lbl+'</option>';
            });
            if (!addrs.length) html = '<option value="">ยังไม่มีที่อยู่ — กรุณาเพิ่มที่ โปรไฟล์</option>';
            $('#redeem-address-select').html(html);
        });
    }

    $('#btn-confirm-redeem').on('click', function(){
        var $btn = $(this), $alert = $('#redeem-modal-alert');
        var addrId = $('#redeem-address-select').val();
        if (!addrId) { $alert.addClass('show bn-alert-error').text('กรุณาเลือกที่อยู่จัดส่ง'); return; }
        var selAddr = redeemAddressData[addrId];
        if (!selAddr) { $alert.addClass('show bn-alert-error').text('ไม่พบข้อมูลที่อยู่ กรุณาลองใหม่'); return; }
        $btn.prop('disabled',true).text('กำลังยืนยัน...');
        $alert.removeClass('show bn-alert-error bn-alert-success');
        $.post(bananaAjax.ajaxurl, {
            action:'banana_redeem', nonce:bananaAjax.nonce,
            product_id:currentProductId,
            address_label:    selAddr.label,
            recipient_name:   selAddr.recipient_name  || '',
            recipient_phone:  selAddr.recipient_phone || '',
            address_detail:   selAddr.address_detail,
            subdistrict:      selAddr.subdistrict,
            district:         selAddr.district,
            province:         selAddr.province,
            zipcode:          selAddr.zipcode,
            note:$('#redeem-note').val(),
        }, function(res){
            if (res.success) {
                myPoints = res.data.new_balance;
                $('.pbar-num').text(bananaFormat(myPoints));
                $('.bn-points-pill').html('⭐ '+bananaFormat(myPoints)+' แต้ม');
                // ปิด popup ทันที แล้วแสดง toast
                $('#redeem-overlay').removeClass('show');
                loadProducts();
                showRedeemToast('✅ แลกสำเร็จ! เลขออเดอร์: '+res.data.order_number);
            } else {
                $alert.addClass('show bn-alert-error').text(res.data.message);
                $btn.prop('disabled',false).text('✅ ยืนยันแลกของรางวัล');
            }
        });
    });

    $('#modal-close').on('click', function(){ $('#redeem-overlay').removeClass('show'); });
    $('#redeem-overlay').on('click', function(e){ if($(e.target).is(this)) $(this).removeClass('show'); });

    <?php if ($logged_in): ?>
    $('#btn-logout').on('click', function(e){
        e.preventDefault();
        $.post(bananaAjax.ajaxurl, {action:'banana_logout',nonce:bananaAjax.nonce}, function(res){
            if(res.success) window.location.href=res.data.redirect;
        });
    });
    <?php endif; ?>
    function showRedeemToast(msg) {
        var $t = $('#bn-toast');
        $t.text(msg).fadeIn(200);
        setTimeout(function(){ $t.fadeOut(400); }, 4000);
    }

});

    // ── Banner Slider ──
    jQuery(function(){
        var $slides = jQuery('.bn-slide');
        var $dots   = jQuery('.bn-dot');
        if (!$slides.length) return;
        var cur = 0, total = $slides.length, timer;

        function goTo(n) {
            $slides.eq(cur).removeClass('active');
            $dots.eq(cur).removeClass('active');
            cur = ((n % total) + total) % total;
            $slides.eq(cur).addClass('active');
            $dots.eq(cur).addClass('active');
            resetTimer();
        }
        function resetTimer() {
            clearInterval(timer);
            if (total > 1) timer = setInterval(function(){ goTo(cur + 1); }, 4500);
        }

        jQuery('#bn-slider-prev').on('click', function(e){ e.stopPropagation(); goTo(cur - 1); });
        jQuery('#bn-slider-next').on('click', function(e){ e.stopPropagation(); goTo(cur + 1); });
        $dots.on('click', function(){ goTo(jQuery(this).data('idx')); });
        $slides.on('click', function(){
            var link = jQuery(this).data('link');
            if (link) window.location.href = link;
        });

        resetTimer();
    });

</script>
