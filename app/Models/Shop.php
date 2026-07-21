<?php

namespace App\Models;

use App\Core\Database;

class Shop
{
    public static function all()
    {
        $conn = Database::connect();

        return mysqli_query($conn, "
            SELECT * 
            FROM shops 
            ORDER BY is_own_shop DESC, id DESC
        ");
    }

    public static function create($name, $website, $isOwnShop)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            INSERT INTO shops(name, website, is_own_shop)
            VALUES(?, ?, ?)
        ");

        mysqli_stmt_bind_param($stmt, "ssi", $name, $website, $isOwnShop);

        return mysqli_stmt_execute($stmt);
    }

    public static function delete($id)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            DELETE FROM shops 
            WHERE id = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);

        return mysqli_stmt_execute($stmt);
    }
}