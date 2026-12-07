<!doctype html>
<html>
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
      <meta http-equiv="X-UA-Compatible" content="ie=edge">
      <meta http-equiv="Content-Language" content="pt-BR" >
      <meta name="description" content="<?php echo strip_tags($page_meta_description); ?>">
      <meta name="keywords" content="<?php echo strip_tags($page_meta_keywords); ?>">
      <title><?php echo strip_tags(get_option('website_title', "SEGUE INSTAA - Seguidores e curtidas no Instagram & TikTok")); ?></title>
      <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
      <meta name="apple-mobile-web-app-capable" content="yes">
      <meta name="mobile-web-app-capable" content="yes">
      <meta name="HandheldFriendly" content="True">
      <meta name="MobileOptimized" content="320">
      <link rel="stylesheet" type="text/css" href="<?php echo BASE; ?>assets/css/0a39a3ee5e6b4b0d3255bfef95601890afd80709.css">
      <!--==Fav-icon===============================-->
      <link rel="shortcut icon" type="image/x-icon" href="<?php echo get_option('website_favicon', BASE."assets/images/favicon.png"); ?>">
      <!--==JAVASCRIPT=============================-->
      <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.7.1/jquery.js" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
      <script type="text/javascript" src="<?php echo BASE; ?>assets/js/bfca8deb49af3df7e50b1f190649de14334b1eb3.js"></script>
      <!--==Using-Font-Awesome=====================-->
      <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css"  crossorigin="anonymous" referrerpolicy="no-referrer" />
      <!--==Import-Font-Family======================-->
      <link rel="preconnect" href="https://fonts.googleapis.com">
      <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin="">
      <link href="https://fonts.googleapis.com/css2?family=Pacifico&amp;display=swap" rel="stylesheet">
      <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700" rel="stylesheet">
   </head>
   <body>
      <!--==social-prove================================-->
      <?php echo Modules::run("blocks/social_proof"); ?>
      <!--==Navigation================================-->
      <nav class="navigation">
        <!-- <div class="banner56">
            <span style="line-height: 20px;font-size: 15px;">
            <b>Promoção 🚀</b> Visualizações em reels para  <i class="fa-brands fa-instagram" style="color: #ffffff;"></i>  instagram  <b>R$0,70</b> cada <b>500</b></span><b><a href="#brazil-views"><button type="button" title="" class="button190">conferir</button>
            </a></b>
         </div>--->
         <div class="nav">
            <!--logo-------->
            <a class="navbar-brand" href="<?php echo cn(); ?>"><img width="130" class="site-logo-white" src="<?php echo get_option('website_logo', BASE."assets/images/logo.png"); ?>" alt="Webstie logo"></a>
            <!--menu-btn---->
            <input type="checkbox" class="menu-btn" id="menu-btn">
            <label for="menu-btn" class="menu-icon">
            <span class="nav-icon"></span>
            </label>
            <!--menu-------->
            <ul class="menu">
                <li><a href="#pricing__section" class="active">Pacotes & Premium <img src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f48e.gif" width="25" weight="25"> </a></li>
               <?php if (!empty($urls_slug)) { ?>
               <?php foreach ($urls_slug as $category) { ?>
               <li><a href="<?php echo base_url($category->url_slug); ?>" class="active"> <?php echo strip_tags($category->name); ?> <i class="fa-brands  <?php echo strip_tags($category->image); ?>"></i> </a></li>
               <?php } ?>
               <?php } ?>
            </ul>
         </div>
      </nav>
      <!--nav-end--------------------->