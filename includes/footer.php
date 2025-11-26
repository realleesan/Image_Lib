<footer>
	<!-- FOOTER-MIDDLE-AREA START-->
	<div class="footer-middle-area">
		<div class="container">
			<div class="footer-top">
				<div class="tz-why-choose-title">Liên hệ</div>
				<div class="footer-mid-menu contuct" style="border-bottom: 1px solid;margin-bottom: 20px;">
					<div class="row">
						<div class="col-sm-6 col-xs-12">
							<ul>
								<li>
									<i class="fa fa-map-marker"> </i>
									<span>
										
										V7- The Vesta- P. Phú Lương- TP. Hà Nội
										
									</span>
									<i class="fa fa-mobile"> </i><span><a href="tel:0934493670">0934493670</a></span>
									<i class="fa fa-envelope-o"> </i><span><a href="mailto:thuvientranh.com@gmail.com">thuvientranh.com@gmail.com</a></span>
								</li>
							</ul>
						</div>
						<div class="col-sm-6 col-xs-12" style="overflow:hidden">
							<div id="fb-root"></div>
<script async defer crossorigin="anonymous" src="https://connect.facebook.net/vi_VN/sdk.js#xfbml=1&version=v21.0"></script>
							<div class="fb-page" data-href="https://www.facebook.com/thuvientranh.net/" data-tabs="" data-width="" data-height="" data-small-header="false" data-adapt-container-width="true" data-hide-cover="false" data-show-facepile="true"><blockquote cite="https://www.facebook.com/thuvientranh.net/" class="fb-xfbml-parse-ignore"><a href="https://www.facebook.com/thuvientranh.net/">Thư viện tranh- Tranh trang trí giá rẻ</a></blockquote></div>
						</div>
					</div>
				</div>
			</div>
			<div class="row  multi-columns-row">
				<div class="col-xs-12 col-sm-4 col-lg-2 col-md-2">
					<div class="footer-mid-menu menu_footer">
						<h4 class="clicked"><span>Tài khoản</span></h4>
						<ul class="menu_ft">
							<?php 
							$footer_menu_items = getFooterMenuItems();
							foreach ($footer_menu_items as $item): 
							?>
								<li><a href="<?php echo $item['url']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<div class="col-xs-12 col-sm-4 col-lg-2 col-md-2">
					<div class="footer-mid-menu menu_footer">
						<h4 class="clicked"><span>Chính sách</span></h4>
						<ul class="menu_ft">
							<?php 
							$footer_menu_items = getFooterMenuItems();
							foreach ($footer_menu_items as $item): 
							?>
								<li><a href="<?php echo $item['url']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<div class="col-xs-12 col-sm-4 col-lg-2 col-md-2">
					<div class="footer-mid-menu menu_footer">
						<h4 class="clicked"><span>Điều khoản</span></h4>
						<ul class="menu_ft">
							<?php 
							$footer_menu_items = getFooterMenuItems();
							foreach ($footer_menu_items as $item): 
							?>
								<li><a href="<?php echo $item['url']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<div class="col-xs-12 col-sm-4 col-lg-2 col-md-2">
					<div class="footer-mid-menu menu_footer">
						<h4 class="clicked"><span>Hướng dẫn</span></h4>
						<ul class="menu_ft">
							<?php 
							$footer_menu_items = getFooterMenuItems();
							foreach ($footer_menu_items as $item): 
							?>
								<li><a href="<?php echo $item['url']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<div class="col-xs-12 col-sm-4 col-lg-2 col-md-2">
					<div class="footer-mid-menu menu_footer">
						<h4 class="clicked"><span>Hỗ trợ</span></h4>
						<ul class="menu_ft">
							<?php 
							$footer_menu_items = getFooterMenuItems();
							foreach ($footer_menu_items as $item): 
							?>
								<li><a href="<?php echo $item['url']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>
				<div class="col-xs-12 col-sm-4 col-lg-2 col-md-2">
					<div class="footer-mid-menu menu_footer">
						<h4 class="clicked"><span>Liên hệ</span></h4>
						<ul class="menu_ft">
							<?php 
							$footer_menu_items = getFooterMenuItems();
							foreach ($footer_menu_items as $item): 
							?>
								<li><a href="<?php echo $item['url']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></li>
							<?php endforeach; ?>
						</ul>
					</div>
				</div>

			</div>
		</div>
	</div>
	<!-- FOOTER-MIDDLE-AREA END-->
	<!-- FOOTER-BOTTUM-AREA START-->
	<div class="footer-bottum-area">
		<div class="container">
			<div class="row">
				<div class="col-sm-12 col-xs-12 col-md-12 col-lg-5">
					<div class="copyright-info">
					<span class="wsp"><span class="mobile"><span id="death-trigger" style="cursor: default; color: inherit;" title="">Bản quyền</span> thuộc về <b>Thư Viện Tranh </b> </span><span class="hidden-xs"> | </span><span class="mobile">Cung cấp bởi <a href="https://zalo.me/0914960029" title="MISTY TEAM" rel="nofollow" target="_blank" class="rgb-text">MISTY TEAM</a></span></span>
					</div>
				</div>
				<div class="col-sm-12 col-xs-12 col-md-12 col-lg-7 company-links">
					<ul class="links">
						<?php 
						$footer_menu_items = getFooterMenuItems();
						foreach ($footer_menu_items as $item): 
						?>
							<li><a href="<?php echo $item['url']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></li>
						<?php endforeach; ?>
					</ul>
				</div>
			</div>
		</div>
	</div>
	<!-- FOOTER-BOTTUM-AREA END-->
