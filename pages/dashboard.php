<?php
// pages/dashboard.php

// 1. Contar total de clientes
$total_clientes = 0;
$result_clientes = $conn->query("SELECT COUNT(id) AS total FROM clientes");
if ($result_clientes) {
  $total_clientes = $result_clientes->fetch_assoc()['total'];
}

// 2. Contar orçamentos em aberto (status 'Enviado')
$total_orcamentos_abertos = 0;
$result_orcamentos = $conn->query("SELECT COUNT(id) AS total FROM orcamentos WHERE status = 'Enviado'");
if ($result_orcamentos) {
  $total_orcamentos_abertos = $result_orcamentos->fetch_assoc()['total'];
}

// 3. Contar projetos em andamento ('A Fazer' ou 'Em Andamento')
$total_projetos_andamento = 0;
$result_projetos = $conn->query("SELECT COUNT(id) AS total FROM projetos WHERE status IN ('A Fazer', 'Em Andamento')");
if ($result_projetos) {
  $total_projetos_andamento = $result_projetos->fetch_assoc()['total'];
}

// 4. Buscar os últimos 5 projetos para a lista de atividades recentes
$projetos_recentes = [];
$sql_recentes = "SELECT p.id as projeto_id, p.status, o.id as orcamento_id, c.nome as cliente_nome
                 FROM projetos p
                 JOIN orcamentos o ON p.orcamento_id = o.id
                 JOIN clientes c ON o.cliente_id = c.id
                 ORDER BY p.id DESC LIMIT 5";
$result_recentes_projetos = $conn->query($sql_recentes);
if ($result_recentes_projetos) {
  while ($row = $result_recentes_projetos->fetch_assoc()) {
    $projetos_recentes[] = $row;
  }
}

?>

<h1 class="text-3xl font-bold mb-6">📊 Dashboard</h1>

<!-- Cards de Resumo -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-6">
  <div class="p-6 bg-white rounded-lg shadow-md">
    <h2 class="text-lg font-semibold text-gray-600">Clientes Ativos</h2>
    <p class="text-3xl font-bold text-blue-600 mt-2"><?php echo $total_clientes; ?></p>
  </div>
  <div class="p-6 bg-white rounded-lg shadow-md">
    <h2 class="text-lg font-semibold text-gray-600">Orçamentos em Aberto</h2>
    <p class="text-3xl font-bold text-green-600 mt-2"><?php echo $total_orcamentos_abertos; ?></p>
  </div>
  <div class="p-6 bg-white rounded-lg shadow-md">
    <h2 class="text-lg font-semibold text-gray-600">Projetos em Andamento</h2>
    <p class="text-3xl font-bold text-orange-600 mt-2"><?php echo $total_projetos_andamento; ?></p>
  </div>
</div>

<!-- Seção de Acessos Rápidos e Atividades Recentes -->
<div class="mt-8 grid grid-cols-1 lg:grid-cols-3 gap-6">

    <!-- Acessos Rápidos -->
    <div class="lg:col-span-1 bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-xl font-semibold mb-4">Acessos Rápidos</h2>
        <div class="space-y-3">
            <a href="index.php?page=orcamentos" class="block w-full text-center px-4 py-3 bg-green-500 text-white font-bold rounded hover:bg-green-600 transition-colors">
                Criar Novo Orçamento
            </a>
            <a href="index.php?page=clientes" class="block w-full text-center px-4 py-3 bg-blue-500 text-white font-bold rounded hover:bg-blue-600 transition-colors">
                Cadastrar Cliente
            </a>
             <a href="index.php?page=kanban" class="block w-full text-center px-4 py-3 bg-gray-700 text-white font-bold rounded hover:bg-gray-800 transition-colors">
                Ver Painel de Projetos
            </a>
        </div>
    </div>
    
    <!-- Atividades Recentes -->
    <div class="lg:col-span-2 bg-white p-6 rounded-lg shadow-md">
        <h2 class="text-xl font-semibold mb-4">Últimos Projetos Criados</h2>
        <div class="overflow-x-auto">
            <table class="w-full">
                <tbody>
                    <?php if (!empty($projetos_recentes)): ?>
                          <?php foreach ($projetos_recentes as $projeto): ?>
                                <tr class="border-b last:border-b-0">
                                    <td class="py-3 pr-3">
                                        <p class="font-semibold">Projeto #<?php echo $projeto['orcamento_id']; ?></p>
                                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($projeto['cliente_nome']); ?></p>
                                    </td>
                                    <td class="py-3 pl-3 text-right">
                                        <span class="px-2 py-1 text-xs font-semibold rounded-full 
                                        <?php
                                        switch ($projeto['status']) {
                                          case 'A Fazer':
                                            echo 'bg-blue-100 text-blue-800';
                                            break;
                                          case 'Em Andamento':
                                            echo 'bg-yellow-100 text-yellow-800';
                                            break;
                                          case 'Concluído':
                                            echo 'bg-green-100 text-green-800';
                                            break;
                                        }
                                        ?>">
                                            <?php echo htmlspecialchars($projeto['status']); ?>
                                        </span>
                                    </td>
                                </tr>
                          <?php endforeach; ?>
                    <?php else: ?>
                          <tr>
                              <td class="py-3 text-center text-gray-500">Nenhum projeto criado ainda.</td>
                          </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
