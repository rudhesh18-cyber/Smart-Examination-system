<?php
/**
 * Image Upload Handler for Rich Text Editor
 */

header('Content-Type: application/json');

$allowed_extensions = ['jpg', 'jpeg', 'png', 'gif'];
$upload_dir = '../uploads/images/';
$max_file_size = 5 * 1024 * 1024; // 5MB

// Create upload directory if it doesn't exist
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
}

if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded']);
    exit;
}

$file = $_FILES['file'];
$file_extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

// Validate file type
if (!in_array($file_extension, $allowed_extensions)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid file type. Only JPG, PNG, and GIF are allowed.']);
    exit;
}

// Validate file size
if ($file['size'] > $max_file_size) {
    http_response_code(400);
    echo json_encode(['error' => 'File size exceeds 5MB limit.']);
    exit;
}

// Generate unique filename
$filename = uniqid() . '_' . time() . '.' . $file_extension;
$filepath = $upload_dir . $filename;

// Move uploaded file
if (move_uploaded_file($file['tmp_name'], $filepath)) {
    // Return relative URL
    echo json_encode(['location' => '../uploads/images/' . $filename]);
} else {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to upload file']);
}
?>



