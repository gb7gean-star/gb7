<?php
  $data_link = (object)array(
    'link'  => cn('client/afiliados'),
    'name'  => 'Afiliados'
  );
?>
<?php echo Modules::run("blocks/user_header_top", $data_link); ?>

<section class="client">
  <div class="container">
    <div class="row justify-content-md-center">

      <div class="col-md-10">
        <div class="sg-aff__hero">
          <div>
            <h1 class="sg-aff__title">Programa de Afiliados</h1>
            <p class="sg-aff__sub">Divulgue seu link e ganhe <?php echo number_format((float)affiliate_commission_percent(), 0, ',', '.'); ?>% de cada compra feita por ele. O valor cai no seu saldo e você usa para comprar serviços aqui no site.</p>
          </div>
          <span class="sg-aff__badge"><?php echo number_format((float)affiliate_commission_percent(), 0, ',', '.'); ?>% por indicação</span>
        </div>
      </div>

      <div class="col-md-10">
        <div class="sg-aff__how">
          <h2 class="sg-aff__how-title">Como funciona</h2>
          <div class="sg-aff__how-grid">
            <div class="sg-aff__how-step"><span class="sg-aff__how-num">1</span><p><strong>Crie sua conta</strong> e ative como afiliado.</p></div>
            <div class="sg-aff__how-step"><span class="sg-aff__how-num">2</span><p><strong>Copie seu link</strong> e divulgue onde quiser.</p></div>
            <div class="sg-aff__how-step"><span class="sg-aff__how-num">3</span><p>Cada compra feita pelo seu link rende <strong><?php echo number_format((float)affiliate_commission_percent(), 0, ',', '.'); ?>% no seu saldo</strong>.</p></div>
            <div class="sg-aff__how-step"><span class="sg-aff__how-num">4</span><p><strong>Use o saldo</strong> para comprar serviços no site.</p></div>
          </div>
        </div>
      </div>

      <div class="col-md-10">
        <div id="resultActionForm">
        <?php $sg_welcome = $this->session->flashdata('affiliate_welcome'); if (!empty($sg_welcome)) { ?>
          <div class="sg-aff__welcome"><i class="fa-solid fa-circle-check"></i> <?php echo strip_tags($sg_welcome); ?></div>
        <?php } ?>
        <?php if (empty($uid) || empty($dashboard)) { ?>
          <div class="row">
            <div class="col-md-6">
              <div class="card client_form sg-aff__card">
                <div class="card-header"><h3 class="card-title">Entrar no meu painel</h3></div>
                <div class="card-body">
                  <form class="form actionForm" action="<?php echo cn($module."/ajax_affiliate_login"); ?>" data-redirect="<?php echo cn('client/afiliados'); ?>" method="POST">
                    <div id="alert-message"></div>
                    <div class="form-group">
                      <label class="form-label">E-mail <span class="form-required">*</span></label>
                      <input type="email" name="email" class="form-control" placeholder="seu@email.com" required>
                    </div>
                    <div class="form-group">
                      <label class="form-label">Senha <span class="form-required">*</span></label>
                      <input type="password" name="password" class="form-control" placeholder="Sua senha" required>
                      <small class="text-muted">Se sua conta foi criada por um pedido e nunca teve senha, a senha que você digitar aqui vira a senha da conta.</small>
                    </div>
                    <button type="submit" class="btn btn-primary">Entrar</button>
                  </form>
                </div>
              </div>
            </div>
            <div class="col-md-6">
              <div class="card client_form sg-aff__card">
                <div class="card-header"><h3 class="card-title">Criar conta de afiliado</h3></div>
                <div class="card-body">
                  <form class="form actionForm" action="<?php echo cn($module."/ajax_affiliate_signup"); ?>" data-redirect="<?php echo cn('client/afiliados'); ?>" method="POST">
                    <div id="alert-message"></div>
                    <div class="form-group">
                      <label class="form-label">Nome <span class="form-required">*</span></label>
                      <input type="text" name="first_name" class="form-control" placeholder="Seu nome" required>
                    </div>
                    <div class="form-group">
                      <label class="form-label">E-mail <span class="form-required">*</span></label>
                      <input type="email" name="email" class="form-control" placeholder="seu@email.com" required>
                    </div>
                    <div class="form-group">
                      <label class="form-label">Senha <span class="form-required">*</span></label>
                      <input type="password" name="password" class="form-control" placeholder="Mínimo 6 caracteres" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Criar conta e virar afiliado</button>
                  </form>
                </div>
              </div>
            </div>
          </div>
        <?php } elseif ((int)$dashboard['user']->is_affiliate !== 1) { ?>
          <div class="card client_form sg-aff__card">
            <div class="card-header"><h3 class="card-title">Torne-se afiliado</h3></div>
            <div class="card-body">
              <p>Olá, <strong><?php echo strip_tags($dashboard['user']->first_name ?: $dashboard['user']->email); ?></strong>! Ative o afiliado para receber seu link e ganhar <?php echo number_format((float)affiliate_commission_percent(), 0, ',', '.'); ?>% de cada compra indicada.</p>
              <form class="form actionForm" action="<?php echo cn($module."/ajax_affiliate_activate"); ?>" data-redirect="<?php echo cn('client/afiliados'); ?>" method="POST">
                <button type="submit" class="btn btn-primary">Quero ser afiliado</button>
              </form>
            </div>
          </div>
        <?php } else { ?>
          <?php $aff_link = affiliate_link((int)$dashboard['user']->id); ?>
          <div class="card client_form sg-aff__card sg-aff__link-card">
            <div class="card-header"><h3 class="card-title"><i class="fa-solid fa-link"></i> Seu link de afiliado</h3></div>
            <div class="card-body">
              <div class="input-group">
                <input type="text" id="aff-link" class="form-control" value="<?php echo strip_tags($aff_link); ?>" readonly onclick="this.select()">
                <div class="input-group-append">
                  <button type="button" class="btn btn-primary" onclick="navigator.clipboard.writeText(document.getElementById('aff-link').value); this.textContent='Copiado!'; setTimeout(()=>{this.textContent='Copiar link';}, 2000);">Copiar link</button>
                </div>
              </div>
              <small class="text-muted">Quem comprar pelo seu link nos próximos <?php echo (int)affiliate_cookie_days(); ?> dias conta para você. Você não ganha comissão comprando pelo próprio link.</small>
            </div>
          </div>

          <div class="row sg-aff__stats">
            <div class="col-md-3 col-6">
              <div class="card sg-aff__stat"><div class="card-body text-center">
                <div class="sg-aff__stat-num sg-aff__stat-num--blue"><?php echo (int)$dashboard['clicks']; ?></div>
                <div class="text-muted">Cliques no link</div>
              </div></div>
            </div>
            <div class="col-md-3 col-6">
              <div class="card sg-aff__stat"><div class="card-body text-center">
                <div class="sg-aff__stat-num sg-aff__stat-num--blue"><?php echo count($dashboard['referrals']); ?></div>
                <div class="text-muted">Compras indicadas</div>
              </div></div>
            </div>
            <div class="col-md-3 col-6">
              <div class="card sg-aff__stat"><div class="card-body text-center">
                <div class="sg-aff__stat-num sg-aff__stat-num--green"><?php echo affiliate_brl($dashboard['earned']); ?></div>
                <div class="text-muted">Total ganho</div>
              </div></div>
            </div>
            <div class="col-md-3 col-6">
              <div class="card sg-aff__stat sg-aff__stat--balance"><div class="card-body text-center">
                <div class="sg-aff__stat-num sg-aff__stat-num--blue"><?php echo affiliate_brl($dashboard['user']->balance); ?></div>
                <div class="text-muted">Saldo disponível</div>
              </div></div>
            </div>
          </div>

          <!-- Botão fora dos cards: dentro do card de saldo ele deixava
               o card mais alto e o vizinho ("Total ganho") com um vazio
               enorme embaixo por causa do alinhamento da grade. -->
          <a href="<?php echo cn(); ?>" class="btn btn-primary btn-block" style="margin-bottom:20px;">Usar saldo na loja</a>

          <div class="card client_form sg-aff__card" style="margin-bottom:20px;">
            <div class="card-header"><h3 class="card-title">Compras indicadas</h3></div>
            <div class="table-responsive">
              <table class="table table-hover table-vcenter card-table">
                <thead><tr><th>Data</th><th>Comprador</th><th>Serviço</th><th>Qtd.</th><th>Valor da compra</th><th>Sua comissão</th><th>Status</th></tr></thead>
                <tbody>
                <?php if (!empty($dashboard['referrals'])) { foreach ($dashboard['referrals'] as $ref) { ?>
                  <tr>
                    <td><?php echo !empty($ref->created) ? date('d/m/Y H:i', strtotime($ref->created)) : '-'; ?></td>
                    <td><?php echo strip_tags($ref->buyer_email ?: ('#' . (int)$ref->buyer_uid)); ?></td>
                    <td><?php echo strip_tags($ref->service_name ?: '—'); ?></td>
                    <td><?php echo strip_tags($ref->quantity ?: '—'); ?></td>
                    <td><?php echo affiliate_brl($ref->amount); ?></td>
                    <td><strong><?php echo affiliate_brl($ref->commission); ?></strong></td>
                    <td><?php echo ($ref->status === 'approved') ? '<span class="badge badge-success">Aprovada</span>' : '<span class="badge badge-danger">Estornada</span>'; ?></td>
                  </tr>
                <?php }} else { ?>
                  <tr><td colspan="7" class="text-center text-muted">Nenhuma compra indicada ainda. Divulgue seu link!</td></tr>
                <?php } ?>
                </tbody>
              </table>
            </div>
          </div>

          <div class="card client_form sg-aff__card">
            <div class="card-header"><h3 class="card-title">Extrato do saldo</h3></div>
            <div class="table-responsive">
              <table class="table table-hover table-vcenter card-table">
                <thead><tr><th>Data</th><th>Descrição</th><th>Valor</th></tr></thead>
                <tbody>
                <?php if (!empty($dashboard['ledger'])) { foreach ($dashboard['ledger'] as $entry) { ?>
                  <tr>
                    <td><?php echo !empty($entry->created) ? date('d/m/Y H:i', strtotime($entry->created)) : '-'; ?></td>
                    <td><?php echo strip_tags($entry->description); ?></td>
                    <td style="color:<?php echo ($entry->type === 'credit') ? '#16a34a' : '#dc2626'; ?>; font-weight:700;"><?php echo ($entry->type === 'credit' ? '+' : '') . affiliate_brl($entry->amount); ?></td>
                  </tr>
                <?php }} else { ?>
                  <tr><td colspan="3" class="text-center text-muted">Nenhuma movimentação ainda.</td></tr>
                <?php } ?>
                </tbody>
              </table>
            </div>
          </div>
        <?php } ?>
        </div>
      </div>

    </div>
  </div>
</section>
