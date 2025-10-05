<?php
// ADD SESSION START AND CHECK AT THE TOP
session_start();

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit();
}

// GET CURRENT USER ID FROM SESSION
$current_user_id = $_SESSION['user_id'];

// --- DATABASE CONNECTION ---
$db_host = 'localhost';
$db_user = 'root'; // Your database username
$db_pass = '';     // Your database password
$db_name = 'core2_test'; 

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_error) {
    die("Database Connection failed: " . $conn->connect_error);
}

// --- INITIALIZE VARIABLES ---
$error = '';
$success = false;

// --- HANDLE FORM SUBMISSION (POST REQUEST) ---
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Sanitize and retrieve form data
    $shop_name = trim($_POST['shop_name']);
    $payment_methods = trim($_POST['payment_methods']);
    $contact_info = trim($_POST['contact_info']);
    $policies = trim($_POST['policies']);

    // Server-side validation
    if (empty($shop_name)) {
        $error = "Shop name is required.";
    }

    if (empty($error)) {
        
        // --- UPLOAD HELPER FUNCTION ---
        // This version just uploads a file and returns its new path.
        function handle_upload($file_key) {
            if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] === UPLOAD_ERR_OK) {
                $upload_dir = 'uploads/';
                
                // Create directory if it doesn't exist
                if (!file_exists($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }
                
                $file_tmp = $_FILES[$file_key]['tmp_name'];
                $file_name = $_FILES[$file_key]['name'];
                
                $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                $new_filename = $file_key . '_' . time() . '_' . rand(1000, 9999) . '.' . $file_ext;
                $destination = $upload_dir . $new_filename;

                if (move_uploaded_file($file_tmp, $destination)) {
                    return $destination; // Return the new path if upload is successful
                }
            }
            return null; // Return null if no file was uploaded or an error occurred
        }

        // Handle logo and banner uploads
        $new_logo_path = handle_upload('logo');
        $new_banner_path = handle_upload('banner');

        // --- CHECK IF USER ALREADY HAS SHOP SETTINGS ---
        $check_stmt = $conn->prepare("SELECT id FROM shop_settings WHERE id = ?");
        $check_stmt->bind_param("i", $current_user_id);
        $check_stmt->execute();
        $check_result = $check_stmt->get_result();
        
        if ($check_result->num_rows > 0) {
            // UPDATE EXISTING RECORD
            // Build dynamic UPDATE query based on what was uploaded
            if ($new_logo_path && $new_banner_path) {
                $update_stmt = $conn->prepare(
                    "UPDATE shop_settings SET shop_name = ?, payment_methods = ?, contact_info = ?, policies = ?, logo = ?, banner = ? WHERE id = ?"
                );
                $update_stmt->bind_param("ssssssi", $shop_name, $payment_methods, $contact_info, $policies, $new_logo_path, $new_banner_path, $current_user_id);
            } elseif ($new_logo_path) {
                $update_stmt = $conn->prepare(
                    "UPDATE shop_settings SET shop_name = ?, payment_methods = ?, contact_info = ?, policies = ?, logo = ? WHERE id = ?"
                );
                $update_stmt->bind_param("sssssi", $shop_name, $payment_methods, $contact_info, $policies, $new_logo_path, $current_user_id);
            } elseif ($new_banner_path) {
                $update_stmt = $conn->prepare(
                    "UPDATE shop_settings SET shop_name = ?, payment_methods = ?, contact_info = ?, policies = ?, banner = ? WHERE id = ?"
                );
                $update_stmt->bind_param("sssssi", $shop_name, $payment_methods, $contact_info, $policies, $new_banner_path, $current_user_id);
            } else {
                $update_stmt = $conn->prepare(
                    "UPDATE shop_settings SET shop_name = ?, payment_methods = ?, contact_info = ?, policies = ? WHERE id = ?"
                );
                $update_stmt->bind_param("ssssi", $shop_name, $payment_methods, $contact_info, $policies, $current_user_id);
            }
            
            if ($update_stmt->execute()) {
                $success = true;
                $error = "Shop settings updated successfully!";
            } else {
                $error = "Database error: " . $update_stmt->error;
            }
            $update_stmt->close();
        } else {
            // INSERT NEW RECORD WITH USER ID
            $stmt = $conn->prepare(
                "INSERT INTO shop_settings (id, shop_name, payment_methods, contact_info, policies, logo, banner) 
                 VALUES (?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("issssss", $current_user_id, $shop_name, $payment_methods, $contact_info, $policies, $new_logo_path, $new_banner_path);

            if ($stmt->execute()) {
                $success = true;
            } else {
                $error = "Database error: " . $stmt->error;
            }
            $stmt->close();
        }
        
        $check_stmt->close();
    }
}

