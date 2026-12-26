<?php

declare(strict_types=1);

require __DIR__ . '/auth.php';
require __DIR__ . '/_opportunity_images.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !dashboard_csrf_valid()) {
    header('Location: opportunities.php?error=delete_request');
    exit;
}

$opportunityId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);
if ($opportunityId === false || $opportunityId === null || $opportunityId < 1) {
    header('Location: opportunities.php?error=invalid_id');
    exit;
}

try {
    require __DIR__ . '/../../config/db.php';
    $imageQuery = $pdo->prepare('SELECT image FROM opportunities WHERE id = :id LIMIT 1');
    $imageQuery->execute(['id' => $opportunityId]);
    $image = $imageQuery->fetchColumn();
    if ($image === false) {
        header('Location: opportunities.php?error=not_found');
        exit;
    }

    $delete = $pdo->prepare('DELETE FROM opportunities WHERE id = :id');
    $delete->execute(['id' => $opportunityId]);
    if ($delete->rowCount() === 0) {
        header('Location: opportunities.php?error=not_found');
        exit;
    }
    dashboard_delete_uploaded_opportunity_image((string) $image);
} catch (PDOException $exception) {
    error_log('Forsati opportunity delete error: ' . $exception->getMessage());
    header('Location: opportunities.php?error=delete_failed');
    exit;
}

header('Location: opportunities.php?deleted=1');
exit;
