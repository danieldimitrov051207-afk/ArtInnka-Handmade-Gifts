<?php
require_once 'auth.php'; // Задължително минава през защитата първо

$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="bg">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Админ Панел | ArtInnka</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&family=Playfair+Display:wght@700;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="admin.css?v=<?= time() ?>">
</head>
<body>
    <aside class="admin-sidebar">
        <div class="admin-logo">
            <h2>ArtInnka <span>Admin</span></h2>
        </div>
        <nav class="admin-nav">
            <a href="index.php" class="<?= $current_page == 'index.php' ? 'active' : '' ?>"><i class="fas fa-shopping-bag"></i> Поръчки</a>
            <a href="archive.php" class="<?= $current_page == 'archive.php' ? 'active' : '' ?>"><i class="fas fa-archive"></i> Архив</a>
            <a href="../index.php"><i class="fas fa-store"></i> Към сайта</a>
            <a href="?logout=true" class="nav-logout"><i class="fas fa-sign-out-alt"></i> Изход</a>
        </nav>
    </aside>