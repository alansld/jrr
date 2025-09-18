<?php
// pages/orcamentos.php

// Lógica para processar o formulário de novo orçamento
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['novo_orcamento'])) {
  $cliente_id = (int) $_POST['cliente_id'];
  $valor_total = 0;

  // Calcula o valor total a partir dos itens
  if (isset($_POST['produtos'])) {
    foreach ($_POST['produtos'] as $produto) {
      $preco_corrigido = (float) str_replace(',', '.', $produto['preco']);
      $subtotal = (float) $produto['quantidade'] * $preco_corrigido;
      $valor_total += $subtotal;
    }
  }

  // Insere o orçamento principal
  $sql_orcamento = "INSERT INTO orcamentos (cliente_id, valor_total, status) VALUES ('$cliente_id', '$valor_total', 'Enviado')";
  if ($conn->query($sql_orcamento)) {
    $id_orcamento = $conn->insert_id;

    // Insere os itens do orçamento
    if (isset($_POST['produtos'])) {
      foreach ($_POST['produtos'] as $produto) {
        $produto_id = (int) $produto['id'];
        $quantidade = (int) $produto['quantidade'];
        $preco_unitario = (float) str_replace(',', '.', $produto['preco']);
        $subtotal = $quantidade * $preco_unitario;

        $sql_item = "INSERT INTO orcamento_itens (orcamento_id, produto_id, quantidade, preco_unitario, subtotal) 
                             VALUES ('$id_orcamento', '$produto_id', '$quantidade', '$preco_unitario', '$subtotal')";
        $conn->query($sql_item);
      }
    }
    echo "<div class='p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg' role='alert'>Orçamento gerado com sucesso!</div>";

  } else {
    echo "<div class='p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg' role='alert'>Erro ao gerar orçamento: " . $conn->error . "</div>";
  }
}

// Lógica para aprovar um orçamento
if (isset($_GET['action']) && $_GET['action'] == 'aprovar' && isset($_GET['id'])) {
  $id_orcamento = (int) $_GET['id'];

  // 1. Atualiza status do orçamento
  $conn->query("UPDATE orcamentos SET status = 'Aprovado' WHERE id = $id_orcamento");

  // 2. Cria o projeto
  $conn->query("INSERT INTO projetos (orcamento_id, status) VALUES ($id_orcamento, 'A Fazer')");

  echo "<div class='p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg' role='alert'>Orçamento aprovado e projeto criado com sucesso!</div>";
}


