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

    public static function cleanPrice($priceText)
    {
        $priceText = strip_tags($priceText);
        $priceText = html_entity_decode($priceText, ENT_QUOTES, 'UTF-8');

        if (preg_match('/[0-9]{1,3}([.,][0-9]{3})+/', $priceText, $match)) {
            $priceNumber = str_replace(['.', ','], '', $match[0]);

            if ($priceNumber >= 100000 && $priceNumber <= 300000000) {
                return (int)$priceNumber;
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

    public static function extractPhongVu($html)
    {
        $patterns = [
            '/<div(?=[^>]*type=["\']title["\'])(?=[^>]*color=["\']primary500["\'])(?=[^>]*class=["\'][^"\']*css-i9y0fp[^"\']*["\'])[^>]*>(.*?)<\/div>/is',
            '/<div[^>]*class=["\'][^"\']*css-i9y0fp[^"\']*["\'][^>]*>(.*?)<\/div>/is',
            '/<div(?=[^>]*type=["\']title["\'])(?=[^>]*color=["\']primary500["\'])[^>]*>(.*?)<\/div>/is',
            '/<[^>]*class=["\'][^"\']*(price-current|current-price|sale-price|special-price|product-price|price-sale)[^"\']*["\'][^>]*>(.*?)<\/[^>]+>/is',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $match)) {
                $text = isset($match[2]) ? $match[2] : $match[1];
                $price = self::cleanPrice($text);

                if ($price && $price >= 1000000 && $price <= 300000000) {
                    return $price;
                }
            }
        }

        return self::extractDefault($html);
    }

    public static function extractGearVN($html)
    {
        $patterns = [
            '/<div[^>]*class=["\'][^"\']*product-price[^"\']*["\'][^>]*>.*?<span[^>]*class=["\'][^"\']*pro-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',
            '/<span[^>]*class=["\'][^"\']*pro-price[^"\']*["\'][^>]*>(.*?)<\/span>/is',
            '/<span[^>]*class=["\'][^"\']*proloop-price-highlight[^"\']*["\'][^>]*>(.*?)<\/span>/is',
            '/<span[^>]*class=["\'][^"\']*product-price-highlight[^"\']*["\'][^>]*>(.*?)<\/span>/is',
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

        if (strpos($url, 'phongvu.vn') !== false) {
            return self::extractPhongVu($html);
        }

        if (strpos($url, 'gearvn.com') !== false) {
            return self::extractGearVN($html);
        }

        if (strpos($url, 'anphatpc.com.vn') !== false || strpos($url, 'anphatpc.com') !== false) {
            return self::extractAnPhat($html);
        }

        if (strpos($url, 'hoanghapc.vn') !== false || strpos($url, 'hoanghapc.com') !== false) {
            return self::extractHoangHaPC($html);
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