<?php

function e($text)
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function formatMoney($price)
{
    if ($price === null || $price === '' || $price == 0) {
        return 'Chưa có';
    }

    return number_format($price, 0, ',', '.') . 'đ';
}

function formatDateTimeVN($date)
{
    if (empty($date)) {
        return 'Chưa có';
    }

    return date('d/m/Y H:i', strtotime($date));
}