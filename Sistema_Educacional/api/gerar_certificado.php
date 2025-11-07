<?php
/*
 * Script de Geração Automática de Certificados
 * 
 * Este script deve ser chamado quando:
 * 1. Aluno completa todas as aulas (modo principal)
 * 2. Aluno aprova em todos os questionários
 * 3. Aluno aprova no exame final
 * 
 * Para usar FPDF: https://www.fpdf.org/
 * Download: http://www.fpdf.org/en/download.php
 * Extrair para: /classes/fpdf/
 */

require_once '../config.php';

// Verificar se FPDF está instalado
if (!file_exists(__DIR__ . '/../classes/fpdf/fpdf.php')) {
    die('FPDF não instalado. Baixe em: http://www.fpdf.org/en/download.php e extraia em /classes/fpdf/');
}

require_once __DIR__ . '/../classes/fpdf/fpdf.php';

/**
 * Função para verificar se aluno está apto a receber certificado
 */
function verificarElegibilidade($alunoId, $cadeiraId, $db) {
    // Buscar matrícula
    $stmt = $db->prepare("
        SELECT m.*, c.modo, c.nota_minima_aprovacao
        FROM matriculas m
        INNER JOIN cadeiras c ON m.cadeira_id = c.id
        WHERE m.aluno_id = ? AND m.cadeira_id = ?
    ");
    $stmt->execute([$alunoId, $cadeiraId]);
    $matricula = $stmt->fetch();
    
    if (!$matricula || $matricula['modo'] !== 'principal') {
        return false;
    }
    
    // Verificar se já tem certificado
    $stmt = $db->prepare("SELECT id FROM certificados WHERE aluno_id = ? AND cadeira_id = ?");
    $stmt->execute([$alunoId, $cadeiraId]);
    if ($stmt->fetch()) {
        return false; // Já tem certificado
    }
    
    // Verificar progresso (100%)
    if ($matricula['progresso'] < 100) {
        return false;
    }
    
    // Verificar exame final
    $stmt = $db->prepare("
        SELECT MAX(nota) as melhor_nota
        FROM tentativas_exame te
        INNER JOIN exames e ON te.exame_id = e.id
        WHERE te.aluno_id = ? AND e.cadeira_id = ? AND te.aprovado = 1
    ");
    $stmt->execute([$alunoId, $cadeiraId]);
    $exame = $stmt->fetch();
    
    if (!$exame || !$exame['melhor_nota']) {
        return false;
    }
    
    // Calcular nota final (média)
    $notaFinal = $exame['melhor_nota'];
    
    // Atualizar matrícula
    $stmt = $db->prepare("
        UPDATE matriculas 
        SET nota_final = ?, status = 'aprovado'
        WHERE id = ?
    ");
    $stmt->execute([$notaFinal, $matricula['id']]);
    
    return [
        'matricula_id' => $matricula['id'],
        'nota_final' => $notaFinal,
        'elegivel' => $notaFinal >= $matricula['nota_minima_aprovacao']
    ];
}

/**
 * Gerar PDF do certificado
 */
function gerarCertificadoPDF($dados) {
    $pdf = new FPDF('L', 'mm', 'A4'); // Landscape
    $pdf->AddPage();
    $pdf->SetAutoPageBreak(false);
    
    // Fundo/Borda
    $pdf->SetFillColor(240, 248, 255);
    $pdf->Rect(10, 10, 277, 190, 'F');
    $pdf->SetDrawColor(30, 144, 255);
    $pdf->SetLineWidth(2);
    $pdf->Rect(15, 15, 267, 180);
    
    // Logo/Cabeçalho
    $pdf->SetFont('Arial', 'B', 32);
    $pdf->SetTextColor(30, 144, 255);
    $pdf->SetXY(15, 30);
    $pdf->Cell(267, 20, 'CERTIFICADO', 0, 1, 'C');
    
    // Subtítulo
    $pdf->SetFont('Arial', 'I', 16);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(267, 10, 'DE CONCLUSAO', 0, 1, 'C');
    
    // Espaço
    $pdf->Ln(15);
    
    // Texto
    $pdf->SetFont('Arial', '', 14);
    $pdf->SetTextColor(50, 50, 50);
    $pdf->Cell(267, 8, 'Certificamos que', 0, 1, 'C');
    
    // Nome do Aluno
    $pdf->SetFont('Arial', 'B', 24);
    $pdf->SetTextColor(30, 144, 255);
    $pdf->Cell(267, 15, utf8_decode($dados['aluno_nome']), 0, 1, 'C');
    
    // Texto continuação
    $pdf->SetFont('Arial', '', 14);
    $pdf->SetTextColor(50, 50, 50);
    $pdf->Cell(267, 8, 'concluiu com aproveitamento a cadeira', 0, 1, 'C');
    
    // Nome da Cadeira
    $pdf->SetFont('Arial', 'B', 18);
    $pdf->SetTextColor(46, 139, 87);
    $pdf->Cell(267, 12, utf8_decode($dados['cadeira_nome']), 0, 1, 'C');
    
    // Informações da Cadeira
    $pdf->SetFont('Arial', '', 12);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(267, 7, 'Codigo: ' . $dados['cadeira_codigo'] . ' | Carga Horaria: ' . $dados['carga_horaria'] . ' horas', 0, 1, 'C');
    
    // Nota Final
    $pdf->SetFont('Arial', 'B', 14);
    $pdf->SetTextColor(30, 144, 255);
    $pdf->Cell(267, 10, 'Nota Final: ' . number_format($dados['nota_final'], 2) . ' valores', 0, 1, 'C');
    
    // Data
    $pdf->Ln(10);
    $pdf->SetFont('Arial', '', 11);
    $pdf->SetTextColor(100, 100, 100);
    $pdf->Cell(267, 6, 'Emitido em ' . date('d/m/Y'), 0, 1, 'C');
    
    // Código de Verificação
    $pdf->Ln(5);
    $pdf->SetFont('Arial', 'I', 9);
    $pdf->Cell(267, 5, 'Codigo de Verificacao: ' . $dados['codigo_certificado'], 0, 1, 'C');
    
    // Assinaturas (simuladas)
    $pdf->Ln(15);
    $pdf->SetFont('Arial', '', 10);
    $pdf->SetX(60);
    $pdf->Cell(80, 5, '____________________________________', 0, 0, 'C');
    $pdf->SetX(157);
    $pdf->Cell(80, 5, '____________________________________', 0, 1, 'C');
    
    $pdf->SetX(60);
    $pdf->Cell(80, 5, 'Coordenacao do Curso', 0, 0, 'C');
    $pdf->SetX(157);
    $pdf->Cell(80, 5, 'Direcao Academica', 0, 1, 'C');
    
    return $pdf;
}

/**
 * Gerar certificado para um aluno
 */
function gerarCertificado($alunoId, $cadeiraId) {
    $db = Database::getInstance()->getConnection();
    
    // Verificar elegibilidade
    $elegibilidade = verificarElegibilidade($alunoId, $cadeiraId, $db);
    
    if (!$elegibilidade || !$elegibilidade['elegivel']) {
        return ['success' => false, 'message' => 'Aluno não elegível para certificado'];
    }
    
    // Buscar dados completos
    $stmt = $db->prepare("
        SELECT u.nome as aluno_nome, c.nome as cadeira_nome, c.codigo as cadeira_codigo,
               c.carga_horaria, m.nota_final
        FROM usuarios u
        INNER JOIN matriculas m ON u.id = m.aluno_id
        INNER JOIN cadeiras c ON m.cadeira_id = c.id
        WHERE u.id = ? AND c.id = ?
    ");
    $stmt->execute([$alunoId, $cadeiraId]);
    $dados = $stmt->fetch();
    
    if (!$dados) {
        return ['success' => false, 'message' => 'Dados não encontrados'];
    }
    
    // Gerar código único
    $codigoCertificado = strtoupper(uniqid('CERT-'));
    $dados['codigo_certificado'] = $codigoCertificado;
    
    // Gerar PDF
    $pdf = gerarCertificadoPDF($dados);
    
    // Salvar PDF
    $filename = 'certificado_' . $alunoId . '_' . $cadeiraId . '_' . time() . '.pdf';
    $path = UPLOAD_PATH . 'certificados/' . $filename;
    $pdf->Output('F', $path);
    
    // Registrar no banco
    try {
        $stmt = $db->prepare("
            INSERT INTO certificados (aluno_id, cadeira_id, matricula_id, codigo_certificado, nota_final, caminho_pdf)
            VALUES (?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $alunoId,
            $cadeiraId,
            $elegibilidade['matricula_id'],
            $codigoCertificado,
            $dados['nota_final'],
            'uploads/certificados/' . $filename
        ]);
        
        return [
            'success' => true,
            'message' => 'Certificado gerado com sucesso',
            'codigo' => $codigoCertificado,
            'path' => 'uploads/certificados/' . $filename
        ];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Erro ao registrar certificado: ' . $e->getMessage()];
    }
}

// Uso via GET (para testes) ou chamada direta
if (isset($_GET['aluno_id']) && isset($_GET['cadeira_id'])) {
    $resultado = gerarCertificado(intval($_GET['aluno_id']), intval($_GET['cadeira_id']));
    
    header('Content-Type: application/json');
    echo json_encode($resultado);
    exit();
}

/*
 * EXEMPLO DE USO:
 * 
 * // Após aluno aprovar no exame final:
 * require_once 'api/gerar_certificado.php';
 * $resultado = gerarCertificado($alunoId, $cadeiraId);
 * if ($resultado['success']) {
 *     echo "Certificado gerado: " . $resultado['codigo'];
 * }
 * 
 * // Ou via URL (para testes):
 * http://localhost/sistema-educacional/api/gerar_certificado.php?aluno_id=1&cadeira_id=1
 */
?>