<?php
// pages/financeiro.php

// Lógica para processar o formulário de nova movimentação
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['nova_movimentacao'])) {
  $descricao = $conn->real_escape_string($_POST['descricao']);
  $valor = (float) str_replace(',', '.', $_POST['valor']); // Converte vírgula para ponto
  $tipo = $conn->real_escape_string($_POST['tipo']);
  $data_movimentacao = $conn->real_escape_string($_POST['data_movimentacao']);
  $status_pagamento = ($tipo == 'entrada') ? 'pago' : 'n/a'; // Entradas manuais são 'pago', saídas não se aplicam

  $sql_insert = "INSERT INTO financeiro_movimentacoes (descricao, valor, tipo, data_movimentacao, status_pagamento) 
                   VALUES ('$descricao', '$valor', '$tipo', '$data_movimentacao', '$status_pagamento')";

  if (!$conn->query($sql_insert)) {
    echo "<div class='p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg' role='alert'>Erro ao salvar movimentação: " . $conn->error . "</div>";
  } else {
    echo "<div class='p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg' role='alert'>Movimentação registrada com sucesso!</div>";
  }
}

// Lógica para marcar uma fatura como paga
if (isset($_GET['action']) && $_GET['action'] == 'marcar_pago' && isset($_GET['id'])) {
  $id_movimentacao = (int) $_GET['id'];
  $sql_update = "UPDATE financeiro_movimentacoes SET status_pagamento = 'pago' WHERE id = $id_movimentacao AND tipo = 'entrada'";

  if ($conn->query($sql_update)) {
    echo "<div class='p-4 mb-4 text-sm text-green-700 bg-green-100 rounded-lg' role='alert'>Fatura marcada como paga!</div>";
  } else {
    echo "<div class='p-4 mb-4 text-sm text-red-700 bg-red-100 rounded-lg' role='alert'>Erro ao atualizar fatura: " . $conn->error . "</div>";
  }
}


// 1. Calcular totais
$total_entradas = 0;
$result_entradas = $conn->query("SELECT SUM(valor) AS total FROM financeiro_movimentacoes WHERE tipo = 'entrada' AND status_pagamento = 'pago'");
if ($result_entradas) {
  $total_entradas = (float) $result_entradas->fetch_assoc()['total'];
}

$total_saidas = 0;
$result_saidas = $conn->query("SELECT SUM(valor) AS total FROM financeiro_movimentacoes WHERE tipo = 'saida'");
if ($result_saidas) {
  $total_saidas = (float) $result_saidas->fetch_assoc()['total'];
}

$saldo = $total_entradas - $total_saidas;

// 2. Buscar todas as movimentações
$movimentacoes = [];
$sql_movimentacoes = "SELECT * FROM financeiro_movimentacoes ORDER BY data_movimentacao DESC";
$result = $conn->query($sql_movimentacoes);
if ($result) {
  while ($row = $result->fetch_assoc()) {
    $movimentacoes[] = $row;
  }
}

?>

<h1 class="text-3xl font-bold mb-6">💰 Financeiro</h1>

<!-- Cards de Resumo Financeiro -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
  <div class="p-6 bg-white rounded-lg shadow-md">
    <h2 class="text-lg font-semibold text-green-600">Entradas (Pagas)</h2>
    <p class="text-3xl font-bold mt-2">R$ <?php echo number_format($total_entradas, 2, ',', '.'); ?></p>
  </div>
  <div class="p-6 bg-white rounded-lg shadow-md">
    <h2 class="text-lg font-semibold text-red-600">Saídas</h2>
    <p class="text-3xl font-bold mt-2">R$ <?php echo number_format($total_saidas, 2, ',', '.'); ?></p>
  </div>
  <div class="p-6 bg-white rounded-lg shadow-md">
    <h2 class="text-lg font-semibold text-blue-600">Saldo Atual</h2>
    <p class="text-3xl font-bold mt-2 <?php echo ($saldo >= 0) ? 'text-blue-600' : 'text-red-600'; ?>">
      R$ <?php echo number_format($saldo, 2, ',', '.'); ?>
    </p>
  </div>
</div>

