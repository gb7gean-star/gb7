<section class="page-title">
  <div class="row justify-content-between">
    <div class="col-md-6">
      <h1 class="page-title">
        <?php echo lang("list_of_api_services"); ?>
      </h1>
    </div>
    <div class="col-md-4">
      <div class="form-group">
        <select id="ps-provider-select" name="api_ids" class="form-control order_by" data-url="<?php echo cn($module."/ajax_get_services_list_by_api/"); ?>" data-json-url="<?php echo cn($module."/ajax_get_services_list_json/"); ?>">
          <option value=""> <?php echo lang("choose_a_api_provider"); ?></option>
          <?php 
            if (!empty($api_lists)) {
              foreach ($api_lists as $row) {
          ?>
          <option value="<?php echo strip_tags($row->ids); ?>"><?php echo strip_tags($row->name); ?></option>
          <?php }}?>
        </select>
      </div>
    </div>
  </div>
</section>

<div class="row" id="result_ajaxSearch">
  <?php echo Modules::run("blocks/empty_data"); ?>
</div>

<div id="modal-add-service" class="modal fade" tabindex="-1">
  <div id="main-modal-content">
    <div class="modal-right">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          
          <form class="form actionForm" action="<?php echo cn($module."/ajax_add_api_provider_service"); ?>" method="POST">
            <div class="modal-header bg-pantone">
              <h4 class="modal-title"><i class="fa fa-edit"></i><?php echo lang("add_update_service"); ?></h4>
              <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              </button>
            </div>
            <div class="modal-body">
              <div class="form-body">
                <div class="row justify-content-md-center">

                  <div class="col-md-12 col-sm-12 col-xs-12">
                    <div class="form-group">
                      <label class="form-label"><?php echo lang("Name"); ?></label>
                      <input type="text" class="form-control square" name="name">
                      <input type="hidden" class="form-control square" name="service_id">
                      <input type="hidden" class="form-control square" name="api_provider_id">
                      <input type="hidden" class="form-control square" name="dripfeed">
                      <input type="hidden" class="form-control square" name="type">
                    </div>
                  </div>
                  <div class="col-md-12 col-sm-12 col-xs-12">
                    <div class="form-group">
                      <label class="form-label"><?php echo lang("choose_a_category"); ?></label>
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
                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="form-label"><?php echo lang("Price"); ?></label>
                      <input type="text" class="form-control square" name="price" value="<?php echo (!empty($service->price))? $service->price: currency_format(get_option('default_price_per_1k',"0.80"),2); ?>">
                    </div>
                  </div>

                  <div class="col-md-6">
                    <div class="form-group">
                      <label class="form-label"><?php echo lang("Quantity"); ?></label>
                      <input type="number" class="form-control square" name="quantity" value="<?php echo (!empty($service->quantity))? $service->quantity : 100?>">
                    </div>
                  </div>

                  <div class="col-md-12">
                    <fieldset class="form-fieldset">
                      <label class="form-label">API Service Details</label>
                      <div class="row">
                        <div class="col-md-4">
                          <div class="form-group">
                            <label><?php echo lang("rate_per_1000"); ?></label>
                            <input type="text" class="form-control square" name="original_price" disabled>
                            <input type="hidden" class="form-control square" name="original_price">
                          </div>
                        </div>
                        
                        <div class="col-md-4">
                          <div class="form-group">
                            <label><?php echo lang("minimum_amount"); ?></label>
                            <input type="number" class="form-control square" name="min" disabled>
                            <input type="hidden" class="form-control square" name="min">
                          </div>
                        </div>

                        <div class="col-md-4">
                          <div class="form-group">
                            <label><?php echo lang("maximum_amount"); ?></label>
                            <input type="number" class="form-control square" name="max" disabled>
                            <input type="hidden" class="form-control square" name="max">
                          </div>
                        </div>
                      </div>
                    </fieldset>
                  </div>
                  <div class="col-md-12 col-sm-12 col-xs-12">
                    <div class="form-group">
                      <label><?php echo lang("Description"); ?></label>
                      <textarea rows="3" id="editor" class="form-control square" name="desc"></textarea>
                    </div>
                  </div>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="submit" class="btn round btn-primary btn-min-width mr-1 mb-1"><?php echo lang("Submit"); ?></button>
              <button type="button" class="btn round btn-default btn-min-width mr-1 mb-1" data-dismiss="modal"><?php echo lang("Cancel"); ?></button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<div id="modal-generate-packages" class="modal fade" tabindex="-1">
  <div id="main-modal-content">
    <div class="modal-right">
      <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
          <div class="modal-header bg-pantone">
            <h4 class="modal-title"><i class="fa fa-edit"></i> <?php echo lang("generate_packages"); ?></h4>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
            </button>
          </div>
          <div class="modal-body">
            <div class="form-body">
              <div class="row justify-content-md-center">
                <div class="col-md-12 col-sm-12 col-xs-12">
                  <div class="form-group">
                    <label class="form-label"><?php echo lang("Name"); ?></label>
                    <input type="text" class="form-control square" name="gp_name" disabled>
                    <input type="hidden" name="gp_service_id">
                    <input type="hidden" name="gp_api_provider_id">
                    <input type="hidden" name="gp_type">
                    <input type="hidden" name="gp_min">
                    <input type="hidden" name="gp_max">
                    <input type="hidden" name="gp_rate">
                  </div>
                </div>
                <div class="col-md-12 col-sm-12 col-xs-12">
                  <div class="form-group">
                    <label class="form-label"><?php echo lang("choose_a_category"); ?></label>
                    <select name="gp_category" class="form-control square">
                      <?php if(!empty($categories_by_social_network)){
                      foreach ($categories_by_social_network as $key => $social_network) {
                      ?>
                      <optgroup label="<?php echo strip_tags($social_network->name); ?>"><?php echo strip_tags($social_network->name); ?>
                        <?php if(!empty($social_network->categories)){
                          foreach ($social_network->categories as $key => $category) {
                        ?>
                        <option value="<?php echo strip_tags($category->id); ?>"><?php echo strip_tags($category->name); ?></option>
                        <?php }}?>
                      </optgroup>
                      <?php }}?>
                    </select>
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label"><?php echo lang("base_quantity"); ?></label>
                    <input type="number" class="form-control square" name="gp_base_quantity" value="100" min="1">
                  </div>
                </div>
                <div class="col-md-6">
                  <div class="form-group">
                    <label class="form-label"><?php echo lang("base_price"); ?></label>
                    <input type="text" class="form-control square" name="gp_base_price" value="3.00">
                  </div>
                </div>
                <div class="col-md-12">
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
                        <tbody id="gp-preview-body"></tbody>
                      </table>
                    </div>
                    <small class="form-text text-muted"><?php echo lang("generate_packages_hint"); ?></small>
                  </fieldset>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="button" id="generate-packages-confirm" class="btn round btn-primary btn-min-width mr-1 mb-1" data-url="<?php echo cn($module."/ajax_generate_service_packages"); ?>"><?php echo lang("generate_packages"); ?></button>
            <button type="button" class="btn round btn-default btn-min-width mr-1 mb-1" data-dismiss="modal"><?php echo lang("Cancel"); ?></button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
