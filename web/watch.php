<?php
require_once 'auth.php';
check_auth();
$user_info = get_logged_user($pdo);

$video_id = $_GET['id'] ?? null;
if (!$video_id) { header('Location: index.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM videos WHERE id = ?");
$stmt->execute([$video_id]);
$video = $stmt->fetch();
if (!$video) { header('Location: index.php'); exit(); }

$stmt = $pdo->prepare("SELECT * FROM questions WHERE video_id = ? ORDER BY id ASC");
$stmt->execute([$video_id]);
$questions = $stmt->fetchAll();

$stmt = $pdo->prepare("SELECT * FROM quiz_records WHERE user_id = ? AND video_id = ?");
$stmt->execute([$user_info['id'], $video_id]);
$record = $stmt->fetch();
if (!$record) {
    $stmt = $pdo->prepare("INSERT INTO quiz_records (user_id, video_id, attempts_left) VALUES (?, ?, 2)");
    $stmt->execute([$user_info['id'], $video_id]);
    $record = ['attempts_left' => 2, 'is_passed' => 0, 'viewing_time' => 0];
}
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo htmlspecialchars($video['title']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .option-btn { transition: all 0.2s; border: 2px solid transparent; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.02); }
        .option-btn.selected { border-color: #07C160; background: #f0fdf4; color: #07C160; }
        .inner-bullet { width: 18px; height: 18px; border-radius: 50%; border: 2px solid #cbd5e1; display: flex; align-items: center; justify-content: center; position: relative; transition: all 0.2s; flex-shrink: 0; }
        .option-btn.selected .inner-bullet { border-color: #07C160; }
        .option-btn.selected .inner-bullet::after { content: ''; width: 8px; height: 8px; background: #07C160; border-radius: 50%; position: absolute; }
        .locked-quiz { opacity: 0.5; pointer-events: none; filter: grayscale(1); }
        video { border-radius: 12px; }
        .option-label { width: 24px; height: 24px; display: flex; align-items: center; justify-content: center; background: #f1f5f9; border-radius: 6px; font-weight: bold; margin-right: 12px; font-size: 12px; transition: all 0.2s; flex-shrink: 0; }
        .option-btn.selected .option-label { background: #07C160; color: white; }
    </style>
</head>
<body class="bg-slate-100 flex flex-col min-h-screen">
    <!-- Header -->
    <header class="bg-white px-6 py-4 flex items-center justify-between border-b border-gray-100 sticky top-0 z-[60]">
        <a href="index.php" class="p-2 -ml-2 text-gray-400"><i data-lucide="chevron-left"></i></a>
        <h2 class="text-sm font-bold text-gray-800 truncate px-4">课程：<?php echo htmlspecialchars($video['title']); ?></h2>
        <div class="w-8"></div>
    </header>

    <main class="flex-1 max-w-xl mx-auto w-full pb-32">
        <!-- Video Section -->
        <div class="p-4 pt-6">
            <div class="relative bg-black rounded-3xl overflow-hidden shadow-2xl ring-4 ring-white aspect-video group">
                <video id="videoPlayer" class="w-full h-full object-contain" playsinline webkit-playsinline <?php echo $video['allow_seek'] ? 'controls' : ''; ?>>
                    <source src="<?php echo htmlspecialchars($video['video_path']); ?>" type="video/mp4">
                    您的浏览器不支持视频播放。
                </video>
                
                <!-- Custom Play Overlay for initial state -->
                <div id="playPlaceholder" class="absolute inset-0 bg-gray-900/40 flex items-center justify-center cursor-pointer group-hover:bg-gray-900/20 transition-all">
                    <div class="w-16 h-16 bg-white/30 backdrop-blur-md rounded-full flex items-center justify-center border border-white/40 shadow-xl">
                        <i data-lucide="play" class="text-white fill-current translate-x-0.5 w-8 h-8"></i>
                    </div>
                </div>

                <?php if (!$video['allow_seek']): ?>
                    <div id="seekWarning" class="absolute top-4 left-0 right-0 text-center opacity-0 pointer-events-none transition-opacity">
                        <span class="bg-red-500/90 text-white text-[10px] px-4 py-1.5 rounded-full shadow-xl font-bold">⚠️ 禁止快进，请完整观看</span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Scrollable Content -->
        <div class="px-6 py-4 space-y-8">
        <div class="space-y-2">
            <h1 class="text-xl font-bold text-gray-800"><?php echo htmlspecialchars($video['title']); ?></h1>
            <div class="flex items-center gap-4 text-xs text-gray-400">
                <span class="flex items-center gap-1"><i data-lucide="book-open" class="w-3 h-3"></i> 2个考核点</span>
                <span class="flex items-center gap-1"><i data-lucide="rotate-ccw" class="w-3 h-3"></i> 剩余 <?php echo $record['attempts_left']; ?> 次重答机会</span>
            </div>
        </div>

        <!-- Quiz Section -->
        <div id="quizContainer" class="<?php echo $record['is_passed'] ? '' : 'locked-quiz'; ?> space-y-10 transition-all duration-700">
            <div id="quizNotice" class="<?php echo $record['is_passed'] ? 'hidden' : ''; ?> bg-orange-50 p-4 rounded-2xl border border-orange-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-orange-100 rounded-full flex items-center justify-center shrink-0">
                    <i data-lucide="lock" class="text-orange-500 w-5 h-5"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-orange-800">题目已锁定</p>
                    <p class="text-xs text-orange-600">请完整看完视频后开启答题挑战</p>
                </div>
            </div>

            <div id="quizPassed" class="<?php echo $record['is_passed'] ? '' : 'hidden'; ?> bg-green-50 p-4 rounded-2xl border border-green-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center shrink-0">
                    <i data-lucide="check-circle-2" class="text-green-500 w-5 h-5"></i>
                </div>
                <div>
                    <p class="text-sm font-bold text-green-800">挑战已通过</p>
                    <p class="text-xs text-green-600">您已经成功完成了本课程的学习</p>
                </div>
            </div>

            <div class="space-y-12">
                <?php foreach($questions as $index => $q): 
                    $type = $q['question_type'] ?? 'choice';
                ?>
                <div class="question-block" data-id="<?php echo $q['id']; ?>" data-type="<?php echo $type; ?>">
                    <h3 class="font-bold text-gray-800 mb-5 flex gap-2">
                        <span class="text-green-600"><?php echo ($index+1); ?>.</span>
                        <?php echo htmlspecialchars($q['question_text']); ?>
                    </h3>

                    <?php if ($type === 'choice'): ?>
                    <div class="grid gap-3">
                        <?php foreach(['a','b','c','d'] as $opt): ?>
                            <button class="option-btn p-4 rounded-2xl flex items-center justify-between text-left" data-value="<?php echo strtoupper($opt); ?>">
                                <div class="flex items-center">
                                    <div class="option-label"><?php echo strtoupper($opt); ?></div>
                                    <span class="font-medium text-sm"><?php echo htmlspecialchars($q['option_'.$opt] ?? ''); ?></span>
                                </div>
                                <div class="inner-bullet"></div>
                            </button>
                        <?php endforeach; ?>
                    </div>
                    <?php else: ?>
                    <textarea class="essay-input w-full bg-white border border-gray-200 p-4 rounded-2xl min-h-[120px] outline-none focus:ring-2 focus:ring-green-500 transition-all shadow-sm text-sm text-gray-700 placeholder:text-gray-300" placeholder="在此输入您的回答..."></textarea>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (!$record['is_passed']): ?>
            <button id="submitQuiz" class="w-full bg-green-500 text-white py-4 rounded-2xl font-bold shadow-xl shadow-green-200 active:scale-95 transition-all">提交验证</button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Warning Modal (Replace alert) -->
    <div id="warningModal" class="fixed inset-0 bg-black/60 backdrop-blur-sm z-[110] hidden flex items-center justify-center p-6">
        <div class="bg-white w-full max-w-sm rounded-3xl p-8 text-center space-y-6 animate-in fade-in zoom-in duration-300">
            <div class="w-16 h-16 bg-orange-100 text-orange-500 rounded-full mx-auto flex items-center justify-center">
                <i data-lucide="alert-circle" class="w-8 h-8"></i>
            </div>
            <h4 class="text-xl font-bold text-gray-800">提示</h4>
            <p id="warningMsg" class="text-gray-500 text-sm px-4">请完成所有题目后再提交</p>
            <button onclick="document.getElementById('warningModal').classList.add('hidden')" class="w-full bg-gray-900 text-white py-3 rounded-xl font-bold">确定</button>
        </div>
    </div>

    <!-- Result Modal -->
    <div id="resultModal" class="fixed inset-0 bg-black/80 backdrop-blur-md z-[100] hidden flex items-center justify-center p-6">
        <div class="bg-white w-full max-w-sm rounded-3xl p-8 text-center space-y-6">
            <div id="resultIcon" class="w-16 h-16 rounded-full mx-auto flex items-center justify-center"></div>
            <h4 id="resultTitle" class="text-2xl font-bold text-gray-800"></h4>
            <p id="resultMsg" class="text-gray-500 text-sm px-4"></p>
            <div class="flex gap-3">
                <button onclick="location.reload()" id="retryBtn" class="flex-1 bg-gray-100 py-3 rounded-xl font-bold text-gray-600 hidden">重试</button>
                <a href="index.php" class="flex-1 bg-green-500 py-3 rounded-xl font-bold text-white uppercase tracking-wider">返回</a>
            </div>
        </div>
    </div>

    <script>
        const video = document.getElementById('videoPlayer');
        const quizContainer = document.getElementById('quizContainer');
        const quizNotice = document.getElementById('quizNotice');
        const playPlaceholder = document.getElementById('playPlaceholder');
        const allowSeek = <?php echo $video['allow_seek']; ?>;

        // Play functionality
        playPlaceholder.addEventListener('click', () => {
            video.play();
            playPlaceholder.style.display = 'none';
        });

        video.addEventListener('play', () => {
            playPlaceholder.style.display = 'none';
        });

        // Progress Lock
        let lastTime = 0;
        let watchTime = 0;
        let isPassed = <?php echo $record['is_passed'] ? 'true' : 'false'; ?>;
        
        // Persistent Watch State (Check if already finished this video in this session)
        const storageKey = 'video_finished_' + <?php echo $video_id; ?>;
        let videoFinished = localStorage.getItem(storageKey) === 'true' || isPassed;

        function unlockQuiz() {
            quizContainer.classList.remove('locked-quiz');
            quizNotice.classList.add('hidden');
        }

        if (videoFinished) {
            unlockQuiz();
        }

        if (!allowSeek && !isPassed) {
            video.addEventListener('timeupdate', () => {
                const current = video.currentTime;
                if (current - lastTime > 1.5) {
                    video.currentTime = lastTime;
                    seekWarning.style.opacity = 1;
                    setTimeout(() => seekWarning.style.opacity = 0, 1500);
                } else {
                    lastTime = current;
                }
            });
        }

        video.addEventListener('ended', () => {
            if (!isPassed) {
                localStorage.setItem(storageKey, 'true');
                unlockQuiz();
                quizContainer.scrollIntoView({ behavior: 'smooth' });
            }
        });

        // Analytics
        setInterval(() => { if(!video.paused) watchTime++; }, 1000);

        // Interaction
        document.querySelectorAll('.option-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const parent = btn.closest('.question-block');
                parent.querySelectorAll('.option-btn').forEach(b => b.classList.remove('selected'));
                btn.classList.add('selected');
            });
        });

        function showWarning(msg) {
            document.getElementById('warningMsg').innerText = msg;
            document.getElementById('warningModal').classList.remove('hidden');
        }

        document.getElementById('submitQuiz')?.addEventListener('click', () => {
            const answers = [];
            let valid = true;
            document.querySelectorAll('.question-block').forEach(block => {
                const type = block.dataset.type;
                if (type === 'choice') {
                    const sel = block.querySelector('.option-btn.selected');
                    if (!sel) valid = false; else answers.push(sel.dataset.value);
                } else {
                    const val = block.querySelector('.essay-input').value.trim();
                    if (!val) valid = false; else answers.push(val);
                }
            });

            if (!valid) { 
                showWarning('请完成所有题目页的内容后再提交验证'); 
                return; 
            }

            fetch('submit_quiz.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ video_id: <?php echo $video_id; ?>, answers: answers, watch_time: watchTime })
            })
            .then(res => res.json())
            .then(data => {
                const modal = document.getElementById('resultModal');
                const title = document.getElementById('resultTitle');
                const msg = document.getElementById('resultMsg');
                const icon = document.getElementById('resultIcon');
                const retryBtn = document.getElementById('retryBtn');

                if (data.status === 'error') {
                    showWarning('抱歉，系统处理考核记录时遇到阻碍，请联系管理员。');
                    return;
                }

                modal.classList.remove('hidden');
                if (data.status === 'success') {
                    icon.className = 'w-16 h-16 bg-green-500 rounded-full mx-auto flex items-center justify-center text-white';
                    icon.innerHTML = '<i data-lucide="check"></i>';
                    title.innerText = '挑战成功';
                    msg.innerText = '恭喜，您已完美通过考核！';
                } else {
                    icon.className = 'w-16 h-16 bg-red-500 rounded-full mx-auto flex items-center justify-center text-white';
                    icon.innerHTML = '<i data-lucide="x"></i>';
                    title.innerText = '未通过考核';
                    msg.innerText = data.message;
                    if (data.attempts_left > 0) retryBtn.classList.remove('hidden');
                }
                lucide.createIcons();
            });
        });

        lucide.createIcons();
    </script>
</body>
</html>
