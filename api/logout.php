<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");

require_once 'config.php';

function getToken()
{
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        return str_replace('Bearer ', '', $headers['Authorization']);
    }
    return null;
}

$token = getToken();

if ($token) {
    // Supprimer le token de la base de données
    $stmt = mysqli_prepare($conn, "DELETE FROM user_tokens WHERE token = ?");
    mysqli_stmt_bind_param($stmt, 's', $token);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}

echo json_encode(['success' => true, 'message' => 'Déconnecté']);
mysqli_close($conn);
