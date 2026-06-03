<?php
session_start();
require_once 'db.php';

if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header('Location: login.php');
    exit();
}

if (isset($_POST['simulate_login'])) {
    $nickname = ($_POST['nickname'] ?? '') ?: '微信用户';
    $avatar = ($_POST['avatar'] ?? '') ?: 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . rand(1, 1000);
    $openid = 'mock_openid_' . uniqid();

    // 存入数据库或获取已存在的
    $stmt = $pdo->prepare("INSERT INTO users (openid, nickname, avatar) VALUES (?, ?, ?)");
    $stmt->execute([$openid, $nickname, $avatar]);
    $_SESSION['user_id'] = $pdo->lastInsertId();
    
    header('Location: index.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>微信授权登录</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap');
        body { font-family: 'Outfit', 'Microsoft YaHei', sans-serif; background: #f0f2f5; }
        .glass-card { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.3); }
        .wechat-green { background-color: #07C160; }
    </style>
</head>
<body class="flex items-center justify-center min-h-screen p-6">
    <div class="w-full max-w-sm glass-card rounded-3xl shadow-2xl overflow-hidden p-8 text-center animate-fade-in">
        <div class="mb-6">
            <div class="w-20 h-20 wechat-green rounded-2xl mx-auto flex items-center justify-center shadow-lg mb-4">
                <svg class="w-12 h-12 text-white" fill="currentColor" viewBox="0 0 24 24">
                    <path d="M8.3 14.7c-.5 0-1 .1-1.5.1-.4.2-.6.4-.6.7 0 .3.2.5.6.7.4.2 1 .3 1.5.3.5 0 1-.1 1.5-.3.4-.2.6-.4.6-.7 0-.3-.2-.5-.6-.7-.5-.1-1-.1-1.5-.1zm4.8-2c-.7 0-1.4.1-2 .4-.6.3-.9.7-.9 1.2 0 .5.3.9.9 1.2.6.3 1.2.4 2 .4.7 0 1.4-.1 2-.4.6-.3.9-.7.9-1.2 0-.5-.3-.9-.9-1.2-.6-.3-1.3-.4-2-.4zM24 10.3c0-4.6-5.4-8.3-12-8.3S0 5.7 0 10.3c0 2.5 1.6 4.8 4.3 6.3l-1.1 3.3 3.9-1.9c1.5.4 3.2.6 4.9.6 1.1 0 2.1-.1 3.1-.4-1.2-.9-2-2.3-2-3.8 0-4.1 4.9-7.4 10.9-7.4h.9c0-.2 0-.3 0-.4zm-8.8 8c0 3.5 4.3 6.3 9.7 6.3 1.3 0 2.6-.2 3.8-.7l3.1 1.5-.9-2.7c2-1.3 3.2-3.2 3.2-5.3-.2-3.6-4.4-6.3-9.7-6.3S15.2 14.8 15.2 18.3z"/>
                </svg>
            </div>
            <h1 class="text-2xl font-bold text-gray-800">授权登录</h1>
            <p class="text-sm text-gray-500 mt-2">申请获取您的微信名称和头像</p>
        </div>

        <form method="POST" class="space-y-4">
            <div class="text-left">
                <label class="block text-sm font-medium text-gray-700 ml-1 mb-1">模拟昵称</label>
                <input type="text" name="nickname" placeholder="微信昵称" class="w-full px-4 py-3 rounded-xl border-none ring-1 ring-gray-200 focus:ring-2 focus:ring-green-500 outline-none bg-white/50">
            </div>
            
            <button type="submit" name="simulate_login" class="w-full wechat-green text-white py-3.5 rounded-xl font-semibold shadow-lg shadow-green-200 hover:brightness-105 active:scale-95 transition-all">
                允许微信授权
            </button>
            
            <p class="text-xs text-gray-400">授权即代表同意《用户协议》</p>
        </form>
    </div>
</body>
</html>
