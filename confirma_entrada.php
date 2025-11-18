<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirmar_entrada']) && !empty($_POST['solicitacoes_entrada'])) {
    $solicitacoes_entrada = $_POST['solicitacoes_entrada'];

    foreach ($solicitacoes_entrada as $solicitacao_id) {
        $solicitacao_id = (int) $solicitacao_id;

        // Atualizar o status da solicitação para 'concluida'
        $query_update_status = "UPDATE solicitacoes SET status = 'concluida' WHERE id = ?";
        $stmt_status = $conn->prepare($query_update_status);
        $stmt_status->bind_param('i', $solicitacao_id);
        $stmt_status->execute();
        $stmt_status->close();

        // Buscar a solicitação para obter os dados necessários
        $query_solicitacao = "SELECT produto_id, quantidade, almoxarifado_origem, almoxarifado_destino 
                              FROM solicitacoes 
                              WHERE id = ?";
        $stmt_solicitacao = $conn->prepare($query_solicitacao);
        $stmt_solicitacao->bind_param('i', $solicitacao_id);
        $stmt_solicitacao->execute();
        $resultado_solicitacao = $stmt_solicitacao->get_result();

        if ($resultado_solicitacao && $resultado_solicitacao->num_rows > 0) {
            $solicitacao = $resultado_solicitacao->fetch_assoc();
            $produto_id           = (int) $solicitacao['produto_id'];
            $quantidade           = (int) $solicitacao['quantidade'];
            $almoxarifado_origem  = (int) $solicitacao['almoxarifado_origem'];
            $almoxarifado_destino = (int) $solicitacao['almoxarifado_destino'];

            // Adicionar a quantidade ao estoque do almoxarifado de destino
            $query_update_destino = "INSERT INTO estoque (produto_id, localizacao_id, quantidade) 
                                     VALUES (?, ?, ?)
                                     ON DUPLICATE KEY UPDATE quantidade = quantidade + ?";
            $stmt_destino = $conn->prepare($query_update_destino);
            $stmt_destino->bind_param('iiii', $produto_id, $almoxarifado_destino, $quantidade, $quantidade);
            $stmt_destino->execute();
            $stmt_destino->close();

            // Inserir a movimentação de entrada
            $query_movimentacao = "INSERT INTO movimentacoes 
                                   (produto_id, quantidade, tipo, estoque_origem_id, estoque_destino_id, usuario, data_movimentacao)
                                   VALUES (?, ?, 'entrada', ?, ?, ?, NOW())";
            $stmt_movimentacao = $conn->prepare($query_movimentacao);
            $usuario_id = (int) $_SESSION['usuario']['id'];
            $stmt_movimentacao->bind_param('iiiis', $produto_id, $quantidade, $almoxarifado_origem, $almoxarifado_destino, $usuario_id);
            $stmt_movimentacao->execute();
            $stmt_movimentacao->close();
        }

        $stmt_solicitacao->close();
    }

    // Mensagem para ser exibida em ver_solicitacoes.php
    $_SESSION['mensagem_sucesso'] = "Solicitações de entrada confirmadas e estoque atualizado com sucesso.";
    header("Location: ver_solicitacoes.php");
    exit();
} else {
    $_SESSION['mensagem_erro'] = "Nenhuma solicitação foi selecionada.";
    header("Location: ver_solicitacoes.php");
    exit();
}
