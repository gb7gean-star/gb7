<div id="main-modal-content">
  <div class="modal-right">
    <div class="modal-dialog modal-lg" role="document">
      <div class="modal-content">
        <?php
          $ids = (!empty($service->ids))? $service->ids: '';
          if ($ids != "") {
            $url = cn($module."/ajax_update/$ids");
          }else{
            $url = cn($module."/ajax_update");
          }
        ?>
        <form class="form actionForm" action="<?php echo strip_tags($url); ?>" method="POST">
          <div class="modal-header bg-pantone">
            <h4 class="modal-title"><i class="fa fa-edit"></i> <?php echo lang("edit_service"); ?></h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            </button>
          </div>
          <div class="modal-body">
            <div class="form-body" id="add_edit_service">
              <div class="row justify-content-md-center">
                <div class="col-md-12 col-sm-12 col-xs-12">
                  <div class="form-group emoji-picker-container">
                    <label ><?php echo lang("package_name"); ?></label>
                    <input type="text" class="form-control square" name="name" value="<?php echo (!empty($service->name))? strip_tags($service->name): ''?>">
                  </div>
                </div>
                <div class="col-md-12 col-sm-12 col-xs-12">
                  <div class="form-group">
                    <label><?php echo lang("choose_a_category"); ?></label>
                    <select  name="category" class="form-control square">
                      <?php if(!empty($categories_by_social_network)){
                        foreach ($categories_by_social_network as $key => $social_network) {
                      ?>
                      <optgroup label="<?php echo strip_tags($social_network->name); ?>"><?php echo strip_tags($social_network->name); ?>
                        <?php if(!empty($social_network->categories)){
                          foreach ($social_network->categories as $key => $category) {
                        ?>
                        <option value="<?php echo strip_tags($category->id); ?>" <?php if(!empty($service->ids) && $category->id == $service->cate_id) echo 'selected'; else echo '';?> ><?php echo strip_tags($category->name); ?></option>
                        <?php }}?>
                      </optgroup>
                      <?php }}?>
                    </select>
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label><?php echo lang("Quantity"); ?></label>
                    <input type="number" class="form-control square" name="quantity" value="<?php echo (!empty($service->quantity))? $service->quantity : 100?>">
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label><?php echo lang("Price"); ?></label>
                    <input type="text" class="form-control square" name="price" value="<?php echo (!empty($service->price))? $service->price: 1.99?>">
                  </div>
                </div>

                <div class="col-md-4">
                  <div class="form-group">
                    <label><?php echo lang("Status"); ?></label>
                    <select name="status" class="form-control square">
                      <option value="1" <?php echo (!empty($service->status) && $service->status == 1)? 'selected': ''?>><?php echo lang("Active"); ?></option>
                      <option value="0" <?php echo (isset($service->status) && $service->status != 1)? 'selected': ''?>><?php echo lang("Deactive"); ?></option>
                    </select>
                  </div>
                </div>
                
                <div class="col-md-6">
             <div class="form-group">
                   <label><?php echo lang("desconto"); ?></label>
         <select name="discount" class="form-control square">
                <?php
                   for ($i = 0; $i <= 100; $i++) {
                   // Verifica se o valor de desconto atual está selecionado
                   $selected = (!empty($service->discount) && $service->discount == $i) ? 'selected' : '';
                       echo "<option value='$i' $selected>$i%</option>";
                                 }
                                        ?>
                  </select>
              </div>
             </div>
               <div class="col-md-6">
 <div class="form-group">
    <label><?php echo lang("Tipo de Pacote"); ?></label>
    <select name="type" class="form-control square">
      <option value="default" <?php echo (!empty($service->type) && $service->type == 'default') ? 'selected' : ''; ?>><?php echo   lang("Pacote Comum"); ?></option>
      <option value="package1" <?php echo (!empty($service->type) && $service->type == 'package1') ? 'selected' : ''; ?>><?php echo  lang("Pacote unico"); ?></option>
      <option value="package2" <?php echo (isset($service->type) && $service->type == 'package2') ? 'selected' : ''; ?>><?php echo   lang("Pacote dual"); ?></option>
    </select>
  </div>
