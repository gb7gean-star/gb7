<?php
  $bot_token_set = !empty($settings['bot_token']);
  $mp_token_set = !empty($settings['mp_access_token']);
  $mp_secret_set = !empty($settings['mp_webhook_secret']);
  $mask = function($v){ return ($v === '') ? '' : '••••••••' . substr($v, -4); };
?>

<div class="page-header">
  <h1 class="page-title">Configurações da GB7 STORE</h1>
</div>

<div class="row justify-content-md-center">
  <div class="col-md-10">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Bot do Telegram e Mercado Pago</h3>
      </div>
      <div class="card-body">
        <form class="form actionForm" action="<?php echo cn("$module/ajax_settings"); ?>" data-redirect="<?php echo cn("$module/settings"); ?>" method="POST">
          <div class="form-body">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Token do bot (BotFather) *</label>
                  <input type="password" class="form-control square" name="bot_token" placeholder="<?php echo $bot_token_set ? $mask($settings['bot_token']) . ' — salvo (deixe vazio para manter)' : 'Cole o token do bot aqui'; ?>" autocomplete="off">
                  <small class="text-muted">Nunca compartilhe esse token. Deixe vazio para manter o atual.</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Username do bot (sem @)</label>
                  <input type="text" class="form-control square" name="bot_username" placeholder="Ex: gb7store_bot" value="<?php echo strip_tags($settings['bot_username']); ?>">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Username do suporte (sem @)</label>
                  <input type="text" class="form-control square" name="support_username" placeholder="Ex: seu_usuario" value="<?php echo strip_tags($settings['support_username']); ?>">
                  <small class="text-muted">Quem o cliente procura no Telegram quando toca em Suporte.</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Chat ID para notificações de venda</label>
                  <input type="text" class="form-control square" name="notify_chat_id" placeholder="Ex: 123456789" value="<?php echo strip_tags($settings['notify_chat_id']); ?>">
                  <small class="text-muted">Seu ID no Telegram (pegue no @userinfobot). Recebe aviso de venda entregue, estoque baixo e estoque zerado. Vazio = sem notificação.</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Avisar estoque baixo com quantas contas ou menos?</label>
                  <input type="number" min="0" class="form-control square" name="stock_low_threshold" placeholder="Ex: 3" value="<?php echo (int)$settings['stock_low_threshold']; ?>">
                  <small class="text-muted">Quando uma variação chegar a esse número de contas disponíveis (ou menos), o bot te avisa no Telegram para repor antes de zerar.</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Access Token do Mercado Pago</label>
                  <input type="password" class="form-control square" name="mp_access_token" placeholder="<?php echo $mp_token_set ? $mask($settings['mp_access_token']) . ' — salvo (deixe vazio para manter)' : 'Vazio = usa o token do painel SMM'; ?>" autocomplete="off">
                  <small class="text-muted">Vazio = usa o mesmo token de produção do painel SMM. Preencha só se a loja usar outra conta do MP.</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Webhook Secret do Mercado Pago</label>
                  <input type="password" class="form-control square" name="mp_webhook_secret" placeholder="<?php echo $mp_secret_set ? $mask($settings['mp_webhook_secret']) . ' — salvo (deixe vazio para manter)' : 'Secret Key do painel do MP'; ?>" autocomplete="off">
                  <small class="text-muted">É a "Secret Key" gerada em Suas integrações → Webhooks no painel do Mercado Pago. Sem ela, o webhook ainda funciona, mas a assinatura não é validada (a confirmação continua sendo feita pela consulta à API).</small>
                </div>
              </div>
              <div class="col-md-12">
                <button type="submit" class="btn btn-primary btn-min-width mr-1 mb-1">Salvar configurações</button>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Webhooks</h3>
      </div>
      <div class="card-body">
        <div class="form-group">
          <label>Webhook do Telegram</label>
          <input type="text" class="form-control square" readonly value="<?php echo strip_tags($webhook_tg); ?>">
        </div>
        <div class="form-group">
          <label>Webhook do Mercado Pago</label>
          <input type="text" class="form-control square" readonly value="<?php echo strip_tags($webhook_mp); ?>">
          <small class="text-muted">Cadastre essa URL no painel do Mercado Pago (Suas integrações → Webhooks) para receber as notificações de pagamento.</small>
        </div>
        <div id="gb7-webhook-result"></div>
        <button type="button" class="btn btn-primary" id="gb7-set-webhook">Definir webhook do Telegram</button>
        <small class="text-muted d-block mt-2">Depois de colar o token e salvar, clique aqui para o Telegram começar a enviar as mensagens do bot para este site.</small>
      </div>
    </div>
  </div>
</div>

<script>
$(document).on('click', '#gb7-set-webhook', function(){
  var btn = $(this);
  btn.prop('disabled', true).text('Definindo...');
  $.post('<?php echo cn('gb7store/ajax_set_webhook'); ?>', {token: token}, function(result){
    try { result = JSON.parse(result); } catch(e) { result = {status: 'error', message: 'Resposta inválida do servidor'}; }
    var cls = (result.status === 'success') ? 'alert-success' : 'alert-danger';
    $('#gb7-webhook-result').html('<div class="alert ' + cls + '">' + result.message + '</div>');
    btn.prop('disabled', false).text('Definir webhook do Telegram');
  }).fail(function(){
    $('#gb7-webhook-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>');
    btn.prop('disabled', false).text('Definir webhook do Telegram');
  });
});
</script>
