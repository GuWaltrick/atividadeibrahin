<?php
include 'conexao.php';
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

// Negar orçamento (excluir)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['negar_id'])) {
    $id = (int) $_POST['negar_id'];
    $stmt = $conn->prepare("DELETE FROM orcamentos WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    header("Location: cadastrar_orcamento.php");
    exit();
}

// Buscar produtos com orçamentos
$busca = $_GET['busca'] ?? '';

$sql = "SELECT DISTINCT p.id, p.nome 
        FROM produtos p
        INNER JOIN orcamentos o ON p.id = o.produto_id
        WHERE p.ativo = 1";

if (!empty($busca)) {
    $sql .= " AND (p.nome LIKE ? OR p.id = ?)";
    $stmt = $conn->prepare($sql);
    $busca_like = "%$busca%";
    $stmt->bind_param("ss", $busca_like, $busca);
    $stmt->execute();
    $produtos = $stmt->get_result();
} else {
    $produtos = $conn->query($sql);
}

$frases_observacoes = [
    "Entrega rápida garantida.",
    "Podemos oferecer desconto em grandes quantidades.",
    "Disponível para retirada imediata.",
    "Produto com alta rotatividade.",
    "Condição especial para este lote.",
    "Preço promocional por tempo limitado.",
    "Frete grátis para sua região.",
    "Negociação flexível para prazos maiores.",
    "Produto novo, recém-chegado.",
    "Garantia estendida inclusa.",
    "Excelente relação custo-benefício.",
    "Recomendado por outros clientes.",
    "Últimas unidades disponíveis.",
    "Pagamento facilitado.",
    "Estoque pronto para envio.",
    "Fornecedor certificado.",
    "Atendimento personalizado inclusa.",
    "Produto com nota fiscal e rastreio."
];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Pedidos / Orçamentos Recebidos</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        body {
            font-family: 'Segoe UI', sans-serif;
            background-color: #f4f6f9;
        }
        .melhor {
            background-color: #e6ffed !important;
            font-weight: 600;
        }
    </style>
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h1 class="mb-4 text-center text-success">
        <i class="fa fa-clipboard-list"></i> Pedidos Recebidos
    </h1>

    <!-- Form de busca -->
    <form method="GET" class="row g-2 justify-content-center mb-4">
        <div class="col-md-6">
            <input 
                type="text" 
                name="busca" 
                class="form-control" 
                placeholder="Buscar por Nome ou ID do Produto" 
                value="<?= htmlspecialchars($busca) ?>"
            >
        </div>
        <div class="col-md-2 d-grid">
            <button type="submit" class="btn btn-success">
                🔍 Buscar
            </button>
        </div>
    </form>

    <?php if ($produtos && $produtos->num_rows > 0): ?>
        <?php while ($produto = $produtos->fetch_assoc()): ?>
            <?php
                $produto_id   = $produto['id'];
                $produto_nome = $produto['nome'];

                $orcamentos_stmt = $conn->prepare(
                    "SELECT o.*, f.nome AS fornecedor 
                     FROM orcamentos o 
                     JOIN fornecedores f ON o.fornecedor_id = f.id 
                     WHERE o.produto_id = ? 
                     ORDER BY o.preco_lote ASC, o.prazo_dias ASC"
                );
                $orcamentos_stmt->bind_param("i", $produto_id);
                $orcamentos_stmt->execute();
                $result = $orcamentos_stmt->get_result();
            ?>

            <?php if ($result->num_rows > 0): ?>
                <div class="card mb-4 shadow-sm">
                    <div class="card-header bg-success text-white">
                        <strong>Produto:</strong> <?= htmlspecialchars($produto_id) ?> - <?= htmlspecialchars($produto_nome) ?>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover align-middle mb-0">
                                <thead class="table-success">
                                    <tr>
                                        <th>Produto</th>
                                        <th>Fornecedor</th>
                                        <th>Preço Unitário (R$)</th>
                                        <th>Preço do Lote (R$)</th>
                                        <th>Qtd. por Lote</th>
                                        <th>Prazo (dias)</th>
                                        <th>Observações</th>
                                        <th style="width: 150px;">Ação</th>
                                    </tr>
                                </thead>
                                <tbody>
                                <?php
                                $primeira = true;
                                while ($o = $result->fetch_assoc()):
                                    $obs = $o['observacoes'];
                                    if ($obs === "Resposta automática simulada por IA" || empty($obs)) {
                                        $obs = $frases_observacoes[array_rand($frases_observacoes)];
                                    }
                                    ?>
                                    <tr class="<?= $primeira ? 'melhor' : '' ?>">
                                        <td><?= htmlspecialchars($produto_nome) ?></td>
                                        <td><?= htmlspecialchars($o['fornecedor']) ?></td>
                                        <td>R$ <?= number_format($o['preco_unitario'], 2, ',', '.') ?></td>
                                        <td>R$ <?= number_format($o['preco_lote'], 2, ',', '.') ?></td>
                                        <td><?= $o['quantidade'] ?? '-' ?> un.</td>
                                        <td><?= (int) $o['prazo_dias'] ?> dias</td>
                                        <td><?= htmlspecialchars($obs) ?></td>
                                        <td>
                                            <div class="d-flex flex-column gap-2">
                                                <form method="POST" action="aprovar_orcamento.php">
                                                    <input type="hidden" name="orcamento_id" value="<?= $o['id'] ?>">
                                                    <button class="btn btn-success btn-sm w-100" type="submit">
                                                        ✔️ Aprovar
                                                    </button>
                                                </form>
                                                <form method="POST" onsubmit="return confirm('Deseja negar este orçamento?')">
                                                    <input type="hidden" name="negar_id" value="<?= $o['id'] ?>">
                                                    <button class="btn btn-danger btn-sm w-100" type="submit">
                                                        ❌ Negar
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php
                                    $primeira = false;
                                endwhile;
                                ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        <?php endwhile; ?>
    <?php else: ?>
        <div class="alert alert-info text-center mt-4" role="alert">
            Nenhum orçamento foi encontrado até o momento.
        </div>
    <?php endif; ?>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
