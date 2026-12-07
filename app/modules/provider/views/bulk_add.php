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
          <select id="bulk-add-provider" class="form-control" data-url="<?php echo cn($module."/ajax_get_services_list_by_api/"); ?>">
            <option value="">Escolha o fornecedor</option>
            <?php
              if (!empty($api_lists)) {
                foreach ($api_lists as $row) {
            ?>
            <option value="<?php echo strip_tags($row->ids); ?>" <?php if (!empty($default_api_ids) && $row->ids == $default_api_ids) echo 'selected'; ?>><?php echo strip_tags($row->name); ?></option>
            <?php }}?>
          </select>
        </div>
      </div>
    </div>
  </div>

  <div class="row mt-3" id="result_ajaxSearch">
    <?php echo Modules::run("blocks/empty_data"); ?>
  </div>

  <div class="card mt-3">
    <div class="card-header">
      <h3 class="card-title"><?php echo lang("selected_services"); ?> (<span id="bulk-new-count">0</span>/50)</h3>
      <div class="ml-auto d-flex align-items-center">
        <label class="mb-0 mr-2" for="bulk-new-margin" title="<?php echo lang("margin_percent_hint"); ?>"><?php echo lang("margin_percent"); ?></label>
        <input type="number" id="bulk-new-margin" class="form-control form-control-sm mr-3" style="width: 80px;" value="100" min="0" max="10000" step="1" title="<?php echo lang("margin_percent_hint"); ?>">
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
      _discount = parseFloat($("#bulk-new-discount").val());
  if (isNaN(_margin) || _margin < 0) _margin = 100;
  if (isNaN(_discount) || _discount < 0) _discount = 0;
  if (_discount > 100) _discount = 100;
  var _base = Math.round(_rate * (1 + _margin / 100) * 100) / 100;
  if (_base <= 0) _base = 0.01;
  var _final = Math.round(_base * (1 - _discount / 100) * 100) / 100;
  if (_final <= 0) _final = 0.01;
  _row.find(".bulk-new-base-price").text(bulkNewMoney(_base));
  _row.find(".bulk-new-final-price").text(bulkNewMoney(_final));
}

function bulkNewRecalcAll(){
  $("#bulk-new-selected-body tr[data-serviceid]").each(function(){
    bulkNewRecalcRow($(this));
  });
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
  var _checked = $(".bulk-service-checkbox:checked");
  $("#bulk-new-count").text(_checked.length);
  $("#bulk-new-add-btn").prop("disabled", _checked.length === 0);
  if (_checked.length === 0) {
    _body.html('<tr class="bulk-new-empty"><td colspan="8" class="text-center text-muted"><?php echo lang("no_services_selected"); ?></td></tr>');
    return;
  }
  _checked.each(function(){
    var _cb = $(this),
        _sid = _cb.data("serviceid"),
        _name = _cb.data("name"),
        _cat = _cb.data("category") || "",
        _rate = parseFloat(_cb.data("rate")) || 0,
        _prev = _existing[_sid] || {},
        _network = _prev.network ? parseInt(_prev.network, 10) : bulkNewGuessNetwork(_cat);
    var _row = $('<tr data-serviceid="' + _sid + '" data-rate="' + _rate + '" data-name="' + $("<div>").text(_name).html() + '" data-category="' + $("<div>").text(_cat).html() + '" data-min="' + _cb.data("min") + '" data-max="' + _cb.data("max") + '" data-type="' + _cb.data("type") + '" data-api_provider_id="' + _cb.data("api_provider_id") + '">'
      + '<td>' + _sid + '</td>'
      + '<td>' + $("<div>").text(_name).html() + '</td>'
      + '<td>' + _rate + '</td>'
      + '<td><select class="form-control form-control-sm bulk-new-network"></select></td>'
      + '<td><select class="form-control form-control-sm bulk-new-category"></select></td>'
      + '<td class="bulk-new-base-price"></td>'
      + '<td class="bulk-new-final-price"></td>'
      + '<td><button type="button" class="btn btn-sm btn-outline-danger bulk-new-remove" title="Remover">×</button></td>'
      + '</tr>');
    var _netSelect = _row.find(".bulk-new-network");
    $.each(bulkNewNetworks(), function(i, _net){
      _netSelect.append('<option value="' + _net.id + '"' + (_net.id === _network ? ' selected' : '') + '>' + $("<div>").text(_net.name).html() + '</option>');
    });
    bulkNewFillCategory(_row.find(".bulk-new-category"), _network);
    if (_prev.cate_id) _row.find(".bulk-new-category").val(_prev.cate_id);
    _body.append(_row);
    bulkNewRecalcRow(_row);
  });
}

function bulkNewLoadList(){
  var _select = $("#bulk-add-provider"),
      _id = _select.val();
  if (!_id) return;
  pageOverlay.show();
  var _action = _select.data("url") + _id;
  $.post(_action, $.param({token: token, bulk_page: 1}), function(_result){
    pageOverlay.hide();
    $("#result_ajaxSearch").html(_result);
    bulkNewRebuildSelected();
  });
}

$(document).on("change", "#bulk-add-provider", function(){
  bulkNewLoadList();
});

$(document).on("change", ".bulk-service-checkbox, #bulk-select-all-services", function(){
  setTimeout(bulkNewRebuildSelected, 50);
});

$(document).on("change", ".bulk-new-network", function(){
  var _row = $(this).closest("tr"),
      _network = parseInt($(this).val(), 10);
  bulkNewFillCategory(_row.find(".bulk-new-category"), _network);
});

$(document).on("click", ".bulk-new-remove", function(){
  var _row = $(this).closest("tr"),
      _sid = _row.data("serviceid");
  $('.bulk-service-checkbox[data-serviceid="' + _sid + '"]').prop("checked", false);
  bulkNewRebuildSelected();
});

$(document).on("input", "#bulk-new-margin, #bulk-new-discount", function(){
  bulkNewRecalcAll();
});

$(document).on("click", "#bulk-new-add-btn", function(){
  var _rows = $("#bulk-new-selected-body tr[data-serviceid]");
  if (_rows.length === 0) {
    notify("<?php echo lang("no_services_selected"); ?>", "error");
    return;
  }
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
  var _bad = _services.filter(function(s){ return !s.cate_id || !s.network; });
  if (_bad.length > 0) {
    notify("Escolha a rede e a categoria de cada serviço selecionado", "error");
    return;
  }
  var _that = $(this),
      _action = _that.data("url"),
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
        $(".bulk-service-checkbox:checked").prop("checked", false);
        $("#bulk-select-all-services").prop("checked", false);
        setTimeout(bulkNewRebuildSelected, 100);
      }
    } else {
      notify(_result, "error");
    }
  });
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
