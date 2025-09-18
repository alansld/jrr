<?php
// index.php
// Inicia a sessão para verificar o status de login do usuário.
// Esta deve ser a PRIMEIRA coisa no script.
session_start();

// Se a variável de sessão 'usuario_id' não existir, significa que o usuário não está logado.
if (!isset($_SESSION['usuario_id'])) {
    // Redireciona o usuário para a página de login.
    header("Location: login.php");
    // Garante que o restante do script não seja executado após o redirecionamento.
    exit();
}

// Se o usuário estiver logado, continua a carregar a página.
require_once __DIR__ . '/config.php';

// Define a página a ser exibida, com 'dashboard' como padrão.
$page = $_GET['page'] ?? 'dashboard';
$validPages = ['dashboard', 'clientes', 'orcamentos', 'kanban', 'agenda', 'financeiro', 'produtos'];

// Valida a página para evitar a inclusão de arquivos indesejados.
if (!in_array($page, $validPages)) {
    $page = 'dashboard';
}

// Inclui os componentes da página de forma modular.
include __DIR__ . "/components/header.php";
include __DIR__ . "/components/sidebar.php";
include __DIR__ . "/pages/$page.php";
include __DIR__ . "/components/footer.php";

