<?php
require_once '../db.php';
// 后台统计数据
$stats = $pdo->query("SELECT COUNT(*) as total_users FROM users")->fetch();
$video_count = $pdo->query("SELECT COUNT(*) as count FROM videos")->fetch();
$pass_rate = $pdo->query("SELECT (SUM(is_passed)/COUNT(*))*100 as rate FROM quiz_records")->fetch();

$videos = $pdo->query("SELECT * FROM videos ORDER BY created_at DESC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>后台管理 - 视频答题系统</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
</head>
<body class="bg-gray-50 flex min-h-screen">
    <!-- Sidebar -->
    <aside class="w-64 bg-gray-900 text-white p-6 hidden md:block">
        <h1 class="text-xl font-bold mb-10 flex items-center gap-2">
            <i data-lucide="layout-dashboard" class="text-green-500"></i> 管理控制台
        </h1>
        <nav class="space-y-4">
            <a href="index.php" class="flex items-center gap-3 p-3 bg-green-600 rounded-xl text-white">
                <i data-lucide="video" class="w-5 h-5"></i> 视频管理
            </a>
            <a href="stats.php" class="flex items-center gap-3 p-3 text-gray-400 hover:text-white transition-colors">
                <i data-lucide="bar-chart-3" class="w-5 h-5"></i> 答题统计
            </a>
            <div class="pt-10">
                <a href="../index.php" class="flex items-center gap-3 p-3 text-gray-500 hover:text-gray-300 text-sm">
                    <i data-lucide="external-link" class="w-4 h-4"></i> 查看主站
                </a>
            </div>
        </nav>
    </aside>

    <!-- Main -->
    <main class="flex-1 p-8">
        <header class="flex justify-between items-center mb-10">
            <div>
                <h2 class="text-3xl font-bold text-gray-800">视频库管理</h2>
                <p class="text-gray-500">上传视频并配置对应的考核题目</p>
            </div>
            <button onclick="document.getElementById('uploadModal').classList.remove('hidden')" class="bg-gray-900 text-white px-6 py-3 rounded-xl font-bold flex items-center gap-2 hover:bg-gray-800 transition-all shadow-lg">
                <i data-lucide="plus" class="w-5 h-5"></i> 新增视频
            </button>
        </header>

        <!-- Message Alerts -->
        <?php if(isset($_GET['msg'])): ?>
            <div class="mb-8 p-4 rounded-2xl flex items-center justify-between <?php 
                echo $_GET['msg'] === 'success' ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700'; 
            ?>">
                <span class="text-sm font-bold">
                    <?php 
                        switch($_GET['msg']) {
                            case 'success': echo "操作成功！视频已发布。"; break;
                            case 'size_error': echo "上传失败：视频文件超过 50MB 限制。"; break;
                            case 'upload_failed': echo "上传失败：服务器接收文件出错 (错误码 {$_GET['error']})。"; break;
                            default: echo "发生未知错误，请重试。";
                        }
                    ?>
                </span>
                <button onclick="location.href='index.php'"><i data-lucide="x" class="w-4 h-4"></i></button>
            </div>
        <?php endif; ?>

        <!-- Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-10">
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                <p class="text-gray-400 text-sm mb-1">总学员数</p>
                <h4 class="text-2xl font-black text-gray-800"><?php echo $stats['total_users']; ?></h4>
            </div>
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                <p class="text-gray-400 text-sm mb-1">在线课程</p>
                <h4 class="text-2xl font-black text-gray-800"><?php echo $video_count['count']; ?></h4>
            </div>
            <div class="bg-white p-6 rounded-3xl shadow-sm border border-gray-100">
                <p class="text-gray-400 text-sm mb-1">总体通过率</p>
                <h4 class="text-2xl font-black text-green-600"><?php echo round($pass_rate['rate'], 1); ?>%</h4>
            </div>
        </div>

        <!-- Video Table -->
        <div class="bg-white rounded-3xl shadow-sm border border-gray-100 overflow-hidden">
            <table class="w-full text-left">
                <thead class="bg-gray-50 border-b border-gray-100">
                    <tr>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">视频标题</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">快进限制</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase">题目状态</th>
                        <th class="px-6 py-4 text-xs font-bold text-gray-400 uppercase text-right">操作</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    <?php foreach($videos as $v): 
                        $q_stmt = $pdo->prepare("SELECT COUNT(*) FROM questions WHERE video_id = ?");
                        $q_stmt->execute([$v['id']]);
                        $q_count = $q_stmt->fetchColumn();
                    ?>
                    <tr class="hover:bg-gray-50 transition-colors">
                        <td class="px-6 py-6 font-bold text-gray-700"><?php echo htmlspecialchars($v['title']); ?></td>
                        <td class="px-6 py-6">
                            <?php if($v['allow_seek']): ?>
                                <span class="bg-blue-50 text-blue-600 text-[10px] px-2 py-1 rounded-full font-bold">允许快进</span>
                            <?php else: ?>
                                <span class="bg-red-50 text-red-600 text-[10px] px-2 py-1 rounded-full font-bold">禁用快进</span>
                            <?php endif; ?>
                        </td>
                        <td class="px-6 py-6">
                            <span class="<?php echo $q_count>=2 ? 'text-green-500' : 'text-orange-500'; ?> text-sm font-medium">
                                <?php echo $q_count; ?>/2 道题
                            </span>
                        </td>
                        <td class="px-6 py-6 text-right space-x-3">
                            <a href="edit_questions.php?id=<?php echo $v['id']; ?>" class="<?php echo $q_count < 2 ? 'bg-orange-500 text-white' : 'text-green-600 border border-green-600'; ?> px-4 py-2 rounded-lg font-bold text-xs hover:opacity-80 transition-all">
                                <?php echo $q_count < 2 ? '立即设置题目' : '编辑题目'; ?>
                            </a>
                            <button onclick="confirmDelete(<?php echo $v['id']; ?>, '<?php echo addslashes($v['title']); ?>')" class="text-red-400 hover:text-red-600 p-2 inline-flex items-center"><i data-lucide="trash-2" class="w-4 h-4"></i></button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>

    <!-- Delete Confirm Modal -->
    <div id="deleteModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-4">
        <div class="bg-white w-full max-w-sm rounded-[2.5rem] p-8 text-center space-y-6 shadow-2xl animate-in fade-in zoom-in duration-300">
            <div class="w-20 h-20 bg-red-50 text-red-500 rounded-full mx-auto flex items-center justify-center">
                <i data-lucide="trash-2" class="w-10 h-10"></i>
            </div>
            <div>
                <h4 class="text-xl font-bold text-gray-800">确认删除？</h4>
                <p id="deleteVideoTitle" class="text-gray-500 text-sm mt-2 px-4"></p>
                <p class="text-xs text-red-400 mt-1">删除后，与之相关的题目和学员记录也将被永久移除。</p>
            </div>
            <div class="flex gap-3 pt-2">
                <button onclick="hideDeleteModal()" class="flex-1 py-4 bg-gray-100 text-gray-500 font-bold rounded-2xl hover:bg-gray-200 transition-all">取消</button>
                <a id="finalDeleteBtn" href="#" class="flex-1 py-4 bg-red-500 text-white font-bold rounded-2xl shadow-lg shadow-red-100 hover:bg-red-600 transition-all">确定删除</a>
            </div>
        </div>
    </div>

    <!-- Upload Modal -->
    <div id="uploadModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[100] flex items-center justify-center hidden p-4">
        <div class="bg-white w-full max-w-md rounded-3xl shadow-2xl p-8 transform transition-all">
            <div class="flex justify-between items-center mb-6">
                <h3 class="text-xl font-bold">上传新视频</h3>
                <button onclick="document.getElementById('uploadModal').classList.add('hidden')" class="text-gray-400 hover:text-gray-600"><i data-lucide="x"></i></button>
            </div>
            <form action="upload_handler.php" method="POST" enctype="multipart/form-data" class="space-y-6">
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">课程标题</label>
                    <input type="text" name="title" required class="w-full bg-gray-50 rounded-xl p-3 border-none ring-1 ring-gray-200 outline-none focus:ring-2 focus:ring-green-500">
                </div>
                <div>
                    <label class="block text-sm font-bold text-gray-700 mb-2">选择视频文件 <span class="text-xs text-red-500 font-normal">(最大 50MB)</span></label>
                    <input type="file" name="video" accept="video/mp4" required class="block w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-green-50 file:text-green-700 hover:file:bg-green-100">
                </div>
                <div class="flex items-center gap-2">
                    <input type="checkbox" name="allow_seek" id="allow_seek" class="w-4 h-4 text-green-600 rounded">
                    <label for="allow_seek" class="text-sm font-medium text-gray-700">允许用户快进视频</label>
                </div>
                <button type="submit" class="w-full bg-green-500 text-white py-4 rounded-xl font-bold shadow-lg shadow-green-200 hover:bg-green-600 transition-all">立即发布</button>
            </form>
        </div>
    </div>

    <script>
        function confirmDelete(id, title) {
            document.getElementById('deleteVideoTitle').innerText = `您正在尝试删除：“${title}”`;
            document.getElementById('finalDeleteBtn').href = `delete_video.php?id=${id}`;
            document.getElementById('deleteModal').classList.remove('hidden');
        }
        function hideDeleteModal() {
            document.getElementById('deleteModal').classList.add('hidden');
        }
        lucide.createIcons();
    </script>
</body>
</html>
