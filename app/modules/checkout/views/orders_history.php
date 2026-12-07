<form class="actionOrdersForm" method="POST" action="<?php echo cn('checkout/myorders'); ?>">
<div class="modal-dialog">
   <div class="modal-content">
      <div class="modal-header">
         <h4 class="modal-title"><i class="fa-solid fa-clock-rotate-left"></i> Meus pedidos</h4>
      </div>
      <div class="modal-body modal-ajax">
         <div class="form-group">
            <label class="form-label"><?php echo lang("email_address"); ?></label>
            <input type="text" name="email" class="form-control" placeholder="<?php echo lang("email_address"); ?>" required>
            <input type="hidden" name="<?php echo strip_tags($this->security->get_csrf_token_name());?>" value="<?php echo strip_tags($this->security->get_csrf_hash());?>">
         </div>
      </div>
      <div class="modal-footer">
         <button type="button" class="btn round btn-primary" data-dismiss="modal">Fechar</button>
         <button type="submit" class="btn  btn-submit"><i class="fa-solid fa-magnifying-glass"></i> &nbsp; &nbsp;Busca</button>
      </div>
   </div>
</div>
</form>

<script>
$(document).ready(function () {
    $(document).on("submit", ".actionOrdersForm", function (event) {
        event.preventDefault();
        $(".actionOrdersForm .btn-submit").addClass('btn-loading');
        $(".actionOrdersForm .btn-primary").addClass('d-none');
        var _that = $(this),
            _action = _that.attr("action"),
            _data = _that.serialize();
        $.post(_action, _data, function (_result) {
            if (_result && typeof _result === "object") {
                if (_result.status === 'error') {
                    $(".alert-message").removeClass('d-none').html(_result.message);
                } else if (_result.status === 'success') {
                    $(".modal-body.modal-ajax").html(_result.orders_html);
                }
            } else {
                $(".modal-body.modal-ajax").html(_result);
            }
            $(".actionOrdersForm .btn-submit").removeClass('btn-loading');
            $(".actionOrdersForm .btn-primary").removeClass('d-none');
        }).fail(function () {
        });
    });
});

</script>