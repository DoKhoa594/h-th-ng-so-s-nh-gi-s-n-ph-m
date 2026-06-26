<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

$totalProducts = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM products"))['total'];
$totalShops = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM shops"))['total'];
$totalLinks = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM product_links"))['total'];

$todayScans = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT COUNT(*) AS total 
    FROM price_history 
    WHERE DATE(scanned_at) = CURDATE()
"))['total'];

$latestHistory = mysqli_query($conn, "
    SELECT 
        ph.price,
        ph.scanned_at,
        p.name AS product_name,
        s.name AS shop_name,
        s.is_own_shop
    FROM price_history ph
    JOIN products p ON ph.product_id = p.id
    JOIN shops s ON ph.shop_id = s.id
    ORDER BY ph.scanned_at DESC
    LIMIT 8
");

$priceReport = mysqli_query($conn, "
    SELECT 
        p.id,
        p.name AS product_name,

        (
            SELECT ph1.price
            FROM price_history ph1
            JOIN shops s1 ON ph1.shop_id = s1.id
            WHERE ph1.product_id = p.id
            AND s1.is_own_shop = 1
            ORDER BY ph1.scanned_at DESC
            LIMIT 1
        ) AS tnc_price,

        (
            SELECT MIN(x.price)
            FROM (
                SELECT ph2.product_id, ph2.shop_id, ph2.price
                FROM price_history ph2
                JOIN (
                    SELECT product_id, shop_id, MAX(scanned_at) AS latest_time
                    FROM price_history
                    GROUP BY product_id, shop_id
                ) latest
                ON ph2.product_id = latest.product_id
                AND ph2.shop_id = latest.shop_id
                AND ph2.scanned_at = latest.latest_time
            ) x
            WHERE x.product_id = p.id
        ) AS market_min_price,

        (
            SELECT MAX(x.price)
            FROM (
                SELECT ph3.product_id, ph3.shop_id, ph3.price
                FROM price_history ph3
                JOIN (
                    SELECT product_id, shop_id, MAX(scanned_at) AS latest_time
                    FROM price_history
                    GROUP BY product_id, shop_id
                ) latest2
                ON ph3.product_id = latest2.product_id
                AND ph3.shop_id = latest2.shop_id
                AND ph3.scanned_at = latest2.latest_time
            ) x
            WHERE x.product_id = p.id
        ) AS market_max_price,

        (
            SELECT MAX(ph4.scanned_at)
            FROM price_history ph4
            WHERE ph4.product_id = p.id
        ) AS last_scan

    FROM products p
    ORDER BY p.id DESC
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Admin Tổng quan</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">
        <h2>ADMIN</h2>
        <a href="dashboard.php">Tổng quan</a>
        <a href="shops.php">Doanh nghiệp</a>
        <a href="categories.php">Danh mục</a>
        <a href="products.php">Sản phẩm</a>
        <a href="prices.php">Quản lý giá</a>
        <a href="product-links.php">URL sản phẩm</a>
        <a href="scan-price.php">Quét giá</a>
        
        <a href="logout.php" class="logout-link">Đăng xuất</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Dashboard theo dõi giá</h1>
                <p>Xin chào, <?= $_SESSION["admin"] ?>. Theo dõi và so sánh giá TNC với thị trường.</p>
            </div>
        </div>

        <div class="dashboard-cards">
            <div class="stat-card">
                <h3>Sản phẩm theo dõi</h3>
                <p><?= $totalProducts ?></p>
            </div>

            <div class="stat-card">
                <h3>Website / Đối thủ</h3>
                <p><?= $totalShops ?></p>
            </div>

            <div class="stat-card">
                <h3>URL đã gán</h3>
                <p><?= $totalLinks ?></p>
            </div>

            <div class="stat-card">
                <h3>Lượt quét hôm nay</h3>
                <p><?= $todayScans ?></p>
            </div>
        </div>

        <div class="card">
            <h3>Báo cáo chênh lệch giá TNC với thị trường</h3>

            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Giá TNC</th>
                    <th>Giá thấp nhất</th>
                    <th>Giá cao nhất</th>
                    <th>Chênh lệch</th>
                    <th>Trạng thái</th>
                    <th>Lần quét cuối</th>
                    <th>Thao tác</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($priceReport)) { ?>
                    <tr>
                        <td><?= $row['product_name'] ?></td>

                        <td>
                            <?php if ($row['tnc_price']) { ?>
                                <?= number_format($row['tnc_price'], 0, ',', '.') ?>đ
                            <?php } else { ?>
                                Chưa có
                            <?php } ?>
                        </td>

                        <td>
                            <?php if ($row['market_min_price']) { ?>
                                <?= number_format($row['market_min_price'], 0, ',', '.') ?>đ
                            <?php } else { ?>
                                Chưa có
                            <?php } ?>
                        </td>

                        <td>
                            <?php if ($row['market_max_price']) { ?>
                                <?= number_format($row['market_max_price'], 0, ',', '.') ?>đ
                            <?php } else { ?>
                                Chưa có
                            <?php } ?>
                        </td>

                        <td>
                            <?php
                            if ($row['tnc_price'] && $row['market_min_price']) {
                                $diff = $row['tnc_price'] - $row['market_min_price'];

                                if ($diff > 0) {
                                    echo "<span style='color:red;font-weight:bold'>+" . number_format($diff, 0, ',', '.') . "đ</span>";
                                } elseif ($diff < 0) {
                                    echo "<span style='color:#005c2f;font-weight:bold'>-" . number_format(abs($diff), 0, ',', '.') . "đ</span>";
                                } else {
                                    echo "0đ";
                                }
                            } else {
                                echo "Chưa đủ dữ liệu";
                            }
                            ?>
                        </td>

                        <td>
                            <?php
                            if ($row['tnc_price'] && $row['market_min_price']) {
                                $diff = $row['tnc_price'] - $row['market_min_price'];

                                if ($diff > 0) {
                                    echo "<span class='badge-other'>TNC cao hơn thị trường</span>";
                                } elseif ($diff < 0) {
                                    echo "<span class='badge-own'>TNC cạnh tranh tốt</span>";
                                } else {
                                    echo "<span class='badge-own'>Bằng giá thấp nhất</span>";
                                }
                            } else {
                                echo "<span class='badge-other'>Thiếu dữ liệu</span>";
                            }
                            ?>
                        </td>

                        <td>
                            <?= $row['last_scan'] ? $row['last_scan'] : 'Chưa có' ?>
                        </td>

                        <td>
                            <a class="btn" href="scan-price.php?product_id=<?= $row['id'] ?>">
                                Quét lại
                            </a>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>

        <div class="card">
            <h3>Lịch sử quét giá gần đây</h3>

            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Website</th>
                    <th>Giá</th>
                    <th>Thời gian quét</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($latestHistory)) { ?>
                    <tr>
                        <td><?= $row['product_name'] ?></td>
                        <td>
                            <?= $row['shop_name'] ?>

                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">TNC</span>
                            <?php } ?>
                        </td>
                        <td>
                            <strong><?= number_format($row['price'], 0, ',', '.') ?>đ</strong>
                        </td>
                        <td><?= $row['scanned_at'] ?></td>
                    </tr>
                <?php } ?>
            </table>
        </div>

    </main>

</div>

</body>
</html>