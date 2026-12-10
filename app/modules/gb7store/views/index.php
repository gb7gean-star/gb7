<?php
  $status_labels = array(
    'pending'   => '<span class="badge badge-warning">Pendente</span>',
    'approved'  => '<span class="badge badge-info">Aprovado</span>',
    'delivered' => '<span class="badge badge-success">Entregue</span>',
    'cancelled' => '<span class="badge badge-danger">Cancelado</span>',
  );
?>

<div class="page-header">
  <h1 class="page-title">GB7 STORE</h1>
</div>

<?php if (!$bot_configured) { ?>
<div class="alert alert-warning">
  <strong>Bot ainda não configurado.</strong> Vá em <a href="<?php echo cn('gb7store/settings'); ?>">Configurações</a>, cole o token do bot criado no @BotFather e clique em "Definir webhook".
</div>
<?php } ?>

<div class="mb-3 sg-tabs">
  <a href="<?php echo cn('gb7store'); ?>" class="btn btn-sm btn-primary">Dashboard</a>
  <a href="<?php echo cn('gb7store/products'); ?>" class="btn btn-sm btn-outline-primary">Produtos</a>
  <a href="<?php echo cn('gb7store/orders'); ?>" class="btn btn-sm btn-outline-primary">Pedidos</a>
  <a href="<?php echo cn('gb7store/settings'); ?>" class="btn btn-sm btn-outline-primary">Configurações</a>
  <a href="<?php echo cn('gb7store/logs'); ?>" class="btn btn-sm btn-outline-primary">Logs</a>
</div>

<div class="row">
  <div class="col-sm-6 col-lg-3">
    <div class="card">
      <div class="card-body">
        <div class="text-muted">Faturamento (aprovados + entregues)</div>
        <h3 class="mt-1">R$ <?php echo number_format((float)$stats['revenue'], 2, ',', '.'); ?></h3>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-2">
    <div class="card">
      <div class="card-body">
        <div class="text-muted">Total de pedidos</div>
        <h3 class="mt-1"><?php echo (int)$stats['total_orders']; ?></h3>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-2">
    <div class="card">
      <div class="card-body">
        <div class="text-muted">Pendentes</div>
        <h3 class="mt-1"><?php echo (int)$stats['pending']; ?></h3>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-2">
    <div class="card">
      <div class="card-body">
        <div class="text-muted">Aprovados</div>
        <h3 class="mt-1"><?php echo (int)$stats['approved']; ?></h3>
      </div>
    </div>
  </div>
  <div class="col-sm-6 col-lg-3">
    <div class="card">
      <div class="card-body">
        <div class="text-muted">Produtos cadastrados</div>
        <h3 class="mt-1"><?php echo (int)$stats['products']; ?></h3>
        <a href="<?php echo cn('gb7store/products'); ?>" class="btn btn-sm btn-primary mt-2">Ver produtos</a>
        <a href="<?php echo cn('gb7store/orders'); ?>" class="btn btn-sm btn-outline-primary mt-2">Ver pedidos</a>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Endpoints (webhooks públicos)</h3>
      </div>
      <div class="card-body">
        <p class="mb-1"><strong>Telegram:</strong> <code><?php echo strip_tags($webhook_tg); ?></code></p>
        <p class="mb-0"><strong>Mercado Pago:</strong> <code><?php echo strip_tags($webhook_mp); ?></code></p>
        <small class="text-muted">O webhook do Mercado Pago deve estar configurado no painel de desenvolvedores do MP (ou use a notification_url gerada em cada Pix). O secret de assinatura vai em Configurações.</small>
      </div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-7">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title sg-card-title">Pedidos recentes</h3>
      </div>
      <div class="table-responsive sg-table-wrap">
        <table class="table table-hover table-vcenter card-table">
          <thead>
            <tr><th>#</th><th>Produto</th><th>Comprador</th><th>Valor</th><th>Status</th><th>Data</th></tr>
          </thead>
          <tbody>
            <?php if (!empty($recent_orders)) { foreach ($recent_orders as $o) { ?>
            <tr>
              <td><?php echo (int)$o->id; ?></td>
              <td><?php echo strip_tags($o->product_name); ?></td>
              <td><?php echo !empty($o->telegram_username) ? '@' . strip_tags($o->telegram_username) : strip_tags($o->telegram_user_id); ?></td>
              <td>R$ <?php echo number_format((float)$o->amount, 2, ',', '.'); ?></td>
              <td><?php echo isset($status_labels[$o->status]) ? $status_labels[$o->status] : strip_tags($o->status); ?></td>
              <td class="text-muted"><?php echo date('d/m/Y H:i', strtotime($o->created)); ?></td>
            </tr>
            <?php } } else { ?>
            <tr><td colspan="6" class="text-center text-muted">Nenhum pedido ainda.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <div class="col-md-5">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Últimos eventos</h3>
        <div class="card-options"><a href="<?php echo cn('gb7store/logs'); ?>" class="btn btn-sm btn-outline-primary">Ver todos</a></div>
      </div>
      <div class="card-body">
        <?php if (!empty($recent_logs)) { foreach ($recent_logs as $l) { ?>
        <p class="mb-2"><span class="badge badge-info"><?php echo strip_tags($l->type); ?></span> <?php echo strip_tags($l->message); ?><br><small class="text-muted"><?php echo date('d/m/Y H:i', strtotime($l->created)); ?></small></p>
        <?php } } else { ?>
        <p class="text-muted">Nenhum evento registrado.</p>
        <?php } ?>
      </div>
    </div>
  </div>
</div>
