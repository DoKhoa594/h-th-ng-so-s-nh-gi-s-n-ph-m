<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Shop;

class ShopController extends Controller
{
    public function index()
    {
        Auth::check();

        $shops = Shop::all();
        $flash = Session::getFlash();

        $this->view('admin/shops/index', [
            'shops' => $shops,
            'flash' => $flash
        ]);
    }

    public function store()
    {
        Auth::check();

        $name = trim($_POST['name'] ?? '');
        $website = trim($_POST['website'] ?? '');
        $isOwnShop = isset($_POST['is_own_shop']) ? 1 : 0;

        if ($name == '') {
            Session::setFlash('warning', 'Vui lòng nhập tên website.');
            $this->redirect('/admin/shops');
        }

        if (Shop::create($name, $website, $isOwnShop)) {
            Session::setFlash('success', 'Thêm website thành công.');
        } else {
            Session::setFlash('error', 'Không thể thêm website. Vui lòng thử lại.');
        }

        $this->redirect('/admin/shops');
    }

    public function delete()
    {
        Auth::check();

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            Session::setFlash('error', 'Website không hợp lệ.');
            $this->redirect('/admin/shops');
        }

        if (Shop::delete($id)) {
            Session::setFlash('success', 'Xóa website thành công.');
        } else {
            Session::setFlash('error', 'Không thể xóa website vì có thể đang được dùng trong URL sản phẩm hoặc lịch sử giá.');
        }

        $this->redirect('/admin/shops');
    }
}