<?php
// pages/kanban.php

// 1. Define as colunas do Kanban na ordem desejada
$colunas = [
  'A Fazer' => 'border-blue-500',
  'Em Andamento' => 'border-yellow-500',
  'Concluído' => 'border-green-500'
];
$colunas_cores_header = [
  'A Fazer' => 'bg-blue-200 text-blue-800',
  'Em Andamento' => 'bg-yellow-200 text-yellow-800',
  'Concluído' => 'bg-green-200 text-green-800'
];


// 2. Prepara um array para armazenar os projetos de cada coluna
$projetos_por_coluna = array_fill_keys(array_keys($colunas), []);

// 3. Busca os projetos no banco de dados
$sql = "SELECT p.id as projeto_id, p.status, o.id as orcamento_id, o.valor_total, c.nome as cliente_nome
        FROM projetos p
        JOIN orcamentos o ON p.orcamento_id = o.id
        JOIN clientes c ON o.cliente_id = c.id
        ORDER BY p.id DESC";

$result_projetos = $conn->query($sql);

if ($result_projetos) {
  while ($projeto = $result_projetos->fetch_assoc()) {
    if (array_key_exists($projeto['status'], $projetos_por_coluna)) {
      $projetos_por_coluna[$projeto['status']][] = $projeto;
    }
  }
}
?>

<style>
  /* Adiciona um estilo visual para o card que está sendo arrastado */
  .dragging {
    opacity: 0.5;
    background: #f0f0f0;
    border: 2px dashed #ccc;
  }

  /* Adiciona um destaque sutil na coluna onde o card pode ser solto */
  .drag-over {
    background-color: #e9e9e9;
  }
</style>

<h1 class="text-3xl font-bold mb-6">📌 Painel de Projetos (Kanban)</h1>

<div class="grid grid-cols-1 md:grid-cols-3 gap-6">

  <?php foreach ($colunas as $nome_coluna => $cor_borda): ?>
    <!-- Coluna do Kanban -->
    <div class="bg-gray-100 p-4 rounded-lg h-full kanban-column" data-status="<?php echo $nome_coluna; ?>">
      <h2 class="font-bold mb-4 text-lg <?php echo $colunas_cores_header[$nome_coluna]; ?> p-2 rounded-md text-center">
        <?php echo $nome_coluna; ?> (<?php echo count($projetos_por_coluna[$nome_coluna]); ?>)
      </h2>

      <div class="space-y-4 kanban-cards">
        <?php if (!empty($projetos_por_coluna[$nome_coluna])): ?>
          <?php foreach ($projetos_por_coluna[$nome_coluna] as $projeto): ?>
            <!-- Card do Projeto (agora arrastável) -->
            <div class="p-4 bg-white rounded-lg shadow-md border-l-4 <?php echo $cor_borda; ?> cursor-grab project-card"
              draggable="true" data-id="<?php echo $projeto['projeto_id']; ?>">
              <h3 class="font-semibold text-gray-800">
                Projeto #<?php echo $projeto['orcamento_id']; ?>
              </h3>
              <p class="text-sm text-gray-600 mt-1">
                <?php echo htmlspecialchars($projeto['cliente_nome']); ?>
              </p>
              <p class="text-right font-bold text-gray-700 mt-2">
                R$ <?php echo number_format($projeto['valor_total'], 2, ',', '.'); ?>
              </p>
            </div>
          <?php endforeach; ?>
        <?php else: ?>
          <div class="p-4 text-center text-gray-500">
            Nenhum projeto nesta etapa.
          </div>
        <?php endif; ?>
      </div>
    </div>
  <?php endforeach; ?>

</div>

<script>
  document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.project-card');
    const columns = document.querySelectorAll('.kanban-column');

    cards.forEach(card => {
      card.addEventListener('dragstart', () => {
        card.classList.add('dragging');
      });

      card.addEventListener('dragend', () => {
        card.classList.remove('dragging');
      });
    });

    columns.forEach(column => {
      column.addEventListener('dragover', e => {
        e.preventDefault(); // Necessário para permitir o drop
        column.classList.add('drag-over');
        const draggingCard = document.querySelector('.dragging');
        const cardsContainer = column.querySelector('.kanban-cards');
        cardsContainer.appendChild(draggingCard);
      });

      column.addEventListener('dragleave', () => {
        column.classList.remove('drag-over');
      });

      column.addEventListener('drop', e => {
        e.preventDefault();
        column.classList.remove('drag-over');
        const draggingCard = document.querySelector('.dragging');

        const projetoId = draggingCard.dataset.id;
        const novoStatus = column.dataset.status;

        // Envia a atualização para o backend
        fetch('api_update_status.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json'
          },
          body: JSON.stringify({
            projeto_id: projetoId,
            novo_status: novoStatus
          })
        })
          .then(response => response.json())
          .then(data => {
            if (!data.success) {
              alert('Erro ao atualizar o status do projeto.');
              // Em caso de erro, podemos reverter o card para a coluna original (lógica mais avançada)
            } else {
              // Atualiza a contagem nos cabeçalhos das colunas (opcional, mas bom para UI)
              console.log('Status atualizado com sucesso!');
            }
          })
          .catch(error => {
            console.error('Erro na requisição:', error);
            alert('Erro de comunicação com o servidor.');
          });
      });
    });
  });
</script>