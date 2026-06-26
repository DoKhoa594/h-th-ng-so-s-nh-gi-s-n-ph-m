<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

/* THÊM DOANH NGHIỆP */
if (isset($_POST['add_shop'])) {
    $name = $_POST['name'];
    $website = $_POST['website'];
    $is_own_shop = isset($_POST['is_own_shop']) ? 1 : 0;

    $sql = "INSERT INTO shops(name, website, is_own_shop)
            VALUES('$name', '$website', '$is_own_shop')";

    mysqli_query($conn, $sql);
    header("Location: shops.php");
    exit();
}

/* XÓA DOANH NGHIỆP */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    mysqli_query($conn, "DELETE FROM shops WHERE id = $id");
    header("Location: shops.php");
    exit();
}

/* LẤY DANH SÁCH DOANH NGHIỆP */
$shops = mysqli_query($conn, "SELECT * FROM shops ORDER BY id DESC");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Doanh nghiệp</title>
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
                <h1>Quản lý doanh nghiệp</h1>
                <p>Thêm và quản lý các doanh nghiệp dùng để so sánh giá sản phẩm</p>
            </div>
        </div>

        <div class="card">
            <h3>Thêm doanh nghiệp mới</h3>

            <form method="POST">
                <label>Tên doanh nghiệp</label>
                <input 
                    type="text" 
                    name="name" 
                    required 
                    placeholder="Ví dụ: Doanh nghiệp X, GearVN, Phong Vũ"
                >

                <label>Website</label>
                <input 
                    type="text" 
                    name="website" 
                    placeholder="https://example.com"
                >

                <label class="checkbox-label">
                    <input type="checkbox" name="is_own_shop">
                    Đây là doanh nghiệp của mình
                </label>

                <button type="submit" name="add_shop">
                    Thêm doanh nghiệp
                </button>
            </form>
        </div>

        <div class="card">
            <h3>Danh sách doanh nghiệp</h3>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Tên doanh nghiệp</th>
                    <th>Website</th>
                    <th>Loại doanh nghiệp</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($shops)) { ?>
                    <tr>
                        <td><?= $row['id'] ?></td>
                        <td><?= $row['name'] ?></td>
                        <td><?= $row['website'] ?></td>
                        <td>
                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">Doanh nghiệp của mình</span>
                            <?php } else { ?>
                                <span class="badge-other">Đối thủ cạnh tranh</span>
                            <?php } ?>
                        </td>
                        <td><?= $row['created_at'] ?></td>
                        <td>
                            <a 
                                class="btn-danger"
                                href="shops.php?delete=<?= $row['id'] ?>"
                                onclick="return confirm('Bạn có chắc muốn xóa doanh nghiệp này không?')"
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