<?php
/**
 * IMS566 - Project Danasiswa
 * Component: Head Section
 * Description: HTML Head containing meta tags, fonts, and dynamic CSS loading.
 */
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DANASISWA | National Student Fund Portal</title>
    <!-- Core CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    
    <!-- Dynamic CSS Loading -->
    <?php if (isset($pageCSS)): ?>
        <?php if (is_array($pageCSS)): ?>
            <?php foreach ($pageCSS as $css): ?>
                <link rel="stylesheet" href="assets/css/<?= $css ?>">
            <?php endforeach; ?>
        <?php else: ?>
            <link rel="stylesheet" href="assets/css/<?= $pageCSS ?>">
        <?php endif; ?>
    <?php else: ?>
        <link rel="stylesheet" href="assets/css/style.css">
    <?php endif; ?>
</head>
<body class="animate-up <?= $bodyClass ?? '' ?>">
