<?php
require 'includes/db.php';

if (!isset($_GET['keyword'])) {
    exit();
}

$keyword = $_GET['keyword'];

$result = mysqli_query($conn, "
    SELECT id, name
    FROM products
    WHERE name LIKE '%$keyword%' OR brand LIKE '%$keyword%'
    LIMIT 6
");

while ($row = mysqli_fetch_assoc($result)) {
    echo '
        <div class="suggestion-item" data-id="'.$row['id'].'">
            '.$row['name'].'
        </div>
    ';
}