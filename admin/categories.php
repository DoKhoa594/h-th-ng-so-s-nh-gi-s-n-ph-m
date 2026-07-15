<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

/* THÔNG BÁO */
function setNotice($type, $message) {
    $_SESSION['notice'] = [
        'type' => $type,
        'message' => $message
    ];
}

function showNotice() {
    if (!isset($_SESSION['notice'])) {
        return;
    }

    $type = $_SESSION['notice']['type'];
    $message = $_SESSION['notice']['message'];

    $icon = 'ⓘ';
    $title = 'Thông báo';

    if ($type == 'success') {
        $icon = '✓';
        $title = 'Thành công';
    } elseif ($type == 'error') {
        $icon = '✕';
        $title = 'Thất bại';
    } elseif ($type == 'warning') {
        $icon = '!';
        $title = 'Cảnh báo';
    }

    echo '
        <div class="page-alert alert-' . $type . '">
            <div class="alert-icon">' . $icon . '</div>
            <div class="alert-content">
                <strong>' . $title . '</strong>
                <p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>
            </div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>
        </div>
    ';

    unset($_SESSION['notice']);
}

/* THÊM DANH MỤC */
if (isset($_POST['add_category'])) {
    $name = $_POST['name'];

    $result = mysqli_query($conn, "INSERT INTO categories(name) VALUES('$name')");

    if ($result) {
        setNotice('success', 'Thêm danh mục mới thành công.');
    } else {
        setNotice('error', 'Không thể thêm danh mục. Vui lòng thử lại.');
    }

    header("Location: categories.php");
    exit();
}

/* XÓA DANH MỤC */
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];

    $result = mysqli_query($conn, "DELETE FROM categories WHERE id = $id");

    if ($result) {
        setNotice('success', 'Xóa danh mục thành công.');
    } else {
        setNotice('error', 'Không thể xóa danh mục này vì có thể đang có sản phẩm thuộc danh mục đó.');
    }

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

    <style>
        .page-alert {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 16px 18px;
            margin-bottom: 22px;
            border-radius: 14px;
            border: 1px solid transparent;
            box-shadow: 0 4px 14px rgba(0,0,0,0.06);
            animation: slideDown 0.25s ease;
        }

        .alert-icon {
            width: 36px;
            height: 36px;
            min-width: 36px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            color: white;
        }

        .alert-content strong {
            display: block;
            margin-bottom: 4px;
            font-size: 15px;
        }

        .alert-content p {
            margin: 0;
            font-size: 14px;
            color: #444;
        }

        .alert-close {
            margin-left: auto;
            border: none;
            background: transparent;
            font-size: 24px;
            cursor: pointer;
            opacity: 0.6;
            line-height: 1;
        }

        .alert-close:hover {
            opacity: 1;
        }

        .alert-success {
            background: #e8f5ee;
            border-color: #b7e2c8;
            color: #005c2f;
        }

        .alert-success .alert-icon {
            background: #006837;
        }

        .alert-error {
            background: #fff1f0;
            border-color: #ffccc7;
            color: #b42318;
        }

        .alert-error .alert-icon {
            background: #d93025;
        }

        .alert-warning {
            background: #fff8e1;
            border-color: #ffe08a;
            color: #8a5a00;
        }

        .alert-warning .alert-icon {
            background: #f9ab00;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-8px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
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
        <a href="login.php" class="logout-link">Đăng xuất</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quản lý danh mục</h1>
                <p>Thêm và quản lý danh mục linh kiện phần cứng</p>
            </div>
        </div>

        <?php showNotice(); ?>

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