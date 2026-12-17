<?php
header('Content-Type: application/json');
require_once __DIR__ . '/../../conn.php';

$order_id = intval($_POST['order_id'] ?? 0);
if (!$order_id) {
    echo json_encode(['status' => 'error', 'message' => 'Order ID is required.']);
    exit;
}

$file = $_FILES['design_file'] ?? null;
if (!$file || $file['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['status' => 'error', 'message' => 'No file uploaded or upload error.']);
    exit;
}

try {
    // ── RULE: Block upload if design is already Approved ────────────────────
    $checkDesign = $conn->prepare("SELECT approval_status FROM tb_design WHERE order_id = ? LIMIT 1");
    $checkDesign->execute([$order_id]);
    $existingDesign = $checkDesign->fetch();
    if ($existingDesign && $existingDesign['approval_status'] === 'Approved') {
        echo json_encode(['status' => 'error', 'message' => 'This design has already been approved and cannot be replaced.']);
        exit;
    }

    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'ai', 'psd'];
    if (!in_array($ext, $allowed)) {
        echo json_encode(['status' => 'error', 'message' => 'Invalid file type.']);
        exit;
    }

    $uploadDir = __DIR__ . '/../../../uploads/designs/';
    if (!is_dir($uploadDir)) mkdir($uploadDir, 0775, true);
    $filename = 'design_order' . $order_id . '_' . time() . '.' . $ext;
    $destPath = $uploadDir . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        echo json_encode(['status' => 'error', 'message' => 'Failed to save file.']);
        exit;
    }
    $filePath = 'uploads/designs/' . $filename;

    if ($existingDesign) {
        $stmt = $conn->prepare("UPDATE tb_design SET file_path = ?, submitted_date = NOW(), approval_status = 'Pending' WHERE order_id = ?");
        $stmt->execute([$filePath, $order_id]);
    } else {
        $stmt = $conn->prepare("INSERT INTO tb_design (order_id, file_path, approval_status, submitted_date, placement) VALUES (?, ?, 'Pending', NOW(), 'Center Chest')");
        $stmt->execute([$order_id, $filePath]);
    }

    echo json_encode(['status' => 'success', 'message' => 'Design uploaded successfully!', 'file_path' => $filePath]);
} catch (Exception $e) {
    echo json_encode(['status' => 'error', 'message' => $e->getMessage()]);
}
?>
