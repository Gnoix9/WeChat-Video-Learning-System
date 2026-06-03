<?php
header('Content-Type: application/json');
// 开启错误捕捉，将其转化为 JSON 格式返回，而不是直接输出，方便调试
error_reporting(E_ALL);
ini_set('display_errors', 0);

try {
    require_once 'auth.php';
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['status' => 'error', 'message' => '未授权']);
        exit();
    }
    $user_id = $_SESSION['user_id'];

    $input = file_get_contents('php://input');
    if (!$input) throw new Exception("未收到提交数据");
    
    $data = json_decode($input, true);
    if (!$data) throw new Exception("无效的 JSON 数据");

    $video_id = $data['video_id'] ?? null;
    $user_answers = $data['answers'] ?? [];
    $watch_time = $data['watch_time'] ?? 0;

    if (!$video_id) throw new Exception("缺少视频 ID");

    // 获取正确答案
    $stmt = $pdo->prepare("SELECT correct_option, question_type FROM questions WHERE video_id = ? ORDER BY id ASC LIMIT 2");
    $stmt->execute([$video_id]);
    $correct_data = $stmt->fetchAll();

    $correct_count = 0;
    foreach ($user_answers as $i => $ans) {
        if (!isset($correct_data[$i])) continue;
        
        $target = $correct_data[$i]['correct_option'];
        if ($correct_data[$i]['question_type'] === 'choice') {
            if (strcasecmp(trim($ans), trim($target)) === 0) $correct_count++;
        } else {
            // 兼容模式：检测 mbstring 是否安装，否则退回到 stripos
            if (function_exists('mb_stripos')) {
                if (mb_stripos($ans, $target) !== false) $correct_count++;
            } else {
                if (stripos($ans, $target) !== false) $correct_count++;
            }
        }
    }

    $is_passed = ($correct_count === count($correct_data)) ? 1 : 0;

    // 更新记录
    $stmt = $pdo->prepare("SELECT * FROM quiz_records WHERE user_id = ? AND video_id = ?");
    $stmt->execute([$user_id, $video_id]);
    $record = $stmt->fetch();

    $attempts_left = $record ? (int)$record['attempts_left'] : 2;
    $viewing_time = $record ? (int)$record['viewing_time'] : 0;

    // 只有没过且有次数时才扣次数
    $new_attempts = $is_passed ? $attempts_left : max(0, $attempts_left - 1);
    $total_time = $viewing_time + (int)$watch_time;

    if (!$record) {
        $stmt = $pdo->prepare("INSERT INTO quiz_records (viewing_time, attempts_left, is_passed, user_id, video_id) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$total_time, $new_attempts, $is_passed, $user_id, $video_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE quiz_records SET viewing_time = ?, attempts_left = ?, is_passed = ? WHERE user_id = ? AND video_id = ?");
        $stmt->execute([$total_time, $new_attempts, $is_passed, $user_id, $video_id]);
    }

    if ($is_passed) {
        echo json_encode(['status' => 'success']);
    } else {
        $msg = $new_attempts > 0 ? "答错了，还有 {$new_attempts} 次机会。" : "机会已用完。";
        echo json_encode(['status' => 'fail', 'message' => $msg, 'attempts_left' => $new_attempts]);
    }

} catch (PDOException $e) {
    // 隐藏具体的 SQL 错误，避免暴力破解或泄露结构
    echo json_encode(['status' => 'error', 'message' => '数据库连接超时或执行错误，请稍后重试。']);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => '系统任务执行失败：' . $e->getMessage()]);
} catch (Error $e) {
    echo json_encode(['status' => 'error', 'message' => '后台发生异常，请联系技术人员。']);
}
?>
