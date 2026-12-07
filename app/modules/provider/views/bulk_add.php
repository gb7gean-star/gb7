<section class="page-title">
  <div class="row justify-content-between">
    <div class="col-md-6">
      <h1 class="page-title">
        <?php echo lang("bulk_add_mass_services"); ?>
      </h1>
    </div>
  </div>
</section>

<div id="bulk-add-page">
  <div class="card">
    <div class="card-header">
      <h3 class="card-title">Fornecedor</h3>
    </div>
    <div class="card-body">
      <div class="row">
        <div class="col-md-6">
          <select id="bulk-add-provider" class="form-control" data-url="<?php echo cn($module."/ajax_get_services_list_by_api/"); ?>" data-json-url="<?php echo cn($module."/ajax_get_services_list_json/"); ?>">
            <option value="">Escolha o fornecedor</option>
            <?php
              if (!empty($api_lists)) {
                foreach ($api_lists as $row) {
            ?>
            <option value="<?php echo strip_tags($row->ids); ?>" <?php if (!empty($default_api_ids) && $row->ids == $default_api_ids) echo 'selected'; ?>><?php echo strip_tags($row->name); ?></option>
            <?php }}?>
          </select>
        </div>
        <div class="col-md-6 d-flex align-items-end mt-2 mt-md-0">
          <button type="button" id="bulk-refresh-provider-list" class="btn btn-outline-secondary">
            <i class="fe fe-refresh-cw"></i> <?php echo lang("refresh_provider_list"); ?>
          </button>
        </div>
      </div>
    </div>
  </div>

  <div class="row mt-3" id="result_ajaxSearch">
    <?php if (!empty($default_api_ids)) { ?>
    <div class="col-12 text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="text-muted mt-2"><?php echo lang("loading_provider_services"); ?></div></div>
    <?php } else { echo Modules::run("blocks/empty_data"); } ?>
  </div>

  <div class="card mt-3">
    <div class="card-header">
      <h3 class="card-title"><?php echo lang("selected_services"); ?> (<span id="bulk-new-count">0</span>/50)</h3>
      <div class="ml-auto d-flex align-items-center">
        <label class="mb-0 mr-2" for="bulk-new-margin" title="<?php echo lang("margin_percent_hint_cost"); ?>"><?php echo lang("margin_percent"); ?></label>
        <input type="number" id="bulk-new-margin" class="form-control form-control-sm mr-3" style="width: 80px;" value="100" min="0" max="10000" step="1" title="<?php echo lang("margin_percent_hint_cost"); ?>">
        <label class="mb-0 mr-2" for="bulk-new-discount" title="<?php echo lang("discount_percent_hint"); ?>"><?php echo lang("discount_percent"); ?></label>
        <input type="number" id="bulk-new-discount" class="form-control form-control-sm mr-3" style="width: 80px;" value="0" min="0" max="100" step="1" title="<?php echo lang("discount_percent_hint"); ?>">
        <button type="button" id="bulk-new-add-btn" class="btn btn-primary btn-sm" data-url="<?php echo cn($module."/ajax_bulk_add_services_new"); ?>" disabled>
          <i class="fe fe-plus-square"></i> Adicionar selecionados
        </button>
      </div>
    </div>
    <div class="card-body">
      <small class="form-text text-muted d-block mb-2"><?php echo lang("choose_network_category_hint"); ?></small>
      <div class="table-responsive">
        <table class="table table-hover table-bordered table-vcenter card-table">
          <thead>
            <tr>
              <th>ID</th>
              <th>Serviço</th>
              <th>Taxa (R$)</th>
              <th><?php echo lang("network"); ?></th>
              <th>Categoria do site</th>
              <th><?php echo lang("base_price"); ?></th>
              <th><?php echo lang("final_price"); ?></th>
              <th></th>
            </tr>
          </thead>
          <tbody id="bulk-new-selected-body">
            <tr class="bulk-new-empty"><td colspan="8" class="text-center text-muted"><?php echo lang("no_services_selected"); ?></td></tr>
          </tbody>
        </table>
      </div>
      <div id="bulk-new-result" class="mt-2"></div>
    </div>
  </div>

  <div class="card mt-3">
    <div class="card-header">
      <h3 class="card-title"><?php echo lang("checkout_description"); ?></h3>
    </div>
    <div class="card-body">
      <textarea id="checkout-description-text" rows="4" class="form-control"><?php echo htmlspecialchars($checkout_description, ENT_QUOTES, 'UTF-8'); ?></textarea>
      <small class="form-text text-muted"><?php echo lang("checkout_description_hint"); ?></small>
      <button type="button" id="save-checkout-description-btn" class="btn btn-primary mt-2" data-url="<?php echo cn($module."/ajax_save_checkout_description"); ?>">
        <i class="fe fe-save"></i> <?php echo lang("save_checkout_description"); ?>
      </button>
    </div>
  </div>

  <div class="mt-3">
    <button type="button" id="bulk-new-submit-all" class="btn btn-primary btn-lg btn-block">
      <i class="fe fe-send"></i> <?php echo lang("send_all"); ?>
    </button>
    <small class="form-text text-muted text-center"><?php echo lang("send_all_hint"); ?></small>
  </div>
