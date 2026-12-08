<!doctype html>
<html>
   <head>
      <meta charset="utf-8">
      <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
      <meta http-equiv="X-UA-Compatible" content="ie=edge">
      <meta http-equiv="Content-Language" content="pt-BR" >
      <meta name="description" content="<?php echo strip_tags(!empty($page_meta_description) ? $page_meta_description : get_option('website_desc', "Compre seguidores, curtidas e visualizações no Instagram e TikTok de forma rápida e segura. Aumente seu engajamento facilmente no SEGUE INSTAA e veja resultados imediatos. Teste agora!")); ?>">
      <meta name="keywords" content="<?php echo strip_tags(!empty($page_meta_keywords) ? $page_meta_keywords : get_option('website_keywords', "segue instaa, segueinstaa, comprar seguidores Instagram, comprar seguidores TikTok, conseguir seguidores reais Instagram, seguidores reais TikTok, seguidores Instagram baratos, comprar likes Instagram, aumentar seguidores TikTok, serviços de crescimento Instagram, serviço de crescimento TikTok, marketing Instagram, marketing TikTok, aumentar engajamento Instagram, aumentar engajamento TikTok, aumentar seguidores Instagram, marketing de influenciadores TikTok, seguidores Instagram rápidos, comprar seguidores de mídia social, seguidores orgânicos Instagram, comprar comentários Instagram, likes reais TikTok, crescer seguidores Instagram, pacotes de seguidores TikTok, seguidores seguros Instagram, crescimento de influenciadores Instagram, aumento de seguidores TikTok, marketing digital, social media marketing, engajamento redes sociais, aumento de seguidores, impulsionar redes sociais, compra seguidores tiktok, comprar curtidas tiktok, ganhar visualizações tiktok, seguidores reais tiktok, aumentar engajamento tiktok, compra seguidores instagram, comprar curtidas instagram, ganhar visualizações instagram, seguidores reais instagram, aumentar engajamento instagram")); ?>">
      <title><?php echo strip_tags(get_option('website_title', "SEGUE INSTAA - Seguidores e curtidas no Instagram & TikTok")); ?></title>
      <?php $canonical_url = rtrim(BASE, '/') . strtok($_SERVER['REQUEST_URI'], '?'); ?>
      <link rel="canonical" href="<?php echo $canonical_url; ?>">
      <meta property="og:type" content="website">
      <meta property="og:url" content="<?php echo $canonical_url; ?>">
      <meta property="og:title" content="<?php echo strip_tags(get_option('website_title', "SEGUE INSTAA - Seguidores e curtidas no Instagram & TikTok")); ?>">
      <meta property="og:description" content="<?php echo strip_tags(!empty($page_meta_description) ? $page_meta_description : get_option('website_desc', "Compre seguidores, curtidas e visualizações no Instagram e TikTok de forma rápida e segura. Aumente seu engajamento facilmente no SEGUE INSTAA e veja resultados imediatos. Teste agora!")); ?>">
      <meta property="og:image" content="<?php echo get_option('website_logo', BASE."assets/images/logo.png"); ?>">
      <meta name="google-site-verification" content="YCy6M_L03A3-rT8O63E0blqkR-rfkAIwQsBXbqtMFWA">
      <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
      <meta name="apple-mobile-web-app-capable" content="yes">
      <meta name="mobile-web-app-capable" content="yes">
      <meta name="HandheldFriendly" content="True">
      <meta name="MobileOptimized" content="320">
      <link rel="stylesheet" type="text/css" href="<?php echo BASE; ?>assets/css/0a39a3ee5e6b4b0d3255bfef95601890afd80709.css">
      <link rel="stylesheet" type="text/css" href="<?php echo BASE; ?>assets/css/segueinstaa-turbogram.css?v=<?php echo @filemtime(FCPATH.'assets/css/segueinstaa-turbogram.css'); ?>">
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
      <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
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
            <a class="navbar-brand" href="<?php echo cn(); ?>"><img width="180" class="site-logo-white" src="<?php echo get_option('website_logo', BASE."assets/images/logo.png"); ?>" alt="Webstie logo"></a>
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