<?php echo Modules::run("package/header"); ?>
<?php
// Helpers locais do catálogo (mesma lógica usada na vitrine de redes sociais).
if (!function_exists('sg_unit_label')) {
   function sg_unit_label($name) {
      $n = mb_strtolower($name, 'UTF-8');
      if (strpos($n, 'seguidor') !== false) return 'seguidores';
      if (strpos($n, 'curtida') !== false) return 'curtidas';
      if (strpos($n, 'visualiz') !== false) return 'visualizações';
      if (strpos($n, 'coment') !== false) return 'comentários';
      return 'unidades';
   }
}
if (!function_exists('sg_short_name')) {
   function sg_short_name($name) {
      return preg_replace('/\s*-\s*[\d\.]+\s*$/', '', $name);
   }
}
$net_by_id = array();
if (!empty($urls_slug)) {
   foreach ($urls_slug as $net_row) { $net_by_id[$net_row->id] = $net_row; }
}
$catalog_categories = isset($catalog_categories) ? $catalog_categories : array();
$catalog_services = isset($catalog_services) ? $catalog_services : array();
$sg_stats = isset($sg_stats) ? $sg_stats : array('orders' => 0, 'completed' => 0, 'users' => 0, 'services' => 0);
$sg_networks_total = !empty($urls_slug) ? count($urls_slug) : 0;
?>
<main>
   <!--==Hero=============================================-->
   <section id="search-banner">
      <div class="sg-hero">
         <span class="sg-hero__badge"><span class="sg-dot"></span> Pagamento via Pix</span>
         <h1 class="sg-hero__title">
            Comprar Seguidores <br> &amp; Curtidas para sua
            <br><span class="rotate"> Rede sociais </span>
         </h1>
         <p class="sg-hero__lead">Quer crescer rápido no Instagram? Com o SEGUE INSTAA, você compra seguidores reais, curtidas e visualizações de forma segura. Acelere o sucesso da sua conta com seguidores 100% brasileiros!</p>
         <div class="sg-hero__cta">
            <a href="#categorias" class="sg-btn sg-btn--lg" data-scroll-categories>
               Ver pacotes
               <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
            <a href="<?php echo cn('checkout/myorders'); ?>" class="sg-btn sg-btn--lg sg-btn--ghost">
               <i class="fa-solid fa-bag-shopping" aria-hidden="true"></i>
               Acompanhar pedidos
            </a>
         </div>
         <div class="items-2">
            <div class="item-2">
               <svg height="18" viewBox="0 0 11 11" width="18" xmlns="http://www.w3.org/2000/svg">
                  <g fill="none">
                     <path d="m5.5 11a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z" fill="#00c479"></path>
                     <path d="m3.205 5.72a.66.66 0 0 0 -.91.956l1.475 1.406a.66.66 0 0 0 .894.016l4.43-3.938a.66.66 0 1 0 -.878-.987l-3.974 3.534z" fill="#fff"></path>
                  </g>
               </svg>
               <p>Não Pedimos sua Senha</p>
            </div>
            <div class="item-2">
               <svg height="18" viewBox="0 0 11 11" width="18" xmlns="http://www.w3.org/2000/svg">
                  <g fill="none">
                     <path d="m5.5 11a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z" fill="#00c479"></path>
                     <path d="m3.205 5.72a.66.66 0 0 0 -.91.956l1.475 1.406a.66.66 0 0 0 .894.016l4.43-3.938a.66.66 0 1 0 -.878-.987l-3.974 3.534z" fill="#fff"></path>
                  </g>
               </svg>
               <p>100% Seguro e Sigiloso</p>
            </div>
            <div class="item-2">
               <svg height="18" viewBox="0 0 11 11" width="18" xmlns="http://www.w3.org/2000/svg">
                  <g fill="none">
                     <path d="m5.5 11a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z" fill="#00c479"></path>
                     <path d="m3.205 5.72a.66.66 0 0 0 -.91.956l1.475 1.406a.66.66 0 0 0 .894.016l4.43-3.938a.66.66 0 1 0 -.878-.987l-3.974 3.534z" fill="#fff"></path>
                  </g>
               </svg>
               <p>Não Precisa Seguir Ninguém</p>
            </div>
         </div>
      </div>
   </section>
   <!--==Catálogo (estilo TurboGram)=======================-->
   <section class="sg-shop" id="categorias">
      <div class="sg-flow">
         <div class="sg-flow-step"><b>1</b><span>Escolha a rede</span></div>
         <span class="sg-flow-sep">›</span>
         <div class="sg-flow-step"><b>2</b><span>Escolha o pacote</span></div>
         <span class="sg-flow-sep">›</span>
         <div class="sg-flow-step"><b>3</b><span>Pague via Pix</span></div>
      </div>
      <?php if (!empty($urls_slug)) { ?>
      <div class="sg-net-filter" role="tablist" aria-label="Filtrar por rede social">
         <button type="button" class="sg-net-btn is-active" data-tg-net-filter="all" aria-pressed="true">Todas</button>
         <?php foreach ($urls_slug as $net_row) { ?>
         <button type="button" class="sg-net-btn" data-tg-net-filter="<?php echo strip_tags($net_row->id); ?>" aria-pressed="false"><i class="fa-brands <?php echo strip_tags($net_row->image); ?>"></i> <?php echo strip_tags($net_row->name); ?></button>
         <?php } ?>
      </div>
      <?php } ?>
      <div class="tgc-grid">
         <?php if (!empty($catalog_categories)) { ?>
         <?php foreach ($catalog_categories as $cat) { ?>
         <?php $svc_list = isset($catalog_services[$cat->id]) ? $catalog_services[$cat->id] : array(); ?>
         <?php if (empty($svc_list)) continue; ?>
         <?php
            $min_final = null;
            foreach ($svc_list as $s) { $f = service_final_price($s->price, $s->discount); if ($min_final === null || $f < $min_final) $min_final = $f; }
            $net_row = isset($net_by_id[$cat->sncate_id]) ? $net_by_id[$cat->sncate_id] : null;
         ?>
         <button type="button" class="tgc" data-tg-sheet-open="tgcat-<?php echo strip_tags($cat->id); ?>" data-tg-net="<?php echo strip_tags($cat->sncate_id); ?>" aria-haspopup="dialog">
            <span class="tgc__card">
               <span class="tgc__icon"><i class="fa-brands <?php echo $net_row ? strip_tags($net_row->image) : 'fa-bolt'; ?>" aria-hidden="true"></i></span>
               <span class="tgc__body">
                  <span class="tgc__name"><?php echo strip_tags($cat->name); ?></span>
                  <span class="tgc__meta"><?php echo count($svc_list); ?> pacotes &middot; <?php echo $net_row ? strip_tags($net_row->name) : ''; ?></span>
               </span>
               <span class="tgc__price"><small>a partir de</small><strong>R$ <?php echo number_format($min_final, 2, ',', '.'); ?></strong></span>
               <span class="tgc__go" aria-hidden="true">
                  <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
               </span>
            </span>
         </button>
         <?php } ?>
         <?php } else { ?>
         <p>Nenhuma categoria encontrada.</p>
         <?php } ?>
      </div>
      <!--==Confiança=========================================-->
      <div class="sg-trust-strip">
         <div class="sg-trust-pill"><i class="fa-solid fa-bolt" aria-hidden="true"></i><strong>Início rápido</strong><span>estimado</span></div>
         <div class="sg-trust-pill"><i class="fa-solid fa-lock" aria-hidden="true"></i><strong>Compra segura</strong><span>via checkout</span></div>
         <div class="sg-trust-pill"><i class="fa-solid fa-headset" aria-hidden="true"></i><strong>Suporte</strong><span>no pedido</span></div>
      </div>
   </section>
   <!--==Rastrear pedidos====================================-->
   <div class="sg-footer-cta">
      <div class="sg-trust-line">
         <span><i class="fa-solid fa-check-double" aria-hidden="true"></i> Sem senha</span>
         <span><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Pagamento via Pix</span>
         <span><i class="fa-regular fa-clock" aria-hidden="true"></i> Prazo exibido antes do pagamento</span>
      </div>
      <a href="<?php echo cn('checkout/myorders'); ?>" class="sg-btn sg-btn--track"><i class="fa-solid fa-bag-shopping" aria-hidden="true"></i> RASTREAR MEUS PEDIDOS</a>
   </div>
   <!--==Números da loja=====================================-->
   <section class="sg-proof">
      <div class="sg-proof__header">
         <span class="sg-proof__badge"><i class="fa-solid fa-circle-check" aria-hidden="true"></i> NÚMEROS DA SEGUE INSTAA</span>
         <h2 class="sg-proof__title">Uma operação medida, sem número decorativo</h2>
         <p class="sg-proof__lead">Os números abaixo vêm direto do painel da loja, em tempo real — pedidos registrados, clientes cadastrados e pacotes realmente disponíveis para compra.</p>
      </div>
      <div class="sg-proof__stats">
         <div class="sg-proof__stat"><strong><?php echo number_format((int)$sg_stats['orders'], 0, ',', '.'); ?></strong><span>Pedidos registrados</span></div>
         <div class="sg-proof__stat"><strong><?php echo number_format((int)$sg_stats['completed'], 0, ',', '.'); ?></strong><span>Pedidos concluídos</span></div>
         <div class="sg-proof__stat"><strong><?php echo number_format((int)$sg_stats['users'], 0, ',', '.'); ?></strong><span>Clientes cadastrados</span></div>
         <div class="sg-proof__stat"><strong><?php echo number_format((int)$sg_stats['services'], 0, ',', '.'); ?></strong><span>Pacotes disponíveis</span></div>
      </div>
      <div class="sg-proof__cards">
         <div class="sg-proof__card">
            <div class="sg-proof__card-top">
               <span class="sg-proof__avatar"><i class="fa-solid fa-lock" aria-hidden="true"></i></span>
               <div class="sg-proof__who"><strong>Compra sem senha</strong><span>Checkout protegido</span></div>
            </div>
            <p class="sg-proof__comment">Você informa apenas o link e o e-mail. Nenhuma senha da sua rede social é pedida em nenhuma etapa do pedido.</p>
            <span class="sg-proof__tag"><i class="fa-solid fa-lock" aria-hidden="true"></i> Segurança</span>
         </div>
         <div class="sg-proof__card">
            <div class="sg-proof__card-top">
               <span class="sg-proof__avatar"><i class="fa-solid fa-qrcode" aria-hidden="true"></i></span>
               <div class="sg-proof__who"><strong>Pagamento via Pix</strong><span>Confirmação na tela</span></div>
            </div>
            <p class="sg-proof__comment">O QR Code e o código copia e cola aparecem na própria página, com o valor exato do pedido e o status do pagamento.</p>
            <span class="sg-proof__tag"><i class="fa-solid fa-qrcode" aria-hidden="true"></i> Pagamento</span>
         </div>
         <div class="sg-proof__card">
            <div class="sg-proof__card-top">
               <span class="sg-proof__avatar"><i class="fa-solid fa-table-cells-large" aria-hidden="true"></i></span>
               <div class="sg-proof__who"><strong>Categorias ativas</strong><span><?php echo (int)$sg_networks_total; ?> redes sociais</span></div>
            </div>
            <p class="sg-proof__comment">Cada categoria mostra os pacotes com os preços reais do painel — nada é estimado no navegador.</p>
            <span class="sg-proof__tag"><i class="fa-solid fa-table-cells-large" aria-hidden="true"></i> Catálogo</span>
         </div>
      </div>
      <p class="sg-proof__note">Estes dados são gerados a partir do banco de dados da loja.</p>
   </section>
   <!--==Dúvidas frequentes================================-->
   <section class="category" style="display: flex; align-items: center; background: transparent;">
      <div class="client-heading">
         <h3>Dúvidas frequentes</h3>
      </div>
      <div class="tabs">
      <?php if(!empty($faqs)) { ?>
    <?php foreach ($faqs as $key => $row) { ?>
        <div class="tab">
            <input type="checkbox" id="chck<?php echo $key; ?>">
            <label class="tab-label" for="chck<?php echo $key; ?>">
                <?php echo strip_tags($row->question); ?>
            </label>
            <div class="tab-content">
                <?php echo html_entity_decode($row->answer, ENT_QUOTES); ?>
            </div>
        </div>
    <?php } ?>
<?php } else { ?>
    <p>Nenhum FAQ encontrado.</p>
<?php } ?>
</div>
   </section>
