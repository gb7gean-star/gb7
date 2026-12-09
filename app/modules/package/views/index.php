<?php echo Modules::run("package/header"); ?>
<?php
// Helpers locais do catálogo (mesma lógica usada na home).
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
if (!function_exists('sg_cat_icon')) {
   function sg_cat_icon($name) {
      $n = mb_strtolower($name, 'UTF-8');
      if (strpos($n, 'seguidor') !== false) return 'fa-users';
      if (strpos($n, 'curtida') !== false) return 'fa-heart';
      if (strpos($n, 'visualiz') !== false) return 'fa-eye';
      if (strpos($n, 'coment') !== false) return 'fa-comment';
      return 'fa-bolt';
   }
}
usort($categories, function($a, $b) { return $a->sort - $b->sort; });
?>
<main class="tg-pkg">
   <!--==Hero da rede====================================-->
   <section id="search-banner">
      <div class="sg-hero">
         <span class="sg-hero__badge"><span class="sg-dot"></span> Pagamento via Pix</span>
         <h1 class="sg-hero__title">
            Serviços para
            <span class="rotate"><?php echo strip_tags($category->name); ?> <i class="fa-brands <?php echo strip_tags($category->image); ?>"></i></span>
         </h1>
         <p class="sg-hero__lead">Escolha a categoria, veja a quantidade exata e o preço real de cada pacote e conclua a compra em poucos passos. Você acompanha o pedido pelo e-mail.</p>
         <div class="sg-hero__cta">
            <a href="#categorias" class="sg-btn sg-btn--lg">
               Ver pacotes
               <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
            </a>
            <button type="button" class="sg-btn sg-btn--lg sg-btn--ghost" data-tg-sheet-open="tgNetworkSheet">
               Trocar rede social
            </button>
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
         <?php if (!empty($category->desc)) { ?><div class="sg-hero__desc"><?php echo html_entity_decode($category->desc); ?></div><?php } ?>
      </div>
   </section>
   <!--==Categorias======================================-->
   <section class="sg-shop" id="categorias">
      <div class="sg-section-head">
         <p class="sg-eyebrow">Passo 1</p>
         <h2 class="sg-h2">Escolha a categoria</h2>
         <p class="sg-body">Toque em uma categoria para abrir a lista de pacotes. Cada serviço mostra a quantidade, o preço e as condições reais — sem pedir a sua senha.</p>
      </div>
      <div class="tg-cat-grid">
         <?php if (!empty($categories)) { ?>
         <?php foreach ($categories as $cat) { ?>
         <?php if ($cat->status == 0) continue; ?>
         <?php $svc_list = isset($services_by_category[$cat->id]) ? $services_by_category[$cat->id] : array(); ?>
         <?php $svc_list = array_slice($svc_list, 0, 9); ?>
         <?php if (empty($svc_list)) continue; ?>
         <button type="button" class="tg-cat" data-tg-sheet-open="drawer-cat-<?php echo strip_tags($cat->id); ?>">
            <span class="tg-cat__icon" aria-hidden="true"><i class="fa-solid <?php echo sg_cat_icon($cat->name); ?>"></i></span>
            <span class="tg-grow">
               <span class="tg-cat__name"><?php echo strip_tags($cat->name); ?></span>
               <span class="tg-cat__meta"><?php echo count($svc_list); ?> pacotes</span>
            </span>
            <span class="tg-cat__cta">Ver pacotes
               <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
            </span>
         </button>
         <?php } ?>
         <?php } else { ?>
         <p>Nenhuma categoria encontrada.</p>
         <?php } ?>
      </div>
   </section>
   <!--==Dúvidas frequentes==============================-->
   <section class="category" style="display: flex; align-items: center; background: transparent; margin-bottom: 140px;">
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
<!--==Drawers das categorias + trocar de rede==========-->
<div class="tg-overlay" aria-hidden="true"></div>
<div class="tg-sheet tg-modal" id="tgNetworkSheet" aria-hidden="true" role="dialog" aria-modal="true" aria-label="Escolher rede social">
   <div class="tg-sheet__grip" aria-hidden="true"></div>
   <div class="tg-sheet__head">
      <div class="tg-grow">
         <div class="tg-sheet__title">Escolha a rede social</div>
         <div class="tg-sheet__sub">Todos os pacotes disponíveis para cada rede</div>
      </div>
      <button type="button" class="tg-sheet__close" data-tg-sheet-close aria-label="Fechar">
         <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
   </div>
   <div class="tg-sheet__body">
      <?php if (!empty($urls_slug)) { ?>
      <?php foreach ($urls_slug as $net_row) { ?>
      <a class="tg-network" href="<?php echo base_url($net_row->url_slug); ?>">
         <span class="tg-network__head">
            <i class="fa-brands <?php echo strip_tags($net_row->image); ?> tg-network__logo" aria-hidden="true"></i>
            <span class="tg-grow"><span class="tg-network__name"><?php echo strip_tags($net_row->name); ?></span></span>
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
         </span>
      </a>
      <?php } ?>
      <?php } ?>
   </div>
