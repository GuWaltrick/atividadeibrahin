<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

// Se não for POST ou não veio o botão correto
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['confirmar_entrada'])) {
    $_SESSION['mensagem_erro'] = "Nenhuma solicitação foi enviada.";
    header("Location: consulta_estoque.php");
    exit();
}

$solicitacao_id = isset($_POST['solicitacao_id']) ? (int) $_POST['solicitacao_id'] : 0;

if ($solicitacao_id <= 0) {
    $_SESSION['mensagem_erro'] = "ID da solicitação não fornecido ou inválido.";
    header("Location: consulta_estoque.php");
    exit();
}

// Buscar a solicitação
$query_solicitacao = "
    SELECT produto_id, quantidade, almoxarifado_origem, almoxarifado_destino, status 
    FROM solicitacoes 
    WHERE id = ?
";
$stmt = $conn->prepare($query_solicitacao);

if (!$stmt) {
    $_SESSION['mensagem_erro'] = "Erro ao preparar consulta da solicitação.";
    header("Location: consulta_estoque.php");
    exit();
}

$stmt->bind_param('i', $solicitacao_id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows <= 0) {
    $_SESSION['mensagem_erro'] = "Solicitação não encontrada.";
    $stmt->close();
    header("Location: consulta_estoque.php");
    exit();
}

$solicitacao         = $resultado->fetch_assoc();
$produto_id          = (int) $solicitacao['produto_id'];
$quantidade          = (int) $solicitacao['quantidade'];
$almoxarifado_origem = (int) $solicitacao['almoxarifado_origem'];
$almoxarifado_destino= (int) $solicitacao['almoxarifado_destino'];
$status_atual        = $solicitacao['status'];

$stmt->close();

if ($status_atual === 'concluida') {
    $_SESSION['mensagem_erro'] = "Esta solicitação já foi concluída.";
    header("Location: consulta_estoque.php");
    exit();
}

// Inicia transação
$conn->begin_transaction();

try {
    // (Opcional, mas recomendado) Verificar se há estoque suficiente na origem
    $sql_check = "
        SELECT quantidade 
        FROM estoque 
        WHERE produto_id = ? AND localizacao_id = ?
        FOR UPDATE
    ";
    $stmt_check = $conn->prepare($sql_check);
    if (!$stmt_check) {
        throw new Exception("Erro ao preparar verificação de estoque: " . $conn->error);
    }

    $stmt_check->bind_param('ii', $produto_id, $almoxarifado_origem);
    $stmt_check->execute();
    $res_check = $stmt_check->get_result();
    $estoque_origem = $res_check->fetch_assoc();
    $stmt_check->close();

    if (!$estoque_origem || $estoque_origem['quantidade'] < $quantidade) {
        throw new Exception("Estoque insuficiente no almoxarifado de origem.");
    }

    // Diminuir quantidade no estoque de origem
    $query_atualizar_estoque_origem = "
        UPDATE estoque 
        SET quantidade = quantidade - ? 
        WHERE produto_id = ? AND localizacao_id = ?
    ";
    $stmt_atualizar_origem = $conn->prepare($query_atualizar_estoque_origem);
    if (!$stmt_atualizar_origem) {
        throw new Exception("Erro na atualização do estoque de origem: " . $conn->error);
    }

    $stmt_atualizar_origem->bind_param('iii', $quantidade, $produto_id, $almoxarifado_origem);
    $stmt_atualizar_origem->execute();

    if ($stmt_atualizar_origem->affected_rows <= 0) {
        throw new Exception("Não foi possível debitar o estoque do almoxarifado de origem.");
    }
    $stmt_atualizar_origem->close();

    // Aumentar quantidade no estoque de destino (INSERT + ON DUPLICATE KEY)
    $query_atualizar_estoque_destino = "
        INSERT INTO estoque (produto_id, localizacao_id, quantidade) 
        VALUES (?, ?, ?)
        ON DUPLICATE KEY UPDATE quantidade = quantidade + VALUES(quantidade)
    ";
    $stmt_atualizar_destino = $conn->prepare($query_atualizar_estoque_destino);
    if (!$stmt_atualizar_destino) {
        throw new Exception("Erro na atualização do estoque de destino: " . $conn->error);
    }

    $stmt_atualizar_destino->bind_param('iiii', $produto_id, $almoxarifado_destino, $quantidade, $quantidade);
    $stmt_atualizar_destino->execute();
    $stmt_atualizar_destino->close();

    // Atualizar status da solicitação
    $query_atualizar_status = "
        UPDATE solicitacoes 
        SET status = 'concluida' 
        WHERE id = ? AND status != 'concluida'
    ";
    $stmt_status = $conn->prepare($query_atualizar_status);
    if (!$stmt_status) {
        throw new Exception("Erro ao preparar atualização de status da solicitação: " . $conn->error);
    }

    $stmt_status->bind_param('i', $solicitacao_id);
    $stmt_status->execute();
    $stmt_status->close();

    // Confirma transação
    $conn->commit();

    $_SESSION['mensagem_sucesso'] = "Solicitação confirmada e estoque atualizado com sucesso.";
    header("Location: consulta_estoque.php");
    exit();

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['mensagem_erro'] = "Erro ao processar a solicitação: " . $e->getMessage();
    header("Location: consulta_estoque.php");
    exit();
}

// Fecha conexão (por garantia)
$conn->close();
