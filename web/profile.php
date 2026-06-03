<?php
require_once 'auth.php';
check_auth();
$user_info = get_logged_user($pdo);

// 获取用户统计
$stmt = $pdo->prepare("SELECT COUNT(*) FROM quiz_records WHERE user_id = ? AND is_passed = 1");
$stmt->execute([$user_info['id']]);
$passed_count = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM videos");
$total_videos = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>个人中心</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .profile-card { background: linear-gradient(135deg, #07C160 0%, #10b981 100%); }
    </style>
</head>
<body class="bg-slate-50 min-h-screen pb-24">
    <!-- Header -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-gray-100 px-6 py-4">
        <h1 class="text-xl font-bold text-gray-800">个人中心</h1>
    </header>

    <main class="p-6 max-w-lg mx-auto space-y-6">
        <!-- User Info Card -->
        <div class="profile-card rounded-[2.5rem] p-8 text-white shadow-xl shadow-green-100 relative overflow-hidden">
            <div class="relative z-10 flex items-center gap-5">
                <img src="<?php echo htmlspecialchars($user_info['avatar']); ?>" class="w-20 h-20 rounded-full border-4 border-white/30 shadow-lg">
                <div>
                    <h2 class="text-2xl font-bold"><?php echo htmlspecialchars($user_info['nickname']); ?></h2>
                    <p class="text-white/70 text-sm mt-1">WeChat User ID: <?php echo substr($user_info['openid'], 0, 8); ?>...</p>
                </div>
            </div>
            <!-- Decorative circles -->
            <div class="absolute -right-10 -bottom-10 w-40 h-40 bg-white/10 rounded-full"></div>
            <div class="absolute -right-5 -top-5 w-20 h-20 bg-white/5 rounded-full"></div>
        </div>

        <!-- Stats Grid -->
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                <p class="text-gray-400 text-xs font-bold uppercase tracking-wider mb-2">已通过课程</p>
                <div class="flex items-end gap-2">
                    <span class="text-3xl font-black text-gray-800"><?php echo $passed_count; ?></span>
                    <span class="text-gray-400 text-sm mb-1">/ <?php echo $total_videos; ?></span>
                </div>
            </div>
            <div class="bg-white p-6 rounded-3xl border border-gray-100 shadow-sm">
                <p class="text-gray-400 text-xs font-bold uppercase tracking-wider mb-2">学习进度</p>
                <div class="flex items-end gap-2">
                    <span class="text-3xl font-black text-gray-800"><?php echo $total_videos > 0 ? round(($passed_count / $total_videos) * 100) : 0; ?></span>
                    <span class="text-gray-400 text-sm mb-1">%</span>
                </div>
            </div>
        </div>

        <!-- Menu List -->
        <div class="bg-white rounded-[2rem] border border-gray-100 shadow-sm overflow-hidden">
            <a href="index.php" class="flex items-center justify-between p-5 hover:bg-gray-50 transition-colors group">
                <div class="flex items-center gap-4">
                    <div class="w-10 h-10 bg-blue-50 text-blue-500 rounded-xl flex items-center justify-center">
                        <i data-lucide="book-open" class="w-5 h-5"></i>
                    </div>
                    <span class="font-bold text-gray-700">我的课程</span>
                </div>
                <i data-lucide="chevron-right" class="text-gray-300 group-hover:text-gray-400 transition-colors"></i>
            </a>
        </div>

        <a href="login.php?action=logout" class="block w-full text-center py-5 bg-gray-100 text-gray-500 font-bold rounded-3xl hover:bg-red-50 hover:text-red-500 transition-all">
            退出登录
        </a>
    </main>

    <!-- Bottom Nav -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 px-10 py-4 flex justify-around items-center">
        <a href="index.php" class="flex flex-col items-center gap-1 text-gray-400">
            <i data-lucide="home" class="w-6 h-6"></i>
            <span class="text-[10px] font-medium">首页</span>
        </a>
        <a href="profile.php" class="flex flex-col items-center gap-1 text-green-600">
            <i data-lucide="user" class="w-6 h-6"></i>
            <span class="text-[10px] font-bold">我的</span>
        </a>
    </nav>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
