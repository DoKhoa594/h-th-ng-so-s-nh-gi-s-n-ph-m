<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Session;
use App\Models\Admin;

class AuthController extends Controller
{
    public function login()
    {
        if (isset($_SESSION['admin'])) {
            $this->redirect('/admin/dashboard');
        }

        $flash = Session::getFlash();

        $this->view('admin/auth/login', [
            'flash' => $flash
        ]);
    }

    public function handleLogin()
    {
        $username = trim($_POST['username'] ?? '');
        $password = trim($_POST['password'] ?? '');

        if ($username == '' || $password == '') {
            Session::setFlash('warning', 'Vui lòng nhập đầy đủ tài khoản và mật khẩu.');
            $this->redirect('/admin/login');
        }

        $admin = Admin::attempt($username, $password);

        if ($admin) {
            $_SESSION['admin'] = $admin['username'];
            Session::setFlash('success', 'Đăng nhập thành công.');
            $this->redirect('/admin/dashboard');
        }

        Session::setFlash('error', 'Tài khoản hoặc mật khẩu không đúng.');
        $this->redirect('/admin/login');
    }

    public function logout()
    {
        session_destroy();
        header("Location: /admin/login");
        exit();
    }
}