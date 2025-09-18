<?php
// register.php
require_once __DIR__ . '/config.php';

$message = '';
$message_type = ''; // 'success' or 'error'

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome = $_POST['nome'] ?? '';
    $email = $_POST['email'] ?? '';
    $senha = $_POST['senha'] ?? '';

    // Validação simples
    if (empty($nome) || empty($email) || empty($senha)) {
        $message = 'Todos os campos são obrigatórios.';
        $message_type = 'error';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'O formato do e-mail é inválido.';
        $message_type = 'error';
    } else {
        // Verifica se o e-mail já existe
        $stmt_check = $conn->prepare("SELECT id FROM usuarios WHERE email = ?");
        $stmt_check->bind_param("s", $email);
        $stmt_check->execute();
        $result_check = $stmt_check->get_result();

        if ($result_check->num_rows > 0) {
            $message = 'Este e-mail já está cadastrado.';
            $message_type = 'error';
        } else {
            // Criptografa a senha com o método mais seguro
            $senha_hash = password_hash($senha, PASSWORD_DEFAULT);

            // Insere o novo usuário no banco de dados
            $stmt = $conn->prepare("INSERT INTO usuarios (nome, email, senha) VALUES (?, ?, ?)");
            $stmt->bind_param("sss", $nome, $email, $senha_hash);

            if ($stmt->execute()) {
                $message = 'Usuário cadastrado com sucesso! Agora você pode fazer o login.';
                $message_type = 'success';
            } else {
                $message = 'Erro ao cadastrar usuário: ' . $conn->error;
                $message_type = 'error';
            }
            $stmt->close();
        }
        $stmt_check->close();
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cadastrar Novo Usuário - JR Instalações</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-900 flex items-center justify-center h-screen">
    <div class="w-full max-w-md p-8 space-y-6 bg-white rounded-lg shadow-md">
        <div class="text-center">
            <h1 class="text-3xl font-bold text-gray-900">Cadastrar Usuário</h1>
            <p class="text-gray-600">Crie uma nova conta de acesso ao sistema.</p>
        </div>

        <?php if (!empty($message)): ?>
            <div class="p-4 text-sm rounded-lg <?php echo $message_type === 'success' ? 'text-green-700 bg-green-100' : 'text-red-700 bg-red-100'; ?>"
                role="alert">
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <form class="space-y-6" method="POST" action="register.php" novalidate>
            <div>
                <label for="nome" class="text-sm font-bold text-gray-600 block">Nome Completo</label>
                <input type="text" name="nome" id="nome" class="w-full p-2 border border-gray-300 rounded mt-1"
                    required>
            </div>
            <div>
                <label for="email" class="text-sm font-bold text-gray-600 block">E-mail</label>
                <input type="email" name="email" id="email" class="w-full p-2 border border-gray-300 rounded mt-1"
                    required>
            </div>
            <div>
                <label for="senha" class="text-sm font-bold text-gray-600 block">Senha</label>
                <input type="password" name="senha" id="senha" class="w-full p-2 border border-gray-300 rounded mt-1"
                    required>
            </div>
            <div>
                <button type="submit"
                    class="w-full py-2 px-4 bg-gray-800 hover:bg-gray-700 text-white font-bold rounded">
                    Cadastrar
                </button>
            </div>
        </form>
        <div class="text-center">
            <a href="login.php" class="text-sm text-gray-600 hover:underline">Já tem uma conta? Fazer Login</a>
        </div>
    </div>
</body>

</html>