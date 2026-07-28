<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quét giá tự động</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php require __DIR__ . '/../../layouts/admin-sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quét giá tự động</h1>
                <p>Chọn sản phẩm, hệ thống sẽ quét tất cả URL đã gán cho sản phẩm đó.</p>
            </div>
        </div>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

    <div class="card">
    <div class="card-header-row">
        <div>
            <h3>Thực hiện quét giá</h3>
            <p>Quét giá theo từng sản phẩm hoặc quét toàn bộ URL đã gán trong hệ thống.</p>
        </div>

        <form 
            method="POST" 
            action="/admin/scan-price/all"
            onsubmit="return confirm('Bạn có chắc muốn quét giá tất cả sản phẩm không? Quá trình này có thể mất vài phút.')"
        >
            <button type="submit" class="btn-scan-all">
                Quét giá tất cả sản phẩm
            </button>
        </form>
    </div>

    <form method="POST" action="/admin/scan-price">
        <label>Chọn sản phẩm cần quét</label>

        <select name="product_id" required>
            <option value="">-- Chọn sản phẩm --</option>

            <?php while ($product = mysqli_fetch_assoc($products)) { ?>
                <option 
                    value="<?= e($product['id']) ?>"
                    <?= $selectedProductId == $product['id'] ? 'selected' : '' ?>
                >
                    <?= e($product['name']) ?>
                </option>
            <?php } ?>
        </select>

        <button type="submit">
            Quét giá sản phẩm này
        </button>
    </form>
</div>

        <?php if (!empty($scanResults)) { ?>
            <div class="card">
                <h3>Kết quả quét</h3>

                <table>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Website</th>
                        <th>URL</th>
                        <th>Trạng thái</th>
                        <th>Kết quả</th>
                    </tr>

                    <?php foreach ($scanResults as $item) { ?>
                        <tr>
                            <td><?= e($item['product']) ?></td>
                            <td><?= e($item['shop']) ?></td>
                            <td>
                                <a href="<?= e($item['url']) ?>" target="_blank">
                                    Xem link
                                </a>
                            </td>
                            <td>
                                <?php if ($item['status'] == 'success') { ?>
                                    <span class="badge-own">Thành công</span>
                                <?php } else { ?>
                                    <span class="badge-other">Thất bại</span>
                                <?php } ?>
                            </td>
                            <td><?= e($item['message']) ?></td>
                        </tr>
                    <?php } ?>
                </table>
            </div>
        <?php } ?>

        <div class="card">
            <h3>Lịch sử quét giá gần đây</h3>

            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Website</th>
                    <th>Giá</th>
                    <th>Thời gian quét</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($history)) { ?>
                    <tr>
                        <td><?= e($row['product_name']) ?></td>
                        <td>
                            <?= e($row['shop_name']) ?>

                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">TNC</span>
                            <?php } ?>
                        </td>
                        <td>
                            <strong><?= formatMoney($row['price']) ?></strong>
                        </td>
                        <td><?= e($row['scanned_at']) ?></td>
                    </tr>
                <?php } ?>
            </table>
        </div>

    </main>

</div>

</body>
</html>