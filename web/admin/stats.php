<?php
require_once '../db.php';

$query = "SELECT r.*, u.nickname, u.avatar, v.title as video_title 
          FROM quiz_records r 
          JOIN users u ON r.user_id = u.id 
          JOIN videos v ON r.video_id = v.id 
          ORDER BY r.updated_at DESC";
$records = $pdo->query($query)->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>答题统计 - 后台管理</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50 flex min-h-screen">
    <!-- Sidebar -->
    <aside class="w-64 bg-gray-900 text-white p-6 hidden md:block">
        <h1 class="text-xl font-bold mb-10 flex items-center gap-2">智学管理</h1>
        <nav class="space-y-4">
            <a href="index.php" class="flex items-center gap-3 p-3 text-gray-400 hover:text-white transition-colors">
                <i data-lucide="video" class="w-5 h-5"></i> 视频管理
            </a>
            <a href="stats.php" class="flex items-center gap-3 p-3 bg-green-600 rounded-xl text-white">
                <i data-lucide="bar-chart-3" class="w-5 h-5"></i> 答题统计
            </a>
        </nav>
    </aside>

    <main class="flex-1 p-8">
        <header class="mb-10">
            <h2 class="text-3xl font-bold text-gray-800">学习进度与答题统计</h2>
            <p class="text-gray-500">实时查看学员的观看时长与考核结果</p>
        </header>

        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">学员</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">考核视频</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">累计观看时长</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">剩余重答机会</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">状态</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase text-right">最后更新</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php if (empty($records)): ?>
                        <tr><td colspan="6" class="px-6 py-10 text-center text-gray-400">暂无学习记录</td></tr>
                    <?php endif; ?>
                    <?php foreach($records as $r): ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <img src="<?php echo htmlspecialchars($r['avatar']); ?>" class="w-8 h-8 rounded-full">
                                <span class="font-bold text-gray-700"><?php echo htmlspecialchars($r['nickname']); ?></span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-sm text-gray-600"><?php echo htmlspecialchars($r['video_title']); ?></td>
                        <td class="px-6 py-4 font-mono text-sm">
                            <?php 
                                $sec = $r['viewing_time'];
                                echo floor($sec/60)."分 ".($sec%60)."秒"; 
                            ?>
                        </td>
                        <td class="px-6 py-4">
                            <span class="font-bold <?php echo $r['attempts_left'] <= 0 ? 'text-red-500' : 'text-gray-700'; ?>">
                                <?php echo $r['attempts_left']; ?> 次
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            <?php if($r['is_passed']): ?>
                                <span class="flex items-center gap-1 text-green-600 font-bold text-xs">
                                    <i data-lucide="check-circle-2" class="w-3 h-3"></i> 已通过
                                </span>
                            <?php else: ?>
                                <span class="flex items-center gap-1 text-orange-500 font-bold text-xs">
                                    <i data-lucide="help-circle" class="w-3 h-3"></i> 未通过
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-4 text-right text-xs text-gray-400"><?php echo $r['updated_at']; ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
    <script>lucide.createIcons();</script>
</body>
</html>
