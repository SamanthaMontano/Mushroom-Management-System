<div class="page-header">
    <div><h3>Quality &amp; Losses</h3><p>Rejected products, customer returns, and farm loss history.</p></div>
</div>

<div class="alert alert-info" role="status">
    Harvest records graded Reject appear here automatically. Use manual rejection entry only for rejects that are not already recorded against a harvest.
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#rejectedTab" type="button">Rejected Products</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#returnsTab" type="button">Customer Returns</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#lossesTab" type="button">Farm Losses</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="rejectedTab">
        <div class="d-flex justify-content-end mb-2"><button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#rejectModal"><i class="bi bi-plus-lg"></i> Record Other Rejection</button></div>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Product</th><th>Quantity</th><th>Date</th><th>Reason</th><th>Recorded By</th><th>Remarks</th></tr></thead><tbody>
        <?php if (empty($rejected)): ?><tr><td colspan="6" class="text-center text-muted py-4">No rejected products.</td></tr><?php endif; ?>
        <?php foreach ($rejected as $r): ?><tr><td class="fw-semibold"><?= e($r['product_name']) ?></td><td><?= number_format($r['quantity'],2) ?> <?= e($r['unit']) ?></td><td><?= niceDate($r['date_rejected']) ?></td><td><?= e($r['reason']) ?></td><td><?= e($r['recorder'] ?? '—') ?></td><td><?= e($r['remarks']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="tab-pane fade" id="returnsTab">
        <div class="d-flex justify-content-end mb-2"><button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#returnModal"><i class="bi bi-plus-lg"></i> Record Return</button></div>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Customer</th><th>Invoice</th><th>Product</th><th>Qty</th><th>Returned</th><th>Inspection</th><th>Action</th><th>Remarks</th></tr></thead><tbody>
        <?php if (empty($returns)): ?><tr><td colspan="8" class="text-center text-muted py-4">No customer returns.</td></tr><?php endif; ?>
        <?php foreach ($returns as $r): ?><tr><td class="fw-semibold"><?= e($r['customer_name']) ?></td><td><?= e($r['invoice_no'] ?? '—') ?></td><td><?= e($r['product_name']) ?></td><td><?= number_format($r['quantity'],2) ?> <?= e($r['unit']) ?></td><td><?= niceDate($r['date_returned']) ?></td><td><?= statusBadge($r['inspection_status']) ?></td><td><?= e($r['action_taken']) ?></td><td><?= e($r['remarks']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
    <div class="tab-pane fade" id="lossesTab">
        <div class="d-flex justify-content-end mb-2"><button class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#lossModal"><i class="bi bi-plus-lg"></i> Record Loss</button></div>
        <div class="card-panel table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Item</th><th>Quantity</th><th>Date</th><th>Category</th><th>Reason</th><th>Recorded By</th><th>Remarks</th></tr></thead><tbody>
        <?php if (empty($losses)): ?><tr><td colspan="7" class="text-center text-muted py-4">No farm losses recorded.</td></tr><?php endif; ?>
        <?php foreach ($losses as $l): ?><tr><td class="fw-semibold"><?= e($l['item_name']) ?></td><td><?= number_format($l['quantity'],2) ?> <?= e($l['unit']) ?></td><td><?= niceDate($l['date_lost']) ?></td><td><?= e($l['category']) ?></td><td><?= e($l['reason']) ?></td><td><?= e($l['recorder'] ?? '—') ?></td><td><?= e($l['remarks']) ?></td></tr><?php endforeach; ?>
        </tbody></table></div>
    </div>
</div>

<div class="modal fade" id="rejectModal" tabindex="-1"><div class="modal-dialog"><form class="modal-content" method="POST" action="<?= BASE_URL ?>/quality/rejectedStore"><div class="modal-header"><h5 class="modal-title">Record Other Rejection</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-12"><p class="form-text mb-0">Do not use this form for harvests already graded Reject; those are listed automatically.</p></div>
<div class="col-md-8"><label class="form-label">Product Name</label><input name="product_name" class="form-control" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" class="form-control" value="kg"></div>
<div class="col-md-6"><label class="form-label">Quantity Rejected</label><input type="number" min="0.01" step="0.01" name="quantity" class="form-control" required></div><div class="col-md-6"><label class="form-label">Date Rejected</label><input type="date" name="date_rejected" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
<div class="col-12"><label class="form-label">Reason</label><textarea name="reason" class="form-control" required></textarea></div><div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control"></textarea></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save</button></div></form></div></div>

<div class="modal fade" id="returnModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" method="POST" action="<?= BASE_URL ?>/quality/returnStore"><div class="modal-header"><h5 class="modal-title">Record Customer Return</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Customer Name</label><input name="customer_name" class="form-control" required></div><div class="col-md-6"><label class="form-label">Related Sale</label><select name="sale_id" class="form-select"><option value="">— None —</option><?php foreach ($sales as $s): ?><option value="<?= $s['sale_id'] ?>"><?= e($s['invoice_no'].' — '.$s['customer_name']) ?></option><?php endforeach; ?></select></div>
<div class="col-md-6"><label class="form-label">Product Name</label><input name="product_name" class="form-control" required></div><div class="col-md-3"><label class="form-label">Quantity</label><input type="number" min="0.01" step="0.01" name="quantity" class="form-control" required></div><div class="col-md-3"><label class="form-label">Unit</label><input name="unit" class="form-control" value="kg"></div>
<div class="col-md-4"><label class="form-label">Date Returned</label><input type="date" name="date_returned" class="form-control" value="<?= date('Y-m-d') ?>" required></div><div class="col-md-4"><label class="form-label">Product Condition</label><input name="product_condition" class="form-control"></div><div class="col-md-4"><label class="form-label">Inspection Status</label><select name="inspection_status" class="form-select"><option>Pending</option><option>Approved</option><option>Rejected</option></select></div>
<div class="col-md-6"><label class="form-label">Reason</label><textarea name="reason" class="form-control" required></textarea></div><div class="col-md-6"><label class="form-label">Action Taken</label><select name="action_taken" class="form-select"><option>Pending</option><option>Restock</option><option>Dispose</option><option>Reprocess</option></select></div><div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control"></textarea></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-success">Save</button></div></form></div></div>

<div class="modal fade" id="lossModal" tabindex="-1"><div class="modal-dialog modal-lg"><form class="modal-content" method="POST" action="<?= BASE_URL ?>/quality/lossStore"><div class="modal-header"><h5 class="modal-title">Record Farm Loss</h5><button class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body row g-3">
<div class="col-md-6"><label class="form-label">Inventory Type</label><select name="inventory_type" class="form-select"><option>Raw</option><option>Finished</option></select></div><div class="col-md-6"><label class="form-label">Product / Material Name</label><input name="item_name" class="form-control" required></div>
<div class="col-md-4"><label class="form-label">Quantity Lost</label><input type="number" min="0.01" step="0.01" name="quantity" class="form-control" required></div><div class="col-md-4"><label class="form-label">Unit</label><input name="unit" class="form-control" value="kg"></div><div class="col-md-4"><label class="form-label">Date of Loss</label><input type="date" name="date_lost" class="form-control" value="<?= date('Y-m-d') ?>" required></div>
<div class="col-md-6"><label class="form-label">Category / Stage</label><select name="category" class="form-select"><option>Production</option><option>Harvesting</option><option>Storage</option><option>Processing</option><option>Other</option></select></div><div class="col-md-6"><label class="form-label">Reason</label><input name="reason" class="form-control" required></div><div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control"></textarea></div>
</div><div class="modal-footer"><button class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-danger">Record Loss</button></div></form></div></div>