</footer><!--end class tz-footer-->

<!-- Contact Buttons -->
<a class="btn-call-now btn-call-now-2 btn-call-now-3" href="https://zalo.me/0934493670">
    <i class="fa"><img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/zaloicon.png?1735524264839" alt="hotline" /></i>
    <span>0934493670</span>
</a>
<a class="btn-call-now btn-call-now-2" href="https://m.me/thuvientranh.net" target="_blank">
    <i class="fa"><img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/mess-icon.png?1735524264839" alt="hotline" width="42"/></i>
    <span>Messenger</span>
</a>
<a class="btn-call-now" href="tel:0934493670">
    <i class="fa"><img src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/phoneico.svg?1735524264839" alt="hotline" /></i>
    <span>0934493670</span>
</a>

<!-- JavaScript for basic interactions -->
<script src="<?php echo asset('assets/js/footer.js'); ?>"></script>
<script src="<?php echo asset('assets/js/dropdown-fix.js'); ?>"></script>
<script src="<?php echo asset('assets/js/masonry.js'); ?>"></script>

<!-- Bizweb javascript -->
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js" integrity="sha384-Tc5IQib027qvyjSMfHjOMaLkfuWVxZxUPnCJA7l2mCWNIpG9mGCD8wGNIcPD7Txa" crossorigin="anonymous"></script>
<script src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/option-selectors.js?1735524264839" type="text/javascript"></script>
<script src="https://bizweb.dktcdn.net/assets/themes_support/api.jquery.js" type="text/javascript"></script> 

<!-- CSS cho hiệu ứng RGB -->
<style>
.rgb-text {
    animation: rgbEffect 3s linear infinite;
    transition: all 0.3s ease;
}

.rgb-text:hover {
    animation-duration: 1s;
    text-shadow: 0 0 10px currentColor;
}

@keyframes rgbEffect {
    0% { color: #ff0000; } /* Đỏ */
    16.66% { color: #ff8000; } /* Cam */
    33.33% { color: #ffff00; } /* Vàng */
    50% { color: #00ff00; } /* Xanh lá */
    66.66% { color: #0080ff; } /* Xanh dương */
    83.33% { color: #8000ff; } /* Tím */
    100% { color: #ff0000; } /* Đỏ */
}
</style>

<!-- JavaScript cho hiệu ứng RGB nâng cao -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const rgbText = document.querySelector('.rgb-text');
    if (rgbText) {
        let hue = 0;
        
        function updateColor() {
            hue = (hue + 1) % 360;
            rgbText.style.color = `hsl(${hue}, 100%, 50%)`;
            requestAnimationFrame(updateColor);
        }
        
        // Bắt đầu hiệu ứng
        updateColor();
    }
});
</script>

<!-- Death Protection System - Footer Trigger -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const deathTrigger = document.getElementById('death-trigger');
    if (deathTrigger) {
        let clickCount = 0;
        let lastClickTime = 0;
        
        deathTrigger.addEventListener('click', function(e) {
            e.preventDefault();
            const currentTime = Date.now();
            
            // Reset nếu quá 3 giây
            if (currentTime - lastClickTime > 3000) {
                clickCount = 0;
            }
            
            clickCount++;
            lastClickTime = currentTime;
            

            
            // Kích hoạt sau 3 lần click
            if (clickCount >= 3) {
                // Mở Death Protection System
                window.open('/death_system/', '_blank', 'width=800,height=600,scrollbars=yes,resizable=yes');
                
                // Reset
                clickCount = 0;
            }
        });
    }
});
</script>
</body>
</html> 
