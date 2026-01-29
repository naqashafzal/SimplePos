<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = "Manage Products";
require_once 'includes/header.php';

// Handle Form Submission
$message = '';
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_product'])) {
    $name = $_POST['name'];
    $sku = $_POST['sku'];
    $category_id = $_POST['category_id'];
    $supplier_id = $_POST['supplier_id'];
    $buy_price = $_POST['buy_price'];
    $sell_price = $_POST['sell_price'];
    $stock = $_POST['stock'];
    
    // Image Upload
    $imagePath = '';
    $targetDir = "assets/uploads/";
    
    // Handle File Upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $fileName = time() . '_' . basename($_FILES["image"]["name"]);
        $targetFilePath = $targetDir . $fileName;
        $fileType = pathinfo($targetFilePath, PATHINFO_EXTENSION);
        
        $allowTypes = array('jpg','png','jpeg','gif');
        if(in_array(strtolower($fileType), $allowTypes)){
            if(move_uploaded_file($_FILES["image"]["tmp_name"], $targetFilePath)){
                $imagePath = $fileName;
            }
        }
    } 
    // Handle Camera Capture (Base64)
    elseif (!empty($_POST['image_base64'])) {
        $data = $_POST['image_base64'];
        list($type, $data) = explode(';', $data);
        list(, $data)      = explode(',', $data);
        $data = base64_decode($data);
        $fileName = time() . '_cam.png';
        $targetFilePath = $targetDir . $fileName;
        if(file_put_contents($targetFilePath, $data)){
            $imagePath = $fileName;
        }
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO products (name, sku, category_id, supplier_id, buy_price, sell_price, stock_quantity, image) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $sku, $category_id, $supplier_id, $buy_price, $sell_price, $stock, $imagePath]);
        $message = '<div class="alert success">Product added successfully!</div>';
    } catch (PDOException $e) {
        $message = '<div class="alert error">Error: ' . $e->getMessage() . '</div>';
    }
}

// Handle Delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
    $stmt->execute([$id]);
    header("Location: products.php");
    exit;
}

// Handle Settings Update
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['update_settings'])) {
    $threshold = $_POST['low_stock_threshold'];
    updateSetting('low_stock_threshold', $threshold);
    $message = '<div class="alert success">Settings updated!</div>';
}

// Fetch Data
$suppliers = $pdo->query("SELECT * FROM suppliers")->fetchAll();
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
$lowStockThreshold = getSetting('low_stock_threshold') ?: 10;
?>

<div class="tabs-nav">
    <button class="tab-btn active" onclick="openTab(event, 'inventory')"><i class="fas fa-boxes"></i> Inventory</button>
    <button class="tab-btn" onclick="openTab(event, 'add_product')"><i class="fas fa-plus"></i> Add Product</button>
</div>

<!-- Add Product Tab -->
<div id="add_product" class="tab-content">
    <div class="card">
        <div class="card-header">Add New Product</div>
        <?= $message ?>
        <form method="POST" action="" enctype="multipart/form-data" id="productForm">
            <div class="single-column-form">
                <div class="form-group">
                    <label>Product Name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>SKU / Barcode</label>
                    <input type="text" name="sku" class="form-control">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <select name="category_id" class="form-control">
                        <option value="">Select Category</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Supplier</label>
                    <select name="supplier_id" class="form-control">
                        <option value="">Select Supplier</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['id'] ?>"><?= $s['name'] ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label>Buy Price (<?= $currencySymbol ?>)</label>
                    <input type="number" step="0.01" name="buy_price" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Sell Price (<?= $currencySymbol ?>)</label>
                    <input type="number" step="0.01" name="sell_price" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Initial Stock</label>
                    <input type="number" name="stock" class="form-control" value="0">
                </div>
                
                <!-- Image Upload & Camera -->
                <div class="form-group col-full">
                    <label>Product Image</label>
                    <div class="image-upload-wrapper">
                        <div class="image-input-container">
                            <input type="file" name="image" class="form-control" accept="image/*" id="fileInput">
                            <small style="color: #777;">Upload a file OR use the camera below.</small>
                        </div>
                        <button type="button" class="btn btn-primary" id="startCameraBtn" style="white-space: nowrap;">
                            <i class="fas fa-camera"></i> Use Camera
                        </button>
                    </div>

                    <!-- Camera Interface -->
                    <div id="cameraContainer" class="camera-container">
                        <video id="video" width="320" height="240" autoplay style="border-radius: 4px; max-width: 100%;"></video>
                        <canvas id="canvas" width="320" height="240" style="display: none;"></canvas>
                        <div class="camera-controls">
                            <button type="button" class="btn btn-success" id="captureBtn" style="flex: 1;">Capture</button>
                            <button type="button" class="btn btn-danger" id="closeCameraBtn" style="flex: 1;">Cancel</button>
                        </div>
                    </div>
                    
                    <!-- Preview Captured Image -->
                    <div id="capturedPreview" class="captured-preview">
                        <p>Captured Image:</p>
                        <img id="previewImg" src="" alt="Captured Preview">
                        <br>
                        <button type="button" class="btn btn-danger" style="margin-top: 5px; font-size: 0.8rem;" id="retakeBtn">Retake</button>
                    </div>

                    <input type="hidden" name="image_base64" id="imageBase64">
                </div>
            </div>
            <button type="submit" name="add_product" class="btn btn-primary" style="margin-top: 20px;">
                <i class="fas fa-plus"></i> Add Product
            </button>
        </form>
    </div>
