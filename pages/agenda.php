<?php
// pages/agenda.php

// Buscar projetos em andamento para o formulário de agendamento
$projetos_ativos = [];
$sql_projetos = "SELECT p.id, o.id as orcamento_id, c.nome as cliente_nome
                 FROM projetos p
                 JOIN orcamentos o ON p.orcamento_id = o.id
                 JOIN clientes c ON o.cliente_id = c.id
                 WHERE p.status IN ('A Fazer', 'Em Andamento')
                 ORDER BY c.nome ASC";
$result_projetos = $conn->query($sql_projetos);
if ($result_projetos) {
  while ($row = $result_projetos->fetch_assoc()) {
    $projetos_ativos[] = $row;
  }
}
?>

<!-- Importação da biblioteca FullCalendar -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.14/index.global.min.js"></script>

<h1 class="text-3xl font-bold mb-2">📅 Agenda</h1>
<p class="text-gray-600 mb-6">Clique em uma data para agendar uma instalação ou visita.</p>


<!-- Container do Calendário -->
<div class="p-6 bg-white rounded-lg shadow-md">
    <div id="calendar"></div>
</div>

<!-- Modal para Adicionar Evento -->
<div id="eventModal" class="fixed inset-0 bg-black bg-opacity-50 hidden items-center justify-center z-50">
    <div class="bg-white rounded-lg shadow-xl p-6 w-full max-w-lg">
        <h2 class="text-2xl font-bold mb-4" id="modalTitle">Agendar Compromisso</h2>
        <form id="eventForm" class="space-y-4">
            <input type="hidden" id="eventId">
            <div>
                <label for="eventProject" class="block text-sm font-medium">Projeto</label>
                <select id="eventProject" class="w-full p-2 border rounded" required>
                    <option value="">Selecione um projeto</option>
                    <?php foreach ($projetos_ativos as $projeto): ?>
                          <option value="<?php echo $projeto['id']; ?>">
                              #<?php echo $projeto['orcamento_id']; ?> - <?php echo htmlspecialchars($projeto['cliente_nome']); ?>
                          </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div>
                <label for="eventTitle" class="block text-sm font-medium">Título do Compromisso</label>
                <input type="text" id="eventTitle" class="w-full p-2 border rounded" placeholder="Ex: Instalação da fachada" required>
            </div>
            <div>
                <label for="eventStart" class="block text-sm font-medium">Data de Início</label>
                <input type="datetime-local" id="eventStart" class="w-full p-2 border rounded" required>
            </div>
            <div>
                <label for="eventEnd" class="block text-sm font-medium">Data de Fim (opcional)</label>
                <input type="datetime-local" id="eventEnd" class="w-full p-2 border rounded">
            </div>
            <div class="flex justify-end space-x-3 pt-4">
                <button type="button" id="closeModal" class="px-4 py-2 bg-gray-200 rounded hover:bg-gray-300">Cancelar</button>
                <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Salvar</button>
            </div>
        </form>
    </div>
</div>


<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    const modal = document.getElementById('eventModal');
    const eventForm = document.getElementById('eventForm');
    const closeModalBtn = document.getElementById('closeModal');
    
    // Inicialização do FullCalendar
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth', // Visão inicial de mês
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        locale: 'pt-br', // Define o idioma para português
        buttonText: {
            today: 'Hoje',
            month: 'Mês',
            week: 'Semana',
            list: 'Lista'
        },
        events: 'api_agenda.php', // URL para buscar os eventos
        editable: false, // Por simplicidade, não permitiremos arrastar eventos ainda
        selectable: true, // Permite clicar e selecionar datas
        
        // Ação ao clicar em uma data
        dateClick: function(info) {
            eventForm.reset();
            document.getElementById('eventStart').value = info.dateStr + 'T10:00'; // Define um horário padrão
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        },

        // Ação ao clicar em um evento existente
        eventClick: function(info) {
            alert(`Evento: ${info.event.title}\nCliente: ${info.event.extendedProps.clienteNome}`);
        }
    });

    calendar.render();

    // Lógica do Modal
    closeModalBtn.addEventListener('click', () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    });

    eventForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const newEvent = {
            projeto_id: document.getElementById('eventProject').value,
            titulo: document.getElementById('eventTitle').value,
            data_inicio: document.getElementById('eventStart').value,
            data_fim: document.getElementById('eventEnd').value,
        };

        // Envia o novo evento para a API
        fetch('api_agenda.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(newEvent)
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                calendar.refetchEvents(); // Recarrega os eventos do calendário
                modal.classList.add('hidden');
                modal.classList.remove('flex');
            } else {
                alert('Erro ao salvar o evento: ' + data.error);
            }
        })
        .catch(error => console.error('Error:', error));
    });
});
</script>
