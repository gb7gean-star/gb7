<!-- get Header top menu -->
<?php
  $data_link = (object)array(
    'link'  => cn($module),
    'name'  => lang('Blog')
  );
?>
<?php echo Modules::run("blocks/user_header_top", $data_link); ?>

<section class="blog">
  <div class="container">
    <div class="row justify-content-md-center">
      <div class="col-md-10">
        <div class="blog-hero">
          <span class="blog-hero-badge">SEGUE INSTAA</span>
          <h1 class="title-name"><?php echo lang('Blog'); ?></h1>
          <p class="blog-hero-sub"><?php echo lang('we_bring_you_the_best_stories_and_articles_youll_find_tips_on_all_social_networks_growth_and_general_social_media_advice_as_well_as_latest_updates_related_to_our_services'); ?></p>
          <a href="<?php echo cn('social-instagram'); ?>" class="btn btn-hero-cta">Comprar seguidores e curtidas</a>
        </div>
      </div>
    </div>

    <div class="row row-cards justify-content-md-center">
      <?php
        if (!empty($blogs)) {
          $website_name = get_option('website_name');
          foreach ($blogs as $key => $blog) {
            $tags = array_filter(array_map('trim', explode(',', (string)$blog->meta_keywords)));
            $post_url = cn('blog/'.strip_tags($blog->url_slug));
            $content = html_entity_decode($blog->content, ENT_QUOTES);
            $content = strip_tag_css($content);
            $excerpt = truncate_string($content, 169);
            if ($key === 0) {
      ?>
      <div class="col-md-10">
        <div class="blog-featured">
          <span class="blog-featured-badge">NOVO</span>
          <div class="row no-gutters">
            <div class="col-md-6 box-image">
              <a href="<?php echo $post_url; ?>"><img src="<?php echo strip_tags($blog->image)?>" alt="<?php echo strip_tags($blog->title); ?>"></a>
            </div>
            <div class="col-md-6">
              <div class="content">
                <span class="blog-category-badge"><?php echo strip_tags($blog->category); ?></span>
                <h2 class="title"><a href="<?php echo $post_url; ?>"><?php echo strip_tags($blog->title); ?></a></h2>
                <div class="short-desc"><?php echo $excerpt; ?></div>
                <?php if (!empty($tags)) { ?>
                <div class="blog-tags">
                  <?php foreach ($tags as $tag) { ?><span class="blog-tag"><?php echo strip_tags($tag); ?></span><?php } ?>
                </div>
                <?php } ?>
                <div class="blog-meta-line">
                  <?php echo lang('by'); ?> <a href="javascript:void(0)" class="text-default"><?php echo strip_tags($website_name); ?></a>
                  <small class="d-block text-muted"><i class="fa fa-calendar"></i> <?php echo date("F jS, Y", strtotime($blog->created)); ?></small>
                </div>
                <div class="blog-actions">
                  <a href="<?php echo $post_url; ?>" class="btn btn-blog-read">Ler o post</a>
                  <a href="<?php echo cn('social-instagram'); ?>" class="btn btn-blog-buy">Comprar agora</a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
      <?php
            } else {
      ?>
      <div class="col-md-4">
        <div class="blog-card">
          <div class="box-image">
            <a href="<?php echo $post_url; ?>"><img src="<?php echo strip_tags($blog->image)?>" alt="<?php echo strip_tags($blog->title); ?>"></a>
            <span class="blog-category-badge"><?php echo strip_tags($blog->category); ?></span>
          </div>
          <div class="content">
            <h4 class="title"><a href="<?php echo $post_url; ?>"><?php echo truncate_string(strip_tags($blog->title), 69); ?></a></h4>
            <div class="short-desc"><?php echo $excerpt; ?></div>
            <?php if (!empty($tags)) { ?>
            <div class="blog-tags">
              <?php foreach ($tags as $tag) { ?><span class="blog-tag"><?php echo strip_tags($tag); ?></span><?php } ?>
            </div>
            <?php } ?>
            <div class="blog-meta-line">
              <?php echo lang('by'); ?> <a href="javascript:void(0)" class="text-default"><?php echo strip_tags($website_name); ?></a>
              <small class="d-block text-muted"><i class="fa fa-calendar"></i> <?php echo date("F jS, Y", strtotime($blog->created)); ?></small>
            </div>
            <div class="blog-actions">
              <a href="<?php echo $post_url; ?>" class="btn btn-blog-read">Ler o post</a>
              <a href="<?php echo cn('social-instagram'); ?>" class="btn btn-blog-buy">Comprar agora</a>
            </div>
          </div>
        </div>
      </div>
      <?php
            }
          }
      ?>
      <div class="col-md-10">
        <div class="blog-cta-banner">
          <h3>Quer crescer no Instagram e no TikTok?</h3>
          <p>Seguidores, curtidas e visualizações a partir de R$0,07. Pagamento via Pix, sem senha e com entrega rápida.</p>
          <a href="<?php echo cn('social-instagram'); ?>" class="btn btn-cta-white">Ver pacotes</a>
        </div>
      </div>
      <?php }else{?>

      <?php echo Modules::run("blocks/empty_data"); ?>

      <?php }?>
    </div>
  </div>
</section>
