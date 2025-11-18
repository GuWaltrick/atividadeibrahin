<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

// Habilitar a exibição de erros para ajudar a identificar problemas (pode remover em produção)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Arrays para armazenar mensagens
$mensagens_sucesso = [];
$mensagens_erro = [];

// Função para gerar o número da Nota Fiscal (NF)
function gerarNumeroNF($conn) {
    $nf_sql = "SELECT MAX(numero_nf) AS max_nf FROM notas_fiscais";
    $nf_result = $conn->query($nf_sql);
    $nf_row = $nf_result->fetch_assoc();
    $novo_nf = $nf_row['max_nf'] + 1;

    $insere_nf_sql = "INSERT INTO notas_fiscais (numero_nf) VALUES ($novo_nf)";
    $conn->query($insere_nf_sql);
    return str_pad($novo_nf, 5, '0', STR_PAD_LEFT);
}

// Processamento da saída de produtos do estoque principal para os almoxarifados
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['transferir'])) {
    $almoxarifado_destino_id = $_POST['almoxarifado_destino_id'];
    $observacao = isset($_POST['observacao']) ? $_POST['observacao'] : '';

    if ($almoxarifado_destino_id == 1) {
        $mensagens_erro[] = "O estoque de destino não pode ser o estoque principal.";
    } else {
        $numero_nf = gerarNumeroNF($conn);

        if (!empty($_POST['produtos'])) {
            foreach ($_POST['produtos'] as $produto) {
                $produto_id = (int) $produto['id'];
                $quantidade = (int) $produto['quantidade'];

                // Verificação de quantidade no estoque principal
                $verifica_sql = "SELECT quantidade FROM estoque WHERE produto_id = $produto_id AND localizacao_id = 1";
                $verifica_result = $conn->query($verifica_sql);
                $row = $verifica_result->fetch_assoc();

                if ($row && $row['quantidade'] >= $quantidade) {
                    // Atualização do estoque principal (saída)
                    $conn->query("UPDATE estoque SET quantidade = quantidade - $quantidade WHERE produto_id = $produto_id AND localizacao_id = 1");

                    // Inserir transferência pendente na tabela de transferências
                    $conn->query("INSERT INTO transferencias (produto_id, quantidade, tipo, data_transferencia, almoxarifado_origem, almoxarifado_destino, numero_nf) 
                                  VALUES ($produto_id, $quantidade, 'saida', NOW(), 1, $almoxarifado_destino_id, '$numero_nf')");

                    // Registrar movimentação da saída
                    $conn->query("INSERT INTO movimentacoes (produto_id, quantidade, tipo, observacao, usuario, data_movimentacao, numero_nf, estoque_origem_id, estoque_destino_id) 
                                  VALUES ($produto_id, $quantidade, 'NF Saída', 'Transferência para almoxarifado - $observacao', '{$_SESSION['usuario']}', NOW(), '$numero_nf', 1, $almoxarifado_destino_id)");

                    $mensagens_sucesso[] = "Saída registrada com sucesso! Nota Fiscal: NF-$numero_nf. Aguardando confirmação de entrada no almoxarifado.";
                } else {
                    $mensagens_erro[] = "Quantidade insuficiente para o produto ID $produto_id no estoque principal.";
                }
            }
        } else {
            $mensagens_erro[] = "Nenhum produto foi selecionado para transferência.";
        }
    }
}

// Confirmação da entrada de produtos no almoxarifado
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['confirmar_entrada'])) {
    $transferencia_id = (int) $_POST['transferencia_id'];

    // Buscar informações da transferência
    $transferencia_sql = "SELECT * FROM transferencias WHERE id = $transferencia_id AND tipo = 'saida'";
    $transferencia_result = $conn->query($transferencia_sql);
    $transferencia = $transferencia_result->fetch_assoc();

    if ($transferencia) {
        $produto_id = $transferencia['produto_id'];
        $quantidade = $transferencia['quantidade'];
        $almoxarifado_destino_id = $transferencia['almoxarifado_destino'];

        // Atualizar o estoque do almoxarifado destino (entrada)
        $verifica_destino_sql = "SELECT quantidade FROM estoque WHERE produto_id = $produto_id AND localizacao_id = $almoxarifado_destino_id";
        $verifica_destino_result = $conn->query($verifica_destino_sql);

        if ($verifica_destino_result && $verifica_destino_result->num_rows > 0) {
            $conn->query("UPDATE estoque SET quantidade = quantidade + $quantidade WHERE produto_id = $produto_id AND localizacao_id = $almoxarifado_destino_id");
        } else {
            $conn->query("INSERT INTO estoque (produto_id, localizacao_id, quantidade) VALUES ($produto_id, $almoxarifado_destino_id, $quantidade)");
        }

        // Atualizar o tipo de transferência para 'entrada'
        $conn->query("UPDATE transferencias SET tipo = 'entrada' WHERE id = $transferencia_id");

        // Registrar movimentação da entrada
        $conn->query("INSERT INTO movimentacoes (produto_id, quantidade, tipo, observacao, usuario, data_movimentacao, numero_nf, estoque_origem_id, estoque_destino_id) 
                      VALUES ($produto_id, $quantidade, 'NF Entrada', 'Recebido de Transferência', '{$_SESSION['usuario']}', NOW(), '{$transferencia['numero_nf']}', 1, $almoxarifado_destino_id)");

        $mensagens_sucesso[] = "Entrada confirmada com sucesso no almoxarifado destino.";
    } else {
        $mensagens_erro[] = "Erro ao confirmar a entrada da transferência.";
    }
}

// Carregamento de produtos e estoques
$produto_sql = "SELECT id, nome FROM produtos";
$produtos_result = $conn->query($produto_sql);

$estoques_sql = "SELECT id, descricao FROM localizacao WHERE id != 1"; // Exclui o estoque principal
$estoques_result = $conn->query($estoques_sql);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Saída de Produtos - Estoque Principal</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Seu CSS customizado (se tiver) -->
    <link rel="stylesheet" href="styles.css">
</head>
<body>

<?php include 'navbar.php'; ?>

<div class="container mt-4">
    <h1 class="mb-4">Saída de Produtos - Estoque Principal</h1>

    <!-- Mensagens -->
    <?php foreach ($mensagens_sucesso as $msg): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endforeach; ?>

    <?php foreach ($mensagens_erro as $msg): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $msg; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fechar"></button>
        </div>
    <?php endforeach; ?>

    <div class="row">
        <!-- Formulário de Transferência -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-header">
                    <strong>Transferência do Estoque Principal para Almoxarifado</strong>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="almoxarifado_destino_id" class="form-label">Almoxarifado de Destino</label>
                            <select id="almoxarifado_destino_id" name="almoxarifado_destino_id" class="form-select" required>
                                <option value="">Selecione o almoxarifado de destino</option>
                                <?php while ($row = $estoques_result->fetch_assoc()): ?>
                                    <option value="<?php echo $row['id']; ?>"><?php echo $row['descricao']; ?></option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="mb-3">
                            <label for="observacao" class="form-label">Observação (opcional)</label>
                            <input type="text" id="observacao" name="observacao" class="form-control">
                        </div>

                        <h5 class="mt-3 mb-2">Produtos para Transferência</h5>
                        <div id="produtos-selecionados" class="mb-3"></div>

                        <button type="button" class="btn btn-outline-primary btn-sm mb-3" onclick="adicionarProduto()">
                            + Adicionar Produto
                        </button>

                        <div class="d-flex justify-content-end">
                            <button type="submit" name="transferir" class="btn btn-primary">
                                Confirmar Saída
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Formulário de Confirmação de Entrada -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow-sm">
                <div class="card-header">
                    <strong>Confirmação de Entradas Pendentes</strong>
                </div>
                <div class="card-body">
                    <form method="POST" action="">
                        <div class="mb-3">
                            <label for="transferencia_id" class="form-label">Transferência Pendente</label>
                            <select id="transferencia_id" name="transferencia_id" class="form-select" required>
                                <option value="">Selecione uma transferência pendente</option>
                                <?php
                                $pendentes_sql = "SELECT t.id, p.nome, t.quantidade, l.descricao 
                                                  FROM transferencias t 
                                                  JOIN produtos p ON t.produto_id = p.id 
                                                  JOIN localizacao l ON t.almoxarifado_destino = l.id 
                                                  WHERE t.tipo = 'saida'";
                                $pendentes_result = $conn->query($pendentes_sql);
                                while ($row = $pendentes_result->fetch_assoc()): ?>
                                    <option value="<?php echo $row['id']; ?>">
                                        <?php echo "Produto: " . $row['nome'] . " - Quantidade: " . $row['quantidade'] . " - Destino: " . $row['descricao']; ?>
                                    </option>
                                <?php endwhile; ?>
                            </select>
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" name="confirmar_entrada" class="btn btn-success">
                                Confirmar Entrada
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    const produtosDisponiveis = <?php echo json_encode($produtos_result->fetch_all(MYSQLI_ASSOC)); ?>;
    let produtoIndex = 0;

    function adicionarProduto() {
        const produtoContainer = document.createElement("div");
        produtoContainer.classList.add("row", "g-2", "align-items-center", "mb-2");

        const colSelect = document.createElement("div");
        colSelect.classList.add("col-8");

        const produtoSelect = document.createElement("select");
        produtoSelect.name = `produtos[${produtoIndex}][id]`;
        produtoSelect.required = true;
        produtoSelect.classList.add("form-select");
        produtoSelect.innerHTML = '<option value="">Selecione um produto</option>';
        produtosDisponiveis.forEach(produto => {
            produtoSelect.innerHTML += `<option value="${produto.id}">${produto.nome}</option>`;
        });

        colSelect.appendChild(produtoSelect);

        const colQtd = document.createElement("div");
        colQtd.classList.add("col-4");

        const quantidadeInput = document.createElement("input");
        quantidadeInput.type = "number";
        quantidadeInput.name = `produtos[${produtoIndex}][quantidade]`;
        quantidadeInput.min = 1;
        quantidadeInput.placeholder = "Qtd";
        quantidadeInput.required = true;
        quantidadeInput.classList.add("form-control");

        colQtd.appendChild(quantidadeInput);

        produtoContainer.appendChild(colSelect);
        produtoContainer.appendChild(colQtd);
        document.getElementById("produtos-selecionados").appendChild(produtoContainer);

        produtoIndex++;
    }
</script>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
