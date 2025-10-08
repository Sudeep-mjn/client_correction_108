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
$client = $clientObj->getClientBySN($sn);

if (!$client) {
    unset($_SESSION['allowed_edit_sn']);
    die("Client not found.");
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
        h1, h2, h3 {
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
            border: 2px solid #37517e;
            background: white;
            color: #37517e;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.2s;
            min-width: 120px;
            text-align: center;
        }
        .section-btn.selected { background: #37517e; color: white; }
        .section-btn:hover:not(.selected) { background: #eaf5ff; }
        .form-section {
            display: none;
            padding: 20px;
            border: 1px solid #e0e0e0;
            border-radius: 10px;
            margin-bottom: 20px;
            background: #fafafa;
        }
        .form-section.active { display: block; animation: fadeIn 0.4s; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }
        .form-row { display: flex; gap: 20px; margin-bottom: 16px; flex-wrap: wrap; }
        .form-group { flex: 1; min-width: 220px; }
        label { display: block; margin-bottom: 6px; font-weight: 600; color: #2c3e50; font-size: 14px; }
        input[type="text"], input[type="email"] { width: 100%; padding: 10px; border: 1px solid #ccc; border-radius: 6px; font-size: 14px; background: white; }
        input[readonly] { background: #f5f5f5; color: #666; }
        .file-upload { margin-top: 8px; font-size: 13px; color: #555; }
        .file-upload input { margin-top: 6px; }
        .error { color: #e74c3c; font-size: 13px; margin-top: 4px; display: none; }
        .checkbox-group { margin: 25px 0; padding: 15px; background: #fff8e1; border-radius: 8px; }
        .checkbox-group label { display: flex; align-items: flex-start; gap: 10px; font-weight: normal; color: #d35400; cursor: pointer; }
        .form-actions { text-align: center; margin-top: 20px; }
        button#submitBtn { background: #27ae60; color: white; border: none; padding: 14px 32px; font-size: 17px; font-weight: 600; border-radius: 8px; cursor: pointer; width: 100%; max-width: 300px; }
        button#submitBtn:disabled { background: #bdc3c7; cursor: not-allowed; opacity: 0.7; }

        /* Modal Styles */
        .modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; }
        .modal.active { display: flex; }
        .modal-content { background: white; padding: 30px; border-radius: 10px; text-align: center; max-width: 420px; width: 90%; }
        .modal.success .modal-content { border-top: 4px solid #27ae60; }
        .modal.error .modal-content { border-top: 4px solid #e74c3c; }
        .modal h3 { margin: 0 0 15px; color: #2c3e50; }
        .modal p { margin: 0 0 20px; color: #555; }
        .modal button { background: #3498db; color: white; border: none; padding: 10px 20px; border-radius: 6px; cursor: pointer; font-size: 14px; }

        @media (max-width: 768px) { .form-row { flex-direction: column; } .section-btn { flex: 1; min-width: auto; } }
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


          <h3 class="">Select the option you want ot update</h3>
        <!-- Section Selector -->
        <div class="section-selector">
            <div class="section-btn" data-section="pan">PAN</div>
            <div class="section-btn" data-section="nid">NID</div>
            <div class="section-btn" data-section="bank">Bank</div>
            <div class="section-btn" id="selectAll">Select All</div>
        </div>

        <!-- Form posts via AJAX to save.php so we can show modal here -->
        <form id="kycForm" enctype="multipart/form-data">
            <input type="hidden" name="SN" value="<?= $client['SN'] ?>">
            <input type="hidden" name="ClientName" value="<?= htmlspecialchars($client['ClientName']) ?>">
            <input type="hidden" name="ClientCode" value="<?= htmlspecialchars($client['ClientCode']) ?>">
            <input type="hidden" name="selected_sections" id="selectedSections" value="">

            <!-- PAN Section -->
            <div class="form-section" id="pan-section">
                <h3>PAN Details</h3>
                <div class="form-group">
                    <label>PAN Number</label>
                    <!-- <input type="text" name="Pan" value="<?= htmlspecialchars($client['Pan'] ?? '') ?>"> -->
                    <input type="text" name="Pan" value="">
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
                    <input type="text" name="nid" value="">
                </div>
                <div class="form-group file-upload">
                    <label>Upload NID Image (Max 500KB)</label>
                    <input type="file" name="ClientImage" accept="image/*">
                    <div class="error" id="nid-error">File must be ≤ 500KB and an image.</div>
                </div>
            </div>

            <!-- Bank Section -->
            <div class="form-section" id="bank-section">
                <h3>Bank Details</h3>
                <div class="form-row">
                    <div class="form-group">
                        <label>Bank Name</label>
                        <!-- <input type="text" name="BankName" value="<?= htmlspecialchars($client['BankName'] ?? '') ?>"> -->
                        <input type="text" name="BankName" value="">
                    </div>
                    <div class="form-group">
                        <label>Bank Branch</label>
                        <input type="text" name="BankBranch" value="">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label>Bank Account No</label>
                        <input type="text" name="BankAccNo" value="">
                    </div>
                    <div class="form-group">
                        <label>Bank Account Type</label>
                        <input type="text" name="BankAccType" value="">
                    </div>
                </div>
                <div class="form-group">
                    <label>Bank Account Name</label>
                    <input type="text" name="BankAccName" value="">
                </div>
                <div class="form-group file-upload">
                    <label>Upload Bank Image (Max 500KB)</label>
                    <input type="file" name="BankImage" accept="image/*">
                    <div class="error" id="bank-error">File must be ≤ 500KB and an image.</div>
                </div>
            </div>

            <div class="checkbox-group">
                <label>
                    <input type="checkbox" id="verifyCheckbox" required>
                     I certify that the details I have shared are correct and that I am acting on my own behalf.
                </label>
            </div>

            <div class="form-actions">
                <button type="submit" id="submitBtn" disabled>Submit KYC Update</button>
            </div>
        </form>
    </div>

    <!-- Modal for result -->
    <div id="resultModal" class="modal">
        <div class="modal-content">
            <h3 id="modalTitle"></h3>
            <p id="modalMessage"></p>
            <button id="modalOk">OK</button>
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
            const form = document.getElementById('kycForm');
            const resultModal = document.getElementById('resultModal');
            const modalTitle = document.getElementById('modalTitle');
            const modalMessage = document.getElementById('modalMessage');
            const modalOk = document.getElementById('modalOk');
            let selectedSections = new Set();

            function openModal(success, message) {
                resultModal.classList.remove('success', 'error');
                resultModal.classList.add(success ? 'success' : 'error', 'active');
                modalTitle.textContent = success ? 'Success!' : 'Error!';
                modalMessage.textContent = message || (success ? 'Update successful.' : 'Update failed.');

                // Set modalOk behavior: only redirect on success
                modalOk.onclick = function() {
                    closeModal();
                    if (success) {
                        window.location.href = 'index.php';
                    }
                };
            }

            function closeModal() {
                resultModal.classList.remove('active');
            }

            // Toggle section selection
            sectionButtons.forEach(btn => {
                btn.addEventListener('click', function () {
                    const section = this.getAttribute('data-section');
                    this.classList.toggle('selected');
                    if (this.classList.contains('selected')) { selectedSections.add(section); } else { selectedSections.delete(section); }
                    updateFormVisibility();
                });
            });

            // Select All
            selectAllBtn.addEventListener('click', function () {
                const allSelected = selectedSections.size === 3;
                sectionButtons.forEach(btn => {
                    const section = btn.getAttribute('data-section');
                    if (allSelected) { btn.classList.remove('selected'); selectedSections.delete(section); }
                    else { btn.classList.add('selected'); selectedSections.add(section); }
                });
                updateFormVisibility();
            });

            function updateFormVisibility() {
                Object.values(formSections).forEach(sec => sec.classList.remove('active'));
                ['pan','nid','bank'].forEach(sec => { if (selectedSections.has(sec)) { formSections[sec].classList.add('active'); } });
                selectedSectionsInput.value = JSON.stringify(Array.from(selectedSections));
                checkSubmitEligibility();
            }

            // File validation aligned to backend 500KB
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

            const panInput = document.querySelector('input[name="PanImage"]');
            const nidInput = document.querySelector('input[name="ClientImage"]');
            const bankInput = document.querySelector('input[name="BankImage"]');
            if (panInput) panInput.addEventListener('change', function(){ validateFile(this, 500, 'pan-error'); });
            if (nidInput) nidInput.addEventListener('change', function(){ validateFile(this, 500, 'nid-error'); });
            if (bankInput) bankInput.addEventListener('change', function(){ validateFile(this, 500, 'bank-error'); });

            verifyCheckbox.addEventListener('change', checkSubmitEligibility);

            function checkSubmitEligibility() {
                const hasSelection = selectedSections.size > 0;
                const isVerified = verifyCheckbox.checked;
                const isFormValid = form.checkValidity();
                submitBtn.disabled = !(hasSelection && isVerified && isFormValid);
            }

            function validateTextFields() {
                let valid = true;
                document.querySelectorAll('.form-section.active input[type="text"]').forEach(function(input) {
                    const value = input.value.trim();
                    // Only allow alphanumeric, at least 3 chars, no spaces/special chars
                    if (!/^[A-Za-z0-9]{3,}$/.test(value)) {
                        valid = false;
                        input.style.borderColor = '#e74c3c';
                    } else {
                        input.style.borderColor = '';
                    }
                });
                return valid;
            }

            // AJAX submit to save.php to capture response and show modal
            form.addEventListener('submit', function(e){
                if (!validateTextFields()) {
                    e.preventDefault();
                    openModal(false, 'Please fill all fields with at least 3 letters or numbers (no spaces or special characters).');
                    submitBtn.disabled = false;
                    return;
                }
                e.preventDefault();
                const fd = new FormData(form);
                submitBtn.disabled = true;
                fetch('save.php', { method: 'POST', body: fd })
                    .then(r => r.text())
                    .then(txt => {
                        // Try to extract message from alert('...') if present
                        let message = '';
                        const alertMatch = txt.match(/alert\(['\"]([^'\"]+)['\"]\)/i);
                        if (alertMatch) message = alertMatch[1];
                        const success = /Changes saved successfully/i.test(txt);
                        const noChanges = /No changes to save/i.test(txt);
                        const failed = /Save failed/i.test(txt) || /Invalid request/i.test(txt) || /Access denied/i.test(txt);

                        if (success) {
                            openModal(true, message || 'Changes saved successfully!');
                            setTimeout(() => { window.location.href = 'index.php'; }, 4000);
                        } else if (noChanges) {
                            openModal(false, message || 'No changes to save.');
                            setTimeout(() => { window.location.reload(); }, 4000);
                        } else if (failed) {
                            openModal(false, message || 'Save failed. Please try again.');
                        } else {
                            openModal(true, message || 'Operation completed.');
                            setTimeout(() => { window.location.href = 'index.php'; }, 4000);
                        }
                    })
                    .catch(err => {
                        openModal(false, 'Network error. Please try again.');
                        console.error(err);
                    })
                    .finally(() => {
                        // keep button disabled until redirect
                    });
            });

            // Initial state
            submitBtn.disabled = true;
        });
    </script>
</body>
</html>

<?php
// Example for PAN (repeat for other fields)
// $pan = isset($_POST['Pan']) ? trim($_POST['Pan']) : '';
// if ($pan !== '' && !preg_match('/^[A-Za-z0-9]{3,}$/', $pan)) {
//     echo('Invalid PAN: Only letters and numbers, at least 3 characters, no spaces or special characters.');
// }