<?php
require_once 'Client.php';
session_start();

if (!isset($_SESSION['allowed_edit_sn'])) {
    die("<h3>Access Denied</h3>
         <p>You must search for a client first.</p>
         <a href='index.php'>&larr; Back to Search</a>");
}

$sn = (int)$_SESSION['allowed_edit_sn'];
$clientObj = new Client();
$conn = $clientObj->conn;
$client = $clientObj->getClientBySN($sn);

if (!$client) {
    unset($_SESSION['allowed_edit_sn']);
    die("Client not found.");
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['SN']);
    $success = true;
    $message = "Update successful!";
    
    // Handle PAN Image upload
    if (isset($_FILES['PanImage']) && $_FILES['PanImage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/PanUploads/pan_images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES['PanImage']['name']));
        $targetFile = $uploadDir . $fileName;

        $check = getimagesize($_FILES['PanImage']['tmp_name']);
        if ($check !== false) {
            if ($_FILES['PanImage']['size'] <= 512000) { // 500KB
                if (move_uploaded_file($_FILES['PanImage']['tmp_name'], $targetFile)) {
                    $panImagePath = 'PanUploads/pan_images/' . $fileName;
                    
                    // Fetch current image path from DB
                    $stmt = $conn->prepare("SELECT PanImage FROM updateclient WHERE SN=?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt->bind_result($existingPanImage);
                    $stmt->fetch();
                    $stmt->close();
                    
                    // Delete old image if exists
                    if (!empty($existingPanImage) && file_exists(__DIR__ . '/' . $existingPanImage)) {
                        unlink(__DIR__ . '/' . $existingPanImage);
                    }
                    
                    // Update DB with new path
                    $stmt = $conn->prepare("UPDATE updateclient SET PanImage=? WHERE SN=?");
                    $stmt->bind_param("si", $panImagePath, $id);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $success = false;
                    $message = "Error moving PAN image file";
                }
            } else {
                $success = false;
                $message = "PAN image size exceeds 500KB";
            }
        } else {
            $success = false;
            $message = "Invalid PAN image file";
        }
    }

    // Handle NID Image upload (ClientImage)
    if (isset($_FILES['ClientImage']) && $_FILES['ClientImage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/client_images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES['ClientImage']['name']));
        $targetFile = $uploadDir . $fileName;

        $check = getimagesize($_FILES['ClientImage']['tmp_name']);
        if ($check !== false) {
            if ($_FILES['ClientImage']['size'] <= 1048576) { // 1MB
                if (move_uploaded_file($_FILES['ClientImage']['tmp_name'], $targetFile)) {
                    $clientImagePath = 'uploads/client_images/' . $fileName;
                    
                    // Fetch current image path from DB
                    $stmt = $conn->prepare("SELECT ClientImage FROM updateclient WHERE SN=?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt->bind_result($existingClientImage);
                    $stmt->fetch();
                    $stmt->close();
                    
                    // Delete old image if exists
                    if (!empty($existingClientImage) && file_exists(__DIR__ . '/' . $existingClientImage)) {
                        unlink(__DIR__ . '/' . $existingClientImage);
                    }
                    
                    // Update DB with new path
                    $stmt = $conn->prepare("UPDATE updateclient SET ClientImage=? WHERE SN=?");
                    $stmt->bind_param("si", $clientImagePath, $id);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $success = false;
                    $message = "Error moving NID image file";
                }
            } else {
                $success = false;
                $message = "NID image size exceeds 1MB";
            }
        } else {
            $success = false;
            $message = "Invalid NID image file";
        }
    }

    // Handle Bank Image upload
    if (isset($_FILES['BankImage']) && $_FILES['BankImage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/BankUploads/bank_images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true);
        }

        $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES['BankImage']['name']));
        $targetFile = $uploadDir . $fileName;

        $check = getimagesize($_FILES['BankImage']['tmp_name']);
        if ($check !== false) {
            if ($_FILES['BankImage']['size'] <= 1048576) { // 1MB
                if (move_uploaded_file($_FILES['BankImage']['tmp_name'], $targetFile)) {
                    $bankImagePath = 'BankUploads/bank_images/' . $fileName;
                    
                    // Fetch current image path from DB
                    $stmt = $conn->prepare("SELECT BankImage FROM updateclient WHERE SN=?");
                    $stmt->bind_param("i", $id);
                    $stmt->execute();
                    $stmt->bind_result($existingBankImage);
                    $stmt->fetch();
                    $stmt->close();
                    
                    // Delete old image if exists
                    if (!empty($existingBankImage) && file_exists(__DIR__ . '/' . $existingBankImage)) {
                        unlink(__DIR__ . '/' . $existingBankImage);
                    }
                    
                    // Update DB with new path
                    $stmt = $conn->prepare("UPDATE updateclient SET BankImage=? WHERE SN=?");
                    $stmt->bind_param("si", $bankImagePath, $id);
                    $stmt->execute();
                    $stmt->close();
                } else {
                    $success = false;
                    $message = "Error moving Bank image file";
                }
            } else {
                $success = false;
                $message = "Bank image size exceeds 1MB";
            }
        } else {
            $success = false;
            $message = "Invalid Bank image file";
        }
    }

    // Update text fields for selected sections
    if (isset($_POST['selected_sections'])) {
        $selectedSections = json_decode($_POST['selected_sections']);
        
        $updates = [];
        $params = [];
        $types = "";
        
        if (in_array('pan', $selectedSections) && isset($_POST['Pan'])) {
            $updates[] = "Pan = ?";
            $params[] = $_POST['Pan'];
            $types .= "s";
        }
        
        if (in_array('nid', $selectedSections) && isset($_POST['nid'])) {
            $updates[] = "nid = ?";
            $params[] = $_POST['nid'];
            $types .= "s";
        }
        
        if (in_array('bank', $selectedSections)) {
            if (isset($_POST['BankName'])) {
                $updates[] = "BankName = ?";
                $params[] = $_POST['BankName'];
                $types .= "s";
            }
            if (isset($_POST['BankBranch'])) {
                $updates[] = "BankBranch = ?";
                $params[] = $_POST['BankBranch'];
                $types .= "s";
            }
            if (isset($_POST['BankAccNo'])) {
                $updates[] = "BankAccNo = ?";
                $params[] = $_POST['BankAccNo'];
                $types .= "s";
            }
            if (isset($_POST['BankAccType'])) {
                $updates[] = "BankAccType = ?";
                $params[] = $_POST['BankAccType'];
                $types .= "s";
            }
            if (isset($_POST['BankAccName'])) {
                $updates[] = "BankAccName = ?";
                $params[] = $_POST['BankAccName'];
                $types .= "s";
            }
        }
        
        if (!empty($updates)) {
            $params[] = $id;
            $types .= "i";
            
            $sql = "UPDATE updateclient SET " . implode(", ", $updates) . " WHERE SN = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            $stmt->execute();
            $stmt->close();
        }
    }

    // Store result in session for modal display
    $_SESSION['update_result'] = [
        'success' => $success,
        'message' => $message
    ];
    
    // Redirect to self to show modal and then to index.php
    header("Location: ".$_SERVER['PHP_SELF']."?sn=".$id);
    exit;
}

// Check if we need to show success modal
$showModal = false;
$modalMessage = "";
$modalSuccess = false;

if (isset($_SESSION['update_result'])) {
    $showModal = true;
    $modalSuccess = $_SESSION['update_result']['success'];
    $modalMessage = $_SESSION['update_result']['message'];
    unset($_SESSION['update_result']);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Update Client KYC</title>
    <link rel="icon" href="/logo.ico" type="x-icon">
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f8f9fa;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: white;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
            padding: 30px;
        }
        h1, h2 {
            color: #2c3e50;
            margin: 0 0 20px;
            text-align: center;
        }
        .client-info {
            background: #f1f8ff;
            padding: 16px;
            border-radius: 8px;
            margin-bottom: 25px;
            text-align: center;
        }
        .section-selector {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            justify-content: center;
            margin-bottom: 30px;
        }
        .section-btn {
            padding: 14px 24px;
            font-size: 16px;
            font-weight: 600;
            border: 2px solid #3498db;
            background: white;
            color: #3498db;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            min-width: 120px;
            text-align: center;
        }
        .section-btn.selected {
            background: #3498db;
            color: white;
        }
        .section-btn:hover:not(.selected) {
            background: #eaf5ff;
        }
        .form-section {
            display: none;
            padding: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 20px;
            background: #fafafa;
        }
        .form-section.active {
            display: block;
            animation: fadeIn 0.4s;
        }
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .form-group {
            flex: 1;
            min-width: 220px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #2c3e50;
            font-size: 14px;
        }
        input[type="text"], input[type="email"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ccc;
            border-radius: 6px;
            font-size: 14px;
            background: white;
        }
        input[readonly] {
            background: #f5f5f5;
            color: #666;
        }
        .file-upload {
            margin-top: 8px;
            font-size: 13px;
            color: #555;
        }
        .file-upload input {
            margin-top: 6px;
        }
        .error {
            color: #e74c3c;
            font-size: 13px;
            margin-top: 4px;
            display: none;
        }
        .checkbox-group {
            margin: 25px 0;
            padding: 15px;
            background: #fff8e1;
            border-radius: 8px;
        }
        .checkbox-group label {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-weight: normal;
            color: #d35400;
            cursor: pointer;
        }
        .form-actions {
            text-align: center;
            margin-top: 20px;
        }
        button#submitBtn {
            background: #27ae60;
            color: white;
            border: none;
            padding: 14px 32px;
            font-size: 17px;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            max-width: 300px;
        }
        button#submitBtn:disabled {
            background: #bdc3c7;
            cursor: not-allowed;
            opacity: 0.7;
        }

        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal.active {
            display: flex;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 10px;
            text-align: center;
            max-width: 400px;
            width: 90%;
        }
        .modal.success .modal-content {
            border-top: 4px solid #27ae60;
        }
        .modal.error .modal-content {
            border-top: 4px solid #e74c3c;
        }
        .modal h3 {
            margin: 0 0 15px;
            color: #2c3e50;
        }
        .modal p {
            margin: 0 0 20px;
            color: #555;
        }
        .modal button {
            background: #3498db;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .form-row { flex-direction: column; }
            .section-btn { flex: 1; min-width: auto; }
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>NIST19</h1>
        <h2>Update Client KYC</h2>

        <div class="client-info">
            <p><strong>Client Name:</strong> <?= htmlspecialchars($client['ClientName']) ?></p>
            <p><strong>Client Code:</strong> <?= htmlspecialchars($client['ClientCode']) ?></p>
        </div>

        <!-- Step 1: Section Selector -->
        <div class="section-selector">
            <div class="section-btn" data-section="pan">PAN</div>
            <div class="section-btn" data-section="nid">NID</div>
            <div class="section-btn" data-section="bank">Bank</div>
            <div class="section-btn" id="selectAll">Select All</div>
        </div>

        <!-- Form -->
        <form id="kycForm" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="SN" value="<?= $client['SN'] ?>">
            <input type="hidden" name="selected_sections" id="selectedSections" value="">

            <!-- PAN Section -->
            <div class="form-section" id="pan-section">
                <h3>PAN Details</h3>
                <div class="form-group">
                    <label>PAN Number</label>
                    <input type="text" name="Pan" value="<?= htmlspecialchars($client['Pan'] ?? '') ?>">
                </div>
                <div class="form-group file-upload">
                    <label>Upload PAN Image (Max 500KB)</label>
                    <input type="file" name="PanImage" accept="image/*">
                    <div class="error" id="pan-error">File must be ≤ 500KB and an image.</div>
                </div>
            </div>

            <!-- NID Section -->
            <div class="form-section" id="nid-section">
                <h3>NID Details</h3>
                <div class="form-group">
                    <label>NID Number</label>
                    <input type="text" name="nid" value="<?= htmlspecialchars($client['nid'] ?? '') ?>">
                </div>
                <div class="form-group file-upload">
                    <label>Upload NID Image (Max 1MB)</label>
                    <input type="file" name="ClientImage" accept="image/*">
                    <div class="error" id="nid-error">File must be ≤ 1MB and an image.</div>
                </div>
            </div>

            <!-- Bank Section -->
            <div class="form-section" id="bank-section">
                <h3>Bank Details</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Bank Name</label>
                        <input type="text" name="BankName" value="<?= htmlspecialchars($client['BankName'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Bank Branch</label>
                        <input type="text" name="BankBranch" value="<?= htmlspecialchars($client['BankBranch'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Bank Account No</label>
                        <input type="text" name="BankAccNo" value="<?= htmlspecialchars($client['BankAccNo'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Bank Account Type</label>
                        <input type="text" name="BankAccType" value="<?= htmlspecialchars($client['BankAccType'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Bank Account Name</label>
                    <input type="text" name="BankAccName" value="<?= htmlspecialchars($client['BankAccName'] ?? '') ?>">
                </div>
                <div class="form-group file-upload">
                    <label>Upload Bank Image (Max 1MB)</label>
                    <input type="file" name="BankImage" accept="image/*">
                    <div class="error" id="bank-error">File must be ≤ 1MB and an image.</div>
                </div>
            </div>

            <!-- Verification Checkbox -->
            <div class="checkbox-group">
                <label>
                    <input type="checkbox" id="verifyCheckbox" required>
                    I confirm that the information provided is accurate and I am the genuine client.
                </label>
            </div>

            <!-- Submit Button -->
            <div class="form-actions">
                <button type="submit" id="submitBtn" disabled>Submit KYC Update</button>
            </div>
        </form>
    </div>

    <!-- Success/Error Modal -->
    <div id="resultModal" class="modal <?= $showModal ? ($modalSuccess ? 'success' : 'error') . ' active' : '' ?>">
        <div class="modal-content">
            <h3><?= $showModal ? ($modalSuccess ? 'Success!' : 'Error!') : '' ?></h3>
            <p><?= $showModal ? $modalMessage : '' ?></p>
            <button onclick="redirectToIndex()">OK</button>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const sectionButtons = document.querySelectorAll('.section-btn[data-section]');
            const selectAllBtn = document.getElementById('selectAll');
            const formSections = {
                pan: document.getElementById('pan-section'),
                nid: document.getElementById('nid-section'),
                bank: document.getElementById('bank-section')
            };
            const submitBtn = document.getElementById('submitBtn');
            const verifyCheckbox = document.getElementById('verifyCheckbox');
            const selectedSectionsInput = document.getElementById('selectedSections');
            let selectedSections = new Set();

            // Toggle section selection
            sectionButtons.forEach(btn => {
                btn.addEventListener('click', function () {
                    const section = this.getAttribute('data-section');
                    this.classList.toggle('selected');
                    
                    if (this.classList.contains('selected')) {
                        selectedSections.add(section);
                    } else {
                        selectedSections.delete(section);
                    }
                    updateFormVisibility();
                });
            });

            // Select All
            selectAllBtn.addEventListener('click', function () {
                const allSelected = selectedSections.size === 3;
                sectionButtons.forEach(btn => {
                    const section = btn.getAttribute('data-section');
                    if (allSelected) {
                        btn.classList.remove('selected');
                        selectedSections.delete(section);
                    } else {
                        btn.classList.add('selected');
                        selectedSections.add(section);
                    }
                });
                updateFormVisibility();
            });

            function updateFormVisibility() {
                // Hide all sections
                Object.values(formSections).forEach(sec => sec.classList.remove('active'));

                // Show selected sections (in fixed order: pan → nid → bank)
                ['pan', 'nid', 'bank'].forEach(sec => {
                    if (selectedSections.has(sec)) {
                        formSections[sec].classList.add('active');
                    }
                });

                // Update hidden input with selected sections
                selectedSectionsInput.value = JSON.stringify(Array.from(selectedSections));

                // Enable submit only if at least one section selected AND checkbox ticked
                checkSubmitEligibility();
            }

            // File validation
            function validateFile(input, maxSizeKB, errorId) {
                const file = input.files[0];
                const errorEl = document.getElementById(errorId);
                if (file) {
                    const img = new Image();
                    img.src = window.URL.createObjectURL(file);
                    img.onload = function () {
                        if (file.size > maxSizeKB * 1024) {
                            errorEl.style.display = 'block';
                            input.setCustomValidity('File too large');
                        } else {
                            errorEl.style.display = 'none';
                            input.setCustomValidity('');
                        }
                        checkSubmitEligibility();
                    };
                    img.onerror = function () {
                        errorEl.textContent = 'Invalid image file.';
                        errorEl.style.display = 'block';
                        input.setCustomValidity('Invalid image');
                        checkSubmitEligibility();
                    };
                } else {
                    errorEl.style.display = 'none';
                    input.setCustomValidity('');
                    checkSubmitEligibility();
                }
            }

            // Attach file validators
            document.querySelector('input[name="PanImage"]').addEventListener('change', function () {
                validateFile(this, 500, 'pan-error');
            });
            document.querySelector('input[name="ClientImage"]').addEventListener('change', function () {
                validateFile(this, 1024, 'nid-error');
            });
            document.querySelector('input[name="BankImage"]').addEventListener('change', function () {
                validateFile(this, 1024, 'bank-error');
            });

            // Checkbox listener
            verifyCheckbox.addEventListener('change', checkSubmitEligibility);

            function checkSubmitEligibility() {
                const hasSelection = selectedSections.size > 0;
                const isVerified = verifyCheckbox.checked;
                const form = document.getElementById('kycForm');
                const isFormValid = form.checkValidity(); // checks required fields + custom validity

                submitBtn.disabled = !(hasSelection && isVerified && isFormValid);
            }

            // Redirect function for modal
            window.redirectToIndex = function() {
                window.location.href = 'index.php';
            };

            // Auto-redirect after 3 seconds if modal is shown
            <?php if ($showModal): ?>
            setTimeout(function() {
                window.location.href = 'index.php';
            }, 3000);
            <?php endif; ?>

            // Initial state
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>