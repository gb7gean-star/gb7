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
         Comprar Seguidores <br> &amp; Curtidas para sua
         <br><span class="rotate"> Rede sociais </span>
         <img src="https://images.emojiterra.com/google/noto-emoji/animated-emoji/1f929.gif"> 
         </span>
         <p>Quer crescer rápido no Instagram? Com o SEGUE INSTAA, você compra seguidores reais, curtidas e visualizações de forma segura. Acelere o sucesso da sua conta com seguidores 100% brasileiros!</p>
         <!--search-box------>
         <div class="btns-options">
            <?php
               // Ordenar as categorias pela propriedade 'posicao'
               usort($categories, function($a, $b) {
               return $a->sort - $b->sort; // Ordena pela propriedade 'posicao' em ordem crescente
               });
               ?>
            <?php if (!empty($urls_slug)) { ?>
            <?php foreach ($urls_slug as $category) { ?>
            <div class="search-box"><a class="search-btn" href="<?php echo base_url($category->url_slug); ?>">Compra para <?php echo strip_tags($category->name); ?> <i style="margin-left:5px;" class="fa-brands icon <?php echo strip_tags($category->image); ?>"></i></a></div>
            <?php } ?>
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
   <!--==Clients===============================================-->
   <section class="category" style="
      display: flex;
      align-items: center;
      background: transparent;
      ">
      <!--heading---------------->
      <div class="client-heading">
         <h3>Dúvidas frequentes
         </h3>
      </div>
      <!--Faqs---------->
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