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

function cleanPrice($priceText) {
    $priceText = strip_tags($priceText);
    $priceText = html_entity_decode($priceText, ENT_QUOTES, 'UTF-8');

    if (preg_match('/[0-9]{1,3}([.,][0-9]{3})+/', $priceText, $match)) {
        $priceNumber = str_replace(['.', ','], '', $match[0]);

        if ($priceNumber >= 100000 && $priceNumber <= 300000000) {
            return (int)$priceNumber;
        }
    }

    return null;
}

function extractDefault($html) {
    if (!$html) {
        return null;
    }

    preg_match_all('/([0-9]{1,3}([.,][0-9]{3})+)\s*(₫|đ|VNĐ|vnd)?/iu', $html, $matches);

    if (!empty($matches[1])) {
        $prices = [];

        foreach ($matches[1] as $priceText) {
            $price = cleanPrice($priceText);

            if ($price && $price >= 100000 && $price <= 300000000) {
                $prices[] = $price;
            }
        }

        if (!empty($prices)) {
            sort($prices);
            return $prices[0];
        }
    }

    return null;
}

function extractGearVN($html) {
    if (!$html) {
        return null;
    }

    $patterns = [
    
        // <div class="product-price has-countdown notyet">
        //     <span class="pro-price">25.790.000đ</span>
        //     <del>29.090.000đ</del>
        // </div>
        '/<div[^>]*class=["\'][^"\']*product-price[^"\']*["\'][^>]*>.*?<span[^>]*class=["\'][^"\']*pro-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // Bắt trực tiếp giá sale
        '/<span[^>]*class=["\'][^"\']*pro-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // Dự phòng các class cũ của GearVN
        '/<span[^>]*class=["\'][^"\']*proloop-price-highlight[^"\']*["\'][^>]*>(.*?)<\/span>/is',
        '/<span[^>]*class=["\'][^"\']*product-price-highlight[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // Dự phòng chung
        '/<[^>]*class=["\'][^"\']*(sale-price|special-price|current-price|price-new|price-sale)[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $text = isset($match[2]) ? $match[2] : $match[1];
            $price = cleanPrice($text);

            if ($price && $price >= 1000000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return extractDefault($html);
}

function extractTNC($html) {
    $patterns = [
        // Thành Nhân TNC: <div class="price-current"><span class="new-price">32,990,000đ</span></div>
        '/<div[^>]*class=["\'][^"\']*price-current[^"\']*["\'][^>]*>.*?<span[^>]*class=["\'][^"\']*new-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // Dự phòng: new-price
        '/<span[^>]*class=["\'][^"\']*new-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',
        '/<[^>]*class=["\'][^"\']*new-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $price = cleanPrice($match[1]);

            if ($price && $price >= 100000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return extractDefault($html);
}

function extractPhongVu($html) {
    $patterns = [
        // Phong Vũ: <div type="title" color="primary500" class="css-i9y0fp">39.590.000&nbsp;đ</div>
        '/<div(?=[^>]*type=["\']title["\'])(?=[^>]*color=["\']primary500["\'])(?=[^>]*class=["\'][^"\']*css-i9y0fp[^"\']*["\'])[^>]*>(.*?)<\/div>/is',

        // Dự phòng: class giá hiện tại
        '/<div[^>]*class=["\'][^"\']*css-i9y0fp[^"\']*["\'][^>]*>(.*?)<\/div>/is',

        // Dự phòng nếu class đổi nhưng vẫn còn type + color
        '/<div(?=[^>]*type=["\']title["\'])(?=[^>]*color=["\']primary500["\'])[^>]*>(.*?)<\/div>/is',

        // Dự phòng chung
        '/<[^>]*class=["\'][^"\']*(price-current|current-price|sale-price|special-price|product-price|price-sale)[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $text = isset($match[2]) ? $match[2] : $match[1];
            $price = cleanPrice($text);

            if ($price && $price >= 1000000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return extractDefault($html);
}

function extractAnPhat($html) {
    if (!$html) {
        return null;
    }

    // An Phát: ưu tiên data-price
    // <td class="text-18 js-pro-total-price" data-price="31990000">
    $patternsDataPrice = [
        '/<td[^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*data-price=["\']([0-9]+)["\'][^>]*>/is',
        '/<[^>]*data-price=["\']([0-9]+)["\'][^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*>/is',
        '/<[^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*data-price=["\']([0-9]+)["\'][^>]*>/is',
    ];

    foreach ($patternsDataPrice as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $price = (int)$match[1];

            if ($price >= 100000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    // Nếu không có data-price thì lấy text trong class js-pro-total-price
    $patternsText = [
        '/<td[^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*>(.*?)<\/td>/is',
        '/<[^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',

        // Dự phòng khối giá
        '/<div[^>]*class=["\'][^"\']*pro-info-price-container[^"\']*["\'][^>]*>.*?<td[^>]*class=["\'][^"\']*text-18[^"\']*["\'][^>]*>(.*?)<\/td>/is',
    ];

    foreach ($patternsText as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $price = cleanPrice($match[1]);

            if ($price && $price >= 100000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return extractDefault($html);
}
function extractHoangHaPC($html) {
    if (!$html) {
        return null;
    }

    $patterns = [
        
        // <p class="pd-price ...">990.000 đ</p>
        '/<p[^>]*class=["\'][^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/p>/is',

        // Dự phòng nếu đổi từ p sang thẻ khác
        '/<[^>]*class=["\'][^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',

        // Dự phòng trong khối giá
        '/<div[^>]*class=["\'][^"\']*pd-price-group[^"\']*["\'][^>]*>.*?<[^>]*class=["\'][^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $price = cleanPrice($match[1]);

            if ($price && $price >= 100000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return extractDefault($html);
}
function extractMemoryZone($html) {
    if (!$html) {
        return null;
    }

    $patterns = [
    
        // <span class="special-price">
        //     <span class="price product-price">5.490.000 đ</span>
        // </span>
        '/<span[^>]*class=["\'][^"\']*special-price[^"\']*["\'][^>]*>.*?<span[^>]*class=["\'][^"\']*product-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // Bắt trực tiếp class product-price
        '/<span(?=[^>]*class=["\'][^"\']*product-price[^"\']*["\'])[^>]*>(.*?)<\/span>/is',

        // Dự phòng nếu thẻ không phải span
        '/<[^>]*class=["\'][^"\']*product-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',

        // Dự phòng class special-price
        '/<[^>]*class=["\'][^"\']*special-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $price = cleanPrice($match[1]);

            if ($price && $price >= 100000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return extractDefault($html);
}
function extractPriceByWebsite($html, $url) {
    $url = strtolower($url);

    if (strpos($url, 'gearvn.com') !== false) {
        return extractGearVN($html);
    }

    if (strpos($url, 'phongvu.vn') !== false) {
        return extractPhongVu($html);
    }

    if (strpos($url, 'tnc.com.vn') !== false) {
        return extractTNC($html);
    }
   if (
    strpos($url, 'memoryzone.com.vn') !== false ||
    strpos($url, 'memoryzone.vn') !== false
) {
    return extractMemoryZone($html);
}
    if (strpos($url, 'anphatpc.com.vn') !== false || strpos($url, 'anphatpc.com') !== false) {
        return extractAnPhat($html);
    }
    if (
    strpos($url, 'hoanghapc.vn') !== false ||
    strpos($url, 'hoanghapc.com') !== false
    ) {
    return extractHoangHaPC($html);
    }
    return extractDefault($html);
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
        $price = extractPriceByWebsite($html, $row['product_url']);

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
        <h2>Thành Nhân TNC</h2>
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