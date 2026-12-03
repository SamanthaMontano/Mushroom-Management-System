<div class="page-header">
    <div><h3>Overall Inventory</h3><p>Stock, product sales, and delivery activity in one place.</p></div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#overviewTab" type="button">Overview</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rawTab" type="button">Raw Products / Materials</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#finishedTab" type="button">Finished Products</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#salesTab" type="button">Sales</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#deliveryTab" type="button">Delivery</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#adjustmentsTab" type="button">Adjustment History</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="overviewTab">
        <div class="row g-3 mb-3">
            <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon stat-icon--green"><i data-lucide="boxes"></i></div><div class="stat-value"><?= count($items) ?></div><div class="stat-label">Raw inventory items</div></div></div>
            <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon stat-icon--amber"><i data-lucide="package-check"></i></div><div class="stat-value"><?= count($finished) ?></div><div class="stat-label">Finished products</div></div></div>
            <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon stat-icon--indigo"><i data-lucide="banknote"></i></div><div class="stat-value"><?= peso($salesFinancialOverview['total_sales']) ?></div><div class="stat-label">Total sales</div></div></div>
            <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon stat-icon--yellow"><i data-lucide="truck"></i></div><div class="stat-value"><?= count(array_filter($deliveries, static function ($delivery) { return in_array($delivery['delivery_status'], ['Pending', 'For Delivery'], true); })) ?></div><div class="stat-label">Open deliveries</div></div></div>
        </div>
        <div class="owner-metrics mb-3" aria-label="Sales payment overview">
            <div class="owner-metric"><span>Paid sales (money in)</span><strong><?= peso($salesFinancialOverview['paid_sales']) ?></strong></div>
            <div class="owner-metric"><span>Sales on pending / partial invoices</span><strong><?= peso($salesFinancialOverview['unpaid_sales']) ?></strong></div>
        </div>
        <?php $productSalesSummary = array_column($productSalesOverview, null, 'product_group'); ?>
        <div class="row g-3 mb-3">
            <?php foreach (['Fruiting Bags', 'Oyster Mushroom'] as $productGroup): $productSales = $productSalesSummary[$productGroup] ?? []; ?>
                <div class="col-md-6"><div class="owner-metric h-100"><span><?= e($productGroup) ?> sold</span><strong><?= peso($productSales['total_sales'] ?? 0) ?></strong><small><?= number_format((float) ($productSales['quantity_sold'] ?? 0), 2) ?> quantity · <?= (int) ($productSales['transaction_count'] ?? 0) ?> transactions</small></div></div>
            <?php endforeach; ?>
        </div>
        <div class="card-panel">
            <div class="dashboard-section-heading"><h6>Current finished stock</h6><button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="tab" data-bs-target="#finishedTab">View finished products</button></div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Product</th><th>Available</th><th>Unit</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if (empty($finished)): ?><tr><td colspan="4" class="text-center text-muted py-4">No finished products.</td></tr><?php endif; ?>
                    <?php foreach ($finished as $f): ?><tr><td class="fw-semibold"><?= e($f['product_name']) ?></td><td><?= number_format((float) $f['quantity'], 2) ?></td><td><?= e($f['unit']) ?></td><td><?= statusBadge($f['status']) ?></td></tr><?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="tab-pane fade" id="rawTab">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <input type="search" class="form-control inventory-search" style="max-width:280px" placeholder="Search raw inventory" data-target="#rawTable">
            <?php if ($isOwner): ?><button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Add Raw Item</button><?php endif; ?>
        </div>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle" id="rawTable"><thead><tr><th>Item</th><th>Category</th><th>Available</th><th>Unit</th><th>Date Added</th><th>Expiration</th><th>Status</th><th></th></tr></thead><tbody>
        <?php if (empty($items)): ?><tr><td colspan="8" class="text-center text-muted py-4">No raw inventory items.</td></tr><?php endif; ?>
        <?php foreach ($items as $i): ?><tr>
            <td class="fw-semibold"><?= e($i['item_name']) ?></td><td><?= e($i['category']) ?></td><td><?= number_format($i['quantity'],2) ?></td><td><?= e($i['unit']) ?></td><td><?= niceDate(substr($i['created_at'],0,10)) ?></td><td><?= niceDate($i['expiration_date']) ?></td><td><?= statusBadge($i['status']) ?></td>
            <td class="text-end"><?php if ($isOwner): ?><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= $i['inventory_id'] ?>"><i class="bi bi-pencil"></i></button><form action="<?= BASE_URL ?>/inventory/delete/<?= $i['inventory_id'] ?>" method="POST" class="d-inline confirm-delete"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="tab-pane fade" id="finishedTab">
        <div class="d-flex justify-content-end mb-2"><input type="search" class="form-control inventory-search" style="max-width:280px" placeholder="Search finished products" data-target="#finishedTable"></div>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle" id="finishedTable"><thead><tr><th>Product</th><th>Available</th><th>Unit</th><th>Production Date</th><th>Expiration</th><th>Status</th><th></th></tr></thead><tbody>
        <?php if (empty($finished)): ?><tr><td colspan="7" class="text-center text-muted py-4">No finished products.</td></tr><?php endif; ?>
        <?php foreach ($finished as $f): ?><tr>
            <td class="fw-semibold"><?= e($f['product_name']) ?></td><td><?= number_format($f['quantity'],2) ?></td><td><?= e($f['unit']) ?></td><td><?= niceDate($f['production_date']) ?></td><td><?= niceDate($f['expiration_date']) ?></td><td><?= statusBadge($f['status']) ?></td>
            <td class="text-end"><?php if ($isOwner): ?><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#finishedEdit<?= $f['finished_id'] ?>"><i class="bi bi-pencil"></i></button><form action="<?= BASE_URL ?>/inventory/finishedDelete/<?= $f['finished_id'] ?>" method="POST" class="d-inline confirm-delete"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="tab-pane fade" id="salesTab">
        <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
            <p class="text-muted mb-0">Paid invoices are counted as money received. Partial payments are not tracked separately.</p>
            <label class="d-flex align-items-center gap-2 text-nowrap">Sort
                <select class="form-select form-select-sm" id="overallSalesSort" aria-label="Sort sales">
                    <option value="date-desc">Newest first</option>
                    <option value="date-asc">Oldest first</option>
                    <option value="revenue-desc">Highest total</option>
                    <option value="product-asc">Product A–Z</option>
                </select>
            </label>
        </div>
        <div class="card-panel table-responsive">
            <table class="table table-hover align-middle" id="overallSalesTable"><thead><tr><th>Invoice</th><th>Date</th><th>Product</th><th>Quantity</th><th>Total</th><th>Payment</th><th>Sold By</th></tr></thead><tbody>
                <?php if (empty($sales)): ?><tr><td colspan="7" class="text-center text-muted py-4">No sales recorded.</td></tr><?php endif; ?>
                <?php foreach ($sales as $s): ?>
                    <tr data-date="<?= e($s['sale_date']) ?>" data-revenue="<?= (float) $s['total_amount'] ?>" data-product="<?= e(strtolower($s['product_name'])) ?>">
                        <td class="fw-semibold"><?= e($s['invoice_no']) ?></td><td><?= niceDate($s['sale_date']) ?></td><td><?= e($s['product_name']) ?></td><td><?= number_format((float) $s['quantity'], 2) ?> <?= e($s['unit']) ?></td><td><?= peso($s['total_amount']) ?></td><td><?= statusBadge($s['payment_status']) ?></td><td><?= e($s['seller_name'] ?? '—') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
    <div class="tab-pane fade" id="deliveryTab">
        <div class="card-panel table-responsive">
            <table class="table table-hover align-middle"><thead><tr><th>Invoice</th><th>Customer</th><th>Product</th><th>Method</th><th>Date</th><th>Status</th></tr></thead><tbody>
                <?php if (empty($deliveries)): ?><tr><td colspan="6" class="text-center text-muted py-4">No delivery records.</td><?php endif; ?>
                <?php foreach ($deliveries as $d): ?><tr>
                    <td class="fw-semibold"><?= e($d['invoice_no']) ?></td><td><?= e($d['customer_name']) ?></td><td><?= e($d['product_name']) ?></td><td><?= e($d['delivery_method']) ?></td>
                    <td><?= niceDate($d['delivery_method'] === 'Pick up by the customer' ? $d['pickup_date'] : $d['delivery_date']) ?></td><td><?= statusBadge($d['delivery_status']) ?></td>
                </tr><?php endforeach; ?>
            </tbody></table>
        </div>
    </div>
    <div class="tab-pane fade" id="adjustmentsTab">
        <div class="card-panel table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Date</th><th>Type</th><th>Item</th><th>Change</th><th>Adjustment</th><th>Adjusted By</th><th>Notes</th></tr></thead><tbody>
        <?php foreach ($adjustments as $a): ?><tr><td><?= niceDate($a['created_at'],'M d, Y h:i A') ?></td><td><?= e($a['inventory_type']) ?></td><td><?= e($a['item_name']) ?></td><td class="<?= $a['quantity_change']<0?'text-danger':'text-success' ?> fw-semibold"><?= number_format($a['quantity_change'],2) ?> <?= e($a['unit']) ?></td><td><?= e($a['adjustment_type']) ?></td><td><?= e($a['adjusted_name'] ?? '—') ?></td><td><?= e($a['notes']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
</div>

<?php if ($isOwner): foreach ($items as $i): ?>
<div class="modal fade" id="editModal<?= $i['inventory_id'] ?>" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/update/<?= $i['inventory_id'] ?>" method="POST"><div class="modal-header"><h5 class="modal-title">Edit Raw Item</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Item Name</label><input name="item_name" class="form-control" value="<?= e($i['item_name']) ?>" required></div><div class="col-md-6"><label class="form-label">Category</label><select name="category" class="form-select"><?php foreach (['Substrate','Spawn','Packaging','Equipment','Supplies','Other'] as $c): ?><option <?= $c==$i['category']?'selected':'' ?>><?= $c ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control" value="<?= e($i['quantity']) ?>" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" class="form-control" value="<?= e($i['unit']) ?>" required></div><div class="col-md-4"><label class="form-label">Reorder Level</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="<?= e($i['reorder_level']) ?>"></div>
<div class="col-md-6"><label class="form-label">Expiration Date</label><input type="date" name="expiration_date" class="form-control" value="<?= e($i['expiration_date']) ?>"></div><div class="col-md-6"><label class="form-label">Last Restocked</label><input type="date" name="last_restocked" class="form-control" value="<?= e($i['last_restocked']) ?>"></div>
<div class="col-md-6"><label class="form-label">Unit Cost</label><input type="number" step="0.01" name="unit_cost" class="form-control" value="<?= e($i['unit_cost']) ?>"></div><div class="col-md-6"><label class="form-label">Supplier</label><input name="supplier" class="form-control" value="<?= e($i['supplier']) ?>"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save</button></div></form></div></div>
<?php endforeach; endif; ?>

<?php if ($isOwner): foreach ($finished as $f): ?>
<div class="modal fade" id="finishedEdit<?= $f['finished_id'] ?>" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/finishedUpdate/<?= $f['finished_id'] ?>" method="POST"><div class="modal-header"><h5 class="modal-title">Edit Finished Product</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Product Name</label><input name="product_name" class="form-control" value="<?= e($f['product_name']) ?>" required></div><div class="col-md-6"><label class="form-label">Unit</label><input name="unit" class="form-control" value="<?= e($f['unit']) ?>" required></div><div class="col-md-4"><label class="form-label">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control" value="<?= e($f['quantity']) ?>" required></div><div class="col-md-4"><label class="form-label">Reorder Level</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="<?= e($f['reorder_level']) ?>"></div><div class="col-md-4"><label class="form-label">Production Date</label><input type="date" name="production_date" class="form-control" value="<?= e($f['production_date']) ?>"></div><div class="col-12"><label class="form-label">Expiration Date</label><input type="date" name="expiration_date" class="form-control" value="<?= e($f['expiration_date']) ?>"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save</button></div></form></div></div>
<?php endforeach; endif; ?>

<?php if ($isOwner): ?>
<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/store" method="POST"><div class="modal-header"><h5 class="modal-title">Add Raw Inventory Item</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Item Name</label><input name="item_name" class="form-control" required></div><div class="col-md-6"><label class="form-label">Category</label><select name="category" class="form-select"><option>Substrate</option><option>Spawn</option><option>Packaging</option><option>Equipment</option><option>Supplies</option><option>Other</option></select></div><div class="col-md-4"><label class="form-label">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" class="form-control" value="kg" required></div><div class="col-md-4"><label class="form-label">Reorder</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="0"></div><div class="col-md-6"><label class="form-label">Expiration</label><input type="date" name="expiration_date" class="form-control"></div><div class="col-md-6"><label class="form-label">Restocked</label><input type="date" name="last_restocked" class="form-control" value="<?= date('Y-m-d') ?>"></div><div class="col-md-6"><label class="form-label">Unit Cost</label><input type="number" step="0.01" name="unit_cost" class="form-control" value="0"></div><div class="col-md-6"><label class="form-label">Supplier</label><input name="supplier" class="form-control"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Add Item</button></div></form></div></div>
<?php endif; ?>
