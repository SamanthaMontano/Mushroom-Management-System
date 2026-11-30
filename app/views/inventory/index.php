<div class="page-header">
    <div><h3>Inventory</h3><p>Raw materials and finished mushroom products.</p></div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#rawTab" type="button">Raw Products / Materials</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#finishedTab" type="button">Finished Products</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#adjustmentsTab" type="button">Adjustment History</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="rawTab">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <input type="search" class="form-control inventory-search" style="max-width:280px" placeholder="Search raw inventory" data-target="#rawTable">
            <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> Add Raw Item</button>
        </div>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle" id="rawTable"><thead><tr><th>Item</th><th>Category</th><th>Available</th><th>Unit</th><th>Date Added</th><th>Expiration</th><th>Status</th><th></th></tr></thead><tbody>
        <?php if (empty($items)): ?><tr><td colspan="8" class="text-center text-muted py-4">No raw inventory items.</td></tr><?php endif; ?>
        <?php foreach ($items as $i): ?><tr>
            <td class="fw-semibold"><?= e($i['item_name']) ?></td><td><?= e($i['category']) ?></td><td><?= number_format($i['quantity'],2) ?></td><td><?= e($i['unit']) ?></td><td><?= niceDate(substr($i['created_at'],0,10)) ?></td><td><?= niceDate($i['expiration_date']) ?></td><td><?= statusBadge($i['status']) ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= $i['inventory_id'] ?>"><i class="bi bi-pencil"></i></button><form action="<?= BASE_URL ?>/inventory/delete/<?= $i['inventory_id'] ?>" method="POST" class="d-inline confirm-delete"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="tab-pane fade" id="finishedTab">
        <div class="d-flex justify-content-end mb-2"><input type="search" class="form-control inventory-search" style="max-width:280px" placeholder="Search finished products" data-target="#finishedTable"></div>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle" id="finishedTable"><thead><tr><th>Product</th><th>Available</th><th>Unit</th><th>Production Date</th><th>Expiration</th><th>Status</th><th></th></tr></thead><tbody>
        <?php if (empty($finished)): ?><tr><td colspan="7" class="text-center text-muted py-4">No finished products.</td></tr><?php endif; ?>
        <?php foreach ($finished as $f): ?><tr>
            <td class="fw-semibold"><?= e($f['product_name']) ?></td><td><?= number_format($f['quantity'],2) ?></td><td><?= e($f['unit']) ?></td><td><?= niceDate($f['production_date']) ?></td><td><?= niceDate($f['expiration_date']) ?></td><td><?= statusBadge($f['status']) ?></td>
            <td class="text-end"><button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#finishedEdit<?= $f['finished_id'] ?>"><i class="bi bi-pencil"></i></button><form action="<?= BASE_URL ?>/inventory/finishedDelete/<?= $f['finished_id'] ?>" method="POST" class="d-inline confirm-delete"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></td>
        </tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="tab-pane fade" id="adjustmentsTab">
        <div class="card-panel table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Date</th><th>Type</th><th>Item</th><th>Change</th><th>Adjustment</th><th>Adjusted By</th><th>Notes</th></tr></thead><tbody>
        <?php foreach ($adjustments as $a): ?><tr><td><?= niceDate($a['created_at'],'M d, Y h:i A') ?></td><td><?= e($a['inventory_type']) ?></td><td><?= e($a['item_name']) ?></td><td class="<?= $a['quantity_change']<0?'text-danger':'text-success' ?> fw-semibold"><?= number_format($a['quantity_change'],2) ?> <?= e($a['unit']) ?></td><td><?= e($a['adjustment_type']) ?></td><td><?= e($a['adjusted_name'] ?? '—') ?></td><td><?= e($a['notes']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
</div>

<?php foreach ($items as $i): ?>
<div class="modal fade" id="editModal<?= $i['inventory_id'] ?>" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/update/<?= $i['inventory_id'] ?>" method="POST"><div class="modal-header"><h5 class="modal-title">Edit Raw Item</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Item Name</label><input name="item_name" class="form-control" value="<?= e($i['item_name']) ?>" required></div><div class="col-md-6"><label class="form-label">Category</label><select name="category" class="form-select"><?php foreach (['Substrate','Spawn','Packaging','Equipment','Supplies','Other'] as $c): ?><option <?= $c==$i['category']?'selected':'' ?>><?= $c ?></option><?php endforeach; ?></select></div>
<div class="col-md-4"><label class="form-label">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control" value="<?= e($i['quantity']) ?>" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" class="form-control" value="<?= e($i['unit']) ?>" required></div><div class="col-md-4"><label class="form-label">Reorder Level</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="<?= e($i['reorder_level']) ?>"></div>
<div class="col-md-6"><label class="form-label">Expiration Date</label><input type="date" name="expiration_date" class="form-control" value="<?= e($i['expiration_date']) ?>"></div><div class="col-md-6"><label class="form-label">Last Restocked</label><input type="date" name="last_restocked" class="form-control" value="<?= e($i['last_restocked']) ?>"></div>
<div class="col-md-6"><label class="form-label">Unit Cost</label><input type="number" step="0.01" name="unit_cost" class="form-control" value="<?= e($i['unit_cost']) ?>"></div><div class="col-md-6"><label class="form-label">Supplier</label><input name="supplier" class="form-control" value="<?= e($i['supplier']) ?>"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save</button></div></form></div></div>
<?php endforeach; ?>

<?php foreach ($finished as $f): ?>
<div class="modal fade" id="finishedEdit<?= $f['finished_id'] ?>" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/finishedUpdate/<?= $f['finished_id'] ?>" method="POST"><div class="modal-header"><h5 class="modal-title">Edit Finished Product</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Product Name</label><input name="product_name" class="form-control" value="<?= e($f['product_name']) ?>" required></div><div class="col-md-6"><label class="form-label">Unit</label><input name="unit" class="form-control" value="<?= e($f['unit']) ?>" required></div><div class="col-md-4"><label class="form-label">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control" value="<?= e($f['quantity']) ?>" required></div><div class="col-md-4"><label class="form-label">Reorder Level</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="<?= e($f['reorder_level']) ?>"></div><div class="col-md-4"><label class="form-label">Production Date</label><input type="date" name="production_date" class="form-control" value="<?= e($f['production_date']) ?>"></div><div class="col-12"><label class="form-label">Expiration Date</label><input type="date" name="expiration_date" class="form-control" value="<?= e($f['expiration_date']) ?>"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save</button></div></form></div></div>
<?php endforeach; ?>

<div class="modal fade" id="addModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" action="<?= BASE_URL ?>/inventory/store" method="POST"><div class="modal-header"><h5 class="modal-title">Add Raw Inventory Item</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Item Name</label><input name="item_name" class="form-control" required></div><div class="col-md-6"><label class="form-label">Category</label><select name="category" class="form-select"><option>Substrate</option><option>Spawn</option><option>Packaging</option><option>Equipment</option><option>Supplies</option><option>Other</option></select></div><div class="col-md-4"><label class="form-label">Quantity</label><input type="number" step="0.01" name="quantity" class="form-control" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" class="form-control" value="kg" required></div><div class="col-md-4"><label class="form-label">Reorder</label><input type="number" step="0.01" name="reorder_level" class="form-control" value="0"></div><div class="col-md-6"><label class="form-label">Expiration</label><input type="date" name="expiration_date" class="form-control"></div><div class="col-md-6"><label class="form-label">Restocked</label><input type="date" name="last_restocked" class="form-control" value="<?= date('Y-m-d') ?>"></div><div class="col-md-6"><label class="form-label">Unit Cost</label><input type="number" step="0.01" name="unit_cost" class="form-control" value="0"></div><div class="col-md-6"><label class="form-label">Supplier</label><input name="supplier" class="form-control"></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Add Item</button></div></form></div></div>
