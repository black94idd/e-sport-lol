<?php
require 'db.php';

// 檢查登入狀態
if (!isset($_SESSION['user_id'])) {
    header('Location: auth.php');
    exit;
}

$userId = $_SESSION['user_id'];

// 處理加入購物車或結帳的 POST 請求
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add') {
        $productId = (int)$_POST['product_id'];
        // 寫入 added_to 表，若已存在則數量加 1
        $stmt = $pdo->prepare('
            INSERT INTO added_to (user_id, product_id, quantity) 
            VALUES (?, ?, 1) 
            ON DUPLICATE KEY UPDATE quantity = quantity + 1
        ');
        $stmt->execute([$userId, $productId]);
        header('Location: cart.php');
        exit;
    }

    if ($action === 'checkout') {
        $totalAmount = (int)$_POST['total_amount'];
        if ($totalAmount > 0) {
            $pdo->beginTransaction();
            try {
                // 1. 建立訂單
                $stmt = $pdo->prepare('INSERT INTO orders (user_id, total_amount) VALUES (?, ?)');
                $stmt->execute([$userId, $totalAmount]);
                
                // 2. 清空該會員的購物車
                $stmt = $pdo->prepare('DELETE FROM added_to WHERE user_id = ?');
                $stmt->execute([$userId]);
                
                $pdo->commit();
                echo "<script>alert('結帳成功！'); window.location.href='index.php';</script>";
                exit;
            } catch (Exception $e) {
                $pdo->rollBack();
                die("結帳失敗：" . $e->getMessage());
            }
        }
    }
}

// 讀取購物車內容 (將 added_to 與 products 做 Join)
$stmt = $pdo->prepare('
    SELECT p.name, p.base_price, a.quantity 
    FROM added_to a 
    JOIN products p ON a.product_id = p.id 
    WHERE a.user_id = ?
');
$stmt->execute([$userId]);
$cartItems = $stmt->fetchAll();

$total = 0;
?>
<!DOCTYPE html>
<html lang="zh-TW">
<head>
    <meta charset="UTF-8">
    <title>購物車 - LoL E-Shop</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-900 text-gray-100 p-8">
    <div class="max-w-2xl mx-auto bg-gray-800 p-6 rounded border border-gray-700">
        <h2 class="text-2xl font-bold mb-6 text-yellow-500">我的購物車</h2>
        
        <?php if (empty($cartItems)): ?>
            <p>購物車是空的。</p>
            <a href="index.php" class="text-blue-400 mt-4 block">繼續購物</a>
        <?php else: ?>
            <table class="w-full text-left mb-6">
                <tr class="border-b border-gray-700 text-gray-400">
                    <th class="py-2">商品名稱</th>
                    <th>單價</th>
                    <th>數量</th>
                    <th>小計</th>
                </tr>
                <?php foreach ($cartItems as $item): 
                    $subtotal = $item['base_price'] * $item['quantity'];
                    $total += $subtotal;
                ?>
                <tr class="border-b border-gray-700">
                    <td class="py-4"><?= htmlspecialchars($item['name']) ?></td>
                    <td>NT$ <?= number_format($item['base_price']) ?></td>
                    <td><?= $item['quantity'] ?></td>
                    <td class="text-yellow-500">NT$ <?= number_format($subtotal) ?></td>
                </tr>
                <?php endforeach; ?>
            </table>
            
            <div class="text-right text-xl font-bold mb-6">總計: NT$ <?= number_format($total) ?></div>
            
            <div class="flex justify-between">
                <a href="index.php" class="bg-gray-600 px-4 py-2 rounded">繼續購物</a>
                <form method="POST">
                    <input type="hidden" name="action" value="checkout">
                    <input type="hidden" name="total_amount" value="<?= $total ?>">
                    <button type="submit" class="bg-yellow-500 text-gray-900 font-bold px-6 py-2 rounded">確認結帳</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>