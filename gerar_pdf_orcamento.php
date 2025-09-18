<?php
// gerar_pdf_orcamento.php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/lib/fpdf.php';

// Validar se o ID do orçamento foi passado
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die('ID do orçamento inválido.');
}
$id_orcamento = (int) $_GET['id'];

// 1. Buscar dados do orçamento e do cliente
$sql_orcamento = "SELECT o.*, c.nome as cliente_nome, c.telefone as cliente_telefone, c.email as cliente_email
                  FROM orcamentos o
                  JOIN clientes c ON o.cliente_id = c.id
                  WHERE o.id = $id_orcamento";
$result_orcamento = $conn->query($sql_orcamento);
if (!$result_orcamento || $result_orcamento->num_rows === 0) {
    die('Orçamento não encontrado.');
}
$orcamento = $result_orcamento->fetch_assoc();

// 2. Buscar itens do orçamento
$sql_itens = "SELECT oi.*, ps.nome as produto_nome
              FROM orcamento_itens oi
              JOIN produtos_servicos ps ON oi.produto_servico_id = ps.id
              WHERE oi.orcamento_id = $id_orcamento";
$result_itens = $conn->query($sql_itens);
$itens = [];
if ($result_itens) {
    while ($row = $result_itens->fetch_assoc()) {
        $itens[] = $row;
    }
}

// 3. Iniciar a criação do PDF
class PDF extends FPDF
{
    // Cabeçalho personalizado
    function Header()
    {
        // Placeholder para Logo
        // $this->Image('path/to/logo.png',10,6,30);
        $this->SetFont('Helvetica', 'B', 20);
        $this->Cell(80); // Mover para a direita
        $this->Cell(30, 10, 'JR Instalacoes', 0, 0, 'C');
        $this->Ln(5);
        $this->SetFont('Helvetica', '', 12);
        $this->Cell(80);
        $this->Cell(30, 10, 'Proposta de Orcamento', 0, 0, 'C');
        $this->Ln(20);
    }

    // Rodapé personalizado
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Helvetica', 'I', 8);
        $this->Cell(0, 10, 'Pagina ' . $this->PageNo() . '/{nb}', 0, 0, 'C');
    }
}

$pdf = new PDF();
$pdf->AliasNbPages();
$pdf->AddPage();
$pdf->SetFont('Helvetica', '', 12);

// Dados do Cliente
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->Cell(0, 10, 'Dados do Cliente', 0, 1);
$pdf->SetFont('Helvetica', '', 12);
$pdf->Cell(0, 7, 'Nome: ' . utf8_decode($orcamento['cliente_nome']), 0, 1);
$pdf->Cell(0, 7, 'Telefone: ' . utf8_decode($orcamento['cliente_telefone']), 0, 1);
$pdf->Cell(0, 7, 'E-mail: ' . utf8_decode($orcamento['cliente_email']), 0, 1);
$pdf->Ln(10);

// Detalhes do Orçamento
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->Cell(0, 10, 'Detalhes do Orcamento No. ' . $orcamento['id'], 0, 1);
$pdf->SetFont('Helvetica', '', 12);
$pdf->Cell(0, 7, 'Data de Emissao: ' . date('d/m/Y', strtotime($orcamento['data_orcamento'])), 0, 1);
$pdf->Cell(0, 7, 'Validade da Proposta: 15 dias', 0, 1);
$pdf->Ln(10);

// Tabela de Itens
$pdf->SetFillColor(230, 230, 230);
$pdf->SetFont('Helvetica', 'B', 12);
$pdf->Cell(100, 10, 'Descricao', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Qtde.', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Preco Un.', 1, 0, 'C', true);
$pdf->Cell(30, 10, 'Subtotal', 1, 1, 'C', true);

$pdf->SetFont('Helvetica', '', 12);
foreach ($itens as $item) {
    $pdf->Cell(100, 10, utf8_decode($item['produto_nome']), 1, 0);
    $pdf->Cell(30, 10, $item['quantidade'], 1, 0, 'C');
    $pdf->Cell(30, 10, 'R$ ' . number_format($item['preco_unitario'], 2, ',', '.'), 1, 0, 'R');
    $pdf->Cell(30, 10, 'R$ ' . number_format($item['subtotal'], 2, ',', '.'), 1, 1, 'R');
}

// Valor Total
$pdf->SetFont('Helvetica', 'B', 14);
$pdf->Cell(160, 15, 'Valor Total do Orcamento:', 0, 0, 'R');
$pdf->SetFont('Helvetica', 'B', 16);
$pdf->Cell(30, 15, 'R$ ' . number_format($orcamento['valor_total'], 2, ',', '.'), 0, 1, 'R');

$pdf->Output('D', 'Orcamento_JR_' . $id_orcamento . '.pdf');

$conn->close();

