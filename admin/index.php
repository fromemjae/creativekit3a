<?php
/**
 * admin/index.php — Management portal: the information (MIS), inventory and purchasing systems
 * Admins only, through the same sign-in and sidebar as every other page in admin/.
 * Look: the super admin console's components (assets/css/super-admin.css): a navy overview with the
 * live counts, the three systems as tabs, then each system's cards and tables.
 * admin-system.js still renders every table and count (stock, movements, purchase orders, suppliers);
 * its data is demo data kept in this browser (localStorage), as before.
 */

require_once __DIR__ . '/../config/db.php';
$required_role = 'admin';
require_once __DIR__ . '/../auth/guard.php';

$page_title    = 'Management portal | CreativeKit3A';
$extra_css     = ['/assets/css/admin.css', '/assets/css/super-admin.css', '/assets/css/admin-system.css'];
$extra_js      = ['/assets/js/admin-system.js'];
$admin_heading = 'Management portal';
$console_head  = true;

include __DIR__ . '/../includes/head.php';
?>
<body class="admin-body adm-portal">
<?php include __DIR__ . '/../includes/admin-layout.php'; ?>

<main class="sa" id="sa-main">

  <!-- 1. Overview: the three systems and their live counts (filled by admin-system.js) -->
  <section class="sa-hero" data-enter aria-labelledby="portal-title">
    <div class="wrap">
    <div class="sa-hero__text">
      <p class="sa-eyebrow">Management portal</p>
      <h1 id="portal-title">Stock, purchase orders and suppliers for the corporate giveaways store</h1>
      <p class="sa-lead">The information, inventory and purchasing systems in one place: see what is in the warehouses, adjust stock and raise purchase orders to suppliers.</p>
      <div class="sa-hero__actions">
        <button type="button" class="sa-btn sa-btn--primary" onclick="AdminApp.openCreatePOModal()">Create a purchase order</button>
        <button type="button" class="sa-btn sa-btn--ghost" onclick="AdminApp.exportReportCSV()">Export the inventory</button>
      </div>
    </div>
    <ul class="sa-stats" aria-label="Live counts">
      <li class="sa-stat sa-stat--orange">
        <span class="sa-stat__label"><i class="fas fa-coins" aria-hidden="true"></i> Inventory value</span>
        <strong class="sa-stat__value sa-stat__value--money" id="kpi-inventory-val">₱0.00</strong>
        <span class="sa-stat__note">stock in the warehouses</span>
      </li>
      <li class="sa-stat">
        <span class="sa-stat__label"><i class="fas fa-cubes" aria-hidden="true"></i> Units on hand</span>
        <strong class="sa-stat__value" id="kpi-inventory-units">0</strong>
        <span class="sa-stat__note">across 3 storage hubs</span>
      </li>
      <li class="sa-stat">
        <span class="sa-stat__label"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i> Low stock</span>
        <strong class="sa-stat__value" id="kpi-low-stock">0</strong>
        <span class="sa-stat__note">items below reorder level</span>
      </li>
      <li class="sa-stat">
        <span class="sa-stat__label"><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i> Open orders</span>
        <strong class="sa-stat__value" id="kpi-active-pos">0</strong>
        <span class="sa-stat__note">pending or in transit</span>
      </li>
      <li class="sa-stat sa-stat--navy sa-stat--wide">
        <span class="sa-stat__label"><i class="fas fa-truck" aria-hidden="true"></i> Procurement spend</span>
        <strong class="sa-stat__value sa-stat__value--money" id="kpi-procurement-spend">₱0.00</strong>
        <span class="sa-stat__note">received purchase orders</span>
      </li>
    </ul>
    </div>
  </section>

  <!-- 2. The three systems as tabs (admin-system.js switches the panels) -->
  <nav class="sa-jump adm-systems" aria-label="Systems">
    <button type="button" class="admin-tab active" data-tab="information" aria-current="page"><i class="fas fa-chart-pie" aria-hidden="true"></i> Information</button>
    <button type="button" class="admin-tab" data-tab="inventory"><i class="fas fa-boxes-stacked" aria-hidden="true"></i> Inventory <span id="tab-badge-inventory">0</span></button>
    <button type="button" class="admin-tab" data-tab="purchasing"><i class="fas fa-truck-ramp-box" aria-hidden="true"></i> Purchasing <span id="tab-badge-purchasing">0</span></button>
  </nav>

  <section class="sa-section adm-system" aria-labelledby="admin-page-title">
    <div class="wrap">
    <div class="sa-section__head">
      <div>
        <p class="sa-sub adm-system__eyebrow" id="admin-page-eyebrow">Information system (MIS)</p>
        <h2 id="admin-page-title">Corporate giveaways overview</h2>
      </div>
      <p class="sa-sub" id="admin-page-date"></p>
    </div>

        <section class="tab-content-panel" id="panel-information" aria-labelledby="admin-page-title">

          <!-- Executive KPI Cards: the two peso figures large, the three counts under them -->
          <!-- MIS Visual Breakdown Grid -->
          <div class="grid-2col">
            <div class="admin-card">
              <div class="admin-card-header">
                <h2><i class="fas fa-chart-simple" aria-hidden="true"></i> Stock by category</h2>
              </div>
              <ul class="adm-bars">
                <li style="--v:35%;--c:var(--adm-orange)">
                  <img class="adm-bars__pic" src="../assets/images/admin/tumbler-bamboo-sm.png" alt="Bamboo tumbler" width="56" height="56" loading="lazy">
                  <span class="adm-bars__name">Drinkware (Tumblers, Flasks, Mugs)</span>
                  <span class="adm-bars__num">35% <small>2,410 units</small></span>
                  <span class="adm-bars__track"><i></i></span>
                </li>
                <li style="--v:45%;--c:var(--adm-navy)">
                  <img class="adm-bars__pic" src="../assets/images/admin/desk-organizers.png" alt="Bamboo desk organiser with a pen holder" width="56" height="56" loading="lazy">
                  <span class="adm-bars__name">Pen &amp; Paper (Bamboo Pens, Journals)</span>
                  <span class="adm-bars__num">45% <small>4,180 units</small></span>
                  <span class="adm-bars__track"><i></i></span>
                </li>
                <li style="--v:12%;--c:#ffa15c">
                  <img class="adm-bars__pic" src="../assets/images/admin/laptop-backpack.png" alt="Blue laptop bag with a tan strap" width="56" height="56" loading="lazy">
                  <span class="adm-bars__name">Bags &amp; Pouches (Totes, Backpacks)</span>
                  <span class="adm-bars__num">12% <small>1,390 units</small></span>
                  <span class="adm-bars__track"><i></i></span>
                </li>
                <li style="--v:8%;--c:#5f7cc4">
                  <img class="adm-bars__pic" src="../assets/images/admin/jackets-corporate-sm.png" alt="Corporate jackets" width="56" height="56" loading="lazy">
                  <span class="adm-bars__name">Apparel &amp; Tech Accessories (Jackets, Chargers)</span>
                  <span class="adm-bars__num">8% <small>830 units</small></span>
                  <span class="adm-bars__track"><i></i></span>
                </li>
              </ul>
            </div>

            <div class="admin-card">
              <div class="admin-card-header">
                <h2><i class="fas fa-warehouse" aria-hidden="true"></i> Warehouse capacity</h2>
              </div>
              <ul class="adm-wh">
                <li style="--v:78%">
                  <div class="adm-wh__name"><strong>Main Central Warehouse (WH-QC)</strong><span>Diliman, Quezon City</span></div>
                  <span class="badge-status badge-in-stock">Primary Facility (78% Cap.)</span>
                  <span class="adm-wh__meter"><i></i></span>
                </li>
                <li style="--v:42%">
                  <div class="adm-wh__name"><strong>Metro Manila Distribution Hub (WH-MM)</strong><span>FTI Complex, Taguig City</span></div>
                  <span class="badge-status badge-sent">Distribution Depot (42% Cap.)</span>
                  <span class="adm-wh__meter"><i></i></span>
                </li>
                <li style="--v:25%">
                  <div class="adm-wh__name"><strong>Visayas Regional Depot (WH-CEB)</strong><span>Mandaue City, Cebu</span></div>
                  <span class="badge-status badge-draft">Regional Satellite (25% Cap.)</span>
                  <span class="adm-wh__meter"><i></i></span>
                </li>
              </ul>
            </div>
          </div>

          <!-- Management Audit Trail & System Logs -->
          <div class="admin-card">
            <div class="admin-card-header">
              <h2><i class="fas fa-clipboard-list" aria-hidden="true"></i> Activity log and audit trail</h2>
            </div>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Timestamp</th>
                    <th>Module</th>
                    <th>Action</th>
                    <th>Operation Details</th>
                    <th>Operator</th>
                  </tr>
                </thead>
                <tbody id="audit-logs-table-body">
                  <!-- Rendered via admin-system.js -->
                </tbody>
              </table>
            </div>
          </div>

        </section>

        <!-- ============================================================
             2. INVENTORY SYSTEM
             ============================================================ -->
        <section class="tab-content-panel" id="panel-inventory" style="display:none;" aria-labelledby="admin-page-title">

          <div class="admin-card">
            <div class="admin-card-header">
              <h2><i class="fas fa-boxes-stacked" aria-hidden="true"></i> Stock across the warehouses</h2>

              <div class="admin-card-tools">
                <label class="adm-field adm-field--search">
                  <span class="adm-field__label">Search</span>
                  <input type="text" id="inv-search-input" class="admin-search-input" placeholder="SKU or item">
                </label>

                <label class="adm-field">
                  <span class="adm-field__label">Category</span>
                  <select id="inv-category-select" class="admin-select">
                    <option value="all">All Categories</option>
                    <option value="Accessories & Gadgets">Accessories &amp; Gadgets</option>
                    <option value="Apparel">Apparel</option>
                    <option value="Bags & Pouches">Bags &amp; Pouches</option>
                    <option value="Drinkware">Drinkware</option>
                    <option value="Pen & Paper">Pen &amp; Paper</option>
                    <option value="PU Leather">PU Leather</option>
                  </select>
                </label>

                <label class="adm-field">
                  <span class="adm-field__label">Status</span>
                  <select id="inv-status-select" class="admin-select">
                    <option value="all">All Statuses</option>
                    <option value="in-stock">In Stock</option>
                    <option value="low-stock">Low Stock (Alerts)</option>
                    <option value="out-of-stock">Out of Stock</option>
                  </select>
                </label>
              </div>
            </div>

            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>SKU</th>
                    <th>Product Description</th>
                    <th>Location</th>
                    <th class="num">On Hand</th>
                    <th class="num">Reserved</th>
                    <th class="num">Available</th>
                    <th class="num">Reorder Point</th>
                    <th>Status</th>
                    <th class="num">Asset Valuation</th>
                    <th class="num">Actions</th>
                  </tr>
                </thead>
                <tbody id="inventory-table-body">
                  <!-- Rendered via admin-system.js -->
                </tbody>
              </table>
            </div>
          </div>

          <!-- Stock Movement History Ledger -->
          <div class="admin-card">
            <div class="admin-card-header">
              <h2><i class="fas fa-history" aria-hidden="true"></i> Stock movement ledger</h2>
            </div>
            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Movement Ref</th>
                    <th>Type</th>
                    <th>Source / Ref</th>
                    <th>Product Name</th>
                    <th class="num">Qty Change</th>
                    <th>Warehouse</th>
                    <th>Logged Date</th>
                  </tr>
                </thead>
                <tbody id="movements-table-body">
                  <!-- Rendered via admin-system.js -->
                </tbody>
              </table>
            </div>
          </div>

        </section>

        <!-- ============================================================
             3. PURCHASING SYSTEM (PROCUREMENT & SUPPLIERS)
             ============================================================ -->
        <section class="tab-content-panel" id="panel-purchasing" style="display:none;" aria-labelledby="admin-page-title">

          <div class="admin-card">
            <div class="admin-card-header">
              <h2><i class="fas fa-file-invoice-dollar" aria-hidden="true"></i> Purchase orders</h2>

              <button type="button" class="btn-admin btn-admin-primary" onclick="AdminApp.openCreatePOModal()">
                <i class="fas fa-plus" aria-hidden="true"></i> Create purchase order
              </button>
            </div>

            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>PO Number</th>
                    <th>Supplier / Vendor</th>
                    <th>Order Date</th>
                    <th>Expected Delivery</th>
                    <th>PO Status</th>
                    <th>Payment</th>
                    <th class="num">Total Amount</th>
                    <th class="num">Goods Receipt</th>
                  </tr>
                </thead>
                <tbody id="purchasing-table-body">
                  <!-- Rendered via admin-system.js -->
                </tbody>
              </table>
            </div>
          </div>

          <!-- Supplier Directory -->
          <div class="admin-card">
            <div class="admin-card-header">
              <h2><i class="fas fa-building" aria-hidden="true"></i> Supplier directory</h2>
            </div>

            <div class="admin-table-wrap">
              <table class="admin-table">
                <thead>
                  <tr>
                    <th>Supplier Code</th>
                    <th>Company Name</th>
                    <th>Contact Representative</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Terms</th>
                    <th>Vendor Rating</th>
                  </tr>
                </thead>
                <tbody id="suppliers-table-body">
                  <!-- Rendered via admin-system.js -->
                </tbody>
              </table>
            </div>
          </div>

        </section>
    </div>
  </section>
