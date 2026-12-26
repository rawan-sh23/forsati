<?php

declare(strict_types=1);

function dashboard_store_opportunity_image(array $file): array
{
    $uploadError = filter_var($file['error'] ?? UPLOAD_ERR_NO_FILE, FILTER_VALIDATE_INT);
    if ($uploadError !== UPLOAD_ERR_OK) {
        if ($uploadError === UPLOAD_ERR_NO_FILE) {
            return [null, 'dash_image_upload_required'];
        }
        if ($uploadError === UPLOAD_ERR_INI_SIZE || $uploadError === UPLOAD_ERR_FORM_SIZE) {
            return [null, 'dash_image_too_large'];
        }

        return [null, 'dash_image_upload_failed'];
    }

    $size = filter_var($file['size'] ?? null, FILTER_VALIDATE_INT);
    if ($size === false || $size < 1 || $size > 5 * 1024 * 1024) {
        return [null, 'dash_image_too_large'];
    }

    $temporaryPath = $file['tmp_name'] ?? '';
    if (!is_string($temporaryPath) || !is_uploaded_file($temporaryPath)) {
        return [null, 'dash_image_upload_failed'];
    }

    $mimeType = (new finfo(FILEINFO_MIME_TYPE))->file($temporaryPath);
    $extensions = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    $imageInfo = @getimagesize($temporaryPath);
    if (!isset($extensions[$mimeType]) || $imageInfo === false
        || $imageInfo[0] < 1 || $imageInfo[1] < 1
        || $imageInfo[0] * $imageInfo[1] > 40000000
        || ($imageInfo['mime'] ?? '') !== $mimeType) {
        return [null, 'dash_image_type_invalid'];
    }

    $uploadDirectory = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'uploads'
        . DIRECTORY_SEPARATOR . 'opportunities';
    if (!is_dir($uploadDirectory)
        && !mkdir($uploadDirectory, 0755, true)
        && !is_dir($uploadDirectory)) {
        error_log('Forsati could not create opportunity image upload directory.');
        return [null, 'dash_image_upload_failed'];
    }

    $filename = bin2hex(random_bytes(16)) . '.' . $extensions[$mimeType];
    $destination = $uploadDirectory . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($temporaryPath, $destination)) {
        error_log('Forsati could not move an uploaded opportunity image.');
        return [null, 'dash_image_upload_failed'];
    }

    return ['uploads/opportunities/' . $filename, null];
}

function dashboard_delete_uploaded_opportunity_image(?string $imagePath): void
{
    if ($imagePath === null
        || preg_match('~\Auploads/opportunities/[a-f0-9]{32}\.(?:jpg|png|webp)\z~D', $imagePath) !== 1) {
        return;
    }

    $absolutePath = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $imagePath);
    if (is_file($absolutePath) && !unlink($absolutePath)) {
        error_log('Forsati could not remove an unused opportunity image: ' . $imagePath);
    }
}
