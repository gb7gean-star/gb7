<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * BACKUP — Página "Download" no admin (pedido do Gean, 2026-12-09).
 *
 * Rotas (HMVC): /backup (index), POST /backup/download_files (ZIP dos
 * arquivos do site), POST /backup/download_db (dump SQL do banco).
 * Só admin/suporte (construtor). Downloads por POST com token CSRF.
 *
 * Segurança:
 * - O ZIP NUNCA inclui: .git, *.sql, *.bak, *.env, *.log, *.pem, *.key,
 *   log_pix.txt, a pasta app/logs, nem arquivos com "credential" no nome.
 * - As imagens e arquivos enviados (tudo de assets/uploads/ — logos,
 *   imagens do blog, capas de produto e demais uploads) entram SEMPRE
 *   no ZIP; nenhuma regra de exclusão se aplica a essa pasta.
 * - O ZIP/SQL é gerado num arquivo temporário fora da pasta pública
 *   (sys_get_temp_dir) e apagado logo após o download — nada fica
 *   acessível por URL.
 * - O SQL é o banco inteiro do site (o mesmo dump que já vai para o
 *   Gean no chat); contém dados de clientes — baixar e guardar com
 *   cuidado, nunca compartilhar nem commitar.
 */
class backup extends MX_Controller
{
    public $module = 'backup';

    public function __construct()
    {
        parent::__construct();

        if (!get_role('admin') && !get_role('supporter')) {
            redirect(cn('admin'));
        }
    }

    public function index()
    {
        $data = array(
            'module' => $this->module,
            'db_tables' => $this->count_tables(),
        );
        $this->template->build('index', $data);
    }

    /** Quantidade de tabelas (só para exibir na página). */
    private function count_tables()
    {
        try {
            $rows = $this->db->query('SHOW TABLES')->result_array();
            return count($rows);
        } catch (Exception $e) {
            return 0;
        }
    }

    /* ---------------- ZIP dos arquivos do site ---------------- */

    public function download_files()
    {
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            redirect(cn('backup'));
        }
        if (!class_exists('ZipArchive')) {
            show_error('ZipArchive não disponível no servidor.', 500);
        }
        @set_time_limit(300);

        $root = rtrim((string)FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        $stamp = date('Y-m-d-Hi');
        $filename = 'segueinstaa-arquivos-' . $stamp . '.zip';
        $tmp = tempnam(sys_get_temp_dir(), 'bkp_zip_');
        @unlink($tmp);
        $tmp .= '.zip';

        $zip = new ZipArchive();
        if ($zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            show_error('Não foi possível criar o arquivo ZIP.', 500);
        }
        $added = 0;
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $file) {
            $path = $file->getPathname();
            $rel = substr($path, strlen($root));
            $rel = str_replace(DIRECTORY_SEPARATOR, '/', $rel);
            if ($this->zip_skip($rel)) {
                continue;
            }
            if ($file->isDir()) {
                $zip->addEmptyDir($rel);
            } elseif ($file->isFile()) {
                if ($zip->addFile($path, $rel)) {
                    $added++;
                }
            }
        }
        $zip->close();

        if ($added === 0 || !file_exists($tmp)) {
            @unlink($tmp);
            show_error('Nenhum arquivo para incluir no ZIP.', 500);
        }
        $this->stream_file($tmp, $filename, 'application/zip');
    }

    /** O que fica FORA do ZIP (segredos, histórico e lixo). */
    private function zip_skip($rel)
    {
        $lower = strtolower($rel);
        // Imagens e arquivos enviados entram SEMPRE no ZIP (logos, imagens
        // do blog, capas de produto e demais uploads) — nenhuma regra
        // abaixo se aplica a essa pasta.
        if ($lower === 'assets/uploads' || strpos($lower, 'assets/uploads/') === 0) {
            return false;
        }
        // .git e qualquer coisa dentro dele.
        if ($lower === '.git' || strpos($lower, '.git/') === 0) {
            return true;
        }
        // Logs do painel (podem conter dados sensíveis).
        if ($lower === 'app/logs' || strpos($lower, 'app/logs/') === 0) {
            return true;
        }
        // Arquivos com segredo ou histórico por extensão/nome.
        if (preg_match('/\.(sql|bak|env|log|pem|key)$/i', $lower)) {
            return true;
        }
        if (strpos($lower, 'credential') !== false || strpos($lower, 'credentials') !== false) {
            return true;
        }
        if (basename($lower) === 'log_pix.txt') {
            return true;
        }
        return false;
    }

    /* ---------------- Dump SQL do banco ---------------- */

    public function download_db()
    {
        if (strtoupper((string)$this->input->server('REQUEST_METHOD')) !== 'POST') {
            redirect(cn('backup'));
        }
        @set_time_limit(600);

        $stamp = date('Y-m-d-Hi');
        $filename = 'segueinstaa-banco-' . $stamp . '.sql';
        $tmp = tempnam(sys_get_temp_dir(), 'bkp_sql_');
        $fp = fopen($tmp, 'w');
        if ($fp === false) {
            show_error('Não foi possível criar o arquivo SQL.', 500);
        }
        fwrite($fp, "-- Backup SEGUE INSTAA — " . date('Y-m-d H:i:s') . "\n");
        fwrite($fp, "-- Gerado na página Download do admin. Contém dados de clientes — guardar com cuidado.\n\n");
        fwrite($fp, "SET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = $this->db->query('SHOW TABLES')->result_array();
        foreach ($tables as $row) {
            $table = reset($row);
            $this->dump_table($fp, $table);
        }

        fwrite($fp, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fp);
        $this->stream_file($tmp, $filename, 'application/sql');
    }

    /** CREATE TABLE + INSERTs em lotes de 500 linhas. */
    private function dump_table($fp, $table)
    {
        $create = $this->db->query('SHOW CREATE TABLE `' . str_replace('`', '', $table) . '`')->row_array();
        $create_sql = !empty($create) ? (isset($create['Create Table']) ? $create['Create Table'] : reset($create)) : '';
        fwrite($fp, "-- --------------------------------------------------------\n");
        fwrite($fp, "-- Tabela `" . $table . "`\n");
        fwrite($fp, "-- --------------------------------------------------------\n\n");
        fwrite($fp, "DROP TABLE IF EXISTS `" . $table . "`;\n");
        if ($create_sql !== '') {
            fwrite($fp, $create_sql . ";\n\n");
        }
        $offset = 0;
        $batch = 500;
        do {
            $rows = $this->db->query('SELECT * FROM `' . str_replace('`', '', $table) . '` LIMIT ' . (int)$offset . ', ' . (int)$batch)->result_array();
            if (empty($rows)) {
                break;
            }
            foreach ($rows as $r) {
                $vals = array();
                foreach ($r as $v) {
                    if ($v === null) {
                        $vals[] = 'NULL';
                    } else {
                        $vals[] = $this->db->escape($v);
                    }
                }
                fwrite($fp, 'INSERT INTO `' . $table . '` VALUES (' . implode(', ', $vals) . ");\n");
            }
            $offset += $batch;
        } while (count($rows) === $batch);
        fwrite($fp, "\n");
    }

    /* ---------------- Envio do arquivo ---------------- */

    /** Envia o temporário como download e apaga em seguida. */
    private function stream_file($tmp, $filename, $mime)
    {
        $size = filesize($tmp);
        // Limpa qualquer saída pendente para não corromper o arquivo.
        if (ob_get_level()) {
            while (ob_get_level()) {
                ob_end_clean();
            }
        }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . $size);
        header('Cache-Control: no-store');
        readfile($tmp);
        @unlink($tmp);
        exit;
    }
}
