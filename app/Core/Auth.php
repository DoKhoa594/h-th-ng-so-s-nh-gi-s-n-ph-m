<?php

namespace App\Core;

class Auth
{
    public static function check()
    {
        if (!isset($_SESSION['admin'])) {
            header("Location: /admin/login");
            exit();
        }
    }

    public static function user()
    {
        return $_SESSION['admin'] ?? null;
    }
}