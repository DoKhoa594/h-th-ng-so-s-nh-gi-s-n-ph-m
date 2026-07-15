<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

/* THÊM URL SẢN PHẨM */
if (isset($_POST['add_link'])) {
    $product_id = $_POST['product_id'];
    $shop_id = $_POST['shop_id'];
    $product_url = $_POST['product_url'];

    $sql = "INSERT INTO product_links(product_id, shop_id, product_url)
            VALUES('$product_id', '$shop_id', '$product_url')";

    mysqli_query($conn, $sql);
    header("Location: product-links.php");
    exit();
}

/* XÓA URL */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    mysqli_query($conn, "DELETE FROM product_links WHERE id = $id");
    header("Location: product-links.php");
    exit();
}

$products = mysqli_query($conn, "SELECT * FROM products ORDER BY name ASC");
$shops = mysqli_query($conn, "SELECT * FROM shops ORDER BY is_own_shop DESC, name ASC");

$links = mysqli_query($conn, "
    SELECT 
        pl.id,
        pl.product_url,
        pl.created_at,
        p.name AS product_name,
        s.name AS shop_name,
        s.is_own_shop
    FROM product_links pl
    JOIN products p ON pl.product_id = p.id
    JOIN shops s ON pl.shop_id = s.id
    ORDER BY pl.id DESC
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Gán URL sản phẩm</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <aside class="sidebar">
        <h2>Thành Nhân TNC</h2>
        <a href="dashboard.php">Tổng quan</a>
        <a href="shops.php">Doanh nghiệp</a>
        <a href="categories.php">Danh mục</a>
        <a href="products.php">Sản phẩm </a>
        <a href="prices.php">Quản lý giá</a>
        <a href="product-links.php">URL sản phẩm</a>
        <a href="scan-price.php">Quét giá</a>
        <a href="logout.php" class="logout-link">Đăng xuất</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Gán URL sản phẩm</h1>
                <p>Gán link sản phẩm của TNC và các đối thủ để hệ thống quét giá</p>
            </div>
        </div>

        <div class="card">
            <h3>Thêm URL theo dõi</h3>

            <form method="POST">
                <label>Sản phẩm theo dõi</label>
                <select name="product_id" required>
                    <option value="">-- Chọn sản phẩm --</option>
                    <?php while ($product = mysqli_fetch_assoc($products)) { ?>
                        <option value="<?= $product['id'] ?>">
                            <?= $product['name'] ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Website / Đối thủ</label>
                <select name="shop_id" required>
                    <option value="">-- Chọn website --</option>
                    <?php while ($shop = mysqli_fetch_assoc($shops)) { ?>
                        <option value="<?= $shop['id'] ?>">
                            <?= $shop['name'] ?>
                            <?= $shop['is_own_shop'] == 1 ? '(TNC)' : '' ?>
                        </option>
                    <?php } ?>
                </select>

                <label>URL sản phẩm</label>
                <input 
                    type="text" 
                    name="product_url" 
                    required
                    placeholder="https://gearvn.com/products/..."
                >

                <button type="submit" name="add_link">
                    Lưu URL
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

                <?php while ($row = mysqli_fetch_assoc($links)) { ?>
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
                            <a href="<?= $row['product_url'] ?>" target="_blank">
                                Xem link
                            </a>
                        </td>

                        <td><?= $row['created_at'] ?></td>

                        <td>
                            <a 
                                class="btn-danger"
                                href="product-links.php?delete=<?= $row['id'] ?>"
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