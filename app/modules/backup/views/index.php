<div class="page-header">
  <h1 class="page-title">Download — Backup do site</h1>
</div>

<div class="alert alert-warning">
  <strong>Atenção:</strong> esses arquivos contêm o site inteiro e o banco de dados com os dados dos clientes.
  Baixe e guarde com cuidado — nunca compartilhe o ZIP nem o SQL com ninguém e não suba nenhum dos dois no GitHub.
</div>

<div class="row">
  <div class="col-md-6">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title sg-card-title">Arquivos do site (ZIP)</h3>
      </div>
      <div class="card-body">
        <p class="text-muted">
          Baixa um ZIP com todos os arquivos do site (código, tema e todas as
          imagens enviadas: logos, imagens do blog, capas de produto e demais
          uploads em <code>assets/uploads/</code>).
          Ficam <strong>fora</strong> do ZIP: pasta <code>.git</code>, logs, e qualquer arquivo
          <code>.sql</code>, <code>.bak</code>, <code>.env</code>, <code>.log</code>, <code>.pem</code> ou <code>.key</code>.
          O arquivo é gerado na hora e não fica salvo no site.
        </p>
        <form action="<?php echo cn('backup/download_files'); ?>" method="POST">
          <input type="hidden" name="token" class="csrf-token-field" value="">
          <button type="submit" class="btn btn-primary sg-download-btn">
            <i class="fe fe-download"></i> Baixar ZIP do site
          </button>
        </form>
      </div>
    </div>
  </div>

  <div class="col-md-6">
    <div class="card">
      <div class="card-header">
        <h3 class="card-title sg-card-title">Banco de dados (SQL)</h3>
      </div>
      <div class="card-body">
        <p class="text-muted">
          Baixa um arquivo <code>.sql</code> com o banco inteiro (<?php echo (int)$db_tables; ?> tabelas):
          estrutura das tabelas e todos os registros — pedidos, clientes, serviços, afiliados e GB7 STORE.
          É o mesmo backup que vai para o chat. O arquivo é gerado na hora e não fica salvo no site.
        </p>
        <form action="<?php echo cn('backup/download_db'); ?>" method="POST">
          <input type="hidden" name="token" class="csrf-token-field" value="">
          <button type="submit" class="btn btn-primary sg-download-btn">
            <i class="fe fe-download"></i> Baixar banco (SQL)
          </button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
// Preenche o token CSRF dos formulários (o admin expõe o hash global `token`).
(function(){
  if (typeof token !== 'undefined') {
    var fields = document.querySelectorAll('.csrf-token-field');
    for (var i = 0; i < fields.length; i++) { fields[i].value = token; }
  }
})();
</script>
