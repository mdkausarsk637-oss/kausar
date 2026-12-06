<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Helpers\Money;
use App\Services\AuditLog;
use DomainException;

final class ProductController extends Controller
{
    public function index(): void
    {
        $this->renderAdmin('admin/products/index', [
            'title' => 'Products',
            'products' => $this->rows(
                'SELECT p.id, p.name, p.price_minor, p.stock, p.is_active, p.image_url, c.name AS category
                 FROM products p LEFT JOIN product_categories c ON c.id = p.category_id
                 WHERE p.deleted_at IS NULL ORDER BY p.id DESC LIMIT 200'
            ),
            'categories' => $this->rows('SELECT id, name FROM product_categories ORDER BY name'),
        ]);
    }

    public function store(): void
    {
        $this->attempt(function () {
            $name = $this->input('name', 200);
            $price = Money::toMinor($this->input('price', 20));
            $stock = $this->intInput('stock');
            $image = $this->input('image_url', 500);
            if (mb_strlen($name) < 3) {
                throw new DomainException('Product name must be at least 3 characters.');
            }
            if ($price <= 0) {
                throw new DomainException('Price must be greater than zero.');
            }
            if ($stock < 0 || $stock > 1000000) {
                throw new DomainException('Stock must be between 0 and 1,000,000.');
            }
            if ($image !== '' && !(filter_var($image, FILTER_VALIDATE_URL) && str_starts_with($image, 'https://'))) {
                throw new DomainException('Image must be an https URL.');
            }
            Database::pdo()->prepare(
                'INSERT INTO products (category_id, name, description, image_url, price_minor, stock, is_active, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, 1, NOW(), NOW())'
            )->execute([
                $this->intInput('category_id') ?: null,
                $name,
                $this->input('description', 5000) ?: null,
                $image !== '' ? $image : null,
                $price,
                $stock,
            ]);
            AuditLog::record(Auth::id(), 'product.created', 'product', (int) Database::pdo()->lastInsertId(), ['name' => $name]);
        }, 'Product added.', '/admin/products');
    }

    /** Price, stock and visibility. Stock changes are logged because they affect orders. */
    public function update(): void
    {
        $id = $this->intInput('id');
        $this->attempt(function () use ($id) {
            $price = Money::toMinor($this->input('price', 20));
            $stock = $this->intInput('stock');
            $active = isset($_POST['is_active']) ? 1 : 0;
            if ($price <= 0 || $stock < 0) {
                throw new DomainException('Price must be above zero and stock cannot be negative.');
            }
            // rowCount() is 0 when nothing changed, so check existence separately.
            $exists = $this->rows('SELECT id FROM products WHERE id = ? AND deleted_at IS NULL', [$id]);
            if ($exists === []) {
                throw new DomainException('Product not found.');
            }
            Database::pdo()->prepare('UPDATE products SET price_minor = ?, stock = ?, is_active = ?, updated_at = NOW() WHERE id = ?')
                ->execute([$price, $stock, $active, $id]);
            AuditLog::record(Auth::id(), 'product.updated', 'product', $id, ['price' => Money::format($price), 'stock' => $stock, 'active' => $active]);
        }, 'Product updated.', '/admin/products');
    }

    public function storeCategory(): void
    {
        $this->attempt(function () {
            $name = $this->input('name', 120);
            if (mb_strlen($name) < 2) {
                throw new DomainException('Category name must be at least 2 characters.');
            }
            Database::pdo()->prepare('INSERT INTO product_categories (name, slug) VALUES (?, ?)')->execute([$name, $this->slug($name)]);
            AuditLog::record(Auth::id(), 'product_category.created', 'product_category', (int) Database::pdo()->lastInsertId(), ['name' => $name]);
        }, 'Category added.', '/admin/products');
    }
}
