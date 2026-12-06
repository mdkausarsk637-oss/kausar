<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Services\OrderService;
use DomainException;

final class OrderController extends Controller
{
    public function store(): void
    {
        $name = $this->input('customer_name', 120);
        $phone = preg_replace('/\s+/', '', $this->input('customer_phone', 20));
        $notes = $this->input('notes', 500);
        $qty = (int) ($_POST['quantity'] ?? 0);

        try {
            if ($name === '') {
                throw new DomainException('Enter your name.');
            }
            if (!preg_match('/^\+?\d{8,15}$/', $phone)) {
                throw new DomainException('Enter a valid phone number with country code.');
            }
            if ($qty < 1 || $qty > 50) {
                throw new DomainException('Quantity must be between 1 and 50.');
            }
            $order = OrderService::create(Auth::id(), (int) ($_POST['product_id'] ?? 0), $qty, $name, $phone, $notes);
            redirect($order['url']);
        } catch (DomainException $e) {
            flash('error', $e->getMessage());
            redirect('/products');
        }
    }
}
