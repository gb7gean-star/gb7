<?php
  $status_labels = array(
    'pending'   => '<span class="badge badge-warning">Pendente</span>',
    'approved'  => '<span class="badge badge-info">Aprovado</span>',
    'delivered' => '<span class="badge badge-success">Entregue</span>',
    'cancelled' => '<span class="badge badge-danger">Cancelado</span>',
  );
  $filters = array(
    ''          => 'Todos',
    'pending'   => 'Pendentes',
    'approved'  => 'Aprovados',
    'delivered' => 'Entregues',
    'cancelled' => 'Cancelados',
  );
?>

<div class="page-header">
  <h1 class="page-title sg-page-title">Pedidos da GB7 STORE</h1>
</div>

<?php if (!empty($saved)) { ?>
<div class="alert alert-success">Ação concluída com sucesso!</div>
<?php } ?>
<?php if (!empty($error)) { ?>
<div class="alert alert-danger"><?php echo strip_tags($error); ?></div>
<?php } ?>

<div class="mb-3 sg-filters">
  <?php foreach ($filters as $key => $label) { ?>
  <a href="<?php echo cn('gb7store/orders' . ($key !== '' ? '/' . $key : '')); ?>" class="btn btn-sm <?php echo ($status === $key) ? 'btn-primary' : 'btn-outline-primary'; ?>"><?php echo $label; ?></a>
  <?php } ?>
</div>

<div class="row">
  <?php if (!empty($orders)) { ?>
  <div class="col-md-12 col-xl-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title sg-card-title">Histórico de compras e pagamentos</h3>
      </div>
      <div class="table-responsive sg-table-wrap">
        <table class="table table-hover table-bordered table-vcenter card-table">
          <thead>
            <tr>
              <th class="sg-hide-sm">#</th>
              <th>Produto</th>
              <th>Comprador (Telegram)</th>
              <th>Qtd.</th>
              <th>Valor</th>
              <th class="sg-hide-sm">Pagamento MP</th>
              <th>Status</th>
              <th class="sg-hide-sm">Entregue em</th>
              <th class="sg-hide-sm">Criado em</th>
              <th class="text-center">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o) { ?>
            <tr>
              <td class="sg-hide-sm"><?php echo (int)$o->id; ?></td>
              <td><?php echo strip_tags($o->product_name); ?><?php if (!empty($o->variation_name)) { ?><br><small class="text-muted"><?php echo strip_tags($o->variation_name); ?></small><?php } ?></td>
              <td>
                <?php echo !empty($o->telegram_username) ? '@' . strip_tags($o->telegram_username) : ''; ?>
                <small class="text-muted">ID <?php echo strip_tags($o->telegram_user_id); ?></small>
              </td>
              <td><?php echo isset($o->quantity) ? (int)$o->quantity : 1; ?></td>
              <td>R$ <?php echo number_format((float)$o->amount, 2, ',', '.'); ?></td>
              <td class="text-muted sg-hide-sm"><?php echo !empty($o->mp_payment_id) ? strip_tags($o->mp_payment_id) : '—'; ?></td>
              <td><?php echo isset($status_labels[$o->status]) ? $status_labels[$o->status] : strip_tags($o->status); ?></td>
              <td class="text-muted sg-hide-sm"><?php echo !empty($o->delivered_at) ? date('d/m/Y H:i', strtotime($o->delivered_at)) : '—'; ?></td>
              <td class="text-muted sg-hide-sm"><?php echo date('d/m/Y H:i', strtotime($o->created)); ?></td>
              <td class="text-center">
                <?php if ($o->status === 'approved') { ?>
                <button class="btn btn-sm btn-outline-primary gb7-resend" data-order="<?php echo (int)$o->id; ?>" data-toggle="tooltip" title="Reenviar produto ao comprador">Reenviar</button>
                <?php } else { ?>
                <span class="text-muted">—</span>
                <?php } ?>
              </td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php } else { ?>
    <?php echo Modules::run("blocks/empty_data"); ?>
  <?php } ?>
</div>

<script>
$(document).on('click', '.gb7-resend', function(){
  var btn = $(this);
  var orderId = btn.data('order');
  btn.prop('disabled', true).text('Enviando...');
  $.post('<?php echo cn('gb7store/ajax_resend/'); ?>' + orderId, {token: token}, function(result){
    try { result = JSON.parse(result); } catch(e) { result = {status: 'error', message: 'Resposta inválida do servidor'}; }
    if (result.status === 'success') {
      alertMessage.show(result.message, 'success');
      setTimeout(function(){ location.reload(); }, 1200);
    } else {
      alertMessage.show(result.message, 'error');
      btn.prop('disabled', false).text('Reenviar');
    }
  }).fail(function(){
    alertMessage.show('Falha de rede ao reenviar', 'error');
    btn.prop('disabled', false).text('Reenviar');
  });
});
</script>
