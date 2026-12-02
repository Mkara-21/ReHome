<?php
session_start();
require_once 'includes/db.php';

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

// Block admins from using buyer/seller pages
if (($_SESSION['role'] ?? '') === 'admin') {
    header('Location: admin/dashboard.php');
    exit;
}

$user_id = $_SESSION['user_id'];

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title           = trim($_POST['title'] ?? '');
    $price           = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
    $category_id     = filter_var($_POST['category_id'] ?? 0, FILTER_VALIDATE_INT);
    $item_condition  = $_POST['condition'] ?? 'Good';
    $transition_type = $_POST['transition_type'] ?? 'General';
    $description     = trim($_POST['description'] ?? '');
    $pickup_location = trim($_POST['pickup_location'] ?? ''); 
    $seller_contact  = trim($_POST['seller_contact'] ?? '');  

    if (empty($title)) $errors[] = "Item title is required.";
    if (!$price || $price <= 0) $errors[] = "Please enter a valid price in KSh.";
    if (!$category_id) $errors[] = "Please select a valid category.";
    if (empty($description)) $errors[] = "Description is required.";
    if (empty($pickup_location)) $errors[] = "Pickup area/estate is required.";
    if (empty($seller_contact)) $errors[] = "WhatsApp or phone contact is required.";

    $image_filename = 'default-item.jpg';

    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath   = $_FILES['image']['tmp_name'];
        $fileName      = $_FILES['image']['name'];
        $fileExtension = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($fileExtension, $allowedExtensions)) {
            $image_filename = uniqid('item_', true) . '.' . $fileExtension;
            $uploadFileDir  = 'assets/uploads/';

            if (!is_dir($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }

            if (!move_uploaded_file($fileTmpPath, $uploadFileDir . $image_filename)) {
                $errors[] = "Failed to save uploaded image.";
            }
        } else {
            $errors[] = "Invalid image file type. Allowed: JPG, PNG, WEBP.";
        }
    }

    if (empty($errors)) {
        $sql = "INSERT INTO listings (user_id, category_id, title, description, price, item_condition, transition_type, pickup_location, seller_contact, image_url, status) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending')";
        $stmt = $pdo->prepare($sql);
        
        if ($stmt->execute([$user_id, $category_id, $title, $description, $price, $item_condition, $transition_type, $pickup_location, $seller_contact, $image_filename])) {
            $_SESSION['flash_message'] = "Success! Your listing has been submitted and is pending admin approval.";
            header('Location: dashboard.php');
            exit;
        } else {
            $errors[] = "Database error while saving listing.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Submission Error - ReHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    <main style="max-width: 600px;">
        <section class="card">
            <h2>Could Not Submit Listing</h2>
            <ul style="margin: 16px 0 24px 20px; color: var(--color-terracotta);">
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
            <a href="create-listing.php" class="btn-primary" style="text-decoration: none;">Go Back & Fix</a>
        </section>
    </main>
    <?php require_once 'includes/footer.php'; ?>