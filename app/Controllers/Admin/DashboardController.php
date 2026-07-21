<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Database;
use App\Core\Auth;
use App\Core\Session;

class DashboardController extends Controller
{
    public function index()
    {
        Auth::check();

        $conn = Database::connect();

        $totalProducts = mysqli_fetch_assoc(mysqli_query($conn, "
            SELECT COUNT(*) AS total FROM products
        "))['total'];

        $flash = Session::getFlash();

        $this->view('admin/dashboard/index', [
            'totalProducts' => $totalProducts,
            'flash' => $flash
        ]);
    }
}