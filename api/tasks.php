<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

//Connexion DB 
require_once 'config.php';

//Récupérer le token 
function getToken()
{
    $headers = getallheaders();
    if (isset($headers['Authorization'])) {
        return str_replace('Bearer ', '', $headers['Authorization']);
    }
    return null;
}

// Récupérer l'utilisateur via token
function getUserFromToken($conn)
{
    $token = getToken();
    if (!$token) return null;

    // On stocke le token en session PHP simple
    // Pour un vrai projet utilise une table tokens en DB
    $stmt = mysqli_prepare($conn, "
        SELECT u.id, u.name, u.email 
        FROM user_tokens t
        JOIN users u ON t.user_id = u.id
        WHERE t.token = ? AND t.expires_at > NOW()
    ");
    mysqli_stmt_bind_param($stmt, 's', $token);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);

    return $user;
}


// ─── Récupérer les données JSON ──────────────────────────
$data   = json_decode(file_get_contents("php://input"), true);
$method = $_SERVER['REQUEST_METHOD'];

// ─── Router selon la méthode HTTP ────────────────────────
switch ($method) {

    case 'GET':
        // Récupérer l'utilisateur depuis le token
        $userData = getUserFromToken($conn);
        if (!$userData) {
            echo json_encode(['success' => false, 'message' => 'Token invalide ou expiré']);
            exit;
        }

        $user_id = $userData['id'];

        $stmt = mysqli_prepare($conn, "SELECT id, title,status, category, due_date, created_at FROM tasks WHERE user_id = ? ORDER BY created_at DESC");
        mysqli_stmt_bind_param($stmt, 'i', $user_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        $tasks = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $tasks[] = $row;
        }
        mysqli_stmt_close($stmt);

        echo json_encode(['success' => true, 'tasks' => $tasks]);
        break;


    // POST — Ajouter une tâche
    case 'POST':
        // Récupérer l'utilisateur depuis le token
        $userData = getUserFromToken($conn);
        if (!$userData) {
            echo json_encode(['success' => false, 'message' => 'Token invalide ou expiré']);
            exit;
        }

        $user_id = $userData['id']; // Utiliser l'ID du token, pas celui du JSON
        $title   = isset($data['title'])   ? trim($data['title'])     : '';
        $status  = isset($data['status'])  ? trim($data['status'])    : 'pending';
        $category = isset($data['category']) ? trim($data['category']) : null;
        $due_date = isset($data['due_date']) && !empty($data['due_date']) ? $data['due_date'] : null;
        // Si category ou due_date sont vides, les mettre à NULL
        if (empty($category)) $category = null;
        if (empty($due_date)) $due_date = null;
        if (empty($title)) {
            echo json_encode(['success' => false, 'message' => 'title requis']);
            exit;
        }

        // Valider le status
        $validStatus = ['pending', 'progress', 'done'];
        if (!in_array($status, $validStatus)) $status = 'pending';

        $stmt = mysqli_prepare($conn, "INSERT INTO tasks (user_id, title,status,category, due_date) VALUES (?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, 'issss', $user_id, $title, $status, $category, $due_date);

        if (mysqli_stmt_execute($stmt)) {
            $taskId = mysqli_insert_id($conn);
            echo json_encode([
                'success' => true,
                'message' => 'Tâche créée',
                'task'    => [
                    'id'         => $taskId,
                    'title'      => $title,
                    'status'     => $status,
                    'category'   => $category,
                    'due_date'   => $due_date,
                    'created_at' => date('Y-m-d H:i:s'),
                ]
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . mysqli_error($conn)]);
        }
        mysqli_stmt_close($stmt);
        break;



    // PUT — Modifier le status d'une tâche
    case 'PUT':
        // Vérifier le token
        $userData = getUserFromToken($conn);
        if (!$userData) {
            echo json_encode(['success' => false, 'message' => 'Token invalide ou expiré']);
            exit;
        }

        $id = isset($data['id']) ? intval($data['id']) : 0;
        $status = isset($data['status']) ? trim($data['status']) : '';
        $title = isset($data['title']) ? trim($data['title']) : '';

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'id requis']);
            exit;
        }

        // Vérifier que la tâche appartient à l'utilisateur
        $checkStmt = mysqli_prepare($conn, "SELECT user_id FROM tasks WHERE id = ?");
        mysqli_stmt_bind_param($checkStmt, 'i', $id);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);
        $task = mysqli_fetch_assoc($checkResult);
        mysqli_stmt_close($checkStmt);

        if (!$task || $task['user_id'] != $userData['id']) {
            echo json_encode(['success' => false, 'message' => 'Tâche non trouvée']);
            exit;
        }

        if (!empty($status)) {
            $validStatus = ['pending', 'progress', 'done'];
            if (!in_array($status, $validStatus)) {
                echo json_encode(['success' => false, 'message' => 'Status invalide']);
                exit;
            }
            $stmt = mysqli_prepare($conn, "UPDATE tasks SET status = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $status, $id);
        } elseif (!empty($title)) {
            $stmt = mysqli_prepare($conn, "UPDATE tasks SET title = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $title, $id);
        } else {
            echo json_encode(['success' => false, 'message' => 'status ou title requis']);
            exit;
        }

        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Tâche mise à jour']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . mysqli_error($conn)]);
        }
        mysqli_stmt_close($stmt);
        break;

    case 'DELETE':
        // Vérifier le token
        $userData = getUserFromToken($conn);
        if (!$userData) {
            echo json_encode(['success' => false, 'message' => 'Token invalide ou expiré']);
            exit;
        }

        $id = isset($data['id']) ? intval($data['id']) : 0;

        if (!$id) {
            echo json_encode(['success' => false, 'message' => 'id requis']);
            exit;
        }

        // Vérifier que la tâche appartient à l'utilisateur
        $checkStmt = mysqli_prepare($conn, "SELECT user_id FROM tasks WHERE id = ?");
        mysqli_stmt_bind_param($checkStmt, 'i', $id);
        mysqli_stmt_execute($checkStmt);
        $checkResult = mysqli_stmt_get_result($checkStmt);
        $task = mysqli_fetch_assoc($checkResult);
        mysqli_stmt_close($checkStmt);

        if (!$task || $task['user_id'] != $userData['id']) {
            echo json_encode(['success' => false, 'message' => 'Tâche non trouvée']);
            exit;
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM tasks WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $id);

        if (mysqli_stmt_execute($stmt)) {
            echo json_encode(['success' => true, 'message' => 'Tâche supprimée']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Erreur: ' . mysqli_error($conn)]);
        }
        mysqli_stmt_close($stmt);
        break;

    default:
        echo json_encode(['success' => false, 'message' => 'Méthode non autorisée']);
        break;
}

mysqli_close($conn);
?>