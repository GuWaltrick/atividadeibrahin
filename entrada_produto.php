<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

$mensagem = '';
$tipo_mensagem = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $produto_id      = (int) $_POST['produto_id'];
    $quantidade      = (int) $_POST['quantidade'];
    $almoxarifado_id = (int) $_POST['almoxarifado_id'];
    $observacao      = trim($_POST['observacao']);
    $data_validade   = $_POST['data_validade'];
    $numero_lote     = trim($_POST['lote']);

    if ($produto_id <= 0 || $quantidade <= 0) {
        $mensagem = "Produto e quantidade devem ser válidos.";
        $tipo_mensagem = "danger";
    } else {
        // Inserir ou obter o ID do lote
        $sql_lote = "INSERT INTO lotes (produto_id, numero_lote, data_validade, quantidade) 
                     VALUES (?, ?, ?, ?) 
                     ON DUPLICATE KEY UPDATE quantidade = quantidade + VALUES(quantidade), id = LAST_INSERT_ID(id)";
        $stmt_lote = $conn->prepare($sql_lote);

        if (!$stmt_lote) {
            $mensagem = "Erro ao preparar a consulta de lote: " . $conn->error;
            $tipo_mensagem = "danger";
        } else {
            $stmt_lote->bind_param("issi", $produto_id, $numero_lote, $data_validade, $quantidade);

            if (!$stmt_lote->execute()) {
                $mensagem = "Erro ao executar a consulta de lote: " . $stmt_lote->error;
                $tipo_mensagem = "danger";
            } else {
                $lote_id = $stmt_lote->insert_id; // ID do lote inserido ou atualizado

                // Inserir ou atualizar estoque
                $sql_estoque = "INSERT INTO estoque (produto_id, localizacao_id, quantidade, data_validade, lote) 
                                VALUES (?, ?, ?, ?, ?) 
                                ON DUPLICATE KEY UPDATE quantidade = quantidade + VALUES(quantidade)";
                $stmt_estoque = $conn->prepare($sql_estoque);

                if (!$stmt_estoque) {
                    $mensagem = "Erro ao preparar a consulta de estoque: " . $conn->error;
                    $tipo_mensagem = "danger";
                } else {
                    $stmt_estoque->bind_param("iiiss", $produto_id, $almoxarifado_id, $quantidade, $data_validade, $numero_lote);

                    if (!$stmt_estoque->execute()) {
                        $mensagem = "Erro ao executar a consulta de estoque: " . $stmt_estoque->error;
                        $tipo_mensagem = "danger";
                    } else {
                        // Registrar movimentação
                        $sql_movimentacao = "INSERT INTO movimentacoes 
                            (produto_id, quantidade, tipo, usuario, data_movimentacao, estoque_destino_id, observacao, lote_id, data_validade) 
                            VALUES (?, ?, 'entrada', ?, NOW(), ?, ?, ?, ?)";
                        $stmt_movimentacao = $conn->prepare($sql_movimentacao);

                        if (!$stmt_movimentacao) {
                            $mensagem = "Erro ao preparar a consulta de movimentação: " . $conn->error;
                            $tipo_mensagem = "danger";
                        } else {
                            // Campo 'usuario' na tabela costuma ser VARCHAR, então mando como string
                            $usuario = (string) $_SESSION['usuario']['id'];

                            // tipos: produto(i), qtd(i), usuario(s), almox(i), obs(s), lote_id(i), data_validade(s)
                            $stmt_movimentacao->bind_param(
                                "iisisis",
                                $produto_id,
                                $quantidade,
                                $usuario,
                                $almoxarifado_id,
                                $observacao,
                                $lote_id,
                                $data_validade
                            );

                            if (!$stmt_movimentacao->execute()) {
                                $mensagem = "Erro ao executar a consulta de movimentação: " . $stmt_movimentacao->error;
                                $tipo_mensagem = "danger";
                            } else {
                                $mensagem = "Produto adicionado ao estoque com sucesso.";
                                $tipo_mensagem = "success";
                            }

                            $stmt_movimentacao->close();
                        }
                    }

                    $stmt_estoque->close();
                }
                $stmt_lote->close();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Entrada Manual de Produto</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Seu CSS global -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4 mb-5">
    <h1 class="mb-4 text-center text-success">Entrada Manual de Produto</h1>

    <?php if (!empty($mensagem)): ?>
        <div class="alert alert-<?php echo $tipo_mensagem; ?> alert-dismissible fade show" role="alert">
            <?php echo htmlspecialchars($mensagem); ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endif; ?>

    <div class="row justify-content-center">
        <div class="col-md-6">
            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST">
                        <div class="mb-3">
                            <label for="produto_id" class="form-label">ID do Produto:</label>
                            <input type="number" id="produto_id" name="produto_id" class="form-control" required>
                            <!-- Se quiser, posso trocar depois por um <select> de produtos cadastrados -->
                        </div>

                        <div class="mb-3">
                            <label for="quantidade" class="form-label">Quantidade:</label>
                            <input type="number" id="quantidade" name="quantidade" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="almoxarifado_id" class="form-label">Almoxarifado:</label>
                            <select id="almoxarifado_id" name="almoxarifado_id" class="form-select" required>
                                <option value="1">Principal</option>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="data_validade" class="form-label">Data de Validade:</label>
                            <input type="date" id="data_validade" name="data_validade" class="form-control" required>
                        </div>

                        <div class="mb-3">
                            <label for="lote" class="form-label">Número do Lote:</label>
                            <input type="text" id="lote" name="lote" class="form-control" required placeholder="Ex: LOTE12345">
                        </div>

                        <div class="mb-3">
                            <label for="observacao" class="form-label">Observação:</label>
                            <input type="text" id="observacao" name="observacao" class="form-control">
                        </div>

                        <div class="d-flex justify-content-between">
                            <a href="dashboard.php" class="btn btn-outline-secondary">
                                Voltar
                            </a>
                            <button type="submit" class="btn btn-primary">
                                Confirmar Entrada
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
