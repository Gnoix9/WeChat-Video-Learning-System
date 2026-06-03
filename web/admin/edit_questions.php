<?php
require_once '../db.php';
$video_id = $_GET['id'];

// 处理提交
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->prepare("DELETE FROM questions WHERE video_id = ?")->execute([$video_id]);
    
    for ($i = 1; $i <= 2; $i++) {
        $type = $_POST["q{$i}_type"];
        $text = $_POST["q{$i}_text"];
        
        if ($type === 'choice') {
            $stmt = $pdo->prepare("INSERT INTO questions (video_id, question_type, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, 'choice', ?, ?, ?, ?, ?, ?)");
            $stmt->execute([
                $video_id,
                $text,
                $_POST["q{$i}_a"],
                $_POST["q{$i}_b"],
                $_POST["q{$i}_c"],
                $_POST["q{$i}_d"],
                $_POST["q{$i}_ans_choice"]
            ]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO questions (video_id, question_type, question_text, option_a, option_b, option_c, option_d, correct_option) VALUES (?, 'essay', ?, '', '', '', '', ?)");
            $stmt->execute([
                $video_id,
                $text,
                $_POST["q{$i}_ans_essay"]
            ]);
        }
    }
    $msg = "题目配置保存成功";
}

$video = $pdo->prepare("SELECT * FROM videos WHERE id = ?");
$video->execute([$video_id]);
$video = $video->fetch();

