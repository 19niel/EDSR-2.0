<?php
include('autoRedirect.php'); // Enforces login and populates $conn, $name, $category, $dept

$encodedId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$lidParam  = isset($_GET['lid']) ? trim($_GET['lid']) : '';

if ($encodedId <= 0 && $lidParam === '') {
    http_response_code(400);
    exit('Invalid attachment request.');
}

if ($encodedId > 0) {
    $stmt = mysqli_prepare($conn, "SELECT id, LID, accExec, dept, project_attachment FROM encoded WHERE id = ? AND is_deleted = 0 LIMIT 1");
    mysqli_stmt_bind_param($stmt, "i", $encodedId);
} else {
    $stmt = mysqli_prepare($conn, "SELECT id, LID, accExec, dept, project_attachment FROM encoded WHERE LID = ? AND is_deleted = 0 LIMIT 1");
    mysqli_stmt_bind_param($stmt, "s", $lidParam);
}

mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$record = mysqli_fetch_assoc($result);
mysqli_stmt_close($stmt);

if (!$record) {
    http_response_code(404);
    exit('Record not found.');
}

// Role-based access control
$userRole = $category ?? '';
$userName = trim($name ?? '');
$userDept = trim($dept ?? '');
$isAllowed = false;

if ($userRole === 'Admin' || $userRole === 'VP') {
    $isAllowed = true;
} elseif ($userRole === 'Manager') {
    $recordDept = trim($record['dept'] ?? '');
    if ($userDept !== '' && ($recordDept === $userDept || stripos($recordDept, $userDept) !== false)) {
        $isAllowed = true;
    }
} else {
    // Standard User / Account Executive: only own encoded records
    $recordExec = trim($record['accExec'] ?? '');
    if ($userName !== '' && strcasecmp($recordExec, $userName) === 0) {
        $isAllowed = true;
    }
}

if (!$isAllowed) {
    http_response_code(403);
    exit('Access denied. You do not have permission to view this attachment.');
}

$relativePath = $record['project_attachment'] ?? '';
if (empty($relativePath)) {
    http_response_code(404);
    exit('No PDF attachment found for this record.');
}

$baseDir = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'attachments');
$fullPath = realpath(dirname(__DIR__) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath));

if (!$baseDir || !$fullPath || strpos($fullPath, $baseDir) !== 0 || !is_file($fullPath)) {
    http_response_code(404);
    exit('Attachment file is missing on the server.');
}

$downloadName = basename($fullPath);

header('Content-Type: application/pdf');
header('Content-Disposition: inline; filename="' . $downloadName . '"');
header('Content-Length: ' . filesize($fullPath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');

readfile($fullPath);
exit();
