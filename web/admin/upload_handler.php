<?php
require_once '../db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = $_POST['title'];
    $allow_seek = isset($_POST['allow_seek']) ? 1 : 0;
    
    if (isset($_FILES['video']) && $_FILES['video']['error'] === 0) {
        $max_size = 50 * 1024 * 1024; // 50MB
        if ($_FILES['video']['size'] > $max_size) {
            header("Location: index.php?msg=size_error");
            exit();
        }

        $filename = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "", $_FILES['video']['name']);
        $upload_dir = '../uploads/videos/';
        
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        $target_file = $upload_dir . $filename;
        if (move_uploaded_file($_FILES['video']['tmp_name'], $target_file)) {
            $path_for_db = 'uploads/videos/' . $filename;
            
            $stmt = $pdo->prepare("INSERT INTO videos (title, video_path, allow_seek) VALUES (?, ?, ?)");
            $stmt->execute([$title, $path_for_db, $allow_seek]);
            
            header("Location: index.php?msg=success");
            exit();
        }
    } else {
        // Handle PHP upload errors (like size exceeding post_max_size)
        header("Location: index.php?msg=upload_failed&error=" . ($_FILES['video']['error'] ?? 'unknown'));
        exit();
    }
}
header("Location: index.php?msg=error");
?>
