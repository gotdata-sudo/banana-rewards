/**
 * app.js — Banana Rewards
 * Thai Address Autocomplete (จากไฟล์ thailand-address.json)
 * + utility ทั่วไป
 */

/**
 * ค้นหาตำบล/แขวง → Auto-fill อำเภอ, จังหวัด, ไปรษณีย์
 * @param {string} keyword
 * @param {function} callback(results[])
 */
function bananaAddressSearch(keyword, callback) {
    if (!keyword || keyword.length < 2) { callback([]); return; }
    // ใช้ AJAX แทน JSON file โดยตรง (แก้ปัญหา 404)
    jQuery.post(bananaAjax.ajaxurl, {
        action: 'banana_get_address_data',
        nonce: bananaAjax.nonce,
        keyword: keyword.trim()
    }, function(res) {
        if (res && res.success) callback(res.data.results || []);
        else callback([]);
    }).fail(function(){ callback([]); });
}

/**
 * ผูก Auto-fill กับ input group
 * @param {object} selectors — { subdistrict, district, province, zipcode, suggestions }
 */
function bananaBindAddressAutofill(selectors) {
    jQuery(selectors.subdistrict).on('input', function(){
        var val = jQuery(this).val();
        bananaAddressSearch(val, function(results){
            var $s = jQuery(selectors.suggestions);
            if (!results.length) { $s.hide(); return; }
            var html = '';
            jQuery.each(results, function(i, r){
                html += '<div class="addr-suggestion-item" ' +
                    'data-sub="' + r.subdistrict + '" ' +
                    'data-dist="' + r.district + '" ' +
                    'data-prov="' + r.province + '" ' +
                    'data-zip="'  + r.zipcode  + '">' +
                    r.subdistrict + ' › ' + r.district + ' › ' + r.province +
                    ' <span class="zip">(' + r.zipcode + ')</span>' +
                    '</div>';
            });
            $s.html(html).show();
        });
    });

    jQuery(document).on('click', '.addr-suggestion-item', function(){
        var d = jQuery(this).data();
        jQuery(selectors.subdistrict).val(d.sub);
        jQuery(selectors.district).val(d.dist);
        jQuery(selectors.province).val(d.prov);
        jQuery(selectors.zipcode).val(d.zip);
        jQuery(selectors.suggestions).hide();
    });

    // ปิด suggestions เมื่อคลิกที่อื่น
    jQuery(document).on('click', function(e){
        if (!jQuery(e.target).closest(selectors.subdistrict + ',' + selectors.suggestions).length) {
            jQuery(selectors.suggestions).hide();
        }
    });
}

// ── Number formatter ─────────────────────────────────
function bananaFormat(n) {
    return parseFloat(n || 0).toLocaleString('th-TH', { maximumFractionDigits: 0 });
}

// ── Date formatter ───────────────────────────────────
function bananaFormatDate(str) {
    if (!str) return '-';
    var d = new Date(str);
    return d.toLocaleDateString('th-TH', { day: '2-digit', month: '2-digit', year: 'numeric' });
}

// ── Hamburger Menu ───────────────────────────────────
jQuery(function($){
    var $ham = $('#bn-ham'), $nav = $('#bn-mobile-nav'), $panel = $('#bn-mobile-panel');
    if (!$ham.length) return;
    $ham.on('click', function(e){
        e.stopPropagation();
        $nav.toggleClass('open');
        $ham.text($nav.hasClass('open') ? '✕' : '☰');
    });
    $nav.on('click', function(e){
        if ($(e.target).is($nav)) { $nav.removeClass('open'); $ham.text('☰'); }
    });
    $panel.on('click', 'a', function(){
        $nav.removeClass('open'); $ham.text('☰');
    });
    // logout handler ใน hamburger
    $(document).on('click', '#bn-ham-logout', function(e){
        e.preventDefault();
        $.post(bananaAjax.ajaxurl, {action:'banana_logout', nonce:bananaAjax.nonce}, function(res){
            if (res.success) window.location.href = res.data.redirect;
        });
    });
});
