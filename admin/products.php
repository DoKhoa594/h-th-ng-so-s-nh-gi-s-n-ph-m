<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

/* THÊM SẢN PHẨM */
if (isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $category_id = $_POST['category_id'];
    $brand = $_POST['brand'];
    $description = $_POST['description'];

    $imageName = "";

    if (!empty($_FILES['image']['name'])) {
        $imageName = time() . "_" . $_FILES['image']['name'];
        $targetPath = "../uploads/products/" . $imageName;

        move_uploaded_file($_FILES['image']['tmp_name'], $targetPath);
    }

    $sql = "INSERT INTO products(category_id, name, brand, image, description)
            VALUES('$category_id', '$name', '$brand', '$imageName', '$description')";

    mysqli_query($conn, $sql);
    header("Location: products.php");
    exit();
}

/* XÓA SẢN PHẨM */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $oldProduct = mysqli_query($conn, "SELECT image FROM products WHERE id = $id");
    $oldRow = mysqli_fetch_assoc($oldProduct);

    if (!empty($oldRow['image'])) {
        $oldImagePath = "../uploads/products/" . $oldRow['image'];

        if (file_exists($oldImagePath)) {
            unlink($oldImagePath);
        }
    }

    mysqli_query($conn, "DELETE FROM products WHERE id = $id");
    header("Location: products.php");
    exit();
}

/* LẤY DANH MỤC */
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

/* LẤY DANH SÁCH SẢN PHẨM */
$products = mysqli_query($conn, "
    SELECT 
        p.*,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    ORDER BY p.id DESC
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Sản phẩm</title>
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
        <a href="login.php" class="logout-link">Đăng xuất</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quản lý sản phẩm</h1>
                <p>Thêm và quản lý các linh kiện phần cứng</p>
            </div>
        </div>

        <div class="card">
            <h3>Thêm sản phẩm mới</h3>

            <form method="POST" enctype="multipart/form-data">
                <label>Tên sản phẩm</label>
                <input 
                    type="text" 
                    name="name" 
                    required 
                    placeholder="Ví dụ: RTX 4060 8GB"
                >

                <label>Danh mục</label>
                <select name="category_id" required>
                    <option value="">-- Chọn danh mục --</option>

                    <?php while ($cat = mysqli_fetch_assoc($categories)) { ?>
                        <option value="<?= $cat['id'] ?>">
                            <?= $cat['name'] ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Hãng</label>
                <input 
                    type="text" 
                    name="brand" 
                    placeholder="Ví dụ: NVIDIA, AMD, Intel, Kingston"
                >

                <label>Ảnh sản phẩm</label>
                <input type="file" name="image" accept="image/*">

                <label>Mô tả</label>
                <textarea 
                    name="description" 
                    rows="4" 
                    placeholder="Nhập mô tả sản phẩm"
                ></textarea>

                <button type="submit" name="add_product">
                    Thêm sản phẩm
                </button>
            </form>
        </div>

        <div class="card">
            <h3>Danh sách sản phẩm</h3>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Ảnh</th>
                    <th>Tên sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Hãng</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($products)) { ?>
                    <tr>
                        <td><?= $row['id'] ?></td>

                        <td>
                            <?php if (!empty($row['image'])) { ?>
                                <img 
                                    src="../uploads/products/<?= $row['image'] ?>" 
                                    class="product-thumb"
                                    alt="<?= $row['name'] ?>"
                                >
                            <?php } else { ?>
                                Chưa có ảnh
                            <?php } ?>
                        </td>

                        <td><?= $row['name'] ?></td>
                        <td><?= $row['category_name'] ?></td>
                        <td><?= $row['brand'] ?></td>
                        <td><?= $row['created_at'] ?></td>

                        <td>
                            <a 
                                class="btn-danger"
                                href="products.php?delete=<?= $row['id'] ?>"
                                onclick="return confirm('Bạn có chắc muốn xóa sản phẩm này không?')"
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