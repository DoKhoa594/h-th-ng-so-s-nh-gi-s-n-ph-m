<?php
require 'includes/db.php';

$keyword = "";
$category = "";
$whereParts = [];

if (isset($_GET['keyword']) && $_GET['keyword'] != "") {
    $keyword = $_GET['keyword'];
    $whereParts[] = "(p.name LIKE '%$keyword%' OR p.brand LIKE '%$keyword%')";
}

if (isset($_GET['category']) && $_GET['category'] != "") {
    $category = $_GET['category'];
    $whereParts[] = "p.category_id = $category";
}

$where = "";

if (count($whereParts) > 0) {
    $where = "WHERE " . implode(" AND ", $whereParts);
}

$categories = mysqli_query($conn, "SELECT * FROM categories ORDER BY name ASC");

$products = mysqli_query($conn, "
    SELECT 
        p.*,
        c.name AS category_name,
        MIN(pp.price) AS min_price
    FROM products p
    LEFT JOIN categories c ON p.category_id = c.id
    LEFT JOIN product_prices pp ON p.id = pp.product_id
    $where
    GROUP BY p.id
    ORDER BY p.id DESC
");
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Hệ thống so sánh giá</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header class="user-header">
    <div class="container header-main">
        <div class="logo">⚡ SO SÁNH GIÁ</div>

 <form class="search-box" method="GET" action="index.php">
    <?php if ($category != "") { ?>
        <input type="hidden" name="category" value="<?= $category ?>">
    <?php } ?>

    <div class="search-wrapper">
        <input 
            type="text" 
            id="searchInput"
            name="keyword" 
            placeholder="Tìm kiếm sản phẩm..."
            value="<?= $keyword ?>"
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

        <?php while ($cat = mysqli_fetch_assoc($categories)) { ?>
            <a href="index.php?category=<?= $cat['id'] ?>">
                <?= $cat['name'] ?>
            </a>
        <?php } ?>
    </div>
</nav>

<main class="container">

    <div class="page-title">
        <h2>Danh sách sản phẩm</h2>
        <p>Tìm kiếm và so sánh giá linh kiện phần cứng</p>
    </div>

    <div class="product-grid">

        <?php while ($row = mysqli_fetch_assoc($products)) { ?>
            <div class="product-card">
                <a href="product-detail.php?id=<?= $row['id'] ?>">
                    <?php if (!empty($row['image'])) { ?>
                        <img src="uploads/products/<?= $row['image'] ?>" alt="<?= $row['name'] ?>">
                    <?php } else { ?>
                        <div class="no-image">Chưa có ảnh</div>
                    <?php } ?>
                </a>

                <h3>
                    <a href="product-detail.php?id=<?= $row['id'] ?>">
                        <?= $row['name'] ?>
                    </a>
                </h3>

                <p>Danh mục: <?= $row['category_name'] ?></p>
                <p>Hãng: <?= $row['brand'] ?></p>

                <?php if ($row['min_price']) { ?>
                    <div class="price">
                        Từ <?= number_format($row['min_price'], 0, ',', '.') ?>đ
                    </div>
                <?php } else { ?>
                    <div class="price-empty">Chưa có giá</div>
                <?php } ?>

                <a class="detail-btn" href="product-detail.php?id=<?= $row['id'] ?>">
                    Xem so sánh giá
                </a>
            </div>
        <?php } ?>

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