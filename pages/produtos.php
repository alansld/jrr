<?php
// pages/produtos.php

// Variáveis para mensagens e dados do formulário
$message = '';
$message_type = '';
$edit_mode = false;
$produto_id = null;
$nome = '';
$descricao = '';
$preco = '';
$unidade = 'm2'; // Valor padrão

// Lógica para processar o formulário (Criação ou Edição)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $produto_id = $_POST['produto_id'] ?? null;
    $nome = trim($_POST['nome']);
    $descricao = trim($_POST['descricao']);
    $preco = str_replace(',', '.', trim($_POST['preco'])); // Converte vírgula para ponto
    $unidade = trim($_POST['unidade']);

    if (empty($nome) || empty($preco) || empty($unidade)) {
        $message = 'Nome, Preço e Unidade de Medida são obrigatórios.';
        $message_type = 'error';
    } else {
        if ($produto_id) { // Lógica de EDIÇÃO (UPDATE)
            $stmt = $conn->prepare("UPDATE produtos_servicos SET nome = ?, descricao = ?, preco = ?, unidade_medida = ? WHERE id = ?");
            $stmt->bind_param("ssdsi", $nome, $descricao, $preco, $unidade, $produto_id);
            $action = 'atualizado';
        } else { // Lógica de CRIAÇÃO (INSERT)
            $stmt = $conn->prepare("INSERT INTO produtos_servicos (nome, descricao, preco, unidade_medida) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssds", $nome, $descricao, $preco, $unidade);
            $action = 'cadastrado';
        }

        if ($stmt->execute()) {
            $message = "Produto/Serviço {$action} com sucesso!";
            $message_type = 'success';
        } else {
            $message = "Erro ao processar o produto/serviço: " . $conn->error;
            $message_type = 'error';
        }
        $stmt->close();
    }
}

// Lógica para EXCLUSÃO
if (isset($_GET['delete'])) {
    $id_para_deletar = intval($_GET['delete']);
    $stmt = $conn->prepare("DELETE FROM produtos_servicos WHERE id = ?");
    $stmt->bind_param("i", $id_para_deletar);
    if ($stmt->execute()) {
        $message = "Produto/Serviço excluído com sucesso!";
        $message_type = 'success';
    } else {
        $message = "Erro ao excluir: " . $conn->error;
        $message_type = 'error';
    }
    $stmt->close();
}

// Lógica para carregar dados para EDIÇÃO
if (isset($_GET['edit'])) {
    $edit_mode = true;
    $produto_id = intval($_GET['edit']);
    $stmt = $conn->prepare("SELECT * FROM produtos_servicos WHERE id = ?");
    $stmt->bind_param("i", $produto_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows > 0) {
        $produto = $result->fetch_assoc();
        $nome = $produto['nome'];
        $descricao = $produto['descricao'];
        $preco = $produto['preco'];
        $unidade = $produto['unidade_medida'];
    }
    $stmt->close();
}

// Busca todos os produtos para listar
$result_produtos = $conn->query("SELECT * FROM produtos_servicos ORDER BY nome ASC");
?>

<h1 class="text-3xl font-bold mb-6">📦 Gerenciamento de Produtos e Serviços</h1>

<!-- Seção de Mensagens -->
<?php if (!empty($message)): ?>
    <div
        class="p-4 mb-4 text-sm rounded-lg <?php echo $message_type === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; ?>">
        <?php echo htmlspecialchars($message); ?>
    </div>
<?php endif; ?>

<!-- Formulário de Cadastro e Edição -->
<div class="p-6 bg-white rounded-lg shadow-md mb-6">
    <h2 class="text-xl font-semibold mb-4">
        <?php echo $edit_mode ? '✏️ Editando Produto/Serviço' : '➕ Adicionar Novo Produto/Serviço'; ?></h2>
    <form action="index.php?page=produtos" method="POST" class="space-y-4">
        <?php if ($edit_mode): ?>
            <input type="hidden" name="produto_id" value="<?php echo $produto_id; ?>">
        <?php endif; ?>

        <div>
            <label class="block text-sm font-medium">Nome</label>
            <input type="text" name="nome" value="<?php echo htmlspecialchars($nome); ?>"
                class="w-full p-2 border rounded" placeholder="Ex: Lona Fosca 440g" required>
        </div>
        <div>
            <label class="block text-sm font-medium">Descrição (Opcional)</label>
            <textarea name="descricao" class="w-full p-2 border rounded" rows="2"
                placeholder="Ex: Ideal para fachadas e banners"><?php echo htmlspecialchars($descricao); ?></textarea>
        </div>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium">Preço (R$)</label>
                <input type="text" name="preco"
                    value="<?php echo htmlspecialchars(number_format($preco, 2, ',', '.')); ?>"
                    class="w-full p-2 border rounded" placeholder="Ex: 55,00" required>
            </div>
            <div>
                <label class="block text-sm font-medium">Unidade de Medida</label>
                <select name="unidade" class="w-full p-2 border rounded" required>
                    <option value="m2" <?php echo $unidade === 'm2' ? 'selected' : ''; ?>>Metro Quadrado (m²)</option>
                    <option value="un" <?php echo $unidade === 'un' ? 'selected' : ''; ?>>Unidade (un)</option>
                    <option value="hr" <?php echo $unidade === 'hr' ? 'selected' : ''; ?>>Hora (hr)</option>
                    <option value="dia" <?php echo $unidade === 'dia' ? 'selected' : ''; ?>>Diária (dia)</option>
                </select>
            </div>
        </div>
        <div class="flex items-center space-x-4">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                <?php echo $edit_mode ? 'Salvar Alterações' : 'Cadastrar Produto'; ?>
            </button>
            <?php if ($edit_mode): ?>
                <a href="index.php?page=produtos"
                    class="px-4 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400">Cancelar Edição</a>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Tabela de Produtos Cadastrados -->
<div class="bg-white rounded-lg shadow-md">
    <h2 class="text-xl font-semibold p-6 border-b">📋 Catálogo Atual</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-50">
                <tr>
                    <th class="p-4">Nome</th>
                    <th class="p-4">Preço</th>
                    <th class="p-4">Unidade</th>
                    <th class="p-4">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($result_produtos->num_rows > 0): ?>
                    <?php while ($row = $result_produtos->fetch_assoc()): ?>
                        <tr class="border-b hover:bg-gray-50">
                            <td class="p-4 font-medium"><?php echo htmlspecialchars($row['nome']); ?></td>
                            <td class="p-4">R$ <?php echo number_format($row['preco'], 2, ',', '.'); ?></td>
                            <td class="p-4 uppercase"><?php echo htmlspecialchars($row['unidade_medida']); ?></td>
                            <td class="p-4 flex space-x-2">
                                <a href="index.php?page=produtos&edit=<?php echo $row['id']; ?>"
                                    class="text-blue-600 hover:underline">Editar</a>
                                <a href="index.php?page=produtos&delete=<?php echo $row['id']; ?>"
                                    class="text-red-600 hover:underline"
                                    onclick="return confirm('Tem certeza que deseja excluir este item?');">Excluir</a>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="4" class="p-4 text-center text-gray-500">Nenhum produto ou serviço cadastrado.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>