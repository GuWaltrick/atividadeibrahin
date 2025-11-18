<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['solicitacoes']) && is_array($_POST['solicitacoes'])) {

    // Converte todos os IDs para inteiro
    $solicitacoes = array_map('intval', $_POST['solicitacoes']);

    // Inicia transação
    $conn->begin_transaction();

    try {
        // Prepareds usados no loop
        $sqlBuscaSolicitacao = "
            SELECT id, produto_id, quantidade, almoxarifado_origem, almoxarifado_destino
            FROM solicitacoes
            WHERE id = ?
        ";
        $stmtSolic = $conn->prepare($sqlBuscaSolicitacao);
        if (!$stmtSolic) {
            throw new Exception("Erro ao preparar busca de solicitação: " . $conn->error);
        }

        // Verificar estoque de origem (e travar linha)
        $sqlCheckEstoque = "
            SELECT quantidade
            FROM estoque
            WHERE produto_id = ? AND localizacao_id = ?
            FOR UPDATE
        ";
        $stmtCheck = $conn->prepare($sqlCheckEstoque);
        if (!$stmtCheck) {
            throw new Exception("Erro ao preparar verificação de estoque: " . $conn->error);
        }

        // Atualizar estoque de origem (debitando)
        $sqlDebitaOrigem = "
            UPDATE estoque
            SET quantidade = quantidade - ?
            WHERE produto_id = ? AND localizacao_id = ?
        ";
        $stmtDebita = $conn->prepare($sqlDebitaOrigem);
        if (!$stmtDebita) {
            throw new Exception("Erro ao preparar débito de estoque: " . $conn->error);
        }

        // Upsert no estoque de destino
        $sqlEstoqueDestino = "
            INSERT INTO estoque (produto_id, localizacao_id, quantidade)
            VALUES (?, ?, ?)
            ON DUPLICATE KEY UPDATE quantidade = quantidade + VALUES(quantidade)
        ";
        $stmtDestino = $conn->prepare($sqlEstoqueDestino);
        if (!$stmtDestino) {
            throw new Exception("Erro ao preparar crédito de estoque: " . $conn->error);
        }

        // Deletar solicitação depois de processada
        $sqlDeleteSolic = "DELETE FROM solicitacoes WHERE id = ?";
        $stmtDelete = $conn->prepare($sqlDeleteSolic);
        if (!$stmtDelete) {
            throw new Exception("Erro ao preparar exclusão de solicitação: " . $conn->error);
        }

        foreach ($solicitacoes as $solicitacao_id) {

            // 1) Buscar a solicitação
            $stmtSolic->bind_param('i', $solicitacao_id);
            $stmtSolic->execute();
            $resSolic = $stmtSolic->get_result();
            $sol = $resSolic->fetch_assoc();

            if (!$sol) {
                throw new Exception("Solicitação #{$solicitacao_id} não encontrada.");
            }

            $produto_id           = (int) $sol['produto_id'];
            $quantidade           = (int) $sol['quantidade'];
            $almoxarifado_origem  = (int) $sol['almoxarifado_origem'];
            $almoxarifado_destino = (int) $sol['almoxarifado_destino'];

            if ($quantidade <= 0) {
                throw new Exception("Quantidade inválida na solicitação #{$solicitacao_id}.");
            }

            // 2) Verificar estoque suficiente na origem
            $stmtCheck->bind_param('ii', $produto_id, $almoxarifado_origem);
            $stmtCheck->execute();
            $resEstoque = $stmtCheck->get_result();
            $estoqueOrigem = $resEstoque->fetch_assoc();

            if (!$estoqueOrigem || $estoqueOrigem['quantidade'] < $quantidade) {
                throw new Exception("Estoque insuficiente no almoxarifado de origem para a solicitação #{$solicitacao_id}.");
            }

            // 3) Debitar estoque de origem
            $stmtDebita->bind_param('iii', $quantidade, $produto_id, $almoxarifado_origem);
            $stmtDebita->execute();

            if ($stmtDebita->affected_rows <= 0) {
                throw new Exception("Falha ao debitar estoque para a solicitação #{$solicitacao_id}.");
            }

            // 4) Creditar estoque de destino
            $stmtDestino->bind_param('iii', $produto_id, $almoxarifado_destino, $quantidade);
            $stmtDestino->execute();

            // 5) Excluir a solicitação (como no seu código original)
            $stmtDelete->bind_param('i', $solicitacao_id);
            $stmtDelete->execute();
            if ($stmtDelete->affected_rows <= 0) {
                throw new Exception("Falha ao excluir a solicitação #{$solicitacao_id}.");
            }
        }

        // Tudo deu certo
        $conn->commit();
        $_SESSION['mensagem_sucesso'] = "Transferências processadas com sucesso.";

    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['mensagem_erro'] = "Erro ao processar transferências: " . $e->getMessage();
    }

    header("Location: ver_solicitacoes.php");
    exit();

} else {
    $_SESSION['mensagem_erro'] = "Nenhuma solicitação foi selecionada.";
    header("Location: ver_solicitacoes.php");
    exit();
}
