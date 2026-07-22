<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Dashboard quản trị</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php require __DIR__ . '/../../layouts/admin-sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Dashboard theo dõi giá thị trường</h1>
                <p>Tổng quan dữ liệu quét giá và so sánh giá TNC với các website đối thủ</p>
            </div>

            <div class="topbar-user">
                Xin chào, <strong><?= e($_SESSION['admin']) ?></strong>
            </div>
        </div>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

        <div class="dashboard-grid">
            <div class="stat-card">
                <div>
                    <p>Tổng sản phẩm</p>
                    <h2><?= e($totalProducts) ?></h2>
                </div>
                <span>SP</span>
            </div>

            <div class="stat-card">
                <div>
                    <p>Tổng website</p>
                    <h2><?= e($totalShops) ?></h2>
                </div>
                <span>WEB</span>
            </div>

            <div class="stat-card">
                <div>
                    <p>URL theo dõi</p>
                    <h2><?= e($totalLinks) ?></h2>
                </div>
                <span>URL</span>
            </div>

            <div class="stat-card">
                <div>
                    <p>Cập nhật hôm nay</p>
                    <h2><?= e($scansToday) ?></h2>
                </div>
                <span>GIÁ</span>
            </div>
        </div>

        <div class="dashboard-grid small-grid">
            <div class="info-card danger-card">
                <p>Cảnh báo giá</p>
                <h3><?= e($alertHigher) ?> sản phẩm</h3>
                <span>TNC đang cao hơn giá thấp nhất của đối thủ</span>
            </div>

            <div class="info-card success-card">
                <p>Lợi thế giá</p>
                <h3><?= e($lowerCount) ?> sản phẩm</h3>
                <span>TNC đang rẻ hơn giá thấp nhất của đối thủ</span>
            </div>

            <div class="info-card">
                <p>Tổng bản ghi giá</p>
                <h3><?= e($totalPrices) ?> bản ghi</h3>
                <span>Dữ liệu được lưu trong lịch sử giá</span>
            </div>

            <div class="info-card">
                <p>Website nhiều URL nhất</p>
                <h3><?= e($topShop['name'] ?? 'Chưa có') ?></h3>
                <span><?= e($topShop['total_links'] ?? 0) ?> URL sản phẩm</span>
            </div>
        </div>

        <div class="card">
            <div class="card-header-row">
                <div>
                    <h3>Bảng so sánh giá TNC với thị trường</h3>
                    <p>So sánh giá mới nhất của TNC với giá thấp nhất từ các website đối thủ</p>
                </div>

                <a href="/admin/scan-price" class="btn-primary-link">
                    Quét giá ngay
                </a>
            </div>

            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Giá TNC</th>
                    <th>Giá thấp nhất đối thủ</th>
                    <th>Đối thủ rẻ nhất</th>
                    <th>Chênh lệch</th>
                    <th>Trạng thái</th>
                </tr>

                <?php if (empty($compareRows)) { ?>
                    <tr>
                        <td colspan="7" class="text-center">
                            Chưa có dữ liệu sản phẩm.
                        </td>
                    </tr>
                <?php } ?>

                <?php foreach ($compareRows as $row) { ?>
                    <tr>
                        <td>
                            <strong><?= e($row['product_name']) ?></strong>
                            <?php if (!empty($row['brand'])) { ?>
                                <br>
                                <small><?= e($row['brand']) ?></small>
                            <?php } ?>
                        </td>

                        <td>
                            <?= e($row['category_name'] ?? 'Chưa có') ?>
                        </td>

                        <td>
                            <strong><?= formatMoney($row['own_price']) ?></strong>
                            <?php if (!empty($row['own_updated_at'])) { ?>
                                <br>
                                <small><?= formatDateTimeVN($row['own_updated_at']) ?></small>
                            <?php } ?>
                        </td>

                        <td>
                            <strong><?= formatMoney($row['market_min']) ?></strong>

                            <?php if (!empty($row['market_max']) && $row['market_max'] != $row['market_min']) { ?>
                                <br>
                                <small>Cao nhất: <?= formatMoney($row['market_max']) ?></small>
                            <?php } ?>
                        </td>

                        <td>
                            <?= e($row['cheapest_shop'] ?? 'Chưa có') ?>
                        </td>

                        <td>
                            <?php if ($row['difference'] === null) { ?>
                                <span class="muted-text">Chưa đủ dữ liệu</span>
                            <?php } elseif ($row['difference'] > 0) { ?>
                                <span class="diff-danger">
                                    +<?= number_format($row['difference'], 0, ',', '.') ?>đ
                                </span>
                            <?php } elseif ($row['difference'] < 0) { ?>
                                <span class="diff-success">
                                    -<?= number_format(abs($row['difference']), 0, ',', '.') ?>đ
                                </span>
                            <?php } else { ?>
                                <span class="diff-neutral">0đ</span>
                            <?php } ?>
                        </td>

                        <td>
                            <span class="status-pill status-<?= e($row['status']) ?>">
                                <?= e($row['status_text']) ?>
                            </span>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>

        <div class="card">
            <h3>Lịch sử cập nhật giá gần đây</h3>

            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Website</th>
                    <th>Giá</th>
                    <th>Thời gian</th>
                </tr>

                <?php if (empty($recentScans)) { ?>
                    <tr>
                        <td colspan="4" class="text-center">
                            Chưa có lịch sử giá.
                        </td>
                    </tr>
                <?php } ?>

                <?php foreach ($recentScans as $row) { ?>
                    <tr>
                        <td><?= e($row['product_name']) ?></td>

                        <td>
                            <?= e($row['shop_name']) ?>

                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">TNC</span>
                            <?php } else { ?>
                                <span class="badge-other">Đối thủ</span>
                            <?php } ?>
                        </td>

                        <td>
                            <strong><?= formatMoney($row['price']) ?></strong>
                        </td>

                        <td>
                            <?= formatDateTimeVN($row['scanned_at']) ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>

    </main>

</div>

</body>
</html>