<?php
  $mask = function($v){ return ($v === '') ? '—' : '••••' . substr($v, -4); };
?>

<div class="page-header">
  <h1 class="page-title sg-page-title">SMM BOT — Bots do Telegram</h1>
</div>

<?php if (!empty($saved)) { ?>
<div class="alert alert-success">Ação concluída com sucesso!</div>
<?php } ?>
<?php if (!empty($error)) { ?>
<div class="alert alert-danger"><?php echo strip_tags($error); ?></div>
<?php } ?>

<div class="mb-3 sg-tabs">
  <a href="<?php echo cn('smmbot/bots'); ?>" class="btn btn-sm btn-primary">Bots</a>
  <a href="<?php echo cn('smmbot/orders'); ?>" class="btn btn-sm btn-outline-primary">Pedidos SMM</a>
  <a href="<?php echo cn('gb7store/settings'); ?>" class="btn btn-sm btn-outline-primary">Configurações GB7 STORE</a>
</div>

<div class="alert alert-info">
  <strong>Como adicionar um segundo bot:</strong> crie o bot no @BotFather, cole o token abaixo com um slug (ex.: <code>smm1</code>), salve e clique em <strong>Definir webhook</strong>.
  O bot Guest (<code>guest</code>) vende Guest + SMM e mantém a URL atual dele (<code>checkout/gb7store/telegram</code>); os demais usam <code>checkout/smmbot/telegram/&lt;slug&gt;</code>.
  O token e o secret nunca são exibidos inteiros aqui — só os últimos 4 caracteres.
</div>

