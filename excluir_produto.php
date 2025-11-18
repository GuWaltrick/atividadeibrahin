<?php
include 'conexao.php';
session_start();

if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

$produto_id = isset($_GET['produto_id']) ? (int) $_GET['produto_id'] : 0;

if ($produto_id > 0) {
    // (Opcional) Desativar verificação de chaves estrangeiras temporariamente
    // Use isso só se você realmente precisa por causa da modelagem atual
    $conn->query("SET FOREIGN_KEY_CHECKS=0");

    $sql = "DELETE FROM produtos WHERE id = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt) {
        $stmt->bind_param('i', $produto_id);

        if ($stmt->execute()) {
            $_SESSION['mensagem_sucesso'] = "Produto excluído com sucesso.";
        } else {
            $_SESSION['mensagem_erro'] = "Erro ao excluir o produto: " . $conn->error;
        }

        $stmt->close();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao preparar a exclusão do produto.";
    }

    // Reativar verificação de chaves estrangeiras
    $conn->query("SET FOREIGN_KEY_CHECKS=1");
} else {
    $_SESSION['mensagem_erro'] = "ID do produto inválido.";
}

$conn->close();

// Sempre volta para a lista de produtos
header("Location: ver_produtos.php");
exit();
