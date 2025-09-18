<?php
// api_update_status.php
// Este arquivo recebe a requisição do JavaScript e atualiza o status do projeto no banco.

// Inclui o arquivo de configuração para ter acesso à conexão com o banco
require_once __DIR__ . '/config.php';

// Define o cabeçalho da resposta como JSON
header('Content-Type: application/json');

// Pega os dados enviados pelo JavaScript
$data = json_decode(file_get_contents('php://input'), true);

$response = ['success' => false];

// Verifica se os dados necessários foram recebidos
if (isset($data['projeto_id']) && isset($data['novo_status'])) {

    $projeto_id = (int) $data['projeto_id'];
    $novo_status = $conn->real_escape_string($data['novo_status']);

    // Define os status válidos para segurança
    $status_validos = ['A Fazer', 'Em Andamento', 'Concluído'];

    if (in_array($novo_status, $status_validos)) {
        // Prepara a query para atualizar o status na tabela 'projetos'
        $sql = "UPDATE projetos SET status = ? WHERE id = ?";

        if ($stmt = $conn->prepare($sql)) {
            $stmt->bind_param("si", $novo_status, $projeto_id);

            if ($stmt->execute()) {
                // Se a execução foi bem-sucedida, a resposta é de sucesso
                $response['success'] = true;
            } else {
                $response['error'] = 'Falha ao executar a atualização.';
            }
            $stmt->close();
        } else {
            $response['error'] = 'Falha ao preparar a query.';
        }
    } else {
        $response['error'] = 'Status inválido.';
    }
} else {
    $response['error'] = 'Dados incompletos.';
}

// Envia a resposta de volta para o JavaScript
echo json_encode($response);

$conn->close();
