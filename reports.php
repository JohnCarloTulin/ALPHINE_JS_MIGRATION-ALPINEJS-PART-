<?php
// Include database configuration and session initialization
require_once 'core/dbConfig.php';

// Access control: only admin or super admin can view reports
if (!isset($_SESSION['user']) || (!$_SESSION['user']['is_admin'] && !$_SESSION['user']['is_super'])) {
    header('Location: index.php'); // Redirect unauthorized users
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Reports - Tulin POS</title>

  <!-- Bootstrap CSS for styling -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <!-- Bootstrap Icons for UI -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
  <!-- SweetAlert2 for notifications -->
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <!-- Alpine.js for reactivity -->
  <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="bg-light">

<div x-data="ordersReport()" x-init="loadOrders()">

  <!-- Gradient Header with current date -->
  <div class="bg-dark text-white shadow">
    <div class="container">
      <div class="d-flex justify-content-between align-items-center py-4">
        <div>
          <h4 class="mb-0 fw-bold">
            <i class="bi bi-shop-window me-2"></i>Tulin POS System
          </h4>
          <small class="opacity-75">Transaction Reports & Analytics</small>
        </div>
        <div class="text-end">
          <div class="badge bg-white text-dark px-3 py-2 fs-6">
            <i class="bi bi-calendar3 me-1"></i><?= date('M d, Y') ?>
          </div>
        </div>
      </div>
    </div>
  </div>

  <div class="container py-5">
    <div class="row">
      <div class="col-12">

        <!-- Breadcrumb -->
        <nav aria-label="breadcrumb" class="mb-4">
          <ol class="breadcrumb">
            <li class="breadcrumb-item">
              <a href="index.php" class="text-decoration-none text-black">
                <i class="bi bi-house-door me-1 text-black"></i>Dashboard
              </a>
            </li>
            <li class="breadcrumb-item active" aria-current="page">Transaction Reports</li>
          </ol>
        </nav>

        <!-- Page Header -->
        <div class="d-flex justify-content-between align-items-center mb-4">
          <div>
            <h2 class="fw-bold mb-1">
              <i class="bi bi-graph-up-arrow text-dark me-2"></i>Transaction History
            </h2>
            <p class="text-muted mb-0">View and analyze all your transactions</p>
          </div>
          <a href="index.php" class="btn btn-outline-dark btn-lg">
            <i class="bi bi-arrow-left me-2"></i>Back
          </a>
        </div>

        <!-- Filter Options -->
        <div class="card border-0 shadow-sm mb-4">
          <div class="card-header bg-white border-0 pt-4 pb-3">
            <h5 class="mb-0 fw-bold">
              <i class="bi bi-funnel-fill text-dark me-2"></i>Filter Options
            </h5>
          </div>
          <div class="card-body p-4">
            <div class="row g-3 align-items-end">
              <div class="col-12 col-md-3">
                <label class="form-label fw-bold">
                  <i class="bi bi-calendar-event text-dark me-1"></i>Start Date
                </label>
                <input x-model="dateStart" class="form-control form-control-lg" type="date">
              </div>
              <div class="col-12 col-md-3">
                <label class="form-label fw-bold">
                  <i class="bi bi-calendar-check text-dark me-1"></i>End Date
                </label>
                <input x-model="dateEnd" class="form-control form-control-lg" type="date">
              </div>
              <div class="col-12 col-md-6">
                <div class="d-flex gap-2">
                  <button @click="loadOrders()" class="btn btn-dark btn-lg flex-fill shadow-sm">
                    <i class="bi bi-search me-2"></i>Apply Filter
                  </button>
                  <a :href="exportLink" class="btn btn-danger btn-lg flex-fill shadow-sm text-white text-decoration-none" target="_blank">
                    <i class="bi bi-file-pdf-fill me-2"></i>Export PDF
                  </a>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Stats Cards -->
        <div class="row g-3 mb-4">
          <div class="col-12 col-md-4">
            <div class="card border-0 bg-light border-start border-dark border-4 shadow-sm">
              <div class="card-body py-3">
                <div class="d-flex align-items-center">
                  <div class="bg-dark text-white rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                    <i class="bi bi-cash-stack fs-4"></i>
                  </div>
                  <div>
                    <small class="text-muted d-block">Total Revenue</small>
                    <h4 class="mb-0 fw-bold text-dark">₱<span x-text="grandTotal.toFixed(2)"></span></h4>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="card border-0 bg-light border-start border-dark border-4 shadow-sm">
              <div class="card-body py-3">
                <div class="d-flex align-items-center">
                  <div class="bg-dark text-white rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                    <i class="bi bi-receipt fs-4"></i>
                  </div>
                  <div>
                    <small class="text-muted d-block">Total Transactions</small>
                    <h4 class="mb-0 fw-bold text-dark"><span x-text="orders.length"></span></h4>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="col-12 col-md-4">
            <div class="card border-0 bg-light border-start border-dark border-4 shadow-sm">
              <div class="card-body py-3">
                <div class="d-flex align-items-center">
                  <div class="bg-dark text-white rounded-3 d-flex align-items-center justify-content-center me-3" style="width: 50px; height: 50px;">
                    <i class="bi bi-graph-up fs-4"></i>
                  </div>
                  <div>
                    <small class="text-muted d-block">Average Order</small>
                    <h4 class="mb-0 fw-bold text-dark">₱<span x-text="averageOrder.toFixed(2)"></span></h4>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Transactions Table -->
        <div class="card border-0 shadow-sm">
          <div class="card-header bg-white border-0 pt-4 pb-3">
            <h5 class="mb-0 fw-bold">
              <i class="bi bi-table text-warning me-2"></i>All Transactions
            </h5>
          </div>
          <div class="card-body p-0">
            <div class="table-responsive">
              <table class="table table-hover mb-0">
                <thead class="table-dark">
                  <tr>
                    <th class="px-4 py-3"><i class="bi bi-hash me-1"></i>Order ID</th>
                    <th class="py-3"><i class="bi bi-calendar3 me-1"></i>Date</th>
                    <th class="py-3"><i class="bi bi-person-fill me-1"></i>Cashier</th>
                    <th class="py-3 text-end pe-4"><i class="bi bi-cash-coin me-1"></i>Total (PHP)</th>
                  </tr>
                </thead>
                <tbody>
                  <template x-for="order in orders" :key="order.id">
                    <tr>
                      <td class="px-4 py-3"><strong>#<span x-text="order.id"></span></strong></td>
                      <td class="py-3" x-text="order.date_added"></td>
                      <td class="py-3" x-text="order.cashier_name ?? 'N/A'"></td>
                      <td class="py-3 text-end pe-4"><strong>₱<span x-text="parseFloat(order.total).toFixed(2)"></span></strong></td>
                    </tr>
                  </template>
                  <template x-if="orders.length === 0">
                    <tr>
                      <td colspan="4" class="text-center py-5">
                        <div class="text-muted">
                          <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                          <p class="mb-0">No orders found for this period</p>
                        </div>
                      </td>
                    </tr>
                  </template>
                </tbody>
                <tfoot class="table-light border-top border-2">
                  <tr>
                    <th colspan="3" class="text-end py-3 px-4 fs-5"><i class="bi bi-calculator text-dark me-2"></i>Grand Total:</th>
                    <th class="text-end py-3 pe-4 fs-5 text-dark">₱<span x-text="grandTotal.toFixed(2)"></span></th>
                  </tr>
                </tfoot>
              </table>
            </div>
          </div>
        </div>

      </div>
    </div>
  </div>

  <script>
  function ordersReport() {
    return {
      dateStart: '',
      dateEnd: '',
      orders: [],
      grandTotal: 0,
      averageOrder: 0,
      exportLink: '#',
      async loadOrders() {
        try {
          const res = await fetch('api/api.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify({ action: 'get_orders', date_start: this.dateStart || null, date_end: this.dateEnd || null })
          });
          const json = await res.json();
          if (!json.success) {
            this.orders = [];
            this.grandTotal = 0;
            this.averageOrder = 0;
            this.exportLink = '#';
            return;
          }

          // Sort by date ascending
          this.orders = json.data.sort((a,b)=> new Date(a.date_added) - new Date(b.date_added));
          this.grandTotal = this.orders.reduce((sum,o)=> sum + parseFloat(o.total), 0);
          this.averageOrder = this.orders.length > 0 ? this.grandTotal / this.orders.length : 0;

          // Update export link
          const params = new URLSearchParams();
          if(this.dateStart) params.set('date_start', this.dateStart);
          if(this.dateEnd) params.set('date_end', this.dateEnd);
          this.exportLink = 'generate_report.php?' + params.toString();
        } catch(e) {
          Swal.fire('Error', 'Failed to load transactions', 'error');
        }
      }
    }
  }
  </script>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
