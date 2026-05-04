<?php
// ─── Headers ────────────────────────────────────────────
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");

// ─── Connexion DB ────────────────────────────────────────
require_once 'config.php';

// ─── Vérifier que c'est une requête POST ─────────────────
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'success' => false,
        'message' => 'Méthode non autorisée'
    ]);
    exit;
}

// ─── Récupérer les données envoyées ──────────────────────
$data     = json_decode(file_get_contents("php://input"), true);
$email    = isset($data['email'])    ? trim($data['email'])    : '';
$password = isset($data['password']) ? trim($data['password']) : '';

// ─── Validation ──────────────────────────────────────────
if (empty($email) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Email et mot de passe obligatoires'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    echo json_encode([
        'success' => false,
        'message' => 'Email invalide'
    ]);
    exit;
}

// ─── Chercher l'utilisateur par email ────────────────────
$stmt = mysqli_prepare($conn, "SELECT id, name, email, password FROM users WHERE email = ?");
mysqli_stmt_bind_param($stmt, 's', $email);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$user   = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

// ─── Vérifier si l'utilisateur existe ────────────────────
if (!$user) {
    echo json_encode([
        'success' => false,
        'message' => 'Email ou mot de passe incorrect'
    ]);
    exit;
}

// ─── Vérifier le mot de passe ────────────────────────────
if (!password_verify($password, $user['password'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Email ou mot de passe incorrect'
    ]);
    exit;
}

// ─── Générer un token de session ─────────────────────────
$token = bin2hex(random_bytes(32));

// Supprimer les anciens tokens expirés de l'utilisateur
$cleanStmt = mysqli_prepare($conn, "DELETE FROM user_tokens WHERE user_id = ? OR expires_at < NOW()");
mysqli_stmt_bind_param($cleanStmt, 'i', $user['id']);
mysqli_stmt_execute($cleanStmt);
mysqli_stmt_close($cleanStmt);

// Stocker le nouveau token
$stmt = mysqli_prepare($conn, "INSERT INTO user_tokens (user_id, token) VALUES (?, ?)");
mysqli_stmt_bind_param($stmt, 'is', $user['id'], $token);
mysqli_stmt_execute($stmt);
mysqli_stmt_close($stmt);

// ─── Réponse succès ──────────────────────────────────────
echo json_encode([
    'success' => true,
    'message' => 'Connexion réussie',
    'token'   => $token,
    'user'    => [
        'id'    => $user['id'],
        'name'  => $user['name'],
        'email' => $user['email']
    ]
]);

mysqli_close($conn);
?>