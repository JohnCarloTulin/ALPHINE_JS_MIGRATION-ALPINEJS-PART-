<?php
require_once 'core/dbConfig.php'; // Include DB connection & config

// Redirect to login if user session not set
if (!isset($_SESSION['user'])) { header('Location: login.php'); exit; }

// Check if user has admin or super privileges
// Non-admin users get redirected to main page
if (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super']) { header('Location: index.php'); exit; }
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width,initial-scale=1" />
  <title>Tulin - Order Management System</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
  <style>
    * { font-family: Arial, sans-serif; }
    .ordered-section { display: flex; flex-direction: column; height: 100%; min-height: 600px; }
    .ordered-items { flex: 1; overflow-y: auto; }
    .ordered-footer { border-top: 1px solid rgba(0,0,0,0.2); padding-top: 1rem; }
    .card-img-top { height: 150px; object-fit: cover; width: 100%; }
  </style>
</head>
<body>

<div class="container mt-5" x-data="cashierApp()" x-init="loadProducts()">

  <div class="row">

    <!-- Menu Section -->
    <div class="col-md-9 mb-3 mb-md-0 pe-md-3">
      <div class="border rounded p-0 bg-white">
        <div class="bg-light pt-0 px-3 border-bottom border-secondary border-opacity-50">
          <h2 class="mb-3 pt-3">Menu</h2>
        </div>
        <div class="row g-3 p-3">
          <template x-for="product in products" :key="product.id">
            <div class="col-md-3">
              <div class="card">
                <img :src="product.image ? 'uploads/' + product.image : 'resources/default.png'" class="card-img-top" :alt="product.name">
                <div class="card-body">
                  <h5 class="card-title fs-2 mb-0" x-text="product.name"></h5>
                  <p class="card-text fs-2 mb-0" x-text="product.price.toFixed(2) + ' PHP'"></p>
                  <input type="number" class="form-control mb-2" placeholder="Enter how many" min="1" x-model.number="product.qty">
                  <div class="text-end">
                    <button class="btn btn-primary py-1" @click="addToOrder(product)">Add to order</button>
                  </div>
                </div>
              </div>
            </div>
          </template>
        </div>
      </div>
    </div>

    <!-- Ordered Items Section -->
    <div class="col-md-3 ps-md-3">
      <div class="border rounded p-0 bg-white h-100 ordered-section">
        <div class="bg-light pt-0 px-3 border-bottom border-secondary border-opacity-50">
          <h2 class="mb-3 pt-3">Ordered Items</h2>
        </div>

        <div class="p-3 ordered-items">
          <template x-for="item in cart" :key="item.product_id">
            <div class="card mb-3 mt-4">
              <div class="card-body p-3">
                <div class="d-flex justify-content-between">
                  <h5 class="card-title mb-0 fs-2" x-text="item.name"></h5>
                </div>
                <div class="text-end">
                  <small class="text-success fs-5">Qty: <span x-text="item.qty"></span></small>
                </div>
              </div>
            </div>
          </template>
          <template x-if="cart.length === 0">
            <div class="text-center text-muted py-5">
              <i class="bi bi-inbox fs-1 d-block mb-2"></i>
              <p class="mb-0">No items added yet</p>
            </div>
          </template>
        </div>

        <div class="p-3 ordered-footer">
          <h2>Total: <span x-text="total.toFixed(2)"></span> PHP</h2>
          <input type="number" class="form-control mb-3" placeholder="Enter the amount here" x-model.number="tendered">
          <div class="text-end">
            <button class="btn btn-success w-30" @click="payOrder()">Pay!</button>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
function cashierApp() {
  return {
    products: [],
    cart: [],
    total: 0,
    tendered: null,
    
    loadProducts() {
      fetch('api/api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'get_products' })
      })
      .then(res => res.json())
      .then(res => {
        if (!res.success) return alert('Failed to load products');
        // Add qty property for reactive inputs
        this.products = res.data.map(p => ({ ...p, qty: 1 }));
      });
    },

    addToOrder(product) {
      if (!product.qty || product.qty <= 0) { 
        return alert('Please enter a valid quantity!'); 
      }
      const existing = this.cart.find(c => c.product_id === product.id);
      if (existing) {
        existing.qty += product.qty;
        existing.subtotal = existing.qty * existing.price;
      } else {
        this.cart.push({
          product_id: product.id,
          name: product.name,
          price: product.price,
          qty: product.qty,
          subtotal: product.price * product.qty
        });
      }
      product.qty = 1; // reset input
      this.calculateTotal();
    },

    calculateTotal() {
      this.total = this.cart.reduce((sum, item) => sum + item.subtotal, 0);
    },

    payOrder() {
      if (this.cart.length === 0) return alert('Cart is empty');
      if (!this.tendered || this.tendered <= 0) return alert('Please enter a valid tendered amount');
      if (this.tendered < this.total) return alert('Insufficient tendered amount');

      const items = this.cart.map(c => ({ product_id: c.product_id, qty: c.qty, subtotal: c.subtotal }));

      fetch('api/api.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ action: 'save_order', items, total: this.total })
      })
      .then(res => res.json())
      .then(res => {
        if (res.success) {
          alert('Payment successful & order saved');
          this.cart = [];
          this.tendered = null;
          this.calculateTotal();
        } else {
          alert(res.message || 'Failed saving order');
        }
      });
    }
  }
}
</script>

</body>
</html>
