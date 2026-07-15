<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

/* THÊM GIÁ THỦ CÔNG */
if (isset($_POST['add_price'])) {
    $product_id = $_POST['product_id'];
    $shop_id = $_POST['shop_id'];
    $price = $_POST['price'];

    mysqli_query($conn, "
        INSERT INTO price_history(product_id, shop_id, price)
        VALUES('$product_id', '$shop_id', '$price')
    ");

    header("Location: prices.php");
    exit();
}

/* XÓA GIÁ TRONG LỊCH SỬ */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    mysqli_query($conn, "DELETE FROM price_history WHERE id = $id");
    header("Location: prices.php");
    exit();
}

$products = mysqli_query($conn, "SELECT * FROM products ORDER BY name ASC");
$shops = mysqli_query($conn, "SELECT * FROM shops ORDER BY is_own_shop DESC, name ASC");

$prices = mysqli_query($conn, "
    SELECT 
        ph.id,
        ph.price,
        ph.scanned_at,
        p.name AS product_name,
        s.name AS shop_name,
        s.is_own_shop
    FROM price_history ph
    JOIN products p ON ph.product_id = p.id
    JOIN shops s ON ph.shop_id = s.id
    ORDER BY ph.scanned_at DESC
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Cập nhật giá thủ công</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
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
                <h1>Cập nhật giá thủ công</h1>
                <p>Dùng khi website không quét được giá tự động hoặc cần chỉnh dữ liệu dự phòng</p>
            </div>
        </div>

        <div class="card">
            <h3>Thêm giá thủ công</h3>

            <form method="POST">
                <label>Sản phẩm</label>
                <select name="product_id" required>
                    <option value="">-- Chọn sản phẩm --</option>
                    <?php while ($product = mysqli_fetch_assoc($products)) { ?>
                        <option value="<?= $product['id'] ?>">
                            <?= $product['name'] ?>
                        </option>
                    <?php } ?>
                </select>

          <label>Doanh nghiệp / Website</label>
<select name="shop_id" required>
    <option value="">-- Chọn doanh nghiệp --</option>
    <?php while ($shop = mysqli_fetch_assoc($shops)) { ?>
        <option value="<?= $shop['id'] ?>">
            <?= $shop['name'] ?>
            <?= $shop['is_own_shop'] == 1 ? '(TNC)' : '' ?>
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
    placeholder="Ví dụ: 7900000"
>

                <button type="submit" name="add_price">
                    Lưu giá thủ công
                </button>
            </form>
        </div>

        <div class="card">
            <h3>Lịch sử sửa giá</h3>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Sản phẩm</th>
                    <th>Doanh nghiệp</th>
                    <th>Giá</th>
                    <th>Thời gian cập nhật</th>
                    <th>Hành động</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($prices)) { ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= $row['product_name'] ?></td>
                        <td>
                            <?= $row['shop_name'] ?>
                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">TNC</span>
                            <?php } ?>
                        </td>
                        <td>
                            <strong>
                                <?= number_format($row['price'], 0, ',', '.') ?>đ
                            </strong>
                        </td>
                        <td><?= $row['scanned_at'] ?></td>
                        <td>
                            <a 
                                class="btn-danger"
                                href="prices.php?delete=<?= $row['id'] ?>"
                                onclick="return confirm('Bạn có chắc muốn xóa giá này không?')"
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
<?php
$data = mysqli_query($conn, "
    SELECT ph.product_id, ph.shop_id, ph.price
    FROM price_history ph
    JOIN (
        SELECT product_id, shop_id, MAX(scanned_at) latest
        FROM price_history
        GROUP BY product_id, shop_id
    ) x
    ON ph.product_id = x.product_id
    AND ph.shop_id = x.shop_id
    AND ph.scanned_at = x.latest
");

while($row = mysqli_fetch_assoc($data)){
    echo "{
        product_id: {$row['product_id']},
        shop_id: {$row['shop_id']},
        price: {$row['price']}
    },";
}
?>
];

function updateCurrentPrice() {

    const productId =
        document.querySelector('[name="product_id"]').value;

    const shopId =
        document.querySelector('[name="shop_id"]').value;

    const currentPrice =
        document.getElementById("currentPrice");

    const found = pricesData.find(item =>
        item.product_id == productId &&
        item.shop_id == shopId
    );

    if(found){
        currentPrice.value =
            Number(found.price).toLocaleString('vi-VN') + ' đ';
    }else{
        currentPrice.value = 'Chưa có dữ liệu';
    }
}

document
.querySelector('[name="product_id"]')
.addEventListener('change', updateCurrentPrice);

document
.querySelector('[name="shop_id"]')
.addEventListener('change', updateCurrentPrice);
</script>
</body>
</html>