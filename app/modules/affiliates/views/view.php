<div class="page-header">
  <h1 class="page-title">Afiliado: <?php echo strip_tags($affiliate->first_name ?: $affiliate->email); ?></h1>
  <div class="page-options">
    <a href="<?php echo cn($module); ?>" class="btn btn-primary">Voltar para a lista</a>
  </div>
</div>

<div class="row">
  <div class="col-md-3 col-6">
    <div class="card"><div class="card-body text-center">
      <div style="font-size:26px; font-weight:800; color:#2563EB;"><?php echo (int)$affiliate->clicks; ?></div>
      <div class="text-muted">Cliques</div>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card"><div class="card-body text-center">
      <div style="font-size:26px; font-weight:800; color:#2563EB;"><?php echo (int)$affiliate->orders_count; ?></div>
      <div class="text-muted">Compras indicadas</div>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card"><div class="card-body text-center">
      <div style="font-size:26px; font-weight:800; color:#16a34a;"><?php echo affiliate_brl($affiliate->earned); ?></div>
      <div class="text-muted">Total ganho</div>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card"><div class="card-body text-center">
      <div style="font-size:26px; font-weight:800; color:#2563EB;"><?php echo affiliate_brl($affiliate->balance); ?></div>
      <div class="text-muted">Saldo atual</div>
    </div></div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Dados</h3></div>
      <div class="card-body">
        <p><strong>E-mail:</strong> <?php echo strip_tags($affiliate->email); ?></p>
        <p><strong>Link:</strong> <code><?php echo strip_tags(affiliate_link((int)$affiliate->id)); ?></code></p>
        <p><strong>Status:</strong> <?php echo ((int)$affiliate->is_affiliate === 1) ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-danger">Inativo</span>'; ?>
        <a href="<?php echo cn($module . '/ajax_toggle/' . (int)$affiliate->id); ?>" class="btn btn-sm btn-secondary ajaxChangeStatus" style="margin-left:10px;">Ativar/Desativar</a></p>
        <p><strong>Desde:</strong> <?php echo !empty($affiliate->affiliate_since) ? date('d/m/Y H:i', strtotime($affiliate->affiliate_since)) : '-'; ?> <small class="text-muted">(data em que virou afiliado)</small></p>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Ajustar saldo</h3></div>
      <div class="card-body">
        <p class="text-muted">Saldo atual: <strong><?php echo affiliate_brl($affiliate->balance); ?></strong></p>
        <form class="form actionForm" action="<?php echo cn($module . '/ajax_adjust_balance/' . (int)$affiliate->id); ?>" data-redirect="<?php echo cn($module . '/view/' . (int)$affiliate->id); ?>" method="POST">
          <div class="row">
            <div class="col-md-3">
              <div class="form-group">
                <label class="form-label">Valor (R$) <span class="form-required">*</span></label>
                <input type="text" name="balance_amount" class="form-control" placeholder="Ex: 10,00" required>
              </div>
            </div>
            <div class="col-md-3">
              <div class="form-group">
                <label class="form-label">Ação <span class="form-required">*</span></label>
                <select name="balance_action" class="form-control">
                  <option value="add">Adicionar ao saldo</option>
                  <option value="remove">Remover do saldo</option>
                </select>
              </div>
            </div>
            <div class="col-md-6">
              <div class="form-group">
                <label class="form-label">Motivo / observação (opcional)</label>
                <input type="text" name="balance_reason" class="form-control" placeholder="Ex: bônus de indicação" maxlength="120">
              </div>
            </div>
          </div>
          <small class="text-muted d-block" style="margin-bottom:12px;">Remover não pode deixar o saldo negativo: se o valor for maior que o saldo atual, nada é alterado. O ajuste fica registrado no extrato do afiliado como "Ajuste manual do admin".</small>
          <button type="submit" class="btn btn-primary">Aplicar ajuste</button>
        </form>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Compras indicadas</h3></div>
      <div class="table-responsive">
        <table class="table table-hover table-bordered table-vcenter card-table">
          <thead><tr><th>Data</th><th>Comprador</th><th>Serviço</th><th>Qtd.</th><th>Valor da compra</th><th>Comissão</th><th>Status do pedido</th><th>Indicação</th></tr></thead>
          <tbody>
            <?php if (!empty($referrals)) { foreach ($referrals as $ref) { ?>
            <tr>
              <td><?php echo !empty($ref->created) ? date('d/m/Y H:i', strtotime($ref->created)) : '-'; ?></td>
              <td><?php echo strip_tags($ref->buyer_email ?: ('#' . (int)$ref->buyer_uid)); ?></td>
              <td><?php echo strip_tags($ref->service_name ?: '—'); ?></td>
              <td><?php echo strip_tags($ref->quantity ?: '—'); ?></td>
              <td><?php echo affiliate_brl($ref->amount); ?></td>
              <td><strong><?php echo affiliate_brl($ref->commission); ?></strong></td>
              <td><?php echo strip_tags($ref->order_status ?: '—'); ?></td>
              <td><?php echo ($ref->status === 'approved') ? '<span class="badge badge-success">Aprovada</span>' : '<span class="badge badge-danger">Estornada</span>'; ?></td>
            </tr>
            <?php }} else { ?>
            <tr><td colspan="8" class="text-center text-muted">Nenhuma compra indicada.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Extrato do saldo</h3></div>
      <div class="table-responsive">
        <table class="table table-hover table-bordered table-vcenter card-table">
          <thead><tr><th>Data</th><th>Descrição</th><th>Valor</th></tr></thead>
          <tbody>
            <?php if (!empty($ledger)) { foreach ($ledger as $entry) { ?>
            <tr>
              <td><?php echo !empty($entry->created) ? date('d/m/Y H:i', strtotime($entry->created)) : '-'; ?></td>
              <td><?php echo strip_tags($entry->description); ?></td>
              <td style="color:<?php echo ($entry->type === 'credit') ? '#16a34a' : '#dc2626'; ?>; font-weight:700;"><?php echo ($entry->type === 'credit' ? '+' : '') . affiliate_brl($entry->amount); ?></td>
            </tr>
            <?php }} else { ?>
            <tr><td colspan="3" class="text-center text-muted">Nenhuma movimentação.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
