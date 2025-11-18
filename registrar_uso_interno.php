<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$usuario          = $_SESSION['usuario'];
$is_admin         = $usuario['tipo'] === 'admin';
$estoque_permitido = $is_admin ? null : ($usuario['estoque_id'] ?? null);

$produto_id = intval($_GET['produto_id'] ?? 0);

$sql = "SELECT p.id, p.nome, p.descricao, p.preco,
        COALESCE(ep.quantidade, 0) AS estoque1,
        COALESCE(ea1.quantidade, 0) AS estoque2,
        COALESCE(ea2.quantidade, 0) AS estoque3
        FROM produtos p
        LEFT JOIN estoque ep  ON p.id = ep.produto_id  AND ep.localizacao_id  = 1
        LEFT JOIN estoque ea1 ON p.id = ea1.produto_id AND ea1.localizacao_id = 2
        LEFT JOIN estoque ea2 ON p.id = ea2.produto_id AND ea2.localizacao_id = 3
        WHERE p.id = ?";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $produto_id);
$stmt->execute();
$result  = $stmt->get_result();
$produto = $result->fetch_assoc();

if (!$produto) {
    echo "Produto não encontrado.";
    exit();
}

function estoqueDisponivel($produto, $id) {
    return match($id) {
        1 => $produto['estoque1'],
        2 => $produto['estoque2'],
        3 => $produto['estoque3'],
        default => 0,
    };
}

$nomesEstoques = [
    1 => 'Estoque Principal',
    2 => 'Almoxarifado 1',
    3 => 'Almoxarifado 2',
];
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Registrar Uso Interno</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap -->
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

    <!-- CSS global (seu arquivo) -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <div class="row justify-content-center">
        <div class="col-lg-6 col-md-8">
            <div class="card shadow-sm">
                <div class="card-body">
                    <h2 class="h4 text-center text-success mb-4">Registrar Uso Interno</h2>

                    <form action="saida_uso_interno.php" method="POST">
                        <input type="hidden" name="produto_id" value="<?= (int)$produto['id'] ?>">

                        <div class="mb-3">
                            <label class="form-label fw-bold">Produto:</label>
                            <p class="form-control-plaintext">
                                <?= htmlspecialchars($produto['nome']) ?>
                            </p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Descrição:</label>
                            <p class="form-control-plaintext">
                                <?= nl2br(htmlspecialchars($produto['descricao'])) ?>
                            </p>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-bold">Preço:</label>
                            <p class="form-control-plaintext">
                                R$ <?= number_format($produto['preco'], 2, ',', '.') ?>
                            </p>
                        </div>

                        <div class="mb-3">
                            <label for="estoque" class="form-label fw-bold">Estoque:</label>
                            <select name="estoque" id="estoque" class="form-select" required>
                                <?php if ($is_admin): ?>
                                    <?php for ($i = 1; $i <= 3; $i++): ?>
                                        <?php
                                            $qtd = estoqueDisponivel($produto, $i);
                                            if ($qtd <= 0) {
                                                continue;
                                            }
                                        ?>
                                        <option value="<?= $i ?>">
                                            <?= $nomesEstoques[$i] ?? ("Estoque {$i}") ?> (Disponível: <?= $qtd ?>)
                                        </option>
                                    <?php endfor; ?>
                                <?php else: ?>
                                    <?php
                                        $idEstoque = (int)$estoque_permitido;
                                        $qtd = estoqueDisponivel($produto, $idEstoque);
                                    ?>
                                    <option value="<?= $idEstoque ?>">
                                        <?= $nomesEstoques[$idEstoque] ?? "Estoque {$idEstoque}" ?>
                                        (Disponível: <?= $qtd ?>)
                                    </option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="quantidade" class="form-label fw-bold">Quantidade:</label>
                            <input
                                type="number"
                                name="quantidade"
                                id="quantidade"
                                class="form-control"
                                min="1"
                                required
                            >
                        </div>

                        <button type="submit" class="btn btn-success w-100 mt-3">
                            Registrar Uso Interno
                        </button>

                        <div class="text-center mt-3">
                            <a href="ver_produtos.php" class="btn btn-outline-secondary btn-sm">
                                ← Voltar para Produtos
                            </a>
                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