</div>

<script>
var BULK_NETWORKS = <?php echo json_encode($categories_by_social_network); ?>;

function bulkNewNetworks(){
  var _out = [];
  $.each(BULK_NETWORKS, function(i, _net){
    _out.push({id: parseInt(_net.id, 10), name: _net.name});
  });
  return _out;
}

function bulkNewCategoriesByNetwork(_networkId){
  var _out = [];
  $.each(BULK_NETWORKS, function(i, _net){
    if (parseInt(_net.id, 10) !== _networkId) return;
    $.each(_net.categories || [], function(j, _cat){
      _out.push({id: parseInt(_cat.id, 10), name: _cat.name});
    });
  });
  return _out;
}

function bulkNewGuessNetwork(_providerCategory){
  var _c = (_providerCategory || "").toLowerCase();
  if (_c.indexOf("tiktok") !== -1 || _c.indexOf("tik tok") !== -1) return 2;
  return 1;
}

function bulkNewMoney(_v){
  return "R$ " + (parseFloat(_v) || 0).toFixed(2).replace(".", ",");
}

function bulkNewRecalcRow(_row){
  var _rate = parseFloat(_row.data("rate")) || 0,
      _margin = parseFloat($("#bulk-new-margin").val()),
      _discount = parseFloat($("#bulk-new-discount").val()),
      _min = parseInt(_row.data("min"), 10) || 0,
      _max = parseInt(_row.data("max"), 10) || 0;
  if (isNaN(_margin) || _margin < 0) _margin = 100;
  if (isNaN(_discount) || _discount < 0) _discount = 0;
  if (_discount > 100) _discount = 100;
  // Preço base com lucro de verdade: custo = taxa (por 1000) x qtd/1000
  var _baseQty = 100;
  if (_min > 0 && _baseQty < _min) _baseQty = _min;
  if (_max > 0 && _baseQty > _max) _baseQty = _max;
  var _base = Math.round(_rate * (_baseQty / 1000) * (1 + _margin / 100) * 100) / 100;
  if (_base <= 0) _base = 0.01;
  var _final = Math.round(_base * (1 - _discount / 100) * 100) / 100;
  if (_final <= 0) _final = 0.01;
  _row.find(".bulk-new-base-price").text(bulkNewMoney(_base));
  _row.find(".bulk-new-final-price").text(bulkNewMoney(_final));
  var _sid = _row.data("serviceid");
  $('tr[data-preview-for="' + _sid + '"]').find(".bulk-new-packages-preview").text(bulkNewPackagesPreview(_row));
}

