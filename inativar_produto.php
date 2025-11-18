<?php
include 'conexao.php';
session_start();

// Verificar se o usuário é administrador
if (!isset($_SESSION['usuario']) || $_SESSION['usuario']['tipo'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Obter o ID do produto da URL
$produto_id = isset($_GET['produto_id']) ? (int) $_GET['produto_id'] : 0;

if ($produto_id > 0) {
    // Atualizar o status do produto para "inativo"
    $query_inativar = "UPDATE produtos SET status = 'inativo' WHERE id = ?";
    $stmt_inativar  = $conn->prepare($query_inativar);

    if ($stmt_inativar) {
        $stmt_inativar->bind_param('i', $produto_id);

        if ($stmt_inativar->execute()) {
            // Registrar movimentação de inativação
            $query_movimentacao = "
                INSERT INTO movimentacoes (produto_id, quantidade, tipo, usuario, data_movimentacao) 
                VALUES (?, 0, 'inativacao', ?, NOW())
            ";
            $stmt_movimentacao = $conn->prepare($query_movimentacao);

            if ($stmt_movimentacao) {
                // Aqui você colocou o NOME do usuário, então assumo que a coluna 'usuario' é VARCHAR
                $usuario = $_SESSION['usuario']['nome'];

                $stmt_movimentacao->bind_param('is', $produto_id, $usuario);

                if ($stmt_movimentacao->execute()) {
                    $_SESSION['mensagem_sucesso'] = "Produto inativado e registrado em movimentações.";
                } else {
                    $_SESSION['mensagem_erro'] = "Produto inativado, mas houve erro ao registrar na tabela de movimentações.";
                }

                $stmt_movimentacao->close();
            } else {
                $_SESSION['mensagem_erro'] = "Produto inativado, mas houve erro ao preparar o registro de movimentação.";
            }
        } else {
            $_SESSION['mensagem_erro'] = "Erro ao inativar o produto: " . $conn->error;
        }

        $stmt_inativar->close();
    } else {
        $_SESSION['mensagem_erro'] = "Erro ao preparar a operação de inativação do produto.";
    }
} else {
    $_SESSION['mensagem_erro'] = "Produto não encontrado ou ID inválido.";
}

$conn->close();
header("Location: ver_produtos.php");
exit();
