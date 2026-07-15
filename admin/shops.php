<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

function e($text) {
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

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
        <div class="page-alert alert-' . e($type) . '">
            <div class="alert-icon">' . $icon . '</div>
            <div class="alert-content">
                <strong>' . $title . '</strong>
                <p>' . e($message) . '</p>
            </div>
            <button type="button" class="alert-close" onclick="this.parentElement.remove()">×</button>
        </div>
    ';

    unset($_SESSION['notice']);
}

/* THÊM WEBSITE / ĐỐI THỦ */
if (isset($_POST['add_shop'])) {
    $name = trim($_POST['name']);
    $website = trim($_POST['website']);
    $is_own_shop = isset($_POST['is_own_shop']) ? 1 : 0;

    if ($name == '') {
        setNotice('warning', 'Vui lòng nhập tên website.');
        header("Location: shops.php");
        exit();
    }

    $stmt = mysqli_prepare($conn, "
        INSERT INTO shops(name, website, is_own_shop)
        VALUES(?, ?, ?)
    ");

    mysqli_stmt_bind_param($stmt, "ssi", $name, $website, $is_own_shop);

    if (mysqli_stmt_execute($stmt)) {
        if ($is_own_shop == 1) {
            setNotice('success', 'Đã thêm website của Thành Nhân TNC vào hệ thống.');
        } else {
            setNotice('success', 'Đã thêm website thành công.');
        }
    } else {
        setNotice('error', 'Không thể thêm website. Vui lòng thử lại.');
    }

    header("Location: shops.php");
    exit();
}

/* XÓA WEBSITE / ĐỐI THỦ */
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    if ($id <= 0) {
        setNotice('error', 'Dữ liệu xóa không hợp lệ.');
        header("Location: shops.php");
        exit();
    }

    $stmt = mysqli_prepare($conn, "DELETE FROM shops WHERE id = ?");
    mysqli_stmt_bind_param($stmt, "i", $id);

    if (mysqli_stmt_execute($stmt)) {
        setNotice('success', 'Đã xóa website khỏi danh sách theo dõi.');
    } else {
        setNotice('error', 'Không thể xóa website này vì có thể đang được dùng trong URL sản phẩm hoặc lịch sử giá.');
    }

    header("Location: shops.php");
    exit();
}

/* LẤY DANH SÁCH WEBSITE / ĐỐI THỦ */
$shops = mysqli_query($conn, "
    SELECT * 
    FROM shops 
    ORDER BY is_own_shop DESC, id DESC
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý website</title>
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

        .form-note {
            padding: 14px 16px;
            background: #f4f7f5;
            border-left: 4px solid #006837;
            border-radius: 10px;
            margin-bottom: 18px;
            color: #333;
            font-size: 14px;
            line-height: 1.5;
        }

        .website-link {
            color: #006837;
            font-weight: 600;
            text-decoration: none;
            word-break: break-all;
        }

        .website-link:hover {
            text-decoration: underline;
        }

        .type-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 11px;
            border-radius: 999px;
            font-size: 13px;
            font-weight: 700;
            white-space: nowrap;
        }

        .type-own {
            background: #e6f4ea;
            color: #006837;
        }

        .type-rival {
            background: #eef5ff;
            color: #0b57d0;
        }

        .empty-row {
            text-align: center;
            padding: 26px;
            color: #666;
        }

        .btn-danger {
            display: inline-block;
            padding: 8px 13px;
            border-radius: 8px;
            background: #d93025;
            color: white;
            text-decoration: none;
            font-weight: 600;
            white-space: nowrap;
        }

        .btn-danger:hover {
            background: #b42318;
        }

        .checkbox-label {
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 14px 0;
        }

        table th {
            white-space: nowrap;
        }

        table td {
            vertical-align: middle;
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
        <a href="product-links.php">URL sản phẩm</a>
        <a href="scan-price.php">Quét giá</a>
        <a href="prices.php">Giá thủ công</a>
        <a href="logout.php" class="logout-link">Đăng xuất</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quản lý doanh nghiệp / website</h1>
                <p>Thêm và quản lý các website dùng để theo dõi, quét và so sánh giá sản phẩm.</p>
            </div>
        </div>

        <?php showNotice(); ?>

        <div class="card">
            <h3>Thêm website mới</h3>

            <div class="form-note">
                Website của doanh nghiệp là <strong>Thành Nhân TNC</strong>.  
                Các website còn lại được xem là doanh nghiệp khác để hệ thống so sánh giá thị trường.
            </div>

            <form method="POST">
                <label>Tên website / doanh nghiệp</label>
                <input 
                    type="text" 
                    name="name" 
                    required 
                    placeholder="Ví dụ: Thành Nhân TNC, GearVN, Phong Vũ, An Phát"
                >

                <label>Địa chỉ website</label>
                <input 
                    type="text" 
                    name="website" 
                    placeholder="Ví dụ: https://tnc.com.vn"
                >

                <label class="checkbox-label">
                    <input type="checkbox" name="is_own_shop">
                    Đây là website của Thành Nhân TNC
                </label>

                <button type="submit" name="add_shop">
                    Thêm website
                </button>
            </form>
        </div>

        <div class="card">
            <h3>Danh sách website theo dõi</h3>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Tên website</th>
                    <th>Địa chỉ</th>
                    <th>Loại</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>

                <?php if (mysqli_num_rows($shops) == 0) { ?>
                    <tr>
                        <td colspan="6" class="empty-row">
                            Chưa có website nào trong hệ thống.
                        </td>
                    </tr>
                <?php } ?>

                <?php while ($row = mysqli_fetch_assoc($shops)) { ?>
                    <tr>
                        <td><?= e($row['id']) ?></td>

                        <td>
                            <strong><?= e($row['name']) ?></strong>
                        </td>

                        <td>
                            <?php if (!empty($row['website'])) { ?>
                                <a 
                                    class="website-link" 
                                    href="<?= e($row['website']) ?>" 
                                    target="_blank"
                                >
                                    <?= e($row['website']) ?>
                                </a>
                            <?php } else { ?>
                                <span class="type-badge type-rival">Chưa nhập website</span>
                            <?php } ?>
                        </td>

                        <td>
                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="type-badge type-own">✓ TNC</span>
                            <?php } else { ?>
                                <span class="type-badge type-rival">Doanh nghiệp khác</span>
                            <?php } ?>
                        </td>

                        <td>
                            <?= isset($row['created_at']) ? e($row['created_at']) : 'Chưa có' ?>
                        </td>

                        <td>
                            <a 
                                class="btn-danger"
                                href="shops.php?delete=<?= e($row['id']) ?>"
                                onclick="return confirm('Bạn có chắc muốn xóa website này không?')"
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