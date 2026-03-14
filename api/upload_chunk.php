<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

header('Content-Type: application/json');

if (!isLoggedIn()) {
    echo json_encode(array('error' => 'Not authenticated'));
    exit;
}

$user_id = $_SESSION['user_id'];

// Create upload directory if not exists
$upload_dir = '../assets/uploads/videos/';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0777, true);
}

// Handle chunk upload
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get file info from request
    $file_name = isset($_POST['fileName']) ? $_POST['fileName'] : '';
    $chunk_index = isset($_POST['chunkIndex']) ? (int)$_POST['chunkIndex'] : 0;
    $total_chunks = isset($_POST['totalChunks']) ? (int)$_POST['totalChunks'] : 0;
    $file_size = isset($_POST['fileSize']) ? (int)$_POST['fileSize'] : 0;
    
    if (empty($file_name)) {
        echo json_encode(array('error' => 'No file name provided'));
        exit;
    }
    
    // Generate unique file ID
    $file_id = md5($file_name . $user_id . session_id());
    $temp_dir = $upload_dir . 'temp_' . $file_id . '/';
    
    // Create temp directory for chunks
    if (!file_exists($temp_dir)) {
        mkdir($temp_dir, 0777, true);
    }
    
    // Save uploaded chunk
    if (isset($_FILES['chunk'])) {
        $chunk_file = $temp_dir . 'chunk_' . $chunk_index . '.part';
        
        if (move_uploaded_file($_FILES['chunk']['tmp_name'], $chunk_file)) {
            
            // Check if all chunks are uploaded
            $uploaded_chunks = glob($temp_dir . 'chunk_*.part');
            
            if (count($uploaded_chunks) == $total_chunks) {
                // All chunks uploaded - combine them
                $final_extension = pathinfo($file_name, PATHINFO_EXTENSION);
                $final_filename = uniqid() . '.' . $final_extension;
                $final_filepath = $upload_dir . $final_filename;
                
                $final_file = fopen($final_filepath, 'wb');
                
                // Combine chunks in order
                for ($i = 0; $i < $total_chunks; $i++) {
                    $chunk_file = $temp_dir . 'chunk_' . $i . '.part';
                    $chunk_data = file_get_contents($chunk_file);
                    fwrite($final_file, $chunk_data);
                    unlink($chunk_file); // Delete chunk
                }
                
                fclose($final_file);
                
                // Clean up temp directory
                rmdir($temp_dir);
                
                // Save to database
                $video_path = 'assets/uploads/videos/' . $final_filename;
                $title = isset($_POST['title']) ? $_POST['title'] : '';
                $description = isset($_POST['description']) ? $_POST['description'] : '';
                
                $stmt = $conn->prepare("INSERT INTO videos (user_id, title, description, video_path, views) VALUES (?, ?, ?, ?, 0)");
                $stmt->bind_param("isss", $user_id, $title, $description, $video_path);
                
                if ($stmt->execute()) {
                    echo json_encode(array(
                        'success' => true,
                        'completed' => true,
                        'video_id' => $stmt->insert_id,
                        'message' => 'Upload complete!'
                    ));
                } else {
                    echo json_encode(array(
                        'error' => 'Database error: ' . $conn->error
                    ));
                }
                $stmt->close();
                
            } else {
                // Chunk uploaded but not complete
                echo json_encode(array(
                    'success' => true,
                    'chunk' => $chunk_index,
                    'uploaded' => count($uploaded_chunks),
                    'total' => $total_chunks
                ));
            }
        } else {
            echo json_encode(array('error' => 'Failed to save chunk'));
        }
    } else {
        echo json_encode(array('error' => 'No chunk data received'));
    }
} else {
    echo json_encode(array('error' => 'Invalid request method'));
}
?>