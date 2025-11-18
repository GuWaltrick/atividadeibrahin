<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

$usuario     = $_SESSION['usuario'];
$is_admin    = ($usuario['tipo'] ?? '') === 'admin';
$estoqueUser = isset($usuario['estoque_id']) ? (int)$usuario['estoque_id'] : null;

// Só aceita requisição POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['mensagem_erro'] = "Método de requisição inválido.";
    header("Location: dashboard.php");
    exit();
}

// Captura dados do formulário
$produto_id = isset($_POST['produto_id']) ? (int)$_POST['produto_id'] : 0;
$estoque_id = isset($_POST['estoque']) ? (int)$_POST['estoque'] : 0;
$quantidade = isset($_POST['quantidade']) ? (int)$_POST['quantidade'] : 0;

if ($produto_id <= 0 || $estoque_id <= 0 || $quantidade <= 0) {
    $_SESSION['mensagem_erro'] = "Dados inválidos para registrar uso interno.";
    header("Location: registrar_uso_interno.php?produto_id={$produto_id}");
    exit();
}

// Usuário comum só pode movimentar o próprio estoque
if (!$is_admin && $estoqueUser !== $estoque_id) {
    $_SESSION['mensagem_erro'] = "Você não tem permissão para movimentar esse estoque.";
    header("Location: registrar_uso_interno.php?produto_id={$produto_id}");
    exit();
}

// Verifica se há quantidade suficiente no estoque daquela localização
$sql_verificar_estoque = "SELECT quantidade 
                          FROM estoque 
                          WHERE produto_id = ? AND localizacao_id = ?";
$stmt_verificar = $conn->prepare($sql_verificar_estoque);

if (!$stmt_verificar) {
    $_SESSION['mensagem_erro'] = "Erro ao preparar consulta de estoque: " . $conn->error;
    header("Location: registrar_uso_interno.php?produto_id={$produto_id}");
    exit();
}

$stmt_verificar->bind_param("ii", $produto_id, $estoque_id);
$stmt_verificar->execute();
$result_verificar = $stmt_verificar->get_result();
$estoque = $result_verificar->fetch_assoc();
$stmt_verificar->close();

if (!$estoque) {
    $_SESSION['mensagem_erro'] = "Produto não encontrado neste estoque.";
    header("Location: registrar_uso_interno.php?produto_id={$produto_id}");
    exit();
}

if ((int)$estoque['quantidade'] < $quantidade) {
    $_SESSION['mensagem_erro'] = "Quantidade insuficiente no estoque.";
    header("Location: registrar_uso_interno.php?produto_id={$produto_id}");
    exit();
}

// Se chegou até aqui, pode registrar a saída
$usuario_nome = $usuario['nome'] ?? 'Desconhecido';
$motivo       = "Uso Interno";

$conn->begin_transaction();

try {
    // Atualizar o estoque (removendo a quantidade usada)
    $sql_atualizar_estoque = "UPDATE estoque 
                              SET quantidade = quantidade - ? 
                              WHERE produto_id = ? AND localizacao_id = ?";
    $stmt_atualizar = $conn->prepare($sql_atualizar_estoque);

    if (!$stmt_atualizar) {
        throw new Exception("Erro ao preparar atualização de estoque: " . $conn->error);
    }

    $stmt_atualizar->bind_param("iii", $quantidade, $produto_id, $estoque_id);
    $stmt_atualizar->execute();

    if ($stmt_atualizar->affected_rows <= 0) {
        throw new Exception("Falha ao atualizar o estoque.");
    }
    $stmt_atualizar->close();

    // Inserir registro de movimentação de uso interno
    $sql_movimentacao = "INSERT INTO movimentacoes 
                         (produto_id, quantidade, tipo, estoque_origem_id, usuario, data_movimentacao, motivo) 
                         VALUES (?, ?, 'saida', ?, ?, NOW(), 'Uso Interno')";
    $stmt_movimentacao = $conn->prepare($sql_movimentacao);

    if (!$stmt_movimentacao) {
        throw new Exception("Erro ao preparar registro de movimentação: " . $conn->error);
    }

    $stmt_movimentacao->bind_param("iiis", $produto_id, $quantidade, $estoque_id, $usuario_nome);
    $stmt_movimentacao->execute();
    $stmt_movimentacao->close();

    $conn->commit();

    $_SESSION['mensagem_sucesso'] = "Saída para uso interno registrada com sucesso.";
    // Mantive também o parâmetro de sucesso na URL se você quiser usar na tela
    header("Location: registrar_uso_interno.php?produto_id={$produto_id}&sucesso=1");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['mensagem_erro'] = "Erro ao registrar uso interno: " . $e->getMessage();
    header("Location: registrar_uso_interno.php?produto_id={$produto_id}");
    exit();
}
