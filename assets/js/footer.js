document.addEventListener('DOMContentLoaded', function() {
    // Add any basic JavaScript functionality here
    console.log('Thư Viện Tranh loaded successfully');
});

Bizweb.updateCartFromForm = function(cart, cart_summary_id, cart_count_id) {
    if ((typeof cart_summary_id) === 'string') {
        var cart_summary = jQuery(cart_summary_id);
        if (cart_summary.length) {
            // Start from scratch.
            cart_summary.empty();
            // Pull it all out.        
            jQuery.each(cart, function(key, value) {
                if (key === 'items') {

                    var table = jQuery(cart_summary_id);           
                    if (value.length) {   
                        jQuery('<div class="list-item-cart"></div>').appendTo(table);
                        jQuery.each(value, function(i, item) {	

                            var src = item.image;
                            if(src == null){
                                src = "http://bizweb.dktcdn.net/thumb/large/assets/themes_support/noimage.gif";
                            }
                            var buttonQty = "";
                            if(item.quantity == '1'){
                                buttonQty = 'disabled';
                            }else{
                                buttonQty = '';
                            }
                            jQuery('<div class="cart-img-details"><div class="cart-img-photo"><a href="'+ item.url +'"><img alt="' + item.name + '" src="' + src + '" alt="' + item.name + '"></a></div><div class="cart-img-contaent"><a href="' + item.url + '"><h4>' + item.name + '</h4></a><span>' + item.quantity + ' x ' + Bizweb.formatMoney(item.price, "{{amount_no_decimals_with_comma_separator}}₫") + '</span></div><div class="pro-del"><a onclick="Bizweb.removeItem(' + item.variant_id + ')" href="javascript:void(0);"><i class="fa fa-times"></i></a></div></div><div class="clear"></div>').appendTo(table.children('.list-item-cart'));
                        }); 
                        jQuery('<div><div class="top-subtotal">Tổng tiền: <span class="price">' + Bizweb.formatMoney(cart.total_price, "{{amount_no_decimals_with_comma_separator}}₫") + '</span></div></div>').appendTo(table);
                        jQuery('<div><div class="actions"><a href="/checkout" class="btn-view-cart"><span>Thanh toán</span></a></div></div>').appendTo(table);
                    }
                    else {
                        jQuery('<div class="no-item"><p>Không có sản phẩm nào trong giỏ hàng.</p></div>').appendTo(table);

                    }
                }
            });
        }
    }
    updateCartDesc(cart);
    var numInput = document.querySelector('#cart-sidebar input.input-text');
    if (numInput != null){
        // Listen for input event on numInput.
        numInput.addEventListener('input', function(){
            // Let's match only digits.
            var num = this.value.match(/^\d+$/);
            if (num == 0) {
                // If we have no match, value will be empty.
                this.value = 1;
            }
            if (num === null) {
                // If we have no match, value will be empty.
                this.value = "";
            }
        }, false)
    }
}