$stmt = $pdo->prepare("SELECT * FROM questions WHERE video_id = ? ORDER BY id ASC");
$stmt->execute([$video_id]);
$qs = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>编辑题目 - <?php echo $video['title']; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/lucide@latest"></script>
    <style>
        .type-pill { transition: all 0.2s; cursor: pointer; }
        .type-input:checked + .type-pill { background: #07C160; color: white; border-color: #07C160; }
    </style>
</head>
<body class="bg-slate-50 p-6 md:p-12">
    <div class="max-w-3xl mx-auto">
        <header class="mb-10 flex items-center justify-between">
            <div>
                <a href="index.php" class="text-xs text-gray-400 flex items-center gap-1 mb-2 hover:text-gray-600 transition-colors">
                    <i data-lucide="chevron-left" class="w-3 h-3"></i> 返回列表
                </a>
                <h2 class="text-2xl font-bold text-gray-800">自定义题目配置</h2>
                <p class="text-sm text-gray-500">您可以自由选择单选题或问答题</p>
            </div>
            <i data-lucide="settings-2" class="text-gray-200 w-12 h-12"></i>
        </header>

        <?php if(isset($msg)): ?>
            <div class="bg-green-500 text-white p-4 rounded-2xl mb-8 flex items-center gap-3 shadow-lg shadow-green-200">
                <i data-lucide="check-circle"></i> <?php echo $msg; ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-10">
            <?php for ($i = 1; $i <= 2; $i++): 
                $q = $qs[$i-1] ?? null;
                $type = $q ? $q['question_type'] : ($i == 1 ? 'choice' : 'essay');
            ?>
            <div class="bg-white p-8 rounded-[2.5rem] shadow-sm border border-gray-100">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-8">
                    <div class="flex items-center gap-3">
                        <span class="w-8 h-8 rounded-full bg-gray-900 text-white flex items-center justify-center font-bold text-xs"><?php echo $i; ?></span>
                        <h3 class="font-bold text-gray-700">题目 <?php echo $i; ?></h3>
                    </div>
                    
                    <div class="flex bg-gray-100 p-1 rounded-xl">
                        <label class="relative">
                            <input type="radio" name="q<?php echo $i; ?>_type" value="choice" class="type-input hidden" <?php echo $type == 'choice' ? 'checked' : ''; ?> onchange="toggleType(<?php echo $i; ?>, 'choice')">
                            <div class="type-pill px-4 py-1.5 rounded-lg text-xs font-bold border border-transparent text-gray-500">单选题</div>
                        </label>
                        <label class="relative">
                            <input type="radio" name="q<?php echo $i; ?>_type" value="essay" class="type-input hidden" <?php echo $type == 'essay' ? 'checked' : ''; ?> onchange="toggleType(<?php echo $i; ?>, 'essay')">
                            <div class="type-pill px-4 py-1.5 rounded-lg text-xs font-bold border border-transparent text-gray-500">问答题</div>
                        </label>
                    </div>
                </div>

                <div class="space-y-6">
                    <div>
                        <label class="block text-xs font-bold text-gray-400 mb-2 uppercase">题目内容</label>
                        <textarea name="q<?php echo $i; ?>_text" placeholder="请输入考核问题..." class="w-full bg-gray-50 p-4 rounded-2xl outline-none ring-1 ring-gray-100 focus:ring-2 focus:ring-green-500 transition-all" required><?php echo $q ? htmlspecialchars($q['question_text']) : ''; ?></textarea>
                    </div>

                    <!-- Choice Fields -->
                    <div id="q<?php echo $i; ?>_choice_fields" class="<?php echo $type == 'choice' ? '' : 'hidden'; ?> space-y-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <?php foreach(['a','b','c','d'] as $opt): ?>
                            <div class="flex items-center gap-3 bg-gray-50 rounded-xl px-4 py-1 ring-1 ring-gray-100">
                                <span class="font-bold text-gray-300"><?php echo strtoupper($opt); ?></span>
                                <input type="text" name="q<?php echo $i; ?>_<?php echo $opt; ?>" value="<?php echo $q ? htmlspecialchars($q['option_'.$opt]) : ''; ?>" placeholder="输入选项内容" class="bg-transparent w-full py-3 outline-none text-sm">
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="pt-2">
                            <label class="block text-xs font-bold text-gray-400 mb-3 uppercase tracking-wider">设定正确选项</label>
                            <div class="flex gap-3">
                                <?php foreach(['A','B','C','D'] as $opt): ?>
                                <label class="flex-1 cursor-pointer">
                                    <input type="radio" name="q<?php echo $i; ?>_ans_choice" value="<?php echo $opt; ?>" <?php echo ($q && $q['correct_option'] == $opt) ? 'checked' : ''; ?> class="peer hidden">
                                    <div class="text-center py-3 rounded-xl border-2 border-gray-100 text-gray-400 peer-checked:border-green-500 peer-checked:bg-green-50 peer-checked:text-green-600 font-black transition-all text-sm"><?php echo $opt; ?></div>
                                </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Essay Fields -->
                    <div id="q<?php echo $i; ?>_essay_fields" class="<?php echo $type == 'essay' ? '' : 'hidden'; ?>">
                        <label class="block text-xs font-bold text-gray-400 mb-2 uppercase">参考/自动匹配答案</label>
                        <input type="text" name="q<?php echo $i; ?>_ans_essay" value="<?php echo ($q && $type == 'essay') ? htmlspecialchars($q['correct_option']) : ''; ?>" placeholder="用户答案包含此文字即判定通过" class="w-full bg-gray-50 p-4 rounded-2xl outline-none ring-1 ring-gray-100 focus:ring-2 focus:ring-green-500 transition-all">
                    </div>
                </div>
            </div>
            <?php endfor; ?>

            <button type="submit" class="w-full bg-gray-900 text-white py-5 rounded-[2.5rem] font-bold shadow-2xl shadow-gray-200 hover:scale-[1.01] active:scale-95 transition-all text-lg">保存配置</button>
        </form>
    </div>

    <script>
        function toggleType(index, type) {
            const choiceFields = document.getElementById(`q${index}_choice_fields`);
            const essayFields = document.getElementById(`q${index}_essay_fields`);
            if (type === 'choice') {
                choiceFields.classList.remove('hidden');
                essayFields.classList.add('hidden');
            } else {
                choiceFields.classList.add('hidden');
                essayFields.classList.remove('hidden');
            }
        }
        lucide.createIcons();
    </script>
</body>
</html>
