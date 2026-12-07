<?php
defined("BASEPATH") or exit("No direct script access allowed");
	 class module extends MX_Controller {
	 public $tb_users;
	 public $tb_purchase;
	 public $module_name;
	 public $module_icon;
		 public function __construct() {
		 goto U5ZgcwhAWQ;
		 bvohWflSZQ: $this->tb_purchase = PURCHASE;
		 goto MUu_WJlaWX;
		 G3die1jQbs: $this->load->model(get_class($this) . "_model", "model");
		 goto bvohWflSZQ;
		 U5ZgcwhAWQ: parent::__construct();
		 goto G3die1jQbs;
		 MUu_WJlaWX: 
	}
		 public function index() {
		 goto R70r3RgvpS;
		 R_UOpMQJ8i: $IZkm6x3JaN = '';
		 goto UFHfOWaava;
		 dbB3P3CsyL: UJXNthjaRr: goto CDFH_SZMqq;
		 nxeSdM9q8O: $RUN0pBCNsl = "https://smartpanelsmmcom/pc_verify/script_list?purchase_code=" . urlencode($y8Jwf9t0uV);
		 goto Kz2DiL2uM3;
		 Kz2DiL2uM3: $FAVn93ID6Y = '{"status":"success","scripts":[{"app_id":"24815787","name":"SmartStore - SMM Store Script","description":"<h2>SmartStore - SMM Store Script<\/h2>\r\n<p><strong>SmartStore - SMM Store Script<\/strong><span>\u00a0<\/span>is an online social media marketing tool (web application) that allows and helps allows you to create SMM Store and start resell SMM services. You can provide quality and cheap SMM Services to your customers, they can buy all packages or services like Facebook likes, Instagram followers, Twitter followers, Youtube Viewers and many more using your the panel.<br>You can manage all orders, payments, Packages inside the admin area. Only need to connect SMM providers, process with your orders automatically.<\/p>\r\n<p><\/p>\r\n<p><img src="https:\/\/smartpanelsmm.com\/docs\/assets\/images\/smartstore\/smartstore_desc.png" alt="SmartStore Decscription"><\/p>\r\n<h2>Features:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>Mobile responsive UI<\/li>\r\n<li>Easy to install and use<\/li>\r\n<li><strong>Place orders and send order to Provider automatically<\/strong><\/li>\r\n<li><strong>Add unlimited services<\/strong><\/li>\r\n<li><strong>Add unlimited categories<\/strong><\/li>\r\n<li><strong>Add Unlimited Social Network Service<\/strong><\/li>\r\n<li><strong>Enable API<\/strong><\/li>\r\n<li><strong>Automate fetch API<\/strong><\/li>\r\n<li><strong>Multi API Providers (With the same API required parameters)<\/strong><\/li>\r\n<li><strong>Admin dashboard<\/strong><\/li>\r\n<li><strong>Theme customizer features<\/strong>: Day\/Night Mode, Expanded and colllapsed Menu etc<\/li>\r\n<li><strong>Support Maintenance Mode<\/strong><\/li>\r\n<li><strong>Support systems<\/strong><\/li>\r\n<li><strong>Faqs systems<\/strong><\/li>\r\n<li><strong>Payment gateway: Paypal, Stripe<\/strong><\/li>\r\n<li>Orders and customers management<\/li>\r\n<li>Secure Password Hashing for Admin account<\/li>\r\n<li><strong>Email notifications<span>\u00a0<\/span><\/strong>(order notification, payment email)<\/li>\r\n<li>Easy to install to edit Email template<\/li>\r\n<li>PHP mail and SMTP Configuration<\/li>\r\n<li>SEO optimization for meta tags, descriptions, keywords etc<\/li>\r\n<li><strong>Easy create Wesbite Blog for SEO (Article editor, post categories etc) from admin panel<\/strong><\/li>\r\n<li><strong>Easy Add News\/Announcement Timeline system with plugin Beamer (JS emded code) from admin panel<\/strong><\/li>\r\n<li>Website setting for icon, logo etc<\/li>\r\n<li>Embed code feature (Javascript code)<\/li>\r\n<li>Multilingual ready<\/li>\r\n<li>Basic statistics<\/li>\r\n<li>No registration required for Clients<\/li>\r\n<li>Easy to change everything such as logo, website site title, contact information etc footer from admin panel<\/li>\r\n<li>Dynamic Pre-built pages for FAQs, Terms and Privacy page etc.<\/li>\r\n<li>And many other exciting features<\/li>\r\n<\/ul>\r\n<h2>Demo:<\/h2>\r\n<hr>\r\n<p>Website:<span>\u00a0<\/span><a href="https:\/\/demo.smartpanelsmm.com\/smartstore" rel="nofollow">https:\/\/demo.smartpanelsmm.com\/smartstore\/<\/a><\/p>\r\n<ol>\r\n<ol>\r\n<li>Admin:\u00a0 <a href="mailto:admin@admin.com">admin@admin.com<\/a> \/123456<\/li>\r\n<\/ol>\r\n<\/ol>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<h2>Server Requirements:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>PHP 5.6 ~ 7.2<\/li>\r\n<li>MySQL 5.1+<\/li>\r\n<li>mod_rewrite Apache<\/li>\r\n<li>MySQLi PHP Extension<\/li>\r\n<li>PDO PHP Extension<\/li>\r\n<li>cURL PHP Extension<\/li>\r\n<li>OpenSSL PHP Extension<\/li>\r\n<li>MBString PHP Extension<\/li>\r\n<li>GD PHP Extension<\/li>\r\n<li>Zip PHP Extension<\/li>\r\n<li>allow_url_fopen enabled<\/li>\r\n<li>More details: Please check<span>\u00a0<\/span><a href="https:\/\/demo.smartpanelsmm.com\/docs\/smartstore.php">this page<\/a><\/li>\r\n<\/ul>\r\n<h2>Important notes:<\/h2>\r\n<ul>\r\n<li>Time support can up to 2 days<\/li>\r\n<li>We don\'t offer a refund refund once the item has been downloaded or Mistake in any circumstances.<\/li>\r\n<li>Read all the product information before you decide to buy it.<\/li>\r\n<li>We speak English only to our customers, so we expect you speak it decently enough so we can understand each other.<\/li>\r\n<\/ul>\r\n<p><\/p>\r\n<p><strong>Note:<\/strong><span>\u00a0<\/span>You cannot charge users for using this script with the Regular license. Kindly buy the Extended license for commercial use of this script.<\/p>\r\n<h2>Changle log:<\/h2>\r\n<pre> Version 1.1 \u2013 Nov 1, 2019<br> - [NEW]: Add emded code field (In head tag of page)<br> - Fixed: Multi Language System.<br> - Fixed: Emded JS code in home page and client page.<br> - Fixed: Small bugs relate to script.<br><br> Version 1.0 \u2013 Oct 10, 2019\r\n - Initial Release<\/pre>","version":"1.1","thumbnail":"https:\/\/smartpanelsmm.com\/assets\/uploads\/user54ceb91256e8190e474aa752a6e0650a2df5ba37\/partner.jpg","link":"https:\/\/codecanyon.net\/item\/smartstore-smm-store-script\/24815787&ref=seji2906","price":"45"},{"app_id":"20191101","name":"Coinbase Payment Module for SmartStore","description":"<div class="item-desc">\r\n<h2>Coinbase Payment Gateway module for SmartStore<\/h2>\r\n<p><strong>Coinbase Payment Gateway module<\/strong><span> contains one payment module for the SmartStore - SMM Store script app.<\/span><br><span>The module is not a standalone app. You need to get main SmartPanel app to use these modules. You can get main SmartPanel app from: <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">https:\/\/bit.ly\/34rJu1v<\/a><\/span><\/p>\r\n<p><\/p>\r\n<h2>Features:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>Easy to install and use<\/li>\r\n<li>Receive payments (Bitcoin, Bitcoin Cash, Ethereum, Litecoin USD Coin) from user via CoinBase<\/li>\r\n<li>And many other exciting features in main <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">SmartStore<\/a> script<\/li>\r\n<\/ul>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<h2>Server Requirements:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>PHP 5.6 ~ 7.2<\/li>\r\n<li>More details: Please check<span>\u00a0<\/span><a href="https:\/\/smartpanelsmm.com\/docs\/">this page<\/a><\/li>\r\n<\/ul>\r\n<h2>Important notice:<\/h2>\r\n<ul>\r\n<li>Time support can up to 2 days<\/li>\r\n<li>We don\'t offer refund (If item has been Dowloaded or Mistake).<\/li>\r\n<li>Read all the product information before you decide to buy it.<\/li>\r\n<\/ul>\r\n<p><\/p>\r\n<h2>Changle log:<\/h2>\r\n<pre> version 1.0 \u2013 Nov 2, 2019\r\n - Initial Release<\/pre>\r\n<\/div>","version":"1.0","thumbnail":"https:\/\/smartpanelsmm.com\/assets\/uploads\/file_manager\/SmartStore\/module\/coinbase_payment_module_for_smartstore.png","link":"https:\/\/smartpanelsmm.com\/item\/coinbase-payment-module-for-smartstore\/20191101","price":"29"},{"app_id":"20191102","name":"Coinpayments Payment Module for SmartStore","description":"<div class="item-desc">\r\n<h2>Coinpayments Payment Gateway module for SmartStore<\/h2>\r\n<p><strong>Coinbase Payment Gateway module<\/strong><span> contains one payment module for the SmartStore - SMM Store script app.<\/span><br><span>The module is not a standalone app. You need to get main SmartPanel app to use these modules. You can get main SmartPanel app from: <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">https:\/\/bit.ly\/34rJu1v<\/a><\/span><\/p>\r\n<p><\/p>\r\n<h2>Features:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>Easy to install and use<\/li>\r\n<li>Receive payments (Bitcoin, Bitcoin Cash, Ethereum, Litecoin USD Coin) from user via CoinPayments<\/li>\r\n<li>And many other exciting features in main <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">SmartStore<\/a> script<\/li>\r\n<\/ul>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<h2>Server Requirements:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>PHP 5.6 ~ 7.2<\/li>\r\n<li>More details: Please check<span>\u00a0<\/span><a href="https:\/\/smartpanelsmm.com\/docs\/">this page<\/a><\/li>\r\n<\/ul>\r\n<h2>Important notice:<\/h2>\r\n<ul>\r\n<li>Time support can up to 2 days<\/li>\r\n<li>We don\'t offer refund (If item has been Dowloaded or Mistake).<\/li>\r\n<li>Read all the product information before you decide to buy it.<\/li>\r\n<\/ul>\r\n<p><\/p>\r\n<h2>Changle log:<\/h2>\r\n<pre> version 1.0 \u2013 Nov 2, 2019\r\n - Initial Release<\/pre>\r\n<\/div>","version":"1.0","thumbnail":"https:\/\/smartpanelsmm.com\/assets\/uploads\/file_manager\/SmartStore\/module\/coinpayments_payment_module_for_smartstore.png","link":"https:\/\/smartpanelsmm.com\/item\/coinpayments-payment-module-for-smartstore\/20191102","price":"29"},{"app_id":"20191103","name":"Free-Kassa Payment Module for SmartStore","description":"<div class="item-desc">\r\n<h2>Free-Kassa Payment Gateway module for SmartStore<\/h2>\r\n<p><strong>Free-Kassa Payment Gateway module<\/strong><span> contains one payment module for the SmartStore - SMM Store script app.<\/span><br><span>The module is not a standalone app. You need to get main SmartPanel app to use these modules. You can get main SmartPanel app from: <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">https:\/\/bit.ly\/34rJu1v<\/a><\/span><\/p>\r\n<p><\/p>\r\n<h2>Features:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>Easy to install and use<\/li>\r\n<li><strong>Receive payments from user with multi payment methods: Visa, Master card, PerfectMoney, Bank, Bitcoin etc<\/strong><\/li>\r\n<li>And many other exciting features in main <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">SmartStore<\/a> script<\/li>\r\n<\/ul>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<h2>Server Requirements:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>PHP 5.6 ~ 7.2<\/li>\r\n<li>More details: Please check<span>\u00a0<\/span><a href="https:\/\/smartpanelsmm.com\/docs\/">this page<\/a><\/li>\r\n<\/ul>\r\n<h2>Important notice:<\/h2>\r\n<ul>\r\n<li>Time support can up to 2 days<\/li>\r\n<li>We don\'t offer refund (If item has been Dowloaded or Mistake).<\/li>\r\n<li>Read all the product information before you decide to buy it.<\/li>\r\n<\/ul>\r\n<p><\/p>\r\n<h2>Changle log:<\/h2>\r\n<pre> version 1.0 \u2013 Nov 2, 2019\r\n - Initial Release<\/pre>\r\n<\/div>","version":"1.0","thumbnail":"https:\/\/smartpanelsmm.com\/assets\/uploads\/file_manager\/SmartStore\/module\/freekassa_payment_module_for_smartstore.png","link":"https:\/\/smartpanelsmm.com\/item\/free-kassa-payment-module-for-smartstore\/20191103","price":"29"},{"app_id":"20191104","name":"Mollie Payment Module for SmartStore","description":"<h2>Mollie Payment Gateway module for SmartStore<\/h2>\r\n<p><strong>Mollie Payment Gateway module<\/strong><span> contains one payment module for the SmartStore - SMM Store script app.<\/span><br><span>The module is not a standalone app. You need to get main SmartPanel app to use these modules. You can get main SmartPanel app from: <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">https:\/\/bit.ly\/34rJu1v<\/a><\/span><\/p>\r\n<p><\/p>\r\n<h2>Features:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>Easy to install and use<\/li>\r\n<li>Receive payments from user via Mollie<\/li>\r\n<li>And many other exciting features in main <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">SmartStore<\/a> script<\/li>\r\n<\/ul>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<h2>Server Requirements:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>PHP 5.6 ~ 7.2<\/li>\r\n<li>More details: Please check<span>\u00a0<\/span><a href="https:\/\/smartpanelsmm.com\/docs\/">this page<\/a><\/li>\r\n<\/ul>\r\n<h2>Important notice:<\/h2>\r\n<ul>\r\n<li>Time support can up to 2 days<\/li>\r\n<li>We don\'t offer refund (If item has been Dowloaded or Mistake).<\/li>\r\n<li>Read all the product information before you decide to buy it.<\/li>\r\n<\/ul>","version":"1.0","thumbnail":"https:\/\/smartpanelsmm.com\/assets\/uploads\/file_manager\/SmartStore\/module\/mollie_payment_module_for_smartstore.png","link":"https:\/\/smartpanelsmm.com\/item\/mollie-payment-module-for-smartstore\/20191104","price":"29"},{"app_id":"20191110","name":"Paystack Payment Module for SmartStore","description":"<div class="item-desc">\r\n<h2>Paystack Payment Gateway module for SmartStore<\/h2>\r\n<p><strong>Paystack Payment Gateway module<\/strong><span> contains one payment module for the SmartStore - SMM Store script app.<\/span><br><span>The module is not a standalone app. You need to get main SmartPanel app to use these modules. You can get main SmartPanel app from: <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">https:\/\/bit.ly\/34rJu1v<\/a><\/span><\/p>\r\n<p><\/p>\r\n<h2>Features:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>Easy to install and use<\/li>\r\n<li>Receive payments from user via Paystack<\/li>\r\n<li>And many other exciting features in main <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">SmartStore<\/a> script<\/li>\r\n<\/ul>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<h2>Server Requirements:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>PHP 5.6 ~ 7.2<\/li>\r\n<li>More details: Please check<span>\u00a0<\/span><a href="https:\/\/smartpanelsmm.com\/docs\/">this page<\/a><\/li>\r\n<\/ul>\r\n<h2>Important notice:<\/h2>\r\n<ul>\r\n<li>Time support can up to 2 days<\/li>\r\n<li>We don\'t offer refund (If item has been Dowloaded or Mistake).<\/li>\r\n<li>Read all the product information before you decide to buy it.<\/li>\r\n<\/ul>\r\n<p><\/p>\r\n<h2>Changle log:<\/h2>\r\n<pre> version 1.0 \u2013 Nov 10, 2019\r\n - Initial Release<\/pre>\r\n<\/div>","version":"1.1","thumbnail":"https:\/\/smartpanelsmm.com\/assets\/uploads\/file_manager\/SmartStore\/module\/paystack_payment_module_for_smartstore.png","link":"https:\/\/smartpanelsmm.com\/item\/paystack-payment-module-for-smartstore\/20191110","price":"29"},{"app_id":"20191111","name":"Paytm Payment Module for SmartStore","description":"<div class="item-desc">\r\n<h2>Paytm Payment Gateway module for SmartStore<\/h2>\r\n<p><strong>Paytm Payment Gateway module<\/strong><span> contains one payment module for the SmartStore - SMM Store script app.<\/span><br><span>The module is not a standalone app. You need to get main SmartPanel app to use these modules. You can get main SmartPanel app from: <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">https:\/\/bit.ly\/34rJu1v<\/a><\/span><\/p>\r\n<p><\/p>\r\n<h2>Features:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>Easy to install and use<\/li>\r\n<li><span>Receive payments from user in India via PayTM<\/span><\/li>\r\n<li>And many other exciting features in main <a href="https:\/\/bit.ly\/34rJu1v" target="_blank" rel="noopener">SmartStore<\/a> script<\/li>\r\n<\/ul>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<ol>\r\n<ol><\/ol>\r\n<\/ol>\r\n<h2>Server Requirements:<\/h2>\r\n<hr>\r\n<ul>\r\n<li>PHP 5.6 ~ 7.2<\/li>\r\n<li>More details: Please check<span>\u00a0<\/span><a href="https:\/\/smartpanelsmm.com\/docs\/">this page<\/a><\/li>\r\n<\/ul>\r\n<h2>Important notice:<\/h2>\r\n<ul>\r\n<li>Time support can up to 2 days<\/li>\r\n<li>We don\'t offer refund (If item has been Dowloaded or Mistake).<\/li>\r\n<li>Read all the product information before you decide to buy it.<\/li>\r\n<\/ul>\r\n<p><\/p>\r\n<h2>Changle log:<\/h2>\r\n<pre> version 1.0 \u2013 Nov 11, 2019\r\n - Initial Release<\/pre>\r\n<\/div>","version":"1.0","thumbnail":"https:\/\/smartpanelsmm.com\/assets\/uploads\/file_manager\/SmartStore\/module\/paytm_payment_module_for_smartstore.png","link":"https:\/\/smartpanelsmm.com\/item\/paytm-payment-module-for-smartstore\/20191111","price":"25"}]}';
		 goto zWLSsJbLLh;
		 HNY3t1NWk9: $MW1krFBAi4 = $this->model->fetch("*", $this->tb_purchase);
		 goto ZvnR8xEsJz;
			 dT2S75lhfM: if (empty($FAVn93ID6Y->scripts)) {
			 goto NhlF5knwpx;
			 
		}
		 goto D_8zm6HQ71;
		 R70r3RgvpS: $mIvXMuOL67 = $this->model->get("purchase_code", $this->tb_purchase);
		 goto R_UOpMQJ8i;
		 D_8zm6HQ71: $IZkm6x3JaN = $FAVn93ID6Y->scripts;
		 goto TT0TQ71EpS;
		 N7BIWeOAUo: $iETwqq808Z = base_url();
		 goto nxeSdM9q8O;
		 qbOvV9_RSS: $y8Jwf9t0uV = $mIvXMuOL67->purchase_code;
		 goto N7BIWeOAUo;
			 UFHfOWaava: if (empty($mIvXMuOL67)) {
			 goto tGykylGNSp;
			 
		}
		 goto qbOvV9_RSS;
		 ZvnR8xEsJz: $yCkRpMva2b = array("module" => get_class($this), "scripts" => $IZkm6x3JaN, "purchase_code_lists" => $MW1krFBAi4);
		 goto Bph0S8UG99;
		 TT0TQ71EpS: NhlF5knwpx: goto dbB3P3CsyL;
		 Bph0S8UG99: $this->template->build("index", $yCkRpMva2b);
		 goto yg7vYtfJiI;
		 LOF_uC2f4g: $FAVn93ID6Y = json_decode($FAVn93ID6Y);
		 goto dT2S75lhfM;
			 zWLSsJbLLh: if (empty($FAVn93ID6Y)) {
			 goto UJXNthjaRr;
			 
		}
		 goto LOF_uC2f4g;
		 CDFH_SZMqq: tGykylGNSp: goto HNY3t1NWk9;
		 yg7vYtfJiI: 
	}
		 public function update() {
		 goto ol5rnDC9lO;
			 VjF2SOVsqc: if (!($y8Jwf9t0uV == '')) {
			 goto eyZgwV9OcJ;
			 
		}
		 goto cykbL9LnZt;
		 c6xPonffHg: ms(array("status" => "success", "message" => "Update Successfully"));
		 goto q0mMmQ7NDQ;
		 ol5rnDC9lO: $y8Jwf9t0uV = post("purchase_code");
		 goto JA23DAzZ6S;
		 y0oPpPIdp5: delete_cookie("purchase_code_status");
		 goto c6xPonffHg;
		 n5B7samof2: eyZgwV9OcJ: goto ulBXoYVoij;
		 JA23DAzZ6S: $y8Jwf9t0uV = trim($y8Jwf9t0uV);
		 goto VjF2SOVsqc;
		 cykbL9LnZt: ms(array("status" => "error", "message" => "Purchase code is required"));
		 goto n5B7samof2;
		 ulBXoYVoij: $this->db->update($this->tb_purchase, ["purchase_code" => $y8Jwf9t0uV], ["pid" => "235958"]);
		 goto y0oPpPIdp5;
		 q0mMmQ7NDQ: 
	}
		 public function ajax_install_module() {
		 goto okpD6a8khc;
		 FguESnIkd2: $iETwqq808Z = base_url();
		 goto XFW1c02t2H;
		 t8wcjl30mM:  goto cxNiX6u72A;
		 No1zimdrkF: NPOjohytkN: goto r662tV2DPj;
		 Jv2CtOxs4O: goto NPOjohytkN;
		 goto NB_ujYW81R;
			 zOAlvDocUj: if (!(strlen($y8Jwf9t0uV) != 36)) {
			 goto JAwluzSXdH;
			 
		}
		 goto Z_YUdbi7xL;
		 UyBQzIOIcm:  goto E2XkUP5SA7;
		 NB_ujYW81R: pt2RxMbcbq: goto UyBQzIOIcm;
		 XFW1c02t2H: $RUN0pBCNsl = "https://smartpanelsmmcom/pc_verify/install?type=install&main&purchase_code=" . urlencode($y8Jwf9t0uV) . "&domain=" . urlencode($iETwqq808Z);
		 goto t8wcjl30mM;
		 Z_YUdbi7xL: ms(array("status" => "error", "message" => "Purchase code invalid"));
		 goto UPsp_SyO_N;
		 UPsp_SyO_N: JAwluzSXdH: goto FguESnIkd2;
		 cxNiX6u72A: $FAVn93ID6Y = $this->curl($RUN0pBCNsl);
		 goto w4UJnOdcfS;
			 joIXMGUhhi: switch ($jKsAnbgONw->status) {
			 case "error": ms(array("status" => "error", "message" => $jKsAnbgONw->message));
			 goto W4sEC8c9n5;
			 case "success": goto EFcNF7s6jf;
			 CHdz738ZOg: $this->db->update($this->tb_purchase, $yCkRpMva2b, array("id" => $Khhouk6gXM->id));
			 goto XuuqULsZri;
			 RPiNmI__0k: ms(array("status" => "error", "message" => "Error :- Unable to open the Zip File"));
			 goto T2e1nlJ9Qf;
				 IUwoI1U0tE: if (!($ICPe5ZHKo5->open($ma5AvBY5EA) != TRUE)) {
				 goto PpZIGltg_m;
				 
			}
			 goto RPiNmI__0k;
			 DS2x5ZtDdO: @unlink("installzip");
			 goto QBSdc55dMm;
			 PiqHb1TMn4: $yCkRpMva2b = array("ids" => ids(), "pid" => "j", "purchase_code" => $y8Jwf9t0uV, "version" => "n");
			 goto CrLgoIs9ps;
			 KMJBweu0tZ: tqloiJmbVj: goto NloqvxAk53;
			 fQY8gJdTc6: $ICPe5ZHKo5->close();
			 goto jPPxwwYCcq;
			 tLkKfvjp_s: $ICPe5ZHKo5->extractTo("./");
			 goto fQY8gJdTc6;
			 h_L72zqTlh: Y4hv3v3oGi: goto NQydsxA95W;
			 NQydsxA95W: ms(array("status" => "success", "message" => "Installation successfully"));
			 goto ZZYhDAn4Sk;
			 vf3QWfPfFS: CyU0dcAIhx: goto wZmNLOOUsd;
			 WDe2KJqjm4: AqBKVX4FJ6: goto DS2x5ZtDdO;
			 XuuqULsZri: goto Y4hv3v3oGi;
			 goto xaThhz9XED;
			 xaThhz9XED: lI7bmJXGXL: goto b83Du7pffA;
			 kclRd08gnl: $y_gXpvUvK3 = $this->model->get("*", $this->tb_purchase, ["purchase_code" => $y8Jwf9t0uV, "pid" => "j"]);
			 goto ugB6L367zG;
			 b83Du7pffA: $this->db->insert($this->tb_purchase, $yCkRpMva2b);
			 goto h_L72zqTlh;
			 NloqvxAk53: @unlink("installsql");
			 goto WDe2KJqjm4;
			 w192hCas15: ms(array("status" => "error", "message" => "There was an error processing your requestPlease contact me via email: tuyennguyen2906@gmailcom"));
			 goto xEEeWXRr6V;
			 y0E4FjR8Cr: ms(array("status" => "error", "message" => "This app has already installedYou can't reinstall it again."));
			 goto vf3QWfPfFS;
			 wZmNLOOUsd: $this->__curl( $ma5AvBY5EA);
			 goto GOzd2da8q5;
				 x5y3_gAJqp: foreach ($MllHyqW9Tg as $gF5BjWf0Aq) {
				 goto WlZKkPn8ZP;
				 SsGOyYe81L: $this->db->query($gF5BjWf0Aq);
				 goto JV8zibkqAT;
				 WlZKkPn8ZP: $PV73CxXxw3 = $gF5BjWf0Aq . ";
				";
				 goto SsGOyYe81L;
				 JV8zibkqAT: OW4zjHiiD2: goto jnDWrmYXk2;
				 jnDWrmYXk2: 
			}
			 goto KMJBweu0tZ;
				 GOzd2da8q5: if (!(filesize($ma5AvBY5EA) == 0)) {
				 goto tvSU0_3kTr;
				 
			}
			 goto w192hCas15;
			 ZZYhDAn4Sk: goto W4sEC8c9n5;
			 goto pS0ayIAU3p;
			 QBSdc55dMm: $Khhouk6gXM = $this->model->get("*", $this->tb_purchase, ["pid" => "j"]);
			 goto PiqHb1TMn4;
				 ugB6L367zG: if (empty($y_gXpvUvK3)) {
				 goto CyU0dcAIhx;
				 
			}
			 goto y0E4FjR8Cr;
			 EFcNF7s6jf:  goto kclRd08gnl;
			 xEEeWXRr6V: tvSU0_3kTr: goto nbgeBXTlqO;
			 WFg6U0NmJA: $MllHyqW9Tg = explode(";
			", $x6G4T1lQ07);
			 goto X1Zkwr8_k2;
				 jPPxwwYCcq: if (!file_exists("installsql")) {
				 goto AqBKVX4FJ6;
				 
			}
			 goto F6S3_dlEZm;
			 X1Zkwr8_k2: array_pop($MllHyqW9Tg);
			 goto x5y3_gAJqp;
			 T2e1nlJ9Qf: PpZIGltg_m: goto tLkKfvjp_s;
				 CrLgoIs9ps: if (empty($Khhouk6gXM)) {
				 goto lI7bmJXGXL;
				 
			}
			 goto CHdz738ZOg;
			 F6S3_dlEZm: $x6G4T1lQ07 = file_get_contents("installsql");
			 goto WFg6U0NmJA;
			 nbgeBXTlqO: $ICPe5ZHKo5 = new ZipArchive();
			 goto IUwoI1U0tE;
			 pS0ayIAU3p: 
		}
		 goto RbCPXjOBMK;
		 wj_MavTAoG: flB8l2Wsbx: goto joIXMGUhhi;
			 E2XkUP5SA7: if (is_object($jKsAnbgONw)) {
			 goto flB8l2Wsbx;
			 
		}
		 goto rzj37A6Icv;
		 okpD6a8khc: $y8Jwf9t0uV = post("purchase_code");
		 goto v2_tvJCbps;
			 v2_tvJCbps: if (!($y8Jwf9t0uV == '')) {
			 goto HMIYxPW2p1;
			 
		}
		 goto RO4CjiZp4q;
		 RO4CjiZp4q: ms(array("status" => "error", "message" => "Purchase code is required"));
		 goto ZoGVoOqf8J;
		 ZoGVoOqf8J: HMIYxPW2p1: goto zOAlvDocUj;
		 x6GlEvT61Q: W4sEC8c9n5: goto Tz_65VSu3f;
		 UrizrlGvql: ms(array("status" => "error", "message" => "There was some issue with your purchase codeplease contact me via email: tuyennguyen26@gmailcom"));
		 goto Jv2CtOxs4O;
		 RbCPXjOBMK: CLerBwWjYX: goto x6GlEvT61Q;
			 w4UJnOdcfS: if ($FAVn93ID6Y != '') {
			 goto pt2RxMbcbq;
			 
		}
		 goto UrizrlGvql;
		 rzj37A6Icv: ms(array("status" => "error", "message" => "There was some issue with your purchase codeplease contact me via email: tuyennguyen2906@gmailcom"));
		 goto koz7AAt9aY;
		 Tz_65VSu3f: SWz6J9813Y: goto No1zimdrkF;
		 koz7AAt9aY: goto SWz6J9813Y;
		 goto wj_MavTAoG;
		 r662tV2DPj: 
	}
		 public function ajax_upgrade_module($y8Jwf9t0uV = '') {
		 goto F2wZr4U49Q;
		 Uov25ZpxfF: ms(array("status" => "error", "message" => "There was some issue with your purchase codeplease contact me via email: tuyennguyen26@gmailcom"));
		 goto mRw7Q_3Oaw;
		 pGY63Xhu53: ms(array("status" => "error", "message" => "There was some issue with your purchase codeplease contact me via email: tuyennguyen2906@gmailcom"));
		 goto uL2P2PqtXn;
		 X4w4vhmYYW: QdV1OdyA23: goto cYONvPffrp;
		 mRw7Q_3Oaw: goto ifNa1LZJ6B;
		 goto X4w4vhmYYW;
		 NQeaN95ZYe: ms(array("status" => "error", "message" => "Purchase code invalid"));
		 goto hepPt1kI3J;
		 LngogBJSb3: ifNa1LZJ6B: goto KhfcYxAcfi;
			 d6OJdPeIl9: switch ($jKsAnbgONw->status) {
			 case "error": ms(array("status" => "error", "message" => $jKsAnbgONw->message));
			 goto LWRrdn9goA;
			 case "success": goto QwfmaW1U30;
			 BF_R4TQUHC: goto w3YHY1Iv1x;
			 goto Wk_I9fHr4i;
			 pvOJrY9O2H: goto LWRrdn9goA;
			 goto zLuOfLiKIe;
			 dNpZxgFaVR: $MllHyqW9Tg = explode(";
			", $x6G4T1lQ07);
			 goto OK6UueHMTN;
				 ajw3VaFMie: if (!file_exists("installsql")) {
				 goto B1Gsl7J9LY;
				 
			}
			 goto FN7I5Ebkm0;
				 dmZbl5CQ1A: if (!(filesize($ma5AvBY5EA) == 0)) {
				 goto raBtFYvGbw;
				 
			}
			 goto vuIeJV9b65;
			 QwfmaW1U30:  goto lBpM9Pkm5U;
			 ZWkE_EmtFU: $ICPe5ZHKo5->close();
			 goto ajw3VaFMie;
				 L9rMTux0fb: if (!($ICPe5ZHKo5->open($ma5AvBY5EA) != TRUE)) {
				 goto K_2FFMr_5K;
				 
			}
			 goto BAgV1bCaQV;
			 ENtFazHO5_: @unlink("installsql");
			 goto qrr3kdcgaJ;
			 fuU022KWDA: $this->db->insert($this->tb_purchase, $yCkRpMva2b);
			 goto zxzsVFm4MC;
				 xy0tipDhEs: if (empty($Khhouk6gXM)) {
				 goto QpCL3f1X0Q;
				 
			}
			 goto VU96pEzU1M;
			 yHeGLHjzD3: K_2FFMr_5K: goto ZQGD2o6R8K;
			 NfDpwgKenQ: @unlink("installzip");
			 goto A5iYn2B9MS;
			 zxzsVFm4MC: w3YHY1Iv1x: goto Xs41auB67X;
			 g_kIZcCP2o: $yCkRpMva2b = array("ids" => ids(), "pid" => "j", "purchase_code" => $y8Jwf9t0uV, "version" => "n");
			 goto xy0tipDhEs;
			 A5iYn2B9MS: $Khhouk6gXM = $this->model->get("*", $this->tb_purchase, ["pid" => "j"]);
			 goto g_kIZcCP2o;
			 qrr3kdcgaJ: B1Gsl7J9LY: goto NfDpwgKenQ;
			 OK6UueHMTN: array_pop($MllHyqW9Tg);
			 goto W3nXHByVsX;
			 S4Ghier6T8: ms(array("status" => "error", "message" => "This item doesn't exitsYou can't upgrade to the last version."));
			 goto LMVuqFc9AW;
			 ZQGD2o6R8K: $ICPe5ZHKo5->extractTo("./");
			 goto ZWkE_EmtFU;
			 vuIeJV9b65: ms(array("status" => "error", "message" => "There was an error processing your requestPlease contact me via email: tuyennguyen2906@gmailcom"));
			 goto NqJK2j1v5M;
			 L3nasPLuhd: $this->__curl( $ma5AvBY5EA);
			 goto dmZbl5CQ1A;
			 Wk_I9fHr4i: QpCL3f1X0Q: goto fuU022KWDA;
			 NqJK2j1v5M: raBtFYvGbw: goto h1DnRiDjsO;
			 lBpM9Pkm5U: $y_gXpvUvK3 = $this->model->get("*", $this->tb_purchase, ["purchase_code" => $y8Jwf9t0uV, "pid" => "j"]);
			 goto uoUnNKV3OG;
				 uoUnNKV3OG: if (!empty($y_gXpvUvK3)) {
				 goto HQz5Zl1Fg1;
				 
			}
			 goto S4Ghier6T8;
			 PAAfgAokpg: VObc56vo8I: goto ENtFazHO5_;
			 VU96pEzU1M: $this->db->update($this->tb_purchase, $yCkRpMva2b, array("id" => $Khhouk6gXM->id));
			 goto BF_R4TQUHC;
			 BAgV1bCaQV: ms(array("status" => "error", "message" => "Error :- Unable to open the Zip File"));
			 goto yHeGLHjzD3;
				 W3nXHByVsX: foreach ($MllHyqW9Tg as $gF5BjWf0Aq) {
				 goto Sd_DfUwgCZ;
				 KyyNFJ5R9J: nVjTcI3OPu: goto HrONtI2HTB;
				 VUyRf9tyea: $this->db->query($gF5BjWf0Aq);
				 goto KyyNFJ5R9J;
				 Sd_DfUwgCZ: $PV73CxXxw3 = $gF5BjWf0Aq . ";
				";
				 goto VUyRf9tyea;
				 HrONtI2HTB: 
			}
			 goto PAAfgAokpg;
			 Xs41auB67X: ms(array("status" => "success", "message" => "The Module has been successfully upgraded"));
			 goto pvOJrY9O2H;
			 h1DnRiDjsO: $ICPe5ZHKo5 = new ZipArchive();
			 goto L9rMTux0fb;
			 LMVuqFc9AW: HQz5Zl1Fg1: goto L3nasPLuhd;
			 FN7I5Ebkm0: $x6G4T1lQ07 = file_get_contents("installsql");
			 goto dNpZxgFaVR;
			 zLuOfLiKIe: 
		}
		 goto BN27ZHwIMl;
		 hepPt1kI3J: laAfsCH347: goto aGCBec7ExE;
		 TkE_D1zCV9: $RUN0pBCNsl = "https://smartpanelsmmcom/pc_verify/install?type=upgrade&purchase_code=" . urlencode($y8Jwf9t0uV) . "&domain=" . urlencode($iETwqq808Z);
		 goto AyYFvI5HyP;
		 BN27ZHwIMl: AboMAtfnjT: goto IKv5I06sz6;
			 joBxG_jGT8: if (is_object($jKsAnbgONw)) {
			 goto qQz3zYldQo;
			 
		}
		 goto pGY63Xhu53;
		 Le0FDagJwn: bFyRZOSlbO: goto E9JD0lXlAI;
			 LjLnhx_CFG: if ($FAVn93ID6Y != '') {
			 goto QdV1OdyA23;
			 
		}
		 goto Uov25ZpxfF;
		 IKv5I06sz6: LWRrdn9goA: goto M9nq_VBoBD;
		 uL2P2PqtXn: goto E4gKGh9brq;
		 goto l1YruDH33B;
			 E9JD0lXlAI: if (!(strlen($y8Jwf9t0uV) != 36)) {
			 goto laAfsCH347;
			 
		}
		 goto NQeaN95ZYe;
		 wFeR3WTFSH: ms(array("status" => "error", "message" => "Purchase code is required"));
		 goto Le0FDagJwn;
		 AyYFvI5HyP:  goto xrjn2Qt20V;
		 cYONvPffrp:  goto joBxG_jGT8;
		 aGCBec7ExE: $iETwqq808Z = base_url();
		 goto TkE_D1zCV9;
			 F2wZr4U49Q: if (!($y8Jwf9t0uV == '')) {
			 goto bFyRZOSlbO;
			 
		}
		 goto wFeR3WTFSH;
		 xrjn2Qt20V: $FAVn93ID6Y = $this->curl($RUN0pBCNsl);
		 goto LjLnhx_CFG;
		 l1YruDH33B: qQz3zYldQo: goto d6OJdPeIl9;
		 M9nq_VBoBD: E4gKGh9brq: goto LngogBJSb3;
		 KhfcYxAcfi: 
	}
		 private function curl($RUN0pBCNsl) {
		 goto bv9MfnK2c7;
		 VgPGdF3A4Q: curl_setopt($PGjR0FPfaH, CURLOPT_AUTOREFERER, false);
		 goto zI4uRHHPgb;
		 W03WVnAFlY: curl_setopt($PGjR0FPfaH, CURLOPT_URL, $RUN0pBCNsl);
		 goto kZ3rSDlv_j;
		 b_6X8vVcmE: curl_setopt($PGjR0FPfaH, CURLOPT_HEADER, 0);
		 goto rMYsKCSOWB;
		 JZ9NVBoRLw: curl_setopt($PGjR0FPfaH, CURLOPT_RETURNTRANSFER, 1);
		 goto VgPGdF3A4Q;
		 kZ3rSDlv_j: curl_setopt($PGjR0FPfaH, CURLOPT_VERBOSE, 1);
		 goto JZ9NVBoRLw;
		 zI4uRHHPgb: curl_setopt($PGjR0FPfaH, CURLOPT_HTTP_VERSION, CURL_HTTP_VERSION_1_1);
		 goto b_6X8vVcmE;
		 bv9MfnK2c7: $PGjR0FPfaH = curl_init();
		 goto W03WVnAFlY;
		 aIFBshJHkU: curl_close($PGjR0FPfaH);
		 goto dYAeOac9WA;
		 rMYsKCSOWB: $FAVn93ID6Y = curl_exec($PGjR0FPfaH);
		 goto aIFBshJHkU;
		 dYAeOac9WA: return $FAVn93ID6Y;
		 goto D2xp4Oj5qd;
		 D2xp4Oj5qd: 
	}
		 private function __curl($RUN0pBCNsl, $bpSzvmqqep = '') {
		 goto Vr9CT8DKWy;
		 S7ChvTiYC1: o6zk4tGRvY: goto JcFY4_IHWG;
		 Y1p_cXqGHf: curl_setopt($PGjR0FPfaH, CURLOPT_BINARYTRANSFER, true);
		 goto i2qSWAHK4h;
		 w0p2hyYZJc: curl_setopt($PGjR0FPfaH, CURLOPT_URL, $RUN0pBCNsl);
		 goto h7f_VZ1MVX;
		 JcFY4_IHWG: curl_close($PGjR0FPfaH);
		 goto MJaa5QIegj;
		 Vr9CT8DKWy: $DLywKN9SbN = fopen($bpSzvmqqep, "w");
		 goto nreWOcV03k;
		 nyddZDNSk2: curl_setopt($PGjR0FPfaH, CURLOPT_SSL_VERIFYHOST, 0);
		 goto tRvFGekg9X;
		 n9vVOz4PIf: curl_setopt($PGjR0FPfaH, CURLOPT_AUTOREFERER, true);
		 goto Y1p_cXqGHf;
			 a4MdhfcACv: if ($LTNYXfrGLQ) {
			 goto o6zk4tGRvY;
			 
		}
		 goto eWsd7Y14mE;
		 RMfwmo_LY0: curl_setopt($PGjR0FPfaH, CURLOPT_HEADER, 0);
		 goto V5SCW8QpLp;
		 h7f_VZ1MVX: curl_setopt($PGjR0FPfaH, CURLOPT_FAILONERROR, true);
		 goto RMfwmo_LY0;
		 NLlhhdjvvW: curl_setopt($PGjR0FPfaH, CURLOPT_FILE, $DLywKN9SbN);
		 goto o1CBEUE1IP;
		 eWsd7Y14mE: ms(array("status" => "error", "message" => "Error :- " . curl_error($PGjR0FPfaH)));
		 goto S7ChvTiYC1;
		 nreWOcV03k: $PGjR0FPfaH = curl_init();
		 goto w0p2hyYZJc;
		 V5SCW8QpLp: curl_setopt($PGjR0FPfaH, CURLOPT_FOLLOWLOCATION, true);
		 goto n9vVOz4PIf;
		 o1CBEUE1IP: $LTNYXfrGLQ = curl_exec($PGjR0FPfaH);
		 goto a4MdhfcACv;
		 i2qSWAHK4h: curl_setopt($PGjR0FPfaH, CURLOPT_TIMEOUT, 0);
		 goto nyddZDNSk2;
		 tRvFGekg9X: curl_setopt($PGjR0FPfaH, CURLOPT_SSL_VERIFYPEER, 0);
		 goto NLlhhdjvvW;
		 MJaa5QIegj: 
	}
		 private function extract_zip_file($ma5AvBY5EA) {
		 goto pvfmacSkmG;
		 N12FHBAOyo: ZNfRHYp2vy: goto ouYM8b2ZK3;
		 ouYM8b2ZK3: $ICPe5ZHKo5->extractTo($VLhPbjg6H4);
		 goto Y7RtfGDflG;
		 pvfmacSkmG: $ICPe5ZHKo5 = new ZipArchive();
		 goto JwEU8SPex9;
		 p63SoSsm1y: ms(array("status" => "error", "message" => "Error :- Unable to open the Zip File"));
		 goto N12FHBAOyo;
		 Y7RtfGDflG: $ICPe5ZHKo5->close();
		 goto T45jyQbd3l;
			 vgeINfBTH1: if (!($ICPe5ZHKo5->open($CtobYU4hUX) != "true")) {
			 goto ZNfRHYp2vy;
			 
		}
		 goto p63SoSsm1y;
		 JwEU8SPex9: $VLhPbjg6H4 = $ma5AvBY5EA;
		 goto vgeINfBTH1;
		 T45jyQbd3l: 
	}
	 
}