<!-- Seção para adicionar nova movimentação -->
<div class="p-6 bg-white rounded-lg shadow-md mb-8">
  <h2 class="text-xl font-semibold mb-4">Registrar Nova Movimentação</h2>
  <form method="POST" action="index.php?page=financeiro" class="grid grid-cols-1 md:grid-cols-4 gap-4 items-end">
    <input type="hidden" name="nova_movimentacao" value="1">
    <div class="md:col-span-2">
      <label for="descricao" class="block text-sm font-medium">Descrição</label>
      <input type="text" id="descricao" name="descricao" class="w-full p-2 border rounded mt-1" required>
    </div>
    <div>
      <label for="valor" class="block text-sm font-medium">Valor (R$)</label>
      <input type="text" id="valor" name="valor" class="w-full p-2 border rounded mt-1" placeholder="0,00" required>
    </div>
    <div>
      <label for="tipo" class="block text-sm font-medium">Tipo</label>
      <select id="tipo" name="tipo" class="w-full p-2 border rounded mt-1" required>
        <option value="saida">Saída (Despesa)</option>
        <option value="entrada">Entrada (Receita Manual)</option>
      </select>
    </div>
    <div>
      <label for="data_movimentacao" class="block text-sm font-medium">Data</label>
      <input type="date" id="data_movimentacao" name="data_movimentacao" value="<?php echo date('Y-m-d'); ?>"
        class="w-full p-2 border rounded mt-1" required>
    </div>
    <div class="md:col-start-4">
      <button type="submit"
        class="w-full px-4 py-2 bg-indigo-600 text-white rounded hover:bg-indigo-700 font-semibold">Adicionar</button>
    </div>
  </form>
</div>


<!-- Tabela de Últimas Movimentações -->
<div class="bg-white rounded-lg shadow-md">
  <h2 class="text-xl font-semibold p-6">Histórico de Movimentações</h2>
  <div class="overflow-x-auto">
    <table class="w-full text-sm text-left">
      <thead class="bg-gray-100 text-gray-600 uppercase">
        <tr>
          <th class="p-4">Descrição</th>
          <th class="p-4">Valor</th>
          <th class="p-4">Tipo</th>
          <th class="p-4">Status</th>
          <th class="p-4">Data</th>
          <th class="p-4">Ação</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($movimentacoes)): ?>
          <?php foreach ($movimentacoes as $mov): ?>
            <tr class="border-b hover:bg-gray-50">
              <td class="p-4 font-medium"><?php echo htmlspecialchars($mov['descricao']); ?></td>
              <td class="p-4 font-medium <?php echo ($mov['tipo'] == 'entrada') ? 'text-green-600' : 'text-red-600'; ?>">
                <?php echo ($mov['tipo'] == 'entrada' ? '+' : '-') . ' R$ ' . number_format($mov['valor'], 2, ',', '.'); ?>
              </td>
              <td class="p-4">
                <span
                  class="px-2 py-1 text-xs font-semibold rounded-full <?php echo ($mov['tipo'] == 'entrada') ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                  <?php echo ucfirst($mov['tipo']); ?>
                </span>
              </td>
              <td class="p-4">
                <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                    <?php
                                    switch ($mov['status_pagamento']) {
                                      case 'pago':
                                        echo 'bg-blue-100 text-blue-800';
                                        break;
                                      case 'pendente':
                                        echo 'bg-yellow-100 text-yellow-800';
                                        break;
                                      default:
                                        echo 'bg-gray-100 text-gray-800';
                                        break;
                                    }
                                    ?>">
                  <?php echo ucfirst(str_replace('n/a', 'N/A', $mov['status_pagamento'])); ?>
                </span>
              </td>
              <td class="p-4 text-gray-600"><?php echo date('d/m/Y', strtotime($mov['data_movimentacao'])); ?></td>
              <td class="p-4">
                <?php if ($mov['tipo'] == 'entrada' && $mov['status_pagamento'] == 'pendente'): ?>
                  <a href="index.php?page=financeiro&action=marcar_pago&id=<?php echo $mov['id']; ?>"
                    class="px-3 py-1 bg-green-500 text-white text-xs font-bold rounded hover:bg-green-600">
                    Marcar como Pago
                  </a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="6" class="p-4 text-center text-gray-500">Nenhuma movimentação registrada ainda.</td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>