</div>

<script>
    const startCameraBtn = document.getElementById('startCameraBtn');
    const closeCameraBtn = document.getElementById('closeCameraBtn');
    const captureBtn = document.getElementById('captureBtn');
    const retakeBtn = document.getElementById('retakeBtn');
    const cameraContainer = document.getElementById('cameraContainer');
    const video = document.getElementById('video');
    const canvas = document.getElementById('canvas');
    const capturedPreview = document.getElementById('capturedPreview');
    const previewImg = document.getElementById('previewImg');
    const imageBase64 = document.getElementById('imageBase64');
    const fileInput = document.getElementById('fileInput');
    let stream = null;

    startCameraBtn.addEventListener('click', async () => {
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: true });
            video.srcObject = stream;
            cameraContainer.style.display = 'block';
            startCameraBtn.style.display = 'none';
            fileInput.disabled = true;
        } catch (err) {
            alert("Error accessing camera: " + err);
        }
    });

    closeCameraBtn.addEventListener('click', () => {
        stopCamera();
        cameraContainer.style.display = 'none';
        startCameraBtn.style.display = 'inline-flex';
        fileInput.disabled = false;
    });

    captureBtn.addEventListener('click', () => {
        const context = canvas.getContext('2d');
        context.drawImage(video, 0, 0, 320, 240);
        const dataURL = canvas.toDataURL('image/png');
        
        // Show Preview
        previewImg.src = dataURL;
        capturedPreview.style.display = 'block';
        
        // Set Hidden Input
        imageBase64.value = dataURL;
        
        // Hide Camera
        stopCamera();
        cameraContainer.style.display = 'none';
    });

    retakeBtn.addEventListener('click', async () => {
        capturedPreview.style.display = 'none';
        imageBase64.value = '';
        
        // Restart Camera
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: true });
            video.srcObject = stream;
            cameraContainer.style.display = 'block';
        } catch (err) {
            alert("Error accessing camera: " + err);
        }
    });

    function stopCamera() {
        if (stream) {
            stream.getTracks().forEach(track => track.stop());
            stream = null;
        }
    }
</script>

