<?php
require_once 'auth.php';
check_auth();
$user_info = get_logged_user($pdo);

// 获取视频列表及其进度
$stmt = $pdo->query("SELECT v.*, r.is_passed FROM videos v LEFT JOIN quiz_records r ON v.id = r.video_id AND r.user_id = " . $user_info['id']);
$videos = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>视频答题系统</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .video-card { transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1); }
        .video-card:hover { transform: translateY(-5px); }
        .gradient-text { background: linear-gradient(135deg, #07C160 0%, #10b981 100%); -webkit-background-clip: text; -webkit-text-fill-color: transparent; }
    </style>
</head>
<body class="bg-slate-50 min-h-screen pb-24">
    <!-- Header -->
    <header class="bg-white/80 backdrop-blur-md sticky top-0 z-50 border-b border-gray-100 px-6 py-4 flex items-center justify-between">
        <h1 class="text-xl font-bold gradient-text">智学视频</h1>
        <div class="flex items-center gap-3 bg-gray-100 px-3 py-1.5 rounded-full">
            <img src="<?php echo htmlspecialchars($user_info['avatar']); ?>" class="w-6 h-6 rounded-full">
            <span class="text-sm font-medium text-gray-700"><?php echo htmlspecialchars($user_info['nickname']); ?></span>
        </div>
    </header>

    <main class="p-6 max-w-lg mx-auto space-y-6">
        <div class="space-y-2">
            <h2 class="text-2xl font-bold text-gray-800">精选视频</h2>
            <p class="text-gray-500 text-sm">观看视频并完成挑战，提升您的技能</p>
        </div>

        <?php if (empty($videos)): ?>
            <div class="text-center py-20">
                <div class="bg-gray-200 w-20 h-20 rounded-full flex items-center justify-center mx-auto mb-4">
                    <i data-lucide="video-off" class="text-gray-400"></i>
                </div>
                <p class="text-gray-400">暂无视频，请在后台上传</p>
                <a href="admin/index.php" class="text-green-600 text-sm font-medium mt-2 inline-block underline">去后台管理</a>
            </div>
        <?php else: ?>
            <div class="grid gap-6">
                <?php foreach ($videos as $video): ?>
                    <a href="watch.php?id=<?php echo $video['id']; ?>" class="video-card bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden flex flex-col group">
                        <div class="aspect-video bg-gray-900 relative">
                            <!-- Placeholder Image for Video -->
                            <img src="assets/placeholder.png" class="w-full h-full object-cover opacity-80 group-hover:scale-105 transition-transform duration-500">
                            <div class="absolute inset-0 flex items-center justify-center">
                                <div class="w-14 h-14 bg-white/20 backdrop-blur-sm rounded-full flex items-center justify-center group-hover:bg-white/40 transition-colors">
                                    <i data-lucide="play" class="text-white fill-current translate-x-0.5"></i>
                                </div>
                            </div>
                            <?php if ($video['is_passed']): ?>
                                <div class="absolute top-4 right-4 bg-green-500 text-white text-xs px-2 py-1 rounded-lg flex items-center gap-1 shadow-lg">
                                    <i data-lucide="check-circle-2" class="w-3 h-3"></i> 已通过
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-5 flex justify-between items-center">
                            <div>
                                <h3 class="font-bold text-gray-800 text-lg"><?php echo htmlspecialchars($video['title']); ?></h3>
                                <p class="text-sm text-gray-400 mt-1 flex items-center gap-1">
                                    <i data-lucide="clock" class="w-3 h-3"></i> 答题挑战: 2题
                                </p>
                            </div>
                            <i data-lucide="chevron-right" class="text-gray-300"></i>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </main>

    <!-- Bottom Nav -->
    <nav class="fixed bottom-0 left-0 right-0 bg-white border-t border-gray-100 px-10 py-4 flex justify-around items-center">
        <a href="index.php" class="flex flex-col items-center gap-1 text-green-600">
            <i data-lucide="home" class="w-6 h-6"></i>
            <span class="text-[10px] font-bold">首页</span>
        </a>
        <a href="profile.php" class="flex flex-col items-center gap-1 text-gray-400">
            <i data-lucide="user" class="w-6 h-6"></i>
            <span class="text-[10px] font-medium">我的</span>
        </a>
    </nav>

    <script>
        lucide.createIcons();
    </script>
</body>
</html>
