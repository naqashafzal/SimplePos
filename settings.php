<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = "System Settings";
require_once 'includes/header.php';

// Role Check
if ($_SESSION['role'] !== 'admin') {
    echo "<div class='content'><div class='alert error'>Access Denied: Admins only.</div></div>";
    require_once 'includes/footer.php';
    exit;
}

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    $currency = $_POST['currency_symbol'];
    updateSetting('currency_symbol', $currency);
    
    updateSetting('store_name', $_POST['store_name']);
    updateSetting('store_address', $_POST['store_address']);
    updateSetting('store_contact', $_POST['store_contact']);

    // Handle Logo Upload
    if (isset($_FILES['store_logo']) && $_FILES['store_logo']['error'] == 0) {
        $uploadDir = 'assets/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $fileName = time() . '_' . basename($_FILES['store_logo']['name']);
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['store_logo']['tmp_name'], $targetPath)) {
            updateSetting('store_logo', $targetPath);
        }
    }

    echo "<div class='alert success'>Settings updated successfully!</div>";
}

$currentCurrency = getSetting('currency_symbol') ?: '$';
?>

<div class="tabs-nav">
    <button class="tab-btn active" onclick="openTab(event, 'general')"><i class="fas fa-cog"></i> General</button>
    <button class="tab-btn" onclick="openTab(event, 'outlets')"><i class="fas fa-store"></i> Outlets</button>
    <button class="tab-btn" onclick="openTab(event, 'users')"><i class="fas fa-users"></i> Users</button>
    <button class="tab-btn" onclick="openTab(event, 'data')"><i class="fas fa-database"></i> Data</button>
</div>

<!-- General Tab -->
<div id="general" class="tab-content active">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-coins"></i> Currency Settings
        </div>
        <form method="POST" action="" enctype="multipart/form-data">
            <div class="form-group">
                <label>Currency Symbol</label>
                <input type="text" name="currency_symbol" class="form-control" value="<?= htmlspecialchars($currentCurrency) ?>" required placeholder="e.g. $, €, £, PKR">
            </div>
            
            <hr>
            <h4>Store Information</h4>
            <div class="form-group">
                <label>Store Name</label>
                <input type="text" name="store_name" class="form-control" value="<?= htmlspecialchars(getSetting('store_name') ?? 'POS System') ?>">
            </div>
            <div class="form-group">
                <label>Store Address</label>
                <textarea name="store_address" class="form-control"><?= htmlspecialchars(getSetting('store_address') ?? '') ?></textarea>
            </div>
            <div class="form-group">
                <label>Store Contact</label>
                <input type="text" name="store_contact" class="form-control" value="<?= htmlspecialchars(getSetting('store_contact') ?? '') ?>">
            </div>
            <div class="form-group">
                <label>Store Logo</label>
                <?php if (getSetting('store_logo')): ?>
                    <div style="margin-bottom: 10px;">
                        <img src="<?= htmlspecialchars(getSetting('store_logo')) ?>" alt="Store Logo" style="max-height: 50px;">
                    </div>
                <?php endif; ?>
                <input type="file" name="store_logo" class="form-control" accept="image/*">
            </div>

            <button type="submit" name="update_settings" class="btn btn-primary">
                <i class="fas fa-save"></i> Save Settings
            </button>
        </form>
    </div>
</div>

<!-- Outlets Tab -->
<div id="outlets" class="tab-content">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-store"></i> Outlet Management
        </div>
        <form id="addOutletForm" style="margin-bottom: 20px;">
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <input type="text" name="name" class="form-control" placeholder="Outlet Name" required style="flex: 1; min-width: 150px;">
                <input type="text" name="address" class="form-control" placeholder="Address" required style="flex: 1; min-width: 150px;">
                <input type="text" name="phone" class="form-control" placeholder="Phone" required style="flex: 1; min-width: 120px;">
                <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> Add</button>
            </div>
        </form>
        <div style="overflow-x: auto;">
            <table id="outletsTable">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Address</th>
                        <th>Phone</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Outlets loaded via JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Users Tab -->
<div id="users" class="tab-content">
    <div class="card">
        <div class="card-header">
            <i class="fas fa-users"></i> User Management
        </div>
        <form id="addUserForm" style="margin-bottom: 20px;">
            <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                <input type="text" name="username" class="form-control" placeholder="Username" required style="flex: 1; min-width: 120px;">
                <input type="password" name="password" class="form-control" placeholder="Password" required style="flex: 1; min-width: 120px;">
                <select name="role" class="form-control" style="flex: 1; min-width: 100px;">
                    <option value="cashier">Cashier</option>
                    <option value="admin">Admin</option>
                </select>
                <select name="outlet_id" id="outletSelect" class="form-control" style="flex: 1; min-width: 150px;">
                    <option value="">Select Outlet</option>
                    <!-- Populated via JS -->
                </select>
                <button type="submit" class="btn btn-success"><i class="fas fa-plus"></i> Add</button>
            </div>
        </form>
        <div style="overflow-x: auto;">
            <table id="usersTable">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Outlet</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <!-- Users loaded via JS -->
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Data Tab -->
<div id="data" class="tab-content">
    <div class="dashboard-grid">
        <!-- Backup Card -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-download"></i> Backup Data
            </div>
            <p style="color: #666; margin-bottom: 20px;">
                Download a complete backup of your database.
            </p>
            <a href="api/backup.php" class="btn btn-primary" style="text-decoration: none; display: inline-block;">
                <i class="fas fa-file-download"></i> Download Backup (.sql)
            </a>
        </div>

        <!-- Restore Card -->
        <div class="card">
            <div class="card-header">
                <i class="fas fa-upload"></i> Restore Data
            </div>
            <p style="color: #666; margin-bottom: 20px;">
                Restore your system from a previous backup file.
                <strong style="color: #e74c3c;">Warning: Overwrites data!</strong>
            </p>
            <form action="api/restore.php" method="POST" enctype="multipart/form-data">
                <div class="form-group">
                    <input type="file" name="backup_file" class="form-control" accept=".sql" required>
                </div>
                <button type="submit" class="btn btn-danger" onclick="return confirm('WARNING: This will delete all current data and replace it with the backup. Are you sure?')">
                    <i class="fas fa-history"></i> Restore Database
                </button>
            </form>
        </div>

        <!-- Reset Database Card -->
        <div class="card" style="border: 1px solid #ef4444;">
            <div class="card-header" style="color: #ef4444;">
                <i class="fas fa-exclamation-triangle"></i> Reset Database
            </div>
            <p style="color: #666; margin-bottom: 20px;">
                Permanently delete all data and reset the system to factory settings.
                <br><strong style="color: #ef4444;">This action cannot be undone!</strong>
            </p>
            <button onclick="resetDatabase()" class="btn btn-danger">
                <i class="fas fa-trash-alt"></i> Reset Database
            </button>
        </div>
    </div>
