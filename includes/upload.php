<?php
function saveProductImages(array $files): array
{
    $saved = [];
    $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $uploadPath = dirname(__DIR__) . '/uploads/';
    if (!is_dir($uploadPath) && !mkdir($uploadPath, 0755, true)) {
        throw new RuntimeException('Could not create the protected uploads folder.');
    }
    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $count = count($files['name'] ?? []);
    if ($count > 8) throw new RuntimeException('Upload up to 8 images at a time.');
    for ($index = 0; $index < $count; $index++) {
        if (($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        if ($files['error'][$index] !== UPLOAD_ERR_OK) throw new RuntimeException('One of the image uploads failed.');
        if ($files['size'][$index] > 5 * 1024 * 1024) throw new RuntimeException('Each image must be 5 MB or smaller.');
        $tmp = $files['tmp_name'][$index];
        $mime = $fileInfo->file($tmp);
        if (!isset($allowedTypes[$mime]) || @getimagesize($tmp) === false) {
            throw new RuntimeException('Only valid JPG, PNG, and WebP images are allowed.');
        }
        $fileName = bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
        if (!move_uploaded_file($tmp, $uploadPath . $fileName)) throw new RuntimeException('Could not store an uploaded image.');
        $saved[] = $fileName;
    }
    return $saved;
}

function removeProductImages(array $fileNames): void
{
    $uploadPath = realpath(dirname(__DIR__) . '/uploads');
    if ($uploadPath === false) return;
    foreach ($fileNames as $fileName) {
        if (basename($fileName) !== $fileName) continue;
        $path = realpath($uploadPath . DIRECTORY_SEPARATOR . $fileName);
        if ($path !== false && str_starts_with($path, $uploadPath . DIRECTORY_SEPARATOR) && is_file($path)) unlink($path);
    }
}
