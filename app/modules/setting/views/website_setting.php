
    <div class="card content">
      <div class="card-header">
        <h3 class="card-title"><i class="fe fe-globe"></i> <?php echo lang("website_setting"); ?></h3>
      </div>
      <div class="card-body">
        <form class="actionForm" action="<?php echo cn("$module/ajax_general_settings"); ?>" method="POST" data-redirect="<?php echo get_current_url(); ?>">
          <div class="row">
            <div class="col-md-12 col-lg-12">
              <div class="form-group">
                <div class="form-label"><?php echo lang("Maintenance_mode"); ?></div>
                <label class="custom-switch">
                  <input type="hidden" name="is_maintenance_mode" value="0">
                  <input type="checkbox" name="is_maintenance_mode" class="custom-switch-input" <?php if(get_option("is_maintenance_mode", 0) == 1) echo "checked"; else echo ""; ?> value="1">
                  <span class="custom-switch-indicator"></span>
                  <span class="custom-switch-description"><?php echo lang("Active"); ?></span>
                </label>
                <br>
                <small class="text-danger"><strong><?php echo lang("note"); ?></strong> <?php echo lang("link_to_access_the_maintenance_mode"); ?></small> <br>
                <a href="<?php echo cn('maintenance/access'); ?>"><span class="text-link"><?php echo PATH; ?>maintenance/access</span></a>
              </div>
              
              <div class="form-group">
                <label class="form-label"><?php echo lang("website_name"); ?></label>
                <input class="form-control" name="website_name" value="<?php echo strip_tags(get_option('website_name', "SEGUE INSTAA")); ?>">
              </div>  

              <div class="form-group">
                <label class="form-label"><?php echo lang("website_description"); ?></label>
                <textarea rows="8" name="website_desc" class="form-control"><?php echo strip_tags(get_option('website_desc', "Compre seguidores, curtidas e visualizações no Instagram e TikTok de forma rápida e segura. Aumente seu engajamento facilmente no SEGUE INSTAA e veja resultados imediatos. Teste agora!")); ?>
                </textarea>
              </div>

              <div class="form-group">
                <label class="form-label"><?php echo lang("website_keywords"); ?></label>
                <textarea rows="8" name="website_keywords" class="form-control"><?php echo strip_tags(get_option('website_keywords', "segue instaa, segueinstaa, comprar seguidores Instagram, comprar seguidores TikTok, conseguir seguidores reais Instagram, seguidores reais TikTok, seguidores Instagram baratos, comprar likes Instagram, aumentar seguidores TikTok, serviços de crescimento Instagram, serviço de crescimento TikTok, marketing Instagram, marketing TikTok, aumentar engajamento Instagram, aumentar engajamento TikTok, aumentar seguidores Instagram, marketing de influenciadores TikTok, seguidores Instagram rápidos, comprar seguidores de mídia social, seguidores orgânicos Instagram, comprar comentários Instagram, likes reais TikTok, crescer seguidores Instagram, pacotes de seguidores TikTok, seguidores seguros Instagram, crescimento de influenciadores Instagram, aumento de seguidores TikTok, marketing digital, social media marketing, engajamento redes sociais, aumento de seguidores, impulsionar redes sociais, compra seguidores tiktok, comprar curtidas tiktok, ganhar visualizações tiktok, seguidores reais tiktok, aumentar engajamento tiktok, compra seguidores instagram, comprar curtidas instagram, ganhar visualizações instagram, seguidores reais instagram, aumentar engajamento instagram")); ?>
                </textarea>
              </div>
              <div class="form-group">
                <label class="form-label"><?php echo lang("website_title"); ?></label>
                <input class="form-control" name="website_title" value="<?php echo get_option('website_title', "SEGUE INSTAA - Seguidores e curtidas no Instagram & TikTok"); ?>">
              </div>
            </div>
            <div class="col-md-12">
              <div class="">
                <button class="btn btn-primary btn-min-width btn-lg text-uppercase"><?php echo lang("Save"); ?></button>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
