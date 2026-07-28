<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Auth;
use App\Core\Session;
use App\Models\Product;
use App\Models\ProductLink;
use App\Models\PriceHistory;
use App\Services\PriceCrawlerService;

class ScanPriceController extends Controller
{
    public function index()
    {
        Auth::check();

        $products = Product::all();
        $history = PriceHistory::recent(20);
        $flash = Session::getFlash();

        $selectedProductId = (int)($_GET['product_id'] ?? 0);
        $scanResults = $_SESSION['scan_results'] ?? [];

        unset($_SESSION['scan_results']);

        $this->view('admin/scan-price/index', [
            'products' => $products,
            'history' => $history,
            'flash' => $flash,
            'selectedProductId' => $selectedProductId,
            'scanResults' => $scanResults
        ]);
    }
public function scanAll()
{
    Auth::check();

    $links = ProductLink::allForScan();

    if (mysqli_num_rows($links) == 0) {
        Session::setFlash('warning', 'Chưa có URL sản phẩm nào để quét giá.');
        $this->redirect('/admin/scan-price');
    }

    $scanResults = [];
    $successCount = 0;
    $failCount = 0;

    while ($row = mysqli_fetch_assoc($links)) {
        $price = PriceCrawlerService::scan($row['product_url']);

        if ($price) {
            PriceHistory::create($row['product_id'], $row['shop_id'], $price);
            $successCount++;

            $scanResults[] = [
                'product' => $row['product_name'],
                'shop' => $row['shop_name'],
                'url' => $row['product_url'],
                'status' => 'success',
                'message' => formatMoney($price)
            ];
        } else {
            $failCount++;

            $scanResults[] = [
                'product' => $row['product_name'],
                'shop' => $row['shop_name'],
                'url' => $row['product_url'],
                'status' => 'fail',
                'message' => 'Không tìm thấy giá'
            ];
        }
    }

    $_SESSION['scan_results'] = $scanResults;

    if ($successCount > 0) {
        Session::setFlash(
            'success',
            'Quét tất cả hoàn tất. Thành công: ' . $successCount . ', thất bại: ' . $failCount . '.'
        );
    } else {
        Session::setFlash('error', 'Quét tất cả thất bại. Không URL nào lấy được giá.');
    }

    $this->redirect('/admin/scan-price');
}
    public function scan()
    {
        Auth::check();

        $productId = (int)($_POST['product_id'] ?? 0);

        if ($productId <= 0) {
            Session::setFlash('warning', 'Vui lòng chọn sản phẩm cần quét.');
            $this->redirect('/admin/scan-price');
        }

        $links = ProductLink::getByProduct($productId);

        if (mysqli_num_rows($links) == 0) {
            Session::setFlash('warning', 'Sản phẩm này chưa được gán URL để quét giá.');
            $this->redirect('/admin/scan-price?product_id=' . $productId);
        }

        $scanResults = [];
        $successCount = 0;

        while ($row = mysqli_fetch_assoc($links)) {
            $price = PriceCrawlerService::scan($row['product_url']);

            if ($price) {
                PriceHistory::create($row['product_id'], $row['shop_id'], $price);
                $successCount++;

                $scanResults[] = [
                    'product' => $row['product_name'],
                    'shop' => $row['shop_name'],
                    'url' => $row['product_url'],
                    'status' => 'success',
                    'message' => formatMoney($price)
                ];
            } else {
                $scanResults[] = [
                    'product' => $row['product_name'],
                    'shop' => $row['shop_name'],
                    'url' => $row['product_url'],
                    'status' => 'fail',
                    'message' => 'Không tìm thấy giá'
                ];
            }
        }

        $_SESSION['scan_results'] = $scanResults;

        if ($successCount > 0) {
            Session::setFlash('success', 'Quét giá hoàn tất. Có ' . $successCount . ' website lấy được giá.');
        } else {
            Session::setFlash('error', 'Quét giá thất bại. Không website nào lấy được giá.');
        }

        $this->redirect('/admin/scan-price?product_id=' . $productId);
    }
}