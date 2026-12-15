<?php

require_once __DIR__ . '/core/bootstrap.php';

use Core\Auth;

Auth::logout();
$_SESSION['_admin_success'] = 'Anda telah keluar dari Panel Panitia PPDB.';
redirect('admin_login.php');
