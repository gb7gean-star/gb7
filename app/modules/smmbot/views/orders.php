<?php
  $status_labels = array(
    'awaiting_payment' => '<span class="badge badge-warning">Aguardando pagamento</span>',
    'approved'         => '<span class="badge badge-success">Aprovado</span>',
    'cancelled'        => '<span class="badge badge-danger">Cancelado</span>',
    'expired'          => '<span class="badge badge-secondary">Expirado</span>',
  );
  $filters = array(
    ''                 => 'Todos',
    'awaiting_payment' => 'Aguardando pagamento',
    'approved'         => 'Aprovados',
    'cancelled'        => 'Cancelados',
    'expired'          => 'Expirados',
  );
?>

<div class="page-header">
  <h1 class="page-title">SMM BOT — Pedidos do Telegram</h1>
</div>

<?php if (!empty($saved)) { ?>
<div class="alert alert-success">Ação concluída com sucesso!</div>
<?php } ?>
<?php if (!empty($error)) { ?>
<div class="alert alert-danger"><?php echo strip_tags($error); ?></div>
<?php } ?>

<div class="mb-3">
  <a href="<?php echo cn('smmbot/bots'); ?>" class="btn btn-sm btn-outline-primary">Bots</a>
  <a href="<?php echo cn('smmbot/orders'); ?>" class="btn btn-sm btn-primary">Pedidos SMM</a>
  <a href="<?php echo cn('gb7store/settings'); ?>" class="btn btn-sm btn-outline-primary">Configurações GB7 STORE</a>
</div>

<div class="mb-3">
  <?php foreach ($filters as $key => $label) { ?>
  <a href="<?php echo cn('smmbot/orders' . ($key !== '' ? '/' . $key : '') . ($bot_id ? '?bot_id=' . (int)$bot_id : '')); ?>" class="btn btn-sm <?php echo ($status === $key) ? 'btn-primary' : 'btn-outline-primary'; ?>"><?php echo $label; ?></a>
  <?php } ?>
  <span class="ml-2">
    <select id="smm-orders-bot" class="form-control form-control-sm d-inline-block" style="width:auto;">
      <option value="">Todos os bots</option>
      <?php foreach ($bots as $b) { ?>
      <option value="<?php echo (int)$b->id; ?>" <?php echo ((int)$bot_id === (int)$b->id) ? 'selected' : ''; ?>>@<?php echo strip_tags($b->bot_username); ?> (<?php echo strip_tags($b->slug); ?>)</option>
      <?php } ?>
    </select>
  </span>
</div>

<div class="row">
  <?php if (!empty($orders)) { ?>
  <div class="col-md-12 col-xl-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Ledger SMM — 1 linha por tentativa de compra no Telegram (o pedido do painel nasce após a aprovação do Pix)</h3>
      </div>
      <div class="table-responsive">
        <table class="table table-hover table-bordered table-vcenter card-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Bot</th>
              <th>Comprador (Telegram)</th>
              <th>Serviço</th>
              <th>Qtd.</th>
              <th>Link</th>
              <th>Valor</th>
              <th>Pagamento MP</th>
              <th>Pedido painel</th>
              <th>Status</th>
              <th>Criado em</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($orders as $o) { ?>
            <tr>
              <td><?php echo (int)$o->id; ?></td>
              <td><?php echo !empty($o->bot_username) ? '@' . strip_tags($o->bot_username) : strip_tags($o->bot_slug); ?></td>
              <td>
                <?php echo !empty($o->telegram_username) ? '@' . strip_tags($o->telegram_username) : ''; ?>
                <small class="text-muted">ID <?php echo strip_tags($o->telegram_user_id); ?></small><br>
                <small class="text-muted"><?php echo strip_tags($o->email); ?></small>
              </td>
              <td><?php echo strip_tags($o->service_name); ?></td>
              <td><?php echo number_format((int)$o->quantity, 0, ',', '.'); ?></td>
              <td><small class="text-muted"><?php echo strip_tags($o->link); ?></small></td>
              <td>R$ <?php echo number_format((float)$o->amount, 2, ',', '.'); ?></td>
              <td class="text-muted"><?php echo !empty($o->mp_payment_id) ? strip_tags($o->mp_payment_id) : '—'; ?></td>
              <td><?php echo !empty($o->smm_order_id) ? '#' . (int)$o->smm_order_id : '—'; ?></td>
              <td><?php echo isset($status_labels[$o->status]) ? $status_labels[$o->status] : strip_tags($o->status); ?></td>
              <td class="text-muted"><?php echo date('d/m/Y H:i', strtotime($o->created)); ?></td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php } else { ?>
  <div class="col-md-12"><div class="alert alert-info">Nenhum pedido SMM no Telegram ainda.</div></div>
  <?php } ?>
</div>

<script>
$(document).on('change', '#smm-orders-bot', function(){
  var bot = $(this).val();
  var url = '<?php echo cn('smmbot/orders' . ($status !== '' ? '/' . $status : '')); ?>';
  if (bot !== '') { url += '?bot_id=' + bot; }
  location.href = url;
});
</script>
