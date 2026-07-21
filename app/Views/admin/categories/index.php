<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Danh mục</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php require __DIR__ . '/../../layouts/admin-sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quản lý danh mục</h1>
                <p>Thêm và quản lý danh mục linh kiện phần cứng</p>
            </div>
        </div>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

        <div class="card">
            <h3>Thêm danh mục mới</h3>

            <form method="POST" action="/admin/categories/store">
                <label>Tên danh mục</label>
                <input 
                    type="text" 
                    name="name" 
                    required 
                    placeholder="Ví dụ: CPU, GPU, RAM, SSD, Mainboard"
                >

                <button type="submit">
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
                        <td><?= e($row['id']) ?></td>
                        <td><?= e($row['name']) ?></td>
                        <td><?= e($row['created_at']) ?></td>
                        <td>
                            <a 
                                class="btn-danger"
                                href="/admin/categories/delete?id=<?= e($row['id']) ?>"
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