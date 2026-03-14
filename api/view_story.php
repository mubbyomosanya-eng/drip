<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

if (!isLoggedIn()) {
    http_response_code(401);
    exit;
}

$user_id = $_SESSION['user_id'];
$story_id = isset($_POST['story_id']) ? (int)$_POST['story_id'] : 0;

if ($story_id > 0) {
    markStoryAsViewed($story_id, $user_id);
}

echo json_encode(array('success' => true));
?>