</div>


                <div class="col-md-12"> 
                  <div class="form-group">
                    <div class="form-label"><?php echo lang("Type"); ?></div>
                    <div class="custom-controls-stacked">

                      <label class="form-check-inline custom-control-inline"><?php echo lang('Manual'); ?>
                        <input type="radio" name="add_type" value="manual" <?php echo (isset($service->add_type) && $service->add_type == 'api')? '': 'checked'?>>
                        <span class="checkmark"></span>
                      </label>
                      <label class="form-check-inline custom-control-inline"><?php echo lang('API'); ?>
                        <input type="radio" name="add_type" value="api" <?php echo (isset($service->add_type) && $service->add_type == 'api')? 'checked': ''?>>
                        <span class="checkmark"></span>
                      </label>
                    </div>
                  </div>
                </div>

                <?php if ($ids == "") { ?>
                <div class="col-md-12">
                  <div class="form-group mb-2" style="border: 1px solid #e33244; border-radius: 4px; padding: 12px 14px; background: rgba(227, 50, 68, 0.06);">
                    <label class="custom-control custom-checkbox mb-1" style="cursor:pointer;">
                      <input type="checkbox" class="custom-control-input" name="bulk_packages" value="1" id="bulk-packages-checkbox" checked>
                      <span class="custom-control-label"><strong><?php echo lang("bulk_create_10_packages"); ?></strong></span>
                    </label>
                    <small class="form-text text-muted"><?php echo lang("bulk_create_10_packages_hint"); ?></small>
                  </div>
                  <div class="form-group" id="bulk-packages-preview-wrap">
                    <fieldset class="form-fieldset">
                      <label class="form-label"><?php echo lang("packages_preview"); ?></label>
                      <div class="table-responsive">
                        <table class="table table-bordered table-vcenter card-table mb-0">
                          <thead>
                            <tr>
                              <th class="text-center w-1">#</th>
                              <th><?php echo lang("Quantity"); ?></th>
                              <th><?php echo lang("Price"); ?></th>
                              <th></th>
                            </tr>
                          </thead>
                          <tbody id="bulk-preview-body"></tbody>
                        </table>
                      </div>
                    </fieldset>
                  </div>
                </div>
                <?php } ?>
                
                <div class="col-md-12 col-sm-12 col-xs-12">
                  <div class="form-group">
                    <label>Descrição do serviço</label>
                    <textarea rows="3" name="desc" class="form-control textarea_editor">
                    <?php echo html_entity_decode($service->desc, ENT_QUOTES); ?>
                  </textarea>
                  </div>
                </div>

                <div class="col-md-12 service-type <?php echo (isset($service->add_type) && $service->add_type == 'api')? '' : 'd-none'?>">
                  <fieldset class="form-fieldset">
                    <div class="form-group">
                      <label><?php echo lang("api_provider_name"); ?></label>
                      <select name="api_provider_id" class="form-control square ajaxGetServicesFromAPI" data-url="<?php echo cn($module.'/ajax_get_services_from_api/'); ?>">
                        <option value="0"> <?php echo lang('choose_a_api_provider'); ?></option>
                        <?php
                          if (!empty($api_providers)) {
                          foreach ($api_providers as $type => $api_provider) {
                        ?>
                        <option value="<?php echo strip_tags($api_provider->id)?>" <?php echo (isset($service->api_provider_id) && $service->api_provider_id == $api_provider->id)? 'selected': ''?>><?php echo strip_tags($api_provider->name)?></option>
                        <?php }} ?>
                      </select>
                    </div>

                    <div class="form-group result-api-service-lists d-none">
                      <div class="dimmer">
                        <div class="loader"></div>
                        <div class="dimmer-content">
                          <label><?php echo lang('list_of_api_services'); ?></label>
                          <select name="api_service_id" class="form-control square">
                            <option value="0"> <?php echo lang('choose_a_service'); ?></option>
                          </select>
                        </div>
                      </div>
                    </div>

                    <div class="row api-service-details d-none">
                      <div class="col-md-4">
                        <div class="form-group">
                          <label><?php echo lang("rate_per_1000")."(".get_option("currency_symbol","").")"?></label>
                          <input type="text" class="form-control square" name="original_price" value="<?php echo (!empty($service->original_price))? $service->original_price : '' ?>" disabled>
                          <input type="hidden" class="form-control square" name="original_price" value="<?php echo (!empty($service->original_price))? $service->original_price : '' ?>">
                        </div>
                      </div>

                      <div class="col-md-4">
                        <div class="form-group">
                          <label><?php echo lang("minimum_amount"); ?></label>
                          <input type="number" class="form-control square" name="min" value="<?php echo (!empty($service->min))? $service->min :  '' ?>" disabled>
                          <input type="hidden" class="form-control square" name="min" value="<?php echo (!empty($service->min))? $service->min :  '' ?>">
                        </div>
                      </div>

                      <div class="col-md-4">
                        <div class="form-group">
                          <label><?php echo lang("maximum_amount"); ?></label>
                          <input type="number" class="form-control square" name="max" value="<?php echo (!empty($service->max))? $service->max : '' ?>" disabled>
                          <input type="hidden" class="form-control square" name="max" value="<?php echo (!empty($service->max))? $service->max : '' ?>">
                        </div>
                      </div>

                    </div>
                  </fieldset>
                </div>

              </div>
            </div>
          </div>
          <div class="modal-footer">
            <a href="<?php echo cn("api_provider/services"); ?>" class="btn round btn-info btn-min-width mr-1 mb-1"><?php echo lang("add_new_service_via_api"); ?></a>
            <button type="submit" class="btn round btn-primary btn-min-width mr-1 mb-1"><?php echo lang("Submit"); ?></button>
            <button type="button" class="btn round btn-default btn-min-width mr-1 mb-1" data-dismiss="modal"><?php echo lang("Cancel"); ?></button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script src="<?php echo BASE; ?>assets/plugins/ckeditor/ckeditor.js" type="text/javascript"></script>
