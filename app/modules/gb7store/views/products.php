<div class="page-header">
  <h1 class="page-title d-none d-lg-block">
    <a href="<?php echo cn("$module/product_update"); ?>" class="btn-add-new">
      <span class="add-new"><i class="fa fa-plus-square text-primary" aria-hidden="true"></i></span>
      Adicionar produto
    </a>
  </h1>
  <h1 class="page-title d-md-none">
    <a href="<?php echo cn("$module/product_update"); ?>">
      <span class="add-new"><i class="fa fa-plus-square text-primary" aria-hidden="true"></i></span>
    </a>
    Produtos
  </h1>
</div>

<?php if (!empty($saved)) { ?>
<div class="alert alert-success">Produto salvo com sucesso!</div>
<?php } ?>
<?php if (!empty($error)) { ?>
<div class="alert alert-danger"><?php echo strip_tags($error); ?></div>
<?php } ?>

<div class="row" id="result_ajaxSearch">
  <?php if (!empty($products)) { ?>
  <div class="col-md-12 col-xl-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Produtos</h3>
        <div class="card-options">
          <a href="#" class="card-options-collapse" data-toggle="card-collapse"><i class="fe fe-chevron-up"></i></a>
          <a href="#" class="card-options-remove" data-toggle="card-remove"><i class="fe fe-x"></i></a>
        </div>
      </div>
      <div class="table-responsive sg-table-wrap">
        <table class="table table-hover table-bordered table-vcenter card-table">
          <thead>
            <tr>
              <th class="text-center w-1">Nº</th>
              <th>Produto</th>
              <th>Tipo</th>
              <th>Preço</th>
              <th>Estoque</th>
              <th>Arquivo</th>
              <th>Capa</th>
              <th>Variações</th>
              <th>Status</th>
              <th class="text-center">Ações</th>
            </tr>
          </thead>
          <tbody>
            <?php $i = 0; foreach ($products as $row) { $i++; ?>
            <tr class="tr_<?php echo strip_tags($row->ids); ?>">
              <td><?php echo $i; ?></td>
              <td class="sg-cell-wrap">
                <div class="title"><strong><?php echo strip_tags($row->name); ?></strong></div>
                <?php if (!empty($row->description)) { ?><small class="text-muted"><?php echo strip_tags($row->description); ?></small><?php } ?>
              </td>
              <td><?php echo ($row->type === 'file') ? 'Arquivo' : (($row->type === 'link') ? 'Link' : 'Texto/Código'); ?></td>
              <td>R$ <?php echo number_format((float)$row->price, 2, ',', '.'); ?></td>
              <td>
                <?php if (!empty($row->variations_count) && !empty($row->stock_summary)) { $s = $row->stock_summary; ?>
                  <?php if ($s['mode'] === 'unlimited') { ?>
                    Ilimitado
                  <?php } else { ?>
                    <?php echo !empty($s['dynamic']) ? '⚡ ' : ''; ?><?php echo (int)$s['available']; ?> disp.<?php if ((int)$s['available'] === 0) { ?> <span class="badge badge-warning">Esgotado</span><?php } elseif (!empty($s['dynamic']) && (int)$s['available'] <= (int)$stock_low_threshold) { ?> <span class="badge badge-warning">estoque baixo</span><?php } ?>
                  <?php } ?>
                <?php } elseif (!empty($row->dynamic_total)) { ?>
                  🔗 <?php echo (int)$row->dynamic_available; ?> disp.<?php if ((int)$row->dynamic_available === 0) { ?> <span class="badge badge-warning">Esgotado</span><?php } ?>
                <?php } elseif ($row->stock === null) { ?>
                  Ilimitado
                <?php } else { ?>
                  <?php echo (int)$row->stock; ?>
                <?php } ?>
              </td>
              <td><?php echo (!empty($row->has_file)) ? 'Sim' : '—'; ?></td>
              <td><?php echo (!empty($row->has_cover)) ? 'Sim' : '—'; ?></td>
              <td><?php echo (!empty($row->variations_count)) ? (int)$row->variations_count : '—'; ?></td>
              <td>
                <?php if ((int)$row->status === 1) { ?>
                  <span class="badge badge-info">Ativo</span>
                <?php } else { ?>
                  <span class="badge badge-warning">Inativo</span>
                <?php } ?>
              </td>
              <td class="text-center">
                <div class="btn-group">
                  <a href="<?php echo cn($module."/product_update/".$row->ids); ?>" class="btn btn-icon btn-outline-primary" data-toggle="tooltip" data-placement="bottom" title="Editar"><i class="fe fe-edit"></i></a>
                  <a href="<?php echo cn($module."/ajax_toggle_product/".$row->ids); ?>" class="btn btn-icon btn-outline-secondary" data-toggle="tooltip" data-placement="bottom" title="Ativar/Desativar"><i class="fe fe-power"></i></a>
                  <a href="<?php echo cn("$module/ajax_delete_product/".$row->ids); ?>" class="btn btn-icon btn-outline-danger ajaxDeleteItem" data-toggle="tooltip" data-placement="bottom" title="Excluir"><i class="fe fe-trash-2"></i></a>
                </div>
              </td>
            </tr>
            <?php } ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
  <?php } else { ?>
    <?php echo Modules::run("blocks/empty_data"); ?>
  <?php } ?>
</div>
