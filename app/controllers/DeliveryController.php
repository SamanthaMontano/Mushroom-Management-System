<?php
class DeliveryController extends Controller
{
    public function index()
    {
        $data = [
            'pageTitle' => 'Delivery',
            'deliveries'=> $this->model('Delivery')->allWithSale(),
        ];
        $this->view('delivery/index', $data);
    }

    public function update($id)
    {
        if ($this->isPost()) {
            $method = $this->input('delivery_method');
            if (!in_array($method, ['Pick up by the customer', 'Delivered by the owner'], true)) {
                $this->setFlash('danger', 'Choose one of the available delivery methods.');
                $this->redirect('delivery');
            }
            $status = $method === 'Pick up by the customer' ? 'Pending' : $this->input('owner_status', 'Pending');
            if ($method === 'Delivered by the owner' && !in_array($status, ['Pending', 'For Delivery', 'Delivered'], true)) {
                $this->setFlash('danger', 'Choose a valid owner delivery status.');
                $this->redirect('delivery');
            }
            $this->model('Delivery')->update($id, [
                'delivery_method'  => $method,
                'pickup_date'      => $method === 'Pick up by the customer' ? ($this->input('pickup_date') ?: null) : null,
                'delivery_address' => $method === 'Delivered by the owner' ? ($this->input('delivery_address') ?: '') : '',
                'delivery_date'    => $method === 'Delivered by the owner' ? ($this->input('delivery_date') ?: null) : null,
                'delivery_status'  => $status,
                'notes'            => $this->input('notes'),
            ]);
            $this->setFlash('success', 'Delivery updated.');
        }
        $this->redirect('delivery');
    }

}
