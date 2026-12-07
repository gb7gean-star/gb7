
    <div class="card content">
      <div class="card-header">
        <h3 class="card-title"><i class="fe fe-credit-card"></i> EfiBank Integration</h3>
      </div>
      <div class="card-body">
        <form class="actionForm" action="<?php echo cn("$module/ajax_general_settings"); ?>" method="POST" data-redirect="<?php echo get_current_url(); ?>">
          <div class="row">

            <div class="col-md-12 col-lg-12">

              <h5 class="text-info"><i class="fe fe-link"></i> <?php echo lang("Status"); ?></h5>
              <div class="form-group">
                <label class="custom-switch">
                  <input type="hidden" name="is_active_efibank" value="0">
                  <input type="checkbox" name="is_active_efibank" class="custom-switch-input" <?php if(get_option("is_active_efibank", 0) == 1) echo "checked"; else echo ""; ?> value="1">
                  <span class="custom-switch-indicator"></span>
                  <span class="custom-switch-description"><?php echo lang("Active"); ?></span>
                </label>
              </div>
              
              
              <div class="form-group">
                <label class="form-label"><?=lang("Client secret")?></label>
                <input class="form-control" name="efibank_secret_token" value="<?=get_option('efibank_secret_token',"")?>">
              </div>

              <div class="form-group">
                <label class="form-label"><?=lang("Client ID")?></label>
                <input class="form-control" name="efibank_id_token" value="<?=get_option('efibank_id_token',"")?>">
              </div>

            <div class="form-group">
                <label class="form-label"><?=lang("Pix Key")?></label>
                <input class="form-control" name="efibank_pix_key" value="<?=get_option('efibank_pix_key',"")?>">
              </div>
              
              <small class="text-info">Para instalação do certificado da efibank coloque o arquivo no diretorio raiz na hospedagem assim: certificado_efibank.pem</small>

            </div> 
            <div class="col-md-12 col-lg-12">
              <div class="form-footer">
                <button class="btn btn-primary btn-min-width btn-lg text-uppercase"><?php echo lang("Save"); ?></button>
              </div>
            </div>

          </div>
        </form>
      </div>
    </div>
