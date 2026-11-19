<?php
require_once __DIR__ . '/includes/bootstrap.php';

// Logout lewat POST + token CSRF supaya tidak bisa dipicu dari link luar.
if (is_post()) {
    csrf_verify();
    logout_user();
}
redirect('login.php');
