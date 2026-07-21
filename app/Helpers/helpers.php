<?php

function e($text)
{
    return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
}

function formatMoney($price)
{
    if (!$price) {
        return 'Chưa có';
    }

    return number_format($price, 0, ',', '.') . 'đ';
}