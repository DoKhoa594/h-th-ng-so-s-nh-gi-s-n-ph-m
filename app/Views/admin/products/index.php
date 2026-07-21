<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Sản phẩm</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php require __DIR__ . '/../../layouts/admin-sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quản lý sản phẩm</h1>
                <p>Thêm và quản lý sản phẩm cần theo dõi giá thị trường</p>
            </div>
        </div>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

        <div class="card">
            <h3>Thêm sản phẩm mới</h3>

            <form method="POST" action="/admin/products/store" enctype="multipart/form-data">
                <label>Tên sản phẩm</label>
                <input 
                    type="text" 
                    name="name" 
                    required 
                    placeholder="Ví dụ: Laptop HP EliteBook, RTX 4060..."
                >

                <label>Danh mục</label>
                <select name="category_id" required>
                    <option value="">-- Chọn danh mục --</option>

                    <?php while ($category = mysqli_fetch_assoc($categories)) { ?>
                        <option value="<?= e($category['id']) ?>">
                            <?= e($category['name']) ?>
                        </option>
                    <?php } ?>
                </select>

                <label>Thương hiệu</label>
                <input 
                    type="text" 
                    name="brand" 
                    placeholder="Ví dụ: HP, ASUS, NVIDIA, Kingston..."
                >

                <label>Ảnh sản phẩm</label>
                <input type="file" name="image" accept="image/*">

                <label>Mô tả</label>
                <textarea 
                    name="description" 
                    rows="4"
                    placeholder="Nhập mô tả ngắn về sản phẩm..."
                ></textarea>

                <button type="submit">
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
                    <th>Thương hiệu</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($products)) { ?>
                    <tr>
                        <td><?= e($row['id']) ?></td>

                        <td>
                            <?php if (!empty($row['image'])) { ?>
                                <img 
                                    src="/uploads/products/<?= e($row['image']) ?>" 
                                    width="70"
                                    style="border-radius: 8px;"
                                >
                            <?php } else { ?>
                                Chưa có ảnh
                            <?php } ?>
                        </td>

                        <td>
                            <strong><?= e($row['name']) ?></strong>
                        </td>

                        <td>
                            <?= e($row['category_name'] ?? 'Chưa có') ?>
                        </td>

                        <td>
                            <?= e($row['brand']) ?>
                        </td>

                        <td>
                            <?= e($row['created_at']) ?>
                        </td>

                        <td>
                            <a 
                                class="btn-danger"
                                href="/admin/products/delete?id=<?= e($row['id']) ?>"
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