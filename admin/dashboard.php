<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function formatMoneyText($price) {
    if (!$price) {
        return null;
    }

    return number_format($price, 0, ',', '.') . 'đ';
}

function formatDateTimeText($date) {
    if (!$date) {
        return null;
    }

    return date('d/m/Y H:i', strtotime($date));
}

function emptyBadge($text = 'Chưa có') {
    return '<span class="notice-pill notice-neutral">ⓘ ' . e($text) . '</span>';
}

function moneyCell($price) {
    $money = formatMoneyText($price);

    if (!$money) {
        return emptyBadge('Chưa có');
    }

    return '<span class="money-text">' . $money . '</span>';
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
                JOIN shops s2 ON ph2.shop_id = s2.id
                JOIN (
                    SELECT product_id, shop_id, MAX(scanned_at) AS latest_time
                    FROM price_history
                    GROUP BY product_id, shop_id
                ) latest
                ON ph2.product_id = latest.product_id
                AND ph2.shop_id = latest.shop_id
                AND ph2.scanned_at = latest.latest_time
                WHERE s2.is_own_shop = 0
            ) x
            WHERE x.product_id = p.id
        ) AS market_min_price,

        (
            SELECT MAX(x.price)
            FROM (
                SELECT ph3.product_id, ph3.shop_id, ph3.price
                FROM price_history ph3
                JOIN shops s3 ON ph3.shop_id = s3.id
                JOIN (
                    SELECT product_id, shop_id, MAX(scanned_at) AS latest_time
                    FROM price_history
                    GROUP BY product_id, shop_id
                ) latest2
                ON ph3.product_id = latest2.product_id
                AND ph3.shop_id = latest2.shop_id
                AND ph3.scanned_at = latest2.latest_time
                WHERE s3.is_own_shop = 0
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

    <style>
        .dashboard-alert {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 16px 18px;
            margin-bottom: 22px;
            border-radius: 14px;
            border: 1px solid transparent;
            box-shadow: 0 4px 14px rgba(0,0,0,0.06);
        }

        .dashboard-alert .alert-icon {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
        }

        .dashboard-alert strong {
            display: block;
            margin-bottom: 4px;
            font-size: 15px;
        }

        .dashboard-alert p {
            margin: 0;
            font-size: 14px;
            color: #444;
        }

        .alert-success {
            background: #e8f5ee;
            border-color: #b7e2c8;
            color: #005c2f;
        }

        .alert-success .alert-icon {
            background: #006837;
            color: white;
        }

        .alert-warning {
            background: #fff8e1;
            border-color: #ffe08a;
            color: #8a5a00;
        }

        .alert-warning .alert-icon {
            background: #f9ab00;
            color: white;
        }

        .notice-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 600;
            white-space: nowrap;
        }

        .notice-neutral {
            background: #f1f3f4;
            color: #555;
        }

        .notice-danger {
            background: #fff1f0;
            color: #d93025;
        }

        .notice-success {
            background: #e6f4ea;
            color: #006837;
        }

        .notice-info {
            background: #eef5ff;
            color: #0b57d0;
        }

        .money-text {
            font-weight: 700;
            color: #111;
            white-space: nowrap;
        }

        .diff-up {
            color: #d93025;
            font-weight: 800;
            white-space: nowrap;
        }

        .diff-down {
            color: #006837;
            font-weight: 800;
            white-space: nowrap;
        }

        .btn {
            display: inline-block;
            white-space: nowrap;
            padding: 9px 14px;
            border-radius: 8px;
            background: #006837;
            color: white;
            text-decoration: none;
            font-weight: 600;
            font-size: 14px;
        }

        .btn:hover {
            background: #004f2b;
        }

        table th {
            white-space: nowrap;
        }

        table td {
            vertical-align: middle;
        }

        .product-cell {
            font-weight: 600;
            line-height: 1.4;
        }

        .date-text {
            color: #333;
            white-space: nowrap;
        }

        .empty-row {
            text-align: center;
            padding: 24px;
            color: #666;
        }
    </style>
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">
        <h2>Thành Nhân TNC</h2>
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
                <h1>Trang chủ theo dõi giá</h1>
                <p>Xin chào, <?= e($_SESSION["admin"]) ?>. Theo dõi và so sánh giá TNC với thị trường.</p>
            </div>
        </div>

        <?php if ($todayScans > 0) { ?>
            <div class="dashboard-alert alert-success">
                <div class="alert-icon">✓</div>
                <div>
                    <strong>Dữ liệu hôm nay đã được cập nhật</strong>
                    <p>Hệ thống đã ghi nhận <?= $todayScans ?> lượt quét giá trong ngày hôm nay.</p>
                </div>
            </div>
        <?php } else { ?>
            <div class="dashboard-alert alert-warning">
                <div class="alert-icon">!</div>
                <div>
                    <strong>Hôm nay chưa có lượt quét giá</strong>
                    <p>Bạn có thể vào mục Quét giá để cập nhật dữ liệu mới nhất từ TNC và các đối thủ.</p>
                </div>
            </div>
        <?php } ?>

        <div class="dashboard-cards">
            <div class="stat-card">
                <h3>Sản phẩm theo dõi</h3>
                <p><?= $totalProducts ?></p>
            </div>

            <div class="stat-card">
                <h3>Website / Doanh nghiệp</h3>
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

                <?php if (mysqli_num_rows($priceReport) == 0) { ?>
                    <tr>
                        <td colspan="8" class="empty-row">
                            <?= emptyBadge('Chưa có sản phẩm theo dõi') ?>
                        </td>
                    </tr>
                <?php } ?>

                <?php while ($row = mysqli_fetch_assoc($priceReport)) { ?>
                    <?php
                        $tncPrice = $row['tnc_price'];
                        $marketMinPrice = $row['market_min_price'];
                        $marketMaxPrice = $row['market_max_price'];
                        $lastScan = formatDateTimeText($row['last_scan']);

                        $diff = null;

                        if ($tncPrice && $marketMinPrice) {
                            $diff = $tncPrice - $marketMinPrice;
                        }
                    ?>

                    <tr>
                        <td class="product-cell"><?= e($row['product_name']) ?></td>

                        <td><?= moneyCell($tncPrice) ?></td>

                        <td><?= moneyCell($marketMinPrice) ?></td>

                        <td><?= moneyCell($marketMaxPrice) ?></td>

                        <td>
                            <?php if ($diff === null) { ?>
                                <span class="notice-pill notice-neutral">ⓘ Chưa đủ dữ liệu</span>
                            <?php } elseif ($diff > 0) { ?>
                                <span class="diff-up">+<?= number_format($diff, 0, ',', '.') ?>đ</span>
                            <?php } elseif ($diff < 0) { ?>
                                <span class="diff-down">-<?= number_format(abs($diff), 0, ',', '.') ?>đ</span>
                            <?php } else { ?>
                                <span class="notice-pill notice-info">= Bằng giá</span>
                            <?php } ?>
                        </td>

                        <td>
                            <?php if (!$tncPrice) { ?>
                                <span class="notice-pill notice-neutral">ⓘ Thiếu giá TNC</span>
                            <?php } elseif (!$marketMinPrice) { ?>
                                <span class="notice-pill notice-neutral">ⓘ Thiếu giá doanh nghiệp khác</span>
                            <?php } elseif ($diff > 0) { ?>
                                <span class="notice-pill notice-danger">⚠ TNC cao hơn</span>
                            <?php } elseif ($diff < 0) { ?>
                                <span class="notice-pill notice-success">✓ TNC cạnh tranh tốt</span>
                            <?php } else { ?>
                                <span class="notice-pill notice-info">= Bằng giá thấp nhất</span>
                            <?php } ?>
                        </td>

                        <td>
                            <?php if ($lastScan) { ?>
                                <span class="date-text"><?= $lastScan ?></span>
                            <?php } else { ?>
                                <?= emptyBadge('Chưa quét') ?>
                            <?php } ?>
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

                <?php if (mysqli_num_rows($latestHistory) == 0) { ?>
                    <tr>
                        <td colspan="4" class="empty-row">
                            <?= emptyBadge('Chưa có lịch sử quét giá') ?>
                        </td>
                    </tr>
                <?php } ?>

                <?php while ($row = mysqli_fetch_assoc($latestHistory)) { ?>
                    <tr>
                        <td class="product-cell"><?= e($row['product_name']) ?></td>

                        <td>
                            <?= e($row['shop_name']) ?>

                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="notice-pill notice-success">TNC</span>
                            <?php } ?>
                        </td>

                        <td><?= moneyCell($row['price']) ?></td>

                        <td>
                            <span class="date-text">
                                <?= formatDateTimeText($row['scanned_at']) ?>
                            </span>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>

    </main>

</div>

</body>
</html>