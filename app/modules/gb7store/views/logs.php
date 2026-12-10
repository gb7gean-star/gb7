<div class="page-header">
  <h1 class="page-title">Logs da GB7 STORE</h1>
</div>

<div class="row">
  <?php if (!empty($logs)) { ?>
  <div class="col-md-12 col-xl-12">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title">Eventos registrados (últimos 200)</h3>
      </div>
      <div class="table-responsive sg-table-wrap">
        <table class="table table-hover table-vcenter card-table">
          <thead>
            <tr>
              <th class="text-center w-1">#</th>
              <th>Tipo</th>
              <th>Mensagem</th>
              <th>Detalhes</th>
              <th>Data</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($logs as $l) { ?>
            <tr>
              <td><?php echo (int)$l->id; ?></td>
              <td><span class="badge badge-info"><?php echo strip_tags($l->type); ?></span></td>
              <td class="sg-cell-wrap"><?php echo strip_tags($l->message); ?></td>
              <td class="text-muted sg-cell-wrap"><?php echo !empty($l->data) ? strip_tags(substr($l->data, 0, 200)) : '—'; ?></td>
              <td class="text-muted"><?php echo date('d/m/Y H:i:s', strtotime($l->created)); ?></td>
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
