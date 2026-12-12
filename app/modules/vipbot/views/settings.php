<?php
  $val = function($key) use ($s) { return isset($s[$key]) ? $s[$key] : ''; };
?>

<div class="page-header">
  <h1 class="page-title sg-page-title">VIP BOT +18 — Bots, mídia e mensagens</h1>
</div>

<?php if (!empty($saved)) { ?>
<div class="alert alert-success">Ação concluída com sucesso!</div>
<?php } ?>
<?php if (!empty($error)) { ?>
<div class="alert alert-danger"><?php echo strip_tags($error); ?></div>
<?php } ?>

<div class="mb-3 sg-tabs">
  <a href="<?php echo cn('vipbot'); ?>" class="btn btn-sm btn-outline-primary">Assinantes</a>
  <a href="<?php echo cn('vipbot/plans'); ?>" class="btn btn-sm btn-outline-primary">Planos</a>
  <a href="<?php echo cn('vipbot/settings'); ?>" class="btn btn-sm btn-primary">Bots, mídia e mensagens</a>
</div>

<div id="vip-result"></div>

<div class="alert alert-info">
  <strong>Como funciona:</strong> crie 2 bots no @BotFather (um de divulgação e um de vendas), cole os tokens abaixo, salve e clique em <strong>Definir webhook</strong> nos dois.
  Coloque o <strong>bot de vendas como administrador do grupo +18 privado</strong> (com permissão de convidar e remover membros) e informe o ID do grupo (ex.: <code>-1001234567890</code>).
  O <strong>bot de divulgação</strong> precisa estar nos grupos de divulgação com permissão de enviar mensagens.
  Tokens nunca são exibidos inteiros — só os últimos 4 caracteres. O Pix usa o Mercado Pago já configurado no site.
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Bots e grupo VIP</h3></div>
  <div class="card-body">
    <form class="form actionForm" action="<?php echo cn("$module/ajax_save_settings"); ?>" data-redirect="<?php echo cn("$module/settings"); ?>" method="POST">
      <div class="form-body">
        <div class="row">
          <div class="col-md-6">
            <div class="form-group">
              <label>Token do bot de divulgação (atual: <?php echo strip_tags($promo_token_masked); ?>)</label>
              <input type="password" class="form-control square" name="promo_bot_token" placeholder="Cole o token — vazio mantém o salvo" autocomplete="off">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Username do bot de divulgação</label>
              <input type="text" class="form-control square" name="promo_bot_username" placeholder="Ex: meu_bot_divulgacao" value="<?php echo strip_tags($val('promo_bot_username')); ?>">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Token do bot de vendas (atual: <?php echo strip_tags($sales_token_masked); ?>)</label>
              <input type="password" class="form-control square" name="sales_bot_token" placeholder="Cole o token — vazio mantém o salvo" autocomplete="off">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Username do bot de vendas (o botão abre ele)</label>
              <input type="text" class="form-control square" name="sales_bot_username" placeholder="Ex: meu_bot_vip" value="<?php echo strip_tags($val('sales_bot_username')); ?>">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Token do bot de upload (atual: <?php echo strip_tags($upload_token_masked); ?>)</label>
              <input type="password" class="form-control square" name="upload_bot_token" placeholder="Cole o token — vazio mantém o salvo" autocomplete="off">
              <small class="text-muted">Bot separado só para você mandar vídeos/fotos no privado dele e alimentar a fila automática. Só o seu chat ID de avisos é aceito.</small>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Username do bot de upload</label>
              <input type="text" class="form-control square" name="upload_bot_username" placeholder="Ex: meu_bot_upload" value="<?php echo strip_tags($val('upload_bot_username')); ?>">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>ID do grupo/canal VIP privado</label>
              <input type="text" class="form-control square" name="vip_chat_id" placeholder="Ex: -1001234567890" value="<?php echo strip_tags($val('vip_chat_id')); ?>">
              <small class="text-muted">O bot de vendas precisa ser admin desse grupo para gerar convites e remover vencidos.</small>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Chat ID para avisos de venda</label>
              <input type="text" class="form-control square" name="notify_chat_id" placeholder="Ex: 123456789" value="<?php echo strip_tags($val('notify_chat_id')); ?>">
            </div>
          </div>
          <div class="col-md-12">
            <button type="submit" class="btn btn-primary btn-min-width mr-1 mb-1">Salvar configurações</button>
            <button type="button" class="btn btn-outline-primary mb-1 vip-set-webhook" data-which="promo">Definir webhook (divulgação)</button>
            <button type="button" class="btn btn-outline-primary mb-1 vip-set-webhook" data-which="sales">Definir webhook (vendas)</button>
            <button type="button" class="btn btn-outline-primary mb-1 vip-set-webhook" data-which="upload">Definir webhook (upload)</button>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Mídia de divulgação (vídeo ou imagem)</h3></div>
  <div class="card-body">
    <?php if (!empty($video)) { ?>
    <p>
      Mídia atual: <strong><?php echo strip_tags($video->filename); ?></strong>
      (<?php echo $media_type === 'image' ? 'imagem' : 'vídeo'; ?>, <?php echo number_format(((int)$video->size) / 1048576, 1, ',', '.'); ?> MB,
      enviada em <?php echo date('d/m/Y H:i', strtotime($video->changed)); ?>)
    </p>
    <?php if ($media_type === 'image') { ?>
    <img src="<?php echo cn('vipbot/video_preview'); ?>" alt="Imagem de divulgação atual" style="max-width:320px;border-radius:8px;">
    <?php } else { ?>
    <video src="<?php echo cn('vipbot/video_preview'); ?>" controls style="max-width:320px;border-radius:8px;"></video>
    <?php } ?>
    <?php } else { ?>
    <p class="text-muted">Nenhuma mídia enviada ainda. Sem mídia, o bot envia só o texto com o botão.</p>
    <?php } ?>

    <form action="<?php echo cn('vipbot/upload_video'); ?>" method="POST" enctype="multipart/form-data" class="mt-3">
      <input type="hidden" name="token" value="<?php echo $this->security->get_csrf_hash(); ?>">
      <div class="form-group">
        <label>Enviar novo vídeo (MP4 até 45 MB) ou imagem (JPG/PNG/WEBP até 10 MB)</label>
        <input type="file" class="form-control" name="video_file" accept="video/mp4,image/jpeg,image/png,image/webp">
      </div>
      <button type="submit" class="btn btn-primary mr-1 mb-1">Enviar mídia</button>
      <?php if (!empty($video)) { ?>
      <button type="submit" name="remove_video" value="1" class="btn btn-outline-danger mb-1" onclick="return confirm('Remover a mídia atual?');">Remover mídia</button>
      <?php } ?>
    </form>
    <small class="text-muted d-block mt-2">Trocar a mídia aqui muda o próximo envio. As postagens já feitas nos grupos não são alteradas nem apagadas.</small>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Texto, botão e grupos de divulgação</h3></div>
  <div class="card-body">
    <form class="form actionForm" action="<?php echo cn("$module/ajax_save_settings"); ?>" data-redirect="<?php echo cn("$module/settings"); ?>" method="POST">
      <div class="form-body">
        <div class="row">
          <div class="col-md-12">
            <div class="form-group">
              <label>Mensagem de venda (texto único, vai junto da mídia)</label>
              <textarea class="form-control square" name="sales_message" rows="6"><?php echo htmlspecialchars($sales_message, ENT_QUOTES, 'UTF-8'); ?></textarea>
              <small class="text-muted">Formatação do Telegram: use <code>&lt;blockquote&gt;❤️ linha 1&#10;❤️ linha 2&lt;/blockquote&gt;</code> para o bloco de citação verde e <code>&lt;b&gt;negrito&lt;/b&gt;</code> para negrito. Tags permitidas: b, i, u, s, code, blockquote e link https.</small>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label>Mensagem do bot de vendas (vai junto dos planos)</label>
              <textarea class="form-control square" name="plans_message" rows="8"><?php echo htmlspecialchars($plans_message, ENT_QUOTES, 'UTF-8'); ?></textarea>
              <small class="text-muted">O desconto é fixo e não expira: os botões e o Pix usam sempre o preço com desconto. A frase sobre 5 minutos no texto é apenas a mensagem de venda e não altera o preço cobrado.</small>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Texto do botão (abre o bot de vendas)</label>
              <input type="text" class="form-control square" name="button_text" value="<?php echo strip_tags($button_text); ?>">
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label>Entrega do acesso após o pagamento</label>
              <select class="form-control square" name="delivery_mode">
                <option value="manual" <?php echo $delivery_mode === 'manual' ? 'selected' : ''; ?>>Manual com prazo (eu entrego pelo painel)</option>
                <option value="auto" <?php echo $delivery_mode === 'auto' ? 'selected' : ''; ?>>Automática imediata (convite na hora)</option>
              </select>
              <small class="text-muted">Manual: o pagamento aprovado entra na fila de entregas e você entrega em Assinantes → Entregar agora. A contagem da assinatura começa na entrega.</small>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label>Proteção de conteúdo (anti-print/encaminhar)</label>
              <select class="form-control square" name="protect_content">
                <option value="1" <?php echo !empty($protect_content) ? 'selected' : ''; ?>>Ligada (recomendado)</option>
                <option value="0" <?php echo empty($protect_content) ? 'selected' : ''; ?>>Desligada</option>
              </select>
              <small class="text-muted">Com a proteção ligada, tudo que os dois bots enviam (divulgação nos grupos e no privado, planos, Pix/QR e entrega do acesso) não pode ser encaminhado, salvo/baixado nem copiado nos apps oficiais do Telegram, e o print de tela é bloqueado no Android onde o app respeita a proteção. Limite: fotografar a tela com outro celular não há como bloquear.</small>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Horários de atendimento</label>
              <input type="text" class="form-control square" name="support_hours" placeholder="Ex: Seg a Sáb, 08h às 23h" value="<?php echo strip_tags($support_hours); ?>">
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-group">
              <label>Prazo de entrega</label>
              <input type="text" class="form-control square" name="delivery_deadline" placeholder="Ex: em até 1 hora dentro do horário de atendimento" value="<?php echo strip_tags($delivery_deadline); ?>">
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label>Mensagem pós-pagamento (o comprador recebe ao aprovar; na entrega manual, é o aviso de prazo)</label>
              <textarea class="form-control square" name="post_payment_message" rows="4"><?php echo htmlspecialchars($post_payment_message, ENT_QUOTES, 'UTF-8'); ?></textarea>
              <small class="text-muted">Use <code>{prazo}</code>, <code>{horarios}</code>, <code>{plano}</code> e <code>{validade}</code> para preencher automaticamente. Aceita a mesma formatação: <code>&lt;blockquote&gt;...&lt;/blockquote&gt;</code>, <code>&lt;b&gt;negrito&lt;/b&gt;</code>, <code>&lt;i&gt;itálico&lt;/i&gt;</code>.</small>
            </div>
          </div>
          <div class="col-md-12">
            <div class="form-group">
              <label>Grupos de divulgação (um chat_id ou @ por linha)</label>
              <textarea class="form-control square" name="promo_group_ids" rows="3" placeholder="-1001234567890&#10;@meugrupo"><?php echo strip_tags($val('promo_group_ids')); ?></textarea>
              <small class="text-muted">O bot de divulgação precisa estar nesses grupos com permissão de enviar mensagens. Cada envio é uma postagem nova — nada é apagado.</small>
            </div>
          </div>
          <div class="col-md-12">
            <button type="submit" class="btn btn-primary btn-min-width mr-1 mb-1">Salvar textos e grupos</button>
            <button type="button" class="btn btn-success mb-1" id="vip-broadcast">Enviar para o grupo agora</button>
            <button type="button" class="btn btn-outline-secondary mb-1" id="vip-test-send">Testar envio (chat de avisos)</button>
          </div>
        </div>
      </div>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Fila automática de mídias</h3></div>
  <div class="card-body">
    <div class="alert alert-info">
      <strong>Como funciona:</strong> mande os vídeos/fotos da pasta do celular no <strong>privado do bot de upload</strong> (crie ele no @BotFather, cole o token acima e clique em Definir webhook) — cada mídia entra na fila sozinha, com confirmação da posição. Também dá para subir vários arquivos de uma vez aqui no painel, ou mandar no privado do bot de divulgação.
      O bot posta uma mídia a cada intervalo nos grupos de divulgação, sempre com o texto único + botão. No <strong>modo loop</strong>, a mídia postada volta pro fim da fila: terminou o último, recomeça do primeiro, sem parar. Mídias novas entram no fim do ciclo.
      <strong>Vídeo acima de 20 MB</strong> não entra pelo bot de upload (limite do Telegram entre bots): suba ele aqui no painel (MP4 até 45 MB) ou mande no privado do bot de divulgação — o bot de upload avisa na hora quando isso acontece.
      A postagem no horário é garantida pelo cron de 1 minuto da loja, que também dispara a fila e a remoção de vencidos; a fila também avança quando os bots recebem mensagens.
    </div>

    <form class="form actionForm" action="<?php echo cn("$module/ajax_save_settings"); ?>" data-redirect="<?php echo cn("$module/settings"); ?>" method="POST">
      <div class="form-body">
        <div class="row">
          <div class="col-md-4">
            <div class="form-group">
              <label>Postagem automática</label>
              <select class="form-control square" name="queue_enabled">
                <option value="1" <?php echo !empty($queue_enabled) ? 'selected' : ''; ?>>Ligada</option>
                <option value="0" <?php echo empty($queue_enabled) ? 'selected' : ''; ?>>Desligada</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Modo loop (repetir o ciclo)</label>
              <select class="form-control square" name="queue_loop">
                <option value="1" <?php echo !empty($queue_loop) ? 'selected' : ''; ?>>Ligado (postou, volta pro fim)</option>
                <option value="0" <?php echo empty($queue_loop) ? 'selected' : ''; ?>>Desligado (postou, sai da fila)</option>
              </select>
            </div>
          </div>
          <div class="col-md-4">
            <div class="form-group">
              <label>Intervalo entre postagens (minutos)</label>
              <input type="number" min="1" max="1440" class="form-control square" name="queue_interval_min" value="<?php echo (int)$queue_interval_min; ?>">
            </div>
          </div>
          <div class="col-md-12">
            <p>
              <strong>Status:</strong> <?php echo strip_tags($queue_next_text); ?>
              · No ciclo: <strong><?php echo (int)$queue_counts['waiting']; ?></strong>
              · Postadas (fora do ciclo): <strong><?php echo (int)$queue_counts['posted']; ?></strong>
              · Com erro: <strong><?php echo (int)$queue_counts['error']; ?></strong>
              <?php if (!empty($queue_last_post_at)) { ?>· Última postagem: <?php echo date('d/m/Y H:i', (int)$queue_last_post_at); ?><?php } ?>
            </p>
            <button type="submit" class="btn btn-primary btn-min-width mr-1 mb-1">Salvar fila automática</button>
            <button type="button" class="btn btn-success mb-1" id="vip-queue-post-now">Postar próxima agora</button>
            <button type="button" class="btn btn-outline-secondary mb-1" id="vip-queue-clear-posted">Limpar postados</button>
          </div>
        </div>
      </div>
    </form>

    <form action="<?php echo cn('vipbot/upload_queue'); ?>" method="POST" enctype="multipart/form-data" class="mt-3">
      <input type="hidden" name="token" value="<?php echo $this->security->get_csrf_hash(); ?>">
      <div class="form-group">
        <label>Adicionar mídias à fila (vários arquivos de uma vez: MP4 até 45 MB, JPG/PNG/WEBP até 10 MB cada)</label>
        <input type="file" class="form-control" name="queue_files[]" multiple accept="video/mp4,image/jpeg,image/png,image/webp">
      </div>
      <button type="submit" class="btn btn-primary mb-1">Enviar para a fila</button>
    </form>
  </div>
  <?php $queue_total = (int)$queue_counts['waiting'] + (int)$queue_counts['posted'] + (int)$queue_counts['error']; ?>
  <div class="px-3 py-2 border-top d-flex flex-wrap align-items-center" style="gap:10px;">
    <label class="mb-0" style="cursor:pointer;">
      <input type="checkbox" id="vip-queue-select-all" <?php echo empty($queue) ? 'disabled' : ''; ?>> Selecionar todos
    </label>
    <span class="text-muted" id="vip-queue-selected-count">0 selecionada(s)</span>
    <button type="button" class="btn btn-sm btn-danger" id="vip-queue-delete-selected" disabled>Apagar selecionados</button>
    <button type="button" class="btn btn-sm btn-outline-danger" id="vip-queue-clear-all" data-total="<?php echo $queue_total; ?>" <?php echo $queue_total === 0 ? 'disabled' : ''; ?>>Apagar tudo</button>
  </div>
  <div class="table-responsive sg-table-wrap">
    <table class="table table-hover table-bordered table-vcenter card-table">
      <thead><tr><th style="width:36px;">Sel.</th><th>#</th><th>Mídia</th><th>Arquivo</th><th>Status</th><th>Ações</th></tr></thead>
      <tbody>
        <?php $cycle_pos = 0; foreach ($queue as $q) { $is_waiting = ($q->status === 'waiting'); if ($is_waiting) { $cycle_pos++; } ?>
        <tr>
          <td><input type="checkbox" class="vip-queue-select" value="<?php echo (int)$q->id; ?>" aria-label="Selecionar mídia #<?php echo (int)$q->id; ?>"></td>
          <td><?php echo $is_waiting ? (int)$cycle_pos : '—'; ?></td>
          <td style="width:110px;">
            <?php if (!empty($q->has_data) && $q->media_type === 'image') { ?>
            <img src="<?php echo cn('vipbot/queue_preview/' . (int)$q->id); ?>" alt="Prévia" style="max-width:100px;border-radius:6px;">
            <?php } elseif (!empty($q->has_data)) { ?>
            <video src="<?php echo cn('vipbot/queue_preview/' . (int)$q->id); ?>" preload="metadata" muted style="max-width:100px;border-radius:6px;"></video>
            <?php } else { ?>
            <span class="text-muted"><?php echo $q->media_type === 'image' ? '🖼️ Imagem' : '🎬 Vídeo'; ?> (Telegram)</span>
            <?php } ?>
          </td>
          <td>
            <?php echo strip_tags(!empty($q->filename) ? $q->filename : ('mídia #' . (int)$q->id)); ?><br>
            <small class="text-muted">
              <?php echo $q->media_type === 'image' ? 'Imagem' : 'Vídeo'; ?> · <?php echo number_format(((int)$q->size) / 1048576, 1, ',', '.'); ?> MB ·
              <?php echo $q->source === 'telegram' ? 'veio do Telegram' : 'subiu pelo painel'; ?>
              <?php if ((int)$q->posted_count > 0) { ?>· postada <?php echo (int)$q->posted_count; ?>x<?php } ?>
              <?php if (!empty($q->posted_at)) { ?>· última: <?php echo date('d/m H:i', strtotime($q->posted_at)); ?><?php } ?>
            </small>
            <?php if ($is_waiting && $cycle_pos === 1) { ?><br><span class="badge badge-primary">▶ Próxima a postar</span><?php } ?>
          </td>
          <td>
            <?php if ($q->status === 'waiting') { ?>
            <span class="badge badge-info">No ciclo</span>
            <?php } elseif ($q->status === 'posted') { ?>
            <span class="badge badge-success">Postado</span>
            <?php } else { ?>
            <span class="badge badge-danger">Erro</span> <small><?php echo strip_tags($q->error); ?></small>
            <?php } ?>
          </td>
          <td style="white-space:nowrap;">
            <?php if ($is_waiting) { ?>
            <button type="button" class="btn btn-sm btn-outline-primary vip-queue-move" data-id="<?php echo (int)$q->id; ?>" data-dir="-1" title="Subir no ciclo">↑</button>
            <button type="button" class="btn btn-sm btn-outline-primary vip-queue-move" data-id="<?php echo (int)$q->id; ?>" data-dir="1" title="Descer no ciclo">↓</button>
            <?php } ?>
            <?php if ($q->status === 'error') { ?>
            <button type="button" class="btn btn-sm btn-outline-success vip-queue-requeue" data-id="<?php echo (int)$q->id; ?>">Voltar pra fila</button>
            <?php } ?>
            <button type="button" class="btn btn-sm btn-outline-danger vip-queue-delete" data-id="<?php echo (int)$q->id; ?>">Remover</button>
          </td>
        </tr>
        <?php } ?>
        <?php if (empty($queue)) { ?>
        <tr><td colspan="6" class="text-center text-muted">Fila vazia. Suba mídias aqui ou mande vídeos/fotos no privado do bot de divulgação.</td></tr>
        <?php } ?>
      </tbody>
    </table>
  </div>