// Close the connection
$conn->close();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add/Update Shop Settings</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body { background-color: #f3f4f6; }
        .main-content { padding: 2rem; }
        .form-container { max-width: 800px; margin: 0 auto; background: #fff; border-radius: 12px; box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1); padding: 2rem; }
        .form-group { margin-bottom: 1.5rem; }
        .form-group label { display: block; margin-bottom: 0.5rem; font-weight: 600; color: #374151; }
        .form-group input, .form-group textarea { width: 100%; padding: 0.75rem; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 1rem; transition: border-color 0.2s; }
        .form-group input:focus, .form-group textarea:focus { outline: none; border-color: #3b82f6; }
        .file-upload-container { border: 2px dashed #d1d5db; border-radius: 8px; padding: 2rem; text-align: center; cursor: pointer; transition: border-color 0.2s; position: relative; }
        .file-upload-container:hover { border-color: #3b82f6; }
        .file-upload-container input[type="file"] { position: absolute; top: 0; left: 0; width: 100%; height: 100%; opacity: 0; cursor: pointer; }
        .image-preview { max-width: 200px; max-height: 150px; margin-top: 1rem; border-radius: 8px; box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1); object-fit: cover; display: none; }
        .image-preview.show { display: block; }
        .btn { padding: 0.75rem 1.5rem; border-radius: 8px; font-weight: 600; text-decoration: none; border: none; cursor: pointer; transition: all 0.2s; }
        .btn-primary { background-color: #3b82f6; color: white; }
        .btn-primary:hover { background-color: #2563eb; }
        .btn-secondary { background-color: #6b7280; color: white; }
        .btn-secondary:hover { background-color: #4b5563; }
        .message { padding: 1rem; border-radius: 8px; margin-bottom: 1.5rem; max-width: 800px; margin-left: auto; margin-right: auto; }
        .success-message { background-color: #d1fae5; color: #065f46; border: 1px solid #a7f3d0; }
        .error-message { background-color: #fee2e2; color: #991b1b; border: 1px solid #fecaca; }
        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .full-width { grid-column: 1 / -1; }
        .logout-btn { background-color: #dc3545; color: white; margin-left: 10px; }
        .logout-btn:hover { background-color: #c82333; }
        @media (max-width: 768px) {
            .main-content { padding: 1rem; }
            .form-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons/font/bootstrap-icons.css" rel="stylesheet">
    <?php include 'includes/sidebar.php';?>

    <div class="main-content">
        
        <div class="header" style="max-width: 800px; margin: 0 auto 1.5rem auto; display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h1>Shop Settings</h1>
                <p>Add or update your shop information</p>
            </div>
            <a href="logout.php" class="btn btn-secondary logout-btn">Logout</a>
        </div>

        <?php if ($success): ?>
            <div class="message success-message">Shop settings saved successfully!</div>
        <?php elseif (!empty($error)): ?>
            <div class="message error-message"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <div class="form-container">
            <form method="POST" enctype="multipart/form-data" id="shopForm">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="shop_name">Shop Name *</label>
                        <input type="text" id="shop_name" name="shop_name" value="" required>
                    </div>

                    <div class="form-group">
                        <label for="payment_methods">Payment Methods</label>
                        <textarea id="payment_methods" name="payment_methods" rows="1" placeholder="e.g. Credit Card, PayPal, GCash"></textarea>
                    </div>

                    <div class="form-group">
                        <label>Shop Logo</label>
                        <div class="file-upload-container">
                            <span style="font-size: 2rem;">📷</span>
                            <div><strong>Click to upload logo</strong><br>PNG, JPG, GIF, WebP</div>
                            <input type="file" name="logo" accept="image/*" onchange="previewImage(event, 'logoPreview')">
                        </div>
                        <img id="logoPreview" class="image-preview" alt="New Logo Preview">
                    </div>

                    <div class="form-group">
                        <label>Shop Banner</label>
                        <div class="file-upload-container">
                            <span style="font-size: 2rem;">🖼️</span>
                            <div><strong>Click to upload banner</strong><br>PNG, JPG, GIF, WebP</div>
                            <input type="file" name="banner" accept="image/*" onchange="previewImage(event, 'bannerPreview')">
                        </div>
                        <img id="bannerPreview" class="image-preview" alt="New Banner Preview">
                    </div>

                    <div class="form-group full-width">
                        <label for="contact_info">Contact Information</label>
                        <textarea id="contact_info" name="contact_info" rows="3" placeholder="Enter your address, phone number, email, etc."></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="policies">Shop Policies</label>
                        <textarea id="policies" name="policies" rows="4" placeholder="Enter your return policy, shipping info, etc."></textarea>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; justify-content: flex-end; margin-top: 2rem;">
                    <button type="submit" class="btn btn-primary" id="submitBtn">Save Settings</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function previewImage(event, previewId) {
            const file = event.target.files[0];
            const preview = document.getElementById(previewId);
            if (!file) { return; }
            
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.src = e.target.result;
                preview.classList.add('show');
            }
            reader.readAsDataURL(file);
        }

        document.getElementById('shopForm').addEventListener('submit', function(e) {
            const shopName = document.getElementById('shop_name').value.trim();
            if (!shopName) {
                alert('Shop name is required.');
                e.preventDefault();
                return;
            }
            const submitBtn = document.getElementById('submitBtn');
            submitBtn.disabled = true;
            submitBtn.innerHTML = 'Saving...';
        });

        // Auto-hide messages after 5 seconds
        setTimeout(() => {
            const messages = document.querySelectorAll('.message');
            messages.forEach(message => {
                message.style.transition = 'opacity 0.5s';
                message.style.opacity = '0';
                setTimeout(() => { message.style.display = 'none'; }, 500);
            });
        }, 5000);
    </script>
</body>
</html>