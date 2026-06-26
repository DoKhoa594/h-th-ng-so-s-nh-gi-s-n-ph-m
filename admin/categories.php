<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

/* THÊM DANH MỤC */
if (isset($_POST['add_category'])) {
    $name = $_POST['name'];

    mysqli_query($conn, "INSERT INTO categories(name) VALUES('$name')");
    header("Location: categories.php");
    exit();
}

/* XÓA DANH MỤC */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    mysqli_query($conn, "DELETE FROM categories WHERE id = $id");
    header("Location: categories.php");
    exit();
}

/* LẤY DANH SÁCH DANH MỤC */
$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Danh mục</title>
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
        <a href="login.php" class="logout-link">Đăng xuất</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quản lý danh mục</h1>
                <p>Thêm và quản lý danh mục linh kiện phần cứng</p>
            </div>
        </div>

        <div class="card">
            <h3>Thêm danh mục mới</h3>

            <form method="POST">
                <label>Tên danh mục</label>
                <input 
                    type="text" 
                    name="name" 
                    required 
                    placeholder="Ví dụ: CPU, GPU, RAM, SSD, Mainboard"
                >

                <button type="submit" name="add_category">
                    Thêm danh mục
                </button>
            </form>
        </div>

        <div class="card">
            <h3>Danh sách danh mục</h3>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Tên danh mục</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($categories)) { ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= $row['name'] ?></td>
                        <td><?= $row['created_at'] ?></td>
                        <td>
                            <a 
                                class="btn-danger"
                                href="categories.php?delete=<?= $row['id'] ?>"
                                onclick="return confirm('Bạn có chắc muốn xóa danh mục này không?')"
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