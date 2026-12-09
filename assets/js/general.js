"use strict";

// Confirmacao de exclusao em janela propria (sem depender do confirm() nativo,
// que alguns navegadores/automacoes descartam sem mostrar). Usada pelos
// botoes de excluir do admin (.ajaxDeleteItem e .ajaxActionOptions).
function showConfirmModal(_message, _onConfirm) {
    $("#sg-confirm-overlay").remove();
    var _html = '<div id="sg-confirm-overlay" style="position:fixed;inset:0;background:rgba(15,23,42,.5);z-index:9999;display:flex;align-items:center;justify-content:center;padding:16px;">'
        + '<div style="background:#ffffff;border-radius:20px;max-width:380px;width:100%;padding:24px;box-shadow:0 20px 50px rgba(15,23,42,.25);">'
        + '<h3 style="margin:0 0 8px;font-size:18px;font-weight:700;color:#0F172A;">Excluir?</h3>'
        + '<p style="margin:0 0 20px;font-size:14px;line-height:1.5;color:#475569;">' + _message + '</p>'
        + '<div style="display:flex;gap:8px;justify-content:flex-end;">'
        + '<button type="button" id="sg-confirm-cancel" style="padding:10px 18px;border-radius:12px;border:1px solid #E2E8F0;background:#ffffff;color:#334155;font-weight:700;cursor:pointer;">Cancelar</button>'
        + '<button type="button" id="sg-confirm-ok" style="padding:10px 18px;border-radius:12px;border:0;background:#DC2626;color:#ffffff;font-weight:700;cursor:pointer;">Excluir</button>'
        + '</div></div></div>';
    $("body").append(_html);
    $("#sg-confirm-cancel").on("click", function(){ $("#sg-confirm-overlay").remove(); });
    $("#sg-confirm-overlay").on("click", function(e){ if(e.target === this){ $(this).remove(); } });
    $("#sg-confirm-ok").on("click", function(){ $("#sg-confirm-overlay").remove(); _onConfirm(); });
}

