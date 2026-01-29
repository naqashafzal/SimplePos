// POS System Logic

document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('product-search');
    const categoryFilter = document.getElementById('category-filter');
    const productList = document.getElementById('product-list');
    const cartItemsContainer = document.getElementById('cart-items');
    const cartTotalElement = document.getElementById('cart-total');

    // Toast Helper
    window.showToast = (message, type = 'info') => {
        let bg = type === 'error' ? '#ef4444' : (type === 'success' ? '#10b981' : '#3b82f6');
        Toastify({
            text: message,
            duration: 3000,
            gravity: "top",
            position: "right",
            backgroundColor: bg,
            stopOnFocus: true
        }).showToast();
    };

    let cart = [];

    // Load initial products (optional, or wait for search)
    if (typeof fetchProducts === 'function') {
        fetchProducts();
    }



    // Sidebar Toggle
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const sidebar = document.querySelector('.sidebar');

    function toggleSidebar(e) {
        e.stopPropagation();
        sidebar.classList.toggle('active');
    }

    if (sidebar) {
        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', toggleSidebar);
        }

        if (mobileMenuBtn) {
            mobileMenuBtn.addEventListener('click', (e) => {
                e.preventDefault(); // Prevent default anchor behavior
                toggleSidebar(e);
            });
        }

        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', (e) => {
            if (window.innerWidth <= 768 &&
                sidebar.classList.contains('active') &&
                !sidebar.contains(e.target) &&
                (sidebarToggle ? !sidebarToggle.contains(e.target) : true) &&
                (mobileMenuBtn ? !mobileMenuBtn.contains(e.target) : true)) {
                sidebar.classList.remove('active');
            }
        });
    }

    // Event Listeners
    if (searchInput) {
        searchInput.addEventListener('input', () => fetchProducts());
    }
    if (categoryFilter) {
        categoryFilter.addEventListener('change', () => fetchProducts());
    }

    let posViewMode = 'grid';

    window.setPosView = (mode) => {
        posViewMode = mode;
        document.getElementById('posGridBtn').classList.toggle('active', mode === 'grid');
        document.getElementById('posListBtn').classList.toggle('active', mode === 'list');
        fetchProducts(); // Re-render
    };

    function fetchProducts() {
        const query = searchInput ? searchInput.value : '';
        const category = categoryFilter ? categoryFilter.value : '';

        // Build URL
        let url = `api/search_product.php?q=${query}`;
        if (category) url += `&category=${category}`;

        fetch(url)
            .then(res => res.json())
            .then(products => {
                productList.innerHTML = '';
                productList.className = posViewMode === 'grid' ? 'product-grid' : 'product-list-view';

                if (products.length === 0) {
                    productList.innerHTML = '<p style="padding: 20px; color: #777; width: 100%; text-align: center;">No products found.</p>';
                    return;
                }

                products.forEach(product => {
                    const imgPath = product.image ? `assets/uploads/${product.image}` : null;
                    const imgHtml = imgPath
                        ? `<img src="${imgPath}" alt="${product.name}">`
                        : `<i class="fas fa-box" style="font-size: 2rem; color: #cbd5e1;"></i>`;

                    const div = document.createElement('div');

                    if (posViewMode === 'grid') {
                        div.className = 'product-card';
                        div.innerHTML = `
                            <div class="product-image">
                                ${imgHtml}
                            </div>
                            <h4>${product.name}</h4>
                            <p style="font-size: 0.85rem; color: #64748b; margin-bottom: 5px;">${product.sku || ''}</p>
                            <p style="font-weight: 700; color: var(--primary-color); font-size: 1.1rem;">${CURRENCY_SYMBOL}${parseFloat(product.sell_price).toFixed(2)}</p>
                            <div style="position: absolute; top: 10px; right: 10px; background: ${product.stock_quantity > 0 ? '#d1fae5' : '#fee2e2'}; color: ${product.stock_quantity > 0 ? '#065f46' : '#991b1b'}; padding: 2px 8px; border-radius: 12px; font-size: 0.75rem; font-weight: 600;">
                                ${product.stock_quantity}
                            </div>
                        `;
                    } else {
                        div.className = 'product-list-item';
                        div.innerHTML = `
                            <div style="display: flex; align-items: center; gap: 15px; flex: 1;">
                                <div style="width: 50px; height: 50px; border-radius: 8px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                                    ${imgPath ? `<img src="${imgPath}" style="width: 100%; height: 100%; object-fit: cover;">` : `<i class="fas fa-box" style="color: #cbd5e1;"></i>`}
                                </div>
                                <div>
                                    <h4 style="margin: 0; font-size: 1rem;">${product.name}</h4>
                                    <small style="color: #64748b;">${product.sku || ''}</small>
                                </div>
                            </div>
                            <div style="text-align: right;">
                                <div style="font-weight: 700; color: var(--primary-color);">${CURRENCY_SYMBOL}${parseFloat(product.sell_price).toFixed(2)}</div>
                                <small style="color: ${product.stock_quantity > 0 ? '#065f46' : '#991b1b'};">Stock: ${product.stock_quantity}</small>
                            </div>
                        `;
                    }

                    div.onclick = () => addToCart(product);
                    productList.appendChild(div);
                });
            });
    }

    // Add to Cart
    window.addToCart = (product) => {
        const existingItem = cart.find(item => item.id === product.id);
        if (existingItem) {
            if (existingItem.quantity < product.stock_quantity) {
                existingItem.quantity++;
            } else {
                showToast('Not enough stock!', 'error');
                return;
            }
        } else {
            if (product.stock_quantity > 0) {
                cart.push({ ...product, quantity: 1 });
                showToast(`Added ${product.name} to cart`, 'success');
            } else {
                showToast('Out of stock!', 'error');
                return;
            }
        }
        updateCartUI();
    };

    // Remove from Cart
    window.removeFromCart = (productId) => {
        cart = cart.filter(item => item.id !== productId);
        updateCartUI();
    };

    // Update Quantity
    window.updateQuantity = (productId, change) => {
        const item = cart.find(item => item.id === productId);
        if (item) {
            const newQty = item.quantity + change;
            if (newQty > 0 && newQty <= item.stock_quantity) {
                item.quantity = newQty;
            } else if (newQty <= 0) {
                removeFromCart(productId);
            } else {
                showToast('Not enough stock!', 'error');
            }
        }
        updateCartUI();
    };

    // Update Cart UI
    function updateCartUI() {
        cartItemsContainer.innerHTML = '';
        let subtotal = 0;

        if (cart.length === 0) {
            cartItemsContainer.innerHTML = `
                <div style="text-align: center; padding: 40px; color: #cbd5e1;">
                    <i class="fas fa-basket-shopping" style="font-size: 3rem; margin-bottom: 10px;"></i>
                    <p>Cart is empty</p>
                </div>`;
        } else {
            cart.forEach(item => {
                const itemSubtotal = item.sell_price * item.quantity;
                subtotal += itemSubtotal;

                const div = document.createElement('div');
                div.className = 'cart-item';
                div.innerHTML = `
                    <div style="flex: 1;">
                        <strong style="color: var(--text-color);">${item.name}</strong><br>
                        <small style="color: var(--text-muted);">${CURRENCY_SYMBOL}${parseFloat(item.sell_price).toFixed(2)} x ${item.quantity}</small>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="font-weight: 700; color: var(--primary-color);">${CURRENCY_SYMBOL}${itemSubtotal.toFixed(2)}</span>
                        <button class="btn btn-danger" style="padding: 6px 10px; font-size: 0.8rem; border-radius: 6px;" onclick="removeFromCart(${item.id})">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                `;
                cartItemsContainer.appendChild(div);
            });
        }

        // Calculate Final Total
        const discountInput = document.getElementById('discount-input');
        const discount = discountInput ? parseFloat(discountInput.value) || 0 : 0;
        const finalTotal = Math.max(0, subtotal - discount);

        cartTotalElement.innerText = `${CURRENCY_SYMBOL}${finalTotal.toFixed(2)}`;
    }

    // Process Sale
    window.processSale = () => {
        if (cart.length === 0) {
            showToast('Cart is empty!', 'error');
            return;
        }

        const discountInput = document.getElementById('discount-input');
        const paymentMethodSelect = document.getElementById('payment-method');

        const discount = discountInput ? parseFloat(discountInput.value) || 0 : 0;
        const paymentMethod = paymentMethodSelect ? paymentMethodSelect.value : 'Cash';

        if (!confirm('Complete this sale?')) return;

        fetch('api/save_sale.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                items: cart,
                discount: discount,
                payment_method: paymentMethod
            })
        })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    showToast('Sale completed successfully!', 'success');

                    // Generate Receipt
                    const date = new Date().toLocaleString();
                    const logoHtml = STORE_LOGO ? `<img src="${STORE_LOGO}" style="max-width: 100px; max-height: 80px; margin-bottom: 10px;">` : '';

                    const receiptHtml = `
                        <div style="text-align: center; margin-bottom: 15px;">
                            ${logoHtml}
                            <h2 style="margin: 0;">${STORE_NAME}</h2>
                            <p style="margin: 5px 0;">${STORE_ADDRESS.replace(/\n/g, '<br>')}</p>
                            <p style="margin: 0;">Tel: ${STORE_CONTACT}</p>
                        </div>
                        <div style="border-bottom: 1px dashed #000; margin-bottom: 10px;"></div>
                        <p>Date: ${date}</p>
                        <p>Sale ID: #${data.sale_id || 'N/A'}</p>
                        <div style="border-bottom: 1px dashed #000; margin-bottom: 10px;"></div>
                        <table style="width: 100%; text-align: left;">
                            ${cart.map(item => `
                                <tr>
                                    <td>${item.name} x${item.quantity}</td>
                                    <td style="text-align: right;">${CURRENCY_SYMBOL}${(item.sell_price * item.quantity).toFixed(2)}</td>
                                </tr>
                            `).join('')}
                        </table>
                        <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>
                        <div style="display: flex; justify-content: space-between;">
                            <strong>Subtotal:</strong>
                            <span>${CURRENCY_SYMBOL}${cart.reduce((sum, item) => sum + (item.sell_price * item.quantity), 0).toFixed(2)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <strong>Discount:</strong>
                            <span>-${CURRENCY_SYMBOL}${discount.toFixed(2)}</span>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 1.1rem; margin-top: 5px;">
                            <strong>Total:</strong>
                            <strong>${CURRENCY_SYMBOL}${Math.max(0, cart.reduce((sum, item) => sum + (item.sell_price * item.quantity), 0) - discount).toFixed(2)}</strong>
                        </div>
                        <div style="border-bottom: 1px dashed #000; margin: 10px 0;"></div>
                        <p style="text-align: center;">Thank you for your purchase!</p>
                    `;

                    document.getElementById('receiptContent').innerHTML = receiptHtml;
                    document.getElementById('receiptModal').style.display = 'flex';

                    // Auto-print receipt
                    setTimeout(() => {
                        printReceipt();
                    }, 500);

                    cart = [];
                    if (discountInput) discountInput.value = '';
                    updateCartUI();
                    fetchProducts(); // Refresh stock
                } else {
                    showToast('Error: ' + data.message, 'error');
                }
            })
            .catch(err => showToast('Error processing sale', 'error'));
    };
    // Print Receipt
    window.printReceipt = () => {
        const content = document.getElementById('receiptContent').innerHTML;
        const printWindow = window.open('', '', 'height=600,width=400');
        printWindow.document.write('<html><head><title>Receipt</title>');
        printWindow.document.write('<style>body { font-family: monospace; padding: 20px; } table { width: 100%; } td { padding: 2px 0; }</style>');
        printWindow.document.write('</head><body>');
        printWindow.document.write(content);
        printWindow.document.write('</body></html>');
        printWindow.document.close();
        printWindow.print();
    };

    // Download PDF
    window.downloadPDF = () => {
        const element = document.getElementById('receiptContent');
        const opt = {
            margin: 10,
            filename: 'receipt.pdf',
            image: { type: 'jpeg', quality: 0.98 },
            html2canvas: { scale: 2 },
            jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' }
        };
        html2pdf().set(opt).from(element).save();
    };

    // Dark Mode Toggle
    const darkModeToggle = document.getElementById('darkModeToggle');
    const body = document.body;

    // Check local storage
    if (localStorage.getItem('darkMode') === 'enabled') {
        body.classList.add('dark-mode');
        if (darkModeToggle) {
            darkModeToggle.innerHTML = '<i class="fas fa-sun"></i><span>Light</span>';
        }
    }

    if (darkModeToggle) {
        darkModeToggle.addEventListener('click', (e) => {
            e.preventDefault();
            body.classList.toggle('dark-mode');

            if (body.classList.contains('dark-mode')) {
                localStorage.setItem('darkMode', 'enabled');
                darkModeToggle.innerHTML = '<i class="fas fa-sun"></i><span>Light</span>';
            } else {
                localStorage.setItem('darkMode', 'disabled');
                darkModeToggle.innerHTML = '<i class="fas fa-moon"></i><span>Theme</span>';
            }
        });
    }
});
