<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php'; // Conexão com o banco

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['confirmar_saida'])) {
    $_SESSION['mensagem_erro'] = "Nenhuma solicitação foi enviada.";
    header("Location: ver_solicitacoes.php");
    exit();
}

$solicitacao_id = isset($_POST['solicitacao_id']) ? (int) $_POST['solicitacao_id'] : 0;

if ($solicitacao_id <= 0) {
    $_SESSION['mensagem_erro'] = "ID da solicitação não fornecido ou inválido.";
    header("Location: ver_solicitacoes.php");
    exit();
}

// Buscar dados da solicitação
$query_solicitacao = "
    SELECT produto_id, quantidade, almoxarifado_origem, almoxarifado_destino, status 
    FROM solicitacoes 
    WHERE id = ?
";
$stmt = $conn->prepare($query_solicitacao);

if (!$stmt) {
    $_SESSION['mensagem_erro'] = "Erro ao preparar consulta da solicitação.";
    header("Location: ver_solicitacoes.php");
    exit();
}

$stmt->bind_param('i', $solicitacao_id);
$stmt->execute();
$resultado = $stmt->get_result();

if ($resultado->num_rows <= 0) {
    $_SESSION['mensagem_erro'] = "Solicitação não encontrada.";
    $stmt->close();
    header("Location: ver_solicitacoes.php");
    exit();
}

$solicitacao         = $resultado->fetch_assoc();
$produto_id          = (int) $solicitacao['produto_id'];
$quantidade          = (int) $solicitacao['quantidade'];
$almoxarifado_origem = (int) $solicitacao['almoxarifado_origem'];
$almoxarifado_destino= (int) $solicitacao['almoxarifado_destino'];
$status_atual        = $solicitacao['status'];

$stmt->close();

if ($status_atual === 'em_transito') {
    $_SESSION['mensagem_erro'] = "Esta solicitação já está em trânsito.";
    header("Location: ver_solicitacoes.php");
    exit();
}

if ($status_atual === 'concluida') {
    $_SESSION['mensagem_erro'] = "Esta solicitação já foi concluída.";
    header("Location: ver_solicitacoes.php");
    exit();
}

if ($quantidade <= 0) {
    $_SESSION['mensagem_erro'] = "Quantidade inválida na solicitação.";
    header("Location: ver_solicitacoes.php");
    exit();
}

// Inicia transação
$conn->begin_transaction();

try {
    // 1) Verificar estoque suficiente na origem (e bloquear o registro)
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

    // 2) Debitar quantidade do estoque de origem
    $sql_debita = "
        UPDATE estoque 
        SET quantidade = quantidade - ? 
        WHERE produto_id = ? AND localizacao_id = ?
    ";
    $stmt_debita = $conn->prepare($sql_debita);
    if (!$stmt_debita) {
        throw new Exception("Erro na preparação da atualização de estoque: " . $conn->error);
    }

    $stmt_debita->bind_param('iii', $quantidade, $produto_id, $almoxarifado_origem);
    $stmt_debita->execute();

    if ($stmt_debita->affected_rows <= 0) {
        throw new Exception("Não foi possível debitar o estoque do almoxarifado de origem.");
    }

    $stmt_debita->close();

    // 3) Atualizar status da solicitação para 'em_transito'
    $sql_status = "
        UPDATE solicitacoes 
        SET status = 'em_transito' 
        WHERE id = ? AND status != 'em_transito'
    ";
    $stmt_status = $conn->prepare($sql_status);
    if (!$stmt_status) {
        throw new Exception("Erro na preparação da atualização de status: " . $conn->error);
    }

    $stmt_status->bind_param('i', $solicitacao_id);
    $stmt_status->execute();

    if ($stmt_status->affected_rows <= 0) {
        throw new Exception("Falha ao atualizar o status da solicitação.");
    }

    $stmt_status->close();

    // (Opcional) Registrar movimentação de saída
    // Supondo tabela movimentacoes(produto_id, quantidade, tipo, estoque_origem_id, estoque_destino_id, usuario, data_movimentacao)
    if (isset($_SESSION['usuario']['id'])) {
        $usuario_id = (int) $_SESSION['usuario']['id'];

        $sql_mov = "
            INSERT INTO movimentacoes (
                produto_id, quantidade, tipo, estoque_origem_id, estoque_destino_id, usuario, data_movimentacao
            ) VALUES (?, ?, 'saida', ?, ?, ?, NOW())
        ";
        $stmt_mov = $conn->prepare($sql_mov);
        if ($stmt_mov) {
            $stmt_mov->bind_param('iiiii', $produto_id, $quantidade, $almoxarifado_origem, $almoxarifado_destino, $usuario_id);
            $stmt_mov->execute();
            $stmt_mov->close();
        }
        // se der erro na movimentação, não quebramos tudo; mas se quiser, pode tratar também
    }

    // Tudo certo, confirma transação
    $conn->commit();
    $_SESSION['mensagem_sucesso'] = "Saída confirmada e solicitação marcada como 'em trânsito'.";

} catch (Exception $e) {
    $conn->rollback();
    $_SESSION['mensagem_erro'] = "Erro ao confirmar saída: " . $e->getMessage();
}

// Redireciona de volta para a tela de solicitações (ajuste o destino se quiser outro)
header("Location: ver_solicitacoes.php");
exit();

$conn->close();
