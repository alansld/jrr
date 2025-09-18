<?php
// api_agenda.php
require_once __DIR__ . '/config.php';
header('Content-Type: application/json');

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Busca todos os eventos para exibir no calendário
        $sql = "SELECT 
                    ac.id, 
                    ac.titulo, 
                    ac.data_inicio as start, 
                    ac.data_fim as end,
                    p.id as projetoId,
                    c.nome as clienteNome
                FROM agenda_compromissos ac
                JOIN projetos p ON ac.projeto_id = p.id
                JOIN orcamentos o ON p.orcamento_id = o.id
                JOIN clientes c ON o.cliente_id = c.id";

        $result = $conn->query($sql);
        $events = [];
        if ($result) {
            while ($row = $result->fetch_assoc()) {
                // Adiciona informações extras que podem ser úteis no frontend
                $row['extendedProps'] = [
                    'projetoId' => $row['projetoId'],
                    'clienteNome' => $row['clienteNome']
                ];
                $events[] = $row;
            }
        }
        echo json_encode($events);
        break;

    case 'POST':
        // Salva um novo evento
        $data = json_decode(file_get_contents('php://input'), true);
        $response = ['success' => false];

        if (isset($data['projeto_id'], $data['titulo'], $data['data_inicio'])) {
            $projeto_id = (int) $data['projeto_id'];
            $titulo = $conn->real_escape_string($data['titulo']);
            $data_inicio = $conn->real_escape_string($data['data_inicio']);

            // data_fim é opcional
            $data_fim = isset($data['data_fim']) && !empty($data['data_fim']) ? "'" . $conn->real_escape_string($data['data_fim']) . "'" : "NULL";

            $sql = "INSERT INTO agenda_compromissos (projeto_id, titulo, data_inicio, data_fim) VALUES (?, ?, ?, ?)";
            if ($stmt = $conn->prepare("INSERT INTO agenda_compromissos (projeto_id, titulo, data_inicio, data_fim) VALUES (?, ?, ?, ?)")) {
                $stmt->bind_param("isss", $projeto_id, $titulo, $data_inicio, $data['data_fim']);
                if ($stmt->execute()) {
                    $response['success'] = true;
                    $response['id'] = $conn->insert_id;
                } else {
                    $response['error'] = 'Falha ao salvar evento.';
                }
                $stmt->close();
            } else {
                $response['error'] = 'Falha ao preparar a query.';
            }
        } else {
            $response['error'] = 'Dados incompletos.';
        }
        echo json_encode($response);
        break;

    default:
        http_response_code(405); // Method Not Allowed
        echo json_encode(['error' => 'Método não permitido.']);
        break;
}

$conn->close();
