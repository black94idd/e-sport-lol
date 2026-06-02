<?php
require 'db.php';

$teamId = isset($_GET['team_id']) ? (int)$_GET['team_id'] : 2;

$stmt = $pdo->prepare('
    SELECT p.id, p.name, p.description, p.base_price, t.name AS team_name 
    FROM products p JOIN teams t ON p.team_id = t.id WHERE p.team_id = ?
');
$stmt->execute([$teamId]);
$products = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>LoL E-Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 min-h-screen relative">
    <div class="absolute top-0 left-0 bg-red-600 text-white text-xs font-bold px-3 py-1 rounded-br-lg z-50">
        本網站皆為非官方授權產品，請不要告我
    </div>

    <nav class="bg-gray-800 p-4 pt-8 border-b border-gray-700 flex justify-between items-center">
        <h1 class="text-xl font-bold text-yellow-500">LoL E-Shop</h1>
        <div class="space-x-4">
            <a href="?team_id=2" class="<?= $teamId === 2 ? 'text-yellow-500' : 'text-gray-300' ?>">LCK (T1)</a>
            <a href="?team_id=3" class="<?= $teamId === 3 ? 'text-yellow-500' : 'text-gray-300' ?>">LPL (BLG)</a>
            <a href="?team_id=1" class="<?= $teamId === 1 ? 'text-yellow-500' : 'text-gray-300' ?>">LCP (CFO)</a>
        </div>
        <div class="space-x-4 text-sm">
            <?php if (isset($_SESSION['user_id'])): ?>
                <span>歡迎, <?= htmlspecialchars($_SESSION['username']) ?></span>
                <a href="cart.php" class="text-yellow-500 underline">購物車</a>
                <a href="auth.php?logout=1" class="text-gray-400">登出</a>
            <?php else: ?>
                <a href="auth.php" class="text-yellow-500 underline">登入/註冊</a>
            <?php endif; ?>
        </div>
    </nav>

    <main class="container mx-auto px-4 py-8 grid grid-cols-1 md:grid-cols-3 gap-6">
        <?php foreach ($products as $product): ?>
            <div class="bg-gray-800 p-4 rounded-lg border border-gray-700">
                <div class="text-xs text-yellow-500 mb-1"><?= htmlspecialchars($product['team_name']) ?></div>
                <h3 class="text-lg font-bold mb-2"><?= htmlspecialchars($product['name']) ?></h3>
                <p class="text-gray-400 text-sm mb-4"><?= htmlspecialchars($product['description']) ?></p>
                <div class="flex justify-between items-center">
                    <span class="text-xl font-bold">NT$ <?= number_format($product['base_price']) ?></span>
                    <form action="cart.php" method="POST">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?= $product['id'] ?>">
                        <button type="submit" class="bg-yellow-500 text-gray-900 px-3 py-1 rounded font-bold">加入購物車</button>
                    </form>
                </div>
            </div>
        <?php endforeach; ?>
    </main>
</body>
</html>