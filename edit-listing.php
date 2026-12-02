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

$user_id    = $_SESSION['user_id'];
$listing_id = filter_var($_GET['id'] ?? 0, FILTER_VALIDATE_INT);

// Fetch existing listing belonging to this user
$stmt = $pdo->prepare("SELECT * FROM listings WHERE id = ? AND user_id = ? AND status != 'sold'");
$stmt->execute([$listing_id, $user_id]);
$listing = $stmt->fetch();

if (!$listing) {
    header('Location: dashboard.php');
    exit;
}

$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title           = trim($_POST['title'] ?? '');
    $price           = filter_var($_POST['price'] ?? 0, FILTER_VALIDATE_FLOAT);
    $category_id     = filter_var($_POST['category_id'] ?? 0, FILTER_VALIDATE_INT);
    $item_condition  = $_POST['condition'] ?? 'Good';
    $transition_type = $_POST['transition_type'] ?? 'General';
    $description     = trim($_POST['description'] ?? '');

    if (empty($title)) $errors[] = "Item title is required.";
    if (!$price || $price <= 0) $errors[] = "Please enter a valid price.";
    if (!$category_id) $errors[] = "Please select a category.";
    if (empty($description)) $errors[] = "Description is required.";

    if (empty($errors)) {
        $update = $pdo->prepare("UPDATE listings 
                                 SET title = ?, price = ?, category_id = ?, item_condition = ?, transition_type = ?, description = ?, status = 'pending' 
                                 WHERE id = ? AND user_id = ?");
        if ($update->execute([$title, $price, $category_id, $item_condition, $transition_type, $description, $listing_id, $user_id])) {
            $_SESSION['flash_message'] = "Listing updated and sent for quick re-approval.";
            header('Location: dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Edit Listing - ReHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    <main style="max-width: 640px;">
        <section class="card">
            <h2>Edit Listing</h2>
            <?php if (!empty($errors)): ?>
                <div style="background: #FEE2E2; color: #991B1B; padding: 12px; border-radius: 6px; margin: 16px 0;">
                    <?php foreach ($errors as $err) echo "<p>$err</p>"; ?>
                </div>
            <?php endif; ?>

            <form method="POST" style="margin-top: 16px;">
                <div style="margin-bottom: 16px;">
                    <label for="title">Item Title *</label>
                    <input type="text" id="title" name="title" value="<?php echo htmlspecialchars($listing['title']); ?>" required style="width:100%; padding: 8px; margin-top: 4px;">
                </div>

                <div style="display: flex; gap: 16px; margin-bottom: 16px;">
                    <div style="flex: 1;">
                        <label for="price">Price (KSh) *</label>
                        <input type="number" id="price" name="price" value="<?php echo htmlspecialchars($listing['price']); ?>" required style="width:100%; padding: 8px; margin-top: 4px;">
                    </div>
                    <div style="flex: 1;">
                        <label for="category">Category *</label>
                        <select id="category" name="category_id" style="width:100%; padding: 8px; margin-top: 4px;">
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>" <?php echo ($cat['id'] == $listing['category_id']) ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 16px; margin-bottom: 16px;">
                    <div style="flex: 1;">
                        <label for="condition">Condition</label>
                        <select id="condition" name="condition" style="width:100%; padding: 8px; margin-top: 4px;">
                            <option value="New" <?php echo ($listing['item_condition'] === 'New') ? 'selected' : ''; ?>>New</option>
                            <option value="Good" <?php echo ($listing['item_condition'] === 'Good') ? 'selected' : ''; ?>>Good</option>
                            <option value="Fair" <?php echo ($listing['item_condition'] === 'Fair') ? 'selected' : ''; ?>>Fair</option>
                        </select>
                    </div>
                    <div style="flex: 1;">
                        <label for="transition_type">Transition Reason</label>
                        <select id="transition_type" name="transition_type" style="width:100%; padding: 8px; margin-top: 4px;">
                            <option value="Moving House" <?php echo ($listing['transition_type'] === 'Moving House') ? 'selected' : ''; ?>>Moving House</option>
                            <option value="Graduation" <?php echo ($listing['transition_type'] === 'Graduation') ? 'selected' : ''; ?>>Graduation Clearance</option>
                            <option value="Upgrading" <?php echo ($listing['transition_type'] === 'Upgrading') ? 'selected' : ''; ?>>Upgrading</option>
                            <option value="General" <?php echo ($listing['transition_type'] === 'General') ? 'selected' : ''; ?>>General Declutter</option>
                        </select>
                    </div>
                </div>

                <div style="margin-bottom: 16px;">
                    <label for="description">Description *</label>
                    <textarea id="description" name="description" rows="4" required style="width:100%; padding: 8px; margin-top: 4px;"><?php echo htmlspecialchars($listing['description']); ?></textarea>
                </div>

                <div style="display: flex; gap: 12px;">
                    <button type="submit" class="btn-primary">Save Changes</button>
                    <a href="dashboard.php" class="btn-primary" style="background: #666; text-decoration: none;">Cancel</a>
                </div>
            </form>
        </section>
    </main>
    <?php require_once 'includes/footer.php'; ?>