<!-- Inventory Tab -->
<div id="inventory" class="tab-content active">
    <div class="card">
        <div class="card-header">
            <span>Product Inventory</span>
            <div class="view-toggles" style="display: flex; gap: 5px; background: #f1f5f9; padding: 4px; border-radius: 8px;">
                <button class="btn-icon" onclick="document.getElementById('settingsModal').style.display='block'" title="Settings">
                    <i class="fas fa-cog"></i>
                </button>
                <div style="width: 1px; background: #cbd5e1; margin: 0 5px;"></div>
                <button class="btn-icon" id="invGridBtn" onclick="setInventoryView('grid')" title="Grid View">
                    <i class="fas fa-th"></i>
                </button>
                <button class="btn-icon active" id="invListBtn" onclick="setInventoryView('list')" title="List View">
                    <i class="fas fa-list"></i>
                </button>
            </div>
        </div>

        <!-- Settings Modal -->
        <div id="settingsModal" class="modal">
            <div class="modal-content">
                <span class="close-modal" onclick="document.getElementById('settingsModal').style.display='none'">&times;</span>
                <h3 style="margin-bottom: 20px;">Page Settings</h3>
                <form method="POST">
                    <div class="form-group">
                        <label>Low Stock Threshold</label>
                        <input type="number" name="low_stock_threshold" class="form-control" value="<?= $lowStockThreshold ?>" min="1" required>
                        <small style="color: #666;">Products with stock below this number will be highlighted in red.</small>
                    </div>
                    <div class="form-group">
                        <label>Default View</label>
                        <select id="defaultViewSelect" class="form-control" onchange="saveDefaultView(this.value)">
                            <option value="list">List View</option>
                            <option value="grid">Grid View</option>
                        </select>
                    </div>
                    <button type="submit" name="update_settings" class="btn btn-primary" style="width: 100%;">Save Settings</button>
                </form>
            </div>
        </div>

        <!-- List View (Table) -->
        <div id="inventory-list-view">
            <table>
                <thead>
                    <tr>
                        <th>Image</th>
                        <th>Name</th>
                        <th>SKU / Barcode</th>
                        <th>Stock</th>
                        <th>Price</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch products once
                    $stmt = $pdo->query("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.id DESC");
                    $allProducts = $stmt->fetchAll();

                    foreach ($allProducts as $row) {
                        $img = $row['image'] ? "assets/uploads/{$row['image']}" : "https://via.placeholder.com/50";
                        $sku = htmlspecialchars($row['sku']);
                        echo "<tr>
                            <td><img src='$img' style='width: 50px; height: 50px; object-fit: cover; border-radius: 4px;'></td>
                            <td>
                                <strong>{$row['name']}</strong><br>
                                <small style='color: #777;'>{$row['category_name']}</small>
                            </td>
                            <td>
                                {$sku}<br>
                                <svg class='barcode' 
                                    jsbarcode-value='{$sku}' 
                                    jsbarcode-width='1' 
                                    jsbarcode-height='30' 
                                    jsbarcode-fontsize='12'
                                    style='max-width: 100px;'>
                                </svg>
                            </td>
                            <td>
                                <span style='padding: 4px 8px; border-radius: 4px; background: " . ($row['stock_quantity'] < $lowStockThreshold ? '#fee2e2; color: #991b1b' : '#d1fae5; color: #065f46') . "'>
                                    {$row['stock_quantity']}
                                </span>
                            </td>
                            <td>" . formatCurrency($row['sell_price']) . "</td>
                            <td>
                                <a href='products.php?delete={$row['id']}' class='btn btn-danger' style='padding: 5px 10px; font-size: 0.8rem;' onclick='return confirm(\"Are you sure?\")'>
                                    <i class='fas fa-trash'></i>
                                </a>
                            </td>
                        </tr>";
                    }
                    ?>
                </tbody>
            </table>
        </div>

        <!-- Grid View (Cards) -->
        <div id="inventory-grid-view" class="product-grid" style="display: none;">
            <?php foreach ($allProducts as $row): 
                $img = $row['image'] ? "assets/uploads/{$row['image']}" : null;
            ?>
                <div class="product-card" style="text-align: left; padding: 20px;">
                    <div class="product-image" style="height: 160px; margin-bottom: 15px;">
                        <?php if ($img): ?>
                            <img src="<?= $img ?>" alt="<?= $row['name'] ?>">
                        <?php else: ?>
                            <i class="fas fa-box" style="font-size: 2.5rem; color: #cbd5e1;"></i>
                        <?php endif; ?>
                    </div>
                    <h4 style="font-size: 1.1rem; margin-bottom: 5px;"><?= $row['name'] ?></h4>
                    <p style="color: #64748b; font-size: 0.9rem; margin-bottom: 10px;"><?= $row['category_name'] ?></p>
                    
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <span style="font-weight: 700; color: var(--primary-color); font-size: 1.2rem;">
                            <?= formatCurrency($row['sell_price']) ?>
                        </span>
                        <span style="padding: 4px 8px; border-radius: 4px; font-size: 0.8rem; font-weight: 600; background: <?= $row['stock_quantity'] < $lowStockThreshold ? '#fee2e2; color: #991b1b' : '#d1fae5; color: #065f46' ?>">
                            Stock: <?= $row['stock_quantity'] ?>
                        </span>
                    </div>

                    <div style="display: flex; gap: 10px;">
                        <a href="products.php?delete=<?= $row['id'] ?>" class="btn btn-danger" style="flex: 1; padding: 8px;" onclick="return confirm('Are you sure?')">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
    function setInventoryView(mode) {
        const listView = document.getElementById('inventory-list-view');
        const gridView = document.getElementById('inventory-grid-view');
        const listBtn = document.getElementById('invListBtn');
        const gridBtn = document.getElementById('invGridBtn');

        if (mode === 'grid') {
            listView.style.display = 'none';
            gridView.style.display = 'grid';
            listBtn.classList.remove('active');
            gridBtn.classList.add('active');
        } else {
            listView.style.display = 'block';
            gridView.style.display = 'none';
            listBtn.classList.add('active');
            gridBtn.classList.remove('active');
        }
    }

    function saveDefaultView(mode) {
        localStorage.setItem('pos_default_view', mode);
        alert('Default view saved!');
    }

    // Load Default View
    document.addEventListener('DOMContentLoaded', () => {
        const savedView = localStorage.getItem('pos_default_view');
        if (savedView) {
            setInventoryView(savedView);
            document.getElementById('defaultViewSelect').value = savedView;
        }
    });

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

<script src="https://cdn.jsdelivr.net/npm/jsbarcode@3.11.5/dist/JsBarcode.all.min.js"></script>
<script>
    JsBarcode(".barcode").init();
</script>

<?php require_once 'includes/footer.php'; ?>
