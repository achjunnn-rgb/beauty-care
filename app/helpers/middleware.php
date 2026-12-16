<?php

function guest_only(): void
{
    if (is_logged_in()) {
        redirect(is_admin() ? '/admin/dashboard' : '/user/dashboard');
    }
}

function admin_guest_only(): void
{
    if (is_admin()) {
        redirect('/admin/dashboard');
    }
    if (is_logged_in()) {
        flash('error', 'Anda sedang login sebagai pelanggan. Silakan logout terlebih dahulu untuk mengakses portal admin.');
        redirect('/user/dashboard');
    }
}

function admin_only_view(): void
{
    require_admin();
}

function user_only_view(): void
{
    require_login();
}
