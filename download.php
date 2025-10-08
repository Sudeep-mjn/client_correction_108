<?php

session_start();

if (!isset($_GET['file'])) {
    die('No file specified.');
}

$requestedFile = $_GET['file'];

// Security: Only allow files from uploads/client_images/ directory
if (!preg_match('/^uploads\/client_images\/[a-zA-Z0-9_\.-]+$/', $requestedFile)) {
    die('Invalid file path.');
}

$filePath = __DIR__ . '/' . $requestedFile;


if (!file_exists($filePath)) {
    die('File not found.');
}


$imageInfo = getimagesize($filePath);
if ($imageInfo === false) {
    die('Invalid image file.');
}

$fileName = basename($filePath);
$fileSize = filesize($filePath);
$mimeType = $imageInfo['mime'];

header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . $fileSize);
header('Cache-Control: no-cache, must-revalidate');
header('Pragma: no-cache');

readfile($filePath);
exit();
?>