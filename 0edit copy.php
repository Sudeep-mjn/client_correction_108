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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['SN']);
    $imagePath = null;

    // Fetch current image path from DB
    $stmt = $conn->prepare("SELECT ClientImage FROM updateclient WHERE SN=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($existingImage);
    $stmt->fetch();
    $stmt->close();

    // Handle file upload
    if (isset($_FILES['ClientImage']) && $_FILES['ClientImage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/client_images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true); // 0777 for local dev; change to 0755 in production
        }

        $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES['ClientImage']['name']));
        $targetFile = $uploadDir . $fileName;

        // Validate image file
        $check = getimagesize($_FILES['ClientImage']['tmp_name']);
        if ($check !== false) {
            if ($_FILES['ClientImage']['size'] <= 1048576) { // <= 1MB
                if (move_uploaded_file($_FILES['ClientImage']['tmp_name'], $targetFile)) {
                    // Store relative path in DB
                    $imagePath = 'uploads/client_images/' . $fileName;

                    // Delete old image if it exists
                    if (!empty($existingImage) && file_exists(__DIR__ . '/' . $existingImage)) {
                        unlink(__DIR__ . '/' . $existingImage);
                    }
                } else {
                    echo "<script>alert('Error moving uploaded file');</script>";
                    $imagePath = $existingImage;
                }
            } else {
                echo "<script>alert('File size exceeds 1MB');</script>";
                $imagePath = $existingImage;
            }
        } else {
            echo "<script>alert('Invalid image file');</script>";
            $imagePath = $existingImage;
        }
    } else {
        // No new file uploaded — keep existing path
        $imagePath = $existingImage;
    }

    // Update DB with image path
    $stmt = $conn->prepare("UPDATE updateclient SET ClientImage=? WHERE SN=?");
    $stmt->bind_param("si", $imagePath, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: admin.php");
    exit;
}
?>

