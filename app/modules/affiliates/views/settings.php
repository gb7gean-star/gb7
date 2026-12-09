<div class="page-header">
  <h1 class="page-title">Configurações de Afiliados</h1>
  <div class="page-options">
    <a href="<?php echo cn($module); ?>" class="btn btn-primary">Voltar para a lista</a>
  </div>
</div>

<div class="row">
  <div class="col-md-8">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Programa de afiliados</h3></div>
      <div class="card-body">
        <form class="form actionForm" action="<?php echo cn($module . '/ajax_settings'); ?>" data-redirect="<?php echo cn($module . '/settings'); ?>" method="POST">
          <div class="form-group">
            <label class="custom-switch">
              <input type="hidden" name="affiliate_enabled" value="0">
              <input type="checkbox" name="affiliate_enabled" class="custom-switch-input" value="1" <?php if (affiliate_enabled()) echo 'checked'; ?>>
              <span class="custom-switch-indicator"></span>
              <span class="custom-switch-description">Programa de afiliados ativo</span>
            </label>
            <small class="text-muted d-block">Desativado, os links param de registrar cliques e nenhuma comissão nova é creditada.</small>
          </div>
          <div class="form-group">
            <label class="form-label">Comissão por compra indicada (%)</label>
            <input type="text" name="affiliate_commission_percent" class="form-control" value="<?php echo number_format((float)affiliate_commission_percent(), 2, ',', '.'); ?>">
            <small class="text-muted">% do valor pago pelo cliente (já com desconto de cupom, se houver). Vale para as próximas compras.</small>
          </div>
          <div class="form-group">
            <label class="form-label">Prazo do cookie de atribuição (dias)</label>
            <input type="number" name="affiliate_cookie_days" class="form-control" min="1" max="365" value="<?php echo (int)affiliate_cookie_days(); ?>">
            <small class="text-muted">Se o cliente comprar dentro deste prazo depois de clicar no link, a comissão vai para o afiliado.</small>
          </div>
          <button type="submit" class="btn btn-primary">Salvar</button>
        </form>
      </div>
    </div>
  </div>
  <div class="col-md-4">
    <div class="card">
      <div class="card-header"><h3 class="card-title">Como funciona</h3></div>
      <div class="card-body">
        <p>1. O usuário cria a conta e ativa o afiliado em <a href="<?php echo cn('client/afiliados'); ?>" target="_blank">/client/afiliados</a>.</p>
        <p>2. Ele divulga o link <code><?php echo strip_tags(cn('?ref=ID')); ?></code> com o id dele.</p>
        <p>3. Cada clique é registrado; cada compra paga pelo link gera a comissão no saldo dele.</p>
        <p>4. O afiliado usa o saldo para comprar serviços (opção "Pagar com saldo" no checkout, só para quem está logado).</p>
        <p>5. Se um pedido for cancelado/estornado no admin, a comissão é estornada do saldo dele.</p>
      </div>
    </div>
  </div>
</div>
