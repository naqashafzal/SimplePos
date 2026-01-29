<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = "POS Terminal";
require_once 'includes/header.php';

// Fetch Categories for Filter
$categories = $pdo->query("SELECT * FROM categories")->fetchAll();
// Currency is handled in header.php
?>

<script src="https://unpkg.com/html5-qrcode" type="text/javascript"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<div class="pos-container">
    <!-- Left Side: Product Search & Grid -->
    <div class="card" style="display: flex; flex-direction: column; height: 100%; padding: 0; overflow: hidden;">
        <div class="card-header" style="padding: 20px; background: #fff; border-bottom: 1px solid var(--border-color); margin-bottom: 0;">
            <div class="pos-search-bar">
                <div class="search-input-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" id="product-search" class="form-control" placeholder="Search products or scan barcode..." autocomplete="off">
                </div>
                <select id="category-filter" class="form-control">
                    <option value="">All Categories</option>
                    <?php foreach ($categories as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= $c['name'] ?></option>
                    <?php endforeach; ?>
                </select>
                <button class="btn btn-primary" id="startScannerBtn" title="Scan Barcode">
                    <i class="fas fa-barcode"></i>
                </button>
                <div class="view-toggles" style="display: flex; gap: 5px; background: #f1f5f9; padding: 4px; border-radius: 8px;">
                    <button class="btn-icon active" id="posGridBtn" onclick="setPosView('grid')" title="Grid View">
                        <i class="fas fa-th"></i>
                    </button>
                    <button class="btn-icon" id="posListBtn" onclick="setPosView('list')" title="List View">
                        <i class="fas fa-list"></i>
                    </button>
                </div>
            </div>
        </div>
        <div class="product-grid" id="product-list" style="padding: 20px; background: #f8fafc;">
            <!-- Products will be loaded here via JS -->
            <p style="padding: 20px; color: #777; width: 100%; text-align: center;">Start typing or select a category...</p>
        </div>
    </div>

    <!-- Right Side: Cart -->
    <div class="cart-section">
        <div class="card-header" style="padding: 20px; margin-bottom: 0;">
            <i class="fas fa-shopping-cart"></i> Current Sale
        </div>
        <div class="cart-items" id="cart-items">
            <!-- Cart items will be added here -->
            <div style="text-align: center; padding: 40px; color: #cbd5e1;">
                <i class="fas fa-basket-shopping" style="font-size: 3rem; margin-bottom: 10px;"></i>
                <p>Cart is empty</p>
            </div>
        </div>
        <div class="cart-footer">
            <div class="form-group" style="margin-bottom: 15px;">
                <label>Discount</label>
                <input type="number" id="discount-input" class="form-control" placeholder="0.00" min="0" step="0.01" oninput="updateCartUI()">
            </div>
            <div class="form-group" style="margin-bottom: 15px;">
                <label>Payment Method</label>
                <select id="payment-method" class="form-control">
                    <option value="Cash">Cash</option>
                    <option value="Credit Card">Credit Card</option>
                    <option value="Bank Transfer">Bank Transfer</option>
                    <option value="Other">Other</option>
                </select>
            </div>
            <div class="total-row">
                <span>Total</span>
                <span id="cart-total">$0.00</span>
            </div>
            <button class="btn btn-success" style="width: 100%; padding: 15px; font-size: 1.1rem;" onclick="processSale()">
                <i class="fas fa-check-circle"></i> Complete Sale
            </button>
        </div>
    </div>
</div>

<!-- Scanner Modal -->
<div id="scannerModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.8); z-index: 1000; align-items: center; justify-content: center;">
    <div style="background: #fff; padding: 20px; border-radius: 8px; width: 90%; max-width: 500px; text-align: center;">
        <h3>Scan Barcode</h3>
        <div id="reader" style="width: 100%; min-height: 300px;"></div>
        <button class="btn btn-danger" id="closeScannerBtn" style="margin-top: 15px;">Close</button>
    </div>
</div>

<!-- Receipt Modal -->
<div id="receiptModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
    <div style="background: #fff; padding: 0; border-radius: 8px; width: 350px; max-width: 90%; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <div style="padding: 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1.1rem;">Receipt</h3>
            <button onclick="document.getElementById('receiptModal').style.display='none'" style="border: none; background: none; cursor: pointer; font-size: 1.2rem; color: #64748b;">&times;</button>
        </div>
        <div id="receiptContent" style="padding: 20px; font-family: 'Courier New', monospace; font-size: 0.9rem;">
            <!-- Receipt Data -->
        </div>
        <div style="padding: 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 10px;">
            <button class="btn btn-warning" onclick="downloadPDF()" style="flex: 1;"><i class="fas fa-file-pdf"></i> PDF</button>
            <button class="btn btn-primary" onclick="printReceipt()" style="flex: 1;"><i class="fas fa-print"></i> Print</button>
            <button class="btn btn-danger" onclick="document.getElementById('receiptModal').style.display='none'" style="flex: 1;">Close</button>
        </div>
    </div>
</div>

<script>
    const API_URL = 'api/';
    
    // Scanner Logic
    const startScannerBtn = document.getElementById('startScannerBtn');
    const closeScannerBtn = document.getElementById('closeScannerBtn');
    const scannerModal = document.getElementById('scannerModal');
    let html5QrcodeScanner = null;

    startScannerBtn.addEventListener('click', () => {
        scannerModal.style.display = 'flex';
        
        if (!html5QrcodeScanner) {
            html5QrcodeScanner = new Html5QrcodeScanner(
                "reader", { fps: 10, qrbox: 250 }
            );
        }
        
        html5QrcodeScanner.render(onScanSuccess, onScanFailure);
    });

    closeScannerBtn.addEventListener('click', () => {
        scannerModal.style.display = 'none';
        if (html5QrcodeScanner) {
            html5QrcodeScanner.clear();
        }
    });

    function onScanSuccess(decodedText, decodedResult) {
        // Handle the scanned code
        console.log(`Code matched = ${decodedText}`, decodedResult);
        
        // Close scanner
        scannerModal.style.display = 'none';
        html5QrcodeScanner.clear();

        // Search for product
        const searchInput = document.getElementById('product-search');
        searchInput.value = decodedText;
        
        // Trigger search and auto-add
        fetch(`api/search_product.php?q=${decodedText}`)
            .then(res => res.json())
            .then(products => {
                // Find exact match
                const exactMatch = products.find(p => p.sku === decodedText);
                if (exactMatch) {
                    addToCart(exactMatch);
                    alert(`Added ${exactMatch.name} to cart!`);
                    searchInput.value = ''; // Clear after add
                } else {
                    alert('Product not found!');
                }
            });
    }

    function onScanFailure(error) {
        // handle scan failure, usually better to ignore and keep scanning.
        // console.warn(`Code scan error = ${error}`);
    }
</script>

<?php require_once 'includes/footer.php'; ?>