function bulkNewRecalcAll(){
  $("#bulk-new-selected-body tr[data-serviceid]").each(function(){
    bulkNewRecalcRow($(this));
  });
}

// Prévia dos 10 pacotes do serviço (base, base+200, ..., base+1800),
// com preço final (desconto aplicado), igual ao servidor. Quantidades
// fora do min/max do fornecedor são ajustadas; repetidas são omitidas.
function bulkNewPackagesPreview(_row){
  var _rate = parseFloat(_row.data("rate")) || 0,
      _margin = parseFloat($("#bulk-new-margin").val()),
      _discount = parseFloat($("#bulk-new-discount").val()),
      _min = parseInt(_row.data("min"), 10) || 0,
      _max = parseInt(_row.data("max"), 10) || 0;
  if (isNaN(_margin) || _margin < 0) _margin = 100;
  if (isNaN(_discount) || _discount < 0) _discount = 0;
  if (_discount > 100) _discount = 100;
  var _baseQty = 100;
  if (_min > 0 && _baseQty < _min) _baseQty = _min;
  if (_max > 0 && _baseQty > _max) _baseQty = _max;
  var _seen = {}, _parts = [];
  for (var i = 0; i < 10; i++) {
    var _qty = _baseQty + 200 * i;
    if (_min > 0 && _qty < _min) _qty = _min;
    if (_max > 0 && _qty > _max) _qty = _max;
    if (_seen[_qty]) continue;
    _seen[_qty] = true;
    // Preço com lucro de verdade: taxa (por 1000) x qtd/1000 x (1 + margem/100)
    var _price = Math.round(_rate * (_qty / 1000) * (1 + _margin / 100) * 100) / 100;
    if (_price <= 0) _price = 0.01;
    var _final = Math.round(_price * (1 - _discount / 100) * 100) / 100;
    if (_final <= 0) _final = 0.01;
    _parts.push(_qty + " → " + bulkNewMoney(_final));
  }
  return _parts.length + (_parts.length === 1 ? " pacote: " : " pacotes: ") + _parts.join(" · ");
}

function bulkNewFillCategory(_select, _networkId){
  var _cats = bulkNewCategoriesByNetwork(_networkId),
      _html = "";
  $.each(_cats, function(i, _cat){
    _html += '<option value="' + _cat.id + '">' + $("<div>").text(_cat.name).html() + "</option>";
  });
  if (_html === "") _html = '<option value="">Nenhuma categoria</option>';
  _select.html(_html);
}

// Lista do fornecedor em JSON + paginação no cliente: a versão HTML com
// 2.359 linhas (~4,2 MB) levava ~70s para aparecer no navegador (o
// servidor responde em ~0,3s; o tempo ia todo para o navegador inserir
// ~80 mil nós no DOM + carregar/executar o CKEditor embutido). Agora o
// JSON tem ~450 KB e só as primeiras 100 linhas são renderizadas; busca,
// filtro e ordenação rodam sobre o array em memória e a seleção fica num
// mapa persistente (sobrevive a re-renderizações e recargas da lista).
var BULK_ALL_SERVICES = [];
var BULK_FILTERED = [];
var BULK_RENDERED = 0;
var BULK_PAGE_SIZE = 100;
var BULK_SELECTED = {}; // serviceId -> {serviceid, name, category, min, max, rate, type, api_provider_id}
var BULK_API_PROVIDER_ID = "";
var BULK_CACHE_UPDATED_AT = 0;
var BULK_MAX_SELECT = 50; // o servidor corta o lote em 50 (ajax_bulk_add_services_new)
var bulkNewSearchTimer = null;

function bulkNewEsc(_s){
  return $("<div>").text(_s == null ? "" : _s).html();
}

function bulkNewTruncate(_s, _max){
  _s = _s || "";
  if (_s.length > _max) return _s.substring(0, _max - 3) + "...";
  return _s;
}

