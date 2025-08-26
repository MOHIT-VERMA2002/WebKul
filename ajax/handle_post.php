<?php
// ajax/handle_post.php
// Purpose: Handles all AJAX requests related to posts (create, delete, interact).

require_once '../config.php';

// --- Authorization ---
if (!isset($_SESSION['user_id'])) {
    // For AJAX requests, it's better to send a JSON error response
    header('Content-Type: application/json');
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$userObj = new User();
$postObj = new Post();
$response = ['status' => 'error', 'message' => 'Invalid request.'];

// --- Route request based on 'action' parameter ---
if (isset($_GET['action'])) {
    $action = $_GET['action'];

    // --- Create a New Post ---
    if ($action == 'create' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $description = $_POST['description'] ?? '';
        $imageFile = $_FILES['post_image'] ?? null;
        
        $result = $postObj->create($user_id, $description, $imageFile);

        if (is_numeric($result)) {
            // On success, fetch the new post and user data to render it
            $newPost = $postObj->getPostById($result);
            $user = $userObj->getUserById($user_id);
            // We output the HTML for the new post card directly by including a template
            header('Content-Type: text/html');
            // This template file renders the HTML for a single post card
            include '../templates/post_card.php'; 
            exit; // Stop script execution to prevent sending JSON footer
        } else {
            // If creation failed, prepare a JSON error response
            $response['message'] = $result; // Error message from the Post class
        }
    }

    // --- Delete a Post ---
    if ($action == 'delete' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $postId = $_POST['post_id'] ?? 0;
        if ($postObj->delete($postId, $user_id)) {
            $response = ['status' => 'success'];
        } else {
            $response['message'] = 'Failed to delete post or you are not authorized.';
        }
    }

    // --- Interact with a Post (Like/Dislike) ---
    if ($action == 'interact' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $postId = $_POST['post_id'] ?? 0;
        $type = $_POST['type'] ?? '';

        if ($postId && ($type == 'like' || $type == 'dislike')) {
            $postObj->interact($postId, $user_id, $type);
            $counts = $postObj->getInteractionCounts($postId);
            $response = ['status' => 'success', 'likes' => $counts['likes'], 'dislikes' => $counts['dislikes']];
        }
    }
}

// --- Send JSON Response (for delete and interact actions) ---
header('Content-Type: application/json');
echo json_encode($response);
?>
