
    <div class="card content">
      <div class="card-header">
        <h3 class="card-title"><i class="fe fe-send"></i> Telegram — Notificação no celular</h3>
      </div>
      <div class="card-body">
        <form class="actionForm" action="<?php echo cn("$module/ajax_general_settings"); ?>" method="POST" data-redirect="<?php echo get_current_url(); ?>">
          <div class="row">

            <div class="col-md-12 col-lg-12">

              <p class="text-muted">Quando alguém fizer um pedido ou um pagamento for aprovado, o bot manda uma notificação no seu celular pelo Telegram (app grátis). Sem token e sem chat ID configurados, nada é enviado.</p>

              <div class="form-group">
                <label class="form-label">Token do bot</label>
                <input class="form-control" name="telegram_bot_token" value="<?=get_option('telegram_bot_token',"")?>" placeholder="Ex.: 123456789:AAEhBOweik6ad9r_QXMENQjcrGbqCrK7gI">
                <small class="form-text text-muted">Crie o bot falando com o @BotFather no Telegram (/newbot) e cole aqui o token que ele devolver.</small>
              </div>

              <div class="form-group">
                <label class="form-label">Chat ID</label>
                <input class="form-control" name="telegram_chat_id" value="<?=get_option('telegram_chat_id',"")?>" placeholder="Ex.: 123456789">
                <small class="form-text text-muted">Depois de criar o bot, mande uma mensagem para ele e descubra o seu chat ID com o bot @userinfobot (ele responde o seu "Id"). Cole esse número aqui.</small>
              </div>

              <div class="alert alert-info" style="margin-top: 1rem;">
                <strong>Mensagens enviadas:</strong><br>
                🛒 Novo pedido #ID — R$ VALOR — PACOTE — cliente E-MAIL<br>
                ✅ Pagamento aprovado — pedido #ID — R$ VALOR
              </div>

            </div>
            <div class="col-md-12 col-lg-12">
              <div class="form-footer">
                <button class="btn btn-primary btn-min-width btn-lg text-uppercase"><?php echo lang("Save"); ?></button>
              </div>
            </div>

          </div>
        </form>
      </div>
    </div>
