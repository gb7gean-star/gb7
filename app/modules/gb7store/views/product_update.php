<?php
  $ids = (!empty($product->ids)) ? $product->ids : '';
  $url = ($ids !== '') ? cn($module."/product_save/$ids") : cn($module."/product_save");
  $is_new = empty($product);
?>

<div class="row justify-content-md-center">
  <div class="col-md-10">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title"><?php echo $is_new ? 'Novo produto' : 'Editar produto'; ?></h3>
        <div class="card-options">
          <a href="<?php echo cn('gb7store/products'); ?>" class="btn btn-sm btn-outline-primary">Voltar para a lista</a>
        </div>
      </div>
      <div class="card-body">
        <form action="<?php echo strip_tags($url); ?>" method="POST" enctype="multipart/form-data">
          <input type="hidden" name="token" value="<?php echo $this->security->get_csrf_hash(); ?>">
          <div class="form-body">
            <div class="row">
              <div class="col-md-8 col-sm-12">
                <div class="form-group">
                  <label>Nome do produto *</label>
                  <input type="text" class="form-control square" name="name" placeholder="Ex: Pack de presets Lightroom" value="<?php echo (!empty($product->name)) ? strip_tags($product->name) : ''; ?>">
                </div>
              </div>
              <div class="col-md-4 col-sm-12">
                <div class="form-group">
                  <label>Preço (R$) *</label>
                  <input type="text" class="form-control square" name="price" placeholder="Ex: 19,90" value="<?php echo (isset($product->price)) ? number_format((float)$product->price, 2, ',', '.') : ''; ?>">
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label>Descrição (aparece no bot do Telegram)</label>
                  <textarea class="form-control square" name="description" rows="2" placeholder="Descreva o produto em poucas palavras"><?php echo (!empty($product->description)) ? strip_tags($product->description) : ''; ?></textarea>
                </div>
              </div>
              <div class="col-md-4 col-sm-12">
                <div class="form-group">
                  <label>Tipo de entrega *</label>
                  <select name="type" class="form-control square" id="gb7-type">
                    <option value="file" <?php echo (empty($product->type) || $product->type === 'file') ? 'selected' : ''; ?>>Arquivo (ZIP, PDF, imagem, TXT)</option>
                    <option value="text" <?php echo (!empty($product->type) && $product->type === 'text') ? 'selected' : ''; ?>>Texto / Código / Licença</option>
                    <option value="link" <?php echo (!empty($product->type) && $product->type === 'link') ? 'selected' : ''; ?>>Link privado</option>
                  </select>
                </div>
              </div>
              <div class="col-md-4 col-sm-12">
                <div class="form-group">
                  <label>Estoque</label>
                  <input type="number" min="0" class="form-control square" name="stock" placeholder="Vazio = ilimitado" value="<?php echo (isset($product->stock) && $product->stock !== null) ? (int)$product->stock : ''; ?>">
                </div>
              </div>
              <div class="col-md-4 col-sm-12">
                <div class="form-group">
                  <label>Status</label>
                  <select name="status" class="form-control square">
                    <option value="1" <?php echo (empty($product) || (int)$product->status === 1) ? 'selected' : ''; ?>>Ativo</option>
                    <option value="0" <?php echo (!empty($product) && (int)$product->status !== 1) ? 'selected' : ''; ?>>Inativo</option>
                  </select>
                </div>
              </div>
              <div class="col-md-12" id="gb7-content-group">
                <div class="form-group">
                  <label>Conteúdo (para tipo Texto/Código ou Link)</label>
                  <textarea class="form-control square" name="content" rows="3" placeholder="Cole aqui o código, a licença ou o link (só vale para os tipos Texto e Link)"><?php echo (!empty($product->content)) ? strip_tags($product->content) : ''; ?></textarea>
                </div>
              </div>
              <div class="col-md-12" id="gb7-file-group">
                <div class="form-group">
                  <label>Arquivo digital (para tipo Arquivo — máx. 16 MB)</label>
                  <input type="file" class="form-control square" name="digital_file">
                  <?php if (!empty($file)) { ?>
                  <small class="text-muted">Arquivo atual: <strong><?php echo strip_tags($file->original_name); ?></strong> (<?php echo number_format((int)$file->size / 1024, 0, ',', '.'); ?> KB). Envie outro arquivo para substituir.</small>
                  <?php } else { ?>
                  <small class="text-muted">Permitido: ZIP, PDF, PNG, JPG, GIF, WEBP, TXT. O arquivo fica guardado no banco de dados (o Render gratuito não tem disco permanente).</small>
                  <?php } ?>
                </div>
              </div>
              <div class="col-md-12">
                <button type="submit" class="btn btn-primary btn-min-width mr-1 mb-1">Salvar produto</button>
                <a href="<?php echo cn('gb7store/products'); ?>" class="btn btn-outline-secondary btn-min-width mb-1">Cancelar</a>
              </div>
            </div>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
(function(){
  var typeSel = document.getElementById('gb7-type');
  var contentGroup = document.getElementById('gb7-content-group');
  var fileGroup = document.getElementById('gb7-file-group');
  function toggle(){
    var t = typeSel.value;
    contentGroup.style.display = (t === 'file') ? 'none' : '';
    fileGroup.style.display = (t === 'file') ? '' : 'none';
  }
  typeSel.addEventListener('change', toggle);
  toggle();
})();
</script>