</div>

<div class="card">
  <div class="card-header"><h3 class="card-title sg-card-title">Histórico de envios aos grupos</h3></div>
  <div class="table-responsive sg-table-wrap">
    <table class="table table-hover table-bordered table-vcenter card-table">
      <thead><tr><th>Data</th><th>Grupo</th><th>Mídia</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($broadcasts as $b) { ?>
        <tr>
          <td><?php echo date('d/m/Y H:i', strtotime($b->created)); ?></td>
          <td><?php echo strip_tags($b->chat_id); ?></td>
          <td><?php echo (isset($b->media_type) && $b->media_type === 'image') ? 'Imagem' : 'Vídeo'; ?><?php echo !empty($b->video_filename) ? ' — ' . strip_tags($b->video_filename) : ''; ?></td>
          <td>
            <?php if ($b->status === 'sent') { ?>
            <span class="badge badge-success">Enviado</span>
            <?php } else { ?>
            <span class="badge badge-danger">Erro</span> <small><?php echo strip_tags($b->error); ?></small>
            <?php } ?>
          </td>
        </tr>
        <?php } ?>
        <?php if (empty($broadcasts)) { ?>
        <tr><td colspan="4" class="text-center text-muted">Nenhum envio ainda.</td></tr>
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
  if (result.status === 'success') { setTimeout(function(){ location.reload(); }, 2000); }
}
$(document).on('click', '.vip-set-webhook', function(){
  var btn = $(this);
  btn.prop('disabled', true);
  $.post('<?php echo cn('vipbot/ajax_set_webhook'); ?>', {token: token, which: btn.data('which')}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); })
    .always(function(){ btn.prop('disabled', false); });
});
$(document).on('click', '#vip-broadcast', function(){
  if (!confirm('Enviar a divulgação agora para os grupos configurados? Será uma postagem nova em cada grupo.')) { return; }
  var btn = $(this);
  btn.prop('disabled', true).text('Enviando...');
  $.post('<?php echo cn('vipbot/ajax_broadcast'); ?>', {token: token}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); })
    .always(function(){ btn.prop('disabled', false).text('Enviar para o grupo agora'); });
});
$(document).on('click', '#vip-test-send', function(){
  $.post('<?php echo cn('vipbot/ajax_test_send'); ?>', {token: token, chat_id: ''}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
$(document).on('click', '#vip-queue-post-now', function(){
  if (!confirm('Postar a próxima mídia da fila agora nos grupos de divulgação?')) { return; }
  var btn = $(this);
  btn.prop('disabled', true).text('Postando...');
  $.post('<?php echo cn('vipbot/ajax_queue_post_now'); ?>', {token: token}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); })
    .always(function(){ btn.prop('disabled', false).text('Postar próxima agora'); });
});
$(document).on('click', '.vip-queue-move', function(){
  $.post('<?php echo cn('vipbot/ajax_queue_move'); ?>', {token: token, item_id: $(this).data('id'), direction: $(this).data('dir')}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
$(document).on('click', '.vip-queue-delete', function(){
  if (!confirm('Remover esta mídia da fila?')) { return; }
  $.post('<?php echo cn('vipbot/ajax_queue_delete'); ?>', {token: token, item_id: $(this).data('id')}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
function vipQueueSelectedIds(){
  return $('.vip-queue-select:checked').map(function(){ return $(this).val(); }).get();
}
function vipQueueUpdateSelection(){
  var total = $('.vip-queue-select').length;
  var selected = vipQueueSelectedIds().length;
  $('#vip-queue-selected-count').text(selected + ' selecionada(s)');
  $('#vip-queue-delete-selected').prop('disabled', selected === 0);
  var all = $('#vip-queue-select-all');
  all.prop('checked', total > 0 && selected === total);
  all.prop('indeterminate', selected > 0 && selected < total);
}
$(document).on('change', '#vip-queue-select-all', function(){
  $('.vip-queue-select').prop('checked', $(this).prop('checked'));
  vipQueueUpdateSelection();
});
$(document).on('change', '.vip-queue-select', vipQueueUpdateSelection);
$(document).on('click', '#vip-queue-delete-selected', function(){
  var ids = vipQueueSelectedIds();
  if (ids.length === 0) { return; }
  if (!confirm('Apagar ' + ids.length + ' mídia(s) selecionada(s) da fila? Essa ação não tem volta.')) { return; }
  var btn = $(this);
  btn.prop('disabled', true).text('Apagando...');
  $('#vip-queue-clear-all').prop('disabled', true);
  $.post('<?php echo cn('vipbot/ajax_queue_delete_selected'); ?>', {token: token, item_ids: ids}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); })
    .always(function(){ btn.text('Apagar selecionados'); $('#vip-queue-clear-all').prop('disabled', false); vipQueueUpdateSelection(); });
});
$(document).on('click', '#vip-queue-clear-all', function(){
  var total = parseInt($(this).data('total'), 10) || 0;
  if (total === 0) { return; }
  if (!confirm('Apagar TODAS as ' + total + ' mídia(s) da fila? Isso limpa o ciclo inteiro e não tem volta. O histórico de envios continua.')) { return; }
  var btn = $(this);
  btn.prop('disabled', true).text('Apagando...');
  $('#vip-queue-delete-selected').prop('disabled', true);
  $.post('<?php echo cn('vipbot/ajax_queue_clear_all'); ?>', {token: token}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); })
    .always(function(){ btn.text('Apagar tudo'); btn.prop('disabled', false); vipQueueUpdateSelection(); });
});
vipQueueUpdateSelection();
$(document).on('click', '.vip-queue-requeue', function(){
  $.post('<?php echo cn('vipbot/ajax_queue_requeue'); ?>', {token: token, item_id: $(this).data('id')}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
$(document).on('click', '#vip-queue-clear-posted', function(){
  if (!confirm('Remover da lista as mídias já postadas? O histórico de envios continua.')) { return; }
  $.post('<?php echo cn('vipbot/ajax_queue_clear_posted'); ?>', {token: token}, vipResult)
    .fail(function(){ $('#vip-result').html('<div class="alert alert-danger">Falha de rede. Tente novamente.</div>'); });
});
</script>
