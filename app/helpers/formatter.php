<?php
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function rupiah($amount): string
{
    return 'Rp' . number_format((float)$amount, 0, ',', '.');
}

function old(string $key, $default = '')
{
    if (array_key_exists($key, $_POST)) {
        return $_POST[$key];
    }
    if (isset($_SESSION['flash_old']) && array_key_exists($key, $_SESSION['flash_old'])) {
        return $_SESSION['flash_old'][$key];
    }
    return $default;
}
