<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Category;

class CategoryController extends Controller
{
    public function index()
    {
        Auth::check();

        $categories = Category::all();
        $flash = Session::getFlash();

        $this->view('admin/categories/index', [
            'categories' => $categories,
            'flash' => $flash
        ]);
    }

    public function store()
    {
        Auth::check();

        $name = trim($_POST['name'] ?? '');

        if ($name == '') {
            Session::setFlash('warning', 'Vui lòng nhập tên danh mục.');
            $this->redirect('/admin/categories');
        }

        if (Category::create($name)) {
            Session::setFlash('success', 'Thêm danh mục mới thành công.');
        } else {
            Session::setFlash('error', 'Không thể thêm danh mục. Vui lòng thử lại.');
        }

        $this->redirect('/admin/categories');
    }

    public function delete()
    {
        Auth::check();

        $id = (int)($_GET['id'] ?? 0);

        if ($id <= 0) {
            Session::setFlash('error', 'Danh mục không hợp lệ.');
            $this->redirect('/admin/categories');
        }

        if (Category::delete($id)) {
            Session::setFlash('success', 'Xóa danh mục thành công.');
        } else {
            Session::setFlash('error', 'Không thể xóa danh mục vì có thể đang có sản phẩm thuộc danh mục này.');
        }

        $this->redirect('/admin/categories');
    }
}