Bizweb.updateCartPageForm = function(cart, cart_summary_id, cart_count_id) {
    if ((typeof cart_summary_id) === 'string') {
        var cart_summary = jQuery(cart_summary_id);
        if (cart_summary.length) {
            // Start from scratch.
            cart_summary.empty();
            // Pull it all out.        
            jQuery.each(cart, function(key, value) {
                if (key === 'items') {
                    var table = jQuery(cart_summary_id);           
                    if (value.length) {  

                        var pageCart = '<div class="cart page_cart hidden-xs">'
                        + '<form action="/cart" method="post" novalidate class="margin-bottom-0"><div class="bg-scroll"><div class="cart-thead">'
                        + '<div style="width: 17%">Hình ảnh</div><div style="width: 33%"><span class="nobr">Thông tin sản phẩm</span></div><div style="width: 15%" class="a-center"><span class="nobr">Đơn giá</span></div><div style="width: 14%" class="a-center">Số lượng</div><div style="width: 15%" class="a-center">Thành tiền</div><div class="a-center" style="width: 6%">Xoá</div></div>'
                        + '<div class="cart-tbody"></div></div></form></div>'; 
                        var pageCartCheckout = '<div class="cart-collaterals cart_submit row"><div class="totals col-sm-12 col-md-12 col-xs-12"><div class="totals"><div class="inner">'
                        + '<table class="table shopping-cart-table-total margin-bottom-0" id="shopping-cart-totals-table"><colgroup><col><col></colgroup>'
                        + '<tfoot>'
                        + '<tr>'
                        + '<td class="a-right last" colspan="50" style="padding: 15px;">'
                        + '<button style="float:left;" onclick="window.location.href=\'/collections/all\'" name="checkout" class="button_height_44" title="Tiếp tục mua hàng" type="button"><span>Tiếp tục mua hàng</span></button>'
                        + '<button onclick="window.location=\'/cart/clear\'" id="empty_cart_button" class="button_height_44" title="Clear Cart" value="empty_cart" name="update_cart_action" type="button"><span><span>Xóa giỏ hàng</span></span></button></td>'
                        + '</tr>'
                        + '<tr class="order-total shopping-cart-table-total" style="background: #fff;border: 1px solid #ebebeb;">'
                        + '<th>Tổng tiền thanh toán</th>'
                        + '<td style="padding: 15px 19px;color: #bda87f;font-size: 16px;font-weight: bold;">'
                        + '<span class="amount totals_price price">' + Bizweb.formatMoney(cart.total_price, "{{amount_no_decimals_with_comma_separator}}₫") + '</span>'
                        + '</td>'
                        + '</tr>'
                        +'</tfoot></table>'
                        + '<ul class="checkout" style="margin-top:25px;"><li class="clearfix"><button class="button_height_44 f-right" title="Tiến hành đặt hàng" type="button" onclick="window.location.href=\'/checkout\'"><span>Thanh toán</span></button></li>'
                        + '</ul></div></div></div></div>';
                        jQuery(pageCart).appendTo(table);
                        jQuery.each(value, function(i, item) {
                            var buttonQty = "";
                            if(item.quantity == '1'){
                                buttonQty = 'disabled';
                            }
                            else{
                                buttonQty = '';
                            }
                            var link_img1 = Bizweb.resizeImage(item.image, 'compact');
                            if(link_img1=="null" || link_img1 =='' || link_img1 ==null){
                                link_img1 = 'https://bizweb.dktcdn.net/thumb/large/assets/themes_support/noimage.gif';
                            }
                            var pageCartItem = '<div class="item-cart productid-' + item.variant_id +'"><div style="width: 17%" class="image"><a class="product-image" title="' + item.name + '" href="' + item.url + '"><img width="75" height="auto" alt="' + item.name + '" src="' + link_img1 +  '"></a></div>'
                            + '<div style="width: 33%" class="a-center"><h2 class="product-name"> <a href="' + item.url + '">' + item.title + '</a> </h2><span class="variant-title">' + item.variant_title + '</span></div><div style="width: 15%" class="a-center"><span class="item-price"> <span class="price">' + Bizweb.formatMoney(item.price, "{{amount_no_decimals_with_comma_separator}}₫") + '</span></span></div>'
                            + '<div style="width: 14%" class="a-center"><div class="input_qty_pr"><input class="variantID" type="hidden" name="variantId" value="'+ item.variant_id +'"><button onClick="var result = document.getElementById(\'qtyItem'+ item.variant_id +'\'); var qtyItem'+ item.variant_id +' = result.value; if( !isNaN( qtyItem'+ item.variant_id +' ) &amp;&amp; qtyItem'+ item.variant_id +' &gt; 1 ) result.value--;return false;" ' + buttonQty + ' class="reduced_pop items-count btn-minus" type="button"><i class="fa fa-caret-left"></i></button><input type="text" maxlength="12" min="0" class="input-text number-sidebar input_pop input_pop qtyItem'+ item.variant_id +'" id="qtyItem'+ item.variant_id +'" name="Lines" id="updates_'+ item.variant_id +'" size="4" value="'+ item.quantity +'"><button onClick="var result = document.getElementById(\'qtyItem'+ item.variant_id +'\'); var qtyItem'+ item.variant_id +' = result.value; if( !isNaN( qtyItem'+ item.variant_id +' )) result.value++;return false;" class="increase_pop items-count btn-plus" type="button"><i class="fa fa-caret-right"></i></button></div></div>'
                            + '<div style="width: 15%" class="a-center"><span class="cart-price"> <span class="price">' + Bizweb.formatMoney(item.price * item.quantity, "{{amount_no_decimals_with_comma_separator}}₫") +'</span> </span></div>'
                            + '<div style="width: 6%"><a class="button remove-item remove-item-cart" title="Xóa" href="javascript:;" data-id="'+ item.variant_id +'"><i class="fa fa-trash"></i><span><span>Xóa</span></span></a></div></div>';
                            jQuery(pageCartItem).appendTo(table.find('.cart-tbody'));
                            if(item.variant_title == 'Default Title'){
                                $('.variant-title').hide();
                            }
                        }); 
                        jQuery('<'+'div><div class="top-subtotal">Tổng tiền: <span class="price">' + Bizweb.formatMoney(cart.total_price, "{{amount_no_decimals_with_comma_separator}}₫") + '</span></div></div>').appendTo(table);
                        jQuery('<'+'div><div class="actions"><a href="/checkout" class="btn-view-cart"><span>Thanh toán</span></a></div></div>').appendTo(table);
                    }
                    else {
                        jQuery('<div class="no-item"><p>Không có sản phẩm nào trong giỏ hàng.</p></div>').appendTo(table);

                    }
                }
            });
        }
    }
    updateCartDesc(cart);
    var numInput = document.querySelector('#cart-sidebar input.input-text');
    if (numInput != null){
        // Listen for input event on numInput.
        numInput.addEventListener('input', function(){
            // Let's match only digits.
            var num = this.value.match(/^\d+$/);
            if (num == 0) {
                // If we have no match, value will be empty.
                this.value = 1;
            }
            if (num === null) {
                // If we have no match, value will be empty.
                this.value = "";
            }
        }, false)
    }
}

