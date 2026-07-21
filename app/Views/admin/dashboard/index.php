<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Dashboard MVC</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div style="padding: 40px;">
    <h1>Dashboard MVC đã chạy</h1>

    <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

    <p>
        Xin chào, <strong><?= e($_SESSION['admin']) ?></strong>
    </p>

    <p>
        Tổng sản phẩm hiện có:
        <strong><?= e($totalProducts) ?></strong>
    </p>

    <p>Nếu thấy trang này là MVC đã kết nối database thành công.</p>

    <a href="/admin/logout">Đăng xuất</a>
</div>

</body>
</html>