</div>
<?php if (!empty($categories)) { ?>
<?php foreach ($categories as $cat) { ?>
<?php if ($cat->status == 0) continue; ?>
<?php $svc_list = isset($services_by_category[$cat->id]) ? $services_by_category[$cat->id] : array(); ?>
<?php $svc_list = array_slice($svc_list, 0, 9); ?>
<?php if (empty($svc_list)) continue; ?>
<div class="tg-sheet tg-modal" id="drawer-cat-<?php echo strip_tags($cat->id); ?>" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="drawer-title-<?php echo strip_tags($cat->id); ?>">
   <div class="tg-sheet__grip" aria-hidden="true"></div>
   <div class="tg-sheet__head">
      <div class="tg-grow">
         <div class="tg-sheet__title" id="drawer-title-<?php echo strip_tags($cat->id); ?>"><?php echo strip_tags($cat->name); ?></div>
         <div class="tg-sheet__sub"><?php echo count($svc_list); ?> pacotes disponíveis</div>
      </div>
      <button type="button" class="tg-sheet__close" data-tg-sheet-close aria-label="Fechar">
         <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
      </button>
   </div>
   <div class="tg-sheet__body">
      <?php foreach ($svc_list as $idx => $service) { ?>
      <?php $final = service_final_price($service->price, $service->discount); ?>
      <form action="<?php echo cn('checkout'); ?>" method="POST" class="tg-service">
         <input type="hidden" name="<?php echo strip_tags($this->security->get_csrf_token_name()); ?>" value="<?php echo strip_tags($this->security->get_csrf_hash()); ?>">
         <input type="hidden" name="item_id" value="<?php echo strip_tags($service->id); ?>">
         <div class="tg-service__head">
            <div class="tg-grow">
               <div class="tg-service__name"><?php echo strip_tags(sg_short_name($service->name)); ?></div>
               <?php if ($idx === 0) { ?><span class="sg-badge sg-badge--best">Mais vendido</span><?php } ?>
               <?php if (!empty($service->discount)) { ?><span class="sg-badge sg-badge--off"><?php echo strip_tags($service->discount); ?>% OFF</span><?php } ?>
            </div>
            <span class="tg-service__qty"><?php echo number_format((float)$service->quantity, 0, ',', '.'); ?></span>
         </div>
         <div class="tg-service__tags">
            <span class="tg-badge">Público: Brasil</span>
            <span class="tg-badge">Sem senha</span>
         </div>
         <div class="tg-service__foot">
            <div class="tg-service__price">
               <span class="tg-service__price-label">Investimento</span>
               <span class="tg-service__price-value"><?php if (!empty($service->discount)) { ?><s>R$ <?php echo number_format($service->price, 2, ',', '.'); ?></s> <?php } ?>R$ <?php echo number_format($final, 2, ',', '.'); ?></span>
            </div>
            <button type="submit" class="tg-btn">Comprar</button>
         </div>
      </form>
      <?php } ?>
      <?php
         $cq_base = $svc_list[0];
         foreach ($svc_list as $s) { if ((int)$s->quantity > 0 && (int)$s->quantity < (int)$cq_base->quantity) $cq_base = $s; }
         $cq_bounds = custom_quantity_bounds($cq_base, $svc_list);
         $cq_unit = custom_unit_price($cq_base);
         // Preços finais dos pacotes do grupo (quantidade => preço com o
         // desconto daquele pacote), para o total ao vivo usar o preço
         // exato do pacote quando a quantidade digitada for igual a um
         // pacote (ex.: 300 => R$ 8,91).
         $cq_pkg_prices = array();
         foreach ($svc_list as $s) { $cq_pkg_prices[(int)$s->quantity] = service_final_price($s->price, isset($s->discount) ? $s->discount : 0); }
      ?>
      <form action="<?php echo cn('checkout'); ?>" method="POST" class="tg-custom-qty" data-tg-custom-qty data-min="<?php echo (int)$cq_bounds[0]; ?>" data-max="<?php echo (int)$cq_bounds[1]; ?>" data-unit="<?php echo number_format($cq_unit, 6, '.', ''); ?>" data-packages="<?php echo htmlspecialchars(json_encode($cq_pkg_prices), ENT_QUOTES, 'UTF-8'); ?>">
         <input type="hidden" name="<?php echo strip_tags($this->security->get_csrf_token_name()); ?>" value="<?php echo strip_tags($this->security->get_csrf_hash()); ?>">
         <input type="hidden" name="item_id" value="<?php echo strip_tags($cq_base->id); ?>">
         <input type="hidden" name="custom_quantity" value="">
         <div class="tg-custom-qty__title">Quantidade personalizada</div>
         <p class="tg-custom-qty__hint">Digite qualquer quantidade de <?php echo number_format($cq_bounds[0], 0, ',', '.'); ?> a <?php echo number_format($cq_bounds[1], 0, ',', '.'); ?> &mdash; R$ <?php echo number_format($cq_unit, 4, ',', '.'); ?> por unidade.</p>
         <div class="tg-custom-qty__row">
            <input type="number" class="tg-custom-qty__input" inputmode="numeric" min="<?php echo (int)$cq_bounds[0]; ?>" max="<?php echo (int)$cq_bounds[1]; ?>" step="1" placeholder="Ex: 250" aria-label="Quantidade personalizada">
            <span class="tg-custom-qty__total"></span>
            <button type="submit" class="tg-custom-qty__buy">Comprar &rarr;</button>
         </div>
         <p class="tg-custom-qty__error" style="display:none;"></p>
      </form>
   </div>
</div>
<?php } ?>
<?php } ?>
<?php echo Modules::run("package/footer"); ?>
