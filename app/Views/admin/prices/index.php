<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Giá thủ công</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php require __DIR__ . '/../../layouts/admin-sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Nhập giá thủ công</h1>
                <p>Cập nhật giá thủ công khi website không thể quét tự động</p>
            </div>
        </div>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

        <div class="card">
            <h3>Cập nhật giá mới</h3>

            <form method="POST" action="/admin/prices/store">

                <label>Sản phẩm</label>
                <select name="product_id" id="productSelect" required>
                    <option value="">-- Chọn sản phẩm --</option>

                    <?php while ($product = mysqli_fetch_assoc($products)) { ?>
                        <option value="<?= e($product['id']) ?>">
                            <?= e($product['name']) ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Website / Doanh nghiệp</label>
                <select name="shop_id" id="shopSelect" required>
                    <option value="">-- Chọn website --</option>

                    <?php while ($shop = mysqli_fetch_assoc($shops)) { ?>
                        <option value="<?= e($shop['id']) ?>">
                            <?= e($shop['name']) ?>
                            <?= $shop['is_own_shop'] == 1 ? '(TNC)' : '(Doanh nghiệp)' ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Giá hiện tại</label>
                <input 
                    type="text" 
                    id="currentPrice" 
                    value="Chưa có dữ liệu" 
                    readonly
                >

                <label>Giá mới</label>
                <input 
                    type="number" 
                    name="price" 
                    required 
                    placeholder="Ví dụ: 45990000"
                >

                <button type="submit">
                    Cập nhật giá
                </button>
            </form>
        </div>

        <div class="card">
            <h3>Lịch sử cập nhật giá</h3>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Sản phẩm</th>
                    <th>Website</th>
                    <th>Giá</th>
                    <th>Thời gian</th>
                    <th>Hành động</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($priceHistories)) { ?>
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
                            <strong><?= formatMoney($row['price']) ?></strong>
                        </td>

                        <td>
                            <?= e($row['scanned_at']) ?>
                        </td>

                        <td>
                            <a 
                                class="btn-danger"
                                href="/admin/prices/delete?id=<?= e($row['id']) ?>"
                                onclick="return confirm('Bạn có chắc muốn xóa lịch sử giá này không?')"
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

<script>
const pricesData = [
<?php while ($row = mysqli_fetch_assoc($latestPrices)) { ?>
    {
        product_id: <?= (int)$row['product_id'] ?>,
        shop_id: <?= (int)$row['shop_id'] ?>,
        price: <?= (int)$row['price'] ?>
    },
<?php } ?>
];

const productSelect = document.getElementById('productSelect');
const shopSelect = document.getElementById('shopSelect');
const currentPrice = document.getElementById('currentPrice');

function updateCurrentPrice() {
    const productId = productSelect.value;
    const shopId = shopSelect.value;

    const found = pricesData.find(item =>
        item.product_id == productId &&
        item.shop_id == shopId
    );

    if (found) {
        currentPrice.value = Number(found.price).toLocaleString('vi-VN') + 'đ';
    } else {
        currentPrice.value = 'Chưa có dữ liệu';
    }
}

productSelect.addEventListener('change', updateCurrentPrice);
shopSelect.addEventListener('change', updateCurrentPrice);
</script>

</body>
</html>