function bulkNewFormatCacheDate(_ts){
  if (!_ts) return "";
  var _d = new Date(_ts * 1000);
  function _p(_n){ return (_n < 10 ? "0" : "") + _n; }
  return _p(_d.getDate()) + "/" + _p(_d.getMonth() + 1) + "/" + _d.getFullYear() + " " + _p(_d.getHours()) + ":" + _p(_d.getMinutes());
}

function bulkNewServiceData(_cb){
  return {
    serviceid: String(_cb.data("serviceid")),
    name: _cb.data("name"),
    category: _cb.data("category"),
    min: _cb.data("min"),
    max: _cb.data("max"),
    rate: _cb.data("rate"),
    type: _cb.data("type"),
    api_provider_id: _cb.data("api_provider_id")
  };
}

function bulkNewSetChecked(_cb, _on){
  var _d = bulkNewServiceData(_cb), _sid = _d.serviceid;
  if (_on) {
    if (!BULK_SELECTED[_sid]) {
      if (Object.keys(BULK_SELECTED).length >= BULK_MAX_SELECT) {
        _cb.prop("checked", false);
        notify("Máximo de 50 serviços por lote", "error");
        return;
      }
      BULK_SELECTED[_sid] = _d;
    }
  } else {
    delete BULK_SELECTED[_sid];
  }
}

function bulkNewRenderShell(){
  var _html = '<div class="col-12">'
    + '<div class="card">'
    + '<div class="card-header"><h3 class="card-title"><?php echo lang("Lists"); ?></h3></div>'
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
    + '<table class="table table-hover table-bordered table-outline table-vcenter card-table"><thead><tr>'
    + '<th class="text-center w-1"><input type="checkbox" id="bulk-select-all-services" title="<?php echo lang("select_all_services"); ?>"></th>'
    + '<th class="text-center w-1"><?php echo lang("No_"); ?></th>'
    + '<th>ID</th><th><?php echo lang("Name"); ?></th><th><?php echo lang("Category"); ?></th><th><?php echo lang("rate_per_1000"); ?></th><th><?php echo lang("min__max_order"); ?></th><th>Type</th>'
    + '</tr></thead><tbody id="bulk-provider-rows"></tbody></table>'
    + '</div>'
    + '<div class="card-footer text-center"><button type="button" id="bulk-provider-more" class="btn btn-outline-primary btn-sm">Mostrar mais</button></div>'
    + '</div></div>';
  $("#result_ajaxSearch").html(_html);
}

function bulkNewBuildCategoryFilter(){
  var _cats = [], _seen = {};
  $.each(BULK_ALL_SERVICES, function(i, s){
    var _c = s.category || "";
    if (_c !== "" && !_seen[_c]) { _seen[_c] = true; _cats.push(_c); }
  });
  _cats.sort(function(a, b){ return a.toLowerCase().localeCompare(b.toLowerCase()); });
  var _sel = $("#provider-services-category-filter");
  if (!_sel.length) return;
  var _cur = _sel.val() || "";
  _sel.empty().append('<option value=""><?php echo lang("all_categories"); ?></option>');
  $.each(_cats, function(i, c){ _sel.append('<option value="' + bulkNewEsc(c) + '">' + bulkNewEsc(c) + '</option>'); });
  _sel.val(_cur);
}

