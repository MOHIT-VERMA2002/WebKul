<?php
// ajax/handle_profile.php
// Purpose: Handles AJAX requests for updating profile information.

require_once '../config.php';

// --- Authorization ---
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['status' => 'error', 'message' => 'Unauthorized']);
    exit;
}

$user_id = $_SESSION['user_id'];
$userObj = new User();
$response = ['status' => 'error', 'message' => 'Invalid request.'];

// --- Route request based on 'action' parameter ---
if (isset($_GET['action'])) {
    $action = $_GET['action'];

    // --- Update Profile Field (Name, DOB) ---
    if ($action == 'update_field' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        $field = $_POST['field'] ?? '';
        $value = $_POST['value'] ?? '';

        if ($userObj->updateProfileField($user_id, $field, $value)) {
            $response = ['status' => 'success', 'message' => 'Profile updated.'];
        } else {
            $response['message'] = 'Failed to update profile.';
        }
    }

    // --- Update Profile Picture ---
    if ($action == 'update_picture' && $_SERVER['REQUEST_METHOD'] == 'POST') {
        if (isset($_FILES['new_profile_pic'])) {
            $result = $userObj->updateProfilePicture($user_id, $_FILES['new_profile_pic']);
            if (is_string($result) && strpos($result, 'user_') === 0) {
                $response = ['status' => 'success', 'new_pic_url' => 'uploads/profile_pics/' . $result];
            } else {
                $response['message'] = $result; // Error message from the method
            }
        }
    }
}

// --- Send JSON Response ---
header('Content-Type: application/json');
echo json_encode($response);
?>
