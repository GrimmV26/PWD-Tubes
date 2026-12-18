<?php
// Endpoint logout via POST (biar nggak gampang kena CSRF logout iseng)
require_once __DIR__ . '/../includes/bootstrap.php';

if (is_post()) {
    csrf_verify();
    logout_user();
}
redirect('auth/login.php');
