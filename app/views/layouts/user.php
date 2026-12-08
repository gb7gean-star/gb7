<?php
    if (isset($page_title) && $page_title != "") {
        $title = $page_title;
    }else{
        $title = get_option('website_title', "SEGUE INSTAA - Seguidores e curtidas no Instagram & TikTok");
    }

    if (isset($page_meta_keywords) && $page_meta_keywords != "") {
        $meta_keywords = $page_meta_keywords;
    }else{
        $meta_keywords = get_option('website_keywords', "segue instaa, segueinstaa, comprar seguidores Instagram, comprar seguidores TikTok, conseguir seguidores reais Instagram, seguidores reais TikTok, seguidores Instagram baratos, comprar likes Instagram, aumentar seguidores TikTok, serviços de crescimento Instagram, serviço de crescimento TikTok, marketing Instagram, marketing TikTok, aumentar engajamento Instagram, aumentar engajamento TikTok, aumentar seguidores Instagram, marketing de influenciadores TikTok, seguidores Instagram rápidos, comprar seguidores de mídia social, seguidores orgânicos Instagram, comprar comentários Instagram, likes reais TikTok, crescer seguidores Instagram, pacotes de seguidores TikTok, seguidores seguros Instagram, crescimento de influenciadores Instagram, aumento de seguidores TikTok, marketing digital, social media marketing, engajamento redes sociais, aumento de seguidores, impulsionar redes sociais, compra seguidores tiktok, comprar curtidas tiktok, ganhar visualizações tiktok, seguidores reais tiktok, aumentar engajamento tiktok, compra seguidores instagram, comprar curtidas instagram, ganhar visualizações instagram, seguidores reais instagram, aumentar engajamento instagram");
    }

    if (isset($page_meta_description) && $page_meta_description != "") {
        $meta_description = $page_meta_description;
    }else{
        $meta_description = get_option('website_desc', "Compre seguidores, curtidas e visualizações no Instagram e TikTok de forma rápida e segura. Aumente seu engajamento facilmente no SEGUE INSTAA e veja resultados imediatos. Teste agora!");
    }
