<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>URL sản phẩm</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php require __DIR__ . '/../../layouts/admin-sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>URL sản phẩm</h1>
                <p>Gán URL sản phẩm tương ứng trên TNC và các website doanh nghiệp</p>
            </div>
        </div>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

        <div class="card">
            <h3>Gán URL sản phẩm</h3>

            <form method="POST" action="/admin/product-links/store">

                <label>Sản phẩm</label>
                <select name="product_id" required>
                    <option value="">-- Chọn sản phẩm --</option>

                    <?php while ($product = mysqli_fetch_assoc($products)) { ?>
                        <option value="<?= e($product['id']) ?>">
                            <?= e($product['name']) ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Website / Doanh nghiệp</label>
                <select name="shop_id" required>
                    <option value="">-- Chọn website --</option>

                    <?php while ($shop = mysqli_fetch_assoc($shops)) { ?>
                        <option value="<?= e($shop['id']) ?>">
                            <?= e($shop['name']) ?>
                            <?= $shop['is_own_shop'] == 1 ? '(TNC)' : '(Doanh nghiệp)' ?>
                        </option>
                    <?php } ?>
                </select>

                <label>URL sản phẩm</label>
                <input 
                    type="text" 
                    name="product_url" 
                    required 
                    placeholder="Ví dụ: https://www.tnc.com.vn/ten-san-pham.html"
                >

                <button type="submit">
                    Lưu URL sản phẩm
                </button>
            </form>
        </div>

        <div class="card">
            <h3>Danh sách URL đã gán</h3>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Sản phẩm</th>
                    <th>Website</th>
                    <th>URL</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($productLinks)) { ?>
                    <tr>
                        <td><?= e($row['id']) ?></td>

                        <td>
                            <strong><?= e($row['product_name']) ?></strong>
                        </td>

                        <td>
                            <?= e($row['shop_name']) ?>

                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">TNC</span>
                            <?php } else { ?>
                                <span class="badge-other">Doanh nghiệp</span>
                            <?php } ?>
                        </td>

                        <td>
                            <a href="<?= e($row['product_url']) ?>" target="_blank">
                                Xem link sản phẩm
                            </a>
                        </td>

                        <td>
                            <?= e($row['created_at']) ?>
                        </td>

                        <td>
                            <a 
                                class="btn-danger"
                                href="/admin/product-links/delete?id=<?= e($row['id']) ?>"
                                onclick="return confirm('Bạn có chắc muốn xóa URL này không?')"
                            >
                                Xóa
                            </a>
                        </td>
                    </tr>
                <?php } ?>

            </table>
        </div>

    </main>

</div>

</body>
</html>