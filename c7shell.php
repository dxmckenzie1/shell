<?php
session_start();

// كلمة المرور المطلوبة للدخول
$password = '011077999'; 

// التحقق من تسجيل الدخول
if ($password && (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true)) {
    if (isset($_POST['pass']) && $_POST['pass'] === $password) {
        $_SESSION['logged_in'] = true;
    } else {
        // واجهة تسجيل الدخول
        echo '<html><head><title>Login Required</title><style>
            body { background: #0a0a0c; color: #e4e4e7; font-family: monospace; display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; }
            form { background: #121215; border: 1px solid #1f1f23; padding: 2rem; border-radius: 8px; text-align: center; }
            input[type=password] { background: #1a1a1e; border: 1px solid #2a2a2e; color: #fff; padding: 10px; margin-bottom: 10px; width: 100%; }
            input[type=submit] { background: #2a2a2e; color: #fff; border: none; padding: 10px 20px; cursor: pointer; width: 100%; }
            input[type=submit]:hover { background: #3a3a3e; }
        </style></head><body>
        <form method="post">
            <h3>Authorization Required</h3><br>
            <input type="password" name="pass" placeholder="Enter Password" autofocus>
            <input type="submit" value="Login">
        </form></body></html>';
        exit;
    }
}

// --- بداية كود التحكم في الملفات ---

// تحديد الجذر (Root) في المجلد الحالي
$root = __DIR__;
$path = isset($_GET['p']) ? $_GET['p'] : $root;

// التحقق من المسار لضمان عدم الخروج من الـ Root
$real = realpath($path);
if ($real === false || strpos($real, $root) !== 0) {
    $path = $root;
} else {
    $path = $real;
}

$is_file = is_file($path);
$parent = dirname($path);

// ميزة التحميل (Download)
if (isset($_GET['dl'])) {
    $file = $_GET['dl'];
    $real_file = realpath($file);
    if ($real_file !== false && strpos($real_file, $root) === 0 && is_file($real_file)) {
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($real_file).'"');
        readfile($real_file);
        exit;
    }
}

// معالجة الأوامر (Upload, Delete, Rename, Mkdir, Save)
if (isset($_POST['action'])) {
    $action = $_POST['action'];
    
    if ($action == 'upload' && isset($_FILES['file'])) {
        $target = $path . '/' . basename($_FILES['file']['name']);
        if (strpos(realpath(dirname($target)) ?: $target, $root) === 0) {
            move_uploaded_file($_FILES['file']['tmp_name'], $target);
        }
    } elseif ($action == 'delete' && isset($_POST['target'])) {
        $target = $_POST['target'];
        $real_target = realpath($target);
        if ($real_target !== false && strpos($real_target, $root) === 0) {
            if (is_file($real_target)) unlink($real_target);
            elseif (is_dir($real_target)) rmdir($real_target);
        }
    } elseif ($action == 'rename' && isset($_POST['old'], $_POST['new'])) {
        $old = $_POST['old'];
        $real_old = realpath($old);
        if ($real_old !== false && strpos($real_old, $root) === 0) {
            $new = dirname($real_old) . '/' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_POST['new']);
            if (file_exists($real_old)) rename($real_old, $new);
        }
    } elseif ($action == 'mkdir' && isset($_POST['name'])) {
        $folder = $path . '/' . preg_replace('/[^a-zA-Z0-9._-]/', '', $_POST['name']);
        if (!is_dir($folder)) mkdir($folder);
    } elseif ($action == 'save' && isset($_POST['file'], $_POST['content'])) {
        $file = $_POST['file'];
        $real_file = realpath($file);
        if ($real_file !== false && strpos($real_file, $root) === 0 && is_file($real_file)) {
            file_put_contents($real_file, $_POST['content']);
        }
    }
    header('Location: ?p=' . urlencode($path));
    exit;
}

// واجهة التعديل (Editor)
if (isset($_GET['edit'])) {
    $edit_file = $_GET['edit'];
    $real_edit = realpath($edit_file);
    if ($real_edit !== false && strpos($real_edit, $root) === 0 && is_file($real_edit)) {
        $content = htmlspecialchars(file_get_contents($real_edit));
        echo '<html><head><style>body{background:#0a0a0c;color:#fff;font-family:monospace;padding:20px;}textarea{width:100%;height:80vh;background:#121215;color:#fff;border:1px solid #1f1f23;padding:10px;font-family:monospace;}input{background:#2a2a2e;color:#fff;border:none;padding:10px 20px;cursor:pointer;}a{color:#6ea8fe;}</style></head><body>';
        echo '<h3>Editing: '.basename($real_edit).'</h3>';
        echo '<form method="post"><input type="hidden" name="action" value="save"><input type="hidden" name="file" value="'.$real_edit.'"><textarea name="content">'.$content.'</textarea><br><br><input type="submit" value="SAVE CHANGES"></form>';
        echo '<a href="?p='.urlencode(dirname($real_edit)).'">Cancel and Back</a>';
        echo '</body></html>';
        exit;
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Professor File Manager</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { background: #0a0a0c; color: #e4e4e7; font-family: monospace; padding: 2rem; }
        .container { max-width: 1200px; margin: 0 auto; }
        .header { background: #121215; border: 1px solid #1f1f23; padding: 1.5rem; margin-bottom: 1rem; }
        .tools { display: flex; gap: 1rem; margin-bottom: 1rem; }
        .tools form { background: #121215; border: 1px solid #1f1f23; padding: 1rem; flex: 1; }
        input[type=text], input[type=file] { background: #1a1a1e; border: 1px solid #2a2a2e; color: #fff; padding: 8px; width: 100%; margin-bottom: 5px; }
        input[type=submit] { background: #2a2a2e; color: #fff; border: none; padding: 8px; cursor: pointer; width: 100%; }
        table { width: 100%; border-collapse: collapse; background: #121215; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #1f1f23; }
        th { background: #1a1a1e; }
        tr:hover { background: #1a1a1e; }
        a { color: #6ea8fe; text-decoration: none; }
        .actions form { display: inline; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <strong>ROOT:</strong> <?php echo $root; ?><br>
            <strong>PATH:</strong> <?php echo $path; ?><br>
            <a href="?p=<?php echo urlencode($parent); ?>">⬆ Parent Directory</a> | 
            <a href="?logout=1" style="color: #ff6e6e;">Logout</a>
        </div>

        <?php if (!$is_file): ?>
            <div class="tools">
                <form method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="upload">
                    <input type="file" name="file" required>
                    <input type="submit" value="UPLOAD">
                </form>
                <form method="post">
                    <input type="hidden" name="action" value="mkdir">
                    <input type="text" name="name" placeholder="New Folder Name" required>
                    <input type="submit" value="CREATE FOLDER">
                </form>
            </div>

            <table>
                <tr><th>NAME</th><th>SIZE</th><th>ACTIONS</th></tr>
                <?php
                foreach (scandir($path) as $item) {
                    if ($item == '.' || $item == '..') continue;
                    $full = $path . '/' . $item;
                    $is_dir = is_dir($full);
                    echo "<tr>
                        <td><a href='?p=".urlencode($full)."'>".($is_dir ? "📁 " : "📄 ")."$item</a></td>
                        <td>".($is_dir ? "-" : round(filesize($full)/1024, 2)." KB")."</td>
                        <td class='actions'>
                            ".(!$is_dir ? "<a href='?edit=".urlencode($full)."'>[Edit]</a> <a href='?dl=".urlencode($full)."'>[DL]</a>" : "")."
                            <form method='post' onsubmit='return confirm(\"Delete?\")'><input type='hidden' name='action' value='delete'><input type='hidden' name='target' value='$full'><input type='submit' value='DEL' style='width:auto; padding: 2px 5px;'></form>
                        </td>
                    </tr>";
                }
                ?>
            </table>
        <?php else: ?>
            <div style="background: #121215; padding: 20px; border: 1px solid #1f1f23;">
                <h4>File Preview: <?php echo basename($path); ?></h4><br>
                <pre><?php echo htmlspecialchars(file_get_contents($path)); ?></pre>
                <br><a href="?p=<?php echo urlencode(dirname($path)); ?>">Back to Folder</a>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