<!-- BankImage php -->
<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['BankImage'])) {
    $file = $_FILES['BankImage'];
    $maxSize = 1 * 1024 * 1024; // 1MB in bytes

    if ($file['size'] > $maxSize) {
        echo "Error: File size must be less than 1MB.";
    } else {
        // Proceed with file upload
        $uploadDir = 'BankUploads/';
        $uploadFile = $uploadDir . basename($file['name']);

        if (move_uploaded_file($file['tmp_name'], $uploadFile)) {
            echo "File uploaded successfully.";
        } else {
            echo "Error: There was a problem uploading the file.";
        }
    }
}
?>
<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = intval($_POST['SN']);
    $imagePath = null;

    // Fetch current image path from DB
    $stmt = $conn->prepare("SELECT BankImage FROM updateclient WHERE SN=?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $stmt->bind_result($existingImage);
    $stmt->fetch();
    $stmt->close();

    // Handle file upload
    if (isset($_FILES['BankImage']) && $_FILES['BankImage']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/BankUploads/bank_images/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0777, true); // 0777 for local dev; change to 0755 in production
        }

        $fileName = time() . '_' . preg_replace("/[^a-zA-Z0-9\._-]/", "_", basename($_FILES['BankImage']['name']));
        $targetFile = $uploadDir . $fileName;

        // Validate image file
        $check = getimagesize($_FILES['BankImage']['tmp_name']);
        if ($check !== false) {
            if ($_FILES['BankImage']['size'] <= 1048576) { // <= 1MB
                if (move_uploaded_file($_FILES['BankImage']['tmp_name'], $targetFile)) {
                    // Store relative path in DB
                    $imagePath = 'BankUploads/bank_images/' . $fileName;

                    // Delete old image if it exists
                    if (!empty($existingImage) && file_exists(__DIR__ . '/' . $existingImage)) {
                        unlink(__DIR__ . '/' . $existingImage);
                    }
                } else {
                    echo "<script>alert('Error moving uploaded file');</script>";
                    $imagePath = $existingImage;
                }
            } else {
                echo "<script>alert('File size exceeds 1MB');</script>";
                $imagePath = $existingImage;
            }
        } else {
            echo "<script>alert('Invalid image file');</script>";
            $imagePath = $existingImage;
        }
    } else {
        // No new file uploaded — keep existing path
        $imagePath = $existingImage;
    }

    // Update DB with image path
    $stmt = $conn->prepare("UPDATE updateclient SET BankImage=? WHERE SN=?");
    $stmt->bind_param("si", $imagePath, $id);
    $stmt->execute();
    $stmt->close();

    header("Location: admin.php");
    exit;
}
?>
<?php
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['BankImage'])) {
    $file = $_FILES['BankImage'];
    $maxSize = 1 * 1024 * 1024; // 1MB in bytes

    if ($file['size'] > $maxSize) {
        echo "Error: File size must be less than 1MB.";
    } else {
        // Proceed with file upload
        $uploadDir = 'BankUploads/';
        $uploadFile = $uploadDir . basename($file['name']);

        if (move_uploaded_file($file['tmp_name'], $uploadFile)) {
            echo "File uploaded successfully.";
        } else {
            echo "Error: There was a problem uploading the file.";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
    <title>Edit Client Information</title>
    <link rel="icon" href="/logo.ico" type="x-icon">
    
    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: #f4f6f9;
            margin: 0;
            padding: 20px;
        }
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 30px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        h1 {
            text-align: center;
            color: #2c3e50;
            margin-bottom: 30px;
            font-size: 24px;
        }
        .form-row {
            display: flex;
            gap: 20px;
            margin-bottom: 16px;
            flex-wrap: wrap;
        }
        .form-group {
            flex: 1;
            min-width: 250px;
        }
        label {
            display: block;
            margin-bottom: 6px;
            font-weight: 600;
            color: #34495e;
            font-size: 14px;
        }
        input[type="text"],
        input[type="email"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #bdc3c7;
            border-radius: 6px;
            font-size: 14px;
            transition: all 0.3s;
            background-color: #fdfdfd;
            outline: none;
        }
        input:focus {
            border-color: #3498db;
            box-shadow: 0 0 0 3px rgba(52,152,219,0.2);
        }
        /* Green highlight when changed */
        input.changed {
            background-color: #d5f5e3 !important;
            border-color: #27ae60 !important;
        }
        /* Read-only fields */
        input[readonly] {
            background-color: #f8f9fa;
            color: #6c757d;
            cursor: not-allowed;
        }
        .form-actions {
            text-align: right;
            margin-top: 20px;
        }
        button {
            background-color: #27ae60;
            color: white;
            border: none;
            padding: 12px 20px;
            font-size: 16px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
        }
        button:hover:not(:disabled) {
            background-color: #219a52;
        }
        button:disabled {
            background-color: #95a5a6;
            opacity: 0.6;
            cursor: not-allowed;
        }
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            .form-row {
                flex-direction: column;
                gap: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        
        <h1  >NIST19</h1>
        <h1>Edit Client Information</h1>

        <form action="save.php" method="POST" id="editForm" enctype="multipart/form-data">
            <!-- Hidden SN (still needed for save.php) -->
            <input type="hidden" name="SN" value="<?= $client['SN'] ?>">

            <!-- Read-only fields -->
            <div class="form-row">
                <div class="form-group">
                    <label>Client Name</label>
                    <input type="text" name="ClientName" value="<?= htmlspecialchars($client['ClientName']) ?>" readonly class="change-detect">
                </div>
                <div class="form-group">
                    <label>Client Code</label>
                    <input type="text" name="ClientCode" value="<?= htmlspecialchars($client['ClientCode']) ?>" readonly class="change-detect">
                </div>
            </div>

            <!-- <div class="form-row">
                <div class="form-group">
                    <label>Client Type</label>
                    <input type="text" name="ClientType" value="<?= htmlspecialchars($client['ClientType']) ?>" readonly class="change-detect">
                </div>
                <div class="form-group">
                    <label>Created On</label>
                    <input type="text" name="CreatedOn" value="<?= htmlspecialchars($client['CreatedOn']) ?>" readonly class="change-detect">
                </div>
            </div> -->

            <!-- Editable fields -->
            <div class="form-group">
                <!-- <label>DOB/DOI</label>
                <input type="text" name="DOB/DOI" value="<?= htmlspecialchars($client['DOB/DOI']) ?>" class="change-detect">
            </div>

            <div class="form-group">
                <label>Permanent Address</label>
                <input type="text" name="PermanentAddress" value="<?= htmlspecialchars($client['PermanentAddress']) ?>" class="change-detect">
            </div> -->

            <div class="form-group">
                <label>Current Address</label>
                <input type="text" name="TemproaryAddress" value="<?= htmlspecialchars($client['TemproaryAddress']) ?>" class="change-detect">
            </div>

            <!-- <div class="form-row">
                <div class="form-group">
                    <label>Landline</label>
                    <input type="text" name="Landline" value="<?= htmlspecialchars($client['Landline']) ?>" class="change-detect">
                </div>
                <div class="form-group">
                    <label>Mobile No</label>
                    <input type="text" name="MobileNo" value="<?= htmlspecialchars($client['MobileNo']) ?>" class="change-detect">
                </div>
            </div> -->

            <div class="form-row">
                <!-- <div class="form-group">
                    <label>Citizenship</label>
                    <input type="text" name="Citizenship" value="<?= htmlspecialchars($client['Citizenship']) ?>" class="change-detect">
                </div> -->
                <div class="form-group">
                    <label>NID</label>
                    <input type="text" name="nid" value="<?= htmlspecialchars($client['nid']) ?>" class="change-detect">
                </div>
                <div class="form-group">
                    <label>PAN</label>
                    <input type="text" name="Pan" value="<?= htmlspecialchars($client['Pan']) ?>" class="change-detect">
                </div>
            </div>

            <!-- <div class="form-row">
                <div class="form-group">
                    <label>Issue Date</label>
                    <input type="text" name="IssueDate" value="<?= htmlspecialchars($client['IssueDate']) ?>" class="change-detect">
                </div>
                <div class="form-group">
                    <label>Place of Issue</label>
                    <input type="text" name="PlaceOfIssue" value="<?= htmlspecialchars($client['PlaceOfIssue']) ?>" class="change-detect">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Client Risk Category</label>
                    <input type="text" name="ClientRiskCategory" value="<?= htmlspecialchars($client['ClientRiskCategory']) ?>" class="change-detect">
                </div>
                <div class="form-group">
                    <label>Branch Code</label>
                    <input type="text" name="BranchCode" value="<?= htmlspecialchars($client['BranchCode']) ?>" class="change-detect">
                </div>
            </div> -->

            <!-- <div class="form-group">
                <label>Email</label>
                <input type="email" name="Email" value="<?= htmlspecialchars($client['Email']) ?>" class="change-detect">
            </div> -->

            <div class="form-row">
                <!-- <div class="form-group">
                    <label>BOID</label>
                    <input type="text" name="BOID" value="<?= htmlspecialchars($client['BOID']) ?>" class="change-detect">
                </div> -->
                <div class="form-group">
                    <label>Bank Name</label>
                    <input type="text" name="BankName" value="<?= htmlspecialchars($client['BankName']) ?>" class="change-detect">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label>Bank Branch</label>
                    <input type="text" name="BankBranch" value="<?= htmlspecialchars($client['BankBranch']) ?>" class="change-detect">
                </div>
                <div class="form-group">
                    <label>Bank Account No</label>
                    <input type="text" name="BankAccNo" value="<?= htmlspecialchars($client['BankAccNo']) ?>" class="change-detect">
                </div>
                <div class="form-group">
                    <label>Bank Account Type</label>
                    <input type="text" name="BankAccType" value="<?= htmlspecialchars($client['BankAccType']) ?>" class="change-detect">
                </div>
            </div>

            <div class="form-group">
                <label>Bank Account Name</label>
                <input type="text" name="BankAccName" value="<?= htmlspecialchars($client['BankAccName']) ?>" class="change-detect">
            </div>
            
           <!-- <div class="form-group">
    <label for="ClientImage">Upload Image (Max 1MB):</label>
    <input type="file" name="ClientImage" accept="image/*" id="ClientImage">
    <div id="error-message" style="color: red; display: none;">File size must be less than 1MB.</div>
</div>

<div class="form-actions">
    <button type="button" onclick="validateFileSize()">Upload</button>
</div> -->

<br>
 <div class="form-row">
<div class="form-group">
    <label for="ClientImage">Upload Nid Image (Max 1MB):</label>
    <input type="file" name="ClientImage" accept="image/*" id="ClientImage">
    <div id="error-message" style="color: red; display: none;">File size must be less than 1MB.</div>
</div>
<br>

<!-- Bank Image -->
<div class="form-group">
    <label for="BankImage">Upload Bank Image (Max 1MB):</label>
    <input type="file" name="BankImage" accept="image/*" id="BankImage">
    <div id="error-message" style="color: red; display: none;">File size must be less than 1MB.</div>
</div>
<br>

<!-- PAN Image -->
<div class="form-group">
    <label for="PanImage">Upload PAN Image (Max 500KB):</label>
    <input type="file" name="PanImage" accept="image/*" id="PanImage">
    <div id="pan-error" style="color: red; display: none;">File size must be less than 500KB.</div>
</div>
<br>
    </div>

<div class="form-actions">
    <button type="submit" id="saveBtn" disabled>Save Changes</button>
</div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const form = document.getElementById('editForm');
            const saveBtn = document.getElementById('saveBtn');
            const inputs = document.querySelectorAll('.change-detect');

            // Store original values
            const originals = {};
            inputs.forEach(input => {
                originals[input.name] = input.value;
            });

            // Track changes
            inputs.forEach(input => {
                input.addEventListener('input', function () {
                    if (this.value !== originals[this.name]) {
                        this.classList.add('changed');
                    } else {
                        this.classList.remove('changed');
                    }

                    // Check if any field changed
                    const hasChanges = Array.from(inputs).some(input => {
                        return input.value !== originals[input.name];
                    });

                    saveBtn.disabled = !hasChanges;
                });
            });

            // Disable save button initially
            saveBtn.disabled = true;
        });
    </script>

<script>
    document.getElementById('ClientImage').addEventListener('change', function(event) {
        const fileInput = event.target;
        const errorMessage = document.getElementById('error-message');
        const saveButton = document.getElementById('saveBtn');
        const maxSize = 1 * 1024 * 1024; // 1MB in bytes

        if (fileInput.files.length > 0) {
            const fileSize = fileInput.files[0].size;
            if (fileSize > maxSize) {
                errorMessage.style.display = 'block';
                saveButton.disabled = true;
            } else {
                errorMessage.style.display = 'none';
                saveButton.disabled = false;
            }
        } else {
            errorMessage.style.display = 'none';
            saveButton.disabled = true;
        }
    });


    document.getElementById('BankImage').addEventListener('change', function(event) {
        const fileInput = event.target;
        const errorMessage = document.getElementById('error-message');
        const saveButton = document.getElementById('saveBtn');
        const maxSize = 1 * 1024 * 1024; // 1MB in bytes

        if (fileInput.files.length > 0) {
            const fileSize = fileInput.files[0].size;
            if (fileSize > maxSize) {
                errorMessage.style.display = 'block';
                saveButton.disabled = true;
            } else {
                errorMessage.style.display = 'none';
                saveButton.disabled = false;
            }
        } else {
            errorMessage.style.display = 'none';
            saveButton.disabled = true;
        }
    });
</script>

<script>
    // Client Image validation
    document.getElementById('ClientImage').addEventListener('change', function(event) {
        validateFileSize(this, 'client-error');
    });

    // Bank Image validation
    document.getElementById('BankImage').addEventListener('change', function(event) {
        validateFileSize(this, 'bank-error');
    });

    // PAN Image validation
    document.getElementById('PanImage').addEventListener('change', function(event) {
        validateFileSize(this, 'pan-error');
    });

    function validateFileSize(fileInput, errorElementId) {
        const errorMessage = document.getElementById(errorElementId);
        const maxSize = 500 * 1024; // 500KB in bytes

        if (fileInput.files.length > 0) {
            const fileSize = fileInput.files[0].size;
            if (fileSize > maxSize) {
                errorMessage.style.display = 'block';
                fileInput.value = ''; // Clear the file input
            } else {
                errorMessage.style.display = 'none';
            }
        } else {
            errorMessage.style.display = 'none';
        }
    }
</script>
</body>
</html>