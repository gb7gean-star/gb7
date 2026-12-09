<div class="page-header">
  <h1 class="page-title">Afiliados</h1>
  <div class="page-options">
    <a href="<?php echo cn($module . '/settings'); ?>" class="btn btn-primary"><i class="fe fe-settings"></i> Configurações</a>
  </div>
</div>

<div class="row">
  <div class="col-md-3 col-6">
    <div class="card"><div class="card-body text-center">
      <div style="font-size:26px; font-weight:800; color:#2563EB;"><?php echo (int)$stats->affiliates; ?></div>
      <div class="text-muted">Afiliados ativos</div>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card"><div class="card-body text-center">
      <div style="font-size:26px; font-weight:800; color:#2563EB;"><?php echo (int)$stats->clicks; ?></div>
      <div class="text-muted">Cliques nos links</div>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card"><div class="card-body text-center">
      <div style="font-size:26px; font-weight:800; color:#2563EB;"><?php echo (int)$stats->orders_count; ?></div>
      <div class="text-muted">Compras indicadas</div>
    </div></div>
  </div>
  <div class="col-md-3 col-6">
    <div class="card"><div class="card-body text-center">
      <div style="font-size:26px; font-weight:800; color:#16a34a;"><?php echo affiliate_brl($stats->earned); ?></div>
      <div class="text-muted">Comissões pagas</div>
    </div></div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Afiliados</h3>
      </div>
      <div class="table-responsive">
        <table class="table table-hover table-bordered table-vcenter card-table">
          <thead>
            <tr>
              <th>Afiliado</th>
              <th>Link</th>
              <th class="text-center">Cliques</th>
              <th class="text-center">Pedidos</th>
              <th>Total ganho</th>
              <th>Saldo</th>
              <th>Status</th>
              <th class="text-center">Ação</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($affiliates)) { foreach ($affiliates as $row) { ?>
            <tr>
              <td>
                <div class="title"><strong><?php echo strip_tags($row->first_name ?: $row->email); ?></strong></div>
                <div class="text-muted"><?php echo strip_tags($row->email); ?></div>
              </td>
              <td><code><?php echo strip_tags(affiliate_link((int)$row->id)); ?></code></td>
              <td class="text-center"><?php echo (int)$row->clicks; ?></td>
              <td class="text-center"><?php echo (int)$row->orders_count; ?></td>
              <td><?php echo affiliate_brl($row->earned); ?></td>
              <td><?php echo affiliate_brl($row->balance); ?></td>
              <td><?php echo ((int)$row->is_affiliate === 1) ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-danger">Inativo</span>'; ?></td>
              <td class="text-center">
                <a href="<?php echo cn($module . '/view/' . (int)$row->id); ?>" class="btn btn-sm btn-primary">Detalhes</a>
              </td>
            </tr>
            <?php }} else { ?>
            <tr><td colspan="8" class="text-center text-muted">Nenhum afiliado ainda.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