function bulkNewRowHtml(_s, _i){
  var _checked = BULK_SELECTED[_s.service] ? " checked" : "";
  return '<tr class="tr_' + bulkNewEsc(_s.service) + '" data-category="' + bulkNewEsc(_s.category) + '">'
    + '<td class="text-center"><input type="checkbox" class="bulk-service-checkbox" data-serviceid="' + bulkNewEsc(_s.service) + '" data-category="' + bulkNewEsc(_s.category) + '" data-name="' + bulkNewEsc(_s.name) + '" data-min="' + bulkNewEsc(_s.min) + '" data-max="' + bulkNewEsc(_s.max) + '" data-rate="' + bulkNewEsc(_s.rate) + '" data-type="' + bulkNewEsc(_s.type) + '" data-api_provider_id="' + BULK_API_PROVIDER_ID + '"' + _checked + '></td>'
    + '<td class="text-center text-muted">' + (_i + 1) + '</td>'
    + '<td><div class="title">' + bulkNewEsc(_s.service) + '</div></td>'
    + '<td><span title="' + bulkNewEsc(_s.name) + '">' + bulkNewEsc(bulkNewTruncate(_s.name, 60)) + '</span></td>'
    + '<td><span title="' + bulkNewEsc(_s.category) + '">' + bulkNewEsc(bulkNewTruncate(_s.category, 30)) + '</span></td>'
    + '<td>' + bulkNewEsc(_s.rate) + '</td>'
    + '<td>' + bulkNewEsc(_s.min) + ' / ' + bulkNewEsc(_s.max) + '</td>'
    + '<td>' + bulkNewEsc(_s.type) + '</td></tr>';
}

function bulkNewApplyFilters(){
  var _q = ($("#provider-services-search").val() || "").toLowerCase(),
      _cat = $("#provider-services-category-filter").val() || "";
  BULK_FILTERED = [];
  $.each(BULK_ALL_SERVICES, function(i, s){
    if (_cat !== "" && (s.category || "") !== _cat) return;
    if (_q !== "" && (s.name || "").toLowerCase().indexOf(_q) === -1 && String(s.service).toLowerCase().indexOf(_q) === -1) return;
    BULK_FILTERED.push(s);
  });
  BULK_RENDERED = 0;
  bulkNewRenderRows(true);
}

function bulkNewRenderRows(_reset){
  var _tbody = $("#bulk-provider-rows");
  if (!_tbody.length) return;
  if (_reset) _tbody.empty();
  var _slice = BULK_FILTERED.slice(BULK_RENDERED, BULK_RENDERED + BULK_PAGE_SIZE),
      _html = "";
  $.each(_slice, function(i, s){ _html += bulkNewRowHtml(s, BULK_RENDERED + i); });
  _tbody.append(_html);
  BULK_RENDERED += _slice.length;
  $("#provider-services-count").text(BULK_FILTERED.length + " de " + BULK_ALL_SERVICES.length + " serviços");
  var _cache = "";
  if (BULK_CACHE_UPDATED_AT) _cache = "<?php echo lang("provider_list_cached_at"); ?> " + bulkNewFormatCacheDate(BULK_CACHE_UPDATED_AT);
  $("#provider-services-cache").text(_cache);
  $("#bulk-provider-more").toggle(BULK_RENDERED < BULK_FILTERED.length);
  $("#bulk-select-all-services").prop("checked", false);
}

