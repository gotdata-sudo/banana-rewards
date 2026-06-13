<?php if (!defined('ABSPATH')) exit; ?>
<?php
$brand_logo = banana_navbar_logo();
$brand_name = banana_get_brand_name();
$logo_url   = banana_get_logo_url();
?>
<nav class="bn-navbar">
    <a href="/shop" class="bn-brand"><?php echo $brand_logo; ?></a>
    <div class="bn-nav-links">
        <a href="/shop" class="bn-nav-link">ดูสินค้า</a>
    </div>
</nav>
<div class="bn-page-sm">
    <div class="bn-login-card">
        <div class="bn-login-logo">
            <?php if ($logo_url): ?>
                <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($brand_name); ?>" style="max-height:72px;max-width:200px;object-fit:contain;margin:0 auto;" />
            <?php else: ?>
                🍌
            <?php endif; ?>
        </div>
        <h2>เข้าสู่ระบบ</h2>
        <div id="bn-login-alert" class="bn-alert"></div>
        <form class="bn-form" id="bn-login-form">
            <div class="bn-field">
                <label>Username / เบอร์โทร</label>
                <input type="text" id="bn-username" placeholder="กรอก username หรือเบอร์โทร" required autocomplete="username" />
            </div>
            <div class="bn-field" style="margin-bottom:20px;">
                <label>รหัสผ่าน</label>
                <input type="password" id="bn-password" placeholder="กรอกรหัสผ่าน" required autocomplete="current-password" />
            </div>
            <button type="submit" class="bn-btn bn-btn-red" id="bn-login-btn">เข้าสู่ระบบ</button>
        </form>
        <div style="text-align:center;margin-top:16px;">
            <a href="/shop" style="font-size:13px;color:#6b7280;">← กลับไปดูสินค้า</a>
        </div>
    </div>
</div>
<script>
jQuery(function($){
    $('#bn-login-form').on('submit', function(e){
        e.preventDefault();
        var $btn=$('#bn-login-btn'), $alert=$('#bn-login-alert');
        $btn.prop('disabled',true).text('กำลังเข้าสู่ระบบ...');
        $alert.removeClass('show bn-alert-error bn-alert-success');
        $.post(bananaAjax.ajaxurl, {
            action:'banana_login', nonce:bananaAjax.nonce,
            username:$('#bn-username').val(),
            password:$('#bn-password').val(),
            type:'customer',
        }, function(res){
            if(res.success){ window.location.href=res.data.redirect; }
            else { $alert.addClass('show bn-alert-error').text(res.data.message); $btn.prop('disabled',false).text('เข้าสู่ระบบ'); }
        }).fail(function(){ $alert.addClass('show bn-alert-error').text('เกิดข้อผิดพลาด กรุณาลองใหม่'); $btn.prop('disabled',false).text('เข้าสู่ระบบ'); });
    });
});
</script>
