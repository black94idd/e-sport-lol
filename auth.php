<?php
require_once 'db.php';

$action = $_GET['action'] ?? 'login';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    if ($action === 'register') {
        // 註冊邏輯
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare('INSERT IGNORE INTO users (username, password) VALUES (?, ?)');
        if ($stmt->execute([$username, $hash]) && $stmt->rowCount() > 0) {
            header('Location: auth.php?action=login');
            exit;
        } else {
            $error = '帳號已存在或輸入無效。';
        }
    } elseif ($action === 'login') {
        // 登入邏輯
        $stmt = $pdo->prepare('SELECT id, password FROM users WHERE username = ?');
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $username;
            header('Location: index.php');
            exit;
        } else {
            $error = '帳號或密碼錯誤。';
        }
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: index.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title><?= $action === 'login' ? '登入' : '註冊' ?> - LoL E-Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 flex items-center justify-center min-h-screen">
    <div class="bg-gray-800 p-8 rounded shadow-md w-96 text-white border border-gray-700">
        <h2 class="text-2xl mb-4 font-bold"><?= $action === 'login' ? '會員登入' : '註冊帳號' ?></h2>
        <?php if ($error): ?><p class="text-red-500 mb-4"><?= $error ?></p><?php endif; ?>
        
        <form method="POST">
            <div class="mb-4">
                <label class="block text-gray-400 mb-1">帳號</label>
                <input type="text" name="username" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:outline-none">
            </div>
            <div class="mb-6">
                <label class="block text-gray-400 mb-1">密碼</label>
                <input type="password" name="password" required class="w-full p-2 bg-gray-700 rounded border border-gray-600 focus:outline-none">
            </div>
            <button type="submit" class="w-full bg-yellow-500 text-gray-900 font-bold py-2 rounded">
                <?= $action === 'login' ? '登入' : '註冊' ?>
            </button>
        </form>
        
        <div class="mt-4 text-sm text-gray-400 text-center">
            <?php if ($action === 'login'): ?>
                還沒有帳號？ <a href="?action=register" class="text-yellow-500">立即註冊</a>
            <?php else: ?>
                已有帳號？ <a href="?action=login" class="text-yellow-500">返回登入</a>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>