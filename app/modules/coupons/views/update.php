<?php
  $ids = (!empty($coupon->ids))? $coupon->ids: '';
  if ($ids != "") {
    $url = cn($module."/ajax_update/$ids");
  }else{
    $url = cn($module."/ajax_update");
  }
  $expires_value = '';
  if (!empty($coupon->expires_at)) {
    $expires_value = date('Y-m-d\TH:i', strtotime($coupon->expires_at));
  }
?>

<div class="row justify-content-md-center">
  <div class="col-md-10">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title"><?php echo lang('Edit'); ?> - Cupom</h3>
        <div class="card-options">
          <a href="#" class="card-options-collapse" data-toggle="card-collapse"><i class="fe fe-chevron-up"></i></a>
          <a href="#" class="card-options-remove" data-toggle="card-remove"><i class="fe fe-x"></i></a>
        </div>
      </div>
      <div class="card-body">
        <form class="form actionForm" action="<?php echo strip_tags($url); ?>" data-redirect="<?php echo cn("$module/update/".$ids); ?>" method="POST">
          <div class="form-body">
            <div class="row">

              <div class="col-md-6 col-sm-12 col-xs-12">
                <div class="form-group">
                  <label>Código do cupom *</label>
                  <input type="text" class="form-control square" name="code" style="text-transform: uppercase;" placeholder="Ex: BEMVINDO10" value="<?php echo (!empty($coupon->code)) ? strip_tags($coupon->code) : ''; ?>">
                  <small class="text-muted">Só letras, números, traço e underline. O cliente digita esse código no checkout.</small>
                </div>
              </div>

              <div class="col-md-6 col-sm-12 col-xs-12">
                <div class="form-group">
                  <label>Status</label>
                  <select name="status" class="form-control square">
                    <option value="1" <?php echo (!empty($coupon->status) && $coupon->status == 1) ? 'selected' : ''; ?>><?php echo lang("Active"); ?></option>
                    <option value="0" <?php echo (isset($coupon->status) && $coupon->status != 1) ? 'selected' : '';?>><?php echo lang("Deactive"); ?></option>
                  </select>
                </div>
              </div>

              <div class="col-md-6 col-sm-6 col-xs-6">
                <div class="form-group">
                  <label>Tipo de desconto *</label>
                  <select name="type" class="form-control square">
                    <option value="percent" <?php echo (empty($coupon->type) || $coupon->type == 'percent') ? 'selected' : ''; ?>>Porcentagem (%)</option>
                    <option value="fixed" <?php echo (!empty($coupon->type) && $coupon->type == 'fixed') ? 'selected' : ''; ?>>Valor fixo (R$)</option>
                  </select>
                </div>
              </div>

              <div class="col-md-6 col-sm-6 col-xs-6">
                <div class="form-group">
                  <label>Valor do desconto *</label>
                  <input type="number" step="0.01" min="0" class="form-control square" name="value" placeholder="Ex: 10 para 10% ou R$ 5,00" value="<?php echo (isset($coupon->value)) ? (float)$coupon->value : ''; ?>">
                </div>
              </div>

              <div class="col-md-6 col-sm-6 col-xs-6">
                <div class="form-group">
                  <label>Limite de usos</label>
                  <input type="number" min="0" class="form-control square" name="max_uses" placeholder="Vazio = ilimitado" value="<?php echo (isset($coupon->max_uses) && $coupon->max_uses !== null) ? (int)$coupon->max_uses : ''; ?>">
                </div>
              </div>

              <div class="col-md-6 col-sm-6 col-xs-6">
                <div class="form-group">
                  <label>Validade</label>
                  <input type="datetime-local" class="form-control square" name="expires_at" value="<?php echo $expires_value; ?>">
                  <small class="text-muted">Vazio = sem validade.</small>
                </div>
              </div>

              <?php if (!empty($coupon->id)) { ?>
              <div class="col-md-12 col-sm-12 col-xs-12">
                <div class="alert alert-info" style="margin-bottom: 0;">
                  Usos até agora: <strong><?php echo (int)$coupon->used; ?></strong>
                  <?php if ($coupon->max_uses !== null) { ?> de <?php echo (int)$coupon->max_uses; ?><?php } ?>
                  &nbsp;|&nbsp; Criado em: <?php echo (!empty($coupon->created)) ? date('d/m/Y H:i', strtotime($coupon->created)) : '-'; ?>
                </div>
              </div>
              <?php } ?>

              <div class="col-md-12 col-sm-12 col-xs-12">
                <button type="submit" class="btn btn-primary btn-min-width mr-1 mb-1"><?php echo lang('Save'); ?></button>
              </div>
            </div>
          </div>

        </form>
      </div>
    </div>
  </div>
</div>