?>
<!doctype html>
<html lang="pt-BR" dir="ltr">
  <head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, user-scalable=no, initial-scale=1.0, maximum-scale=1.0, minimum-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta http-equiv="Content-Language" content="pt-BR" >
    <meta name="description" content="<?php echo strip_tags($meta_description)?>">
    <meta name="keywords" content="<?php echo strip_tags($meta_keywords)?>">
    <title><?php echo strip_tags($title); ?></title>
    <?php $canonical_url = rtrim(BASE, '/') . strtok($_SERVER['REQUEST_URI'], '?'); ?>
    <link rel="canonical" href="<?php echo $canonical_url; ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo $canonical_url; ?>">
    <meta property="og:title" content="<?php echo strip_tags($title); ?>">
    <meta property="og:description" content="<?php echo strip_tags($meta_description); ?>">
    <meta property="og:image" content="<?php echo get_option('website_logo', BASE."assets/images/logo.png"); ?>">
    <meta name="google-site-verification" content="YCy6M_L03A3-rT8O63E0blqkR-rfkAIwQsBXbqtMFWA">


    <link rel="shortcut icon" type="image/x-icon" href="<?php echo get_option('website_favicon', BASE."assets/images/favicon.png"); ?>">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="HandheldFriendly" content="True">
    <meta name="MobileOptimized" content="320">
    <link rel="stylesheet" href="<?php echo BASE; ?>assets/plugins/font-awesome/css/font-awesome.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,300i,400,400i,500,500i,600,600i,700,700i&amp;subset=latin-ext">
    <link href="https://fonts.googleapis.com/css?family=Montserrat&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Poppins&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;700" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@400;500;600;700&display=swap" rel="stylesheet">
    <!-- Core -->
    <link href="<?php echo BASE; ?>assets/css/core.css" rel="stylesheet">
    <!-- toast -->
    <link rel="stylesheet" type="text/css" href="<?php echo BASE; ?>assets/plugins/jquery-toast/css/jquery.toast.css">
    <link rel="stylesheet" href="<?php echo BASE; ?>assets/plugins/boostrap/colors.css" id="theme-stylesheet">
    <!-- OwlCarousel -->
    <link rel="stylesheet" type="text/css" href="<?php echo BASE; ?>assets/plugins/owlcarousel/dist/assets/owl.carousel.min.css">
    <link rel="stylesheet" type="text/css" href="<?php echo BASE; ?>assets/plugins/owlcarousel/dist/assets/owl.theme.default.min.css">
    <link href="<?php echo BASE; ?>assets/css/util.css" rel="stylesheet">
    <link href="<?php echo BASE; ?>assets/css/user.css" rel="stylesheet">
    <link href="<?php echo BASE; ?>assets/css/segueinstaa-turbogram.css?v=<?php echo @filemtime(FCPATH.'assets/css/segueinstaa-turbogram.css'); ?>" rel="stylesheet">
    <link href="<?php echo BASE; ?>assets/css/footer.css" rel="stylesheet">
    
    <script src="<?php echo BASE; ?>assets/plugins/vendors/jquery-3.2.1.min.js"></script>
    <script src="<?php echo BASE; ?>assets/plugins/owlcarousel/dist/owl.carousel.min.js"></script>
    <script type="text/javascript">
      var token = '<?php echo strip_tags($this->security->get_csrf_hash()); ?>',
          PATH  = '<?php echo PATH; ?>',
          BASE  = '<?php echo BASE; ?>';
      var    deleteItem = '<?php echo lang("Are_you_sure_you_want_to_delete_this_item"); ?>';
      var    deleteItems = '<?php echo lang("Are_you_sure_you_want_to_delete_all_items"); ?>';
    </script>
    <?php
        if (segment('1') != 'admin') {
    ?>
        <?=htmlspecialchars_decode(get_option('embed_head_javascript', ''), ENT_QUOTES)?>
    <?php } ?>
  </head>
  <body>
    <div id="page-overlay" class="visible incoming">
      <div class="loader-wrapper-outer">
        <div class="loader-wrapper-inner">
          <div class="lds-double-ring">
            <div></div>
            <div></div>
            <div>
              <div></div>
            </div>
            <div>
              <div></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- load general header -->
    <?php echo Modules::run("blocks/user_header");?>

    <?php echo $template['body']; ?>
    
    <footer class="footer">
         <div class="inner">
            <div class="column is-logo">
               <a href="#" class="main-logo">
                  <div class="logo">
                     <img src="<?php echo get_option('website_favicon', BASE."assets/images/favicon.png"); ?>" alt="logo">
                  </div>
                  <div class="logo-info">
                     <div class="text">SEGUE INSTAA</div>
                     <span class="copyright">© 2021-2025. All rights reserved. Feat Serviços Online</span>
                  </div>
               </a>
            </div>
         </div>
      </footer>

    <!-- Stripe JavaScript library -->
    <?php
        if (get_option('is_active_stripe') && segment('1') == 'checkout') {
    ?>
    <script type="text/javascript" src="https://js.stripe.com/v2/"></script>
    
    <?php } ?>
    
    <script src="<?php echo BASE; ?>assets/plugins/vendors/bootstrap.bundle.min.js"></script>
    <script src="<?php echo BASE; ?>assets/plugins/vendors/jquery.sparkline.min.js"></script>
    <script src="<?php echo BASE; ?>assets/plugins/vendors/selectize.min.js"></script>
    <script src="<?php echo BASE; ?>assets/js/core.js"></script>
    <!-- general JS -->
    <script src="<?php echo BASE; ?>assets/js/process.js"></script>
    <script src="<?php echo BASE; ?>assets/js/general.js?v=<?php echo @filemtime(FCPATH.'assets/js/general.js'); ?>"></script>
    
    <script>
      $(document).ready(function () {
        $('#select-payments').selectize({
            render: {
                option: function (data, escape) {
                    return '<div>' +
                        '<span class="image"><img src="' + data.image + '" alt=""></span>' +
                        '<span class="title">' + escape(data.text) + '</span>' +
                        '</div>';
                },
                item: function (data, escape) {
                    return '<div>' +
                        '<span class="image"><img src="' + data.image + '" alt=""></span>' +
                        escape(data.text) +
                        '</div>';
                }
            }
        });
      });
    </script>
    <?php
        if (segment('1') != 'admin') {
    ?>
        <?php echo htmlspecialchars_decode(get_option('embed_javascript', ''), ENT_QUOTES); ?>
    <?php } ?>
  </body>
</html>