</div>

<script>
    function resetDatabase() {
        if (confirm("WARNING: This will delete ALL data (sales, products, users, etc.) and reset the system to factory settings.\n\nAre you sure you want to proceed?")) {
            if (confirm("Double Check: This action is IRREVERSIBLE.\n\nClick OK to wipe everything and reset.")) {
                fetch('api/reset_database.php', {
                    method: 'POST'
                })
                .then(res => res.json())
                .then(data => {
                    if (data.success) {
                        alert("Database reset successfully! You will be redirected to login.");
                        window.location.href = 'login.php';
                    } else {
                        alert("Error: " + data.message);
                    }
                })
                .catch(err => alert("Error processing request"));
            }
        }
    }

document.addEventListener('DOMContentLoaded', () => {
    loadOutlets();
    loadUsers();

    // Add Outlet
    document.getElementById('addOutletForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        formData.append('action', 'add');
        
        fetch('api/manage_outlets.php?action=add', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                e.target.reset();
                loadOutlets();
            } else {
                alert('Error: ' + data.message);
            }
        });
    });

    // Add User
    document.getElementById('addUserForm').addEventListener('submit', (e) => {
        e.preventDefault();
        const formData = new FormData(e.target);
        formData.append('action', 'add');
        
        fetch('api/manage_users.php?action=add', {
            method: 'POST',
            body: formData
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                e.target.reset();
                loadUsers();
            } else {
                alert('Error: ' + data.message);
            }
        });
    });
});

function loadOutlets() {
    fetch('api/manage_outlets.php?action=list')
        .then(res => res.json())
        .then(data => {
            // Populate Table
            const tbody = document.querySelector('#outletsTable tbody');
            tbody.innerHTML = '';
            
            // Populate Dropdown
            const select = document.getElementById('outletSelect');
            select.innerHTML = '<option value="">Select Outlet</option>';

            data.forEach(outlet => {
                // Table Row
                tbody.innerHTML += `
                    <tr>
                        <td>${outlet.name}</td>
                        <td>${outlet.address}</td>
                        <td>${outlet.phone}</td>
                        <td>
                            <button class="btn btn-danger" onclick="deleteOutlet(${outlet.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;

                // Dropdown Option
                select.innerHTML += `<option value="${outlet.id}">${outlet.name}</option>`;
            });
        });
}

function loadUsers() {
    fetch('api/manage_users.php?action=list')
        .then(res => res.json())
        .then(data => {
            const tbody = document.querySelector('#usersTable tbody');
            tbody.innerHTML = '';
            data.forEach(user => {
                tbody.innerHTML += `
                    <tr>
                        <td>${user.username}</td>
                        <td><span style="background: ${user.role === 'admin' ? '#e0e7ff' : '#d1fae5'}; color: ${user.role === 'admin' ? '#4338ca' : '#065f46'}; padding: 4px 8px; border-radius: 12px; font-size: 0.8rem; font-weight: 600;">${user.role}</span></td>
                        <td>${user.outlet_name || '-'}</td>
                        <td>
                            <button class="btn btn-danger" onclick="deleteUser(${user.id})">
                                <i class="fas fa-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
        });
}

function deleteOutlet(id) {
    if (!confirm('Are you sure?')) return;
    const formData = new FormData();
    formData.append('id', id);
    fetch('api/manage_outlets.php?action=delete', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) loadOutlets();
        else alert('Error: ' + data.message);
    });
}

function deleteUser(id) {
    if (!confirm('Are you sure?')) return;
    const formData = new FormData();
    formData.append('id', id);
    fetch('api/manage_users.php?action=delete', { method: 'POST', body: formData })
    .then(res => res.json())
    .then(data => {
        if (data.success) loadUsers();
        else alert('Error: ' + data.message);
    });
}

function openTab(evt, tabName) {
    // Hide all tab content
    const tabContents = document.getElementsByClassName("tab-content");
    for (let i = 0; i < tabContents.length; i++) {
        tabContents[i].style.display = "none";
        tabContents[i].classList.remove("active");
    }

    // Remove active class from all buttons
    const tabBtns = document.getElementsByClassName("tab-btn");
    for (let i = 0; i < tabBtns.length; i++) {
        tabBtns[i].className = tabBtns[i].className.replace(" active", "");
    }

    // Show current tab and add active class
    document.getElementById(tabName).style.display = "block";
    evt.currentTarget.className += " active";
}
</script>

<?php require_once 'includes/footer.php'; ?>
