<?php

namespace App\Models;

use App\Core\Database;

class Category
{
    public static function all()
    {
        $conn = Database::connect();

        return mysqli_query($conn, "
            SELECT * 
            FROM categories 
            ORDER BY id DESC
        ");
    }

    public static function create($name)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            INSERT INTO categories(name) 
            VALUES(?)
        ");

        mysqli_stmt_bind_param($stmt, "s", $name);

        return mysqli_stmt_execute($stmt);
    }

    public static function delete($id)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            DELETE FROM categories 
            WHERE id = ?
        ");

        mysqli_stmt_bind_param($stmt, "i", $id);

        return mysqli_stmt_execute($stmt);
    }
}