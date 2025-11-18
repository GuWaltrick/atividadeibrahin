<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

require_once 'conexao.php';

$usuario      = $_SESSION['usuario'];
$is_admin     = ($usuario['tipo'] ?? '') === 'admin';
$estoque_user = isset($usuario['estoque_id']) ? (int)$usuario['estoque_id'] : null;

// Só processa via POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $_SESSION['mensagem_erro'] = "Requisição inválida.";
    header("Location: dashboard.php");
    exit();
}

// Dados do formulário
$produto_id = isset($_POST['produto_id']) ? (int)$_POST['produto_id'] : 0;
$quantidade = isset($_POST['quantidade']) ? (int)$_POST['quantidade'] : 0;
$estoque_id = isset($_POST['estoque']) ? (int)$_POST['estoque'] : 0;

// Valida dados básicos
if ($produto_id <= 0 || $quantidade <= 0 || $estoque_id <= 0) {
    $_SESSION['mensagem_erro'] = "Dados inválidos para registrar o uso interno.";
    header("Location: registrar_uso_interno.php?produto_id=" . $produto_id);
    exit();
}

// Usuário comum só pode mexer no próprio estoque
if (!$is_admin && $estoque_user !== $estoque_id) {
    $_SESSION['mensagem_erro'] = "Você não tem permissão para movimentar este estoque.";
    header("Location: registrar_uso_interno.php?produto_id=" . $produto_id);
    exit();
}

$motivo  = "Uso Interno";
$usuario_nome = $usuario['nome'] ?? '';

// Verifica se há quantidade suficiente naquele estoque
$sqlEstoque = "SELECT quantidade 
               FROM estoque 
               WHERE produto_id = ? AND localizacao_id = ?";
$stmt = $conn->prepare($sqlEstoque);
if (!$stmt) {
    $_SESSION['mensagem_erro'] = "Erro ao preparar consulta de estoque: " . $conn->error;
    header("Location: registrar_uso_interno.php?produto_id=" . $produto_id);
    exit();
}

$stmt->bind_param("ii", $produto_id, $estoque_id);
$stmt->execute();
$result = $stmt->get_result();
$estoque = $result->fetch_assoc();
$stmt->close();

if (!$estoque || $estoque['quantidade'] < $quantidade) {
    $_SESSION['mensagem_erro'] = "Quantidade insuficiente em estoque para uso interno.";
    header("Location: registrar_uso_interno.php?produto_id=" . $produto_id);
    exit();
}

// Transação para garantir consistência
$conn->begin_transaction();

try {
    // 1) Atualiza a tabela de estoque (decrementa)
    $sqlUpdate = "UPDATE estoque 
                  SET quantidade = quantidade - ? 
                  WHERE produto_id = ? AND localizacao_id = ?";
    $stmtUpdate = $conn->prepare($sqlUpdate);
    if (!$stmtUpdate) {
        throw new Exception("Erro ao preparar atualização de estoque: " . $conn->error);
    }

    $stmtUpdate->bind_param("iii", $quantidade, $produto_id, $estoque_id);
    $stmtUpdate->execute();

    if ($stmtUpdate->affected_rows <= 0) {
        throw new Exception("Falha ao atualizar o estoque. Nenhuma linha afetada.");
    }
    $stmtUpdate->close();

    // 2) Registra movimentação como saída / uso interno
    $sqlMov = "INSERT INTO movimentacoes 
               (produto_id, quantidade, tipo, motivo, usuario, data_movimentacao, estoque_origem_id) 
               VALUES (?, ?, 'saida', ?, ?, NOW(), ?)";
    $stmtMov = $conn->prepare($sqlMov);
    if (!$stmtMov) {
        throw new Exception("Erro ao preparar registro de movimentação: " . $conn->error);
    }

    $stmtMov->bind_param("iissi", $produto_id, $quantidade, $motivo, $usuario_nome, $estoque_id);
    $stmtMov->execute();
    $stmtMov->close();

    // Tudo certo
    $conn->commit();
    $_SESSION['mensagem_sucesso'] = "Saída para uso interno registrada com sucesso.";

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['mensagem_erro'] = "Erro ao registrar uso interno: " . $e->getMessage();
}

// Redireciona de volta para a tela do produto ou para lista
header("Location: ver_produtos.php");
exit();
