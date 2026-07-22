<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\ProductLink;
use App\Models\Product;
use App\Models\Shop;

class ProductLinkController extends Controller
{
    public function index()
    {
        Auth::check();

        $productLinks = ProductLink::all();
        $products = Product::all();
        $shops = Shop::all();
        $flash = Session::getFlash();

        $this->view('admin/product-links/index', [
            'productLinks' => $productLinks,
            'products' => $products,
            'shops' => $shops,
            'flash' => $flash
        ]);
    }

    public function store()
    {
        Auth::check();

        $productId = (int)($_POST['product_id'] ?? 0);
        $shopId = (int)($_POST['shop_id'] ?? 0);
        $productUrl = trim($_POST['product_url'] ?? '');

        if ($productId <= 0) {
            Session::setFlash('warning', 'Vui lòng chọn sản phẩm.');
            $this->redirect('/admin/product-links');
        }

        if ($shopId <= 0) {
            Session::setFlash('warning', 'Vui lòng chọn website.');
            $this->redirect('/admin/product-links');
        }

        if ($productUrl == '') {
            Session::setFlash('warning', 'Vui lòng nhập URL sản phẩm.');
            $this->redirect('/admin/product-links');
        }

        if (ProductLink::create($productId, $shopId, $productUrl)) {
            Session::setFlash('success', 'Gán URL sản phẩm thành công.');
        } else {
            Session::setFlash('error', 'Không thể gán URL sản phẩm. Vui lòng thử lại.');
        }

        $this->redirect('/admin/product-links');
    }

    public function delete()
    {
        Auth::check();

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            Session::setFlash('error', 'URL sản phẩm không hợp lệ.');
            $this->redirect('/admin/product-links');
        }

        if (ProductLink::delete($id)) {
            Session::setFlash('success', 'Xóa URL sản phẩm thành công.');
        } else {
            Session::setFlash('error', 'Không thể xóa URL sản phẩm.');
        }

        $this->redirect('/admin/product-links');
    }
}