function bulkNewRebuildSelected(){
  var _body = $("#bulk-new-selected-body"),
      _existing = {};
  _body.find("tr[data-serviceid]").each(function(){
    var _r = $(this);
    _existing[_r.data("serviceid")] = {
      network: _r.find(".bulk-new-network").val(),
      cate_id: _r.find(".bulk-new-category").val()
    };
  });
  _body.empty();
  var _ids = Object.keys(BULK_SELECTED);
  $("#bulk-new-count").text(_ids.length);
  $("#bulk-new-add-btn").prop("disabled", _ids.length === 0);
  if (_ids.length === 0) {
    _body.html('<tr class="bulk-new-empty"><td colspan="8" class="text-center text-muted"><?php echo lang("no_services_selected"); ?></td></tr>');
    return;
  }
  $.each(_ids, function(i, _sid){
    var _s = BULK_SELECTED[_sid],
        _name = _s.name,
        _cat = _s.category || "",
        _rate = parseFloat(_s.rate) || 0,
        _prev = _existing[_sid] || {},
        _network = _prev.network ? parseInt(_prev.network, 10) : bulkNewGuessNetwork(_cat);
    var _row = $('<tr data-serviceid="' + _sid + '" data-rate="' + _rate + '" data-name="' + bulkNewEsc(_name) + '" data-category="' + bulkNewEsc(_cat) + '" data-min="' + _s.min + '" data-max="' + _s.max + '" data-type="' + bulkNewEsc(_s.type) + '" data-api_provider_id="' + _s.api_provider_id + '">'
      + '<td>' + _sid + '</td>'
      + '<td>' + bulkNewEsc(_name) + '</td>'
      + '<td>' + _rate + '</td>'
      + '<td><select class="form-control form-control-sm bulk-new-network"></select></td>'
      + '<td><select class="form-control form-control-sm bulk-new-category"></select></td>'
      + '<td class="bulk-new-base-price"></td>'
      + '<td class="bulk-new-final-price"></td>'
      + '<td><button type="button" class="btn btn-sm btn-outline-danger bulk-new-remove" title="Remover">×</button></td>'
      + '</tr>');
    var _netSelect = _row.find(".bulk-new-network");
    $.each(bulkNewNetworks(), function(i, _net){
      _netSelect.append('<option value="' + _net.id + '"' + (_net.id === _network ? ' selected' : '') + '>' + bulkNewEsc(_net.name) + '</option>');
    });
    bulkNewFillCategory(_row.find(".bulk-new-category"), _network);
    if (_prev.cate_id) _row.find(".bulk-new-category").val(_prev.cate_id);
    _body.append(_row);
    _body.append('<tr data-preview-for="' + _sid + '"><td colspan="8" class="small text-muted bulk-new-packages-preview"></td></tr>');
    bulkNewRecalcRow(_row);
  });
}

function bulkNewLoadList(_refresh){
  var _select = $("#bulk-add-provider"),
      _id = _select.val();
  if (!_id) return;
  pageOverlay.show();
  $("#result_ajaxSearch").html('<div class="col-12 text-center py-5"><div class="spinner-border text-primary" role="status"></div><div class="text-muted mt-2"><?php echo lang("loading_provider_services"); ?></div></div>');
  var _action = _select.data("json-url") + _id;
  $.post(_action, $.param({token: token, refresh: _refresh ? 1 : 0}), function(_result){
    pageOverlay.hide();
    if (is_json(_result)) _result = JSON.parse(_result);
    if (!_result || _result.status !== "success" || !$.isArray(_result.services)) {
      $("#result_ajaxSearch").html('<div class="col-12"><div class="alert alert-danger">' + bulkNewEsc((_result && _result.message) || "Erro ao carregar a lista do fornecedor") + '</div></div>');
      return;
    }
    BULK_ALL_SERVICES = _result.services;
    BULK_API_PROVIDER_ID = _result.api_id || "";
    BULK_CACHE_UPDATED_AT = _result.cache_updated_at || 0;
    if (_refresh) {
      if (_result.refresh_result === "updated") notify("<?php echo lang("provider_list_updated"); ?>", "success");
      else if (_result.refresh_result === "stale") notify("<?php echo lang("provider_list_cache_stale"); ?>", "warning");
      else if (_result.refresh_result === "error") notify("Erro ao atualizar a lista do fornecedor", "error");
    }
    bulkNewRenderShell();
    bulkNewBuildCategoryFilter();
    bulkNewApplyFilters();
    bulkNewRebuildSelected();
  }).fail(function(){
    pageOverlay.hide();
    $("#result_ajaxSearch").html('<div class="col-12"><div class="alert alert-danger">Erro ao carregar a lista do fornecedor</div></div>');
  });
}

$(document).on("click", "#bulk-refresh-provider-list", function(){
  bulkNewLoadList(true);
});

$(document).on("change", "#bulk-add-provider", function(){
  bulkNewLoadList();
});