<div class="row">
  <div class="col-md-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title sg-card-title">Bots cadastrados</h3>
      </div>
      <div class="table-responsive sg-table-wrap">
        <table class="table table-hover table-bordered table-vcenter card-table">
          <thead>
            <tr>
              <th>Bot</th>
              <th>Slug / Webhook</th>
              <th>Módulos</th>
              <th class="sg-hide-sm">Token / Secret</th>
              <th>Status</th>
              <th class="text-center">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($bots as $b) { ?>
            <tr>
              <td>
                <strong><?php echo strip_tags($b->name); ?></strong><br>
                <small class="text-muted"><?php echo !empty($b->bot_username) ? '@' . strip_tags($b->bot_username) : 'sem username'; ?></small>
              </td>
              <td>
                <code><?php echo strip_tags($b->slug); ?></code><br>
                <small class="text-muted"><?php echo strip_tags($b->webhook_url); ?></small>
              </td>
              <td>
                <?php echo ((int)$b->module_guest === 1) ? '<span class="badge badge-info">Guest</span> ' : ''; ?>
                <?php echo ((int)$b->module_smm === 1) ? '<span class="badge badge-primary">SMM</span>' : ''; ?>
              </td>
              <td class="sg-hide-sm">
                <small>token: <?php echo strip_tags($b->token_masked); ?><br>
                secret: <?php echo strip_tags($b->secret_masked); ?></small>
              </td>
              <td><?php echo ((int)$b->status === 1) ? '<span class="badge badge-success">Ativo</span>' : '<span class="badge badge-danger">Inativo</span>'; ?></td>
              <td class="text-center">
                <button class="btn btn-sm btn-outline-primary smm-set-webhook" data-bot="<?php echo (int)$b->id; ?>">Definir webhook</button>
                <button class="btn btn-sm btn-outline-secondary smm-toggle-bot" data-bot="<?php echo (int)$b->id; ?>"><?php echo ((int)$b->status === 1) ? 'Desativar' : 'Ativar'; ?></button>
                <button class="btn btn-sm btn-outline-secondary smm-edit-bot" data-bot='<?php echo json_encode(array('id' => (int)$b->id, 'slug' => $b->slug, 'name' => $b->name, 'bot_username' => $b->bot_username, 'support_username' => $b->support_username, 'notify_chat_id' => $b->notify_chat_id, 'module_guest' => (int)$b->module_guest, 'module_smm' => (int)$b->module_smm)); ?>'>Editar</button>
                <?php if ($b->slug !== 'guest') { ?>
                <button class="btn btn-sm btn-outline-danger smm-delete-bot" data-bot="<?php echo (int)$b->id; ?>">Excluir</button>
                <?php } ?>
              </td>
            </tr>
            <?php } ?>
            <?php if (empty($bots)) { ?>
            <tr><td colspan="6" class="text-center text-muted">Nenhum bot cadastrado.</td></tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
      <div class="card-body"><div id="smm-bot-result"></div></div>
    </div>
  </div>
</div>

<div class="row">
  <div class="col-md-10">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title sg-card-title">Adicionar / editar bot</h3>
      </div>
      <div class="card-body">
        <form class="form actionForm" action="<?php echo cn("$module/ajax_save_bot"); ?>" data-redirect="<?php echo cn("$module/bots"); ?>" method="POST">
          <input type="hidden" name="bot_id" id="smm-bot-id" value="">
          <div class="form-body">
            <div class="row">
              <div class="col-md-6">
                <div class="form-group">
                  <label>Nome de exibição</label>
                  <input type="text" class="form-control square" name="name" id="smm-bot-name" placeholder="Ex: SEGUE INSTAA — SMM" value="">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Slug (usado na URL do webhook) *</label>
                  <input type="text" class="form-control square" name="slug" id="smm-bot-slug" placeholder="Ex: smm1" value="">
                  <small class="text-muted">Só letras minúsculas, números, - e _. O bot Guest usa o slug <code>guest</code>.</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Token do bot (BotFather) *</label>
                  <input type="password" class="form-control square" name="bot_token" placeholder="Cole o token — vazio mantém o salvo na edição" autocomplete="off">
                  <small class="text-muted">Nunca compartilhe esse token.</small>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Secret do webhook (opcional)</label>
                  <input type="password" class="form-control square" name="bot_secret_token" placeholder="Vazio = gera um automaticamente" autocomplete="off">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Username do bot (sem @)</label>
                  <input type="text" class="form-control square" name="bot_username" id="smm-bot-username" placeholder="Ex: segueinstaa_bot" value="">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Username do suporte (sem @)</label>
                  <input type="text" class="form-control square" name="support_username" id="smm-bot-support" placeholder="Ex: seu_usuario" value="">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Chat ID para notificações</label>
                  <input type="text" class="form-control square" name="notify_chat_id" id="smm-bot-notify" placeholder="Ex: 123456789" value="">
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-group">
                  <label>Módulos deste bot</label><br>
                  <label class="mr-3"><input type="checkbox" name="module_guest" id="smm-bot-guest" value="1"> Guest</label>
                  <label><input type="checkbox" name="module_smm" id="smm-bot-smm" value="1" checked> SMM</label>
                  <small class="text-muted d-block">Só o bot Guest vende Guest. Bots novos entram só com SMM.</small>
                </div>
              </div>
              <div class="col-md-12">
                <button type="submit" class="btn btn-primary btn-min-width mr-1 mb-1">Salvar bot</button>
                <button type="button" class="btn btn-outline-secondary mb-1" id="smm-bot-clear">Limpar formulário</button>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
function smmBotResult(result){
  try { result = JSON.parse(result); } catch(e) { result = {status: 'error', message: 'Resposta inválida do servidor'}; }
  var cls = (result.status === 'success') ? 'alert-success' : 'alert-danger';
  $('#smm-bot-result').html('<div class="alert ' + cls + '">' + result.message + '</div>');
  if (result.status === 'success') { setTimeout(function(){ location.reload(); }, 1200); }
}
$(document).on('click', '.smm-set-webhook', function(){
  var btn = $(this);
  btn.prop('disabled', true).text('Definindo...');
  $.post('<?php echo cn('smmbot/ajax_set_webhook'); ?>', {token: token, bot_id: btn.data('bot')}, function(result){
    smmBotResult(result);
    btn.prop('disabled', false).text('Definir webhook');
  }).fail(function(){
    $('#smm-bot-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>');
    btn.prop('disabled', false).text('Definir webhook');
  });
});
$(document).on('click', '.smm-toggle-bot', function(){
  var btn = $(this);
  $.post('<?php echo cn('smmbot/ajax_toggle_bot'); ?>', {token: token, bot_id: btn.data('bot')}, smmBotResult)
    .fail(function(){ $('#smm-bot-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
$(document).on('click', '.smm-delete-bot', function(){
  if (!confirm('Excluir este bot? Se ele já tiver pedidos, será apenas desativado (o histórico é preservado).')) { return; }
  $.post('<?php echo cn('smmbot/ajax_delete_bot'); ?>', {token: token, bot_id: $(this).data('bot')}, smmBotResult)
    .fail(function(){ $('#smm-bot-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
$(document).on('click', '.smm-edit-bot', function(){
  var d = $(this).data('bot');
  $('#smm-bot-id').val(d.id);
  $('#smm-bot-slug').val(d.slug);
  $('#smm-bot-name').val(d.name);
  $('#smm-bot-username').val(d.bot_username);
  $('#smm-bot-support').val(d.support_username);
  $('#smm-bot-notify').val(d.notify_chat_id);
  $('#smm-bot-guest').prop('checked', d.module_guest === 1);
  $('#smm-bot-smm').prop('checked', d.module_smm === 1);
  window.scrollTo(0, document.body.scrollHeight);
});
$(document).on('click', '#smm-bot-clear', function(){
  $('#smm-bot-id').val('');
  $('#smm-bot-slug').val('');
  $('#smm-bot-name').val('');
  $('#smm-bot-username').val('');
  $('#smm-bot-support').val('');
  $('#smm-bot-notify').val('');
  $('#smm-bot-guest').prop('checked', false);
  $('#smm-bot-smm').prop('checked', true);
});
</script>
