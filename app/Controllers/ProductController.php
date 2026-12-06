<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;

final class ProductController extends Controller
{
    public function index(): void
    {
        $products = Database::pdo()->query(
            'SELECT id, name, description, image_url, price_minor, stock FROM products
             WHERE is_active = 1 AND deleted_at IS NULL AND stock > 0 ORDER BY id DESC'
        )->fetchAll();
        $this->render('user/products', ['products' => $products]);
    }
}
