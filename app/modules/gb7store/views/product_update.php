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
              <div class="col-md-8 col-sm-12">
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
                <div class="form-group">
                  <label>Imagem de capa do produto (JPG ou PNG — máx. 5 MB)</label>
                  <input type="file" class="form-control square" name="cover_image" accept=".jpg,.jpeg,.png">
                  <?php if (!empty($cover)) { ?>
                  <small class="text-muted">Capa atual: <strong><?php echo strip_tags($cover->original_name); ?></strong> (<?php echo number_format((int)$cover->size / 1024, 0, ',', '.'); ?> KB). Envie outra imagem para trocar.</small>
                  <div class="form-check mt-1">
                    <input type="checkbox" class="form-check-input" name="remove_cover" value="1" id="gb7-remove-cover">
                    <label class="form-check-label" for="gb7-remove-cover">Remover a capa atual</label>
                  </div>
                  <?php } else { ?>
                  <small class="text-muted">A capa aparece no bot do Telegram junto com o produto. A imagem é guardada como está, sem redimensionar — use a capa no tamanho de anúncio do GGMax.</small>
                  <?php } ?>
                </div>
              </div>
              <div class="col-md-12">
                <div class="form-group">
                  <label>Variações do produto (no máximo 4) — o estoque fica só nas variações</label>
                  <small class="text-muted d-block mb-2">Ex.: NÍVEL 8 AO 14, NÍVEL 30+ — cada variação tem o próprio preço e estoque. O estoque é ligado pelo <strong>nome</strong> da variação: salvar o produto nunca apaga nem desanexa contas. O campo principal mostra as contas disponíveis (uma por linha, ex.: <code>BR | login:senha</code>); deixar ele vazio <strong>não</strong> apaga o estoque — para zerar, marque a caixa própria. Para repor, use o campo "Adicionar contas em lote": entra sem apagar as existentes e ignora contas repetidas.</small>
                  <?php if (!empty($orphan_available_count) || !empty($orphan_sold_count)) { ?>
                  <div class="alert alert-warning">
                    <strong>Contas de variação antiga (fora de venda):</strong>
                    <?php echo (int)$orphan_available_count; ?> disponível(is) e <?php echo (int)$orphan_sold_count; ?> vendida(s) vinculadas a uma variação que não existe mais. Elas <strong>não</strong> estão à venda. Se quiser aproveitar as disponíveis, copie as linhas abaixo e cole no campo "Adicionar contas em lote" da variação certa.
                    <?php if (!empty($orphan_available_text)) { ?>
                    <textarea class="form-control square mt-2" rows="4" readonly><?php echo strip_tags($orphan_available_text); ?></textarea>
                    <?php } ?>
                  </div>
                  <?php } ?>
                  <?php for ($vi = 0; $vi < 4; $vi++) { $v = isset($variations[$vi]) ? $variations[$vi] : null; ?>
                  <div class="row mb-2">
                    <div class="col-md-5 col-sm-12">
                      <input type="text" class="form-control square" name="var_name[]" placeholder="Nome da variação <?php echo $vi + 1; ?>" value="<?php echo ($v !== null) ? strip_tags($v->name) : ''; ?>">
                    </div>
                    <div class="col-md-3 col-sm-6">
                      <input type="text" class="form-control square" name="var_price[]" placeholder="Preço (R$)" value="<?php echo ($v !== null) ? number_format((float)$v->price, 2, ',', '.') : ''; ?>">
                    </div>
                    <div class="col-md-2 col-sm-6">
                      <input type="number" min="0" class="form-control square" name="var_stock[]" placeholder="Estoque" value="<?php echo ($v !== null && $v->stock !== null) ? (int)$v->stock : ''; ?>">
                    </div>
                    <div class="col-md-2 col-sm-12">
                      <select name="var_active[]" class="form-control square">
                        <option value="1" <?php echo ($v === null || (int)$v->status === 1) ? 'selected' : ''; ?>>Ativa</option>
                        <option value="0" <?php echo ($v !== null && (int)$v->status !== 1) ? 'selected' : ''; ?>>Inativa</option>
                      </select>
                    </div>
                  </div>
                  <div class="row mb-2">
                    <div class="col-md-12">
                      <textarea class="form-control square" name="var_stock_lines[]" rows="2" placeholder="Contas disponíveis desta variação — uma conta por linha (ex.: BR | login:senha)"><?php echo ($v !== null) ? strip_tags($v->stock_lines_text) : ''; ?></textarea>
                      <?php if ($v !== null) { ?>
                      <small class="text-muted">
                        <strong>Estoque: <?php echo (int)$v->stock_available; ?> disponível(is) · <?php echo (int)$v->stock_sold; ?> vendida(s).</strong>
                        <?php if (!empty($v->has_dynamic) && (int)$v->stock_available <= (int)$stock_low_threshold) { ?><span class="badge badge-warning">estoque baixo</span><?php } ?>
                        <?php if (empty($v->has_dynamic)) { ?>Sem contas cadastradas: a entrega usa a mensagem manual (WhatsApp). Cole contas abaixo para ligar a entrega em segundos.<?php } ?>
                      </small>
                      <?php } ?>
                    </div>
                  </div>
                  <div class="row mb-3">
                    <div class="col-md-12">
                      <textarea class="form-control square" name="var_stock_add[]" rows="2" placeholder="Adicionar contas em lote — cole várias de uma vez, uma por linha (entra sem apagar as existentes)"></textarea>
                      <div class="form-check mt-1">
                        <input type="checkbox" class="form-check-input" name="var_stock_clear[<?php echo $vi; ?>]" value="1" id="gb7-clear-stock-<?php echo $vi; ?>">
                        <label class="form-check-label" for="gb7-clear-stock-<?php echo $vi; ?>">Apagar todo o estoque disponível desta variação ao salvar (só marque se quiser zerar)</label>
                      </div>
                    </div>
                  </div>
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
