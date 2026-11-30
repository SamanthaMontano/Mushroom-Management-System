<div class="page-header">
    <div>
        <h3>Delivery</h3>
        <p>Track customer pick-ups and owner deliveries.</p>
    </div>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-lg"></i> New Fulfillment</button>
</div>

<ul class="nav nav-tabs delivery-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#allDeliveries" type="button">All</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#customerPickups" type="button">Customer Pick-ups</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#ownerDeliveries" type="button">Owner Deliveries</button></li>
</ul>

<div class="tab-content">
<?php
$tabs = [
    'allDeliveries' => null,
    'customerPickups' => 'Pick up by the customer',
    'ownerDeliveries' => 'Delivered by the owner',
];
foreach ($tabs as $tabId => $filter):
?>
    <div class="tab-pane fade <?= $tabId === 'allDeliveries' ? 'show active' : '' ?>" id="<?= $tabId ?>">
        <div class="card-panel table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Invoice</th><th>Customer</th><th>Product</th><th>Method</th><th>Date</th><th>Address</th><th>Status</th><th></th></tr></thead>
                <tbody>
                <?php $shown = 0; foreach ($deliveries as $d): if ($filter && $d['delivery_method'] !== $filter) continue; $shown++; ?>
                    <tr>
                        <td class="fw-semibold"><?= e($d['invoice_no']) ?></td>
                        <td><?= e($d['customer_name']) ?></td>
                        <td><?= e($d['product_name']) ?></td>
                        <td><?= e($d['delivery_method']) ?></td>
                        <td><?= niceDate($d['delivery_method'] === 'Pick up by the customer' ? $d['pickup_date'] : $d['delivery_date']) ?></td>
                        <td style="max-width:220px"><?= $d['delivery_method'] === 'Delivered by the owner' ? e($d['delivery_address']) : '—' ?></td>
                        <td><?= statusBadge($d['delivery_status']) ?></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#editModal<?= $d['delivery_id'] ?>"><i class="bi bi-pencil"></i></button>
                            <form action="<?= BASE_URL ?>/delivery/delete/<?= $d['delivery_id'] ?>" method="POST" class="d-inline confirm-delete"><button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$shown): ?><tr><td colspan="8" class="text-center text-muted py-4">No fulfillment records.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endforeach; ?>
</div>

<?php foreach ($deliveries as $d): ?>
<div class="modal fade" id="editModal<?= $d['delivery_id'] ?>" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" action="<?= BASE_URL ?>/delivery/update/<?= $d['delivery_id'] ?>" method="POST">
            <div class="modal-header"><h5 class="modal-title">Edit Fulfillment — <?= e($d['invoice_no']) ?></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label">Delivery Method</label><select name="delivery_method" class="form-select delivery-method-edit">
                    <option value="Pick up by the customer" <?= $d['delivery_method'] === 'Pick up by the customer' ? 'selected' : '' ?>>Pick up by the customer</option>
                    <option value="Delivered by the owner" <?= $d['delivery_method'] === 'Delivered by the owner' ? 'selected' : '' ?>>Delivered by the owner</option>
                </select></div>
                <div class="col-md-6 pickup-date-edit"><label class="form-label">Pick-up Date</label><input type="date" name="pickup_date" class="form-control" value="<?= e($d['pickup_date']) ?>"></div>
                <div class="col-md-6 owner-address-edit"><label class="form-label">Customer Delivery Address</label><textarea name="delivery_address" class="form-control" rows="2"><?= e($d['delivery_address']) ?></textarea></div>
                <div class="col-md-6 owner-date-edit"><label class="form-label">Delivery Date</label><input type="date" name="delivery_date" class="form-control" value="<?= e($d['delivery_date']) ?>"></div>
                <div class="col-md-6 owner-status-edit"><label class="form-label">Delivery Status</label><select name="owner_status" class="form-select"><option <?= $d['delivery_status'] === 'Pending' ? 'selected' : '' ?>>Pending</option><option <?= $d['delivery_status'] === 'For Delivery' ? 'selected' : '' ?>>For Delivery</option><option <?= $d['delivery_status'] === 'Delivered' ? 'selected' : '' ?>>Delivered</option></select></div>
                <div class="col-12"><label class="form-label">Remarks</label><textarea name="notes" class="form-control" rows="2"><?= e($d['notes']) ?></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Save Changes</button></div>
        </form>
    </div>
</div>
<?php endforeach; ?>

<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form class="modal-content" action="<?= BASE_URL ?>/delivery/store" method="POST">
            <div class="modal-header"><h5 class="modal-title">New Fulfillment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12"><label class="form-label">Sale / Invoice</label><select name="sale_id" class="form-select" required><option value="">Select sale…</option><?php foreach ($sales as $s): ?><option value="<?= $s['sale_id'] ?>"><?= e($s['invoice_no'].' — '.$s['customer_name'].' ('.$s['product_name'].')') ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">Delivery Method</label><select name="delivery_method" class="form-select" id="deliveryMethodSelect"><option value="Delivered by the owner" selected>Delivered by the owner</option><option value="Pick up by the customer">Pick up by the customer</option></select></div>
                <div class="col-md-6" id="pickupDateField" hidden><label class="form-label">Pick-up Date</label><input type="date" name="pickup_date" class="form-control" value="<?= date('Y-m-d') ?>"></div>
                <div class="col-md-6" id="ownerAddressField"><label class="form-label">Customer Delivery Address</label><textarea name="delivery_address" class="form-control" rows="2"></textarea></div>
                <div class="col-md-6" id="ownerDateField"><label class="form-label">Delivery Date</label><input type="date" name="delivery_date" class="form-control"></div>
                <div class="col-md-6" id="ownerStatusField"><label class="form-label">Delivery Status</label><select name="owner_status" class="form-select"><option>Pending</option><option>For Delivery</option><option>Delivered</option></select></div>
                <div class="col-12"><label class="form-label">Remarks</label><textarea name="notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Save Fulfillment</button></div>
        </form>
    </div>
</div>
