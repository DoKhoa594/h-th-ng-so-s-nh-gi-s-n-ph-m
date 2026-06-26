<?php
session_start();

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

$result = "";
$price = "";

if (isset($_POST['test_scan'])) {
    $url = $_POST['url'];

    $html = @file_get_contents($url);

    if ($html === false) {
        $result = "Không lấy được dữ liệu từ URL.";
    } else {
        preg_match('/([0-9\.]+)\s*₫/', $html, $matches);

        if (isset($matches[1])) {
            $price = $matches[1];
            $result = "Tìm thấy giá: " . $price . "đ";
        } else {
            $result = "Có lấy được HTML nhưng chưa tìm thấy giá.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Test quét giá</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">
        <h2>ADMIN</h2>
        <a href="dashboard.php">Dashboard</a>
        <a href="shops.php">Đối thủ</a>
        <a href="categories.php">Danh mục</a>
        <a href="products.php">Sản phẩm theo dõi</a>
        <a href="product-links.php">URL sản phẩm</a>
        <a href="test-scan.php">Test quét giá</a>
        <a href="logout.php" class="logout-link">Đăng xuất</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <h1>Test quét giá</h1>
            <p>Nhập URL sản phẩm để kiểm tra hệ thống có lấy được giá không</p>
        </div>

        <div class="card">
            <form method="POST">
                <label>URL sản phẩm</label>
                <input 
                    type="text" 
                    name="url" 
                    required
                    placeholder="https://gearvn.com/products/..."
                >

                <button type="submit" name="test_scan">
                    Quét thử
                </button>
            </form>
        </div>

        <?php if ($result != "") { ?>
            <div class="card">
                <h3>Kết quả</h3>
                <p><?= $result ?></p>
            </div>
        <?php } ?>

    </main>

</div>

</body>
</html>