// Lista do fornecedor em JSON + paginação no cliente (mesmo tratamento da
// bulk_add, commit 8722d77): a versão HTML com 2.359 linhas (~4,2 MB)
// levava ~70s para aparecer no navegador. Agora o JSON tem ~450 KB e só
// as primeiras 100 linhas são renderizadas; busca, filtro e ordenação
// rodam sobre o array em memória e a seleção fica num mapa persistente.
// A tabela NÃO tem a classe .services-list-datatable de propósito: os
// handlers antigos do general.js (filtro/ordenação da lista em HTML)
// só valem para ela e retornam sem fazer nada quando ela não existe.
var PS_ALL_SERVICES = [];
var PS_FILTERED = [];
var PS_RENDERED = 0;
var PS_PAGE_SIZE = 100;
var PS_SELECTED = {}; // serviceId -> {serviceid, name, category, min, max, rate, type, api_provider_id}
var PS_API_PROVIDER_ID = "";
var PS_CACHE_UPDATED_AT = 0;
var psSearchTimer = null;

function psEsc(_s){
  return $("<div>").text(_s == null ? "" : _s).html();
}

function psTruncate(_s, _max){
  _s = _s || "";
  if (_s.length > _max) return _s.substring(0, _max - 3) + "...";
  return _s;
}

function psFormatCacheDate(_ts){
  if (!_ts) return "";
  var _d = new Date(_ts * 1000);
  function _p(_n){ return (_n < 10 ? "0" : "") + _n; }
  return _p(_d.getDate()) + "/" + _p(_d.getMonth() + 1) + "/" + _d.getFullYear() + " " + _p(_d.getHours()) + ":" + _p(_d.getMinutes());
}

