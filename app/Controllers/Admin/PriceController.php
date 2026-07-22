<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Product;
use App\Models\Shop;
use App\Models\PriceHistory;

class PriceController extends Controller
{
    public function index()
    {
        Auth::check();

        $products = Product::all();
        $shops = Shop::all();
        $priceHistories = PriceHistory::all();
        $latestPrices = PriceHistory::latestPrices();
        $flash = Session::getFlash();

        $this->view('admin/prices/index', [
            'products' => $products,
            'shops' => $shops,
            'priceHistories' => $priceHistories,
            'latestPrices' => $latestPrices,
            'flash' => $flash
        ]);
    }

    public function store()
    {
        Auth::check();

        $productId = (int)($_POST['product_id'] ?? 0);
        $shopId = (int)($_POST['shop_id'] ?? 0);
        $price = (int)($_POST['price'] ?? 0);

        if ($productId <= 0) {
            Session::setFlash('warning', 'Vui lòng chọn sản phẩm.');
            $this->redirect('/admin/prices');
        }

        if ($shopId <= 0) {
            Session::setFlash('warning', 'Vui lòng chọn website.');
            $this->redirect('/admin/prices');
        }

        if ($price <= 0) {
            Session::setFlash('warning', 'Vui lòng nhập giá hợp lệ.');
            $this->redirect('/admin/prices');
        }

        if (PriceHistory::create($productId, $shopId, $price)) {
            Session::setFlash('success', 'Cập nhật giá thủ công thành công.');
        } else {
            Session::setFlash('error', 'Không thể cập nhật giá. Vui lòng thử lại.');
        }

        $this->redirect('/admin/prices');
    }

    public function delete()
    {
        Auth::check();

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            Session::setFlash('error', 'Dữ liệu giá không hợp lệ.');
            $this->redirect('/admin/prices');
        }

        if (PriceHistory::delete($id)) {
            Session::setFlash('success', 'Xóa lịch sử giá thành công.');
        } else {
            Session::setFlash('error', 'Không thể xóa lịch sử giá.');
        }

        $this->redirect('/admin/prices');
    }
}