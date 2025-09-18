<?php
// login.php (VERSÃO DE DEPURAÇÃO)
session_start();

// Se o usuário já estiver logado, redireciona para o dashboard
if (isset($_SESSION['usuario_id'])) {
    header("Location: index.php");
    exit();
}

require_once __DIR__ . '/config.php';
echo "<strong>--- INÍCIO DA DEPURAÇÃO ---</strong><br>";

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    echo "DEBUG: Formulário recebido via POST.<br>";

    if (empty($_POST['email']) || empty($_POST['senha'])) {
        $error_message = "Por favor, preencha todos os campos.";
        echo "DEBUG: Erro - Campos vazios.<br>";
    } else {
        $email = $conn->real_escape_string($_POST['email']);
        $senha = $_POST['senha'];
        echo "DEBUG: Email recebido do formulário: " . htmlspecialchars($email) . "<br>";
        echo "DEBUG: Senha recebida (não mostrar em produção): " . htmlspecialchars($senha) . "<br>";

        $sql = "SELECT * FROM usuarios WHERE email = '$email'";
        echo "DEBUG: Executando a consulta SQL: " . htmlspecialchars($sql) . "<br>";
        $result = $conn->query($sql);

        if (!$result) {
            echo "DEBUG: ERRO NA CONSULTA SQL: " . $conn->error . "<br>";
        } elseif ($result->num_rows > 0) {
            echo "DEBUG: SUCESSO - Usuário encontrado no banco de dados.<br>";
            $usuario = $result->fetch_assoc();

            $hash_do_banco = $usuario['senha'];
            echo "DEBUG: Hash da senha armazenada no banco: " . htmlspecialchars($hash_do_banco) . "<br>";

            echo "DEBUG: Verificando a senha com password_verify()...<br>";
            if (password_verify($senha, $hash_do_banco)) {
                echo "<strong>DEBUG: SUCESSO - A senha corresponde! Redirecionando...</strong><br>";

                session_regenerate_id(true);
                $_SESSION['usuario_id'] = $usuario['id'];
                $_SESSION['usuario_nome'] = $usuario['nome'];

                header("Location: index.php?page=dashboard");
                exit();
            } else {
                echo "<strong>DEBUG: FALHA - A senha NÃO corresponde!</strong><br>";
            }
        } else {
            echo "<strong>DEBUG: FALHA - Nenhum usuário encontrado com este email.</strong><br>";
        }
        $error_message = "E-mail ou senha inválidos.";
    }
}
echo "<strong>--- FIM DA DEPURAÇÃO ---</strong><br><br>";
?>
<!DOCTYPE html>
<html lang="pt-BR">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - JR Instalações</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>

<body class="bg-gray-900 flex items-center justify-center h-screen">
    <div class="w-full max-w-md p-8 space-y-6 bg-white rounded-lg shadow-md">
        <div class="text-center">
            <h1 class="text-3xl font-bold text-gray-900">JR Instalações</h1>
            <p class="text-gray-600">Acesso ao Sistema de Gestão</p>
        </div>

        <?php if (!empty($error_message)): ?>
            <div class="p-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">
                <?php echo htmlspecialchars($error_message); ?>
            </div>
        <?php endif; ?>

        <form class="space-y-6" method="POST" action="login.php" novalidate>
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
                    Entrar
                </button>
            </div>
        </form>
    </div>
</body>

</html>