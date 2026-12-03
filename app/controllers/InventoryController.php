<?php
class InventoryController extends Controller
{
    public function index()
    {
        $data = [
            'pageTitle' => 'Inventory',
            'isOwner'   => $this->isOwner(),
            'items'     => $this->model('Inventory')->allRaw(),
            'finished'  => $this->model('Inventory')->allFinished(),
            'adjustments' => $this->model('Inventory')->allAdjustments(),
            'sales'     => $this->model('Sale')->allWithSeller(),
            'deliveries'=> $this->model('Delivery')->allWithSale(),
            'salesFinancialOverview' => $this->model('Sale')->financialOverview(),
            'productSalesOverview' => $this->model('Sale')->productSalesOverview(),
        ];
        $this->view('inventory/index', $data);
    }

    public function store()
    {
        $this->requireOwner();
        if ($this->isPost()) {
            $qty = (float) $this->input('quantity', 0);
            $reorder = (float) $this->input('reorder_level', 0);
            $this->model('Inventory')->insert([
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
            $this->model('Inventory')->update($id, [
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
            $this->model('Inventory')->delete($id);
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
            $db = Database::getConnection();
            $stmt = $db->prepare(
                "UPDATE finished_products SET product_name=:name,quantity=:qty,unit=:unit,production_date=:production,expiration_date=:expiration,reorder_level=:reorder,status=:status WHERE finished_id=:id"
            );
            $stmt->execute([
                'name' => $this->input('product_name'), 'qty' => $qty, 'unit' => $this->input('unit'),
                'production' => $this->input('production_date') ?: null, 'expiration' => $this->input('expiration_date') ?: null,
                'reorder' => $reorder, 'status' => Inventory::deriveStatus($qty, $reorder), 'id' => (int) $id,
            ]);
            $this->setFlash('success', 'Finished product updated.');
        }
        $this->redirect('inventory');
    }

    public function finishedDelete($id)
    {
        $this->requireOwner();
        if ($this->isPost()) {
            Database::getConnection()->prepare("DELETE FROM finished_products WHERE finished_id=:id")
                ->execute(['id' => (int) $id]);
            $this->setFlash('success', 'Finished product deleted.');
        }
        $this->redirect('inventory');
    }
}
