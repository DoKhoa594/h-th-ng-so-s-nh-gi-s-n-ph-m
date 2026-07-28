<?php

namespace App\Models;

use App\Core\Database;

class ProductLink
{
    public static function all()
    {
        $conn = Database::connect();

        return mysqli_query($conn, "
            SELECT 
                pl.*,
                p.name AS product_name,
                s.name AS shop_name,
                s.is_own_shop
            FROM product_links pl
            JOIN products p ON pl.product_id = p.id
            JOIN shops s ON pl.shop_id = s.id
            ORDER BY pl.id DESC
        ");
    }

    public static function allForScan()
{
    $conn = Database::connect();

    return mysqli_query($conn, "
        SELECT 
            pl.id,
            pl.product_id,
            pl.shop_id,
            pl.product_url,
            p.name AS product_name,
            s.name AS shop_name,
            s.is_own_shop
        FROM product_links pl
        JOIN products p ON pl.product_id = p.id
        JOIN shops s ON pl.shop_id = s.id
        ORDER BY p.id DESC, pl.id DESC
    ");
}
    public static function create($productId, $shopId, $productUrl)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            INSERT INTO product_links(product_id, shop_id, product_url)
            VALUES(?, ?, ?)
        ");

        mysqli_stmt_bind_param($stmt, "iis", $productId, $shopId, $productUrl);

        return mysqli_stmt_execute($stmt);
    }

    public static function delete($id)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            DELETE FROM product_links 
            WHERE id = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);

        return mysqli_stmt_execute($stmt);
    }
public static function getByProduct($productId)
{
    $conn = Database::connect();

    $stmt = mysqli_prepare($conn, "
        SELECT 
            pl.id,
            pl.product_id,
            pl.shop_id,
            pl.product_url,
            p.name AS product_name,
            s.name AS shop_name,
            s.is_own_shop
        FROM product_links pl
        JOIN products p ON pl.product_id = p.id
        JOIN shops s ON pl.shop_id = s.id
        WHERE pl.product_id = ?
        ORDER BY pl.id DESC
    ");

    mysqli_stmt_bind_param($stmt, "i", $productId);
    mysqli_stmt_execute($stmt);

    return mysqli_stmt_get_result($stmt);
}

}
