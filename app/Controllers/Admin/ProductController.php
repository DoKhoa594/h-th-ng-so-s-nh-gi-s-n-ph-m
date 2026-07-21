<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Product;
use App\Models\Category;

class ProductController extends Controller
{
    public function index()
    {
        Auth::check();

        $products = Product::all();
        $categories = Category::all();
        $flash = Session::getFlash();

        $this->view('admin/products/index', [
            'products' => $products,
            'categories' => $categories,
            'flash' => $flash
        ]);
    }

    public function store()
    {
        Auth::check();

        $name = trim($_POST['name'] ?? '');
        $categoryId = (int)($_POST['category_id'] ?? 0);
        $brand = trim($_POST['brand'] ?? '');
        $description = trim($_POST['description'] ?? '');

        if ($name == '') {
            Session::setFlash('warning', 'Vui lòng nhập tên sản phẩm.');
            $this->redirect('/admin/products');
        }

        if ($categoryId <= 0) {
            Session::setFlash('warning', 'Vui lòng chọn danh mục sản phẩm.');
            $this->redirect('/admin/products');
        }

        $imageName = null;

        if (!empty($_FILES['image']['name'])) {
            $fileName = $_FILES['image']['name'];
            $tmpName = $_FILES['image']['tmp_name'];

            $extension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];

            if (!in_array($extension, $allowedExtensions)) {
                Session::setFlash('error', 'Ảnh sản phẩm chỉ cho phép JPG, PNG hoặc WEBP.');
                $this->redirect('/admin/products');
            }

            $imageName = time() . '_' . uniqid() . '.' . $extension;

            $uploadDir = __DIR__ . '/../../../public/uploads/products/';

            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }

            move_uploaded_file($tmpName, $uploadDir . $imageName);
        }

        if (Product::create($name, $categoryId, $brand, $imageName, $description)) {
            Session::setFlash('success', 'Thêm sản phẩm thành công.');
        } else {
            Session::setFlash('error', 'Không thể thêm sản phẩm. Vui lòng thử lại.');
        }

        $this->redirect('/admin/products');
    }

    public function delete()
    {
        Auth::check();

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            Session::setFlash('error', 'Sản phẩm không hợp lệ.');
            $this->redirect('/admin/products');
        }

        $product = Product::find($id);

        if (!$product) {
            Session::setFlash('error', 'Không tìm thấy sản phẩm cần xóa.');
            $this->redirect('/admin/products');
        }

        if (Product::delete($id)) {
            if (!empty($product['image'])) {
                $imagePath = __DIR__ . '/../../../public/uploads/products/' . $product['image'];

                if (file_exists($imagePath)) {
                    unlink($imagePath);
                }
            }

            Session::setFlash('success', 'Xóa sản phẩm thành công.');
        } else {
            Session::setFlash('error', 'Không thể xóa sản phẩm vì có thể đang có dữ liệu giá liên quan.');
        }

        $this->redirect('/admin/products');
    }
}