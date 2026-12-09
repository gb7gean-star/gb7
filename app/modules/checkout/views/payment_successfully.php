 <div class="modal-infor">
      <div class="modal fade" id="notification">
        <div class="modal-dialog">
          <div class="modal-content">

            <div class="modal-header">
              <h4 class="modal-title"><i class="fa-regular fa-circle-question"></i> Como fuciona?</h4>
            </div>

            <div class="modal-body">
           <p><strong>Seu perfil precisa estar público.</strong> O prazo para entrega pode variar de <strong>1 minuto a 6 horas</strong>. Por favor, aguarde a entrega do seu pedido. Caso o prazo seja ultrapassado, <strong>chame no suporte via WhatsApp</strong>. <a href="LINK_AQUI"><strong>Clique aqui para criar outro pedido</strong></a>.</p>

            </div>

            <div class="modal-footer">
                <button type="button" class=" btn round btn-primary" data-dismiss="modal"><?php echo lang("Close"); ?></button>
            </div>
          </div>
        </div>
      </div>
    </div>


<section class="checkout-result">
   <div class="container">
      <div class="row justify-content-md-center justify-content-xl-center content  ">
         <div class="col-md-6 m-t-40">
            <div class="card ">
               <div class="checkout-left-content form-content ">
                  <fieldset class="form-fieldset">
                     <div class="order-header">
                        <div class="order-number">ID #<?php echo strip_tags($order_detail->id); ?> - <?php
$status = '';

switch ($order_detail->status) {
    case 'pending':
        $status = 'Pendente';
        break;
    case 'processing':
        $status = 'Processando';
        break;
    case 'inprogress':
        $status = 'Em progresso';
        break;
    case 'completed':
        $status = 'Concluído';
        break;
    case 'partial':
        $status = 'Parcial';
        break;
    case 'canceled':
        $status = 'Cancelado';
        break;
    default:
        $status = 'Desconhecido'; // Caso o status não seja reconhecido
        break;
}

echo strip_tags($status);
?></div>
                        <div>Pedido Criado</div>
                     </div>
                     <div class="tracking-number">Seu pedido foi processado. Aqui estão os detalhes desta transação para sua referência:</div>
                     <?php if ($order_detail->status == 'partial' || $order_detail->status == 'canceled'): ?>
                     <div id="alert-message">
                        <div class="alert alert-icon content alert-warning" role="alert">
                            <i class="fe icon-symbol fe-alert-triangle" aria-hidden="true"></i>
                            <span class="message">Seu pedido foi cancelado. Entre em contato com o suporte para mais informações.</span>
                            </div>
                     </div>
                     <?php else: ?>
                     <div class="progress-bar-order">
                        <div class="progress-bar-ly">
                           <div class="progress-line"></div>
                           <div class="progress-line-active" style="width: 
                              <?php
                                 switch ($order_detail->status) {
                                     case 'pending':
                                     case 'processing':
                                         echo '35%';
                                         break;
                                     case 'inprogress':
                                         echo '65%';
                                         break;
                                     case 'completed':
                                         echo '100%';
                                         break;
                                     default:
                                         echo '0%'; // Para casos inesperados
                                         break;
                                 }
                                 ?>;">
                           </div>
                        </div>
                        <!-- Pagamento -->
                        <div class="step <?php echo ($order_detail->status == 'pending' || $order_detail->status == 'processing' || $order_detail->status == 'inprogress' || $order_detail->status == 'completed') ? 'active' : ''; ?>">
                           <div class="step-icon"><i class="fa-solid fa-money-bill-1-wave"></i></div>
                           <div class="step-label">Pagamento</div>
                        </div>
                        <!-- Processando -->
                        <div class="step <?php echo ($order_detail->status == 'pending' || $order_detail->status == 'processing' || $order_detail->status == 'inprogress' || $order_detail->status == 'completed') ? 'active' : ''; ?>">
                           <div class="step-icon"><i class="fa-solid fa-clock"></i></div>
                           <div class="step-label">Processando</div>
                        </div>
                        <!-- Em progresso -->
                        <div class="step <?php echo ($order_detail->status == 'inprogress' || $order_detail->status == 'completed') ? 'active' : ''; ?>">
                           <div class="step-icon"><i class="fa-solid fa-spinner"></i></div>
                           <div class="step-label">Em progresso</div>
                        </div>
                        <!-- Concluído -->
                        <div class="step <?php echo ($order_detail->status == 'completed') ? 'active' : ''; ?>">
                           <div class="step-icon">
                              <i class="fa-solid fa-check"></i>
                           </div>
                           <div class="step-label">Concluído</div>
                        </div>
                     </div>
                     <?php endif; ?>
                     <?php if ($order_detail->status != 'partial' && $order_detail->status != 'canceled'): ?>
                     <div class="order-data">
                        <div class="order-service" style="  color: #fff;  "><?php echo strip_tags(sg_short_name($service_name->name)); ?></div>
                        <div class="" style=" display: flex;gap: 5px; ">
                           <div class="order-service"><i class="fa-solid fa-calendar-days"></i> <?php echo strip_tags($order_detail->created); ?></div>
                           <div class="order-service"><i class="fa-solid fa-wallet"></i> R$ <?php echo (!empty($transaction)) ? number_format($transaction->amount, 2, ',', '.') : ''; ?> </div>
                        </div>
                        <div class="" style="
                           display: flex;
                           gap: 5px;
                           flex-wrap: wrap;
                           ">
                           <span class="order-cont">Qt. comprada<b><?php echo strip_tags($order_detail->quantity); ?></b></span>
                           <span class="order-cont">Qt. inicial<b><?php echo strip_tags($order_detail->start_counter); ?></b></span>
                           <span class="order-cont">Qt. restante<b><?php echo strip_tags($order_detail->remains); ?></b></span>
                           <span class="order-cont">Qt. final<b><?php echo strip_tags($order_detail->quantity) + strip_tags($order_detail->start_counter); ?></b></span>
                        </div>
                        <div class="order-link"><i class="fa-solid fa-link"></i> Link  : <?php echo strip_tags($order_detail->link); ?></div>
                     </div>
                     <?php endif; ?>
                  </fieldset>
                  <div class="card-footer text-left">
                    <button type="button" class="btn btn-submit" onclick="$('#notification').modal('show');">Ajuda</button>
                     <a  class="btn  btn-primary ajaxModal" href="<?php echo cn('checkout/myorders'); ?>" style=" margin-top: 5px; "><i class="fa-solid fa-clock-rotate-left"></i> &nbsp; &nbsp;Meus Pedidos</a>
                  </div>
               </div>
            </div>
         </div>
      </div>
   </div>
</section>