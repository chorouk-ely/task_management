<?php
// ─── Headers ────────────────────────────────────────────
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: POST");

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
$name     = isset($data['name'])     ? trim($data['name'])     : '';
$email    = isset($data['email'])    ? trim($data['email'])    : '';
$password = isset($data['password']) ? trim($data['password']) : '';

// ─── Validation ──────────────────────────────────────────
if (empty($name) || empty($email) || empty($password)) {
    echo json_encode([
        'success' => false,
        'message' => 'Tous les champs sont obligatoires'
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

if (strlen($password) < 6) {
    echo json_encode([
        'success' => false,
        'message' => 'Le mot de passe doit contenir au moins 6 caractères'
    ]);
    exit;
}

// ─── Vérifier si l'email existe déjà ─────────────────────
$checkEmail = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
mysqli_stmt_bind_param($checkEmail, 's', $email);
mysqli_stmt_execute($checkEmail);
mysqli_stmt_store_result($checkEmail);

if (mysqli_stmt_num_rows($checkEmail) > 0) {
    echo json_encode([
        'success' => false,
        'message' => 'Cet email est déjà utilisé'
    ]);
    mysqli_stmt_close($checkEmail);
    exit;
}
mysqli_stmt_close($checkEmail);

// ─── Hasher le mot de passe ───────────────────────────────
$hashedPassword = password_hash($password, PASSWORD_BCRYPT);

// ─── Insérer l'utilisateur ────────────────────────────────
$stmt = mysqli_prepare($conn, "INSERT INTO users (name, email, password) VALUES (?, ?, ?)");
mysqli_stmt_bind_param($stmt, 'sss', $name, $email, $hashedPassword);

if (mysqli_stmt_execute($stmt)) {
    $userId = mysqli_insert_id($conn);
    echo json_encode([
        'success' => true,
        'message' => 'Compte créé avec succès',
        'user'    => [
            'id'    => $userId,
            'name'  => $name,
            'email' => $email
        ]
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Erreur lors de la création du compte : ' . mysqli_error($conn)
    ]);
}

mysqli_stmt_close($stmt);
mysqli_close($conn);
?>