$(document).on("input", "#provider-services-search", function(){
  clearTimeout(bulkNewSearchTimer);
  bulkNewSearchTimer = setTimeout(bulkNewApplyFilters, 250);
});

$(document).on("change", "#provider-services-category-filter", function(){
  bulkNewApplyFilters();
});

$(document).on("click", "#sort-services-cheapest", function(){
  BULK_FILTERED.sort(function(a, b){ return (parseFloat(a.rate) || 0) - (parseFloat(b.rate) || 0); });
  BULK_RENDERED = 0;
  bulkNewRenderRows(true);
});

$(document).on("click", "#bulk-provider-more", function(){
  bulkNewRenderRows(false);
});

$(document).on("change", ".bulk-service-checkbox", function(){
  bulkNewSetChecked($(this), $(this).is(":checked"));
  setTimeout(bulkNewRebuildSelected, 50);
});

$(document).on("change", "#bulk-select-all-services", function(){
  var _checked = $(this).is(":checked");
  $("#bulk-provider-rows .bulk-service-checkbox").each(function(){
    var _cb = $(this);
    if (_checked) {
      bulkNewSetChecked(_cb, true);
      _cb.prop("checked", !!BULK_SELECTED[String(_cb.data("serviceid"))]);
    } else {
      bulkNewSetChecked(_cb, false);
      _cb.prop("checked", false);
    }
  });
  bulkNewRebuildSelected();
});

$(document).on("change", ".bulk-new-network", function(){
  var _row = $(this).closest("tr"),
      _network = parseInt($(this).val(), 10);
  bulkNewFillCategory(_row.find(".bulk-new-category"), _network);
});

$(document).on("click", ".bulk-new-remove", function(){
  var _row = $(this).closest("tr"),
      _sid = String(_row.data("serviceid"));
  delete BULK_SELECTED[_sid];
  $('.bulk-service-checkbox[data-serviceid="' + _sid + '"]').prop("checked", false);
  bulkNewRebuildSelected();
});

$(document).on("input", "#bulk-new-margin, #bulk-new-discount", function(){
  bulkNewRecalcAll();
});

function bulkNewCollectServices(){
  var _rows = $("#bulk-new-selected-body tr[data-serviceid]");
  var _services = [], _api_provider_id = "";
  _rows.each(function(){
    var _r = $(this);
    _api_provider_id = _r.data("api_provider_id");
    _services.push({
      service_id: _r.data("serviceid"),
      name:       _r.data("name"),
      category:   _r.data("category"),
      min:        _r.data("min"),
      max:        _r.data("max"),
      rate:       _r.data("rate"),
      type:       _r.data("type"),
      cate_id:    _r.find(".bulk-new-category").val(),
      network:    _r.find(".bulk-new-network").val()
    });
  });
  return {services: _services, api_provider_id: _api_provider_id};
}

// Valida rede/categoria de cada servico selecionado. "0" e cate_id valido
// (categoria "Curtidas" tem id 0); so ""/vazio e invalido. Marca as linhas
// com problema e rola ate a primeira delas. Retorna a lista de invalidos.
function bulkNewValidateServices(_services){
  var _bad = [];
  $.each(_services, function(i, s){
    var _row = $('#bulk-new-selected-body tr[data-serviceid="' + s.service_id + '"]');
    _row.removeClass("table-danger");
    if (s.cate_id === "" || s.cate_id === null || s.cate_id === undefined
        || s.network === "" || s.network === null || s.network === undefined) {
      _row.addClass("table-danger");
      _bad.push(s);
    }
  });
  return _bad;
}

function bulkNewSaveDescription(_done){
  var _action = $("#save-checkout-description-btn").data("url"),
      _desc = $("#checkout-description-text").val();
  $.post(_action, $.param({token: token, description: _desc}), function(_result){
    var _ok = false;
    if (is_json(_result)) {
      _result = JSON.parse(_result);
      _ok = (_result.status === "success");
    }
    _done(_ok);
  }).fail(function(){ _done(false); });
}

