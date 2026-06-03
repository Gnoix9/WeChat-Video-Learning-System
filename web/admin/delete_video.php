<?php
require_once '../db.php';
$id = $_GET['id'] ?? null;
if ($id) {
    // 获取文件路径以从磁盘删除
    $stmt = $pdo->prepare("SELECT video_path FROM videos WHERE id = ?");
    $stmt->execute([$id]);
    $v = $stmt->fetch();
    if ($v && file_exists('../' . $v['video_path'])) {
        unlink('../' . $v['video_path']);
    }
    
    $pdo->prepare("DELETE FROM videos WHERE id = ?")->execute([$id]);
}
header("Location: index.php");
?>
