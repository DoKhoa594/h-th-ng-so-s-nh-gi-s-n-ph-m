<?php
session_start();
require '../includes/db.php';

if (!isset($_SESSION["admin"])) {
    header("Location: login.php");
    exit();
}

$scanResults = [];
$selectedProductId = isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0;

function getHtml($url) {
    $ch = curl_init();

    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 20);
    curl_setopt($ch, CURLOPT_USERAGENT,
        "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36"
    );

    $html = curl_exec($ch);
    curl_close($ch);

    return $html;
}

function extractPrice($html) {
    if (!$html) {
        return null;
    }

    preg_match_all('/([0-9]{1,3}(\.[0-9]{3})+)\s*(₫|đ|VNĐ|vnd)?/iu', $html, $matches);

    if (!empty($matches[1])) {
        $priceText = $matches[1][0];
        $priceNumber = str_replace('.', '', $priceText);

        return (int)$priceNumber;
    }

    return null;
}

if (isset($_POST['scan_product'])) {
    $product_id = (int)$_POST['product_id'];
    $selectedProductId = $product_id;

    $links = mysqli_query($conn, "
        SELECT 
            pl.id,
            pl.product_id,
            pl.shop_id,
            pl.product_url,
            p.name AS product_name,
            s.name AS shop_name
        FROM product_links pl
        JOIN products p ON pl.product_id = p.id
        JOIN shops s ON pl.shop_id = s.id
        WHERE pl.product_id = $product_id
        ORDER BY pl.id DESC
    ");

    if (mysqli_num_rows($links) == 0) {
        $scanResults[] = [
            'product' => 'Không có dữ liệu',
            'shop' => 'Không có dữ liệu',
            'url' => '#',
            'status' => 'fail',
            'message' => 'Sản phẩm này chưa được gán URL'
        ];
    }

    while ($row = mysqli_fetch_assoc($links)) {
        $html = getHtml($row['product_url']);
        $price = extractPrice($html);

        if ($price) {
            mysqli_query($conn, "
                INSERT INTO price_history(product_id, shop_id, price)
                VALUES('{$row['product_id']}', '{$row['shop_id']}', '$price')
            ");

            $scanResults[] = [
                'product' => $row['product_name'],
                'shop' => $row['shop_name'],
                'url' => $row['product_url'],
                'status' => 'success',
                'message' => number_format($price, 0, ',', '.') . 'đ'
            ];
        } else {
            $scanResults[] = [
                'product' => $row['product_name'],
                'shop' => $row['shop_name'],
                'url' => $row['product_url'],
                'status' => 'fail',
                'message' => 'Không tìm thấy giá'
            ];
        }
    }
}

$history = mysqli_query($conn, "
    SELECT 
        ph.price,
        ph.scanned_at,
        p.name AS product_name,
        s.name AS shop_name,
        s.is_own_shop
    FROM price_history ph
    JOIN products p ON ph.product_id = p.id
    JOIN shops s ON ph.shop_id = s.id
    ORDER BY ph.scanned_at DESC
    LIMIT 20
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quét giá tự động</title>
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
        <a href="logout.php" class="logout-link">Đăng xuất</a>
    </aside>

    <main class="main-content">

        <div class="topbar">
            <div>
                <h1>Quét giá tự động</h1>
                <p>Chọn một sản phẩm, hệ thống sẽ quét tất cả URL đã gán cho sản phẩm đó</p>
            </div>
        </div>

        <div class="card">
            <h3>Thực hiện quét giá</h3>

            <form method="POST">
                <label>Chọn sản phẩm cần quét</label>

                <div class="admin-search-wrapper">
                    <input 
                        type="text" 
                        id="productSearch"
                        placeholder="Nhập tên sản phẩm..."
                        autocomplete="off"
                        required
                    >

                    <input 
                        type="hidden" 
                        name="product_id" 
                        id="productId"
                        value="<?= $selectedProductId ?>"
                    >

                    <div id="productSuggestions"></div>
                </div>

                <button type="submit" name="scan_product">
                    Quét giá sản phẩm này
                </button>
            </form>
        </div>

        <?php if (!empty($scanResults)) { ?>
            <div class="card">
                <h3>Kết quả quét</h3>

                <table>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Website</th>
                        <th>URL</th>
                        <th>Trạng thái</th>
                        <th>Kết quả</th>
                    </tr>

                    <?php foreach ($scanResults as $item) { ?>
                        <tr>
                            <td><?= $item['product'] ?></td>
                            <td><?= $item['shop'] ?></td>
                            <td>
                                <?php if ($item['url'] != '#') { ?>
                                    <a href="<?= $item['url'] ?>" target="_blank">Xem link sản phẩm</a>
                                <?php } else { ?>
                                    Không có
                                <?php } ?>
                            </td>
                            <td>
                                <?php if ($item['status'] == 'success') { ?>
                                    <span class="badge-own">Thành công</span>
                                <?php } else { ?>
                                    <span class="badge-other">Thất bại</span>
                                <?php } ?>
                            </td>
                            <td><?= $item['message'] ?></td>
                        </tr>
                    <?php } ?>
                </table>
            </div>
        <?php } ?>

        <div class="card">
            <h3>Lịch sử giá gần đây</h3>

            <table>
                <tr>
                    <th>Sản phẩm</th>
                    <th>Website</th>
                    <th>Giá</th>
                    <th>Thời gian quét</th>
                </tr>

                <?php while ($row = mysqli_fetch_assoc($history)) { ?>
                    <tr>
                        <td><?= $row['product_name'] ?></td>
                        <td>
                            <?= $row['shop_name'] ?>
                            <?php if ($row['is_own_shop'] == 1) { ?>
                                <span class="badge-own">TNC</span>
                            <?php } ?>
                        </td>
                        <td>
                            <strong><?= number_format($row['price'], 0, ',', '.') ?>đ</strong>
                        </td>
                        <td><?= $row['scanned_at'] ?></td>
                    </tr>
                <?php } ?>
            </table>
        </div>

    </main>

</div>

<script>
const products = [
    <?php
    $productData = mysqli_query($conn, "SELECT * FROM products ORDER BY name ASC");
    while ($p = mysqli_fetch_assoc($productData)) {
        echo "{ id: " . $p['id'] . ", name: " . json_encode($p['name']) . " },";
    }
    ?>
];

const selectedProductId = "<?= $selectedProductId ?>";
const input = document.getElementById("productSearch");
const hiddenInput = document.getElementById("productId");
const suggestions = document.getElementById("productSuggestions");

if (selectedProductId !== "0") {
    const selectedProduct = products.find(p => p.id == selectedProductId);
    if (selectedProduct) {
        input.value = selectedProduct.name;
        hiddenInput.value = selectedProduct.id;
    }
}

input.addEventListener("keyup", function () {
    const keyword = this.value.toLowerCase().trim();
    suggestions.innerHTML = "";
    hiddenInput.value = "";

    if (keyword.length < 1) {
        suggestions.style.display = "none";
        return;
    }

    const filtered = products.filter(p =>
        p.name.toLowerCase().includes(keyword)
    ).slice(0, 8);

    if (filtered.length === 0) {
        suggestions.style.display = "none";
        return;
    }

    filtered.forEach(product => {
        const item = document.createElement("div");
        item.className = "admin-suggestion-item";
        item.innerText = product.name;

        item.addEventListener("click", function () {
            input.value = product.name;
            hiddenInput.value = product.id;
            suggestions.style.display = "none";
        });

        suggestions.appendChild(item);
    });

    suggestions.style.display = "block";
});

document.addEventListener("click", function (e) {
    if (!e.target.closest(".admin-search-wrapper")) {
        suggestions.style.display = "none";
    }
});
</script>

</body>
</html>