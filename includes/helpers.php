<?php

/*
|--------------------------------------------------------------------------
| Small helper functions used across AgriHub pages
|--------------------------------------------------------------------------
*/

// Escape text before printing it in HTML.
function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

// Send the user to another page and stop the script.
function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// CSS class for a crop status badge.
function cropStatusClass($status)
{
    if ($status === 'Growing') {
        return 'status-success';
    }

    if ($status === 'Harvested') {
        return 'status-info';
    }

    return 'status-warning';
}

// True only for a real calendar date written as YYYY-MM-DD.
function isIsoDate($value)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $value, $m)) {
        return false;
    }

    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}
