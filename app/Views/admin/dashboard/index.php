<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Dashboard quản trị</title>
    <link rel="stylesheet" href="/assets/css/admin.css">
</head>
<body>

<div class="admin-layout">

    <?php require __DIR__ . '/../../layouts/admin-sidebar.php'; ?>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Dashboard theo dõi giá thị trường</h1>
                <p>Tổng quan dữ liệu quét giá và so sánh giá TNC với các website đối thủ</p>
            </div>

            <div class="topbar-user">
                Xin chào, <strong><?= e($_SESSION['admin']) ?></strong>
            </div>
        </div>

        <?php require __DIR__ . '/../../layouts/admin-flash.php'; ?>

        <div class="dashboard-grid">
            <div class="stat-card">
                <div>
                    <p>Tổng sản phẩm</p>
                    <h2><?= e($totalProducts) ?></h2>
                </div>
                <span>SP</span>
            </div>

            <div class="stat-card">
                <div>
                    <p>Tổng website</p>
                    <h2><?= e($totalShops) ?></h2>
                </div>
                <span>WEB</span>
            </div>

            <div class="stat-card">
                <div>
                    <p>URL theo dõi</p>
                    <h2><?= e($totalLinks) ?></h2>
                </div>
                <span>URL</span>
            </div>

            <div class="stat-card">
                <div>
                    <p>Cập nhật hôm nay</p>
                    <h2><?= e($scansToday) ?></h2>
                </div>
                <span>GIÁ</span>
            </div>
        </div>

        <div class="dashboard-grid small-grid">
            <div class="info-card danger-card">
                <p>Cảnh báo giá</p>
                <h3><?= e($alertHigher) ?> sản phẩm</h3>
                <span>TNC đang cao hơn giá thấp nhất của đối thủ</span>
            </div>

            <div class="info-card success-card">
                <p>Lợi thế giá</p>
                <h3><?= e($lowerCount) ?> sản phẩm</h3>
                <span>TNC đang rẻ hơn giá thấp nhất của đối thủ</span>
            </div>

            <div class="info-card">
                <p>Tổng bản ghi giá</p>
                <h3><?= e($totalPrices) ?> bản ghi</h3>
                <span>Dữ liệu được lưu trong lịch sử giá</span>
            </div>

            <div class="info-card">
                <p>Website nhiều URL nhất</p>
                <h3><?= e($topShop['name'] ?? 'Chưa có') ?></h3>
                <span><?= e($topShop['total_links'] ?? 0) ?> URL sản phẩm</span>
            </div>
        </div>

       <div class="card">
    <div class="card-header-row">
        <div>
            <h3>Bảng so sánh giá TNC với thị trường</h3>
            <p>So sánh giá mới nhất của TNC với giá thấp nhất từ các website khác.</p>
        </div>

        <div class="mini-actions">
            <a href="/admin/product-links" class="btn-secondary-link">Gán URL</a>
            <a href="/admin/scan-price" class="btn-primary-link">Quét giá</a>
        </div>
    </div>

    <div class="dashboard-filter-bar">
        <div class="filter-group">
            <label>Tìm kiếm sản phẩm</label>
            <input 
                type="text" 
                id="dashboardSearch" 
                placeholder="Nhập tên sản phẩm, thương hiệu, danh mục..."
            >
        </div>

        <div class="filter-group">
            <label>Lọc trạng thái</label>
            <select id="statusFilter">
                <option value="all">Tất cả trạng thái</option>
                <option value="higher">TNC cao hơn thị trường</option>
                <option value="lower">TNC có lợi thế giá</option>
                <option value="equal">Bằng giá thấp nhất</option>
                <option value="no_tnc">Thiếu giá TNC</option>
                <option value="no_market">Thiếu giá đối thủ</option>
                <option value="no_price">Chưa có dữ liệu</option>
            </select>
        </div>

        <div class="filter-group">
            <label>Số dòng mỗi trang</label>
            <select id="perPageSelect">
                <option value="10">10 dòng</option>
                <option value="20">20 dòng</option>
                <option value="50">50 dòng</option>
            </select>
        </div>
    </div>

    <div class="table-info-row">
        <span id="resultCount">Đang hiển thị 0 sản phẩm</span>
    </div>

    <table id="compareTable">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Danh mục</th>
                <th>Giá TNC</th>
                <th>Giá thấp nhất đối thủ</th>
                <th>Đối thủ rẻ nhất</th>
                <th>Chênh lệch</th>
                <th>%</th>
                <th>Trạng thái</th>
                <th>Hành động</th>
            </tr>
        </thead>

        <tbody id="compareTableBody">
            <?php if (empty($compareRows)) { ?>
                <tr class="no-data-row">
                    <td colspan="9" class="text-center">Chưa có dữ liệu sản phẩm.</td>
                </tr>
            <?php } ?>

            <?php foreach ($compareRows as $row) { ?>
                <tr 
                    class="compare-row"
                    data-status="<?= e($row['status']) ?>"
                    data-search="<?= e(strtolower(
                        ($row['product_name'] ?? '') . ' ' .
                        ($row['brand'] ?? '') . ' ' .
                        ($row['category_name'] ?? '') . ' ' .
                        ($row['cheapest_shop'] ?? '')
                    )) ?>"
                >
                    <td>
                        <strong><?= e($row['product_name']) ?></strong>

                        <?php if (!empty($row['brand'])) { ?>
                            <br>
                            <small><?= e($row['brand']) ?></small>
                        <?php } ?>
                    </td>

                    <td><?= e($row['category_name'] ?? 'Chưa có') ?></td>

                    <td>
                        <strong><?= formatMoney($row['own_price']) ?></strong>
                        <br>
                        <small><?= formatDateTimeVN($row['own_updated_at']) ?></small>
                    </td>

                    <td>
                        <strong><?= formatMoney($row['market_min']) ?></strong>

                        <?php if (!empty($row['market_max']) && $row['market_max'] != $row['market_min']) { ?>
                            <br>
                            <small>Cao nhất: <?= formatMoney($row['market_max']) ?></small>
                        <?php } ?>

                        <br>
                        <small><?= e($row['market_count']) ?> website có dữ liệu</small>
                    </td>

                    <td><?= e($row['cheapest_shop'] ?? 'Chưa có') ?></td>

                    <td>
                        <?php if ($row['difference'] === null) { ?>
                            <span class="muted-text">Chưa đủ dữ liệu</span>
                        <?php } elseif ($row['difference'] > 0) { ?>
                            <span class="diff-danger">
                                +<?= number_format($row['difference'], 0, ',', '.') ?>đ
                            </span>
                        <?php } elseif ($row['difference'] < 0) { ?>
                            <span class="diff-success">
                                -<?= number_format(abs($row['difference']), 0, ',', '.') ?>đ
                            </span>
                        <?php } else { ?>
                            <span class="diff-neutral">0đ</span>
                        <?php } ?>
                    </td>

                    <td>
                        <?php if ($row['percent_diff'] === null) { ?>
                            -
                        <?php } elseif ($row['percent_diff'] > 0) { ?>
                            <span class="diff-danger">+<?= e($row['percent_diff']) ?>%</span>
                        <?php } elseif ($row['percent_diff'] < 0) { ?>
                            <span class="diff-success"><?= e($row['percent_diff']) ?>%</span>
                        <?php } else { ?>
                            0%
                        <?php } ?>
                    </td>

                    <td>
                        <span class="status-pill status-<?= e($row['status']) ?>">
                            <?= e($row['status_text']) ?>
                        </span>
                    </td>

                    <td>
                        <div class="table-actions">
                            <a href="/admin/scan-price?product_id=<?= e($row['product_id']) ?>">Quét</a>
                            <a href="/admin/prices">Nhập giá</a>
                        </div>
                    </td>
                </tr>
            <?php } ?>

            <tr id="emptyFilterRow" style="display: none;">
                <td colspan="9" class="text-center">
                    Không tìm thấy sản phẩm phù hợp.
                </td>
            </tr>
        </tbody>
    </table>

    <div class="pagination-bar">
        <button type="button" id="prevPage">Trước</button>

        <span id="pageInfo">Trang 1 / 1</span>

        <button type="button" id="nextPage">Sau</button>
    </div>
