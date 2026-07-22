<?php

namespace App\Models;

use App\Core\Database;

class PriceHistory
{
    public static function all()
    {
        $conn = Database::connect();

        return mysqli_query($conn, "
            SELECT 
                ph.*,
                p.name AS product_name,
                s.name AS shop_name,
                s.is_own_shop
            FROM price_history ph
            JOIN products p ON ph.product_id = p.id
            JOIN shops s ON ph.shop_id = s.id
            ORDER BY ph.scanned_at DESC
        ");
    }

    public static function create($productId, $shopId, $price)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            INSERT INTO price_history(product_id, shop_id, price)
            VALUES(?, ?, ?)
        ");

        mysqli_stmt_bind_param($stmt, "iii", $productId, $shopId, $price);

        return mysqli_stmt_execute($stmt);
    }

    public static function delete($id)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            DELETE FROM price_history 
            WHERE id = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);

        return mysqli_stmt_execute($stmt);
    }

    public static function latestPrices()
    {
        $conn = Database::connect();

        return mysqli_query($conn, "
            SELECT 
                ph.product_id,
                ph.shop_id,
                ph.price
            FROM price_history ph
            JOIN (
                SELECT product_id, shop_id, MAX(scanned_at) AS latest_time
                FROM price_history
                GROUP BY product_id, shop_id
            ) latest
            ON ph.product_id = latest.product_id
            AND ph.shop_id = latest.shop_id
            AND ph.scanned_at = latest.latest_time
        ");
    }

    public static function recent($limit = 20)
{
    $conn = Database::connect();

    $limit = (int)$limit;

    return mysqli_query($conn, "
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
        LIMIT $limit
    ");
}
}