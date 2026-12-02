<?php
session_start();
require_once '../includes/db.php';

// Strict Admin RBAC Guard
if (!isset($_SESSION['user_id']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: ../login.php');
    exit;
}

// Handle Approve / Reject Listing Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['listing_id'], $_POST['action'])) {
    $listing_id = filter_var($_POST['listing_id'], FILTER_VALIDATE_INT);
    $new_status = ($_POST['action'] === 'approve') ? 'approved' : 'rejected';

    if ($listing_id) {
        $stmt = $pdo->prepare("UPDATE listings SET status = ? WHERE id = ?");
        $stmt->execute([$new_status, $listing_id]);
        $_SESSION['admin_flash'] = "Listing #{$listing_id} marked as " . strtoupper($new_status) . ".";
        header('Location: dashboard.php');
        exit;
    }
}

// 1. Summary Metrics
$totalUsers        = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn();
$pendingCount      = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'pending'")->fetchColumn();
$activeListings    = $pdo->query("SELECT COUNT(*) FROM listings WHERE status = 'approved'")->fetchColumn();
$totalTransactions = $pdo->query("SELECT COUNT(*) FROM transactions")->fetchColumn();

// 2. Pending Listings Queue (Moderation)
$pendingListings = $pdo->query("
    SELECT l.*, u.full_name AS seller_name, u.email AS seller_email, c.name AS category_name
    FROM listings l
    JOIN users u ON l.user_id = u.id
    JOIN categories c ON l.category_id = c.id
    WHERE l.status = 'pending'
    ORDER BY l.created_at ASC
")->fetchAll();

// 3. All Platform Listings (Who is Selling What)
$allListings = $pdo->query("
    SELECT l.id, l.title, l.price, l.status, l.pickup_location, l.created_at,
           u.full_name AS seller_name, u.email AS seller_email, c.name AS category_name
    FROM listings l
    JOIN users u ON l.user_id = u.id
    JOIN categories c ON l.category_id = c.id
    ORDER BY l.created_at DESC
")->fetchAll();

// 4. All Platform Transactions (Who is Buying What from Whom)
$allTransactions = $pdo->query("
    SELECT t.id, t.status, t.created_at,
           l.title AS item_title, l.price,
           buyer.full_name AS buyer_name, buyer.email AS buyer_email,
           seller.full_name AS seller_name, seller.email AS seller_email
    FROM transactions t
    JOIN listings l ON t.listing_id = l.id
    JOIN users buyer ON t.buyer_id = buyer.id
    JOIN users seller ON l.user_id = seller.id
    ORDER BY t.created_at DESC
")->fetchAll();

// 5. Registered Users Directory
$allUsers = $pdo->query("SELECT id, full_name, email, role, created_at FROM users ORDER BY created_at DESC")->fetchAll();

$current_admin_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Governance Portal - ReHome</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=2">
</head>
<body>

    <header>
        <div class="logo">
            <a href="dashboard.php" style="text-decoration: none; color: var(--color-charcoal);">
                <h1>ReHome Admin Portal</h1>
            </a>
        </div>
        <nav>
            <ul>
                <li>
                    <a href="dashboard.php" class="<?php echo ($current_admin_page === 'dashboard.php') ? 'active-nav' : ''; ?>">
                        🛡️ Governance Dashboard
                    </a>
                </li>
                <li><a href="../index.php">Home</a></li>
                <li><a href="../browse.php">Marketplace</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <h2>Platform Governance & Oversight</h2>
        <p style="color: #555; margin-top: 4px;">Logged in as Administrator: <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong> (Buying & selling privileges restricted for neutrality).</p>

        <?php if (isset($_SESSION['admin_flash'])): ?>
            <div style="background: var(--color-sage); color: white; padding: 12px; border-radius: 6px; margin-top: 16px;">
                <?php echo htmlspecialchars($_SESSION['admin_flash']); unset($_SESSION['admin_flash']); ?>
            </div>
        <?php endif; ?>

        <!-- KPI Overview Cards -->
        <div class="grid-layout" style="margin-top: 24px;">
            <div class="card">
                <span style="font-size: 13px; color: #666;">Registered Members</span>
                <h3 style="font-size: 28px; margin-top: 6px;"><?php echo $totalUsers; ?></h3>
            </div>
            <div class="card">
                <span style="font-size: 13px; color: #666;">Pending Approvals</span>
                <h3 style="font-size: 28px; margin-top: 6px; color: var(--color-terracotta);"><?php echo $pendingCount; ?></h3>
            </div>
            <div class="card">
                <span style="font-size: 13px; color: #666;">Approved Marketplace Items</span>
                <h3 style="font-size: 28px; margin-top: 6px; color: var(--color-sage);"><?php echo $activeListings; ?></h3>
            </div>
            <div class="card">
                <span style="font-size: 13px; color: #666;">Total Order Requests</span>
                <h3 style="font-size: 28px; margin-top: 6px;"><?php echo $totalTransactions; ?></h3>
            </div>
        </div>

        <!-- Section 1: Pending Listing Moderation Queue -->
        <section style="margin-top: 40px;">
            <h3>1. Pending Listings Awaiting Approval (<?php echo count($pendingListings); ?>)</h3>
            <?php if (empty($pendingListings)): ?>
                <p style="margin-top: 12px; color: #666;">All submitted listings have been reviewed.</p>
            <?php else: ?>
                <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; margin-top: 12px; background: white; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--color-beige); text-align: left;">
                            <th>Item</th>
                            <th>Seller</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Pickup Area</th>
                            <th>Moderation</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingListings as $item): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($item['title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['seller_name']); ?><br><small><?php echo htmlspecialchars($item['seller_email']); ?></small></td>
                                <td><?php echo htmlspecialchars($item['category_name']); ?></td>
                                <td>KSh <?php echo number_format($item['price']); ?></td>
                                <td><?php echo htmlspecialchars($item['pickup_location'] ?? 'N/A'); ?></td>
                                <td>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="listing_id" value="<?php echo $item['id']; ?>">
                                        <button type="submit" name="action" value="approve" class="btn-primary" style="background: var(--color-sage); padding: 6px 12px; font-size: 13px;">Approve</button>
                                        <button type="submit" name="action" value="reject" class="btn-primary" style="padding: 6px 12px; font-size: 13px;">Reject</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <!-- Section 2: Platform Transaction Ledger (Who is Buying What from Whom) -->
        <section style="margin-top: 40px;">
            <h3>2. Platform Order & Buyer-Seller Activity (<?php echo count($allTransactions); ?>)</h3>
            <?php if (empty($allTransactions)): ?>
                <p style="margin-top: 12px; color: #666;">No purchase requests recorded yet.</p>
            <?php else: ?>
                <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; margin-top: 12px; background: white; border-collapse: collapse;">
                    <thead>
                        <tr style="background: var(--color-beige); text-align: left;">
                            <th>Order #</th>
                            <th>Item Purchased</th>
                            <th>Buyer</th>
                            <th>Seller</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($allTransactions as $tx): ?>
                            <tr>
                                <td>#<?php echo $tx['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($tx['item_title']); ?></strong></td>
                                <td><?php echo htmlspecialchars($tx['buyer_name']); ?><br><small><?php echo htmlspecialchars($tx['buyer_email']); ?></small></td>
                                <td><?php echo htmlspecialchars($tx['seller_name']); ?><br><small><?php echo htmlspecialchars($tx['seller_email']); ?></small></td>
                                <td>KSh <?php echo number_format($tx['price']); ?></td>
                                <td><span class="badge-sage"><?php echo htmlspecialchars($tx['status']); ?></span></td>
                                <td><?php echo date('M d, Y', strtotime($tx['created_at'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>

        <!-- Section 3: Master Seller Listings Directory (Who is Selling What) -->
        <section style="margin-top: 40px;">
            <h3>3. All Platform Listings (Who is Selling What)</h3>
            <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; margin-top: 12px; background: white; border-collapse: collapse;">
                <thead>
                    <tr style="background: var(--color-beige); text-align: left;">
                        <th>Item Title</th>
                        <th>Seller</th>
                        <th>Category</th>
                        <th>Price</th>
                        <th>Status</th>
                        <th>Date Listed</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allListings as $l): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($l['title']); ?></strong></td>
                            <td><?php echo htmlspecialchars($l['seller_name']); ?> (<?php echo htmlspecialchars($l['seller_email']); ?>)</td>
                            <td><?php echo htmlspecialchars($l['category_name']); ?></td>
                            <td>KSh <?php echo number_format($l['price']); ?></td>
                            <td><span class="badge-sage"><?php echo htmlspecialchars($l['status']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($l['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>

        <!-- Section 4: Registered Accounts Directory -->
        <section style="margin-top: 40px;">
            <h3>4. Registered User Accounts (<?php echo count($allUsers); ?>)</h3>
            <table border="1" cellpadding="10" cellspacing="0" style="width: 100%; margin-top: 12px; background: white; border-collapse: collapse;">
                <thead>
                    <tr style="background: var(--color-beige); text-align: left;">
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($allUsers as $u): ?>
                        <tr>
                            <td>#<?php echo $u['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($u['full_name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($u['email']); ?></td>
                            <td><span class="badge-sage" style="background: <?php echo ($u['role'] === 'admin') ? 'var(--color-terracotta)' : 'var(--color-charcoal)'; ?>;"><?php echo htmlspecialchars($u['role']); ?></span></td>
                            <td><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </section>
    </main>

    <footer>
        <p>&copy; <?php echo date('Y'); ?> ReHome Transition Marketplace — Administrative Governance.</p>
    </footer>
</body>
</html>