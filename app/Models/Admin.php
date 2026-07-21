<?php

namespace App\Models;

use App\Core\Database;

class Admin
{
    public static function findByUsername($username)
    {
        $conn = Database::connect();

        $stmt = mysqli_prepare($conn, "
            SELECT * 
            FROM admins 
            WHERE username = ?
            LIMIT 1
        ");

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);

        return mysqli_fetch_assoc($result);
    }

    public static function attempt($username, $password)
    {
        $admin = self::findByUsername($username);

        if (!$admin) {
            return false;
        }

        // Hỗ trợ mật khẩu đang lưu dạng thường: 123456
        if ($password === $admin['password']) {
            return $admin;
        }

        // Hỗ trợ nếu sau này đổi sang password_hash
        if (password_verify($password, $admin['password'])) {
            return $admin;
        }

        return false;
    }
}