Bizweb.updateCartPageFormMobile = function(cart, cart_summary_id, cart_count_id) {
    if ((typeof cart_summary_id) === 'string') {
        var cart_summary = jQuery(cart_summary_id);
        if (cart_summary.length) {
            // Start from scratch.
            cart_summary.empty();
            // Pull it all out.        
            jQuery.each(cart, function(key, value) {
                if (key === 'items') {

                    var table = jQuery(cart_summary_id);           
                    if (value.length) {   
                        jQuery('<div class="cart_page_mobile content-product-list"></div>').appendTo(table);
                        jQuery.each(value, function(i, item) {
                            if( item.image != null){
                                var src = Bizweb.resizeImage(item.image, 'small');
                            }
                            else{
                                var src = "https://bizweb.dktcdn.net/thumb/large/assets/themes_support/noimage.gif";
                            }
                            jQuery('<div class="item-product item productid-' + item.variant_id +' "><div class="item-product-cart-mobile"><a href="' + item.url + '">	<a class="product-images1" href=""  title="' + item.name + '"><img width="80" height="150" alt="" src="' + src +  '" alt="' + item.name + '"></a></a></div>'
                                   + '<div class="title-product-cart-mobile"><h3><a href="' + item.url + '" title="' + item.name + '">' + item.name + '</a></h3><p>Giá: <span>' + Bizweb.formatMoney(item.price, "{{amount_no_decimals_with_comma_separator}}₫") + '</span></p></div>'
                                   + '<div class="select-item-qty-mobile"><div class="txt_center">'
                                   + '<input class="variantID" type="hidden" name="variantId" value="'+ item.variant_id +'"><button onClick="var result = document.getElementById(\'qtyMobile'+ item.variant_id +'\'); var qtyMobile'+ item.variant_id +' = result.value; if( !isNaN( qtyMobile'+ item.variant_id +' ) &amp;&amp; qtyMobile'+ item.variant_id +' &gt; 0 ) result.value--;return false;" class="reduced items-count btn-minus" type="button">–</button><input type="text" maxlength="12" min="0" class="input-text number-sidebar qtyMobile'+ item.variant_id +'" id="qtyMobile'+ item.variant_id +'" name="Lines" id="updates_'+ item.variant_id +'" size="4" value="'+ item.quantity +'"><button onClick="var result = document.getElementById(\'qtyMobile'+ item.variant_id +'\'); var qtyMobile'+ item.variant_id +' = result.value; if( !isNaN( qtyMobile'+ item.variant_id +' )) result.value++;return false;" class="increase items-count btn-plus" type="button">+</button></div>'
                                   + '<a class="button remove-item remove-item-cart" href="javascript:;" data-id="'+ item.variant_id +'">Xoá</a></div>').appendTo(table.children('.content-product-list'));

                        });

                        jQuery('<'+'div class="header-cart-price" style=""><div class="button-acc-cart"><button class="button_height_44 f-left" title="Mua thêm" type="button" onclick="window.location.href=\'/collections/all\'"><span>Mua thêm</span></button><button class="button_height_44 f-left" title="Xóa toàn bộ đơn hàng" type="button" onclick="window.location.href=\'/cart/clear\'"><span>Xoá hết</span></button></div><div class="title-cart "><span class="text-xs-left">Tổng cộng: </span><span class="text-xs-right totals_price_mobile">' + Bizweb.formatMoney(cart.total_price, "{{amount_no_decimals_with_comma_separator}}₫") + '</span></div>'
                               + '<div class="checkout"><button class="btn-proceed-checkout-mobile button_height_44" title="Thanh toán" type="button" onclick="window.location.href=\'/checkout\'">'
                               + '<span>Tiến hành thanh toán</span></button></div></div>').appendTo(table);
                    }

                }
            });
        }
    }
    updateCartDesc(cart);
}



