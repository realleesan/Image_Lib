<?php
session_start();
include('includes/config.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = $_POST['contact_name'];
    $email = $_POST['contact_email'];
    $message = $_POST['contact_message'];

    $user_id = null;
    if (isset($_SESSION['user_id'])) {
        $user_id = $_SESSION['user_id'];
    }

    if (!empty($name) && !empty($email) && !empty($message)) {
        try {
            // Prepare and execute using PDO
            $stmt = $pdo->prepare("INSERT INTO contacts (user_id, name, email, message) VALUES (?, ?, ?, ?)");
            
            if ($stmt->execute([$user_id, $name, $email, $message])) {
                $_SESSION['message'] = "Cảm ơn quý khách đã liên hệ với chúng tôi. Chúng tôi sẽ liên hệ lại sớm nhất có thể!";
                $_SESSION['msg_type'] = "success";
            } else {
                $_SESSION['message'] = "Error sending message. Please try again.";
                $_SESSION['msg_type'] = "danger";
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error: " . $e->getMessage();
            $_SESSION['msg_type'] = "danger";
        }
    } else {
        $_SESSION['message'] = "Please fill in all required fields.";
        $_SESSION['msg_type'] = "danger";
    }
     header("Location: contact.php"); // Redirect to avoid form resubmission
     exit();
}

// Set SEO data for contact page
$seo_data = getSEODataExtended('contact');
?>
<?php include('includes/header.php'); ?>

<div class="container">
	<div class="list-cate">
		<ul>
			<?php foreach(getCategories() as $category): ?>
				<li><a href="/danh-muc/<?php echo $category['slug']; ?>"><?php echo $category['name']; ?></a></li>
			<?php endforeach; ?>
		</ul>
	</div>
</div>

<!-- Page Title -->
<div class="collection-page container">
    <h1>Liên hệ</h1>
</div>

<!-- Notification Messages -->
<?php if (isset($_SESSION['message'])): ?>
<div class="container">
    <div class="alert alert-<?php echo $_SESSION['msg_type']; ?> alert-dismissible" role="alert">
        <button type="button" class="close" data-dismiss="alert" aria-label="Close">
            <span aria-hidden="true">&times;</span>
        </button>
        <?php echo $_SESSION['message']; ?>
    </div>
</div>
<?php 
    unset($_SESSION['message']);
    unset($_SESSION['msg_type']);
endif; 
?>

<style>.form-control{border-radius:0px;}</style>
<div class="container">
	<div class="fvc" style="margin-top:60px;">
		<div class="google-map">
			<iframe src="https://maps.google.com/maps?q=V7%20The%20Vesta%2C%20Ph%C3%BA%20L%C6%B0%C6%A1ng%2C%20H%C3%A0%20%C4%90%C3%B4ng%2C%20H%C3%A0%20N%E1%BB%99i&hl=vi&z=16&output=embed" width="1170" height="350" frameborder="0" style="border:0" allowfullscreen></iframe>
		</div>
	</div>
</div>
<div class="container">
	<div class="row">
		<div class="col-md-7">
			<div class="form_blog_comment">
				<form method="post" action="contact.php" id="contact" accept-charset="UTF-8">
                <!-- Replaced original form with simplified version to work with PHP backend -->
                <!-- <input name="FormType" type="hidden" value="contact"/><input name="utf8" type="hidden" value="true"/><input type="hidden" id="Token-99036c33fe6c4ee096dbbde460279108" name="Token" /><script src="https://www.google.com/recaptcha/api.js?render=6Ldtu4IUAAAAAMQzG1gCw3wFlx_GytlZyLrXcsuK"></script><script>grecaptcha.ready(function() {grecaptcha.execute("6Ldtu4IUAAAAAMQzG1gCw3wFlx_GytlZyLrXcsuK", {action: "contact"}).then(function(token) {document.getElementById("Token-99036c33fe6c4ee096dbbde460279108").value = token});});</script> -->
				<h4>Liên hệ với chúng tôi</h4>
				
				
				<div class="form-group">
					<label for="name">Họ và tên <span class="required">*</span></label>
					<input id="name" name="contact_name" type="text" required value="" class="form-control">
				</div>
				<div class="form-group">
					<label>Địa chỉ Email <span class="required">*</span></label>
					<input id="email" name="contact_email" class="form-control" required pattern="[a-z0-9._%+-]+@[a-z0-9.-]+\.[a-z]{2,63}$" type="email" value="">
				</div>
				<div class="form-group">
					<label for="exampleInputEmail1">Viết bình luận <span class="required">*</span></label>
					<textarea id="message" name="contact_message" style="height: 120px;" required class="form-control" rows="7"></textarea>
				</div>
				<div class="form-group">
					<button style="margin: 15px 0px;" type="submit" class="button_height_44">Gửi liên hệ</button>
				</div>
				</form>
			</div>
		</div>
		<div class="col-md-5">
			<h4 class="title_h4"></h4>
			<a class="logo" href="//thuvientranh.net">
				
				<img alt="Thư Viện Tranh" src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/logo_mobile.png?1735524264839" />
				
			</a>
			<p class="name_commpany">Thư Viện Tranh là đội ngũ cung cấp kho tranh đầy đủ nhất về mẫu mã và chất lượng cho thị trường, đáp ứng mọi nhu cầu khách hàng về tranh in. Bao gồm các thể loại như: tranh dán tường, tranh treo tường, backgound, file tranh.... Và in trên mọi chất liệu như vải canvas, vải lụa, decal, bạt...</p>
			<ul class="cnt_contact">
				
				<li>
					<i class="fa fa-map-marker"> </i>V7- The Vesta- P. Phú Lương- TP. Hà Nội
				</li>
				
				<li>
					<i class="fa fa-mobile"> </i><span><a href="tel:0934493670">0934493670</a></span>
				</li>
				<li>
					<i class="fa fa-envelope-o"> </i><span><a href="mailto:thuvientranh.com@gmail.com">thuvientranh.com@gmail.com</a></span>
				</li>
			</ul>
		</div>
	</div>
</div>
<script type="text/javascript" src="https://maps.google.com/maps/api/js"></script>
<script src="https://bizweb.dktcdn.net/100/478/795/themes/902634/assets/jquery.gmap.min.js?1735524264839" type="text/javascript"></script>
<script type="text/javascript">
	(jQuery)(document).ready(function($){  
		if($('#contact_map').length){
			$('#contact_map').gMap({
				zoom: 16,
								   scrollwheel: true,
								   maptype: 'ROADMAP',
								   markers:[
								   {
								   address: 'V7- The Vesta- P. Phú Lương- TP. Hà Nội',
								   html: '_address'
								   }
								   ]
								   });
		}
		/*
		//Contact page notification
		setTimeout(function(){
			if (window.location.href.indexOf("?contact_posted=true") > -1) {
				alert("Gửi email thành công");
			}
		}, 1000);
		*/
	});    
</script>
<style>
	.google-map {width:100%;}
	.google-map .map {width:100%; height:350px; background:#dedede}
</style>
<?php include('includes/footer.php'); ?> 
