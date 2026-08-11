<?php
session_start();
require_once 'db_connect.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Fetch all available products where stock > 0
$products = [];
$result = $conn->query("SELECT id, barcode, name, price, stock_quantity FROM Products WHERE stock_quantity > 0 ORDER BY name ASC");
if ($result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}
$conn->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS System - BusinessFlow</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css" rel="stylesheet">
    <!-- HTML5 QRCode -->
    <script src="https://unpkg.com/html5-qrcode"></script>
    <style>
        body { background-color: #f4f6f9; }
        .product-card { cursor: pointer; transition: transform 0.15s ease-in-out; border: 2px solid transparent; }
        .product-card:hover { transform: scale(1.03); border-color: #0d6efd; }
        .cart-item-row { border-bottom: 1px solid #e9ecef; padding-bottom: 12px; margin-bottom: 12px; }
        .cart-item-row:last-child { border-bottom: none; margin-bottom: 0; padding-bottom: 0; }
        .navbar-brand { font-weight: bold; letter-spacing: 0.5px; }
        
        @media print {
            body * { visibility: hidden; }
            #printable-receipt, #printable-receipt * { visibility: visible; }
            #printable-receipt { position: absolute; left: 0; top: 0; width: 100%; }
            .modal-dialog { margin: 0; padding: 0; width: 100%; max-width: 100%; }
            .modal-content { border: none !important; box-shadow: none !important; }
        }
    </style>
</head>
<body>
    <!-- Navbar (hidden on print) -->
    <div class="d-print-none">
        <?php include 'navbar.php'; ?>
    </div>

    <div class="container-fluid mt-4 mb-5 px-xl-5 d-print-none">
        <div class="row g-4">
            <!-- Left Column: Products & Scanner -->
            <div class="col-lg-7 col-xl-8">
                <div class="card shadow-sm border-0 h-100">
                    <div class="card-header bg-white border-bottom-0 pt-4 pb-2">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold text-dark mb-0"><i class="bi bi-grid-3x3-gap text-primary me-2"></i>Select Products</h5>
                        </div>
                        
                        <!-- Barcode Scanner Input Group -->
                        <div class="input-group mb-3 shadow-sm">
                            <span class="input-group-text bg-white"><i class="bi bi-upc-scan"></i></span>
                            <input type="text" id="barcode-input" class="form-control form-control-lg border-start-0" placeholder="Scan Barcode here..." onkeypress="handleBarcodeInput(event)">
                            <button class="btn btn-primary px-4 fw-bold" type="button" id="start-scanner-btn" onclick="startScanner()">
                                <i class="bi bi-camera me-1"></i> Scan with Camera
                            </button>
                        </div>
                        
                        <!-- Scanner Viewfinder -->
                        <div id="reader" style="width: 100%; display: none; margin-bottom: 1.5rem; border-radius: 0.5rem; overflow: hidden; border: 2px dashed #0d6efd;"></div>
                    </div>
                    <div class="card-body">
                        <div class="row g-3" id="products-grid">
                            <?php foreach($products as $p): ?>
                                <div class="col-6 col-md-4 col-xl-3 product-wrapper" id="prod-wrap-<?php echo $p['id']; ?>">
                                    <div class="card product-card h-100 border shadow-sm bg-white rounded-3" 
                                         onclick="addToCart(<?php echo $p['id']; ?>, '<?php echo addslashes($p['name']); ?>', <?php echo $p['price']; ?>, parseInt(document.getElementById('stock-<?php echo $p['id']; ?>').innerText))">
                                        <div class="card-body text-center p-3 d-flex flex-column justify-content-between">
                                            <h6 class="card-title fw-bold text-dark mb-2"><?php echo htmlspecialchars($p['name']); ?></h6>
                                            <div>
                                                <p class="text-success fw-bold fs-5 mb-1">$<?php echo number_format($p['price'], 2); ?></p>
                                                <small class="text-muted"><i class="bi bi-box me-1"></i><span id="stock-<?php echo $p['id']; ?>"><?php echo $p['stock_quantity']; ?></span> in stock</small>
                                            </div>
                                            <div class="mt-2 text-muted" style="font-size: 0.75rem;">ID: <?php echo $p['id']; ?></div>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                            
                            <?php if(empty($products)): ?>
                                <div class="col-12 text-center text-muted py-5" id="no-products-msg">
                                    <i class="bi bi-inbox fs-1 d-block mb-3 text-secondary opacity-50"></i>
                                    <p class="fs-5">No available products found.</p>
                                    <small>Add products with stock in the Inventory module.</small>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Cart -->
            <div class="col-lg-5 col-xl-4">
                <div class="card shadow-sm border-0 h-100 d-flex flex-column position-sticky" style="top: 20px; max-height: calc(100vh - 120px);">
                    <div class="card-header bg-primary text-white border-bottom-0 pt-3 pb-3 rounded-top">
                        <h5 class="fw-bold mb-0"><i class="bi bi-cart3 me-2"></i>Current Order</h5>
                    </div>
                    
                    <div class="card-body flex-grow-1 overflow-auto bg-light p-3" id="cart-container">
                        <div id="empty-cart-msg" class="text-center text-muted py-5 h-100 d-flex flex-column justify-content-center">
                            <i class="bi bi-cart-x fs-1 mb-2 opacity-50"></i>
                            <p class="mb-0">Your cart is empty</p>
                            <small>Click on products or scan barcode to add</small>
                        </div>
                        <div id="cart-items"></div>
                    </div>
                    
                    <div class="card-footer bg-white border-top shadow-sm pt-4 pb-4 px-4 rounded-bottom">
                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <h4 class="fw-bold text-dark mb-0">Grand Total</h4>
                            <h3 class="fw-bold text-success mb-0">$<span id="cart-total">0.00</span></h3>
                        </div>
                        <button type="button" class="btn btn-primary btn-lg w-100 fw-bold py-3 shadow" onclick="openPaymentModal()" id="checkout-btn" disabled>
                            <i class="bi bi-credit-card me-2"></i> Complete Checkout
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal fade d-print-none" id="paymentModal" tabindex="-1">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
          <div class="modal-header border-bottom-0 pb-0">
            <h5 class="modal-title fw-bold">Complete Payment</h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
          </div>
          <div class="modal-body p-4">
            <div class="text-center mb-4">
              <h6 class="text-muted text-uppercase small mb-1">Grand Total</h6>
              <h2 class="display-4 fw-bold text-dark mb-0">$<span id="modal-grand-total">0.00</span></h2>
            </div>
            
            <ul class="nav nav-pills nav-fill mb-4" id="paymentTabs" role="tablist">
              <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill fw-bold" id="cash-tab" data-bs-toggle="tab" data-bs-target="#cash-panel" type="button" role="tab" onclick="validatePayment()">Cash</button>
              </li>
              <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill fw-bold" id="card-tab" data-bs-toggle="tab" data-bs-target="#card-panel" type="button" role="tab" onclick="validatePayment()">Card (Gateway)</button>
              </li>
            </ul>
            
            <div class="tab-content" id="paymentTabsContent">
              <!-- Cash Panel -->
              <div class="tab-pane fade show active" id="cash-panel" role="tabpanel">
                <div class="mb-3">
                  <label class="form-label text-muted small fw-bold">Amount Tendered</label>
                  <div class="input-group input-group-lg">
                    <span class="input-group-text bg-white">$</span>
                    <input type="number" step="0.01" class="form-control" id="amount-tendered" placeholder="0.00" oninput="validatePayment()">
                  </div>
                </div>
                <div class="d-flex justify-content-between align-items-center bg-light p-3 rounded-3 mb-2">
                  <span class="text-muted fw-bold">Change Due</span>
                  <h4 class="text-success fw-bold mb-0">$<span id="change-due">0.00</span></h4>
                </div>
              </div>
              
              <!-- Card Panel -->
              <div class="tab-pane fade" id="card-panel" role="tabpanel">
                <div class="alert alert-info d-flex align-items-center shadow-sm mb-3" role="alert">
                    <i class="bi bi-wifi me-3 fs-3"></i>
                    <div>
                        <h6 class="mb-0 fw-bold">Terminal Connected</h6>
                        <small>Ready for Swipe/Tap/Insert</small>
                    </div>
                </div>
                <div class="mb-3">
                  <label class="form-label text-muted small fw-bold">Card Type</label>
                  <select class="form-select form-select-lg" id="card-type">
                    <option value="Visa">Visa</option>
                    <option value="MasterCard">MasterCard</option>
                    <option value="AMEX">AMEX</option>
                  </select>
                </div>
                <div class="mb-2">
                  <label class="form-label text-muted small fw-bold">Transaction Ref / Last 4</label>
                  <input type="text" class="form-control form-control-lg" id="transaction-ref" placeholder="e.g., 4242" oninput="validatePayment()">
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer border-top-0 pt-0 pb-4 px-4">
            <button type="button" class="btn btn-primary btn-lg w-100 rounded-pill shadow-sm fw-bold" id="confirm-payment-btn" onclick="submitPayment()" disabled>Confirm Payment</button>
          </div>
        </div>
      </div>
    </div>

    <!-- Receipt Modal -->
    <div class="modal fade" id="receiptModal" tabindex="-1" data-bs-backdrop="static">
      <div class="modal-dialog modal-dialog-scrollable">
        <div class="modal-content border-0 shadow">
          <div class="modal-body p-0">
            <!-- Printable Area -->
            <div id="printable-receipt" class="p-4 bg-white">
                <div class="text-center mb-4">
                    <h4 class="fw-bold mb-0">BusinessFlow Store</h4>
                    <p class="text-muted small mb-0">123 Commerce St, Suite 100</p>
                    <p class="text-muted small">Tax ID: 987654321</p>
                </div>
                <div class="d-flex justify-content-between text-muted small mb-3 pb-2 border-bottom">
                    <div>
                        <div>Order: #<span id="receipt-order-id"></span></div>
                        <div>Date: <span id="receipt-date"></span></div>
                    </div>
                    <div class="text-end">
                        <div>Cashier: <span id="receipt-cashier"></span></div>
                    </div>
                </div>
                <table class="table table-sm table-borderless mb-3">
                    <thead class="border-bottom">
                        <tr class="small text-muted">
                            <th>Item</th>
                            <th class="text-center">Qty</th>
                            <th class="text-end">Total</th>
                        </tr>
                    </thead>
                    <tbody id="receipt-items">
                    </tbody>
                </table>
                <div class="border-top pt-2 mb-3">
                    <div class="d-flex justify-content-between fw-bold fs-5">
                        <span>Grand Total</span>
                        <span>$<span id="receipt-total"></span></span>
                    </div>
                </div>
                <div class="bg-light p-3 rounded-3 mb-4 small text-muted">
                    <div class="d-flex justify-content-between mb-1">
                        <span>Payment Method:</span>
                        <strong class="text-dark" id="receipt-method"></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1" id="receipt-amount-row">
                        <span>Amount Paid:</span>
                        <strong class="text-dark">$<span id="receipt-paid"></span></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1" id="receipt-change-row">
                        <span>Change Due:</span>
                        <strong class="text-dark">$<span id="receipt-change"></span></strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1" id="receipt-ref-row" style="display:none !important;">
                        <span>Trans Ref:</span>
                        <strong class="text-dark" id="receipt-ref"></strong>
                    </div>
                </div>
                
                <!-- AI Recommendation Box -->
                <div class="border border-primary border-2 border-dashed rounded-3 p-3 text-center mb-2" style="background-color: #f8faff;">
                    <div id="ai-receipt-note">
                        <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                        <p class="small text-muted mb-0">Generating smart recommendation...</p>
                    </div>
                </div>
                <div class="text-center mt-4 text-muted" style="font-size: 0.75rem;">
                    <p class="mb-0">Thank you for shopping with us!</p>
                    <p>Please keep this receipt for your records.</p>
                </div>
            </div>
          </div>
          <div class="modal-footer bg-light d-print-none">
            <button type="button" class="btn btn-secondary fw-bold px-4" onclick="window.print()"><i class="bi bi-printer me-2"></i> Print</button>
            <button type="button" class="btn btn-success fw-bold px-4" onclick="startNewSale()">New Sale</button>
          </div>
        </div>
      </div>
    </div>

    <!-- JavaScript for Cart, Scanner, & Payment Logic -->
    <script>
        // Product Database for Barcode lookup
        const productDatabase = {
            <?php foreach($products as $p): ?>
            "<?php echo !empty($p['barcode']) ? htmlspecialchars($p['barcode']) : $p['id']; ?>": {
                id: <?php echo $p['id']; ?>,
                name: "<?php echo addslashes($p['name']); ?>",
                price: <?php echo $p['price']; ?>,
                maxStock: parseInt(document.getElementById('stock-<?php echo $p['id']; ?>').innerText) // Dynamic read
            },
            <?php endforeach; ?>
        };

        let fetchedCart = {};
        let paymentModalInstance = null;
        let receiptModalInstance = null;
        let globalGrandTotal = 0;

        document.addEventListener("DOMContentLoaded", function() {
            paymentModalInstance = new bootstrap.Modal(document.getElementById('paymentModal'));
            receiptModalInstance = new bootstrap.Modal(document.getElementById('receiptModal'));
            fetchCart();
            setInterval(fetchCart, 1000); // Poll cart api to stay in sync
        });

        function addToCart(id, name, price, maxStock) {
            if (maxStock <= 0) {
                alert("Out of stock!");
                return;
            }
            updateCartApi(id, 1);
        }

        function updateQty(id, change) {
            updateCartApi(id, change);
        }

        function updateCartApi(productId, qtyChange) {
            const formData = new FormData();
            formData.append('action', 'add');
            formData.append('product_id', productId);
            formData.append('qty_change', qtyChange);

            fetch('cart_api.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'error') {
                    alert(data.message);
                }
                fetchCart();
            })
            .catch(err => console.error(err));
        }

        function fetchCart() {
            fetch('cart_api.php?action=fetch')
            .then(res => res.json())
            .then(data => {
                if (data.status === 'success') {
                    fetchedCart = data.cart;
                    renderCart();
                }
            })
            .catch(err => console.error(err));
        }

        function renderCart() {
            const cartItemsDiv = document.getElementById('cart-items');
            const emptyMsgDiv = document.getElementById('empty-cart-msg');
            const totalSpan = document.getElementById('cart-total');
            const checkoutBtn = document.getElementById('checkout-btn');
            
            cartItemsDiv.innerHTML = '';
            let total = 0;
            let itemCount = 0;

            for (const id in fetchedCart) {
                itemCount++;
                const item = fetchedCart[id];
                const subtotal = item.price * item.qty;
                total += subtotal;

                cartItemsDiv.innerHTML += `
                    <div class="cart-item-row d-flex justify-content-between align-items-center">
                        <div class="flex-grow-1 pe-2">
                            <h6 class="mb-1 text-dark fw-bold text-truncate" style="max-width: 150px;" title="${item.name}">${item.name}</h6>
                            <div class="text-muted small">$${item.price.toFixed(2)} each</div>
                        </div>
                        <div class="d-flex align-items-center bg-white border rounded">
                            <button class="btn btn-sm btn-light border-0 px-2 fw-bold text-primary" onclick="updateQty(${id}, -1)">-</button>
                            <span class="mx-2 fw-bold" style="min-width: 25px; text-align: center;">${item.qty}</span>
                            <button class="btn btn-sm btn-light border-0 px-2 fw-bold text-primary" onclick="updateQty(${id}, 1)">+</button>
                        </div>
                        <div class="ms-3 text-end" style="min-width: 70px;">
                            <strong class="text-success">$${subtotal.toFixed(2)}</strong>
                        </div>
                    </div>
                `;
            }

            globalGrandTotal = total;
            totalSpan.textContent = total.toFixed(2);

            if (itemCount > 0) {
                emptyMsgDiv.style.display = 'none';
                checkoutBtn.disabled = false;
            } else {
                emptyMsgDiv.style.display = 'flex';
                checkoutBtn.disabled = true;
            }
        }

        // --- CHECKOUT & PAYMENT MODAL LOGIC --- //

        function openPaymentModal() {
            if (globalGrandTotal <= 0) return;
            document.getElementById('modal-grand-total').textContent = globalGrandTotal.toFixed(2);
            document.getElementById('amount-tendered').value = '';
            document.getElementById('change-due').textContent = '0.00';
            document.getElementById('transaction-ref').value = '';
            
            // Switch to cash tab by default
            const triggerEl = document.querySelector('#paymentTabs button[data-bs-target="#cash-panel"]')
            bootstrap.Tab.getInstance(triggerEl)?.show() || new bootstrap.Tab(triggerEl).show();
            
            validatePayment();
            paymentModalInstance.show();
        }

        function validatePayment() {
            const btn = document.getElementById('confirm-payment-btn');
            const isCashTab = document.getElementById('cash-tab').classList.contains('active');
            
            if (isCashTab) {
                const tendered = parseFloat(document.getElementById('amount-tendered').value) || 0;
                let change = tendered - globalGrandTotal;
                if (change < 0) change = 0;
                document.getElementById('change-due').textContent = change.toFixed(2);
                
                if (tendered >= globalGrandTotal) {
                    btn.disabled = false;
                } else {
                    btn.disabled = true;
                }
            } else {
                // Card tab
                const ref = document.getElementById('transaction-ref').value.trim();
                // For this mock, require some input for the ref
                if (ref.length > 0) {
                    btn.disabled = false;
                } else {
                    btn.disabled = true;
                }
            }
        }

        function submitPayment() {
            const btn = document.getElementById('confirm-payment-btn');
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Processing...';
            btn.disabled = true;

            const isCashTab = document.getElementById('cash-tab').classList.contains('active');
            const cartArray = Object.values(fetchedCart).map(item => ({
                id: item.id,
                qty: item.qty
            }));

            const formData = new FormData();
            formData.append('cart_data', JSON.stringify(cartArray));
            
            if (isCashTab) {
                formData.append('payment_method', 'Cash');
                formData.append('amount_paid', parseFloat(document.getElementById('amount-tendered').value).toFixed(2));
                formData.append('change_amount', parseFloat(document.getElementById('change-due').textContent).toFixed(2));
            } else {
                formData.append('payment_method', 'Card');
                formData.append('amount_paid', globalGrandTotal.toFixed(2));
                formData.append('change_amount', '0.00');
                formData.append('transaction_ref', document.getElementById('transaction-ref').value.trim());
            }

            fetch('process_order.php', {
                method: 'POST',
                body: formData
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    paymentModalInstance.hide();
                    showReceiptModal(data);
                    
                    // Deduct stock visually on frontend instantly
                    data.items.forEach(item => {
                        const stockEl = document.getElementById('stock-' + item.id);
                        if (stockEl) {
                            let curr = parseInt(stockEl.innerText);
                            stockEl.innerText = (curr - item.qty);
                            if((curr - item.qty) <= 0) {
                                document.getElementById('prod-wrap-' + item.id).style.opacity = '0.5';
                            }
                        }
                    });
                } else {
                    alert('Order failed: ' + data.error);
                    btn.innerHTML = 'Confirm Payment';
                    btn.disabled = false;
                }
            })
            .catch(err => {
                console.error(err);
                alert('Network error during checkout.');
                btn.innerHTML = 'Confirm Payment';
                btn.disabled = false;
            });
        }

        function showReceiptModal(orderData) {
            document.getElementById('receipt-order-id').textContent = orderData.order_id;
            document.getElementById('receipt-date').textContent = orderData.created_at;
            document.getElementById('receipt-cashier').textContent = orderData.cashier_name;
            
            const itemsTbody = document.getElementById('receipt-items');
            itemsTbody.innerHTML = '';
            
            let itemNamesArr = [];
            orderData.items.forEach(item => {
                itemNamesArr.push(item.name);
                itemsTbody.innerHTML += `
                    <tr class="small">
                        <td>${item.name}</td>
                        <td class="text-center">${item.qty}</td>
                        <td class="text-end">$${item.subtotal.toFixed(2)}</td>
                    </tr>
                `;
            });
            
            document.getElementById('receipt-total').textContent = orderData.total_amount.toFixed(2);
            document.getElementById('receipt-method').textContent = orderData.payment_method;
            
            if (orderData.payment_method === 'Cash') {
                document.getElementById('receipt-amount-row').style.display = 'flex';
                document.getElementById('receipt-change-row').style.display = 'flex';
                document.getElementById('receipt-ref-row').style.setProperty('display', 'none', 'important');
                document.getElementById('receipt-paid').textContent = parseFloat(orderData.amount_paid).toFixed(2);
                document.getElementById('receipt-change').textContent = parseFloat(orderData.change_amount).toFixed(2);
            } else {
                document.getElementById('receipt-amount-row').style.display = 'none';
                document.getElementById('receipt-change-row').style.display = 'none';
                document.getElementById('receipt-ref-row').style.setProperty('display', 'flex', 'important');
                document.getElementById('receipt-ref').textContent = orderData.transaction_ref;
            }

            // Show spinner in AI box
            document.getElementById('ai-receipt-note').innerHTML = `
                <div class="spinner-border spinner-border-sm text-primary mb-2" role="status"></div>
                <p class="small text-muted mb-0">Generating smart recommendation...</p>
            `;

            receiptModalInstance.show();

            // Fetch AI Note
            const aiFormData = new FormData();
            aiFormData.append('purchased_items', itemNamesArr.join(", "));
            
            fetch('ai_receipt_note.php', {
                method: 'POST',
                body: aiFormData
            })
            .then(res => res.json())
            .then(data => {
                const noteBox = document.getElementById('ai-receipt-note');
                if (data.success) {
                    noteBox.innerHTML = `<p class="fw-bold text-dark mb-0 fst-italic">"${data.note}"</p>`;
                } else {
                    noteBox.innerHTML = `<p class="text-danger small mb-0">Note: Thank you for shopping with us!</p>`;
                }
            })
            .catch(err => {
                document.getElementById('ai-receipt-note').innerHTML = `<p class="text-muted small mb-0">Thank you for your purchase!</p>`;
            });
        }

        function startNewSale() {
            // Re-enable confirm button for next time
            document.getElementById('confirm-payment-btn').innerHTML = 'Confirm Payment';
            fetchedCart = {};
            // Clear backend cart API if needed, but since process_order cleared it, just fetch to reset view
            fetchCart(); 
            receiptModalInstance.hide();
        }

        // --- BARCODE SCANNER LOGIC --- //
        let html5QrcodeScanner = null;

        function startScanner() {
            const readerDiv = document.getElementById('reader');
            const startBtn = document.getElementById('start-scanner-btn');

            if (readerDiv.style.display === 'none') {
                readerDiv.style.display = 'block';
                startBtn.innerHTML = '<i class="bi bi-x-circle me-1"></i> Cancel Scan';
                startBtn.classList.replace('btn-primary', 'btn-danger');

                html5QrcodeScanner = new Html5QrcodeScanner(
                    "reader",
                    { fps: 10, qrbox: {width: 320, height: 120} },
                    false
                );

                html5QrcodeScanner.render(onScanSuccess, onScanFailure);
            } else {
                stopScanner();
            }
        }

        function stopScanner() {
            const readerDiv = document.getElementById('reader');
            const startBtn = document.getElementById('start-scanner-btn');

            const resetUI = () => {
                html5QrcodeScanner = null;
                readerDiv.style.display = 'none';
                startBtn.innerHTML = '<i class="bi bi-camera me-1"></i> Scan with Camera';
                startBtn.classList.replace('btn-danger', 'btn-primary');
            };

            if (html5QrcodeScanner) {
                html5QrcodeScanner.clear().then(() => {
                    resetUI();
                }).catch(error => {
                    console.error("Failed to clear scanner", error);
                    resetUI();
                });
            } else {
                resetUI();
            }
        }

        function onScanSuccess(decodedText, decodedResult) {
            stopScanner();
            const barcodeInput = document.getElementById('barcode-input');
            barcodeInput.value = decodedText;
            processBarcode(decodedText);
        }

        function onScanFailure(error) {
            // handle error
        }

        function handleBarcodeInput(event) {
            if (event.key === 'Enter') {
                event.preventDefault();
                const code = document.getElementById('barcode-input').value.trim();
                if (code) {
                    processBarcode(code);
                }
            }
        }

        function processBarcode(code) {
            code = code.trim();
            const product = productDatabase[code];
            
            if (product) {
                // Ensure maxStock is accurate dynamically if it changed
                const currentStock = parseInt(document.getElementById('stock-' + product.id).innerText);
                addToCart(product.id, product.name, product.price, currentStock);
                
                const input = document.getElementById('barcode-input');
                input.value = '';
                input.focus();
                
                input.classList.add('is-valid');
                setTimeout(() => input.classList.remove('is-valid'), 1000);
            } else {
                alert('Product not found!');
                const input = document.getElementById('barcode-input');
                input.classList.add('is-invalid');
                setTimeout(() => input.classList.remove('is-invalid'), 1000);
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