</main>

  <!-- ============================================================
       MODAL 1: STOCK ADJUSTMENT
       ============================================================ -->
  <div class="admin-modal-overlay" id="modal-stock-adjust">
    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="adj-title">
      <div class="admin-modal-header">
        <h2 id="adj-title"><span class="adm-modal-icon"><i class="fas fa-sliders-h" aria-hidden="true"></i></span> Stock adjustment</h2>
        <button type="button" class="cart-drawer-close" onclick="AdminApp.closeStockAdjustModal()" aria-label="Close the stock adjustment">&times;</button>
      </div>
      <div class="admin-modal-body">
        <input type="hidden" id="adj-item-id">

        <div class="adm-modal-item">
          <div class="adm-modal-item__name" id="adj-item-name">Product Name</div>
          <div class="adm-modal-item__meta">
            Current On-Hand Stock: <strong id="adj-current-qty">0</strong> units
          </div>
        </div>

        <div class="form-group">
          <label for="adj-type">Adjustment Action</label>
          <select id="adj-type" class="admin-select">
            <option value="in">Stock In (Add pieces received)</option>
            <option value="out">Stock Out (Deduct pieces dispatched)</option>
            <option value="set">Set Exact Count (Physical audit overwrite)</option>
          </select>
        </div>

        <div class="form-group">
          <label for="adj-qty">Quantity</label>
          <input type="number" id="adj-qty" placeholder="e.g. 50" min="1">
        </div>

        <div class="form-group">
          <label for="adj-remarks">Audit Reason / Remarks</label>
          <textarea id="adj-remarks" rows="2" placeholder="e.g. Physical inventory reconciliation or damaged batch write-off"></textarea>
        </div>
        <p class="adm-form-error" id="adj-error" role="alert" hidden></p>
      </div>
      <div class="admin-modal-footer">
        <button type="button" class="btn-admin btn-admin-secondary" onclick="AdminApp.closeStockAdjustModal()">Cancel</button>
        <button type="button" class="btn-admin btn-admin-primary" onclick="AdminApp.submitStockAdjust()">
          <i class="fas fa-save" aria-hidden="true"></i> Save adjustment
        </button>
      </div>
    </div>
  </div>

  <!-- ============================================================
       MODAL 2: CREATE PURCHASE ORDER
       ============================================================ -->
  <div class="admin-modal-overlay" id="modal-create-po">
    <div class="admin-modal" role="dialog" aria-modal="true" aria-labelledby="po-title">
      <div class="admin-modal-header">
        <h2 id="po-title"><span class="adm-modal-icon"><i class="fas fa-cart-plus" aria-hidden="true"></i></span> Create purchase order</h2>
        <button type="button" class="cart-drawer-close" onclick="AdminApp.closeCreatePOModal()" aria-label="Close the purchase order form">&times;</button>
      </div>
      <div class="admin-modal-body">
        <div class="form-group">
          <label for="po-supplier-select">Select Supplier / Manufacturer</label>
          <select id="po-supplier-select" class="admin-select">
            <!-- Populated via JS -->
          </select>
        </div>

        <div class="form-group">
          <label for="po-warehouse-select">Receiving Destination Warehouse</label>
          <select id="po-warehouse-select" class="admin-select">
            <option value="WH-QC">Main Central Warehouse (WH-QC)</option>
            <option value="WH-MM">Metro Manila Distribution Hub (WH-MM)</option>
            <option value="WH-CEB">Visayas Regional Depot (WH-CEB)</option>
          </select>
        </div>

        <div class="form-group">
          <label for="po-item-name">Item Description</label>
          <input type="text" id="po-item-name" placeholder="e.g. 450ml Bamboo Tumbler Blanks">
        </div>

        <div class="grid-2col grid-2col--tight">
          <div class="form-group">
            <label for="po-item-qty">Order Quantity</label>
            <input type="number" id="po-item-qty" placeholder="e.g. 250" min="1">
          </div>
          <div class="form-group">
            <label for="po-item-cost">Unit Cost (₱)</label>
            <input type="number" id="po-item-cost" placeholder="e.g. 175.00" step="0.5" min="1">
          </div>
        </div>

        <div class="form-group">
          <label for="po-exp-date">Expected Delivery Date</label>
          <input type="date" id="po-exp-date">
        </div>
        <p class="adm-form-error" id="po-error" role="alert" hidden></p>
      </div>
      <div class="admin-modal-footer">
        <button type="button" class="btn-admin btn-admin-secondary" onclick="AdminApp.closeCreatePOModal()">Cancel</button>
        <button type="button" class="btn-admin btn-admin-primary" onclick="AdminApp.submitCreatePO()">
          <i class="fas fa-paper-plane" aria-hidden="true"></i> Issue purchase order
        </button>
      </div>
    </div>
  </div>


<?php include __DIR__ . '/../includes/admin-footer.php'; ?>
