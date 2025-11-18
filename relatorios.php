<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

$usuario     = $_SESSION['usuario'];
$permissoes  = is_array($usuario['permissoes'] ?? null)
    ? $usuario['permissoes']
    : (json_decode($usuario['permissoes'] ?? '[]', true) ?? []);

// Se não tiver permissão de relatórios, bloqueia
if (empty($permissoes['relatorios'])) {
    echo "<script>alert('Acesso negado! Você não tem permissão para acessar Relatórios.');window.location.href='dashboard.php';</script>";
    exit();
}

// Função para remover acentos (usada no PDF)
function removerAcentos($string) {
    return preg_replace(
        array(
            "/(á|à|ã|â|ä)/", "/(Á|À|Ã|Â|Ä)/",
            "/(é|è|ê|ë)/",    "/(É|È|Ê|Ë)/",
            "/(í|ì|î|ï)/",    "/(Í|Ì|Î|Ï)/",
            "/(ó|ò|õ|ô|ö)/",  "/(Ó|Ò|Õ|Ô|Ö)/",
            "/(ú|ù|û|ü)/",    "/(Ú|Ù|Û|Ü)/",
            "/(ñ)/",          "/(Ñ)/",
            "/(ç)/",          "/(Ç)/"
        ),
        explode(" ", "a A e E i I o O u U n N c C"),
        $string
    );
}

// Função para gerar PDF com FPDF
function gerarPDF($tipo, $relatorios) {
    require 'fpdf/fpdf.php';

    $tituloOriginal = "Relatório de Produtos " . ucfirst(str_replace('_', ' ', $tipo));
    $titulo = removerAcentos($tituloOriginal);

    $pdf = new FPDF();
    $pdf->AddPage();
    $pdf->SetFont('Arial', 'B', 16);

    $pdf->Cell(0, 10, $titulo, 0, 1, 'C');
    $pdf->Ln(10);

    $pdf->SetFont('Arial', 'B', 12);
    $pdf->Cell(80, 10, 'Nome do Produto', 1);
    $pdf->Cell(40, 10, 'Quantidade', 1);
    $pdf->Cell(60, 10, 'Data Validade', 1);
    $pdf->Ln();

    $pdf->SetFont('Arial', '', 12);
    foreach ($relatorios as $relatorio) {
        $pdf->Cell(80, 10, removerAcentos($relatorio['nome']), 1);
        $pdf->Cell(40, 10, $relatorio['quantidade'], 1);
        $pdf->Cell(60, 10, $relatorio['data_validade'], 1);
        $pdf->Ln();
    }

    $pdf->Output('D', 'relatorio.pdf');
    exit;
}

// Tipo de relatório selecionado
$tipoRelatorio = $_POST['tipo_relatorio'] ?? '';
$tipoRelatorio = trim($tipoRelatorio);

$relatorios = [];

if ($tipoRelatorio === 'baixa_estoque') {
    $query = "SELECT nome, quantidade, data_validade FROM produtos WHERE quantidade < ponto_de_pedido";
} elseif ($tipoRelatorio === 'alta_estoque') {
    $query = "SELECT nome, quantidade, data_validade FROM produtos WHERE quantidade >= ponto_de_pedido";
} elseif ($tipoRelatorio === 'vencidos') {
    $query = "SELECT nome, quantidade, data_validade FROM produtos WHERE data_validade < NOW()";
} elseif ($tipoRelatorio === 'ponto_pedido') {
    $query = "SELECT nome, quantidade, data_validade FROM produtos WHERE quantidade <= ponto_de_pedido";
} else {
    $query = ''; // nenhum relatório selecionado
}

if ($query !== '') {
    $result = $conn->query($query);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            // Formata data para dd/mm/aaaa (tabela e PDF)
            $data = !empty($row['data_validade'])
                ? date('d/m/Y', strtotime($row['data_validade']))
                : '-';
            $relatorios[] = [
                'nome'          => $row['nome'],
                'quantidade'    => $row['quantidade'],
                'data_validade' => $data,
            ];
        }
    }
}

// Gera PDF se clicou no botão
if (isset($_POST['gerar_pdf']) && $tipoRelatorio && !empty($relatorios)) {
    gerarPDF($tipoRelatorio, $relatorios);
}

// Fechar conexão (se quiser, pode deixar pro final do script)
$conn->close();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Relatórios de Estoque</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <!-- CSS global -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-10">

            <div class="card shadow-sm">
                <div class="card-body">
                    <h1 class="h4 text-center text-success mb-4">
                        Relatórios de Estoque
                    </h1>

                    <!-- Formulário de seleção do tipo de relatório -->
                    <form method="POST" action="" class="row g-2 align-items-center mb-3">
                        <div class="col-md-8 col-sm-12">
                            <select name="tipo_relatorio" class="form-select" required>
                                <option value="" disabled <?= $tipoRelatorio === '' ? 'selected' : '' ?>>
                                    Escolha um tipo de relatório
                                </option>
                                <option value="baixa_estoque" <?= $tipoRelatorio === 'baixa_estoque' ? 'selected' : '' ?>>
                                    Produtos com Baixa de Estoque
                                </option>
                                <option value="alta_estoque" <?= $tipoRelatorio === 'alta_estoque' ? 'selected' : '' ?>>
                                    Produtos com Alta de Estoque
                                </option>
                                <option value="vencidos" <?= $tipoRelatorio === 'vencidos' ? 'selected' : '' ?>>
                                    Produtos Vencidos
                                </option>
                                <option value="ponto_pedido" <?= $tipoRelatorio === 'ponto_pedido' ? 'selected' : '' ?>>
                                    Produtos no Ponto de Pedido
                                </option>
                            </select>
                        </div>
                        <div class="col-md-4 col-sm-12">
                            <button type="submit" class="btn btn-success w-100">
                                Gerar Relatório
                            </button>
                        </div>
                    </form>

                    <?php if ($tipoRelatorio && empty($relatorios)): ?>
                        <div class="alert alert-warning">
                            Nenhum registro encontrado para o tipo de relatório selecionado.
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($relatorios)): ?>
                        <div class="table-responsive">
                            <table class="table table-bordered table-striped mt-3">
                                <thead class="table-success">
                                <tr>
                                    <th>Nome do Produto</th>
                                    <th>Quantidade</th>
                                    <th>Data Validade</th>
                                </tr>
                                </thead>
                                <tbody>
                                <?php foreach ($relatorios as $relatorio): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($relatorio['nome']); ?></td>
                                        <td><?= (int)$relatorio['quantidade']; ?></td>
                                        <td><?= htmlspecialchars($relatorio['data_validade']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <form method="POST" action="" class="mt-3">
                            <input type="hidden" name="tipo_relatorio" value="<?= htmlspecialchars($tipoRelatorio); ?>">
                            <button type="submit" class="btn btn-primary" name="gerar_pdf">
                                <i class="fas fa-file-pdf me-1"></i> Gerar PDF
                            </button>
                        </form>
                    <?php endif; ?>

                    <div class="mt-4 text-center">
                        <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">
                            ← Voltar ao Dashboard
                        </a>
                    </div>

                </div>
            </div>

        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
