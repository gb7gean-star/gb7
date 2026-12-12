<div class="page-header">
  <h1 class="page-title sg-page-title">VIP BOT +18 — Assinantes</h1>
</div>

<?php if (!empty($saved)) { ?>
<div class="alert alert-success">Ação concluída com sucesso!</div>
<?php } ?>
<?php if (!empty($error)) { ?>
<div class="alert alert-danger"><?php echo strip_tags($error); ?></div>
<?php } ?>

<div class="mb-3 sg-tabs">
  <a href="<?php echo cn('vipbot'); ?>" class="btn btn-sm btn-primary">Assinantes</a>
  <a href="<?php echo cn('vipbot/plans'); ?>" class="btn btn-sm btn-outline-primary">Planos</a>
  <a href="<?php echo cn('vipbot/settings'); ?>" class="btn btn-sm btn-outline-primary">Bots, vídeo e mensagens</a>
</div>

<div id="vip-result"></div>

<div class="row">
  <div class="col-md-4">
    <div class="card"><div class="card-body text-center">
      <h2><?php echo (int)$stats['active']; ?></h2>
      <div class="text-muted">Assinantes ativos</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card"><div class="card-body text-center">
      <h2><?php echo (int)$stats['awaiting']; ?></h2>
      <div class="text-muted">Aguardando pagamento</div>
    </div></div>
  </div>
  <div class="col-md-4">
    <div class="card"><div class="card-body text-center">
      <h2><?php echo (int)$stats['expired']; ?></h2>
      <div class="text-muted">Vencidos</div>
    </div></div>
  </div>
</div>

<?php if (!empty($stats['by_plan'])) { ?>
<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Vendas por plano</h3></div>
  <div class="table-responsive sg-table-wrap">
    <table class="table table-bordered card-table">
      <thead><tr><th>Plano</th><th>Vendas</th><th>Receita</th></tr></thead>
      <tbody>
        <?php foreach ($stats['by_plan'] as $p) { ?>
        <tr>
          <td><?php echo strip_tags($p->plan_name); ?></td>
          <td><?php echo (int)$p->total; ?></td>
          <td>R$ <?php echo number_format((float)$p->revenue, 2, ',', '.'); ?></td>
        </tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>
<?php } ?>

<div class="mb-3">
  <a href="<?php echo cn('vipbot'); ?>" class="btn btn-sm <?php echo $status_filter === '' ? 'btn-primary' : 'btn-outline-primary'; ?>">Todos</a>
  <a href="<?php echo cn('vipbot?status=active'); ?>" class="btn btn-sm <?php echo $status_filter === 'active' ? 'btn-primary' : 'btn-outline-primary'; ?>">Ativos</a>
  <a href="<?php echo cn('vipbot?status=awaiting_payment'); ?>" class="btn btn-sm <?php echo $status_filter === 'awaiting_payment' ? 'btn-primary' : 'btn-outline-primary'; ?>">Aguardando Pix</a>
  <a href="<?php echo cn('vipbot?status=expired'); ?>" class="btn btn-sm <?php echo $status_filter === 'expired' ? 'btn-primary' : 'btn-outline-primary'; ?>">Vencidos</a>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Assinaturas</h3></div>
  <div class="table-responsive sg-table-wrap">
    <table class="table table-hover table-bordered table-vcenter card-table">
      <thead>
        <tr>
          <th>Assinante</th>
          <th>Plano</th>
          <th>Início / Vencimento</th>
          <th>Status</th>
          <th>Pagamento</th>
          <th class="text-center">Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $status_labels = array(
          'active' => '<span class="badge badge-success">Ativo</span>',
          'awaiting_payment' => '<span class="badge badge-warning">Aguardando Pix</span>',
          'expired' => '<span class="badge badge-danger">Vencido</span>',
          'cancelled' => '<span class="badge badge-secondary">Cancelado</span>',
          'renewed' => '<span class="badge badge-info">Renovação</span>',
          'removed' => '<span class="badge badge-danger">Removido</span>',
        );
        foreach ($subs as $sub) { ?>
        <tr>
          <td>
            <strong><?php echo strip_tags($sub->telegram_name !== '' && $sub->telegram_name !== null ? $sub->telegram_name : ('ID ' . $sub->telegram_user_id)); ?></strong><br>
            <small class="text-muted"><?php echo !empty($sub->telegram_username) ? '@' . strip_tags($sub->telegram_username) . ' · ' : ''; ?>ID <?php echo (int)$sub->telegram_user_id; ?></small>
          </td>
          <td><?php echo strip_tags($sub->plan_name); ?><br><small class="text-muted">R$ <?php echo number_format((float)$sub->amount, 2, ',', '.'); ?></small></td>
          <td>
            <?php echo !empty($sub->starts_at) ? date('d/m/Y', strtotime($sub->starts_at)) : '—'; ?> →
            <?php echo empty($sub->expires_at) ? ($sub->status === 'active' ? 'vitalício' : '—') : date('d/m/Y', strtotime($sub->expires_at)); ?>
          </td>
          <td><?php echo isset($status_labels[$sub->status]) ? $status_labels[$sub->status] : strip_tags($sub->status); ?></td>
          <td><small><?php echo !empty($sub->mp_payment_id) ? 'MP #' . strip_tags($sub->mp_payment_id) : '—'; ?></small></td>
          <td class="text-center">
            <button class="btn btn-sm btn-outline-primary vip-extend" data-sub="<?php echo (int)$sub->id; ?>">Estender</button>
            <?php if ($sub->status === 'active') { ?>
            <button class="btn btn-sm btn-outline-secondary vip-resend" data-sub="<?php echo (int)$sub->id; ?>">Reenviar link</button>
            <button class="btn btn-sm btn-outline-danger vip-remove" data-sub="<?php echo (int)$sub->id; ?>">Remover do grupo</button>
            <?php } ?>
          </td>
        </tr>
        <?php } ?>
        <?php if (empty($subs)) { ?>
        <tr><td colspan="6" class="text-center text-muted">Nenhuma assinatura ainda.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>

<script>
function vipResult(result){
  try { result = JSON.parse(result); } catch(e) { result = {status: 'error', message: 'Resposta inválida do servidor'}; }
  var cls = (result.status === 'success') ? 'alert-success' : 'alert-danger';
  $('#vip-result').html('<div class="alert ' + cls + '">' + result.message + '</div>');
  if (result.status === 'success') { setTimeout(function(){ location.reload(); }, 1500); }
}
$(document).on('click', '.vip-extend', function(){
  var days = prompt('Estender por quantos dias?', '30');
  if (days === null) { return; }
  $.post('<?php echo cn('vipbot/ajax_extend'); ?>', {token: token, sub_id: $(this).data('sub'), days: days}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
$(document).on('click', '.vip-resend', function(){
  $.post('<?php echo cn('vipbot/ajax_resend_link'); ?>', {token: token, sub_id: $(this).data('sub')}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
$(document).on('click', '.vip-remove', function(){
  if (!confirm('Remover este assinante do grupo VIP agora?')) { return; }
  $.post('<?php echo cn('vipbot/ajax_remove_member'); ?>', {token: token, sub_id: $(this).data('sub')}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
</script>