function bulkNewAddServices(_services, _api_provider_id, _done){
  var _action = $("#bulk-new-add-btn").data("url"),
      _margin = $("#bulk-new-margin").val(),
      _discount = $("#bulk-new-discount").val();
  pageOverlay.show();
  $.post(_action, $.param({token: token, api_provider_id: _api_provider_id, margin: _margin, discount: _discount, services: _services}), function(_result){
    setTimeout(function(){ pageOverlay.hide(); }, 500);
    if (is_json(_result)) {
      _result = JSON.parse(_result);
      notify(_result.message, _result.status);
      var _html = '<div class="alert alert-' + (_result.status === "success" ? "success" : "danger") + '">' + $("<div>").text(_result.message).html() + '</div>';
      if (_result.details && _result.details.length) {
        _html += '<ul class="mb-0">';
        $.each(_result.details, function(i, d){
          if (d.reason && d.reason !== "Já existe") _html += '<li>' + $("<div>").text(d.name + " — " + d.reason).html() + '</li>';
        });
        _html += '</ul>';
      }
      $("#bulk-new-result").html(_html);
      if (_result.added > 0) {
        BULK_SELECTED = {};
        $(".bulk-service-checkbox:checked").prop("checked", false);
        $("#bulk-select-all-services").prop("checked", false);
        setTimeout(bulkNewRebuildSelected, 100);
      }
    } else {
      notify(_result, "error");
    }
    _done(_result);
  }).fail(function(){
    setTimeout(function(){ pageOverlay.hide(); }, 500);
    notify("Erro ao adicionar os serviços", "error");
    _done(null);
  });
}

// ENVIAR unico: valida primeiro (nada e salvo se houver erro), depois salva
// a descricao do checkout E adiciona os servicos selecionados.
function bulkNewSubmitAll(){
  var _collected = bulkNewCollectServices(),
      _services = _collected.services;
  if (_services.length === 0) {
    bulkNewSaveDescription(function(_ok){
      if (_ok) notify("<?php echo lang("description_saved_no_services"); ?>", "success");
      else notify("Erro ao salvar a descrição do checkout", "error");
    });
    return;
  }
  var _bad = bulkNewValidateServices(_services);
  if (_bad.length > 0) {
    var _firstBad = $('#bulk-new-selected-body tr[data-serviceid="' + _bad[0].service_id + '"]');
    if (_firstBad.length) {
      $("html, body").animate({scrollTop: _firstBad.offset().top - 120}, 300);
    }
    notify("<?php echo lang("choose_network_category_error"); ?>", "error");
    return;
  }
  bulkNewSaveDescription(function(_okDesc){
    if (!_okDesc) {
      notify("Erro ao salvar a descrição do checkout", "error");
      return;
    }
    bulkNewAddServices(_services, _collected.api_provider_id, function(_result){
      if (_result && _result.added > 0) {
        $("#bulk-new-result").prepend('<div class="alert alert-success">Descrição do checkout salva.</div>');
      }
    });
  });
}

$(document).on("click", "#bulk-new-add-btn, #bulk-new-submit-all", function(){
  bulkNewSubmitAll();
});

$(document).on("click", "#save-checkout-description-btn", function(){
  var _that = $(this),
      _action = _that.data("url"),
      _desc = $("#checkout-description-text").val();
  pageOverlay.show();
  $.post(_action, $.param({token: token, description: _desc}), function(_result){
    setTimeout(function(){ pageOverlay.hide(); }, 500);
    if (is_json(_result)) {
      _result = JSON.parse(_result);
      notify(_result.message, _result.status);
    } else {
      notify(_result, "error");
    }
  });
});

$(function(){
  if ($("#bulk-add-provider").val()) {
    bulkNewLoadList();
  }
});
</script>