<?php
  if (isset($service->api_provider_id) && isset($service->api_service_id) && $service->api_service_id != '') {
?>
<script type="text/javascript">
  "use strict";
  $(function() {
    var _api_id             = "<?php echo strip_tags($service->api_provider_id); ?>",
        _api_service_id     = "<?php echo strip_tags($service->api_service_id); ?>",
        _action             = "<?php echo cn($module.'/ajax_get_services_from_api'); ?>",
        _token              = '<?php echo strip_tags($this->security->get_csrf_hash()); ?>',
        _data               = $.param({token:_token, api_id:_api_id, api_service_id:_api_service_id});

    $('.result-api-service-lists').removeClass('d-none');
    $('.result-api-service-lists .dimmer').addClass('active');

    $.post( _action, _data, function(_result){
      setTimeout(function () {
        $('.result-api-service-lists .dimmer').removeClass('active');
        $(".result-api-service-lists .dimmer-content").html(_result);
        $('.api-service-details').removeClass('d-none');
      }, 100);
    });
  });
</script>
<?php } ?>

<script>
  "use strict";
  // Check post type
  $(document).on("change","input[type=radio][name=add_type]", function(){
    var _that = $(this),
        _type = _that.val();
    if(_type == 'api'){
      $('.service-type').removeClass('d-none');
    }else{
      $('.service-type').addClass('d-none');
    }
  });

  /*----------  Get Services list from API  ----------*/
  $(document).on("change", ".ajaxGetServicesFromAPI" , function(){

    event.preventDefault();
    $('.result-api-service-lists').removeClass('d-none');
    $('.result-api-service-lists .dimmer').addClass('active');
    var _that       = $(this),
        _id         = _that.val();
    if (_id == "" || _id == 0) {
        return;
    }
    var _action     = _that.data("url"),
        _token      = '<?php echo strip_tags($this->security->get_csrf_hash()); ?>',
        _data       = $.param({token:_token, api_id:_id});
    $.post( _action, _data,function(_result){
      setTimeout(function () {
        $('.api-service-details').removeClass('d-none');
        $(".api-service-details input[name=original_price]").val('');
        $(".api-service-details input[name=min]").val('');
        $(".api-service-details input[name=max]").val('');

        $('.result-api-service-lists .dimmer').removeClass('active');
        $(".result-api-service-lists .dimmer-content").html(_result);
      }, 100);
    });
  })  

  /*----------  Choose a service (seletor com busca)  ----------*/
  function filterApiServiceList(_picker){
    var _q = (_picker.find(".api-service-search").val() || "").toLowerCase(),
        _cat = _picker.find(".api-service-category-filter").val() || "",
        _visible = 0;
    _picker.find(".api-service-row").each(function(){
      var _row = $(this),
          _name = String(_row.attr("data-name") || "").toLowerCase(),
          _id = String(_row.attr("data-service") || ""),
          _match_q = (_q === "" || _name.indexOf(_q) !== -1 || _id.indexOf(_q) !== -1),
          _match_c = (_cat === "" || _row.attr("data-category") === _cat);
      if (_match_q && _match_c) { _row.removeClass("d-none"); _visible++; }
      else { _row.addClass("d-none"); }
    });
    _picker.find(".api-service-no-results").toggleClass("d-none", _visible > 0);
  }

  // Busca por nome ou ID enquanto digita; se o texto mudar, limpa a selecao anterior
  $(document).on("input", ".api-service-search", function(){
    var _picker = $(this).closest(".api-service-picker");
    filterApiServiceList(_picker);
    var _selected = _picker.find(".api-service-row.selected"),
        _expected = "";
    if (_selected.length) {
      _expected = _selected.attr("data-service") + " - " + _selected.attr("data-name");
    }
    if ($(this).val() !== _expected) {
      _picker.find(".api-service-row.selected").removeClass("selected");
      _picker.find("input[name=api_service_id]").val("");
    }
  });

  // Filtro por categoria do fornecedor
  $(document).on("change", ".api-service-category-filter", function(){
    filterApiServiceList($(this).closest(".api-service-picker"));
  });

  // Ao focar, seleciona o texto para digitar uma busca nova
  $(document).on("focus", ".api-service-search", function(){
    $(this).select();
  });

  // Clicar numa linha seleciona o servico e preenche o formulario
  $(document).on("click", ".api-service-row", function(){
    var _row = $(this),
        _picker = _row.closest(".api-service-picker"),
        _id = _row.attr("data-service");

    _picker.find(".api-service-row.selected").removeClass("selected");
    _row.addClass("selected");

    _picker.find("input[name=api_service_id]").val(_id).trigger("change");
    _picker.find(".api-service-search").val(_id + " - " + _row.attr("data-name"));

    $(".api-service-details input[name=original_price]").val(_row.attr("data-rate"));
    $(".api-service-details input[name=min]").val(_row.attr("data-min"));
    $(".api-service-details input[name=max]").val(_row.attr("data-max"));
  });

  /*----------  Prévia dos 10 pacotes em massa  ----------*/
  function updateBulkPreview(){
    var _wrap = $("#bulk-packages-preview-wrap");
    if (_wrap.length === 0) return;
    if (!$("#bulk-packages-checkbox").is(":checked")) { _wrap.hide(); return; }
    _wrap.show();
    var _form = $("#add_edit_service"),
        _base_qty = parseInt(_form.find("input[name=quantity]").val(), 10),
        _base_price = parseFloat(_form.find("input[name=price]").val()),
        _min = parseInt(_form.find("input[type=hidden][name=min]").val(), 10) || 0,
        _max = parseInt(_form.find("input[type=hidden][name=max]").val(), 10) || 0,
        _html = "";
    if (!_base_qty || _base_qty <= 0 || isNaN(_base_price) || _base_price <= 0) {
      $("#bulk-preview-body").html('<tr><td colspan="4" class="text-center text-muted">Informe a quantidade e o preço para ver a prévia.</td></tr>');
      return;
    }
    var _seen = [];
    for (var i = 0; i < 10; i++) {
      var _qty = _base_qty + 200 * i, _note = "";
      if (_min > 0 && _qty < _min) { _qty = _min; _note = "Ajustado p/ mínimo"; }
      if (_max > 0 && _qty > _max) { _qty = _max; _note = "Ajustado p/ máximo"; }
      if (_seen.indexOf(_qty) !== -1) { _note = "Repetido — será pulado"; }
      _seen.push(_qty);
      var _price = Math.round((_base_price * (_qty / _base_qty)) * 100) / 100;
      _html += '<tr><td class="text-center text-muted">' + (i + 1) + '</td><td>' + _qty + '</td><td>R$ ' + _price.toFixed(2) + '</td><td class="text-muted">' + _note + '</td></tr>';
    }
    $("#bulk-preview-body").html(_html);
  }

  $(document).on("change", "#bulk-packages-checkbox", function(){
    updateBulkPreview();
  });

  $(document).on("input", "#add_edit_service input[name=quantity], #add_edit_service input[name=price]", function(){
    updateBulkPreview();
  });

  $(document).on("change", "#add_edit_service [name=api_service_id]", function(){
    setTimeout(updateBulkPreview, 150);
  });

  // Bloqueia o envio se o tipo for API e nenhum servico valido estiver selecionado
  $(document).on("click", "form[action*='ajax_update'] button[type='submit']", function(e){
    var _form = $(this).closest("form"),
        _add_type = _form.find("input[type=radio][name=add_type]:checked").val(),
        _sid = _form.find("input[name=api_service_id]").val();
    if (_add_type === "api" && (!_sid || !/^\d+$/.test(_sid))) {
      e.preventDefault();
      e.stopPropagation();
      notify("Selecione um servico do fornecedor na lista antes de enviar.", "error");
      return false;
    }
  });

  $(document).on("change", "#add_edit_service select[name=api_provider_id]", function(){
    setTimeout(updateBulkPreview, 400);
  });

  updateBulkPreview();

  CKEDITOR.replace( 'editor', {
    height: 200
  });
</script>
