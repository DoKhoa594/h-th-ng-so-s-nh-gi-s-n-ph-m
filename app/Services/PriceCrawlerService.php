<?php

namespace App\Services;

class PriceCrawlerService
{
    public static function getHtml($url)
    {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 20);
        curl_setopt($ch, CURLOPT_USERAGENT,
            "Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/120 Safari/537.36"
        );

        $html = curl_exec($ch);
        curl_close($ch);

        return $html;
    }

   public static function cleanPrice($priceText, $allowPlainNumber = false, $minPrice = 300000)
{
    $priceText = strip_tags($priceText);
    $priceText = html_entity_decode($priceText, ENT_QUOTES, 'UTF-8');
    $priceText = str_replace('&nbsp;', ' ', $priceText);

    if (preg_match('/[0-9]{1,3}([.,][0-9]{3})+/', $priceText, $match)) {
        $priceNumber = str_replace(['.', ','], '', $match[0]);

        if ($priceNumber >= $minPrice && $priceNumber <= 300000000) {
            return (int)$priceNumber;
        }
    }

    if ($allowPlainNumber && preg_match('/\b[0-9]{6,9}\b/', $priceText, $match)) {
        $priceNumber = (int)$match[0];

        if ($priceNumber >= $minPrice && $priceNumber <= 300000000) {
            return $priceNumber;
        }
    }

    return null;
}

    public static function extractDefault($html)
    {
        if (!$html) {
            return null;
        }

        preg_match_all('/([0-9]{1,3}([.,][0-9]{3})+)\s*(₫|đ|VNĐ|vnd)?/iu', $html, $matches);

        if (!empty($matches[1])) {
            $prices = [];

            foreach ($matches[1] as $priceText) {
                $price = self::cleanPrice($priceText);

                if ($price && $price >= 100000 && $price <= 300000000) {
                    $prices[] = $price;
                }
            }

            if (!empty($prices)) {
                sort($prices);
                return $prices[0];
            }
        }

        return null;
    }

    public static function extractTNC($html)
    {
        $patterns = [
            '/<div[^>]*class=["\'][^"\']*price-current[^"\']*["\'][^>]*>.*?<span[^>]*class=["\'][^"\']*new-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',
            '/<span[^>]*class=["\'][^"\']*new-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',
            '/<[^>]*class=["\'][^"\']*new-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $match)) {
                $price = self::cleanPrice($match[1]);

                if ($price && $price >= 100000 && $price <= 300000000) {
                    return $price;
                }
            }
        }

        return self::extractDefault($html);
    }
    public static function extractCellphoneS($html)
{
    if (!$html) {
        return null;
    }

    $patterns = [
        // CellphoneS giá chính trong block sản phẩm
        '/<div[^>]*class=["\'][^"\']*box-product-price-wrapper[^"\']*["\'][^>]*>.*?<div[^>]*class=["\'][^"\']*sale-price[^"\']*["\'][^>]*>(.*?)<\/div>/is',

        // CellphoneS giá chính: <div class="sale-price">400.000đ</div>
        '/<div[^>]*class=["\'][^"\']*sale-price[^"\']*["\'][^>]*>(.*?)<\/div>/is',

        // Một số layout có product price
        '/<[^>]*class=["\'][^"\']*product__price--show[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',

        // Fallback các class giá phổ biến
        '/<[^>]*class=["\'][^"\']*(price-current|current-price|special-price|product-price|price-sale)[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $text = end($match);
            $price = self::cleanPrice($text, false, 100000);

            if ($price && $price >= 100000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return null;
}
 public static function extractPhongVu($html)
{
    if (!$html) {
        return null;
    }

    $patterns = [
        // Phong Vũ layout mới: <div class="css-153va1j">400.000đ</div>
        '/<div[^>]*class=["\'][^"\']*css-153va1j[^"\']*["\'][^>]*>(.*?)<\/div>/is',

        // Layout có type title
        '/<div[^>]*type=["\']title["\'][^>]*class=["\'][^"\']*css-[^"\']*["\'][^>]*>(.*?)<\/div>/is',

        // Layout có color primary500
        '/<div[^>]*color=["\']primary500["\'][^>]*class=["\'][^"\']*css-[^"\']*["\'][^>]*>(.*?)<\/div>/is',

        // Layout cũ
        '/<div[^>]*class=["\'][^"\']*css-i9y0fp[^"\']*["\'][^>]*>(.*?)<\/div>/is',

        // Fallback class giá phổ biến
        '/<[^>]*class=["\'][^"\']*(price-current|current-price|sale-price|special-price|product-price|price-sale)[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $text = end($match);
            $price = self::cleanPrice($text);

            if ($price && $price >= 300000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return null;
}

public static function extractTheGioiDiDong($html)
{
    if (!$html) {
        return null;
    }

    $patterns = [
        // Laptop có gói dịch vụ: ưu tiên lấy Gói dịch vụ 1
        '/<div[^>]*class=["\'][^"\']*box_servicepack[^"\']*["\'][^>]*>.*?<strong[^>]*>\s*Gói\s+dịch\s+vụ\s+1\s*<\/strong>\s*<b[^>]*>(.*?)<\/b>/isu',

        // Gói dịch vụ 1 có active + data-id="1"
        '/<div[^>]*class=["\'][^"\']*active[^"\']*["\'][^>]*data-id=["\']1["\'][^>]*>.*?<b[^>]*>(.*?)<\/b>/isu',

        // Giá khuyến mãi online: <div class="bs_price"><strong>660.000đ</strong></div>
        '/<div[^>]*class=["\'][^"\']*bs_price[^"\']*["\'][^>]*>.*?<strong[^>]*>(.*?)<\/strong>/is',

        // Giá thường: <p class="box-price-present">400.000đ</p>
        '/<p[^>]*class=["\'][^"\']*box-price-present[^"\']*["\'][^>]*>(.*?)<\/p>/is',

        // Nằm trong box-price
        '/<div[^>]*class=["\'][^"\']*box-price[^"\']*["\'][^>]*>.*?<p[^>]*class=["\'][^"\']*box-price-present[^"\']*["\'][^>]*>(.*?)<\/p>/is',

        // Fallback class giá phổ biến của TGDD
        '/<[^>]*class=["\'][^"\']*(price-one|box-price-present|price-current|current-price)[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $text = end($match);
            $price = self::cleanPrice($text, false, 100000);

            if ($price && $price >= 100000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return null;
}


   public static function extractGearVN($html)
{
    if (!$html) {
        return null;
    }

    $patterns = [
        // GearVN giá chính: <span class="pro-price a">26.990.000đ</span>
        '/<span[^>]*class=["\'][^"\']*pro-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // GearVN block product-price chứa span pro-price
        '/<div[^>]*class=["\'][^"\']*product-price[^"\']*["\'][^>]*>.*?<span[^>]*class=["\'][^"\']*pro-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // Một số layout danh sách sản phẩm GearVN
        '/<span[^>]*class=["\'][^"\']*proloop-price-highlight[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // Layout khác nếu có
        '/<span[^>]*class=["\'][^"\']*product-price-highlight[^"\']*["\'][^>]*>(.*?)<\/span>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $price = self::cleanPrice($match[1]);

            if ($price && $price >= 300000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return null;
}
public static function extractHacom($html)
{
    if (!$html) {
        return null;
    }

    $patterns = [
        // HACOM: <p class="price-sale ..."><strong><span itemprop="price">39.899.000</span><u>đ</u></strong></p>
        '/<p[^>]*class=["\'][^"\']*price-sale[^"\']*["\'][^>]*>.*?<span[^>]*itemprop=["\']price["\'][^>]*>(.*?)<\/span>/is',

        // Bắt trực tiếp span itemprop price
        '/<span[^>]*itemprop=["\']price["\'][^>]*>(.*?)<\/span>/is',

        // Bắt block price-sale
        '/<[^>]*class=["\'][^"\']*price-sale[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',

        // Bắt meta itemprop price content nếu có
        '/<meta[^>]*itemprop=["\']price["\'][^>]*content=["\']([0-9\.,]+)["\'][^>]*>/is',
        '/<meta[^>]*content=["\']([0-9\.,]+)["\'][^>]*itemprop=["\']price["\'][^>]*>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $price = self::cleanPrice($match[1]);

            if ($price && $price >= 1000000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return self::extractDefault($html);
}
    public static function extractAnPhat($html)
    {
        $patternsDataPrice = [
            '/<td[^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*data-price=["\']([0-9]+)["\'][^>]*>/is',
            '/<[^>]*data-price=["\']([0-9]+)["\'][^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*>/is',
            '/<[^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*data-price=["\']([0-9]+)["\'][^>]*>/is',
        ];

        foreach ($patternsDataPrice as $pattern) {
            if (preg_match($pattern, $html, $match)) {
                $price = (int)$match[1];

                if ($price >= 100000 && $price <= 300000000) {
                    return $price;
                }
            }
        }

        $patternsText = [
            '/<td[^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*>(.*?)<\/td>/is',
            '/<[^>]*class=["\'][^"\']*js-pro-total-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
        ];

        foreach ($patternsText as $pattern) {
            if (preg_match($pattern, $html, $match)) {
                $price = self::cleanPrice($match[1]);

                if ($price && $price >= 100000 && $price <= 300000000) {
                    return $price;
                }
            }
        }

        return self::extractDefault($html);
    }

    public static function extractHoangHaPC($html)
    {
        $patterns = [
            '/<p[^>]*class=["\'][^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/p>/is',
            '/<[^>]*class=["\'][^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $match)) {
                $price = self::cleanPrice($match[1]);

                if ($price && $price >= 100000 && $price <= 300000000) {
                    return $price;
                }
            }
        }

        return self::extractDefault($html);
    }
public static function extractPhucAnh($html)
{
    if (!$html) {
        return null;
    }

    $patterns = [
        // Phúc Anh giá chính trong block product-info-price
        '/<div[^>]*id=["\']product-info-price["\'][^>]*>.*?<p[^>]*class=["\'][^"\']*sale-price[^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/p>/is',

        // Phúc Anh giá chính: <p class="sale-price pd-price">19.490.000 đ</p>
        '/<p[^>]*class=["\'][^"\']*sale-price[^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/p>/is',

        // Nằm trong div pd-special-price
        '/<div[^>]*class=["\'][^"\']*pd-special-price[^"\']*["\'][^>]*>.*?<p[^>]*class=["\'][^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/p>/is',

        // Fallback theo class pd-price
        '/<[^>]*class=["\'][^"\']*pd-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $price = self::cleanPrice($match[1]);

            if ($price && $price >= 300000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return null;
}
        public static function extractFPTShop($html)
    {
    if (!$html) {
        return null;
    }

    $patterns = [
        // FPT Shop giá chính trong block id="price-product"
        '/<div[^>]*id=["\']price-product["\'][^>]*>.*?<span[^>]*class=["\'][^"\']*font-semibold[^"\']*text-black-opacity-100[^"\']*["\'][^>]*>(.*?)<\/span>/is',

        // Fallback: lấy span đầu tiên có giá trong block price-product
        '/<div[^>]*id=["\']price-product["\'][^>]*>.*?<span[^>]*>([0-9]{1,3}([.,][0-9]{3})+\s*(đ|₫)?)<\/span>/is',

        // Một số layout FPT cũ
        '/<[^>]*class=["\'][^"\']*st-price-main[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
        '/<[^>]*class=["\'][^"\']*product-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
        '/<[^>]*class=["\'][^"\']*price-main[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
        '/<[^>]*class=["\'][^"\']*current-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
    ];

    foreach ($patterns as $pattern) {
        if (preg_match($pattern, $html, $match)) {
            $text = end($match);
            $price = self::cleanPrice($text, false, 100000);

            if ($price && $price >= 100000 && $price <= 300000000) {
                return $price;
            }
        }
    }

    return null;
}
    public static function extractMemoryZone($html)
    {
        $patterns = [
            '/<span[^>]*class=["\'][^"\']*special-price[^"\']*["\'][^>]*>.*?<span[^>]*class=["\'][^"\']*product-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',
            '/<span(?=[^>]*class=["\'][^"\']*product-price[^"\']*["\'])[^>]*>(.*?)<\/span>/is',
            '/<[^>]*class=["\'][^"\']*product-price[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $match)) {
                $price = self::cleanPrice($match[1]);

                if ($price && $price >= 100000 && $price <= 300000000) {
                    return $price;
                }
            }
        }

        return self::extractDefault($html);
    }

    public static function extractPriceByWebsite($html, $url)
    {
        $url = strtolower($url);

        if (strpos($url, 'tnc.com.vn') !== false) {
            return self::extractTNC($html);
        }
        if (strpos($url, 'phucanh.vn') !== false) {
         return self::extractPhucAnh($html);
        }
        if (strpos($url, 'phongvu.vn') !== false) {
            return self::extractPhongVu($html);
        }
        if (strpos($url, 'thegioididong.com') !== false) {
        return self::extractTheGioiDiDong($html);
        }       
        if (strpos($url, 'cellphones.com.vn') !== false) {
        return self::extractCellphoneS($html);
        }    
        if (strpos($url, 'gearvn.com') !== false) {
            return self::extractGearVN($html);
        }
        if (strpos($url, 'fptshop.com.vn') !== false) {
        return self::extractFPTShop($html);
        }
        if (strpos($url, 'anphatpc.com.vn') !== false || strpos($url, 'anphatpc.com') !== false) {
            return self::extractAnPhat($html);
        }

        if (strpos($url, 'hoanghapc.vn') !== false || strpos($url, 'hoanghapc.com') !== false) {
            return self::extractHoangHaPC($html);
        }
          if (strpos($url, 'hacom.vn') !== false) {
            return self::extractHacom($html);
            }
        if (strpos($url, 'memoryzone.com.vn') !== false || strpos($url, 'memoryzone.vn') !== false) {
            return self::extractMemoryZone($html);
        }

        return self::extractDefault($html);
    }

    public static function scan($url)
    {
        $html = self::getHtml($url);

        if (!$html) {
            return null;
        }

        return self::extractPriceByWebsite($html, $url);
    }
}