function updateCartDesc(data){
    var $cartPrice = Bizweb.formatMoney(data.total_price, "{{amount_no_decimals_with_comma_separator}}₫"),
        $cartMobile = $('#header .cart-mobile .quantity-product'),
        $cartDesktop = $('.count_item_pr'),
        $cartDesktopList = $('.cart-counter-list'),
        $cartPopup = $('.cart-popup-count');

    switch(data.item_count){
        case 0:
            $cartMobile.text('0');
            $cartDesktop.text('0');
            $cartDesktopList.text('0');
            $cartPopup.text('0');

            break;
        case 1:
            $cartMobile.text('1');
            $cartDesktop.text('1');
            $cartDesktopList.text('1');	
            $cartPopup.text('1');

            break;
        default:
            $cartMobile.text(data.item_count);
            $cartDesktop.text(data.item_count);
            $cartDesktopList.text(data.item_count);
            $cartPopup.text(data.item_count);

            break;
    }
    $('.top-cart-content .top-subtotal .price, aside.sidebar .block-cart .subtotal .price, .popup-total .total-price').html($cartPrice);
    $('.popup-total .total-price').html($cartPrice);
    $('.shopping-cart-table-total .totals_price').html($cartPrice);
    $('.header-cart-price .totals_price_mobile').html($cartPrice);
    $('.cartCount').html(data.item_count);
}

Bizweb.onCartUpdate = function(cart) {
    Bizweb.updateCartFromForm(cart, '.mini-cart-content');
    Bizweb.updateCartPopupForm(cart, '#popup-cart-desktop .tbody-popup');
    
};
Bizweb.onCartUpdateClick = function(cart, variantId) {
    jQuery.each(cart, function(key, value) {
        if (key === 'items') {    
            jQuery.each(value, function(i, item) {	
                if(item.variant_id == variantId){
                    $('.productid-'+variantId).find('.cart-price span.price').html(Bizweb.formatMoney(item.price * item.quantity, "{{amount_no_decimals_with_comma_separator}}₫"));
                    $('.productid-'+variantId).find('.items-count').prop("disabled", false);
                    $('.productid-'+variantId).find('.number-sidebar').prop("disabled", false);
                    $('.productid-'+variantId +' .number-sidebar').val(item.quantity);
                    if(item.quantity == '1'){
                        $('.productid-'+variantId).find('.items-count.btn-minus').prop("disabled", true);
                    }
                }
            }); 
        }
    });
    updateCartDesc(cart);
}
Bizweb.onCartRemoveClick = function(cart, variantId) {
    jQuery.each(cart, function(key, value) {
        if (key === 'items') {    
            jQuery.each(value, function(i, item) {	
                if(item.variant_id == variantId){
                    $('.productid-'+variantId).remove();
                }
            }); 
        }
    });
    updateCartDesc(cart);
}
$(window).ready(function(){
    $.ajax({
        type: 'GET',
        url: '/cart.js',
        async: false,
        cache: false,
        dataType: 'json',
        success: function (cart){
            Bizweb.updateCartFromForm(cart, '.mini-cart-content');
            Bizweb.updateCartPopupForm(cart, '#popup-cart-desktop .tbody-popup'); 
            
        }
    });
});

$(document).ready(function() {
    $(".aside-item.collection-category nav.nav-category .nav-link.current").parents('.dropdown-menu').addClass("myblock");
    $(".aside-item.collection-category nav.nav-category .nav-link.current").parents('.dropdown-menu').prev().prev().addClass("style_active");
}); 

window.fbAsyncInit = function() {
    FB.init({
        xfbml            : true,
        version          : 'v3.3'
    });
};

(function(d, s, id) {
    var js, fjs = d.getElementsByTagName(s)[0];
    if (d.getElementById(id)) return;
    js = d.createElement(s); js.id = id;
    js.src = 'https://connect.facebook.net/vi_VN/sdk/xfbml.customerchat.js';
    fjs.parentNode.insertBefore(js, fjs);
}(document, 'script', 'facebook-jssdk')); 