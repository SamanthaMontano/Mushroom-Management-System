<div class="white-text-page inventory-page">
<div class="page-header">
    <div><h3>Overall Inventory</h3><p>Raw materials and finished-product stock.</p></div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#overviewTab" type="button">Overview</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#rawTab" type="button">Raw Inventory</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#finishedTab" type="button">Finished Products</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#adjustmentsTab" type="button">Adjustment History</button></li>
</ul>

<p class="inventory-help" role="note">
    Quantities show stock currently on hand. Low stock means the amount is at or below its reorder level.
    In Adjustment History, <strong>+</strong> means stock was added and <strong>−</strong> means stock was removed.
</p>

<div class="tab-content">
    <div class="tab-pane fade show active" id="overviewTab">
        <div class="row g-3 mb-3">
            <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon stat-icon--green"><i data-lucide="boxes"></i></div><div class="stat-value"><?= count($items) ?></div><div class="stat-label">Raw inventory items</div></div></div>
            <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon stat-icon--amber"><i data-lucide="package-check"></i></div><div class="stat-value"><?= count($finished) ?></div><div class="stat-label">Finished products</div></div></div>
            <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon stat-icon--yellow"><i data-lucide="triangle-alert"></i></div><div class="stat-value"><?= $stockCounts['raw_low'] + $stockCounts['finished_low'] ?> <small class="d-block">Raw <?= $stockCounts['raw_low'] ?> · Finished <?= $stockCounts['finished_low'] ?></small></div><div class="stat-label">Low stock</div></div></div>
            <div class="col-6 col-xl-3"><div class="stat-card"><div class="stat-icon stat-icon--red"><i data-lucide="circle-alert"></i></div><div class="stat-value"><?= $stockCounts['raw_out'] + $stockCounts['finished_out'] ?> <small class="d-block">Raw <?= $stockCounts['raw_out'] ?> · Finished <?= $stockCounts['finished_out'] ?></small></div><div class="stat-label">Out of stock</div></div></div>
        </div>
        <div class="card-panel">
            <div class="dashboard-section-heading">
                <div>
                    <h6 class="mb-1">Current finished stock</h6>
                    <p class="small text-muted mb-0">Sellable product quantities currently on hand.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Product</th><th>Quantity on hand</th><th>Stock status</th><?php if ($isOwner): ?><th>Actions</th><?php endif; ?></tr></thead>
                    <tbody>
                    <?php if (empty($finished)): ?><tr><td colspan="<?= $isOwner ? 4 : 3 ?>" class="text-center text-muted py-4"><div class="fw-semibold">No finished stock yet.</div><div class="small">Save an accepted harvest to add a product here.</div></td></tr><?php endif; ?>
                    <?php foreach ($finished as $f): ?><tr>
                        <td class="fw-semibold"><?= e($f['product_name']) ?></td>
                        <td><?= number_format((float) $f['quantity'], 2) ?> <?= e($f['unit']) ?></td>
                        <td><?= statusBadge($f['status']) ?></td>
                        <?php if ($isOwner): ?><td><button class="btn btn-sm btn-outline-secondary" title="Edit finished product" aria-label="Edit <?= e($f['product_name']) ?>" data-bs-toggle="modal" data-bs-target="#finishedEdit<?= $f['finished_id'] ?>"><i class="bi bi-pencil"></i> Edit</button></td><?php endif; ?>
                    </tr><?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="tab-pane fade" id="rawTab">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <input type="search" class="form-control inventory-search" style="max-width:280px" placeholder="Search name, category, or status" aria-label="Search raw inventory by name, category, or status" data-target="#rawTable">
            <?php if ($isOwner): ?><button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Add Raw Item</button><?php endif; ?>
        </div>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle" id="rawTable"><thead><tr><th>Item</th><th>Category</th><th>Available</th><th>Unit</th><th>Date Added</th><th>Expiration</th><th>Status</th><th></th></tr></thead><tbody>
        <?php if (empty($items)): ?><tr><td colspan="8" class="text-center text-muted py-4">No raw inventory items.</td></tr><?php endif; ?>
        <?php foreach ($items as $i): ?><tr>
            <td class="fw-semibold"><?= e($i['item_name']) ?></td><td><?= e($i['category']) ?></td><td><?= number_format($i['quantity'],2) ?></td><td><?= e($i['unit']) ?></td><td><?= niceDate(substr($i['created_at'],0,10)) ?></td><td><?= niceDate($i['expiration_date']) ?></td><td><?= statusBadge($i['status']) ?></td>
            <td class="text-end"><?php if ($isOwner): ?><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= $i['inventory_id'] ?>"><i class="bi bi-pencil"></i></button><form action="<?= BASE_URL ?>/inventory/delete/<?= $i['inventory_id'] ?>" method="POST" class="d-inline confirm-delete"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form><?php endif; ?></td>
        </tr><?php endforeach; ?>
        <tr class="inventory-search-empty" hidden><td colspan="8" class="text-center text-muted py-4">No raw items match that search.</td></tr>
        </tbody></table></div>
    </div>
    <div class="tab-pane fade" id="finishedTab">
        <p class="inventory-help inventory-finished-note" role="note">Accepted harvests add stock; sales reduce it. Edit quantity to set the total on hand. Completing processing does not change stock.</p>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle" id="finishedTable"><thead><tr><th>Product</th><th>Quantity on hand</th><th>Unit</th><th>Dates</th><th>Status</th><?php if ($isOwner): ?><th>Actions</th><?php endif; ?></tr></thead><tbody>
        <?php if (empty($finished)): ?><tr><td colspan="<?= $isOwner ? 6 : 5 ?>" class="text-center text-muted py-4"><div class="fw-semibold">No finished products yet.</div><div class="small">Save an accepted harvest to create a finished-stock entry.</div></td></tr><?php endif; ?>
        <?php foreach ($finished as $f): ?><tr>
            <td class="fw-semibold"><?= e($f['product_name']) ?></td><td><?= number_format($f['quantity'],2) ?></td><td><?= e($f['unit']) ?></td><td><div class="small"><span class="text-muted">Produced:</span> <?= niceDate($f['production_date']) ?></div><div class="small"><span class="text-muted">Expires:</span> <?= niceDate($f['expiration_date']) ?></div></td><td><?= statusBadge($f['status']) ?></td>
            <?php if ($isOwner): ?><td class="text-end text-nowrap"><button class="btn btn-sm btn-outline-secondary" title="Edit finished product" aria-label="Edit <?= e($f['product_name']) ?>" data-bs-toggle="modal" data-bs-target="#finishedEdit<?= $f['finished_id'] ?>"><i class="bi bi-pencil"></i></button> <form action="<?= BASE_URL ?>/inventory/finishedDelete/<?= $f['finished_id'] ?>" method="POST" class="d-inline confirm-delete"><button class="btn btn-sm btn-outline-danger" title="Delete finished product" aria-label="Delete <?= e($f['product_name']) ?>"><i class="bi bi-trash"></i></button></form></td><?php endif; ?>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="tab-pane fade" id="adjustmentsTab">
        <div class="card-panel table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Date</th><th>Type</th><th>Item</th><th>Change</th><th>Adjustment</th><th>Adjusted By</th><th>Notes</th></tr></thead><tbody>
        <?php if (empty($adjustments)): ?><tr><td colspan="7" class="text-center text-muted py-4">No inventory adjustments recorded.</td></tr><?php endif; ?>
        <?php foreach ($adjustments as $a):
            $change = (float) $a['quantity_change'];
            $changeLabel = ($change > 0 ? '+' : '') . number_format($change, 2);
        ?><tr><td><?= niceDate($a['created_at'],'M d, Y h:i A') ?></td><td><?= e($a['inventory_type']) ?></td><td><?= e($a['item_name']) ?></td><td class="<?= $change<0?'text-danger':'text-success' ?> fw-semibold"><?= $changeLabel ?> <?= e($a['unit']) ?></td><td><?= e($a['adjustment_type']) ?></td><td><?= e($a['adjusted_name'] ?? '—') ?></td><td><?= e($a['notes']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
</div>

 </div>

<?php if ($isOwner): foreach ($items as $i): ?>
<div class="modal fade" id="editModal<?= $i['inventory_id'] ?>" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/update/<?= $i['inventory_id'] ?>" method="POST"><div class="modal-header"><h5 class="modal-title">Edit Raw Item</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Item Name</label><input name="item_name" class="form-control" value="<?= e($i['item_name']) ?>" required></div><div class="col-md-6"><label class="form-label">Category</label><select name="category" class="form-select"><?php foreach (['Substrate','Spawn','Packaging','Equipment','Supplies','Other'] as $c): ?><option <?= $c==$i['category']?'selected':'' ?>><?= $c ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Quantity</label><input type="number" min="0" step="0.01" name="quantity" class="form-control" value="<?= e($i['quantity']) ?>" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" class="form-control" value="<?= e($i['unit']) ?>" required></div><div class="col-md-4"><label class="form-label">Reorder Level</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="<?= e($i['reorder_level']) ?>"></div>
<div class="col-md-6"><label class="form-label">Expiration Date</label><input type="date" name="expiration_date" class="form-control" value="<?= e($i['expiration_date']) ?>"></div><div class="col-md-6"><label class="form-label">Last Restocked</label><input type="date" name="last_restocked" class="form-control" value="<?= e($i['last_restocked']) ?>"></div>
<div class="col-md-6"><label class="form-label">Unit Cost</label><input type="number" step="0.01" name="unit_cost" class="form-control" value="<?= e($i['unit_cost']) ?>"></div><div class="col-md-6"><label class="form-label">Supplier</label><input name="supplier" class="form-control" value="<?= e($i['supplier']) ?>"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save</button></div></form></div></div>
<?php endforeach; endif; ?>

<?php if ($isOwner): foreach ($finished as $f): ?>
<div class="modal fade" id="finishedEdit<?= $f['finished_id'] ?>" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/finishedUpdate/<?= $f['finished_id'] ?>" method="POST"><div class="modal-header"><h5 class="modal-title">Edit Finished Product</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Product Name</label><input name="product_name" class="form-control" value="<?= e($f['product_name']) ?>" required></div><div class="col-md-6"><label class="form-label">Unit</label><input name="unit" class="form-control" value="<?= e($f['unit']) ?>" required></div><div class="col-md-4"><label class="form-label">Quantity on hand</label><input type="number" min="0" step="0.01" name="quantity" class="form-control" value="<?= e($f['quantity']) ?>" aria-describedby="finishedQuantityHelp<?= $f['finished_id'] ?>" required><div class="form-text" id="finishedQuantityHelp<?= $f['finished_id'] ?>">Enter the new total currently in stock, not the amount being added.</div></div><div class="col-md-4"><label class="form-label">Reorder Level</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="<?= e($f['reorder_level']) ?>"></div><div class="col-md-4"><label class="form-label">Production Date</label><input type="date" name="production_date" class="form-control" value="<?= e($f['production_date']) ?>"></div><div class="col-12"><label class="form-label">Expiration Date</label><input type="date" name="expiration_date" class="form-control" value="<?= e($f['expiration_date']) ?>"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save</button></div></form></div></div>
<?php endforeach; endif; ?>

<?php if ($isOwner): ?>
<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/store" method="POST"><div class="modal-header"><h5 class="modal-title">Add Raw Inventory Item</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Item Name</label><input name="item_name" class="form-control" required></div><div class="col-md-6"><label class="form-label">Category</label><select name="category" class="form-select"><option>Substrate</option><option>Spawn</option><option>Packaging</option><option>Equipment</option><option>Supplies</option><option>Other</option></select></div><div class="col-md-4"><label class="form-label">Quantity</label><input type="number" min="0" step="0.01" name="quantity" class="form-control" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" class="form-control" value="kg" required></div><div class="col-md-4"><label class="form-label">Reorder</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="0"></div><div class="col-md-6"><label class="form-label">Expiration</label><input type="date" name="expiration_date" class="form-control"></div><div class="col-md-6"><label class="form-label">Restocked</label><input type="date" name="last_restocked" class="form-control" value="<?= date('Y-m-d') ?>"></div><div class="col-md-6"><label class="form-label">Unit Cost</label><input type="number" step="0.01" name="unit_cost" class="form-control" value="0"></div><div class="col-md-6"><label class="form-label">Supplier</label><input name="supplier" class="form-control"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Add Item</button></div></form></div></div>
<?php endif; ?>
