<?php

namespace App\Core;

class Database
{
    private static $conn = null;

    public static function connect()
    {
        if (self::$conn === null) {
            $config = require __DIR__ . '/../../config/database.php';

            self::$conn = mysqli_connect(
                $config['host'],
                $config['user'],
                $config['password'],
                $config['database']
            );

            if (!self::$conn) {
                die("Kết nối database thất bại: " . mysqli_connect_error());
            }

            mysqli_set_charset(self::$conn, "utf8mb4");
        }

        return self::$conn;
    }
}