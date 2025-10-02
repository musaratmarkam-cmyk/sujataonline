<?php
// Simple PHP handler for student registration.
// IMPORTANT: Configure database settings in db_config.php before use.
require_once 'db_config.php';

// Create uploads directory if missing
$uploadDir = __DIR__ . '/uploads';
if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);

function saveUpload($fieldName, $allowedTypes, $maxBytes) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload failed for {$fieldName}");
    }
    $f = $_FILES[$fieldName];
    if ($f['size'] > $maxBytes) throw new Exception("File too large for {$fieldName}");
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $f['tmp_name']);
    finfo_close($finfo);
    if (!in_array($mime, $allowedTypes)) {
        throw new Exception("Invalid file type for {$fieldName}: " . $mime);
    }
    $ext = pathinfo($f['name'], PATHINFO_EXTENSION);
    $safe = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($f['name'], PATHINFO_FILENAME));
    $name = $safe . '_' . time() . '.' . $ext;
    $dest = __DIR__ . '/uploads/' . $name;
    if (!move_uploaded_file($f['tmp_name'], $dest)) throw new Exception('Failed to move uploaded file.');
    return 'uploads/' . $name;
}

try {
    // Basic validation and sanitization
    $name = trim($_POST['name'] ?? '');
    $father = trim($_POST['father_name'] ?? '');
    $village = trim($_POST['village'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $class = trim($_POST['class'] ?? '');
    $gender = trim($_POST['gender'] ?? '');
    $dob = trim($_POST['dob'] ?? '');

    if (!$name || !$father || !$phone) throw new Exception('Missing required fields.');

    // Save files
    $photoPath = saveUpload('photo', ['image/jpeg','image/png','image/jpg','image/webp'], 2 * 1024 * 1024);
    $aadharPath = saveUpload('aadhar', ['application/pdf','image/jpeg','image/png','image/jpg','image/webp'], 4 * 1024 * 1024);

    // Insert into DB using prepared statement
    $mysqli = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($mysqli->connect_errno) throw new Exception('DB connect error: ' . $mysqli->connect_error);

    $stmt = $mysqli->prepare("INSERT INTO marangpali (name, father_name, village, phone, class, gender, dob, photo_path, aadhar_path, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
    $stmt->bind_param('sssssssss', $name, $father, $village, $phone, $class, $gender, $dob, $photoPath, $aadharPath);
    if (!$stmt->execute()) throw new Exception('DB insert failed: ' . $stmt->error);
    $stmt->close();
    $mysqli->close();

    header('Location: success.html');
    exit;
} catch (Exception $e) {
    $err = htmlspecialchars($e->getMessage());
    echo "<h2>Registration error</h2><p>{$err}</p><p><a href=\"index.html\">Back to form</a></p>";
}
?>
