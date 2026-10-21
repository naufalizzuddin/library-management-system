<?php
header('Content-Type: application/json');
try {
    require __DIR__ . '/db_connection.php';
    mysqli_query($link, 'SELECT 1 FROM librarian_registration LIMIT 1');
    echo json_encode(['status' => 'ok']);
} catch (Throwable $error) {
    http_response_code(503);
    echo json_encode(['status' => 'unavailable']);
}
