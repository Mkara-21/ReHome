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

// Handle Delete Action (FR7)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_listing_id'])) {
    $del_id = filter_var($_POST['delete_listing_id'], FILTER_VALIDATE_INT);

    if ($del_id) {
        // Ensure the listing belongs to this user and is NOT already sold
        $delStmt = $pdo->prepare("DELETE FROM listings WHERE id = ? AND user_id = ? AND status != 'sold'");
        $delStmt->execute([$del_id, $user_id]);

        if ($delStmt->rowCount() > 0) {
            $_SESSION['flash_message'] = "Listing deleted successfully.";
        } else {
            $_SESSION['flash_message'] = "Unable to delete listing (sold items cannot be removed).";
        }
        header('Location: dashboard.php');
        exit;
    }
}

// Fetch User's Listings
$stmt = $pdo->prepare("SELECT l.*, c.name AS category_name 
                       FROM listings l 
                       JOIN categories c ON l.category_id = c.id 
                       WHERE l.user_id = ? 
                       ORDER BY l.created_at DESC");
$stmt->execute([$user_id]);
$myListings = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard - ReHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <?php require_once 'includes/header.php'; ?>
    <main>
        <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 16px;">
            <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
            <a href="create-listing.php" class="btn-primary" style="text-decoration: none;">+ Create New Listing</a>
        </div>

        <?php if (isset($_SESSION['flash_message'])): ?>
            <div style="background: var(--color-sage); color: white; padding: 12px; border-radius: 6px; margin-top: 16px;">
                <?php echo htmlspecialchars($_SESSION['flash_message']); unset($_SESSION['flash_message']); ?>
            </div>
        <?php endif; ?>

        <section style="margin-top: 32px;">
            <h3>My Listed Items (<?php echo count($myListings); ?>)</h3>
            <?php if (empty($myListings)): ?>
                <p style="margin-top: 12px;">You haven't listed any items yet.</p>
            <?php else: ?>
                <table border="1" cellpadding="12" cellspacing="0" style="width: 100%; margin-top: 16px; background: white; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--color-beige); text-align: left;">
                            <th>Title</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Condition</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($myListings as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                <td>KSh <?php echo number_format($item['price']); ?></td>
                                <td><?php echo htmlspecialchars($item['item_condition']); ?></td>
                                <td><span class="badge-sage"><?php echo htmlspecialchars($item['status']); ?></span></td>
                                <td>
                                    <?php if ($item['status'] !== 'sold'): ?>
                                        <a href="edit-listing.php?id=<?php echo $item['id']; ?>" class="btn-primary" style="background: var(--color-charcoal); padding: 6px 12px; text-decoration: none; font-size: 13px;">Edit</a>
                                        
                                        <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this listing?');">
                                            <input type="hidden" name="delete_listing_id" value="<?php echo $item['id']; ?>">
                                            <button type="submit" class="btn-primary" style="padding: 6px 12px; font-size: 13px;">Delete</button>
                                        </form>
                                    <?php else: ?>
                                        <span style="color: #777; font-size: 13px;">Sold (Locked)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
    </main>
    <?php require_once 'includes/footer.php'; ?>