function psRenderShell(){
  var _html = '<div class="col-12">'
    + '<div class="card">'
    + '<div class="card-header"><h3 class="card-title"><?php echo lang("Lists"); ?></h3>'
    + '<div class="ml-auto d-flex align-items-center">'
    + '<label class="mb-0 mr-2" for="bulk-margin-percent" title="<?php echo lang("margin_percent_hint"); ?>"><?php echo lang("margin_percent"); ?></label>'
    + '<input type="number" id="bulk-margin-percent" class="form-control form-control-sm mr-2" style="width: 80px;" value="100" min="0" max="1000" step="1" title="<?php echo lang("margin_percent_hint"); ?>">'
    + '<button type="button" id="bulk-add-services-btn" class="btn btn-primary btn-sm" data-url="<?php echo cn($module."/ajax_add_api_provider_services_bulk"); ?>" data-api_provider_id="' + PS_API_PROVIDER_ID + '" disabled>'
    + '<i class="fe fe-plus-square"></i> <?php echo lang("add_selected_services"); ?> (<span class="bulk-selected-count">0</span>/10)'
    + '</button></div></div>'
    + '<div class="card-body py-2 border-bottom">'
    + '<div class="row align-items-center">'
    + '<div class="col-md-5"><div class="input-icon"><span class="input-icon-addon"><i class="fe fe-search"></i></span>'
    + '<input type="text" id="provider-services-search" class="form-control" placeholder="<?php echo lang("search_service"); ?>">'
    + '</div></div>'
    + '<div class="col-md-4 mt-2 mt-md-0"><select id="provider-services-category-filter" class="form-control"><option value=""><?php echo lang("all_categories"); ?></option></select></div>'
    + '<div class="col-md-3 text-right mt-2 mt-md-0"><button type="button" id="sort-services-cheapest" class="btn btn-outline-secondary btn-sm"><i class="fe fe-arrow-down"></i> <?php echo lang("sort_cheapest_first"); ?></button></div>'
    + '</div>'
    + '<div class="row mt-2"><div class="col-12"><small class="text-muted" id="provider-services-count"></small> <span class="text-muted ml-2" id="provider-services-cache"></span></div></div>'
    + '</div>'
    + '<div class="table-responsive services-table-scroll">'
    + '<table class="table table-hover table-bordered table-outline table-vcenter card-table ps-services-table"><thead><tr>'
    + '<th class="text-center w-1"><input type="checkbox" id="bulk-select-all-services" title="<?php echo lang("select_all_services"); ?>"></th>'
    + '<th class="text-center w-1"><?php echo lang("No_"); ?></th>'
    + '<th>ID</th><th><?php echo lang("Name"); ?></th><th><?php echo lang("Category"); ?></th><th><?php echo lang("rate_per_1000"); ?></th><th><?php echo lang("min__max_order"); ?></th><th><?php echo lang("Type"); ?></th><th><?php echo lang("Action"); ?></th>'
    + '</tr></thead><tbody id="ps-provider-rows"></tbody></table>'
    + '</div>'
    + '<div class="card-footer text-center"><button type="button" id="ps-provider-more" class="btn btn-outline-primary btn-sm">Mostrar mais</button></div>'
    + '</div></div>';
  $("#result_ajaxSearch").html(_html);
}

function psBuildCategoryFilter(){
  var _cats = [], _seen = {};
  $.each(PS_ALL_SERVICES, function(i, s){
    var _c = s.category || "";
    if (_c !== "" && !_seen[_c]) { _seen[_c] = true; _cats.push(_c); }
  });
  _cats.sort(function(a, b){ return a.toLowerCase().localeCompare(b.toLowerCase()); });
  var _sel = $("#provider-services-category-filter");
  if (!_sel.length) return;
  var _cur = _sel.val() || "";
  _sel.empty().append('<option value=""><?php echo lang("all_categories"); ?></option>');
  $.each(_cats, function(i, c){ _sel.append('<option value="' + psEsc(c) + '">' + psEsc(c) + '</option>'); });
  _sel.val(_cur);
}

