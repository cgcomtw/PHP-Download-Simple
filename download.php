<?php
// PHP5 相容
$DATA_DIR = __DIR__ . '/data';   // 伺服器路徑
$DATA_URL = 'data';              // 瀏覽器可存取的相對 URL 路徑

$SECTIONS = array(
    'images' => array(
        'title' => '圖片（PNG / JPG）',
        'exts'  => array('png','jpg','jpeg')
    ),
    'word'   => array(
        'title' => 'Word 文件（.doc / .docx）',
        'exts'  => array('doc','docx')
    ),
    'pdf'    => array(
        'title' => 'PDF 文件',
        'exts'  => array('pdf')
    ),
    'zip'    => array(
        'title' => 'ZIP 壓縮檔',
        'exts'  => array('zip')
    ),
);

function h($s){
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

function human_filesize($bytes, $decimals = 2) {
    if ($bytes < 1024) return $bytes . ' B';
    $units = array('KB','MB','GB','TB','PB');
    $factor = floor((strlen($bytes) - 1) / 3);
    return sprintf("%.{$decimals}f", $bytes / pow(1024, $factor)) . ' ' . $units[$factor-1];
}

function list_files_by_exts($dir, $exts){
    $out = array();
    if (!is_dir($dir)) return $out;
    $dh = opendir($dir);
    if ($dh === false) return $out;

    while (($file = readdir($dh)) !== false) {
        if ($file === '.' || $file === '..') continue;
        $full = $dir . DIRECTORY_SEPARATOR . $file;
        if (!is_file($full)) continue;
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if (in_array($ext, $exts)) $out[] = $file;
    }
    closedir($dh);
    natcasesort($out);
    return array_values($out);
}

function build_file_url($baseUrl, $filename){
    return rtrim($baseUrl,'/') . '/' . rawurlencode($filename);
}

// 準備各分區清單
$filesBySection = array();
foreach ($SECTIONS as $key => $cfg) {
    $filesBySection[$key] = list_files_by_exts($DATA_DIR, $cfg['exts']);
}

header('Content-Type: text/html; charset=UTF-8');
?><!DOCTYPE html>
<html lang="zh-Hant">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>資料下載清單</title>
<style>
    :root {
        --bg: #0f1220;
        --panel: #171a2b;
        --text: #e7e9f1;
        --muted: #aab0c0;
        --accent: #7aa2ff;
        --link: #9db3ff;
        --border: #22263a;
    }
    * { box-sizing: border-box; }
    body {
        margin: 0;
        font-family: -apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,Inter,"Noto Sans TC","PingFang TC","Heiti TC",Arial,sans-serif;
        background: radial-gradient(1000px 600px at 20% -10%, #1b2140 0%, var(--bg) 60%) fixed;
        color: var(--text);
        line-height: 1.6;
    }
    .wrap {
        max-width: 1100px;
        margin: 48px auto;
        padding: 0 24px;
    }
    header h1 { margin: 0 0 8px 0; font-size: 28px; letter-spacing: .5px; }
    header p  { margin: 0 0 24px 0; color: var(--muted); font-size: 14px; }
    .section {
        background: rgba(23,26,43,.75);
        border: 1px solid var(--border);
        border-radius: 14px;
        margin: 18px 0 26px;
        overflow: hidden;
        box-shadow: 0 8px 30px rgba(0,0,0,.25);
    }
    .section__title {
        margin: 0; padding: 14px 18px; font-size: 18px; font-weight: 600;
        background: linear-gradient(0deg, rgba(255,255,255,.02), rgba(255,255,255,.06));
        border-bottom: 1px solid var(--border);
    }
    .empty { padding: 16px 18px 20px; color: var(--muted); font-size: 14px; }
    .list { display: grid; grid-template-columns: 1fr; }
    .item {
        display: flex; align-items: center; justify-content: space-between;
        padding: 12px 18px; border-bottom: 1px dashed rgba(255,255,255,.07);
    }
    .item:last-child { border-bottom: 0; }
    .left { min-width: 0; }
    .name {
        display: inline-block; max-width: 100%;
        color: var(--link); text-decoration: none; word-break: break-all;
    }
    .name:hover { text-decoration: underline; }
    .meta { white-space: nowrap; color: var(--muted); font-size: 12px; margin-left: 14px; }
    .right { display: flex; align-items: center; gap: 14px; color: var(--muted); font-size: 12px; }
    .badge { border: 1px solid var(--border); padding: 2px 8px; border-radius: 999px; font-size: 11px; letter-spacing: .3px; color: var(--muted); }
    footer { color: var(--muted); font-size: 12px; text-align: center; padding: 32px 0 16px; }
    @media (min-width: 720px) { .list { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<div class="wrap">
    <header>
        <h1>資料下載清單</h1>
        <p>自動列出 <code>/data</code> 資料夾內符合格式的檔案。圖片會直接於本分頁開啟；其餘類型提供下載。</p>
    </header>

    <?php foreach ($SECTIONS as $key => $cfg): $files = isset($filesBySection[$key]) ? $filesBySection[$key] : array(); ?>
    <section class="section">
        <h2 class="section__title"><?php echo h($cfg['title']); ?></h2>
        <?php if (empty($files)): ?>
            <div class="empty">目前沒有可顯示的檔案。</div>
        <?php else: ?>
            <div class="list">
                <?php foreach ($files as $fname):
                    $full  = $DATA_DIR . DIRECTORY_SEPARATOR . $fname;
                    $url   = build_file_url($DATA_URL, $fname);
                    $size  = @filesize($full);
                    $ext   = strtolower(pathinfo($fname, PATHINFO_EXTENSION));
                    $dispSize = $size !== false ? human_filesize($size, 2) : '-';
                    $badge = strtoupper($ext);

                    // 圖片：同分頁開啟（不加 download）
                    // 其他：保留 download 屬性以利下載
                    $isImageSection = ($key === 'images');
                ?>
                <div class="item">
                    <div class="left">
                        <?php if ($isImageSection): ?>
                            <a class="name" href="<?php echo h($url); ?>"><?php echo h($fname); ?></a>
                        <?php else: ?>
                            <a class="name" href="<?php echo h($url); ?>" download><?php echo h($fname); ?></a>
                        <?php endif; ?>
                        <span class="meta">（<?php echo h($dispSize); ?>）</span>
                    </div>
                    <div class="right">
                        <span class="badge"><?php echo h($badge); ?></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
    <?php endforeach; ?>

    <footer>網頁內容僅供教學使用</footer>
</div>
</body>
</html>
