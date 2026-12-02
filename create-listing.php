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

// Fetch categories directly from MySQL so IDs match the foreign key
$categories = $pdo->query("SELECT * FROM categories ORDER BY name ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Listing - ReHome</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <?php require_once 'includes/header.php'; ?>

    <main>
        <h2>Create New Item Listing</h2>
        <p style="color: #555; margin-top: 4px;">List an individual item or part of your moving/graduation clearance.</p>
        
        <div style="display: flex; flex-wrap: wrap; gap: 32px; margin-top: 24px; align-items: start;">
            
            <!-- Left Side: Semantic Form -->
            <section class="card" style="flex: 1; min-width: 300px;">
               <form id="listingForm" action="process-listing.php" method="POST" enctype="multipart/form-data">
                    
                    <div style="margin-bottom: 16px;">
                        <label for="title">Item Title *</label>
                        <input type="text" id="title" name="title" placeholder="e.g. Wooden Study Desk" style="width:100%; padding: 8px; margin-top: 4px;">
                        <span id="title-error" class="error-text"></span>
                    </div>

                    <div style="display: flex; gap: 16px; margin-bottom: 16px;">
                        <div style="flex: 1;">
                            <label for="price">Price (KSh) *</label>
                            <input type="number" id="price" name="price" placeholder="5500" style="width:100%; padding: 8px; margin-top: 4px;">
                            <span id="price-error" class="error-text"></span>
                        </div>

                        <div style="flex: 1;">
                            <label for="category">Category *</label>
                            <select id="category" name="category_id" style="width:100%; padding: 8px; margin-top: 4px;">
                                <option value="">-- Select Category --</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>">
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span id="category-error" class="error-text"></span>
                        </div>
                    </div>

                    <div style="display: flex; gap: 16px; margin-bottom: 16px;">
                        <div style="flex: 1;">
                            <label for="condition">Condition *</label>
                            <select id="condition" name="condition" style="width:100%; padding: 8px; margin-top: 4px;">
                                <option value="New">New</option>
                                <option value="Good" selected>Good</option>
                                <option value="Fair">Fair</option>
                            </select>
                        </div>

                        <div style="flex: 1;">
                            <label for="transition_type">Transition Reason</label>
                            <select id="transition_type" name="transition_type" style="width:100%; padding: 8px; margin-top: 4px;">
                                <option value="Moving House">Moving House</option>
                                <option value="Graduation">Graduation Clearance</option>
                                <option value="Upgrading">Upgrading</option>
                                <option value="General">General Declutter</option>
                            </select>
                        </div>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label for="description">Description *</label>
                        <textarea id="description" name="description" rows="4" placeholder="Describe dimensions, age, condition details..." style="width:100%; padding: 8px; margin-top: 4px;"></textarea>
                        <span id="description-error" class="error-text"></span>
                    </div>

                    <div style="display: flex; gap: 16px; margin-bottom: 16px;">
                        <div style="flex: 1;">
                            <label for="pickup_location">Pickup Area / Estate (Private until accepted) *</label>
                            <input type="text" id="pickup_location" name="pickup_location" placeholder="e.g. Roysambu, near TRM" required style="width:100%; padding: 8px; margin-top: 4px;">
                        </div>

                        <div style="flex: 1;">
                            <label for="seller_contact">WhatsApp / Phone Number (Private until accepted) *</label>
                            <input type="text" id="seller_contact" name="seller_contact" placeholder="e.g. 0712 345 678" required style="width:100%; padding: 8px; margin-top: 4px;">
                        </div>
                    </div>

                    <div style="margin-bottom: 20px;">
                        <label for="image">Item Photo (JPG, PNG, WEBP)</label>
                        <input type="file" id="image" name="image" accept="image/*" style="width:100%; margin-top: 4px;">
                    </div>

                    <button type="submit" class="btn-primary" style="width: 100%;">Submit Listing for Review</button>
                </form>
            </section>

            <!-- Right Side: JS Live Listing Preview -->
            <aside style="width: 320px;">
                <h3>Live Listing Preview</h3>
                <p style="font-size: 13px; color: #666; margin-bottom: 12px;">Updates automatically as you type</p>
                
                <article class="card">
                    <div id="preview-image-box" style="height: 180px; background: var(--color-beige); border: 1px dashed #CCC; border-radius: 4px; display: flex; align-items: center; justify-content: center; overflow: hidden; color: #777;">
                        Photo Preview
                    </div>
                    <div style="margin-top: 12px; display: flex; gap: 6px;">
                        <span id="preview-condition" class="badge-sage">Good</span>
                        <span id="preview-transition" class="badge-sage" style="background: var(--color-charcoal);">Moving House</span>
                    </div>
                    <h4 id="preview-title" style="margin-top: 10px; font-size: 18px;">Item Name Placeholder</h4>
                    <p id="preview-price" style="font-weight: bold; color: var(--color-terracotta); font-size: 18px; margin-top: 4px;">KSh 0</p>
                    <p style="font-size: 12px; color: #666; margin-top: 8px;">Status: Pending Admin Approval</p>
                </article>
            </aside>

        </div>

        <!-- Meaningful Interaction #2: Dynamic Moving Sale Collection Calculator -->
        <section class="card" style="margin-top: 40px;">
            <span class="badge-sage">Moving / Clearance Bundle CalculationTool</span>
            <h3 style="margin-top: 8px;">Plan a Multi-Item Moving Sale Collection</h3>
            <p style="color: #555; font-size: 14px; margin-top: 4px;">Add multiple items you want to clear out as the system automatically calculates for you the total cost of the bundle.</p>

            <div style="display: flex; flex-wrap: wrap; gap: 32px; margin-top: 20px; align-items: start;">
                <!-- Bundle Item Inputs -->
                <div style="flex: 1; min-width: 280px;">
                    <div style="margin-bottom: 12px;">
                        <label for="bundle-item-name">Item Name</label>
                        <input type="text" id="bundle-item-name" placeholder="e.g. Microwave, Coffee Table" style="width: 100%; padding: 8px; margin-top: 4px;">
                    </div>
                    <div style="display: flex; gap: 12px; margin-bottom: 16px;">
                        <div style="flex: 1;">
                            <label for="bundle-item-price">Price (KSh)</label>
                            <input type="number" id="bundle-item-price" placeholder="4500" style="width: 100%; padding: 8px; margin-top: 4px;">
                        </div>
                        <div style="flex: 1;">
                            <label for="bundle-item-category">Category</label>
                            <select id="bundle-item-category" style="width: 100%; padding: 8px; margin-top: 4px;">
                                <option value="Furniture">Furniture</option>
                                <option value="Electronics">Electronics</option>
                                <option value="Kitchenware">Kitchenware</option>
                                <option value="Appliances">Appliances</option>
                            </select>
                        </div>
                    </div>
                    <button type="button" id="add-to-bundle-btn" class="btn-primary" style="background: var(--color-charcoal);">+ Add to Moving Collection</button>
                </div>

                <!-- Dynamic Live Summary Output -->
                <div style="width: 300px; background: var(--color-beige); padding: 20px; border-radius: 8px; border: 1px solid #DDD;">
                    <h4>Your Collection Summary</h4>
                    <p style="font-size: 18px; margin-top: 12px;"><strong id="summary-count">0 items</strong></p>
                    <p style="font-size: 20px; font-weight: bold; color: var(--color-terracotta); margin-top: 4px;">
                        Total Value: <span id="summary-total">KSh 0</span>
                    </p>
                    <ul id="bundle-items-list" style="list-style:none; padding:0; margin-top:12px;"></ul>
                    <button type="button" id="apply-bundle-btn" class="btn-primary" style="margin-top:12px; width:100%; font-size:13px;">
                        Use Bundle in Listing Above ↑
                    </button>
                </div>
            </div>
        </section>
    </main>

    <?php require_once 'includes/footer.php'; ?>