</div>

            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Danh mục</th>
                    <th>Giá TNC</th>
                    <th>Giá thấp nhất đối thủ</th>
                    <th>Đối thủ rẻ nhất</th>
                    <th>Chênh lệch</th>
                    <th>Trạng thái</th>
                </tr>

                <?php if (empty($compareRows)) { ?>
                    <tr>
                        <td colspan="7" class="text-center">
                            Chưa có dữ liệu sản phẩm.
                        </td>
                    </tr>
                <?php } ?>

                <?php foreach ($compareRows as $row) { ?>
                    <tr>
                        <td>
                            <strong><?= e($row['product_name']) ?></strong>
                            <?php if (!empty($row['brand'])) { ?>
                                <br>
                                <small><?= e($row['brand']) ?></small>
                            <?php } ?>
                        </td>

                        <td>
                            <?= e($row['category_name'] ?? 'Chưa có') ?>
                        </td>

                        <td>
                            <strong><?= formatMoney($row['own_price']) ?></strong>
                            <?php if (!empty($row['own_updated_at'])) { ?>
                                <br>
                                <small><?= formatDateTimeVN($row['own_updated_at']) ?></small>
                            <?php } ?>
                        </td>

                        <td>
                            <strong><?= formatMoney($row['market_min']) ?></strong>

                            <?php if (!empty($row['market_max']) && $row['market_max'] != $row['market_min']) { ?>
                                <br>
                                <small>Cao nhất: <?= formatMoney($row['market_max']) ?></small>
                            <?php } ?>
                        </td>

                        <td>
                            <?= e($row['cheapest_shop'] ?? 'Chưa có') ?>
                        </td>

                        <td>
                            <?php if ($row['difference'] === null) { ?>
                                <span class="muted-text">Chưa đủ dữ liệu</span>
                            <?php } elseif ($row['difference'] > 0) { ?>
                                <span class="diff-danger">
                                    +<?= number_format($row['difference'], 0, ',', '.') ?>đ
                                </span>
                            <?php } elseif ($row['difference'] < 0) { ?>
                                <span class="diff-success">
                                    -<?= number_format(abs($row['difference']), 0, ',', '.') ?>đ
                                </span>
                            <?php } else { ?>
                                <span class="diff-neutral">0đ</span>
                            <?php } ?>
                        </td>

                        <td>
                            <span class="status-pill status-<?= e($row['status']) ?>">
                                <?= e($row['status_text']) ?>
                            </span>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>

        <div class="card">
            <h3>Lịch sử cập nhật giá gần đây</h3>

            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Website</th>
                    <th>Giá</th>
                    <th>Thời gian</th>
                </tr>

                <?php if (empty($recentScans)) { ?>
                    <tr>
                        <td colspan="4" class="text-center">
                            Chưa có lịch sử giá.
                        </td>
                    </tr>
                <?php } ?>

                <?php foreach ($recentScans as $row) { ?>
                    <tr>
                        <td><?= e($row['product_name']) ?></td>

                        <td>
                            <?= e($row['shop_name']) ?>

                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">TNC</span>
                            <?php } else { ?>
                                <span class="badge-other">Đối thủ</span>
                            <?php } ?>
                        </td>

                        <td>
                            <strong><?= formatMoney($row['price']) ?></strong>
                        </td>

                        <td>
                            <?= formatDateTimeVN($row['scanned_at']) ?>
                        </td>
                    </tr>
                <?php } ?>
            </table>
        </div>

    </main>

