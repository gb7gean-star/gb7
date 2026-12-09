<style>.fa-instagram {background: linear-gradient(45deg, #f09433 0%, #e6683c 25%, #dc2743 50%, #cc2366 75%, #bc1888 100%);color: #ffffff;font-size: 0.9rem;}
.fa-tiktok    {background: #000000;color: #ffffff;font-size: 0.75rem;}

i.fa-brands.icon-social {
    margin-right: 0.35rem;
    width: 1.125rem;
    height: 1.125rem;
    display: flex;
    border-radius: 25%;
    align-items: center;
    justify-content: center;
}</style>
<div class="modal-infor">
   <div class="modal fade" id="notification">
      <div class="modal-dialog">
         <div class="modal-content">
            <div class="modal-header">
               <h4 class="modal-title"><i class="fa-regular fa-circle-question"></i> Como fuciona?</h4>
            </div>
            <div class="modal-body" style="max-height: 600px;">
               <iframe src="https://www.youtube.com/embed/<?= isset($video_tutorial) ? $video_tutorial : '' ?>" title="Tutorial" frameborder="0" allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen="" style="
                  width: 100%;
                  height: 500px;
                  border-radius: 10px;
                  "></iframe>
               <p><strong>Antes de confirmar um pedido, leia as informações abaixo.</strong></p>
               <p><strong>PEDIDO SERÁ ENTREGUE EM ATÉ 1 MINUTO OU MÁXIMO 6 HORAS</strong></p>
               <p><em>Não abra um ticket ou suporte via WhatsApp antes do prazo de entrega!</em></p>
               <p><strong>&bull; Confira se o perfil está público e acessível para todos os países e idades.</strong></p>
               <p><strong>&bull; Verifique se o pedido foi concluído antes de fazer uma nova compra para o mesmo link.</strong></p>
               <p><strong>Atenção antes de pedir Seguidores: desabilite a função “Sinalizar para Revisão”</strong></p>
               <p><strong>Instruções:</strong></p>
               <p>1. Vá para “Configurações e Atividade”</p>
               <p>2. Selecione “Seguir e Convidar Amigos”</p>
               <p>3. Desabilite a Função “Sinalizar para Revisão”</p>
               <p>Veja o exemplo aqui: <a href="https://prnt.sc/5Ia-_Bp6O69T">https://prnt.sc/5Ia-_Bp6O69T</a></p>
            </div>
            <div class="modal-footer">
               <button type="button" class="btn round btn-primary" data-dismiss="modal"><?php echo lang("Close"); ?></button>
            </div>
         </div>
      </div>
   </div>
</div>

<div class="modal-infor">
   <div class="modal fade" id="Terms">
      <div class="modal-dialog">
         <div class="modal-content">
            <div class="modal-header">
               <h4 class="modal-title"><i class="fa-regular fa-circle-question"></i>Termos de Uso</h4>
            </div>
            <div class="modal-body" style="max-height: 600px;">
    <h2>1. Aceitação dos Termos</h2>
    <ul>
        <li>Ao usar o site ou comprar serviços, você concorda com todos os termos e políticas, mesmo sem tê-los lido.</li>
        <li>Os termos podem ser alterados sem aviso prévio.</li>
    </ul>

    <h2>2. Uso Adequado do Site</h2>
    <ul>
        <li>Proibido utilizar o site para fins ilícitos, difamar terceiros, usar perfis sem autorização ou criticar candidatos políticos.</li>
        <li>Você deve ser proprietário ou ter autorização para o perfil alvo.</li>
        <li>Violação dos termos pode levar à suspensão ou desativação da conta.</li>
    </ul>

    <h2>3. Comportamento no Site</h2>
    <ul>
        <li>Reclamações com insultos, ofensas ou discriminação não serão atendidas.</li>
        <li>Usuários que infringirem essas regras podem ter suas contas suspensas definitivamente.</li>
    </ul>

    <h2>4. Sobre os Serviços</h2>
    <ul>
        <li>O SEGUE INSTAA oferece serviços de marketing digital em redes sociais.</li>
        <li>Os preços e disponibilidade dos serviços podem mudar sem aviso.</li>
        <li>É necessário ser maior de 18 anos e ter autorização para o perfil em questão.</li>
    </ul>

    <h2>5. Garantias e Limitações</h2>
    <ul>
        <li>Perfis devem estar em modo público para receber os serviços.</li>
        <li>Não há garantia de permanência dos serviços adquiridos; quedas podem ocorrer.</li>
        <li>Reposições são oferecidas como cortesia, seguindo regras específicas.</li>
    </ul>

    <h2>6. Regras de Reposição</h2>
    <p>Reposições só serão feitas se:</p>
    <ul>
        <li>O serviço não estiver marcado como "Sem Reposição".</li>
        <li>A queda ocorrer dentro do prazo de reposição.</li>
        <li>O perfil estiver público e com o mesmo nome do pedido original.</li>
        <li>A contagem atual estiver entre a inicial e a adquirida.</li>
    </ul>
    <p>Reposições não serão feitas fora dessas condições.</p>

    <h2>7. Entrega dos Serviços</h2>
    <ul>
        <li>Após a entrega, os serviços não podem ser removidos do seu perfil.</li>
        <li>Evite comprar simultaneamente de outros fornecedores para não interferir na contagem.</li>
        <li>Não é possível cancelar ou estornar pedidos após o pagamento.</li>
    </ul>

    <h2>8. Pagamento</h2>
    <ul>
        <li>Pagamentos via PayPal incluem taxas de transação.</li>
        <li>Créditos são adicionados antecipadamente e não expiram.</li>
        <li>Disputas ou estornos podem resultar em suspensão permanente da conta.</li>
    </ul>

    <h2>9. Preços</h2>
    <ul>
        <li>Preços podem mudar sem aviso prévio.</li>
        <li>O tempo de liberação de créditos varia conforme o método de pagamento.</li>
    </ul>

    <h2>10. Alterações nos Termos</h2>
    <ul>
        <li>Os termos podem ser atualizados ou modificados a qualquer momento.</li>
        <li>A versão mais recente estará sempre disponível no site.</li>
    </ul>

    <h2>11. Cancelamento/Arrependimento</h2>
    <ul>
        <li>Não há direito de arrependimento para produtos e serviços digitais.</li>
        <li>Pagamentos não serão estornados em caso de desistência.</li>
    </ul>

    <h2>12. Política de Reembolso</h2>
    <ul>
        <li>Reembolsos só serão feitos se os serviços não forem entregues dentro do prazo.</li>
        <li>Pedidos feitos incorretamente ou duplicados não serão reembolsados.</li>
        <li>Reclamações públicas podem resultar na divulgação de informações para comprovação.</li>
    </ul>

    <h2>13. Legislação Aplicável</h2>
    <ul>
        <li>Os termos são regidos pelas leis do Brasil.</li>
        <li>Disputas serão resolvidas nos tribunais brasileiros competentes.</li>
    </ul>

    <hr>

    <h2>Política de Privacidade</h2>
    <ul>
        <li><strong>Uso de Informações:</strong> Suas informações pessoais são usadas apenas para processar pedidos e não são vendidas ou compartilhadas.</li>
        <li><strong>Segurança:</strong> Dados pessoais são criptografados e armazenados em servidores seguros.</li>
    </ul>

    <hr>

    <h2>Serviços</h2>
    <ol>
        <li>O SEGUE INSTAA aumenta números em redes sociais.</li>
        <li>Não garante interação dos novos seguidores.</li>
        <li>Não se responsabiliza por danos às suas redes sociais.</li>
        <li>Não garante que todos os perfis tenham foto, biografia ou sejam ativos.</li>
        <li>Uso dos serviços é por sua conta e risco; algumas redes sociais podem desaprovar.</li>
        <li>Reposições não são garantidas após o prazo estipulado.</li>
        <li>Prazos de entrega são estimativas; atrasos não geram direito a reembolso.</li>
    </ol>

    <hr>

    <h2>Política de Reembolso (Atualizada em 08/04/2023)</h2>
    <ul>
        <li>Saldo adicionado não pode ser retirado; adicione apenas o necessário.</li>
        <li>Não há reembolso para o método de pagamento original após a conclusão do depósito.</li>
        <li>Ao pagar, você concorda em não abrir disputas ou estornos.</li>
        <li>Pedidos não serão reembolsados ou cancelados após feitos.</li>
        <li>Não use múltiplos servidores para o mesmo perfil simultaneamente.</li>
        <li>Não há reembolso por escolha errada de serviço após o início do pedido.</li>
    </ul>
 
            </div>
            <div class="modal-footer">
               <button type="button" class="btn round btn-primary" data-dismiss="modal"><?php echo lang("Close"); ?></button>
            </div>
         </div>
      </div>
   </div>
</div>

<div class="modal-infor">
   <div class="modal fade" id="public-profile-warning">
      <div class="modal-dialog">
         <div class="modal-content">
            <div class="modal-header">
               <h4 class="modal-title">⚠️ ATENÇÃO</h4>
            </div>
            <div class="modal-body">
               <p><strong>O perfil que vai receber os serviços precisa estar em modo PÚBLICO.</strong></p>
               <p>Se o perfil estiver privado, não conseguimos entregar o pedido.</p>
            </div>
            <div class="modal-footer">
               <button type="button" class="btn round btn-primary" data-dismiss="modal">Entendi</button>
            </div>
         </div>
      </div>
   </div>
</div>
<script>
   $(function() {
      $('#public-profile-warning').modal('show');
   });
</script>

<section class="checkout-form">
   <div class="container">
      <div class="row justify-content-md-center justify-content-xl-center content  ">
         <div class="col-md-10 m-t-40">
            <div class="row checkout-wrap">
               <form class="col-sm-7 col-xs-12 checkout-left actionCheckoutForm" method="POST" action>
                  <div class="card ">
                     <div class="checkout-left-content form-content ">
                        <fieldset class="form-fieldset" style=" padding-top: 4px;">
                           <!-- get alert html -->
                           <div id="alert-message"></div>
                           <label class="form-label m-b-0" style="display: flex;justify-content: flex-end;width: 100%;"><a href="#" onclick="$('#notification').modal('show');" style="font-size: 15px;color: #2563EB;">Como faz um pedido? <i class="fa-regular fa-circle-question"></i></a></label>
                           <div class="sg-step"><span class="sg-step-num">1</span><div><h3 class="sg-step-title">Para onde vai o pedido</h3><p class="sg-step-sub">Cole o link do perfil ou da publicação que vai receber o pedido.</p></div></div>
                           <div class="form-group">
                              <label class="form-label"><?php echo strip_tags($item->required_field)?></label>
                              <div class="sg-link-check">
                                 <input type="text" name="link" id="order-link" class="form-control" placeholder="<?php echo strip_tags($item->required_field); ?>" required>
                                 <button type="button" class="btn sg-verify-btn" id="btn-verify-link"><i class="fa-solid fa-magnifying-glass"></i> Verificar</button>
                              </div>
                              <div id="link-verify-result" class="sg-verify-result" style="display:none;"></div>
                              <p style="font-weight: 100;font-size: 11px;color: var(--gray);margin: 0px 0 0 2px;">Seu perfil precisa esta publico!</p>
                              <a href="#" onclick="$('#notification').modal('show'); return false;" style="font-size: 13px;color: #2563EB;"><i class="fa-solid fa-circle-info"></i> Não sabe como pegar o link?</a>
                           </div>
                           <div class="sg-step"><span class="sg-step-num">2</span><div><h3 class="sg-step-title">Seus dados</h3><p class="sg-step-sub">Só usamos para te avisar sobre o pedido.</p></div></div>
                           <div class="form-group">
                              <label class="form-label"><?php echo lang("email_address"); ?> <span class="form-required">*</span></label>
                              <input type="email" name="email" class="form-control" placeholder="<?php echo lang('please_enter_your_email_address');  ?>" required>
                           </div>
                           <div class="form-group">
                              <label class="form-label">Seu Whatsapp <span class="form-required">*</span></label>
                              <input type="whatsapp" name="whatsapp" id="whatsapp" class="form-control" placeholder="Ex: 98 99219 1501" required>
                              <p style="font-weight: 100;font-size: 11px;color: var(--gray);margin: 0px 0 0 2px;">para receber atualizações referente ao seu pedido.</p>
                           </div>
                           <script>
                              const phoneMask = (value) => {
                              if (!value) return "";
                              value = value.replace(/\D/g, '');
                              value = value.substring(0, 11); // Limitar a 11 dígitos
                              value = value.replace(/(\d{2})(\d)/, "($1) $2");
                              value = value.replace(/(\d)(\d{4})$/, "$1-$2");
                              return value;
                              };
                              
                              $('#whatsapp').on('input', function() {
                              let input = $(this);
                              input.val(phoneMask(input.val()));
                              });
                           </script>
                           <?php
                              $exists_payment_methods = get_payments_method();
                              // O cartão "Saldo de afiliado" aparece sempre
                              // que o programa estiver ativo e o método
                              // estiver ligado — mesmo deslogado ou com
                              // saldo 0. Só o USO do saldo exige login e
                              // saldo > 0 (ver $sg_balance_eligible e o
                              // bloqueio em balance.php); o cartão em si é
                              // só vitrine e mostra o aviso certo ao clicar.
                              $sg_balance_eligible = !empty($is_logged_in) && !empty($user_balance) && (float)$user_balance > 0;
                              $sg_pay_methods = array();
                              if (!empty($exists_payment_methods)) {
                                foreach ($exists_payment_methods as $row) {
                                  if (!get_option("is_active_".$row)) continue;
                                  if ($row === 'balance' && !affiliate_enabled()) continue;
                                  $sg_pay_methods[] = $row;
                                }
                              }
                              // Pix é o padrão: já vem selecionado ao abrir
                              // a página; o saldo só é usado se a pessoa
                              // clicar nele. (Não depender da ordem do
                              // diretório em get_payments_method().)
                              // O fallback nunca é o saldo inelegível: se o
                              // Pix não estiver na lista, usa o primeiro
                              // método que dá para pagar.
                              $sg_default_method = 'empty';
                              if (in_array('mercadopago', $sg_pay_methods)) {
                                $sg_default_method = 'mercadopago';
                              } else {
                                foreach ($sg_pay_methods as $sg_m) {
                                  if ($sg_m === 'balance' && !$sg_balance_eligible) continue;
                                  $sg_default_method = $sg_m;
                                  break;
                                }
                              }
                              $sg_has_balance = in_array('balance', $sg_pay_methods);
                              $sg_initial_total = (isset($custom['quantity']) && $custom['quantity'] !== null) ? (float)$custom['total'] : service_final_price($item->price, $item->discount);
                              ?>
                           <div class="sg-step"><span class="sg-step-num">3</span><div><h3 class="sg-step-title">Pagamento</h3><p class="sg-step-sub"><?php echo $sg_has_balance ? 'Escolha como pagar: Pix ou saldo de afiliado.' : 'Pagamento via Pix com aprovação rápida.'; ?></p></div></div>
                           <div class="form-group">
                              <label class="form-label"><?php echo lang('payment_methods'); ?></label>
                              <?php if (!empty($sg_pay_methods)): ?>
                              <div class="sg-pay__cards">
                                 <?php foreach ($sg_pay_methods as $row):
                                    $method_label = lang(get_option("is_name_".$row));
                                    $method_sub = ($row === 'balance') ? 'Pague com seu saldo de afiliado' : 'Aprovação rápida • QR Code';
                                    $method_eligible = '1';
                                    $method_state = 'ok';
                                    if ($row === 'balance') {
                                      if ($sg_balance_eligible) {
                                        $method_label .= ' (' . affiliate_brl($user_balance) . ' disponível)';
                                      } elseif (!empty($is_logged_in)) {
                                        $method_eligible = '0';
                                        $method_state = 'empty';
                                        $method_sub = 'Saldo: ' . affiliate_brl($user_balance);
                                      } else {
                                        $method_eligible = '0';
                                        $method_state = 'login';
                                        $method_sub = 'Faça login para pagar com saldo';
                                      }
                                    }
                                 ?>
                                 <button type="button" class="sg-pay__card<?php echo ($row === $sg_default_method) ? ' is-active' : ''; ?>" data-method="<?php echo $row; ?>" data-eligible="<?php echo $method_eligible; ?>" data-state="<?php echo $method_state; ?>">
                                    <img src="<?php echo BASE; ?>assets/images/payments/<?php echo $row; ?>.png" alt="<?php echo strip_tags($method_label); ?>">
                                    <span class="sg-pay__text"><span class="sg-pay__label"><?php echo strip_tags($method_label); ?></span><span class="sg-pay__sub"><?php echo $method_sub; ?></span></span>
                                    <span class="sg-pay__radio"></span>
                                 </button>
                                 <?php endforeach; ?>
                              </div>
                              <?php if ($sg_has_balance): ?>
                              <div class="sg-pay__info" id="sg-balance-info" data-balance="<?php echo number_format((float)$user_balance, 2, '.', ''); ?>" style="display:none;">
                                 <div id="sg-balance-eligible">
                                    <p style="margin:0;">Seu saldo: <strong id="sg-balance-value"><?php echo affiliate_brl($user_balance); ?></strong></p>
                                    <p style="margin:4px 0 0;">Total do pedido: <strong id="sg-balance-total"><?php echo affiliate_brl($sg_initial_total); ?></strong></p>
                                    <p id="sg-balance-warn" style="display:none;margin:6px 0 0;color:#DC2626;font-weight:600;">Saldo insuficiente para este pedido.</p>
                                 </div>
                                 <div id="sg-balance-empty" style="display:none;">
                                    <p style="margin:0;">Seu saldo: <strong><?php echo affiliate_brl($user_balance); ?></strong></p>
                                    <p style="margin:6px 0 0;color:#DC2626;font-weight:600;">Saldo insuficiente para este pedido.</p>
                                 </div>
                                 <div id="sg-balance-login" style="display:none;">
                                    <p style="margin:0;">Entre na sua conta para pagar com saldo.</p>
                                    <p style="margin:6px 0 0;"><a href="<?php echo cn('client/afiliados'); ?>" style="color:#2563EB;font-weight:600;">Entrar / criar conta de afiliado</a></p>
                                 </div>
                              </div>
                              <?php endif; ?>
                              <?php endif; ?>
                              <!-- O método vai num input hidden: os cartões
                                   acima sincronizam o valor dele. NÃO voltar
                                   a usar <select> aqui: o layout (user.php)
                                   aplicava Selectize no #select-payments e
                                   ele criava um controle visível duplicado
                                   abaixo do cartão Pix. -->
                              <input type="hidden" name="payment_method" id="select-payments" value="<?php echo $sg_default_method; ?>">
                           </div>
                           <script>
                           document.addEventListener('DOMContentLoaded', function(){
                              function sgPayParseBRL(text){
                                 if (!text) return 0;
                                 var t = text.replace(/[^\d.,]/g, '').replace(/\./g, '').replace(',', '.');
                                 var v = parseFloat(t);
                                 return isNaN(v) ? 0 : v;
                              }
                              function sgPayUpdateBalanceBox(){
                                 var box = document.getElementById('sg-balance-info');
                                 if (!box) return;
                                 var balance = parseFloat(box.getAttribute('data-balance') || '0');
                                 var priceEl = document.getElementById('price');
                                 var total = priceEl ? sgPayParseBRL(priceEl.textContent) : 0;
                                 var totalEl = document.getElementById('sg-balance-total');
                                 if (totalEl) totalEl.textContent = 'R$ ' + total.toFixed(2).replace('.', ',');
                                 var warn = document.getElementById('sg-balance-warn');
                                 if (warn) warn.style.display = (balance < total) ? '' : 'none';
                              }
                              function sgPayShowBalanceNote(state){
                                 var box = document.getElementById('sg-balance-info');
                                 if (!box) return;
                                 var el = document.getElementById('sg-balance-eligible');
                                 var em = document.getElementById('sg-balance-empty');
                                 var lo = document.getElementById('sg-balance-login');
                                 if (el) el.style.display = (state === 'ok') ? '' : 'none';
                                 if (em) em.style.display = (state === 'empty') ? '' : 'none';
                                 if (lo) lo.style.display = (state === 'login') ? '' : 'none';
                                 box.style.display = '';
                              }
                              function sgPaySelect(method){
                                 var cards = document.querySelectorAll('.sg-pay__card');
                                 cards.forEach(function(c){ c.classList.toggle('is-active', c.getAttribute('data-method') === method); });
                                 var sel = document.getElementById('select-payments');
                                 if (sel) sel.value = method;
                                 var box = document.getElementById('sg-balance-info');
                                 if (box) {
                                    if (method === 'balance') { sgPayShowBalanceNote('ok'); sgPayUpdateBalanceBox(); }
                                    else box.style.display = 'none';
                                 }
                              }
                              document.querySelectorAll('.sg-pay__card').forEach(function(card){
                                 card.addEventListener('click', function(){
                                    var method = card.getAttribute('data-method');
                                    if (method === 'balance' && card.getAttribute('data-eligible') === '0') {
                                       // Cartão visível mas não selecionável
                                       // (deslogado ou saldo 0): só mostra o
                                       // aviso, sem trocar o método — o Pix
                                       // continua selecionado.
                                       sgPayShowBalanceNote(card.getAttribute('data-state'));
                                       return;
                                    }
                                    sgPaySelect(method);
                                 });
                              });
                              // O total muda com cupom/quantidade personalizada:
                              // reavaliar o saldo quando o total na tela mudar.
                              var priceEl = document.getElementById('price');
                              if (priceEl && window.MutationObserver) {
                                 new MutationObserver(function(){ sgPayUpdateBalanceBox(); }).observe(priceEl, {childList:true, characterData:true, subtree:true});
                              }
                              sgPayUpdateBalanceBox();
                           });
                           </script>
                           <div class="form-group">
                              <label class="custom-control custom-checkbox">
                              <input type="checkbox" class="custom-control-input" name="agree" checked>
                              <input type="hidden" id="item_ids"  name="item_ids" value="<?php echo strip_tags($item->ids)?>">
                              <input type="hidden" id="coupon_code" name="coupon_code" value="">
<input type="hidden" id="custom_quantity" name="custom_quantity" value="<?php echo isset($custom['quantity']) && $custom['quantity'] !== null ? (int)$custom['quantity'] : ''; ?>">
                              <span class="custom-control-label">Concordo com os <a href="#" onclick="$('#Terms').modal('show');" style="font-size: 15px;color: #2563EB;">termos de uso</a></span>
                              </label>
                           </div>
                        </fieldset>
                        <div class="card-footer text-left">
                           <button type="submit" class="btn  btn-submit" id="btn-submit-order"><i class="fa-solid fa-wallet"></i> &nbsp; &nbsp;<?php echo lang("place_order"); ?></button>
                           <a  class="btn  btn-primary ajaxModal" href="<?php echo cn('checkout/myorders'); ?>" style=" margin-top: 5px; "><i class="fa-solid fa-clock-rotate-left"></i> &nbsp; &nbsp;Meus Pedidos</a>
                        </div>
                     </div>
                  </div>
               </form>
               <div class="col-sm-5 col-xs-12 checkout-right">
                  <div class="card">
                     <div class="checkout-right-title"><span><?php echo lang("order_summary"); ?></span> <button type="button" class="sg-coupon-pill" id="btn-coupon-pill"><i class="fa-solid fa-bolt"></i> Cupom de desconto</button></div>
                     <div class="checkout-right-content">
                        <div class="card-body product-info card-toast" data-card-toast-text="<?php echo (!empty($item->discount)) ? strip_tags($item->discount).'% de Desconto' : 'Aumente a quantidade para desconto'; ?>">
                           <div class="">
                              <div class="quantity">
                                 <span class="rotate"  id="quantity"><?php if (isset($custom['quantity']) && $custom['quantity'] !== null) { echo number_format((int)$custom['quantity'], 0, ',', '.'); } elseif ($item->type == 'default') { echo number_format(strip_tags($item->quantity), 0, ',', '.'); } elseif ($item->type == 'package1') { echo 'Pacote'; } elseif ($item->type == 'package2') { echo 'Combo+'; } ?></span>
                                 <p id="order-subtitle" data-short-name="<?php echo htmlspecialchars(strip_tags(sg_short_name($item->name)), ENT_QUOTES, 'UTF-8'); ?>" style="font-weight: 500;font-size: 15px;margin-top: 0.5rem;display: flex;align-items: center;"><i  class="fa-brands icon-social <?= isset($social_network_icon) ? $social_network_icon : '' ?>"></i><span id="order-subtitle-name"><?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? strip_tags(sg_short_name($item->name)) . ' - ' . number_format((int)$custom['quantity'], 0, ',', '.') : strip_tags($item->name); ?></span></p>
                                 <?php if (!empty($item->desc)): ?>
                                 <style>.desc i {color: #63E6BE;margin-right: 0.30rem;} </style>
                                 <div class="desc" style="margin-top: 0.5rem;width: 100%;">
                                    <p style="font-weight: 600;font-size: 16px;margin-top: 5px;">Descrição</p>
                                    <?php echo htmlspecialchars_decode($item->desc, ENT_QUOTES); ?>
                                 </div>
                                 <?php endif; ?>
                              </div>
                              <?php if ($item->type == 'default'): ?>
                              <?php
                                 $sg_qty_list = [];
                                 $sg_qty_price = [];
                                 if (!empty($json_products)) {
                                   $sg_decoded = json_decode($json_products, true);
                                   if (is_array($sg_decoded)) {
                                     foreach ($sg_decoded as $sg_p) {
                                       if (isset($sg_p['quantity'])) {
                                         $sg_qty_list[] = (int)$sg_p['quantity'];
                                         $sg_qty_price[(int)$sg_p['quantity']] = isset($sg_p['price']) ? (float)$sg_p['price'] : null;
                                       }
                                     }
                                     sort($sg_qty_list);
                                   }
                                 }
                              ?>
                              <?php if (!empty($sg_qty_list)): ?>
                              <div class="tg-qty__row">
                                 <?php foreach ($sg_qty_list as $sg_q): ?>
                                 <button type="button" class="tg-qty__opt" data-qty="<?php echo $sg_q; ?>"><span class="tg-qty__num"><?php echo number_format($sg_q, 0, ',', '.'); ?></span><?php if (isset($sg_qty_price[$sg_q])) { ?><small class="tg-qty__price">R$ <?php echo number_format($sg_qty_price[$sg_q], 2, ',', '.'); ?></small><?php } ?></button>
                                 <?php endforeach; ?>
                                 <button type="button" class="tg-qty__opt tg-qty__opt--custom<?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? ' is-active' : ''; ?>" id="custom-qty-card" title="Quantidade personalizada — tocar para editar" style="<?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? '' : 'display:none;'; ?>"><span class="tg-qty__num" id="custom-qty-card-num"><?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? number_format((int)$custom['quantity'], 0, ',', '.') : ''; ?></span><small class="tg-qty__price" id="custom-qty-card-price"><?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? 'R$ ' . number_format((float)$custom['total'], 2, ',', '.') : ''; ?></small></button>
                              </div>
                              <?php endif; ?>
                              <?php $sg_custom_pct = 0; if (isset($custom['quantity']) && $custom['quantity'] !== null && !empty($sg_qty_list) && count($sg_qty_list) > 1 && end($sg_qty_list) > $sg_qty_list[0]) { $sg_custom_pct = max(0, min(100, ((int)$custom['quantity'] - $sg_qty_list[0]) / (end($sg_qty_list) - $sg_qty_list[0]) * 100)); } ?>
                              <div id="slider-body" class="slider-body">
                                 <div class="slider-container">
                                    <div class="slider-track">
                                       <div class="slider-fill" style="width: <?php echo $sg_custom_pct; ?>%;"></div>
                                       <div class="slider-thumb" style="left: <?php echo $sg_custom_pct; ?>%;"><i class="fa-solid fa-bolt fa-shake"></i></div>
                                    </div>
                                    <div class="slider-labels">
                                       <span>Min</span>
                                       <p style="font-weight: 100;">Deslize para aumentar:</p>
                                       <span>Max</span>
                                    </div>
                                    <input type="hidden" id="json-products" value='<?= isset($json_products) ? $json_products : '' ?>'>
                                 </div>
                              </div>
                              <div class="sg-custom-qty" id="custom-qty-block" data-min="<?php echo (int)$custom['min']; ?>" data-max="<?php echo (int)$custom['max']; ?>" data-unit="<?php echo number_format((float)$custom['unit'], 6, '.', ''); ?>" data-base-ids="<?php echo strip_tags($custom['base_ids']); ?>" data-active="<?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? '1' : '0'; ?>" data-qty="<?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? (int)$custom['quantity'] : ''; ?>">
                                 <label class="sg-custom-qty__label" for="custom-qty-input">Quantidade personalizada</label>
                                 <div class="sg-custom-qty__row">
                                    <input type="number" id="custom-qty-input" class="form-control sg-custom-qty__input" inputmode="numeric" min="<?php echo (int)$custom['min']; ?>" max="<?php echo (int)$custom['max']; ?>" step="1" placeholder="Ex: 250" value="<?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? (int)$custom['quantity'] : ''; ?>">
                                    <span class="sg-custom-qty__total" id="custom-qty-total"><?php echo (isset($custom['quantity']) && $custom['quantity'] !== null) ? 'R$ ' . number_format((float)$custom['total'], 2, ',', '.') : ''; ?></span>
                                 </div>
                                 <p class="sg-custom-qty__hint">Digite qualquer quantidade de <?php echo number_format((int)$custom['min'], 0, ',', '.'); ?> a <?php echo number_format((int)$custom['max'], 0, ',', '.'); ?> &mdash; o pre&ccedil;o &eacute; proporcional: R$ <?php echo number_format((float)$custom['unit'], 4, ',', '.'); ?> por unidade.</p>
                                 <p class="sg-custom-qty__error" id="custom-qty-error" style="display:none;"></p>
                              </div>
                              <?php endif; ?>
                              <div class="sg-coupon">
                                 <label class="sg-coupon__label">Cupom de desconto</label>
                                 <div class="sg-coupon__row">
                                    <input type="text" id="coupon-code" class="form-control sg-coupon__input" placeholder="DIGITE SEU CUPOM" autocomplete="off">
                                    <button type="button" class="btn sg-coupon__apply" id="btn-apply-coupon">Aplicar</button>
                                 </div>
                                 <div id="coupon-message" class="sg-coupon__msg" style="display:none;"></div>
                              </div>
                           </div>
                        </div>
                        <?php $checkout_description = trim(get_option('checkout_description', '')); if ($checkout_description !== '') { ?>
                        <div class="checkout-description alert alert-info" style="margin: 1rem 1rem 0;"><?php echo nl2br(htmlspecialchars($checkout_description, ENT_QUOTES, 'UTF-8')); ?></div>
                        <?php } ?>
                        <div class="card-footer text-right">
                           <div id="coupon-discount-row" class="sg-coupon__discount" style="display:none;">
                              <p style="margin:0;">Cupom <strong id="coupon-discount-code"></strong> <a href="#" id="btn-remove-coupon" style="color:#DC2626;font-size:12px;">Remover</a></p>
                              <h3 id="coupon-discount-value" style="margin:0;color:#059669;">- R$ 0,00</h3>
                           </div>
                           <div class="d-flex">
                              <p class="" style="margin: 0px; "><?php echo lang('total_vat_included'); ?></p>
                              <h3 class=" ml-auto" id="price" style="margin: 0;COLOR: #1D4ED8; "><?php echo get_option('currency_symbol', 'R$'); ?> <?php echo (!empty($item)) ? number_format(service_final_price($item->price, $item->discount), 2, ',', '.') : ''; ?></h3>
                           </div>
                        </div>
                  <div class="sg-trust">
                     <span><i class="fa-solid fa-shield-halved"></i> Compra segura</span>
                     <span><i class="fa-solid fa-bolt"></i> Entrega rápida</span>
                     <span><i class="fa-solid fa-lock"></i> Sem senha</span>
                  </div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</section>