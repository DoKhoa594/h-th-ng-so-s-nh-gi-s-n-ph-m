<?php
require 'includes/db.php';

if (!isset($_GET['id'])) {
    header("Location: index.php");
    exit();
}

$id = $_GET['id'];

$productResult = mysqli_query($conn, "
    SELECT 
        p.*,
        c.name AS category_name
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    WHERE p.id = $id
");

$product = mysqli_fetch_assoc($productResult);

if (!$product) {
    echo "Không tìm thấy sản phẩm";
    exit();
}

$prices = mysqli_query($conn, "
    SELECT 
        pp.*,
        s.name AS shop_name,
        s.website,
        s.is_own_shop
    FROM product_prices pp
    JOIN shops s ON pp.shop_id = s.id
    WHERE pp.product_id = $id
    ORDER BY pp.price ASC
");

$bestPrice = mysqli_fetch_assoc(mysqli_query($conn, "
    SELECT 
        pp.price,
        s.name AS shop_name
    FROM product_prices pp
    JOIN shops s ON pp.shop_id = s.id
    WHERE pp.product_id = $id
    ORDER BY pp.price ASC
    LIMIT 1
"));
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?= $product['name'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="user-header">
    <div class="container header-main">
        <div class="logo">⚡ SO SÁNH GIÁ</div>

    <form class="search-box" method="GET" action="index.php">
    <div class="search-wrapper">
        <input 
            type="text" 
            id="searchInput"
            name="keyword" 
            placeholder="Tìm kiếm sản phẩm..."
            autocomplete="off"
        >

        <div id="suggestions"></div>
    </div>

    <button type="submit">Tìm kiếm</button>
</form>
    </div>
</header>

<nav class="user-menu">
    <div class="container">
        <a href="index.php">Trang chủ</a>
    </div>
</nav>

<main class="container">

    <div class="detail-box">

        <div class="detail-image">
            <?php if (!empty($product['image'])) { ?>
                <img src="uploads/products/<?= $product['image'] ?>" alt="<?= $product['name'] ?>">
            <?php } else { ?>
                <div class="no-image big">Chưa có ảnh</div>
            <?php } ?>
        </div>

        <div class="detail-info">
            <h1><?= $product['name'] ?></h1>

            <p>Danh mục: <b><?= $product['category_name'] ?></b></p>
            <p>Hãng: <b><?= $product['brand'] ?></b></p>

            <p class="description">
                <?= $product['description'] ?>
            </p>

            <?php if ($bestPrice) { ?>
                <div class="best-price">
                    Giá thấp nhất:
                    <strong>
                        <?= $bestPrice['shop_name'] ?> -
                        <?= number_format($bestPrice['price'], 0, ',', '.') ?>đ
                    </strong>
                </div>
            <?php } else { ?>
                <div class="price-empty">Sản phẩm này chưa có giá</div>
            <?php } ?>
        </div>

    </div>

    <div class="compare-box">
        <h2>So sánh giá</h2>

        <table>
            <tr>
                <th>Doanh nghiệp</th>
                <th>Giá</th>
                <th>Loại</th>
                <th>Cập nhật</th>
                <th>Link</th>
            </tr>

            <?php while ($row = mysqli_fetch_assoc($prices)) { ?>
                <tr>
                    <td><?= $row['shop_name'] ?></td>

                    <td class="price-text">
                        <?= number_format($row['price'], 0, ',', '.') ?>đ
                    </td>

                    <td>
                        <?php if ($row['is_own_shop'] == 1) { ?>
                            <span class="badge-own">Doanh nghiệp mình</span>
                        <?php } else { ?>
                            <span class="badge-other">Doanh nghiệp cạnh tranh</span>
                        <?php } ?>
                    </td>

                    <td><?= $row['updated_at'] ?></td>

                    <td>
                        <?php if (!empty($row['product_url'])) { ?>
                            <a class="buy-btn" href="<?= $row['product_url'] ?>" target="_blank">
                                Xem sản phẩm
                            </a>
                        <?php } else { ?>
                            Không có
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>

        </table>
    </div>

</main>
<script>
const input = document.getElementById("searchInput");
const suggestions = document.getElementById("suggestions");

input.addEventListener("keyup", function () {
    let keyword = this.value.trim();

    if (keyword.length < 2) {
        suggestions.style.display = "none";
        return;
    }

    fetch("search-suggest.php?keyword=" + encodeURIComponent(keyword))
        .then(res => res.text())
        .then(data => {
            suggestions.innerHTML = data;
            suggestions.style.display = "block";
        });
});

document.addEventListener("click", function (e) {
    if (e.target.classList.contains("suggestion-item")) {
        let id = e.target.getAttribute("data-id");
        window.location.href = "product-detail.php?id=" + id;
    }

    if (!e.target.closest(".search-wrapper")) {
        suggestions.style.display = "none";
    }
});
</script>
</body>
</html>