</div>
<script>
const searchInput = document.getElementById('dashboardSearch');
const statusFilter = document.getElementById('statusFilter');
const perPageSelect = document.getElementById('perPageSelect');
const rows = Array.from(document.querySelectorAll('.compare-row'));
const emptyFilterRow = document.getElementById('emptyFilterRow');
const resultCount = document.getElementById('resultCount');
const pageInfo = document.getElementById('pageInfo');
const prevPage = document.getElementById('prevPage');
const nextPage = document.getElementById('nextPage');

let currentPage = 1;

function getFilteredRows() {
    const keyword = searchInput.value.trim().toLowerCase();
    const status = statusFilter.value;

    return rows.filter(row => {
        const rowSearch = row.dataset.search || '';
        const rowStatus = row.dataset.status || '';

        const matchKeyword = rowSearch.includes(keyword);
        const matchStatus = status === 'all' || rowStatus === status;

        return matchKeyword && matchStatus;
    });
}

function renderTable() {
    const filteredRows = getFilteredRows();
    const perPage = parseInt(perPageSelect.value);
    const totalPages = Math.max(1, Math.ceil(filteredRows.length / perPage));

    if (currentPage > totalPages) {
        currentPage = totalPages;
    }

    const start = (currentPage - 1) * perPage;
    const end = start + perPage;

    rows.forEach(row => {
        row.style.display = 'none';
    });

    filteredRows.slice(start, end).forEach(row => {
        row.style.display = '';
    });

    if (filteredRows.length === 0 && rows.length > 0) {
        emptyFilterRow.style.display = '';
    } else {
        emptyFilterRow.style.display = 'none';
    }

    resultCount.textContent = `Đang hiển thị ${filteredRows.length} sản phẩm`;

    pageInfo.textContent = `Trang ${currentPage} / ${totalPages}`;

    prevPage.disabled = currentPage <= 1;
    nextPage.disabled = currentPage >= totalPages;
}

searchInput.addEventListener('input', function () {
    currentPage = 1;
    renderTable();
});

statusFilter.addEventListener('change', function () {
    currentPage = 1;
    renderTable();
});

perPageSelect.addEventListener('change', function () {
    currentPage = 1;
    renderTable();
});

prevPage.addEventListener('click', function () {
    if (currentPage > 1) {
        currentPage--;
        renderTable();
    }
});

nextPage.addEventListener('click', function () {
    const filteredRows = getFilteredRows();
    const perPage = parseInt(perPageSelect.value);
    const totalPages = Math.max(1, Math.ceil(filteredRows.length / perPage));

    if (currentPage < totalPages) {
        currentPage++;
        renderTable();
    }
});

renderTable();
</script>
</body>
</html>