function General(){
    var self= this;
    this.init = function(){
        self.generalOption();
        self.uploadSettings();
        self.scriptLicense();
        self.services();
        self.checkout();
        self.blogs();
        self.apiProviders();
        if ($(".navbar-side").length > 0) {
            self.menuOption();
        }
    };

    this.menuOption = function(){
        const ps1 = new PerfectScrollbar('.navbar-side .scroll-bar', {
            wheelSpeed: 1,
            wheelPropagation: true,
            minScrollbarLength: 10,
            suppressScrollX: true
        });

        $(document).on("click", ".mobile-menu", function(){
            var _that = $(".navbar.navbar-side");
            if (_that.hasClass('navbar-folded')) {
                _that.removeClass('navbar-folded');
            }
            _that.toggleClass("active");
        });
    }

    this.blogs = function(){
        $(document).on('click', '.upload-image', function(){
            var url = PATH + "file_manager/upload_files",
                _that = $(this),
                _closest_div = _that.closest('div');
            $('.upload-image').fileupload({
                url: url,
                formData: {token:token, encrypt_name: 0, folder: 'blogs'},
                dataType: 'json',
                done: function (e, data) {
                if (data.result.status == "success") {
                  _img_link = data.result.link;
                  _closest_div.children('input').val(_img_link);
                }
              },
            });
        });
    }

    this.checkout = function(){
        $(document).on("submit", ".actionCheckoutForm", function(){
            // Trava contra duplo clique/Enter: sem ela, 2 submits criavam
            // 2 pagamentos Pix (e 2 transações) no checkout/process.
            if ($(this).data('submitting')) { return false; }
            $(this).data('submitting', true);
            $(".actionCheckoutForm .btn-submit").addClass('btn-loading').prop('disabled', true);
            $(".checkout-wrap .card .slider-body").addClass('d-none');
            alertMessage.hide();
            event.preventDefault();
            var _that       = $(this),
                _action     = PATH + '/checkout/process',
                _data       = _that.serialize();
                _data       = _data + '&' + $.param({token:token});
            $.post(_action, _data, function(_result){
                if (is_json(_result)) {
                    _result = JSON.parse(_result);
                    setTimeout(function(){
                        if (_result.status == 'error') {
                            alertMessage.show(_result.message, _result.status);
                        }  
                        if (_result.status == 'success') {
                            $(".alert-message").addClass('d-none');
                            $(".alert-message .content").html('');
                        }
                        $(".actionCheckoutForm .btn-submit").removeClass('btn-loading').prop('disabled', false);
                        _that.data('submitting', false);
                        $(".checkout-wrap .card .slider-body").removeClass('d-none');
                    }, 1500)
                }else{
                    $(".form-content").html(_result);
                }
            })
            return false;
        })
    }

    this.services = function(){

        $(document).on('click', '.check-all', function(){
            var _that      = $(this),
                _checkName = _that.data('name');
            $('.'+_checkName+'').prop('checked', this.checked);
        })

        $(document).on("change", ".ajaxChangeServiceType", function(){
            event.preventDefault();
            var _that   = $(this),
                _type    = _that.val();
            switch(_type) {
              case "default":
                $("#add_edit_service .dripfeed-form").removeClass("d-none");
                break;  
              default:
                $("#add_edit_service .dripfeed-form").addClass("d-none");
                break;
            }
        })

        $(document).on("click", ".ajaxActionOptions" , function(e){
            e.preventDefault();
            var _that       = $(this),
                _type       = _that.data("type"),
                _action     = _that.attr("href"),
                _form       = _that.closest('form'),
                _ids        = _form.serialize(),
                _data       = _ids + '&' +$.param({token:token, type:_type});

            var _doAction = function(){
                pageOverlay.show();
                $.post( _action, _data, function(_result){
                    setTimeout(function () {
                        pageOverlay.hide();
                        notify(_result.message, _result.status);
                        if (_result.status == 'success') {
                            var _redirect = '';
                            reloadPage(_redirect);
                        }
                    }, 2000);
                },'json')
            };

            if ((_type == 'delete' || _type == 'all_deactive' || _type == 'clear_all')) {
                showConfirmModal('Tem certeza que deseja excluir os itens selecionados? Esta ação não pode ser desfeita.', _doAction);
                return;
            }

            _doAction();
        }) 
    }

    this.scriptLicense = function(){
        $(document).on("click", ".ajaxUpgradeVersion", function(){
            pageOverlay.show();
            event.preventDefault();
            var _that   = $(this),
                _action = _that.attr("href"),
                _data   = $.param({token:token});
            $.post(_action, _data, function(_result){
                setTimeout(function () {
                    pageOverlay.hide();
                    notify(_result.message, _result.status);
                    if (_result.status == 'success') {
                        var _redirect = '';
                        reloadPage(_redirect);
                    }
                }, 2000);
            },'json')
        })
    }

    this.apiProviders = function(){
        /*----------  Add a service from API provider  ----------*/
        $(document).on("click", ".ajaxAddService", function(){
            event.preventDefault();
            var _that               = $(this),
                _serviceid          = _that.data("serviceid"),
                _name               = _that.data("name"),
                _min                = _that.data("min"),
                _max                = _that.data("max"),
                _original_price     = _that.data("rate"),
                _dripfeed           = _that.data("dripfeed"),
                _api_provider_id    = _that.data("api_provider_id"),
                _type               = _that.data("type"),
                _service_desc       = _that.data("service_desc");
            
            $("#modal-add-service input[name=dripfeed]").val(_dripfeed);
            $("#modal-add-service input[name=service_id]").val(_serviceid);
            $("#modal-add-service input[name=name]").val(_name);
            $("#modal-add-service input[name=min]").val(_min);
            $("#modal-add-service input[name=max]").val(_max);
            $("#modal-add-service input[name=original_price]").val(_original_price);
            $("#modal-add-service input[name=api_provider_id]").val(_api_provider_id);
            $("#modal-add-service input[name=type]").val(_type);
            $("#modal-add-service textarea[name=service_desc]").val(_service_desc);
            $('#modal-add-service').modal('show');
        })

        /*----------  Add multiple services from API provider (bulk, max 10)  ----------*/
        $(document).on("change", ".bulk-service-checkbox", function(){
            var _maxBulk = $("#bulk-add-page").length ? 50 : 10;
            if ($(".bulk-service-checkbox:checked").length > _maxBulk) {
                $(this).prop("checked", false);
                notify("Selecione no máximo " + _maxBulk + " serviços por vez", "error");
            }
            var _checked = $(".bulk-service-checkbox:checked").length;
            $("#bulk-add-services-btn .bulk-selected-count").text(_checked);
            $("#bulk-add-services-btn").prop("disabled", _checked == 0);
        })

        $(document).on("change", "#bulk-select-all-services", function(){
            var _checked = $(this).is(":checked");
            $(".bulk-service-checkbox:visible").prop("checked", _checked);
            var _maxBulk = $("#bulk-add-page").length ? 50 : 10;
            if (_checked && $(".bulk-service-checkbox:checked").length > _maxBulk) {
                $(".bulk-service-checkbox:visible").slice(_maxBulk).prop("checked", false);
                notify("Selecione no máximo " + _maxBulk + " serviços por vez", "error");
            }
            var _count = $(".bulk-service-checkbox:checked").length;
            $("#bulk-add-services-btn .bulk-selected-count").text(_count);
            $("#bulk-add-services-btn").prop("disabled", _count == 0);
        })

        /*----------  Buscar/filtrar serviços do fornecedor por nome, categoria ou ID  ----------*/
        /* Só vale para a lista antiga em HTML (/provider/services), que usa a
           tabela .services-list-datatable. A página nova /provider/bulk_add
           filtra o array em memória e atualiza o contador em
           bulkNewRenderRows (bulk_add.php); sem a tabela antiga não há linhas
           para contar — sem este retorno, este handler (ligado depois do da
           página nova, no document ready) rodava por último a cada filtro e
           sobrescrevia o contador com "0 de 0 serviços". */
        function _ps_filter_provider_services(){
            if (!$(".services-list-datatable").length) return;
            var _q = $("#provider-services-search").val().toLowerCase(),
                _cat = $("#provider-services-category-filter").val() || "",
                _total = 0, _visible = 0;
            $(".services-list-datatable tbody tr").each(function(){
                _total++;
                var _row = $(this),
                    _text = _row.text().toLowerCase(),
                    _row_cat = _row.data("category") || "",
                    _show = (_text.indexOf(_q) !== -1) && (_cat === "" || _row_cat === _cat);
                _row.toggle(_show);
                if (_show) _visible++;
            });
            $("#provider-services-count").text(_visible + " de " + _total + " serviços");
        }

        $(document).on("input", "#provider-services-search", function(){
            _ps_filter_provider_services();
        })

        $(document).on("change", "#provider-services-category-filter", function(){
            _ps_filter_provider_services();
        })

        /*----------  Ordenar serviços do fornecedor do mais barato para o mais caro  ----------*/
        $(document).on("click", "#sort-services-cheapest", function(){
            var _tbody = $(".services-list-datatable tbody");
            var _rows = _tbody.find("tr").get();
            _rows.sort(function(a, b){
                var _ra = parseFloat($(a).find(".bulk-service-checkbox").data("rate")) || 0;
                var _rb = parseFloat($(b).find(".bulk-service-checkbox").data("rate")) || 0;
                return _ra - _rb;
            });
            $.each(_rows, function(i, row){
                _tbody.append(row);
                $(row).find("td.text-muted").first().text(i + 1);
            });
        })

        $(document).on("click", "#bulk-add-services-btn", function(){
            event.preventDefault();
            var _that            = $(this),
                _action          = _that.data("url"),
                _api_provider_id = _that.data("api_provider_id"),
                _margin          = $("#bulk-margin-percent").val(),
                _services        = [];
            $(".bulk-service-checkbox:checked").each(function(){
                var _row = $(this);
                _services.push({
                    service_id: _row.data("serviceid"),
                    name:       _row.data("name"),
                    category:   _row.data("category"),
                    min:        _row.data("min"),
                    max:        _row.data("max"),
                    rate:       _row.data("rate"),
                    type:       _row.data("type")
                });
            });
            if (_services.length == 0) {
                notify("Selecione ao menos um serviço", "error");
                return;
            }
            if (_services.length > 10) {
                _services = _services.slice(0, 10);
            }
            pageOverlay.show();
            $.post(_action, $.param({token: token, api_provider_id: _api_provider_id, margin: _margin, services: _services}), function(_result){
                setTimeout(function(){
                    pageOverlay.hide();
                }, 1500);
                if (is_json(_result)) {
                    _result = JSON.parse(_result);
                    setTimeout(function(){
                        notify(_result.message, _result.status);
                    }, 1500);
                    if (_result.added > 0) {
                        setTimeout(function(){
                            reloadPage('');
                        }, 2500);
                    }
                } else {
                    setTimeout(function(){
                        notify(_result, "error");
                    }, 1500);
                }
            });
        })

        /*----------  Gerar 10 pacotes a partir de um serviço do fornecedor  ----------*/
        var _gp_quantities = [100, 300, 500, 700, 900, 1100, 1300, 1500, 1700, 1900];
        function _gp_calc_preview(){
            var _base_qty   = parseInt($("#modal-generate-packages input[name=gp_base_quantity]").val(), 10),
                _base_price = parseFloat($("#modal-generate-packages input[name=gp_base_price]").val()),
                _min        = parseInt($("#modal-generate-packages input[name=gp_min]").val(), 10) || 0,
                _max        = parseInt($("#modal-generate-packages input[name=gp_max]").val(), 10) || 0,
                _html       = "";
            if (!_base_qty || _base_qty <= 0 || isNaN(_base_price) || _base_price <= 0) {
                $("#gp-preview-body").html('<tr><td colspan="4" class="text-center text-muted">Informe a quantidade base e o preço base para ver a prévia.</td></tr>');
                return;
            }
            var _seen = [];
            $.each(_gp_quantities, function(i, _qty){
                var _final = _qty, _note = "";
                if (_min > 0 && _final < _min) { _final = _min; _note = "Ajustado p/ mínimo"; }
                if (_max > 0 && _final > _max) { _final = _max; _note = "Ajustado p/ máximo"; }
                if (_seen.indexOf(_final) !== -1) { _note = "Repetido — será pulado"; }
                _seen.push(_final);
                var _price = Math.round((_base_price * (_final / _base_qty)) * 100) / 100;
                _html += '<tr><td class="text-center text-muted">' + (i + 1) + '</td><td>' + _final + '</td><td>R$ ' + _price.toFixed(2) + '</td><td class="text-muted">' + _note + '</td></tr>';
            });
            $("#gp-preview-body").html(_html);
        }

        $(document).on("click", ".ajaxGeneratePackages", function(){
            event.preventDefault();
            var _that = $(this);
            $("#modal-generate-packages input[name=gp_name]").val(_that.data("name"));
            $("#modal-generate-packages input[name=gp_service_id]").val(_that.data("serviceid"));
            $("#modal-generate-packages input[name=gp_api_provider_id]").val(_that.data("api_provider_id"));
            $("#modal-generate-packages input[name=gp_type]").val(_that.data("type"));
            $("#modal-generate-packages input[name=gp_min]").val(_that.data("min"));
            $("#modal-generate-packages input[name=gp_max]").val(_that.data("max"));
            $("#modal-generate-packages input[name=gp_rate]").val(_that.data("rate"));
            _gp_calc_preview();
            $('#modal-generate-packages').modal('show');
        })

        $(document).on("input", "#modal-generate-packages input[name=gp_base_quantity], #modal-generate-packages input[name=gp_base_price]", function(){
            _gp_calc_preview();
        })

        $(document).on("click", "#generate-packages-confirm", function(){
            event.preventDefault();
            var _that = $(this),
                _action = _that.data("url"),
                _data = {
                    token: token,
                    api_provider_id: $("#modal-generate-packages input[name=gp_api_provider_id]").val(),
                    service_id: $("#modal-generate-packages input[name=gp_service_id]").val(),
                    name: $("#modal-generate-packages input[name=gp_name]").val(),
                    category: $("#modal-generate-packages select[name=gp_category]").val(),
                    type: $("#modal-generate-packages input[name=gp_type]").val(),
                    min: $("#modal-generate-packages input[name=gp_min]").val(),
                    max: $("#modal-generate-packages input[name=gp_max]").val(),
                    original_price: $("#modal-generate-packages input[name=gp_rate]").val(),
                    base_quantity: $("#modal-generate-packages input[name=gp_base_quantity]").val(),
                    base_price: $("#modal-generate-packages input[name=gp_base_price]").val()
                };
            if (!_data.base_quantity || _data.base_quantity <= 0) { notify("Informe uma quantidade base válida", "error"); return; }
            if (!_data.base_price || parseFloat(_data.base_price) <= 0) { notify("Informe um preço base válido", "error"); return; }
            if (!_data.category) { notify("Escolha uma categoria", "error"); return; }
            pageOverlay.show();
            $.post(_action, $.param(_data), function(_result){
                setTimeout(function(){
                    pageOverlay.hide();
                }, 1500);
                if (is_json(_result)) {
                    _result = JSON.parse(_result);
                    setTimeout(function(){
                        notify(_result.message, _result.status);
                    }, 1500);
                    if (_result.created > 0) {
                        setTimeout(function(){
                            reloadPage('');
                        }, 2500);
                    }
                } else {
                    setTimeout(function(){
                        notify(_result, "error");
                    }, 1500);
                }
            });
        })

        $(document).on("click", ".ajaxUpdateApiProvider", function(){
            $("#result_notification").html("");
            pageOverlay.show();
            event.preventDefault();
            var _that       = $(this),
                _action     = _that.attr("href"),
                _redirect   = _that.data("redirect"),
                _data       = $.param({token:token});
            $.post(_action, _data, function(_result){
                setTimeout(function () {
                    pageOverlay.hide();
                    notify(_result.message, _result.status);
                    if(_result.status == 'success' && typeof _redirect != "undefined"){
                        reloadPage(_redirect);
                    }
                }, 2000);
            },'json')
        })

        /*----------  Sync Services  ----------*/
        $(document).on("submit", ".actionSyncApiServices", function(){
            $("#result_notification").html("");
            pageOverlay.show();
            event.preventDefault();
            var _that       = $(this),
                _action     = _that.attr("action"),
                _redirect   = _that.data("redirect"),
                _data;
            if ($("#mass_order").hasClass("active")) {
                _data = $("#mass_order").find("input[name!=mass_order]").serialize();
                var _mass_order_array = [];
                var _mass_orders = $("#mass_order").find("textarea[name=mass_order]").val();
                if (_mass_orders.length > 0 ) {
                    _mass_orders = _mass_orders.split(/\n/);
                    for (var i = 0; i < _mass_orders.length; i++) {
                        // only push this line if it contains a non whitespace character.
                        if (/\S/.test(_mass_orders[i])) {
                            _mass_order_array.push($.trim(_mass_orders[i]));
                        }
                    }
                }
                _data       = _data + '&' + $.param({mass_order:_mass_order_array, token:token});
            }else{
                _data       = _that.serialize();
                _data       = _data + '&' + $.param({token:token});
            }

            $.post(_action, _data, function(_result){
                if (is_json(_result)) {
                    _result = JSON.parse(_result);
                    if(_result.status == 'success' && typeof _redirect != "undefined"){
                        reloadPage(_redirect);
                    }
                    setTimeout(function(){
                        pageOverlay.hide();
                    },2000)
                    setTimeout(function () {
                        notify(_result.message, _result.status);
                    }, 3000);
                }else{
                    setTimeout(function(){
                        pageOverlay.hide();
                        $('#modal-ajax').modal('hide');
                        $("#result_notification").html(_result);
                    },2000)
                }
            })
            return false;
        })
    }

    this.generalOption = function(){
        // load ajax-Modal
        $(document).on("click", ".ajaxModal", function(){
            var _that = $(this),
                _url  = _that.attr("href");
            $('#modal-ajax').load(_url, function(){
                $('#modal-ajax').modal({
                    backdrop: 'static',
                    keyboard: false 
                });
                $('#modal-ajax').modal('show');
            });
            return false;
        });

        // ajaxChangeLanguage (footer)
        $(document).on("change", ".ajaxChangeLanguage", function(){
            event.preventDefault();
            var _that     = $(this),
                _ids      = _that.val(),
                _action   = _that.data("url") + _ids,
                _redirect = _that.data("redirect"),
                _data     = $.param({token:token, redirect:_redirect});
            $.post(_action, _data, function(_result){
                pageOverlay.show();
                setTimeout(function () {
                    pageOverlay.hide();
                    location.reload();
                }, 1000);
            },'json')
        })

        // ajaxChangeLanguageSecond (header top)
        $(document).on("click", ".ajaxChangeLanguageSecond", function(){
            event.preventDefault();
            var _that     = $(this),
                _ids      = _that.data("ids"),
                _action   = _that.data("url") + _ids,
                _redirect = _that.data("redirect"),
                _data     = $.param({token:token, redirect:_redirect});
            $.post(_action, _data, function(_result){
                pageOverlay.show();
                setTimeout(function () {
                    pageOverlay.hide();
                    location.reload();
                }, 1000);
            },'json')
        })

        // ajaxChangeStatus ticket
        $(document).on("click", ".ajaxChangeStatus", function(){
            event.preventDefault();
            var _that   = $(this),
                _action = _that.data("url"),
                _status = _that.data("status"),
                _data   = $.param({token:token, status:_status});
            $.post(_action, _data, function(_result){
                pageOverlay.show();
                setTimeout(function () {
                    pageOverlay.hide();
                    notify(_result.message, _result.status);
                }, 2000);
                if (_status == 'new' || _status == 'unread') {
                    var _redirect = PATH + 'tickets';
                }else{
                    var _redirect = '';
                }
                reloadPage(_redirect);
            },'json')
        })

        // callback ajaxChange
        $(document).on("change", ".ajaxChange" , function(){
            pageOverlay.show();
            event.preventDefault();
            var _that       = $(this),
                _id         = _that.val();
            if (_id == "") {
                pageOverlay.hide();
                return false;
            }
            var _action     = _that.data("url") + _id,
                _data       = $.param({token:token});
            $.post( _action, _data,function(_result){
                pageOverlay.hide();
                setTimeout(function () {
                    $("#result_ajaxSearch").html(_result);
                }, 100);
            });
        })  

        // callback ajaxChangeCategory
        $(document).on("change", ".ajaxChangeCategory" , function(){
            event.preventDefault();
            $("#new_order .drip-feed-option").addClass("d-none");
            if ($("#order_resume").length > 0) {
                $("#order_resume input[name=service_name]").val("");
                $("#order_resume input[name=service_min]").val("");
                $("#order_resume input[name=service_max]").val("");
                $("#order_resume input[name=service_price]").val("");
                $("#order_resume textarea[name=service_desc]").val("");
                $("#order_resume #service_desc").val("");
            }
            var _that       = $(this);
            var _id         = _that.val();
            if (_id == "") {
                return;
            }
            var _action     = _that.data("url") + _id;
            var _data       = $.param({token:token});
            $.post( _action, _data,function(_result){
                setTimeout(function () {
                    $("#result_onChange").html(_result);
                }, 100);
            });
        })  

        // callback ajaxSearch
        $(document).on("submit", ".ajaxSearchItem" , function(){
            pageOverlay.show();
            event.preventDefault();
            var _that       = $(this),
                _action     = _that.attr("action"),
                _data       = _that.serialize(),
                _data       = _data + '&' + $.param({token:token});
            $.post( _action, _data, function(_result){
                setTimeout(function () {
                    pageOverlay.hide();
                    $("#result_ajaxSearch").html(_result);
                }, 300);
            });
        })

        // callback actionForm
        $(document).on("submit", ".actionForm", function(){
            pageOverlay.show();
            event.preventDefault();
            var _that       = $(this),
                _action     = _that.attr("action"),
                _redirect   = _that.data("redirect");
            if ($("#mass_order").hasClass("active")) {
                var _data = $("#mass_order").find("input[name!=mass_order]").serialize();
                var _mass_order_array = [];
                _mass_orders = $("#mass_order").find("textarea[name=mass_order]").val();
                if (_mass_orders.length > 0 ) {
                    _mass_orders = _mass_orders.split(/\n/);
                    for (var i = 0; i < _mass_orders.length; i++) {
                        // only push this line if it contains a non whitespace character.
                        if (/\S/.test(_mass_orders[i])) {
                            _mass_order_array.push($.trim(_mass_orders[i]));
                        }
                    }
                }
                _data       = _data + '&' + $.param({mass_order:_mass_order_array, token:token});
            }else{
                var _data       = _that.serialize();
                    _data       = _data + '&' + $.param({token:token});
            }

            $.post(_action, _data, function(_result){
                setTimeout(function(){
                    pageOverlay.hide();
                },1500)
                if (is_json(_result)) {
                    _result = JSON.parse(_result);
                    setTimeout(function(){
                        notify(_result.message, _result.status);
                    },1500)
                    setTimeout(function(){
                        if(_result.status == 'success' && typeof _redirect != "undefined"){
                            reloadPage(_redirect);
                        }
                    }, 2000)
                }else{
                    setTimeout(function(){
                        $("#resultActionForm").html(_result);
                    }, 1500)
                }
            })
            return false;
        })

        // actionFormWithoutToast
        $(document).on("submit", ".actionFormWithoutToast", function(){
            $(".actionFormWithoutToast .btn-submit").addClass('btn-loading');
            alertMessage.hide();
            event.preventDefault();
            var _that       = $(this),
                _action     = _that.attr("action"),
                _data       = _that.serialize();
                _data       = _data + '&' + $.param({token:token});
            
            $.post(_action, _data, function(_result){
                if (is_json(_result)) {
                    _result = JSON.parse(_result);
                    setTimeout(function(){
                        alertMessage.show(_result.message, _result.status);
                    }, 1500)
                }else{
                    setTimeout(function(){
                        $("#resultActionForm").html(_result);
                    }, 1500)
                }

                setTimeout(function(){
                    $(".actionFormWithoutToast .btn-submit").removeClass('btn-loading');
                }, 1500)
            })
            return false;
        })

        // callback Delete item
        $(document).on("click", ".ajaxDeleteItem", function(e){
            e.preventDefault();
            var _that       = $(this),
                _action     = _that.attr("href"),
                _data       = $.param({token:token});

            showConfirmModal('Tem certeza que deseja excluir este item? Esta ação não pode ser desfeita.', function(){
                $.post(_action, _data, function(_result){
                    pageOverlay.show();
                    if(_result.status =='success'){
                        $(".tr_" + _result.ids).remove();
                    }
                    setTimeout(function () {
                        pageOverlay.hide();
                        notify(_result.message, _result.status);
                    }, 2000);
                },'json')
            });
        })

        /*----------  callback Change status itme  ----------*/
        $(document).on("click", ".ajaxChangeStatusItem", function(){
            event.preventDefault();
            var _that       = $(this),
                _action     = _that.attr("href"),
                _status     = _that.data("status"),
                _redirect   = _that.data("redirect"),
                _data       = $.param({token:token, status:_status});
            $.post(_action, _data, function(_result){
                pageOverlay.show();
                setTimeout(function () {
                    pageOverlay.hide();
                    notify(_result.message, _result.status);
                }, 2000);
                if (_result.status == 'success' && typeof _redirect != "undefined") {
                    reloadPage(_redirect);
                }
            },'json')
        })
    }

    // Upload media on Settings page
    this.uploadSettings = function () {
        var url = PATH + "file_manager/upload_files";
        $(document).on('click','.settings_fileupload', function(){
            var _that = $(this),
                _closest_div = _that.closest('div');
            $('.settings .settings_fileupload').fileupload({
                url: url,
                formData: {token:token},
                dataType: 'json',
                done: function (e, data) {
                if (data.result.status == "success") {
                  var _img_link = data.result.link;
                      _closest_div.children('input').val(_img_link);
                }
              },
            });
        });
    }

    // Check post type
    $(document).on("change","input[type=radio][name=email_protocol_type]", function(){
      var _that = $(this),
          _type = _that.val();
      if(_type == 'smtp'){
        $('.smtp-configure').removeClass('d-none');
      }else{
        $('.smtp-configure').addClass('d-none');
      }
    });
}
General= new General();
$(function(){
    General.init();
});


