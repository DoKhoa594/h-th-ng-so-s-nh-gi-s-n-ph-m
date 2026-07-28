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

        $totalProducts = $this->getCount($conn, "SELECT COUNT(*) AS total FROM products");
        $totalShops = $this->getCount($conn, "SELECT COUNT(*) AS total FROM shops");
        $totalLinks = $this->getCount($conn, "SELECT COUNT(*) AS total FROM product_links");
        $totalPrices = $this->getCount($conn, "SELECT COUNT(*) AS total FROM price_history");

        $scansToday = $this->getCount($conn, "
            SELECT COUNT(*) AS total 
            FROM price_history 
            WHERE DATE(scanned_at) = CURDATE()
        ");

        $topShop = $this->getOne($conn, "
            SELECT 
                s.name,
                COUNT(pl.id) AS total_links
            FROM shops s
            LEFT JOIN product_links pl ON s.id = pl.shop_id
            GROUP BY s.id, s.name
            ORDER BY total_links DESC
            LIMIT 1
        ");

        $productsResult = mysqli_query($conn, "
            SELECT 
                p.id,
                p.name,
                p.brand,
                c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            ORDER BY p.id DESC
        ");

        $products = [];

        while ($row = mysqli_fetch_assoc($productsResult)) {
            $products[] = $row;
        }

        $latestPricesResult = mysqli_query($conn, "
            SELECT 
                ph.product_id,
                ph.shop_id,
                ph.price,
                ph.scanned_at,
                s.name AS shop_name,
                s.is_own_shop
            FROM price_history ph
            JOIN (
                SELECT 
                    product_id, 
                    shop_id, 
                    MAX(scanned_at) AS latest_time
                FROM price_history
                GROUP BY product_id, shop_id
            ) latest
                ON ph.product_id = latest.product_id
                AND ph.shop_id = latest.shop_id
                AND ph.scanned_at = latest.latest_time
            JOIN shops s ON ph.shop_id = s.id
            ORDER BY ph.scanned_at DESC
        ");

        $latestByProduct = [];

        while ($row = mysqli_fetch_assoc($latestPricesResult)) {
            $productId = $row['product_id'];

            if (!isset($latestByProduct[$productId])) {
                $latestByProduct[$productId] = [
                    'own' => null,
                    'market' => []
                ];
            }

            if ($row['is_own_shop'] == 1) {
                $latestByProduct[$productId]['own'] = $row;
            } else {
                $latestByProduct[$productId]['market'][] = $row;
            }
        }

        $compareRows = [];
        $alertHigher = 0;
        $lowerCount = 0;
        $equalCount = 0;
        $notEnoughData = 0;

        foreach ($products as $product) {
            $productId = $product['id'];
            $latest = $latestByProduct[$productId] ?? [
                'own' => null,
                'market' => []
            ];

            $ownPrice = $latest['own']['price'] ?? null;
            $ownUpdatedAt = $latest['own']['scanned_at'] ?? null;

         $marketPrices = $latest['market'];

$marketMin = null;
$marketMax = null;
$cheapestShop = null;
$marketCount = count($marketPrices);

            if (!empty($marketPrices)) {
                foreach ($marketPrices as $marketItem) {
                    if ($marketMin === null || $marketItem['price'] < $marketMin) {
                        $marketMin = $marketItem['price'];
                        $cheapestShop = $marketItem['shop_name'];
                    }

                    if ($marketMax === null || $marketItem['price'] > $marketMax) {
                        $marketMax = $marketItem['price'];
                    }
                }
            }

       $difference = null;
$percentDiff = null;
$status = 'no_price';
$statusText = 'Chưa có dữ liệu';

          if ($ownPrice && $marketMin) {
    $difference = $ownPrice - $marketMin;
    $percentDiff = round(($difference / $marketMin) * 100, 2);

                if ($difference > 0) {
                    $status = 'higher';
                    $statusText = 'TNC cao hơn thị trường';
                    $alertHigher++;
                } elseif ($difference < 0) {
                    $status = 'lower';
                    $statusText = 'TNC rẻ hơn thị trường';
                    $lowerCount++;
                } else {
                    $status = 'equal';
                    $statusText = 'Bằng giá thấp nhất';
                    $equalCount++;
                }
            } elseif (!$ownPrice && $marketMin) {
                $status = 'no_tnc';
                $statusText = 'Chưa có giá TNC';
                $notEnoughData++;
            } elseif ($ownPrice && !$marketMin) {
                $status = 'no_market';
                $statusText = 'Chưa có giá đối thủ';
                $notEnoughData++;
            } else {
                $notEnoughData++;
            }

            $compareRows[] = [
                'product_id' => $productId,
                'product_name' => $product['name'],
                'brand' => $product['brand'],
                'category_name' => $product['category_name'],
                'own_price' => $ownPrice,
                'own_updated_at' => $ownUpdatedAt,
                'market_min' => $marketMin,
                'market_max' => $marketMax,
                'cheapest_shop' => $cheapestShop,
                'difference' => $difference,
                'status' => $status,
                'status_text' => $statusText,
                'market_count' => $marketCount,
                'percent_diff' => $percentDiff,
            ];
        }

        usort($compareRows, function ($a, $b) {
            $priority = [
                'higher' => 1,
                'no_tnc' => 2,
                'no_market' => 3,
                'equal' => 4,
                'lower' => 5,
                'no_price' => 6
            ];

            return $priority[$a['status']] <=> $priority[$b['status']];
        });

        $recentScansResult = mysqli_query($conn, "
            SELECT 
                ph.price,
                ph.scanned_at,
                p.name AS product_name,
                s.name AS shop_name,
                s.is_own_shop
            FROM price_history ph
            JOIN products p ON ph.product_id = p.id
            JOIN shops s ON ph.shop_id = s.id
            ORDER BY ph.scanned_at DESC
            LIMIT 10
        ");

        $recentScans = [];

        while ($row = mysqli_fetch_assoc($recentScansResult)) {
            $recentScans[] = $row;
        }

        $flash = Session::getFlash();

        $this->view('admin/dashboard/index', [
            'flash' => $flash,
            'totalProducts' => $totalProducts,
            'totalShops' => $totalShops,
            'totalLinks' => $totalLinks,
            'totalPrices' => $totalPrices,
            'scansToday' => $scansToday,
            'topShop' => $topShop,
            'compareRows' => $compareRows,
            'recentScans' => $recentScans,
            'alertHigher' => $alertHigher,
            'lowerCount' => $lowerCount,
            'equalCount' => $equalCount,
            'notEnoughData' => $notEnoughData
        ]);
    }

    private function getCount($conn, $sql)
    {
        $result = mysqli_query($conn, $sql);
        $row = mysqli_fetch_assoc($result);

        return $row['total'] ?? 0;
    }

    private function getOne($conn, $sql)
    {
        $result = mysqli_query($conn, $sql);

        return mysqli_fetch_assoc($result);
    }
}