function psRowHtml(_s, _i){
  var _checked = PS_SELECTED[_s.service] ? " checked" : "";
  var _type = (_s.type || "default").toLowerCase();
  return '<tr class="tr_' + psEsc(_s.service) + '" data-category="' + psEsc(_s.category) + '">'
    + '<td class="text-center"><input type="checkbox" class="bulk-service-checkbox" data-serviceid="' + psEsc(_s.service) + '" data-category="' + psEsc(_s.category) + '" data-name="' + psEsc(_s.name) + '" data-min="' + psEsc(_s.min) + '" data-max="' + psEsc(_s.max) + '" data-rate="' + psEsc(_s.rate) + '" data-type="' + psEsc(_type) + '" data-api_provider_id="' + PS_API_PROVIDER_ID + '"' + _checked + '></td>'
    + '<td class="text-center text-muted">' + (_i + 1) + '</td>'
    + '<td><div class="title">' + psEsc(_s.service) + '</div></td>'
    + '<td><span title="' + psEsc(_s.name) + '">' + psEsc(psTruncate(_s.name, 60)) + '</span></td>'
    + '<td><span title="' + psEsc(_s.category) + '">' + psEsc(psTruncate(_s.category, 30)) + '</span></td>'
    + '<td>' + psEsc(_s.rate) + '</td>'
    + '<td>' + psEsc(_s.min) + ' / ' + psEsc(_s.max) + '</td>'
    + '<td>' + psEsc(_type) + '</td>'
    + '<td class="text-center"><div class="item-action dropdown">'
    + '<a href="javascript:void(0)" data-toggle="dropdown" class="icon"><i class="fe fe-more-vertical"></i></a>'
    + '<div class="dropdown-menu dropdown-menu-right">'
    + '<a href="<?php echo cn($module."/add_service/"); ?>" data-serviceid="' + psEsc(_s.service) + '" data-category="' + psEsc(_s.category) + '" data-name="' + psEsc(_s.name) + '" data-min="' + psEsc(_s.min) + '" data-max="' + psEsc(_s.max) + '" data-rate="' + psEsc(_s.rate) + '" data-type="' + psEsc(_type) + '" data-api_provider_id="' + PS_API_PROVIDER_ID + '" class="ajaxAddService dropdown-item"><i class="dropdown-icon fe fe-plus-square"></i> <?php echo lang("add_update_service"); ?></a>'
    + '<a href="javascript:void(0)" data-serviceid="' + psEsc(_s.service) + '" data-category="' + psEsc(_s.category) + '" data-name="' + psEsc(_s.name) + '" data-min="' + psEsc(_s.min) + '" data-max="' + psEsc(_s.max) + '" data-rate="' + psEsc(_s.rate) + '" data-type="' + psEsc(_type) + '" data-api_provider_id="' + PS_API_PROVIDER_ID + '" class="ajaxGeneratePackages dropdown-item"><i class="dropdown-icon fe fe-package"></i> <?php echo lang("generate_packages"); ?></a>'
    + '</div></div></td></tr>';
}

function psApplyFilters(){
  var _q = ($("#provider-services-search").val() || "").toLowerCase(),
      _cat = $("#provider-services-category-filter").val() || "";
  PS_FILTERED = [];
  $.each(PS_ALL_SERVICES, function(i, s){
    if (_cat !== "" && (s.category || "") !== _cat) return;
    if (_q !== "" && (s.name || "").toLowerCase().indexOf(_q) === -1 && String(s.service).toLowerCase().indexOf(_q) === -1) return;
    PS_FILTERED.push(s);
  });
  PS_RENDERED = 0;
  psRenderRows(true);
}

function psRenderRows(_reset){
  var _tbody = $("#ps-provider-rows");
  if (!_tbody.length) return;
  if (_reset) _tbody.empty();
  var _slice = PS_FILTERED.slice(PS_RENDERED, PS_RENDERED + PS_PAGE_SIZE),
      _html = "";
  $.each(_slice, function(i, s){ _html += psRowHtml(s, PS_RENDERED + i); });
  _tbody.append(_html);
  PS_RENDERED += _slice.length;
  $("#provider-services-count").text(PS_FILTERED.length + " de " + PS_ALL_SERVICES.length + " serviços");
  var _cache = "";
  if (PS_CACHE_UPDATED_AT) _cache = "<?php echo lang("provider_list_cached_at"); ?> " + psFormatCacheDate(PS_CACHE_UPDATED_AT);
  $("#provider-services-cache").text(_cache);
  $("#ps-provider-more").toggle(PS_RENDERED < PS_FILTERED.length);
  $("#bulk-select-all-services").prop("checked", false);
  psUpdateBulkButton();
}

function psUpdateBulkButton(){
  var _count = Object.keys(PS_SELECTED).length;
  $("#bulk-add-services-btn .bulk-selected-count").text(_count);
  $("#bulk-add-services-btn").prop("disabled", _count == 0);
}

