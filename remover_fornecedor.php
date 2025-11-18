<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['mensagem_erro'] = "ID de fornecedor inválido.";
    header("Location: lista_fornecedores.php");
    exit();
}

$id = (int) $_GET['id'];

// Verifica se o fornecedor está vinculado a algum produto
$sql_check = "SELECT COUNT(*) AS total FROM produtos WHERE fornecedor_id = ?";
$stmt_check = $conn->prepare($sql_check);

if (!$stmt_check) {
    $_SESSION['mensagem_erro'] = "Erro ao preparar verificação: " . $conn->error;
    header("Location: lista_fornecedores.php");
    exit();
}

$stmt_check->bind_param("i", $id);
$stmt_check->execute();
$result = $stmt_check->get_result();
$data   = $result->fetch_assoc();
$stmt_check->close();

if (!empty($data['total']) && $data['total'] > 0) {
    $_SESSION['mensagem_erro'] = "❌ Não é possível excluir: fornecedor vinculado a produtos.";
    header("Location: lista_fornecedores.php");
    exit();
}

// Se não estiver vinculado, pode excluir
$sql_delete = "DELETE FROM fornecedores WHERE id = ?";
$stmt = $conn->prepare($sql_delete);

if (!$stmt) {
    $_SESSION['mensagem_erro'] = "Erro ao preparar exclusão: " . $conn->error;
    header("Location: lista_fornecedores.php");
    exit();
}

$stmt->bind_param("i", $id);

if ($stmt->execute()) {
    $_SESSION['mensagem_sucesso'] = "Fornecedor excluído com sucesso.";
} else {
    $_SESSION['mensagem_erro'] = "Erro ao excluir fornecedor: " . $conn->error;
}

$stmt->close();
$conn->close();

header("Location: lista_fornecedores.php");
exit();
