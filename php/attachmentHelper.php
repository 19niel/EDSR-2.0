<?php
/**
 * Shared helper for validating and storing Project Details PDF attachments
 * under uploads/attachments/<LID>/.
 */

function handleProjectPdfUpload($conn, $encodedId, $fileInputName = 'projectAttachment')
{
    if (!isset($_FILES[$fileInputName]) || $_FILES[$fileInputName]['error'] === UPLOAD_ERR_NO_FILE) {
        return ['ok' => true, 'uploaded' => false];
    }

    $file = $_FILES[$fileInputName];

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => 'File upload failed (error code: ' . $file['error'] . ').'];
    }

    // Max size: 10 MB
    $maxSize = 10 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        return ['ok' => false, 'error' => 'PDF file exceeds the 10 MB size limit.'];
    }

    $originalName = basename($file['name']);
    $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
    if ($ext !== 'pdf') {
        return ['ok' => false, 'error' => 'Only PDF files (.pdf) are allowed.'];
    }

    // Verify MIME type if fileinfo is available
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);
        if ($mimeType !== 'application/pdf' && $mimeType !== 'application/x-pdf') {
            return ['ok' => false, 'error' => 'Invalid file content. Please upload a valid PDF document.'];
        }
    }

    // Fetch LID and any existing attachment path
    $lid = null;
    $oldAttachment = null;
    $stmt = mysqli_prepare($conn, "SELECT LID, project_attachment FROM encoded WHERE id = ? LIMIT 1");
    if ($stmt) {
        mysqli_stmt_bind_param($stmt, "i", $encodedId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        if ($row = mysqli_fetch_assoc($res)) {
            $lid = $row['LID'] ?? null;
            $oldAttachment = $row['project_attachment'] ?? null;
        }
        mysqli_stmt_close($stmt);
    }

    $folderName = !empty($lid) ? preg_replace('/[^A-Za-z0-9_-]/', '_', $lid) : (string)(int)$encodedId;
    $baseDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'attachments';
    $targetDir = $baseDir . DIRECTORY_SEPARATOR . $folderName;

    if (!is_dir($targetDir) && !mkdir($targetDir, 0755, true)) {
        return ['ok' => false, 'error' => 'Failed to create attachment directory on server.'];
    }

    $safeBase = preg_replace('/[^A-Za-z0-9_-]/', '_', pathinfo($originalName, PATHINFO_FILENAME));
    $safeBase = substr($safeBase, 0, 80);
    if ($safeBase === '') {
        $safeBase = 'attachment';
    }

    $storedFileName = $folderName . '_' . time() . '_' . $safeBase . '.pdf';
    $targetPath = $targetDir . DIRECTORY_SEPARATOR . $storedFileName;
    $relativePath = 'uploads/attachments/' . $folderName . '/' . $storedFileName;

    if (!move_uploaded_file($file['tmp_name'], $targetPath)) {
        return ['ok' => false, 'error' => 'Failed to save uploaded PDF file.'];
    }

    // Update database with new relative path
    $updateStmt = mysqli_prepare($conn, "UPDATE encoded SET project_attachment = ? WHERE id = ?");
    if (!$updateStmt) {
        @unlink($targetPath);
        return ['ok' => false, 'error' => 'Database error while saving attachment path.'];
    }
    mysqli_stmt_bind_param($updateStmt, "si", $relativePath, $encodedId);
    $updated = mysqli_stmt_execute($updateStmt);
    mysqli_stmt_close($updateStmt);

    if (!$updated) {
        @unlink($targetPath);
        return ['ok' => false, 'error' => 'Failed to update attachment record in database.'];
    }

    // Clean up previous file if replacing an existing attachment
    if (!empty($oldAttachment) && $oldAttachment !== $relativePath) {
        $oldFullPath = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $oldAttachment));
        $realBaseDir = realpath($baseDir);
        if ($oldFullPath && $realBaseDir && strpos($oldFullPath, $realBaseDir) === 0 && is_file($oldFullPath)) {
            @unlink($oldFullPath);
        }
    }

    return ['ok' => true, 'uploaded' => true, 'path' => $relativePath];
}
