<?php
// config.php

// -- Configurações do Banco de Dados --
// Define as constantes para a conexão com o banco de dados.
define('DB_SERVER', 'localhost');
define('DB_USERNAME', 'root'); // Usuário padrão do XAMPP
define('DB_PASSWORD', '');     // Senha padrão do XAMPP é vazia
define('DB_NAME', 'jr_instalacoes_db');

// -- Conexão com o Banco de Dados --
// Tenta estabelecer a conexão usando as constantes definidas.
$conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME);

// -- Verificação da Conexão --
// Verifica se ocorreu algum erro durante a tentativa de conexão.
if ($conn->connect_error) {
    // Se houver um erro, exibe uma mensagem e encerra a execução do script.
    die("Erro de Conexão: " . $conn->connect_error);
}

// Define o charset para UTF-8, garantindo a correta exibição de caracteres especiais.
$conn->set_charset("utf8mb4");

// A variável $conn está agora pronta para ser usada para executar queries SQL.
?>
