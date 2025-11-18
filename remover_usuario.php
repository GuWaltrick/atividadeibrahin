<?php
session_start();

// Verifica se o usuário é administrador
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

include 'conexao.php';

// Verifica se o ID do usuário foi fornecido na URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    $_SESSION['mensagem_erro'] = "ID de usuário inválido.";
    header("Location: cadastrar_usuario.php");
    exit();
}

$usuarioId = (int) $_GET['id'];
$usuarioLogadoId = (int) $_SESSION['usuario']['id'];

// Evita que o admin remova a si mesmo
if ($usuarioId === $usuarioLogadoId) {
    $_SESSION['mensagem_erro'] = "Você não pode remover o próprio usuário logado.";
    header("Location: cadastrar_usuario.php");
    exit();
}

// Exclui o usuário do banco de dados
$stmt = $conn->prepare("DELETE FROM usuarios WHERE id = ?");
if (!$stmt) {
    $_SESSION['mensagem_erro'] = "Erro ao preparar exclusão: " . $conn->error;
    header("Location: cadastrar_usuario.php");
    exit();
}

$stmt->bind_param("i", $usuarioId);

if ($stmt->execute()) {
    $_SESSION['mensagem_sucesso'] = "Usuário removido com sucesso!";
} else {
    $_SESSION['mensagem_erro'] = "Erro ao remover usuário: " . $conn->error;
}

$stmt->close();
$conn->close();

header("Location: cadastrar_usuario.php");
exit();