$(document).ready(function() {
    const jsonProducts = JSON.parse($('#json-products').val());

    // Ordenar produtos por quantidade crescente
    jsonProducts.sort((a, b) => a.quantity - b.quantity);

    const $quantityDisplay = $('#quantity');
    const $sliderFill = $('.slider-fill');
    const $sliderThumb = $('.slider-thumb');
    const $itemIds = $('#item_ids');
    const $priceDisplay = $('#price');
    const $cardToast = $('.card-body.product-info.card-toast');

    const numPackages = jsonProducts.length;

    // Cupom de desconto: estado do cupom aplicado (validado no servidor).
    var appliedCoupon = null; // {code, type, value}

    // Quantidade personalizada: estado (preço validado no servidor via AJAX).
    var customQty = null; // {quantity, total, unit}
    var customTimer = null;

    function formatBRL(value) {
        return 'R$ ' + parseFloat(value).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, ".");
    }

    function couponDiscountFor(basePrice) {
        if (!appliedCoupon) return 0;
        var discount;
        if (appliedCoupon.type === 'fixed') {
            discount = parseFloat(appliedCoupon.value);
        } else {
            discount = Math.round(basePrice * (parseFloat(appliedCoupon.value) / 100) * 100) / 100;
        }
        if (discount >= basePrice) discount = Math.round((basePrice - 0.01) * 100) / 100;
        return discount > 0 ? discount : 0;
    }

    // Atualiza o total exibido (e a linha de desconto) para o pacote atual.
    // Com quantidade personalizada ativa, a base é o total personalizado.
    function updateCouponTotal(selectedPackage) {
        var basePrice = customQty ? parseFloat(customQty.total) : (selectedPackage ? parseFloat(selectedPackage.price) : 0);
        if (!appliedCoupon) {
            $priceDisplay.text(formatBRL(basePrice));
            $('#coupon-discount-row').hide();
            return;
        }
        var discount = couponDiscountFor(basePrice);
        var finalPrice = Math.round((basePrice - discount) * 100) / 100;
        $priceDisplay.text(formatBRL(finalPrice));
        $('#coupon-discount-code').text(appliedCoupon.code);
        $('#coupon-discount-value').text('- ' + formatBRL(discount));
        $('#coupon-discount-row').show();
    }

    function currentPackage() {
        var currentId = $itemIds.val();
        var current = jsonProducts.find(function(p){ return p.item_ids === currentId; });
        return current || jsonProducts[0];
    }

    // ---------- Quantidade personalizada (checkout) ----------
    function customBlock() { return $('#custom-qty-block'); }
    function customInput() { return $('#custom-qty-input'); }
    function showCustomError(msg) {
        var $e = $('#custom-qty-error');
        if ($e.length) { $e.text(msg).show(); }
    }
    function hideCustomError() {
        var $e = $('#custom-qty-error');
        if ($e.length) $e.hide();
    }
    function clearCustomQty() {
        customQty = null;
        customFetchSeq++; // invalida resposta do servidor que ainda esteja a caminho
        $('#custom_quantity').val('');
        var $ci = customInput();
        if ($ci.length) $ci.val('');
        $('#custom-qty-total').text('');
        hideCustomError();
        renderCustomCard();
    }
    // Card da quantidade escolhida: um único card no estilo dos botões
    // de pacote (número grande + preço embaixo), atualizado a cada
    // mudança da quantidade personalizada. Some quando um pacote fixo
    // é escolhido (clearCustomQty) e reaparece ao digitar/arrastar.
    function renderCustomCard() {
        var $card = $('#custom-qty-card');
        if (!$card.length) return;
        if (!customQty) { $card.hide(); return; }
        $('#custom-qty-card-num').text(String(customQty.quantity).replace(/\B(?=(\d{3})+(?!\d))/g, "."));
        $('#custom-qty-card-price').text(formatBRL(customQty.total));
        $card.show().addClass('is-active');
    }
    // Escala do slider: linear sobre a quantidade, do menor ao maior
    // pacote do grupo (os pacotes são espaçados de 200 em 200, então
    // a posição de cada pacote é a mesma de antes). A mesma escala
    // posiciona quantidades personalizadas e converte o arrastar em
    // quantidade contínua.
    function qtyToSliderPct(qty) {
        if (numPackages < 2) return 0;
        var minQ = jsonProducts[0].quantity, maxQ = jsonProducts[numPackages - 1].quantity;
        if (maxQ <= minQ) return 0;
        var pct = ((qty - minQ) / (maxQ - minQ)) * 100;
        return Math.max(0, Math.min(100, pct));
    }
    function sliderPctToQty(pct) {
        var minQ = jsonProducts[0].quantity, maxQ = jsonProducts[numPackages - 1].quantity;
        return Math.max(minQ, Math.min(maxQ, Math.round(minQ + pct * (maxQ - minQ))));
    }
    function customUnit() {
        var b = customBlock();
        if (!b.length) return 0;
        return parseFloat(b.data('unit')) || 0;
    }
    // Total ao vivo: se a quantidade for exatamente a de um pacote
    // do grupo, usa o preço final daquele pacote (com o desconto
    // dele); senão, o proporcional do unitário. Igual à regra do
    // servidor (custom_total_price), para a tela nunca divergir
    // do Pix. jsonProducts traz price = preço final de cada pacote.
    function customLiveTotal(qty) {
        var exact = null;
        jsonProducts.forEach(function(p) {
            if (parseInt(p.quantity, 10) === qty) exact = p;
        });
        if (exact) return Math.max(0.01, parseFloat(exact.price) || 0);
        var unit = customUnit();
        if (unit <= 0) return 0;
        return Math.max(0.01, Math.round(unit * qty * 100) / 100);
    }
    // Subtítulo do resumo ("serviço - quantidade"): acompanha
    // sempre a quantidade atual do pedido, personalizada ou de
    // pacote fixo. O nome curto vem de data-short-name do <p>.
    function setOrderSubtitle(qty) {
        var $s = $('#order-subtitle-name');
        if (!$s.length) return;
        var shortName = $('#order-subtitle').data('short-name') || '';
        if (!shortName) return;
        $s.text(shortName + ' - ' + String(qty).replace(/\B(?=(\d{3})+(?!\d))/g, "."));
    }
    // Aplica a quantidade digitada na hora (cálculo local): número
    // grande, total, card e slider acompanham cada tecla. O servidor
    // confirma o preço em seguida (fetch com debounce); se divergir,
    // applyCustomQty corrige os valores exibidos. Não toca no valor
    // do campo (mexer nele durante a digitação move o cursor).
    function applyCustomQtyLocal(qty) {
        customQty = {quantity: qty, total: customLiveTotal(qty), unit: customUnit()};
        $('#custom_quantity').val(qty);
        var baseIds = customBlock().data('base-ids');
        if (baseIds) $itemIds.val(baseIds);
        $quantityDisplay.text(String(qty).replace(/\B(?=(\d{3})+(?!\d))/g, "."));
        setOrderSubtitle(qty);
        $('#custom-qty-total').text(formatBRL(customQty.total));
        var pct = qtyToSliderPct(qty);
        $sliderFill.css('width', pct + '%');
        $sliderThumb.css('left', pct + '%');
        $('.tg-qty__opt').removeClass('is-active');
        renderCustomCard();
        hideCustomError();
        updateCouponTotal(currentPackage());
    }
    function customBounds() {
        var b = customBlock();
        return {
            min: b.length ? (parseInt(b.data('min'), 10) || 1) : 1,
            max: b.length ? (parseInt(b.data('max'), 10) || 0) : 0
        };
    }
    // Contador de geração: cada tecla digitada (e cada fetch novo)
    // invalida respostas do servidor de digitações anteriores, para
    // uma resposta atrasada não sobrescrever o que o usuário já mudou.
    var customFetchSeq = 0;
    // Aplica o total validado pelo servidor (nunca o valor digitado).
    function applyCustomQty(data) {
        // Resposta de um fetch que começou antes do arraste (ex.: o
        // change do campo ao perder o foco quando o dedo toca a
        // barra): não sobrescreve o arraste em andamento. O valor
        // arrastado é confirmado no servidor ao soltar, em
        // handleDragEnd.
        if (draggingSlider) return;
        customQty = {quantity: parseInt(data.quantity, 10), total: parseFloat(data.total), unit: parseFloat(data.unit)};
        $('#custom_quantity').val(customQty.quantity);
        var $ci = customInput();
        if ($ci.length) $ci.val(customQty.quantity);
        var baseIds = customBlock().data('base-ids');
        if (baseIds) $itemIds.val(baseIds);
        $quantityDisplay.text(String(customQty.quantity).replace(/\B(?=(\d{3})+(?!\d))/g, "."));
        setOrderSubtitle(customQty.quantity);
        $('#custom-qty-total').text(formatBRL(customQty.total));
        var pct = qtyToSliderPct(customQty.quantity);
        $sliderFill.css('width', pct + '%');
        $sliderThumb.css('left', pct + '%');
        $('.tg-qty__opt').removeClass('is-active');
        renderCustomCard();
        hideCustomError();
        updateCouponTotal(currentPackage());
    }
    function fetchCustomQty(raw) {
        var value = String(raw).trim();
        if (value === '') {
            clearCustomQty();
            updateSliderByQuantity(currentPackage().quantity);
            return;
        }
        if (!/^\d+$/.test(value)) {
            showCustomError('Digite uma quantidade válida (somente números).');
            return;
        }
        var mySeq = ++customFetchSeq;
        $.post(PATH + '/checkout/ajax_custom_price', {token: token, item_ids: $itemIds.val(), custom_quantity: value}, function(_result) {
            // Resposta de uma digitação antiga: o usuário já digitou
            // outra quantidade (ou limpou / trocou de pacote) — ignora
            // para não sobrescrever o estado atual.
            if (mySeq !== customFetchSeq) return;
            if (is_json(_result)) _result = JSON.parse(_result);
            if (_result && _result.status === 'success') {
                applyCustomQty(_result);
            } else {
                customQty = null;
                $('#custom_quantity').val('');
                renderCustomCard();
                showCustomError((_result && _result.message) ? _result.message : 'Quantidade inválida.');
            }
        }, 'json').fail(function() {
            if (mySeq !== customFetchSeq) return;
            // Erro de um fetch da digitação durante o arraste: não
            // mostra o erro no meio do gesto; o valor arrastado é
            // confirmado ao soltar, em handleDragEnd.
            if (draggingSlider) return;
            showCustomError('Não foi possível calcular o preço agora. Tente novamente.');
        });
    }

    function updateSliderByQuantity(quantity) {
        // Escolher um pacote fixo desativa a quantidade personalizada.
        clearCustomQty();
        const productIndex = jsonProducts.findIndex(product => product.quantity == quantity);
        
        if (productIndex === -1) return;

        const percentage = qtyToSliderPct(quantity);
        $sliderFill.css('width', percentage + '%');
        $sliderThumb.css('left', percentage + '%');
        
        $quantityDisplay.text(quantity.toString().replace(/\B(?=(\d{3})+(?!\d))/g, "."));
        setOrderSubtitle(quantity);

        // Botões de quantidade (estilo TurboGram): marca o ativo
        $('.tg-qty__opt').removeClass('is-active');
        $('.tg-qty__opt[data-qty="' + quantity + '"]').addClass('is-active');

        const selectedPackage = jsonProducts[productIndex];
        if (selectedPackage) {
            $itemIds.val(selectedPackage.item_ids);
            updateCouponTotal(selectedPackage);

            // Verificar se existe desconto
            if (selectedPackage.discount && selectedPackage.discount > 0) {
                $cardToast.attr('data-card-toast-text', `${selectedPackage.discount}% de Desconto`);
            } else {
                $cardToast.attr('data-card-toast-text', "Aumente a quantidade para desconto");
            }
        }
    }

    function initializeSliderByItemId(itemId) {
        const selectedProduct = jsonProducts.find(product => product.item_ids === itemId);
        
        if (selectedProduct) {
            updateSliderByQuantity(selectedProduct.quantity);
        } else if (numPackages > 0) {
            updateSliderByQuantity(jsonProducts[0].quantity); 
        }
    }

    const currentItemId = $itemIds.val();
    initializeSliderByItemId(currentItemId);

    // Botões de quantidade (estilo TurboGram): selecionam o pacote
    $(document).on('click', '.tg-qty__opt', function() {
        const qty = parseInt($(this).data('qty'), 10);
        if (!isNaN(qty)) updateSliderByQuantity(qty);
    });

    // Quantidade personalizada: cada tecla já atualiza número grande,
    // total, card e slider na hora (cálculo local); o servidor confirma
    // o preço em seguida (debounce) e corrige se preciso. Enter/blur
    // confirmam imediatamente, como antes.
    $(document).on('input', '#custom-qty-input', function() {
        var raw = $(this).val();
        clearTimeout(customTimer);
        customFetchSeq++; // invalida resposta do servidor de digitação anterior
        var value = String(raw).trim();
        if (value === '') {
            clearCustomQty();
            updateSliderByQuantity(currentPackage().quantity);
            return;
        }
        if (!/^\d+$/.test(value)) {
            showCustomError('Digite uma quantidade válida (somente números).');
            return;
        }
        var qty = parseInt(value, 10);
        var bounds = customBounds();
        if (qty < bounds.min || qty > bounds.max) {
            showCustomError('Quantidade de ' + bounds.min.toLocaleString('pt-BR') + ' a ' + bounds.max.toLocaleString('pt-BR') + '.');
            return;
        }
        applyCustomQtyLocal(qty);
        customTimer = setTimeout(function() { fetchCustomQty(raw); }, 450);
    });
    $(document).on('change', '#custom-qty-input', function() {
        clearTimeout(customTimer);
        fetchCustomQty($(this).val());
    });
    // Tocar no card da quantidade personalizada volta ao campo para editar.
    $(document).on('click', '#custom-qty-card', function() {
        var $ci = customInput();
        if ($ci.length) $ci.focus();
    });
    // Se veio da vitrine com quantidade personalizada, ativa o modo.
    // (Lê data-qty do bloco: o init do slider limpa o campo antes.)
    if (customBlock().length && String(customBlock().data('active')) === '1') {
        var initQty = customBlock().data('qty');
        if (initQty) fetchCustomQty(initQty);
    }
    // Guarda: não deixa finalizar com quantidade personalizada inválida
    // (o servidor valida de novo no process e recusaria do mesmo jeito).
    $(document).on('click', '#btn-submit-order', function(e) {
        var $ci = customInput();
        if (!$ci.length) return;
        var raw = String($ci.val()).trim();
        if (raw === '') return;
        var min = parseInt(customBlock().data('min'), 10), max = parseInt(customBlock().data('max'), 10);
        if (!/^\d+$/.test(raw) || parseInt(raw, 10) < min || parseInt(raw, 10) > max) {
            e.preventDefault();
            showCustomError('Quantidade inválida: digite de ' + min.toLocaleString('pt-BR') + ' a ' + max.toLocaleString('pt-BR') + '.');
            $ci.focus();
        }
    });

    // Cupom de desconto: aplicar / remover.
    function showCouponMessage(text, ok) {
        var $msg = $('#coupon-message');
        $msg.text(text).show();
        $msg.css('color', ok ? '#059669' : '#DC2626');
    }

    $(document).on('click', '#btn-apply-coupon', function() {
        var code = $('#coupon-code').val().trim().toUpperCase();
        var $btn = $(this);
        if (!code) { showCouponMessage('Digite o código do cupom.', false); return; }
        $btn.prop('disabled', true).text('Aplicando...');
        $.post(PATH + '/checkout/ajax_apply_coupon', {code: code, item_ids: $itemIds.val(), token: token, custom_quantity: customQty ? customQty.quantity : ''}, function(_result) {
            $btn.prop('disabled', false).text('Aplicar');
            if (is_json(_result)) _result = JSON.parse(_result);
            if (_result && _result.status === 'success') {
                appliedCoupon = {code: _result.code, type: _result.type, value: _result.value};
                $('#coupon_code').val(_result.code);
                $('#coupon-code').val(_result.code);
                showCouponMessage('Cupom ' + _result.code + ' aplicado! Desconto de ' + formatBRL(_result.discount) + '.', true);
                updateCouponTotal(currentPackage());
            } else {
                showCouponMessage((_result && _result.message) ? _result.message : 'Não foi possível aplicar o cupom.', false);
            }
        }).fail(function() {
            $btn.prop('disabled', false).text('Aplicar');
            showCouponMessage('Não foi possível aplicar o cupom agora. Tente de novo.', false);
        });
    });

    $(document).on('click', '#btn-remove-coupon', function(e) {
        e.preventDefault();
        appliedCoupon = null;
        $('#coupon_code').val('');
        $('#coupon-code').val('');
        $('#coupon-message').hide();
        updateCouponTotal(currentPackage());
    });

    // Pílula "Cupom de desconto" no resumo: rola até o campo do cupom.
    $(document).on('click', '#btn-coupon-pill', function() {
        var $input = $('#coupon-code');
        if ($input.length) {
            $('html, body').animate({scrollTop: $input.offset().top - 100}, 300);
            $input.focus();
        }
    });

    // Verificação do link do Instagram (passo 1 do checkout).
    $(document).on('click', '#btn-verify-link', function() {
        var $btn = $(this);
        var link = $('#order-link').val().trim();
        var $result = $('#link-verify-result');
        if (!link) {
            $result.removeClass().addClass('sg-verify-result sg-verify--error').html('Cole o link do perfil ou da postagem primeiro.').show();
            return;
        }
        $btn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Verificando...');
        $.post(PATH + '/checkout/ajax_verify_link', {link: link, token: token}, function(_result) {
            $btn.prop('disabled', false).html('<i class="fa-solid fa-magnifying-glass"></i> Verificar');
            if (is_json(_result)) _result = JSON.parse(_result);
            var status = (_result && _result.status) ? _result.status : 'unknown';
            var message = (_result && _result.message) ? _result.message : 'Não foi possível verificar agora. Confira o link e tente de novo.';
            var cls = 'sg-verify-result ', icon = '';
            if (status === 'valid') { cls += 'sg-verify--ok'; icon = '<i class="fa-solid fa-circle-check"></i> '; }
            else if (status === 'invalid') { cls += 'sg-verify--error'; icon = '<i class="fa-solid fa-circle-xmark"></i> '; }
            else if (status === 'private') { cls += 'sg-verify--warn'; icon = '<i class="fa-solid fa-triangle-exclamation"></i> '; }
            else { cls += 'sg-verify--unknown'; icon = '<i class="fa-solid fa-circle-info"></i> '; }
            $result.removeClass().addClass(cls).html(icon + message).show();
        }).fail(function() {
            $btn.prop('disabled', false).html('<i class="fa-solid fa-magnifying-glass"></i> Verificar');
            $result.removeClass().addClass('sg-verify-result sg-verify--unknown').html('<i class="fa-solid fa-circle-info"></i> Não foi possível verificar agora. Confira o link e tente de novo.').show();
        });
    });

    // Arrastar o slider: perto de um pacote fixo, gruda nele (como
    // antes); entre pacotes, vira quantidade personalizada contínua —
    // número grande, campo digitado e total acompanham o arrastar, e
    // o total é confirmado no servidor ao soltar o slider.
    //
    // Correção 2026-12-09 (barra travada no celular): o arrastar por
    // toque lia a coordenada errada. jQuery não copia `touches`
    // para o evento e TouchEvent não tem `pageX` próprio, então o
    // código antigo caía sempre em mouseX = 0: todo toque pulava a
    // barra para o Min (100) e ela ficava presa lá — pior depois de
    // digitar, porque o valor digitado era apagado junto. Agora a
    // coordenada vem de originalEvent.touches[0].pageX no toque e
    // de e.pageX no mouse.
    var dragCustomQty = null;
    var draggingSlider = false;
    function sliderEventPageX(e) {
        var oe = e.originalEvent || e;
        if (oe.touches && oe.touches.length) return oe.touches[0].pageX;
        if (oe.changedTouches && oe.changedTouches.length) return oe.changedTouches[0].pageX;
        if (typeof e.pageX === 'number') return e.pageX;
        return 0;
    }
    const handleMouseMove = function(e) {
        const sliderContainer = $('.slider-container');
        const containerWidth = sliderContainer.width();
        if (!containerWidth) return;
        const mouseX = sliderEventPageX(e);
        const percentage = Math.max(0, Math.min(1, (mouseX - sliderContainer.offset().left) / containerWidth));

        var qty = sliderPctToQty(percentage);
        var range = jsonProducts[numPackages - 1].quantity - jsonProducts[0].quantity;
        var snapTol = Math.max(20, range * 0.02);
        var nearest = null, nearestDiff = Infinity;
        jsonProducts.forEach(function(p) {
            var d = Math.abs(qty - p.quantity);
            if (d < nearestDiff) { nearestDiff = d; nearest = p; }
        });
        if (nearest && nearestDiff <= snapTol) {
            dragCustomQty = null;
            updateSliderByQuantity(nearest.quantity);
            return;
        }
        if (customUnit() <= 0) {
            dragCustomQty = null;
            if (nearest) updateSliderByQuantity(nearest.quantity);
            return;
        }
        dragCustomQty = qty;
        customQty = {quantity: qty, total: customLiveTotal(qty), unit: customUnit()};
        $('#custom_quantity').val(qty);
        var baseIds = customBlock().data('base-ids');
        if (baseIds) $itemIds.val(baseIds);
        var $ci = customInput();
        if ($ci.length) $ci.val(qty);
        $quantityDisplay.text(String(qty).replace(/\B(?=(\d{3})+(?!\d))/g, "."));
        setOrderSubtitle(qty);
        $('#custom-qty-total').text(formatBRL(customQty.total));
        $sliderFill.css('width', (percentage * 100) + '%');
        $sliderThumb.css('left', (percentage * 100) + '%');
        $('.tg-qty__opt').removeClass('is-active');
        renderCustomCard();
        hideCustomError();
        updateCouponTotal(currentPackage());
    };

    // Fim do arrastar: desliga os ouvintes (o código antigo
    // adicionava um novo ouvinte de mouseup/touchend a cada início
    // de arrastar e nunca removia) e trata o cancelamento do toque
    // (touchcancel), que antes deixava o arrastar ligado.
    function handleDragEnd() {
        $(document).off('mousemove touchmove', handleMouseMove);
        $(document).off('mouseup touchend touchcancel', handleDragEnd);
        $('.slider-container').removeClass('is-dragging');
        draggingSlider = false;
        // Ao soltar com quantidade personalizada, confirma o total
        // no servidor (o valor exibido durante o arrastar é local).
        if (dragCustomQty !== null) {
            var q = dragCustomQty;
            dragCustomQty = null;
            fetchCustomQty(q);
        }
    }
    function handleDragStart(e) {
        if (draggingSlider) return;
        if (e.cancelable) e.preventDefault();
        draggingSlider = true;
        // A digitação agenda um fetch com debounce (450ms) e pode
        // ter outro já a caminho: se a resposta do servidor chegar
        // no meio do arraste, applyCustomQty puxaria a barra de
        // volta para a quantidade digitada e o arraste pareceria
        // travado. Invalida tudo aqui; o valor arrastado é
        // confirmado no servidor ao soltar (handleDragEnd).
        clearTimeout(customTimer);
        customFetchSeq++;
        // Sem transição durante o arrastar: com os 0.5s de CSS o
        // botão ficava atrás do dedo e a barra parecia travada.
        $('.slider-container').addClass('is-dragging');
        handleMouseMove(e); // pula para onde o dedo/mouse tocou
        $(document).on('mousemove touchmove', handleMouseMove);
        $(document).on('mouseup touchend touchcancel', handleDragEnd);
    }
    // O arrastar começa em qualquer ponto do trilho (não só no
    // botão de 40px): no celular faz diferença para conseguir
    // agarrar a barra. O botão está dentro do trilho, então um
    // único ouvinte cobre os dois.
    $(document).on('mousedown touchstart', '.slider-track', handleDragStart);
});


