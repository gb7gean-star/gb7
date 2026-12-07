<?php echo Modules::run("package/header"); ?>
<main>
   <!--==Search-banner=======================================-->
   <section id="search-banner">
      <!--bg
         <img alt="bg" class="bg-1" src="https://cdn3d.iconscout.com/3d/free/thumb/free-logotipo-instagram-5476192-4602443.png?f=webp">
         <img alt="bg-2" class="bg-2" src="https://cdn3d.iconscout.com/3d/premium/thumb/message-notification-3d-illustration-download-in-png-blend-fbx-gltf-file-formats--love-heart-devices-pack-communication-illustrations-3337310@0.png?f=webp">
         --------->
      <!--text------->
      <div class="search-banner-text">
         <span>
            Comprar Seguidores <br> & Curtidas no  seu <br><span class="rotate"> <?php echo strip_tags($category->name); ?> <i class="fa-brands <?php echo strip_tags($category->image); ?>"></i></span>
            <!-- <img src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f929.gif"> -->
         </span>
         <?php echo html_entity_decode($category->desc); ?>
         <!--search-box------>
         <div class="btns-options">
            <?php
               // Ordenar as categorias pela propriedade 'posicao'
               usort($categories, function($a, $b) {
               return $a->sort - $b->sort; // Ordena pela propriedade 'posicao' em ordem crescente
               });
               ?>
            <?php if (!empty($categories)) { ?>
            <?php foreach ($categories as $category) { ?>
            <?php if ($category->status != 0) { ?>
            <div  class="search-box"><a class="search-btn" href="#cate-<?php echo strip_tags($category->id); ?>" value="Compra">Compra  <?php echo strip_tags($category->name); ?></a></div>
            <?php } ?>
            <?php } ?>
            <?php } else { ?>
            <p>Nenhuma categoria encontrada.</p>
            <?php } ?>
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
               <p>100% Seguro e Sigiloso
               </p>
            </div>
            <div class="item-2">
               <svg height="18" viewBox="0 0 11 11" width="18" xmlns="http://www.w3.org/2000/svg">
                  <g fill="none">
                     <path d="m5.5 11a5.5 5.5 0 1 1 0-11 5.5 5.5 0 0 1 0 11z" fill="#00c479"></path>
                     <path d="m3.205 5.72a.66.66 0 0 0 -.91.956l1.475 1.406a.66.66 0 0 0 .894.016l4.43-3.938a.66.66 0 1 0 -.878-.987l-3.974 3.534z" fill="#fff"></path>
                  </g>
               </svg>
               <p>Não Precisa Seguir Ninguém
               </p>
            </div>
         </div>
      </div>
   </section>
   <!--==category=========================================-->
   <?php
      // Ordenar as categorias pela propriedade 'posicao'
      usort($categories, function($a, $b) {
          return $a->sort - $b->sort; // Ordena pela propriedade 'posicao' em ordem crescente
      });
      ?>
   <?php foreach ($categories as $category) { ?>
   <?php if ($category->status == 0) continue; ?>
   <!-- Título da Categoria -->
   <section class="category" id="cate-<?php echo strip_tags($category->id); ?>">
      <div class="category-heading">
         <div class="">
            <h2 class=""><?php echo strip_tags($category->name); ?></h2>
            <?php echo html_entity_decode($category->desc); ?>
         </div>
         <div class="temp">
            <span>
            <img src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f6a8.gif" style="width: 50px; height: 50px;">
            <span class="time-promo">08:00:00</span>
            </span>
         </div>
      </div>
      <div class="category-container">
         <?php if (!empty($services_by_category[$category->id])) { ?>
         <?php 
            $service_count = 0; // Contador para limitar o número de serviços exibidos
            ?>
         <?php foreach ($services_by_category[$category->id] as $service) { ?>
         <?php if ($service_count >= 9) break; ?>
         <!-- Caixa de Serviço -->
         <form 
            class="category-box <?php echo ($service_count == 0) ? 'card-toast toast-light-purple' : (!empty($service->discount) ? 'card-toast' : ''); ?>" 
            <?php echo ($service_count == 0) ? 'data-card-toast-text="Mais Vendido"' : (!empty($service->discount) ? 'data-card-toast-text="' . strip_tags($service->discount) . '% de Desconto"' : ''); ?> 
            action="<?php echo cn('checkout'); ?>" method="POST">
            <input type="hidden" name="<?php echo strip_tags($this->security->get_csrf_token_name()); ?>" value="<?php echo strip_tags($this->security->get_csrf_hash()); ?>">
            <input type="hidden" name="item_id" value="<?php echo strip_tags($service->id); ?>">
            <button type="submit">
               <h1><?php echo number_format(strip_tags($service->quantity), 0, ',', '.'); ?></h1>
               <p><?php echo strip_tags($service->name); ?></p>
               <span><?php if (!empty($service->discount)) { ?><s style="opacity:.55;font-size:.8em;">R$<?php echo number_format(strip_tags($service->price), 2, ',', '.'); ?></s> <?php } ?>R$<?php echo number_format(service_final_price($service->price, $service->discount), 2, ',', '.'); ?></span>
            </button>
         </form>
         <?php 
            $service_count++;
            ?>
         <?php } ?>
         <?php } else { ?>
         <p>Nenhum serviço encontrado para esta categoria.</p>
         <?php } ?>
      </div>
   </section>
   <?php } ?>
   <!--category-end----------------------------------->
   <!--==Products====================================-->
   <!---  <section class="category" id="pricing__section">
      <div class="price__cards">
         <div class="price__card bg__accent">
            <div class="price__details">
               <span>Métricas<img src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/26a1.gif" width="35" weight="35"></span>
               <p>Para seu perfil</p>
               <ul>
                 <li>Até 100k / 1M de Impressões</li>
                 <li>Aumenta as métricas do seu perfil</li>
                 <li>Melhora o engajamento com seu público</li>
                 <li>Impulsiona a visibilidade do seu perfil</li>
                 <li>Atrai mais seguidores reais</li>
               </ul>
            </div>
            <hr>
            <div class="price" id="premium">2,00</div>
            <span></span>
            <a href="#" class="btn bg__primary">Conferir</a>
         </div>
         <div class="price__card bg__accent" style="
            background: var(--toast-background-color, radial-gradient(circle farthest-corner at 35% 90%, #fec564, transparent 50%), radial-gradient(circle farthest-corner at 0 140%, #fec564, transparent 50%), radial-gradient(ellipse farthest-corner at 0 -25%, #5258cf, transparent 50%), radial-gradient(ellipse farthest-corner at 20% -50%, #5258cf, transparent 50%), radial-gradient(ellipse farthest-corner at 100% 0, #893dc2, transparent 50%), radial-gradient(ellipse farthest-corner at 60% -20%, #893dc2, transparent 50%), radial-gradient(ellipse farthest-corner at 100% 100%, #d9317a, transparent), linear-gradient(#6559ca, #bc318f 30%, #e33f5f 50%, #f77638 70%, #fec66d 100%));
            ">
            <div class="price__details">
               <span>Comentários<img src="https://media1.giphy.com/media/xmOMPI63SsyZyKz2Tx/giphy.gif" width="35" weight="35"></span>
               <p>de Verificados</p>
               <ul>
                  <li>Até 50 / 150 Comentários reais</li>
                  <li>Até 50 / 150 Curtidas reais</li>
                  <li>Grande parte de perfis verificados</li>
                  <li>Interações de influenciadores e famosos</li>
                  <li>Mais métricas para o seu perfil</li>
                  <li>Aumenta a interação e engajamento com seu conteúdo</li>
               </ul>
            </div>
            <hr>
            <div class="price" id="premium">190,00</div>
            <span><i class="fa-solid fa-ban fa-shake" style="color: #ff0000;"></i>  Não fuciona: Políticos & Apostas</span>
            <a href="<?php echo cn('checkout?ser_id=79'); ?>" class="btn bg__primary">Comprar</a>
         </div>
         <div class="price__card bg__accent card-toast toast-px25" data-card-toast-text="45% de desconto">
            <div class="price__details">
               <span>Verificado<img src="https://media1.giphy.com/media/xmOMPI63SsyZyKz2Tx/giphy.gif" width="35" weight="35"></span>
               <p>comentários</p>
               <ul>
                  <li>Ate 50 / 150 Comentários reais,</li>
                  <li>Grande parte de perfis verificados</li>
                  <li>influenciadores &amp; famosos</li>
                  <li>Mais metricas para seu perfil</li>
               </ul>
            </div>
            <hr>
            <div class="price" id="premium">180,00</div>
            <span></span>
            <a href="#" class="btn bg__primary">Compra</a>
         </div>
      </div>
      </section>  -->
   <!--==Clients===============================================-->
   <section class="category" style="
      display: flex;
      align-items: center;
      background: transparent;
      margin-bottom: 140px;
      ">
      <!--heading---------------->
      <div class="client-heading">
         <h3>Dúvidas frequentes
         </h3>
      </div>
      <!--box-container---------->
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
   <!--client-section-end---------->
   <!--==Footer=============================================-->
</main>
<?php echo Modules::run("package/footer"); ?>