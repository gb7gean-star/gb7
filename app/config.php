<?php
//Config Database - lido das variaveis de ambiente do Render.
//No painel do Render, configure: DB_HOST, DB_PORT, DB_USER, DB_PASS, DB_NAME, DB_SSL.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', (int) (getenv('DB_PORT') ?: 3306));
define('DB_USER', getenv('DB_USER') ?: '');
define('DB_PASS', getenv('DB_PASS') ?: '');
define('DB_NAME', getenv('DB_NAME') ?: 'lucasshop');
// DB_SSL=1 liga TLS na conexao MySQL (obrigatorio no TiDB Cloud).
define('DB_SSL', getenv('DB_SSL') ?: '0');
define('TIMEZONE', getenv('TIMEZONE') ?: 'America/Sao_Paulo');
define('ENCRYPTION_KEY', getenv('ENCRYPTION_KEY') ?: 'f3b6156cb454d2b9a3c43c277d39bb6e');
