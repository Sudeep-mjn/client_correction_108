<?php
require_once 'Client.php';
session_start();// Validate session
if (!isset($_SESSION['allowed_edit_sn'])) {
    die("Access denied. No active session.");
}

$sn = (int)($_POST['SN'] ?? 0);
if ($sn != $_SESSION['allowed_edit_sn']) {
    die("Invalid request.");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $clientObj = new Client();
    $original = $clientObj->getClientBySN($sn);
    if (!$original) {
        $clientObj->close();
        die("Original data not found.");
    }

    // Prepare submitted data from POST (exclude SN)
    $submitted = $_POST;
    unset($submitted['SN']);

    // Helper: upload handler for images (500KB limit, allowed types)
    function handleImageUpload($fieldName, $absDir, $relDir) {
        if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
            return null; // No file uploaded for this field
        }

        // Create directory if not exists
        if (!is_dir($absDir)) {
            if (!mkdir($absDir, 0755, true)) {
                throw new Exception("Failed to create upload directory for $fieldName");
            }
        }

        $tmp = $_FILES[$fieldName]['tmp_name'];
        $size = $_FILES[$fieldName]['size'];
        $name = $_FILES[$fieldName]['name'];

        // 500KB = 512000 bytes
        if ($size > 512000) {
            throw new Exception("File size exceeds 500KB for $fieldName");
        }

        // Validate real image and MIME
        $info = @getimagesize($tmp);
        if ($info === false) {
            throw new Exception("Invalid image file for $fieldName");
        }
        $mime = $info['mime'] ?? '';
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($mime, $allowedMimes, true) || !in_array($ext, $allowedExts, true)) {
            throw new Exception("Unsupported image type for $fieldName. Allowed: JPG, JPEG, PNG, WEBP");
        }

        // Sanitize name and generate unique
        $safeBase = preg_replace('/[^a-zA-Z0-9\._-]/', '_', basename($name));
        $fileName = time() . '_' . $safeBase;
        $targetAbs = rtrim($absDir, '/\\') . DIRECTORY_SEPARATOR . $fileName;
        $targetRel = rtrim($relDir, '/\\') . '/' . $fileName;

        if (!move_uploaded_file($tmp, $targetAbs)) {
            throw new Exception("Failed to move uploaded file for $fieldName");
        }

        return $targetRel; // Return relative path for DB
    }

    // Try to process each image field
    try {
        $clientImgRel = handleImageUpload('ClientImage', __DIR__ . '/uploads/client_images/', 'uploads/client_images');
        if ($clientImgRel !== null) {
            $submitted['ClientImage'] = $clientImgRel;
        }

        $bankImgRel = handleImageUpload('BankImage', __DIR__ . '/BankUploads/bank_images/', 'BankUploads/bank_images');
        if ($bankImgRel !== null) {
            $submitted['BankImage'] = $bankImgRel;
        }

        $panImgRel = handleImageUpload('PanImage', __DIR__ . '/PanUploads/pan_images/', 'PanUploads/pan_images');
        if ($panImgRel !== null) {
            $submitted['PanImage'] = $panImgRel;
        }
    } catch (Exception $e) {
        $clientObj->close();
        echo "<script>alert('" . addslashes($e->getMessage()) . "'); window.location.href='edit.php';</script>";
        exit();
    }

    // Determine if there are any changes: either text fields changed vs original, or any image uploaded
    $hasImageUpload = isset($submitted['ClientImage']) || isset($submitted['BankImage']) || isset($submitted['PanImage']);

    $hasTextChanges = false;
    if (!$hasImageUpload) {
        // Only compute text changes if no image upload (optimization)
        foreach ($submitted as $key => $value) {
            // Skip image keys here (already handled)
            if (in_array($key, ['ClientImage', 'BankImage', 'PanImage'], true)) {
                continue;
            }
            $orig = trim((string)($original[$key] ?? ''));
            $new = trim((string)($value ?? ''));
            if ($orig !== $new) {
                $hasTextChanges = true;
                break;
            }
        }
    }

    if (!$hasImageUpload && !$hasTextChanges) {
        $clientObj->close();
        echo "<script>alert('No changes to save.'); window.location.href='edit.php';</script>";
        exit();
    }

    // Save updated client record (insert only provided fields into updateclient)
    $success = $clientObj->saveUpdatedClient($submitted);
    $clientObj->close();

    if ($success) {
        // Clear session after successful save
        unset($_SESSION['allowed_edit_sn']);
        echo "<script>alert('Changes saved successfully!'); window.location.href='index.php';</script>";
    } else {
        echo "<script>alert('Save failed. Please try again.'); window.location.href='edit.php';</script>";
    }
} else {
    header('Location: index.php');
    exit();
}
?>