// Buscar dados para popular os formulários e a lista
$clientes = $conn->query("SELECT id, nome FROM clientes ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
$produtos = $conn->query("SELECT id, nome, preco FROM produtos_servicos ORDER BY nome")->fetch_all(MYSQLI_ASSOC);
// CORREÇÃO: Alterado 'o.data_criacao' para 'o.data_orcamento' para corresponder à coluna do banco de dados.
$orcamentos = $conn->query("SELECT o.id, c.nome as cliente_nome, o.valor_total, o.status, o.data_orcamento 
                            FROM orcamentos o 
                            JOIN clientes c ON o.cliente_id = c.id
                            ORDER BY o.id DESC")->fetch_all(MYSQLI_ASSOC);

?>
<h1 class="text-3xl font-bold mb-6">📝 Orçamentos</h1>

<!-- Formulário para Gerar Orçamento -->
<div class="p-6 bg-white rounded-lg shadow-md mb-8">
    <h2 class="text-xl font-semibold mb-4">Novo Orçamento</h2>
    <form method="POST" action="index.php?page=orcamentos" id="orcamentoForm">
        <input type="hidden" name="novo_orcamento" value="1">
        
        <div class="mb-4">
            <label for="cliente_id" class="block text-sm font-medium">Cliente</label>
            <select id="cliente_id" name="cliente_id" class="w-full p-2 border rounded mt-1" required>
                <option value="">Selecione um cliente</option>
                <?php foreach ($clientes as $cliente): ?>
                      <option value="<?php echo $cliente['id']; ?>"><?php echo htmlspecialchars($cliente['nome']); ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div id="itens-container" class="space-y-4 mb-4">
             <!-- Itens do orçamento serão adicionados aqui via JS -->
        </div>

        <div class="flex justify-between items-center">
            <button type="button" id="addItem" class="px-4 py-2 bg-blue-500 text-white rounded hover:bg-blue-600">Adicionar Item</button>
            <div class="text-right">
                <span class="text-lg font-semibold">Valor Total:</span>
                <span id="valorTotal" class="text-2xl font-bold text-green-600">R$ 0,00</span>
            </div>
        </div>
        
        <div class="mt-6 text-right">
            <button type="submit" class="px-6 py-3 bg-green-600 text-white font-bold rounded hover:bg-green-700">Gerar Orçamento</button>
        </div>
    </form>
</div>


<!-- Lista de Orçamentos Recentes -->
<div class="bg-white rounded-lg shadow-md">
    <h2 class="text-xl font-semibold p-6">Orçamentos Recentes</h2>
    <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
            <thead class="bg-gray-100 text-gray-600 uppercase">
                <tr>
                    <th class="p-4">#ID</th>
                    <th class="p-4">Cliente</th>
                    <th class="p-4">Valor Total</th>
                    <th class="p-4">Status</th>
                    <th class="p-4">Data</th>
                    <th class="p-4">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($orcamentos as $orcamento): ?>
                  <tr class="border-b hover:bg-gray-50">
                      <td class="p-4 font-bold">#<?php echo $orcamento['id']; ?></td>
                      <td class="p-4"><?php echo htmlspecialchars($orcamento['cliente_nome']); ?></td>
                      <td class="p-4">R$ <?php echo number_format($orcamento['valor_total'], 2, ',', '.'); ?></td>
                      <td class="p-4">
                          <span class="px-2 py-1 text-xs font-semibold rounded-full 
                            <?php echo ($orcamento['status'] == 'Aprovado') ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800'; ?>">
                              <?php echo $orcamento['status']; ?>
                          </span>
                      </td>
                      <!-- CORREÇÃO: Alterado '$orcamento['data_criacao']' para '$orcamento['data_orcamento']' -->
                      <td class="p-4 text-gray-600"><?php echo date('d/m/Y', strtotime($orcamento['data_orcamento'])); ?></td>
                      <td class="p-4 space-x-2">
                          <?php if ($orcamento['status'] == 'Enviado'): ?>
                            <a href="index.php?page=orcamentos&action=aprovar&id=<?php echo $orcamento['id']; ?>" class="px-3 py-1 bg-green-500 text-white text-xs font-bold rounded hover:bg-green-600">Aprovar</a>
                          <?php endif; ?>
                          <a href="gerar_pdf_orcamento.php?id=<?php echo $orcamento['id']; ?>" target="_blank" class="px-3 py-1 bg-gray-600 text-white text-xs font-bold rounded hover:bg-gray-700">Gerar PDF</a>
                      </td>
                  </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const produtos = <?php echo json_encode($produtos); ?>;
    const container = document.getElementById('itens-container');
    const addItemBtn = document.getElementById('addItem');
    let itemIndex = 0;

    addItemBtn.addEventListener('click', () => {
        const itemDiv = document.createElement('div');
        itemDiv.className = 'flex items-end space-x-2 border p-3 rounded';
        itemDiv.innerHTML = `
            <div class="flex-grow">
                <label class="block text-sm font-medium">Produto/Serviço</label>
                <select name="produtos[${itemIndex}][id]" class="w-full p-2 border rounded mt-1 produto-select" required>
                    <option value="">Selecione</option>
                    ${produtos.map(p => `<option value="${p.id}" data-preco="${p.preco}">${p.nome}</option>`).join('')}
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium">Qtde.</label>
                <input type="number" name="produtos[${itemIndex}][quantidade]" class="w-24 p-2 border rounded mt-1 item-input" value="1" min="1" required>
            </div>
            <div>
                <label class="block text-sm font-medium">Preço Un.</label>
                <input type="text" name="produtos[${itemIndex}][preco]" class="w-32 p-2 border rounded mt-1 item-input" placeholder="0,00" required>
            </div>
            <button type="button" class="removeItem px-3 py-2 bg-red-500 text-white rounded hover:bg-red-600 h-10">-</button>
        `;
        container.appendChild(itemDiv);
        itemIndex++;
    });

    container.addEventListener('change', function(e) {
        if (e.target.classList.contains('produto-select')) {
            const selectedOption = e.target.options[e.target.selectedIndex];
            const preco = selectedOption.getAttribute('data-preco');
            const precoInput = e.target.closest('.flex').querySelector('input[name*="[preco]"]');
            precoInput.value = parseFloat(preco).toFixed(2).replace('.', ',');
            updateTotal();
        }
    });

    container.addEventListener('input', function(e) {
        if (e.target.classList.contains('item-input')) {
            updateTotal();
        }
    });

    container.addEventListener('click', function(e) {
        if (e.target.classList.contains('removeItem')) {
            e.target.closest('.flex').remove();
            updateTotal();
        }
    });

    function updateTotal() {
        let total = 0;
        document.querySelectorAll('#itens-container .flex').forEach(item => {
            const quantidade = parseFloat(item.querySelector('input[name*="[quantidade]"]').value) || 0;
            const preco = parseFloat(item.querySelector('input[name*="[preco]"]').value.replace(',', '.')) || 0;
            total += quantidade * preco;
        });
        document.getElementById('valorTotal').innerText = 'R$ ' + total.toFixed(2).replace('.', ',');
    }
});
</script>