</main>
<!--==Sheets do catálogo (um por categoria)==============-->
<div class="tg-overlay" aria-hidden="true"></div>
<?php if (!empty($catalog_categories)) { ?>
<?php foreach ($catalog_categories as $cat) { ?>
<?php $svc_list = isset($catalog_services[$cat->id]) ? $catalog_services[$cat->id] : array(); ?>
<?php if (empty($svc_list)) continue; ?>
<?php
   $min_final = null;
   foreach ($svc_list as $s) { $f = service_final_price($s->price, $s->discount); if ($min_final === null || $f < $min_final) $min_final = $f; }
   $net_row = isset($net_by_id[$cat->sncate_id]) ? $net_by_id[$cat->sncate_id] : null;
   $unit_label = sg_unit_label($cat->name);
?>
<div class="tg-sheet tg-modal tg-modal--catalog" id="tgcat-<?php echo strip_tags($cat->id); ?>" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="tgcat-title-<?php echo strip_tags($cat->id); ?>">
   <div class="tg-sheet__grip" aria-hidden="true"></div>
   <div class="tg-sheet__head">
      <div class="tg-grow">
         <div class="tgc-sheet__net"><i class="fa-brands <?php echo $net_row ? strip_tags($net_row->image) : 'fa-bolt'; ?>" aria-hidden="true"></i><span><?php echo $net_row ? strip_tags($net_row->name) : ''; ?></span></div>
         <div class="tg-sheet__title" id="tgcat-title-<?php echo strip_tags($cat->id); ?>"><?php echo strip_tags($cat->name); ?></div>
         <div class="tg-sheet__sub"><?php echo count($svc_list); ?> pacotes disponíveis &middot; a partir de R$ <?php echo number_format($min_final, 2, ',', '.'); ?></div>
      </div>
      <button type="button" class="tg-sheet__close" data-tg-sheet-close aria-label="Fechar">
         <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
   </div>
   <div class="tg-sheet__body">
      <div class="tg-catalog">
         <div class="tg-catalog-tools">
            <span><?php echo count($svc_list); ?> pacotes disponíveis</span>
            <label>Ordenar
               <select data-tg-sort aria-label="Ordenar pacotes de <?php echo strip_tags($cat->name); ?>">
                  <option value="price-asc">Menor preço</option>
                  <option value="price-desc">Maior preço</option>
                  <option value="qty-desc">Mais quantidade</option>
                  <option value="unit-asc">Custo por unidade</option>
               </select>
            </label>
         </div>
         <div class="tg-rail-nav" hidden>
            <button type="button" data-tg-prev aria-label="Pacotes anteriores">‹</button>
            <span class="tg-rail-hint">Deslize para comparar os pacotes</span>
            <button type="button" data-tg-next aria-label="Próximos pacotes">›</button>
         </div>
         <div class="tg-package-rail" id="tg-packages-<?php echo strip_tags($cat->id); ?>" tabindex="0" role="region" aria-labelledby="tgcat-title-<?php echo strip_tags($cat->id); ?>">
            <?php foreach ($svc_list as $idx => $service) { ?>
            <?php
               $final = service_final_price($service->price, $service->discount);
               $qty = (float)$service->quantity;
               $unit = $qty > 0 ? $final / $qty : 0;
            ?>
            <form action="<?php echo cn('checkout'); ?>" method="POST" class="premium-card" data-price="<?php echo number_format($final, 2, '.', ''); ?>" data-qty="<?php echo (int)$qty; ?>" data-unit="<?php echo number_format($unit, 6, '.', ''); ?>">
               <input type="hidden" name="<?php echo strip_tags($this->security->get_csrf_token_name()); ?>" value="<?php echo strip_tags($this->security->get_csrf_hash()); ?>">
               <input type="hidden" name="item_id" value="<?php echo strip_tags($service->id); ?>">
               <div class="card-topline">
                  <div class="qty-wrap">
                     <div class="qty-title"><?php echo number_format($qty, 0, ',', '.'); ?></div>
                     <div class="qty-caption"><?php echo $unit_label; ?></div>
                  </div>
                  <div class="badge-stack">
                     <?php if ($idx === 0) { ?><span class="sg-badge sg-badge--best">Mais vendido</span><?php } ?>
                     <?php if (!empty($service->discount)) { ?><span class="sg-badge sg-badge--off"><?php echo strip_tags($service->discount); ?>% OFF</span><?php } ?>
                  </div>
               </div>
               <div class="service-desc-text"><?php echo strip_tags(sg_short_name($service->name)); ?></div>
               <div class="details-list">
                  <div class="detail-pill"><span class="dp-text"><span class="dp-label">Alcance</span><span class="dp-value">Brasil</span></span></div>
                  <div class="detail-pill"><span class="dp-text"><span class="dp-label">Segurança</span><span class="dp-value">Sem senha</span></span></div>
               </div>
               <div class="unit-line"><span>Equivale a <b>R$ <?php echo number_format($final / max(1, $qty) * 100, 2, ',', '.'); ?></b> a cada 100</span><span>Pagamento via <b>PIX</b></span></div>
               <div class="card-footer-box">
                  <div class="price-side">
                     <span class="invest-label">Invista no seu perfil</span>
                     <span class="price-display"><?php if (!empty($service->discount)) { ?><s>R$ <?php echo number_format($service->price, 2, ',', '.'); ?></s> <?php } ?>R$ <?php echo number_format($final, 2, ',', '.'); ?></span>
                  </div>
                  <button type="submit" class="btn-action-premium">Comprar agora <span aria-hidden="true">→</span></button>
               </div>
            </form>
            <?php } ?>
         </div>
      </div>
   </div>
</div>
<?php } ?>
<?php } ?>
<?php echo Modules::run("package/footer"); ?>
