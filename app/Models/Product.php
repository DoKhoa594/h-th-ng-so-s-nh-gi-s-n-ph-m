<?php

namespace App\Models;

use App\Core\Database;

class Product
{
    public static function all()
    {
        $conn = Database::connect();

        return mysqli_query($conn, "
            SELECT 
                p.*,
                c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            ORDER BY p.id DESC
        ");
    }

    public static function find($id)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            SELECT * FROM products WHERE id = ? LIMIT 1
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        return mysqli_fetch_assoc($result);
    }

    public static function create($name, $categoryId, $brand, $image, $description)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            INSERT INTO products(name, category_id, brand, image, description)
            VALUES(?, ?, ?, ?, ?)
        ");

        mysqli_stmt_bind_param(
            $stmt,
            "sisss",
            $name,
            $categoryId,
            $brand,
            $image,
            $description
        );

        return mysqli_stmt_execute($stmt);
    }

    public static function delete($id)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            DELETE FROM products WHERE id = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);

        return mysqli_stmt_execute($stmt);
    }
}