<?php
// pages/clientes.php

// A variável $conn está vindo do index.php

$mensagem = '';

// Lógica para CADASTRAR um novo cliente
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['cadastrar_cliente'])) {

  // Coleta e limpa os dados do formulário para segurança
  $nome = $conn->real_escape_string($_POST['nome']);
  $telefone = $conn->real_escape_string($_POST['telefone']);
  $email = $conn->real_escape_string($_POST['email']);

  // Validação simples para garantir que o nome não está vazio
  if (!empty($nome)) {
    // Prepara a query SQL usando Prepared Statements para evitar injeção de SQL
    $sql = "INSERT INTO clientes (nome, telefone, email) VALUES (?, ?, ?)";

    if ($stmt = $conn->prepare($sql)) {
      // Associa os parâmetros com os tipos de dados ("sss" = string, string, string)
      $stmt->bind_param("sss", $nome, $telefone, $email);

      // Executa a query
      if ($stmt->execute()) {
        // Define uma mensagem de sucesso para ser exibida
        $mensagem = '<div class="p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg" role="alert">Cliente cadastrado com sucesso!</div>';
      } else {
        // Define uma mensagem de erro caso a execução falhe
        $mensagem = '<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">Erro ao cadastrar cliente: ' . $stmt->error . '</div>';
      }
      // Fecha o statement
      $stmt->close();
    } else {
      $mensagem = '<div class="p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg" role="alert">Erro ao preparar a query: ' . $conn->error . '</div>';
    }
  } else {
    $mensagem = '<div class="p-4 mb-4 text-sm text-yellow-700 bg-yellow-100 rounded-lg" role="alert">O campo nome é obrigatório.</div>';
  }
}

// Lógica para LER todos os clientes do banco de dados para exibir na lista
$clientes = [];
$sql_select = "SELECT id, nome, telefone, email FROM clientes ORDER BY nome ASC";
$result = $conn->query($sql_select);

if ($result && $result->num_rows > 0) {
  // Armazena os dados de cada cliente em um array
  while ($row = $result->fetch_assoc()) {
    $clientes[] = $row;
  }
}

?>

<h1 class="text-3xl font-bold mb-6">👥 Clientes</h1>

<?php echo $mensagem; // Exibe a mensagem de sucesso ou erro, se houver ?>

<div class="p-6 bg-white rounded-lg shadow-md">
  <!-- O formulário agora envia os dados para a própria página usando o método POST -->
  <form action="index.php?page=clientes" method="POST" class="space-y-4">
    <div>
      <label for="nome" class="block text-sm font-medium">Nome</label>
      <input type="text" id="nome" name="nome" class="w-full p-2 border rounded" placeholder="Nome do cliente" required>
    </div>
    <div>
      <label for="telefone" class="block text-sm font-medium">Telefone</label>
      <input type="text" id="telefone" name="telefone" class="w-full p-2 border rounded" placeholder="(63) 99999-0000">
    </div>
    <div>
      <label for="email" class="block text-sm font-medium">E-mail</label>
      <input type="email" id="email" name="email" class="w-full p-2 border rounded" placeholder="email@exemplo.com">
    </div>
    <!-- O botão de submit agora tem um nome para ser identificado no PHP -->
    <button type="submit" name="cadastrar_cliente"
      class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Cadastrar Cliente</button>
  </form>
</div>

<div class="mt-6">
  <h2 class="text-xl font-semibold mb-4">📋 Lista de Clientes</h2>
  <div class="bg-white rounded-lg shadow-md overflow-x-auto">
    <table class="w-full border-collapse">
      <thead class="bg-gray-200">
        <tr>
          <th class="p-3 text-left border-b">Nome</th>
          <th class="p-3 text-left border-b">Telefone</th>
          <th class="p-3 text-left border-b">E-mail</th>
          <!-- Futuramente, podemos adicionar uma coluna para Ações (Editar/Excluir) -->
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($clientes)): ?>
          <?php foreach ($clientes as $cliente): ?>
            <!-- Cada linha da tabela é gerada dinamicamente com os dados do banco -->
            <tr class="hover:bg-gray-50">
              <td class="p-3 border-b"><?php echo htmlspecialchars($cliente['nome']); ?></td>
              <td class="p-3 border-b"><?php echo htmlspecialchars($cliente['telefone']); ?></td>
              <td class="p-3 border-b"><?php echo htmlspecialchars($cliente['email']); ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <!-- Mensagem exibida se não houver clientes cadastrados -->
          <tr>
            <td colspan="3" class="p-3 text-center text-gray-500 border-b">Nenhum cliente cadastrado ainda.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>