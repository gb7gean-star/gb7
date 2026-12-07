<script>
$("#pixpayment").modal("show");
</script>

<div class="modal-infor">
    <div class="modal fade" id="pixpayment">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h4 class="modal-title"><i class="fa-brands fa-pix"></i> Pix copia cola</h4>
                </div>
                <div class="modal-body">
                    <h2 style="text-align: center;font-size: 20px;">
                        Leia o QR Code com seu aplicativo Ou se preferir abaixo, utilize o pix copia e cola:
                    </h2>
                    <img style="width: 230px;display: flex;justify-content: center;margin: auto;width: 170px; border-radius: 5px;"
                         src="data:image/jpeg;base64,<?php echo $payment->point_of_interaction->transaction_data->qr_code_base64; ?>"/>
                    <textarea id="pixPaymentCode" class="text-pix" readonly>
                        <?php echo $payment->point_of_interaction->transaction_data->qr_code; ?>
                    </textarea>
                    <center>
                        <p class="p-t-10">
                            <small>após efetuar o pagamento clique em já pago e seu saldo será adicionado instantaneamente ou até 5min</small>
                        </p>
                    </center>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn round btn-secondary1 btn-min-width mr-1 mb-1" data-dismiss="modal" onClick="window.location.reload();">Já pago</button>
                    <button type="submit" class="btn round btn-primary btn-min-width mr-1 mb-1" id="pixPaymentCopy">Copiar pix</button>
                </div>
            </div>
        </div>
    </div>
</div>

<h2 style="text-align: center;font-size: 20px;">
    Leia o QR Code com seu aplicativo Ou se preferir abaixo, utilize o pix copia e cola:
</h2>
<img style="width: 230px;display: flex;justify-content: center;margin: auto;width: 170px; border-radius: 5px;"
     src="data:image/jpeg;base64,<?php echo $payment->point_of_interaction->transaction_data->qr_code_base64; ?>"/>
<textarea id="pixPaymentCode" class="text-pix" readonly>
    <?php echo $payment->point_of_interaction->transaction_data->qr_code; ?>
</textarea>
<center>
    <p class="p-t-10">
        <small>após efetuar o pagamento clique em já pago e seu saldo será adicionado instantaneamente ou até 5min</small>
    </p>
</center>
<div class="form-actions text-center" style="display: flex; justify-content: center; align-content: center; flex-wrap: nowrap;">
    <button type="submit" class="btn round btn-secondary1 btn-min-width mr-1 mb-1 mt-2" onClick="window.location.reload();">Já pago</button> 
    <button type="submit" class="btn round btn-primary btn-min-width mr-1 mb-1 mt-2" id="pixPaymentCopy">Copiar pix</button>
</div>
<br>
<span class="text-success d-none mt-3">Copiado com Sucesso!</span>
