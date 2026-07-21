<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý Doanh nghiệp / Website</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php require __DIR__ . '/../../layouts/admin-sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quản lý doanh nghiệp / website</h1>
                <p>Thêm và quản lý các website dùng để so sánh giá sản phẩm</p>
            </div>
        </div>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

        <div class="card">
            <h3>Thêm website mới</h3>

            <form method="POST" action="/admin/shops/store">
                <label>Tên website / Doanh nghiệp</label>
                <input 
                    type="text" 
                    name="name" 
                    required 
                    placeholder="Ví dụ: Thành Nhân TNC, GearVN, Phong Vũ"
                >

                <label>Website</label>
                <input 
                    type="text" 
                    name="website" 
                    placeholder="https://example.com"
                >

                <label class="checkbox-label">
                    <input type="checkbox" name="is_own_shop">
                    Đây là website của Thành Nhân TNC
                </label>

                <button type="submit">
                    Thêm website
                </button>
            </form>
        </div>

        <div class="card">
            <h3>Danh sách website</h3>

            <table>
                <tr>
                    <th>ID</th>
                    <th>Tên website</th>
                    <th>Website</th>
                    <th>Loại</th>
                    <th>Ngày tạo</th>
                    <th>Hành động</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($shops)) { ?>
                    <tr>
                        <td><?= e($row['id']) ?></td>

                        <td>
                            <strong><?= e($row['name']) ?></strong>
                        </td>

                        <td>
                            <?php if (!empty($row['website'])) { ?>
                                <a href="<?= e($row['website']) ?>" target="_blank">
                                    <?= e($row['website']) ?>
                                </a>
                            <?php } else { ?>
                                Chưa có
                            <?php } ?>
                        </td>

                        <td>
                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">TNC</span>
                            <?php } else { ?>
                                <span class="badge-other">Doanh nghiệp</span>
                            <?php } ?>
                        </td>

                        <td><?= e($row['created_at']) ?></td>

                        <td>
                            <a 
                                class="btn-danger"
                                href="/admin/shops/delete?id=<?= e($row['id']) ?>"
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