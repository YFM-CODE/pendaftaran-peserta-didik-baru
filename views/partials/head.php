<?php
$pageTitle = $pageTitle ?? 'PPDB SMK PGRI 2 Ponorogo';
$activePage = $activePage ?? 'home';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="assets/vendor/bootstrap/css/bootstrap.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="ppdb-body d-flex flex-column min-vh-100">
    <a class="visually-hidden-focusable ppdb-skip-link" href="#konten-utama">Lewati ke konten utama</a>
