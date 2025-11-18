<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php'; // conexão com o banco

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['solicitacoes']) && is_array($_POST['solicitacoes'])) {

    $solicitacoes = array_map('intval', $_POST['solicitacoes']);

    // Inicia transação
    $conn->begin_transaction();

    try {
        // Preparar consultas usadas no loop
        $sqlBusca = "
            SELECT s.*, p.nome AS produto, s.quantidade_enviada AS qtd_enviada
            FROM solicitacoes s
            JOIN produtos p ON s.produto_id = p.id
            WHERE s.id = ? AND s.status = 'em_transito'
        ";
        $stmtBusca = $conn->prepare($sqlBusca);
        if (!$stmtBusca) {
            throw new Exception("Erro ao preparar busca de solicitação: " . $conn->error);
        }

        $sqlAtualizaStatus = "
            UPDATE solicitacoes
            SET status = 'concluida'
            WHERE id = ? AND status = 'em_transito'
        ";
        $stmtStatus = $conn->prepare($sqlAtualizaStatus);
        if (!$stmtStatus) {
            throw new Exception("Erro ao preparar atualização de status: " . $conn->error);
        }

        // Upsert de estoque destino
        $sqlEstoqueDestino = "
            INSERT INTO estoque (produto_id, localizacao_id, quantidade)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantidade = quantidade + VALUES(quantidade)
        ";
        $stmtEstoque = $conn->prepare($sqlEstoqueDestino);
        if (!$stmtEstoque) {
            throw new Exception("Erro ao preparar atualização de estoque: " . $conn->error);
        }

        foreach ($solicitacoes as $solicitacao_id) {

            // Buscar dados da solicitação
            $stmtBusca->bind_param('i', $solicitacao_id);
            $stmtBusca->execute();
            $result = $stmtBusca->get_result();
            $solicitacao = $result->fetch_assoc();

            if (!$solicitacao) {
                // Se não encontrou ou não está em trânsito, falha geral
                throw new Exception("Solicitação #{$solicitacao_id} não encontrada ou não está em trânsito.");
            }

            $produto_id          = (int) $solicitacao['produto_id'];
            $quantidade          = (int) $solicitacao['qtd_enviada'];
            $almoxarifado_destino= (int) $solicitacao['almoxarifado_destino'];

            if ($quantidade <= 0) {
                throw new Exception("Quantidade inválida na solicitação #{$solicitacao_id}.");
            }

            // Atualizar status para concluída
            $stmtStatus->bind_param('i', $solicitacao_id);
            $stmtStatus->execute();

            if ($stmtStatus->affected_rows <= 0) {
                throw new Exception("Falha ao atualizar status da solicitação #{$solicitacao_id}.");
            }

            // Atualizar/Inserir estoque no destino
            $stmtEstoque->bind_param('iii', $produto_id, $almoxarifado_destino, $quantidade);
            $stmtEstoque->execute();
        }

        // Tudo certo, confirma transação
        $conn->commit();
        $_SESSION['mensagem_sucesso'] = "As entradas foram confirmadas com sucesso.";

    } catch (Exception $e) {
        // Erro: reverte tudo
        $conn->rollback();
        $_SESSION['mensagem_erro'] = "Erro ao confirmar entradas: " . $e->getMessage();
    }

    // Redireciona de volta para a tela desejada
    header("Location: entrada_produtos.php");
    exit();

} else {
    $_SESSION['mensagem_erro'] = "Nenhuma solicitação foi selecionada.";
    header("Location: entrada_produtos.php");
    exit();
}
