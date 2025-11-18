<?php
include 'conexao.php';

// Define o cabeçalho JSON
header('Content-Type: application/json; charset=utf-8');

// Captura a query (texto pesquisado)
$query = trim($_GET['query'] ?? '');

$suggestions = [];

if ($query !== '') {
    // Prepara a consulta com segurança
    $sql = "SELECT id, nome 
            FROM produtos 
            WHERE nome LIKE CONCAT('%', ?, '%') 
               OR CAST(id AS CHAR) LIKE CONCAT('%', ?, '%')
            LIMIT 10";
    
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('ss', $query, $query);
        $stmt->execute();
        $result = $stmt->get_result();

        while ($row = $result->fetch_assoc()) {
            $suggestions[] = [
                'id'   => $row['id'],
                'nome' => $row['nome']
            ];
        }

        $stmt->close();
    }
}

// Retorna o resultado em JSON
echo json_encode($suggestions, JSON_UNESCAPED_UNICODE);
?>
