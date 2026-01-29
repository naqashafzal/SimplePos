<?php
require_once 'config/db.php';
require_once 'includes/functions.php';
$pageTitle = "Sales History";
require_once 'includes/header.php';
?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

<div class="card">
    <div class="card-header">Sales History</div>
    <div style="overflow-x: auto;">
        <table>
            <thead>
                <tr>
                    <th>Sale ID</th>
                    <th>Date</th>
                    <th>Items</th>
                    <th>Total Amount</th>
                    <th>Payment Method</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php
                // Pagination could be added here later
                $stmt = $pdo->query("
                    SELECT s.*, COUNT(si.id) as item_count 
                    FROM sales s 
                    LEFT JOIN sale_items si ON s.id = si.sale_id 
                    GROUP BY s.id 
                    ORDER BY s.created_at DESC
                ");
                while ($row = $stmt->fetch()) {
                    echo "<tr>
                        <td>#{$row['id']}</td>
                        <td>{$row['created_at']}</td>
                        <td>{$row['item_count']}</td>
                        <td>" . formatCurrency($row['total_amount']) . "</td>
                        <td>{$row['payment_method']}</td>
                        <td>
                            <button class='btn btn-primary' onclick='viewInvoice({$row['id']})' style='padding: 5px 10px; font-size: 0.8rem;'>
                                <i class='fas fa-receipt'></i> View / Print
                            </button>
                        </td>
                    </tr>";
                }
                ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Receipt Modal (Reused from POS) -->
<div id="receiptModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 2000; align-items: center; justify-content: center;">
    <div style="background: #fff; padding: 0; border-radius: 8px; width: 350px; max-width: 90%; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
        <div style="padding: 20px; background: #f8fafc; border-bottom: 1px solid #e2e8f0; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 1.1rem;">Receipt</h3>
            <button onclick="document.getElementById('receiptModal').style.display='none'" style="border: none; background: none; cursor: pointer; font-size: 1.2rem; color: #64748b;">&times;</button>
        </div>
        <div id="receiptContent" style="padding: 20px; font-family: 'Courier New', monospace; font-size: 0.9rem;">
            <!-- Receipt Data Loaded Here -->
        </div>
        <div style="padding: 20px; background: #f8fafc; border-top: 1px solid #e2e8f0; display: flex; gap: 10px;">
            <button class="btn btn-warning" onclick="downloadPDF()" style="flex: 1;"><i class="fas fa-file-pdf"></i> PDF</button>
            <button class="btn btn-primary" onclick="printReceipt()" style="flex: 1;"><i class="fas fa-print"></i> Print</button>
            <button class="btn btn-danger" onclick="document.getElementById('receiptModal').style.display='none'" style="flex: 1;">Close</button>
        </div>
    </div>
</div>

<script>
    // CURRENCY_SYMBOL is already defined in header.php

    function viewInvoice(saleId) {
        fetch(`api/get_sale_details.php?sale_id=${saleId}`)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const sale = data.sale;
                    const items = data.items;
                    
                    const logoHtml = STORE_LOGO ? `<img src="${STORE_LOGO}" style="max-width: 100px; max-height: 80px; margin-bottom: 10px;">` : '';

                    const receiptHtml = `
                        <div style="text-align: center; margin-bottom: 15px;">
                            ${logoHtml}
                            <h2 style="margin: 0;">${STORE_NAME}</h2>
                            <p style="margin: 5px 0;">${STORE_ADDRESS.replace(/\n/g, '<br>')}</p>
                            <p style="margin: 0;">Tel: ${STORE_CONTACT}</p>
                        </div>
                        <div style="border-bottom: 1px dashed #000; margin-bottom: 10px;"></div>
                        <p>Date: ${sale.created_at}</p>
                        <p>Sale ID: #${sale.id}</p>
                        <div style="border-bottom: 1px dashed #000; margin-bottom: 10px;"></div>
                        <table style="width: 100%; text-align: left;">
                            ${items.map(item => `
                                <tr>
                                    <td>${item.product_name} x${item.quantity}</td>
                                    <td style="text-align: right;">${CURRENCY_SYMBOL}${parseFloat(item.subtotal).toFixed(2)}</td>
                                </tr>
                            `).join('')}
                        </table>
                        <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>
                        <div style="display: flex; justify-content: space-between;">
                            <strong>Discount:</strong>
                            <span>-${CURRENCY_SYMBOL}${parseFloat(sale.discount).toFixed(2)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 1.1rem; margin-top: 5px;">
                            <strong>Total:</strong>
                            <strong>${CURRENCY_SYMBOL}${parseFloat(sale.total_amount).toFixed(2)}</strong>
                        </div>
                        <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>
                        <p style="text-align: center;">Payment: ${sale.payment_method}</p>
                        <p style="text-align: center;">Thank you for your purchase!</p>
                    `;

                    document.getElementById('receiptContent').innerHTML = receiptHtml;
                    document.getElementById('receiptModal').style.display = 'flex';
                } else {
                    alert('Error loading invoice: ' + data.message);
                }
            })
            .catch(err => alert('Error fetching sale details'));
    }

    function printReceipt() {
        const content = document.getElementById('receiptContent').innerHTML;
        const printWindow = window.open('', '', 'height=600,width=400');
        printWindow.document.write('<html><head><title>Receipt</title>');
        printWindow.document.write('<style>body { font-family: monospace; padding: 20px; } table { width: 100%; } td { padding: 2px 0; }</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(content);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.print();
    }

    function downloadPDF() {
        const element = document.getElementById('receiptContent');
        const opt = {
            margin:       10,
            filename:     'invoice.pdf',
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2 },
            jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };
        html2pdf().set(opt).from(element).save();
    }
</script>

<?php require_once 'includes/footer.php'; ?>
