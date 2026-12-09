<?php
class InventoryController extends Controller
{
    public function index()
    {
        $inventory = $this->model('Inventory');
        $items = $inventory->allRaw();
        $finished = $inventory->allFinished();
        $rawStatuses = array_count_values(array_column($items, 'status'));
        $finishedStatuses = array_count_values(array_column($finished, 'status'));

        $data = [
            'pageTitle' => 'Inventory',
            'isOwner'   => $this->isOwner(),
            'items'     => $items,
            'finished'  => $finished,
            'adjustments' => $inventory->allAdjustments(),
            'stockCounts' => [
                'raw_low' => $rawStatuses['Low Stock'] ?? 0,
                'finished_low' => $finishedStatuses['Low Stock'] ?? 0,
                'raw_out' => $rawStatuses['Out of Stock'] ?? 0,
                'finished_out' => $finishedStatuses['Out of Stock'] ?? 0,
            ],
        ];
        $this->view('inventory/index', $data);
    }

    public function store()
    {
        $this->requireOwner();
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            $reorder = (float) $this->input('reorder_level', 0);
            if ($qty < 0) {
                $this->setFlash('danger', 'Inventory quantity cannot be negative.');
                $this->redirect('inventory');
            }
            $this->model('Inventory')->insertRawWithAdjustment([
                'item_name'      => $this->input('item_name'),
                'category'       => $this->input('category'),
                'quantity'       => $qty,
                'unit'           => $this->input('unit', 'kg'),
                'reorder_level'  => $reorder,
                'unit_cost'      => (float) $this->input('unit_cost', 0),
                'supplier'       => $this->input('supplier'),
                'last_restocked' => $this->input('last_restocked') ?: null,
                'expiration_date'=> $this->input('expiration_date') ?: null,
                'status'         => Inventory::deriveStatus($qty, $reorder),
            ]);
            $this->setFlash('success', 'Inventory item added.');
        }
        $this->redirect('inventory');
    }

    public function update($id)
    {
        $this->requireOwner();
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            $reorder = (float) $this->input('reorder_level', 0);
            if ($qty < 0) {
                $this->setFlash('danger', 'Inventory quantity cannot be negative.');
                $this->redirect('inventory');
            }
            $this->model('Inventory')->updateRawWithAdjustment((int) $id, [
                'item_name'      => $this->input('item_name'),
                'category'       => $this->input('category'),
                'quantity'       => $qty,
                'unit'           => $this->input('unit'),
                'reorder_level'  => $reorder,
                'unit_cost'      => (float) $this->input('unit_cost', 0),
                'supplier'       => $this->input('supplier'),
                'last_restocked' => $this->input('last_restocked') ?: null,
                'expiration_date'=> $this->input('expiration_date') ?: null,
                'status'         => Inventory::deriveStatus($qty, $reorder),
            ]);
            $this->setFlash('success', 'Inventory item updated.');
        }
        $this->redirect('inventory');
    }

    public function delete($id)
    {
        $this->requireOwner();
        if ($this->isPost()) {
            $this->model('Inventory')->deleteRawWithAdjustment((int) $id);
            $this->setFlash('success', 'Inventory item deleted.');
        }
        $this->redirect('inventory');
    }

    public function finishedUpdate($id)
    {
        $this->requireOwner();
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            $reorder = (float) $this->input('reorder_level', 0);
            if ($qty < 0) {
                $this->setFlash('danger', 'Inventory quantity cannot be negative.');
                $this->redirect('inventory');
            }
            $this->model('Inventory')->updateFinishedWithAdjustment((int) $id, [
                'product_name' => $this->input('product_name'),
                'quantity' => $qty,
                'unit' => $this->input('unit'),
                'production_date' => $this->input('production_date') ?: null,
                'expiration_date' => $this->input('expiration_date') ?: null,
                'reorder_level' => $reorder,
                'status' => Inventory::deriveStatus($qty, $reorder),
            ]);
            $this->setFlash('success', 'Finished product updated.');
        }
        $this->redirect('inventory');
    }

    public function finishedDelete($id)
    {
        $this->requireOwner();
        if ($this->isPost()) {
            $this->model('Inventory')->deleteFinishedWithAdjustment((int) $id);
            $this->setFlash('success', 'Finished product deleted.');
        }
        $this->redirect('inventory');
    }
}
