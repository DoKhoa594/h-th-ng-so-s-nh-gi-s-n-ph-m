<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng nhập quản trị</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="login-page">
    <div class="login-box">
        <h2>Thành Nhân TNC</h2>
        <p>Đăng nhập hệ thống theo dõi giá</p>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

        <form method="POST" action="/admin/login">
            <label>Tài khoản</label>
            <input type="text" name="username" required placeholder="admin">

            <label>Mật khẩu</label>
            <input type="password" name="password" required placeholder="******">

            <button type="submit">Đăng nhập</button>
        </form>
    </div>
</div>

</body>
</html>