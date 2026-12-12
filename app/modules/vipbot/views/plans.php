<div class="page-header">
  <h1 class="page-title sg-page-title">VIP BOT +18 — Planos</h1>
</div>

<?php if (!empty($saved)) { ?>
<div class="alert alert-success">Ação concluída com sucesso!</div>
<?php } ?>
<?php if (!empty($error)) { ?>
<div class="alert alert-danger"><?php echo strip_tags($error); ?></div>
<?php } ?>

<div class="mb-3 sg-tabs">
  <a href="<?php echo cn('vipbot'); ?>" class="btn btn-sm btn-outline-primary">Assinantes</a>
  <a href="<?php echo cn('vipbot/plans'); ?>" class="btn btn-sm btn-primary">Planos</a>
  <a href="<?php echo cn('vipbot/settings'); ?>" class="btn btn-sm btn-outline-primary">Bots, vídeo e mensagens</a>
</div>

<div id="vip-result"></div>

<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Planos de assinatura</h3></div>
  <div class="table-responsive sg-table-wrap">
    <table class="table table-hover table-bordered table-vcenter card-table">
      <thead><tr><th>Plano</th><th>Duração</th><th>Com desconto fixo</th><th>Preço cheio de referência</th><th>Status</th><th class="text-center">Ações</th></tr></thead>
      <tbody>
        <?php foreach ($plans as $plan) { ?>
        <tr>
          <td><strong><?php echo strip_tags($plan->name); ?></strong></td>
          <td><?php echo (int)$plan->days === 0 ? 'Vitalício' : ((int)$plan->days . ' dias'); ?></td>
          <td>R$ <?php echo number_format((float)$plan->price, 2, ',', '.'); ?></td>
          <td>R$ <?php echo number_format((float)(isset($plan->full_price) && (float)$plan->full_price > 0 ? $plan->full_price : $plan->price), 2, ',', '.'); ?></td>
          <td><?php echo ((int)$plan->status === 1) ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-danger">Inativo</span>'; ?></td>
          <td class="text-center">
            <button class="btn btn-sm btn-outline-secondary vip-edit-plan" data-plan='<?php echo json_encode(array('id' => (int)$plan->id, 'name' => $plan->name, 'days' => (int)$plan->days, 'price' => number_format((float)$plan->price, 2, ',', ''), 'full_price' => number_format((float)(isset($plan->full_price) && (float)$plan->full_price > 0 ? $plan->full_price : $plan->price), 2, ',', ''), 'status' => (int)$plan->status, 'sort' => (int)$plan->sort)); ?>'>Editar</button>
            <button class="btn btn-sm btn-outline-danger vip-delete-plan" data-plan="<?php echo (int)$plan->id; ?>">Excluir</button>
          </td>
        </tr>
        <?php } ?>
        <?php if (empty($plans)) { ?>
        <tr><td colspan="6" class="text-center text-muted">Nenhum plano cadastrado.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Novo plano / editar</h3></div>
  <div class="card-body">
    <form class="form actionForm" action="<?php echo cn("$module/ajax_save_plan"); ?>" data-redirect="<?php echo cn("$module/plans"); ?>" method="POST">
      <input type="hidden" name="plan_id" id="vip-plan-id" value="">
      <div class="form-body">
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label>Nome do plano</label>
              <input type="text" class="form-control square" name="name" id="vip-plan-name" placeholder="Ex: 30 dias" value="">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Duração em dias (0 = vitalício)</label>
              <input type="number" min="0" class="form-control square" name="days" id="vip-plan-days" value="30">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Preço com desconto fixo (R$)</label>
              <input type="text" class="form-control square" name="price" id="vip-plan-price" placeholder="Ex: 22,00" value="">
            </div>
          </div>
          <div class="col-md-3">
            <div class="form-group">
              <label>Preço cheio de referência (R$)</label>
              <input type="text" class="form-control square" name="full_price" id="vip-plan-full-price" placeholder="Ex: 44,00" value="">
              <small class="text-muted">O Pix cobra sempre o preço com desconto fixo, sem prazo. O preço cheio serve só de referência para calcular o percentual exibido no botão.</small>
            </div>
          </div>
          <div class="col-md-2">
            <div class="form-group">
              <label>Ordem</label>
              <input type="number" class="form-control square" name="sort" id="vip-plan-sort" value="1">
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label><input type="checkbox" name="status" id="vip-plan-status" value="1" checked> Plano ativo (aparece no bot)</label>
            </div>
          </div>
          <div class="col-md-12">
            <button type="submit" class="btn btn-primary btn-min-width mr-1 mb-1">Salvar plano</button>
            <button type="button" class="btn btn-outline-secondary mb-1" id="vip-plan-clear">Limpar formulário</button>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>

<script>
function vipResult(result){
  try { result = JSON.parse(result); } catch(e) { result = {status: 'error', message: 'Resposta inválida do servidor'}; }
  var cls = (result.status === 'success') ? 'alert-success' : 'alert-danger';
  $('#vip-result').html('<div class="alert ' + cls + '">' + result.message + '</div>');
  if (result.status === 'success') { setTimeout(function(){ location.reload(); }, 1200); }
}
$(document).on('click', '.vip-edit-plan', function(){
  var d = $(this).data('plan');
  $('#vip-plan-id').val(d.id);
  $('#vip-plan-name').val(d.name);
  $('#vip-plan-days').val(d.days);
  $('#vip-plan-price').val(d.price);
  $('#vip-plan-full-price').val(d.full_price);
  $('#vip-plan-sort').val(d.sort);
  $('#vip-plan-status').prop('checked', d.status === 1);
  window.scrollTo(0, document.body.scrollHeight);
});
$(document).on('click', '#vip-plan-clear', function(){
  $('#vip-plan-id').val('');
  $('#vip-plan-name').val('');
  $('#vip-plan-days').val('30');
  $('#vip-plan-price').val('');
  $('#vip-plan-full-price').val('');
  $('#vip-plan-sort').val('1');
  $('#vip-plan-status').prop('checked', true);
});
$(document).on('click', '.vip-delete-plan', function(){
  if (!confirm('Excluir este plano? Assinaturas existentes não são afetadas.')) { return; }
  $.post('<?php echo cn('vipbot/ajax_delete_plan'); ?>', {token: token, plan_id: $(this).data('plan')}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
</script>