function psSyncSelectedFromDom(){
  var _seen = {};
  $(".bulk-service-checkbox").each(function(){
    var _cb = $(this), _sid = String(_cb.data("serviceid"));
    _seen[_sid] = true;
    if (_cb.is(":checked") && !PS_SELECTED[_sid]) {
      if (Object.keys(PS_SELECTED).length >= 10) {
        _cb.prop("checked", false);
        return;
      }
      PS_SELECTED[_sid] = {
        serviceid: _sid, name: _cb.data("name"), category: _cb.data("category"),
        min: _cb.data("min"), max: _cb.data("max"), rate: _cb.data("rate"),
        type: _cb.data("type"), api_provider_id: _cb.data("api_provider_id")
      };
    } else if (!_cb.is(":checked")) {
      delete PS_SELECTED[_sid];
    }
  });
  psUpdateBulkButton();
}

function psLoadList(){
  var _select = $("#ps-provider-select"),
      _id = _select.val();
  if (!_id) return;
  PS_SELECTED = {};
  pageOverlay.show();
  $("#result_ajaxSearch").html('<div class="col-12 text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="text-muted mt-2"><?php echo lang("loading_provider_services"); ?></div></div>');
  var _action = _select.data("json-url") + _id;
  $.post(_action, $.param({token: token}), function(_result){
    pageOverlay.hide();
    if (is_json(_result)) _result = JSON.parse(_result);
    if (!_result || _result.status !== "success" || !$.isArray(_result.services)) {
      $("#result_ajaxSearch").html('<div class="col-12"><div class="alert alert-danger">' + psEsc((_result && _result.message) || "Erro ao carregar a lista do fornecedor") + '</div></div>');
      return;
    }
    PS_ALL_SERVICES = _result.services;
    PS_API_PROVIDER_ID = _result.api_id || "";
    PS_CACHE_UPDATED_AT = _result.cache_updated_at || 0;
    psRenderShell();
    psBuildCategoryFilter();
    psApplyFilters();
  }).fail(function(){
    pageOverlay.hide();
    $("#result_ajaxSearch").html('<div class="col-12"><div class="alert alert-danger">Erro ao carregar a lista do fornecedor</div></div>');
  });
}

$(document).on("change", "#ps-provider-select", function(){
  psLoadList();
});

$(document).on("input", "#provider-services-search", function(){
  clearTimeout(psSearchTimer);
  psSearchTimer = setTimeout(psApplyFilters, 250);
});

$(document).on("change", "#provider-services-category-filter", function(){
  psApplyFilters();
});

$(document).on("click", "#sort-services-cheapest", function(){
  PS_FILTERED.sort(function(a, b){ return (parseFloat(a.rate) || 0) - (parseFloat(b.rate) || 0); });
  PS_RENDERED = 0;
  psRenderRows(true);
});

$(document).on("click", "#ps-provider-more", function(){
  psRenderRows(false);
});

$(document).on("change", ".bulk-service-checkbox", function(){
  var _cb = $(this), _sid = String(_cb.data("serviceid"));
  if (_cb.is(":checked")) {
    if (!PS_SELECTED[_sid]) {
      if (Object.keys(PS_SELECTED).length >= 10) {
        _cb.prop("checked", false);
        notify("Selecione no máximo 10 serviços por vez", "error");
        return;
      }
      PS_SELECTED[_sid] = {
        serviceid: _sid, name: _cb.data("name"), category: _cb.data("category"),
        min: _cb.data("min"), max: _cb.data("max"), rate: _cb.data("rate"),
        type: _cb.data("type"), api_provider_id: _cb.data("api_provider_id")
      };
    }
  } else {
    delete PS_SELECTED[_sid];
  }
  // O handler do general.js roda depois deste e reescreve o contador a
  // partir dos checkboxes visíveis; corrige a contagem pelo mapa (que
  // inclui seleções fora da página atual) logo em seguida.
  setTimeout(psUpdateBulkButton, 0);
});

$(document).on("change", "#bulk-select-all-services", function(){
  // O handler do general.js marca/desmarca os checkboxes visíveis; este
  // sincroniza o mapa logo depois.
  setTimeout(psSyncSelectedFromDom, 50);
});

// CKEditor só no modal de adicionar serviço, carregado na primeira
// abertura — sem o peso de 420 KB no carregamento da lista.
$(document).on("shown.bs.modal", "#modal-add-service", function(){
  if (typeof CKEDITOR === "undefined") {
    $.getScript("<?php echo BASE; ?>assets/plugins/ckeditor/ckeditor.js", function(){
      if (typeof CKEDITOR !== "undefined" && !CKEDITOR.instances.editor) CKEDITOR.replace("editor", {height: 100});
    });
  } else if (!CKEDITOR.instances.editor) {
    CKEDITOR.replace("editor", {height: 100});
  }
});
</script>

