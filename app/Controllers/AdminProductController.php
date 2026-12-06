<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Core\View;
use App\Services\AuditLog;
use App\Services\Rbac;
use PDO;
use PDOException;

final class AdminProductController
{
    use AdminGuard;

    public const SERVICE_TYPES = [
        'imei', 'server', 'tool_rental', 'digital_license',
        'digital_credit', 'subscription', 'technical_support', 'authorized_digital',
    ];
    private const DELIVERY_TYPES = ['automatic', 'manual', 'rental'];
    private const STOCK_STATUSES = ['in_stock', 'out_of_stock', 'limited'];
    private const COLUMNS = [
        'category_id', 'brand_id', 'sku', 'name', 'slug', 'description', 'service_type',
        'regular_price', 'discount_price', 'reseller_price', 'processing_time',
        'delivery_type', 'stock_status', 'is_active', 'is_featured', 'display_order',
    ];
    private const IMAGE_TYPES = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    private const IMAGE_MAX_BYTES = 2097152;
    private const UPLOAD_SUBDIR = '/uploads/products/';

    public function __construct(private PDO $pdo, private Rbac $rbac, private AuditLog $audit)
    {
    }

    public function index(): void
    {
        $this->guard('manage_products');
        $q = trim((string) ($_GET['q'] ?? ''));
        $type = (string) ($_GET['type'] ?? '');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 20;

        $where = ['1=1'];
        $args = [];
        if ($q !== '') {
            $where[] = '(p.name LIKE ? OR p.sku LIKE ?)';
            $args[] = "%$q%";
            $args[] = "%$q%";
        }
        if (in_array($type, self::SERVICE_TYPES, true)) {
            $where[] = 'p.service_type = ?';
            $args[] = $type;
        }
        $whereSql = implode(' AND ', $where);

        $count = $this->pdo->prepare("SELECT COUNT(*) FROM products p WHERE $whereSql");
        $count->execute($args);
        $total = (int) $count->fetchColumn();

        $stmt = $this->pdo->prepare(
            "SELECT p.id, p.sku, p.name, p.service_type, p.regular_price, p.discount_price,
                    p.is_active, p.is_featured, p.stock_status, p.display_order, c.name AS category
               FROM products p
               JOIN categories c ON c.id = p.category_id
              WHERE $whereSql
              ORDER BY p.display_order, p.id DESC
              LIMIT $perPage OFFSET " . (($page - 1) * $perPage)
        );
        $stmt->execute($args);

        View::render('admin/products/index', [
            'rows'         => $stmt->fetchAll(),
            'q'            => $q,
            'type'         => $type,
            'page'         => $page,
            'pages'        => max(1, (int) ceil($total / $perPage)),
            'total'        => $total,
            'serviceTypes' => self::SERVICE_TYPES,
            'csrf'         => Session::csrfToken(),
            'flash'        => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    public function create(): void
    {
        $this->guard('manage_products');
        $this->renderForm($this->defaults(), [], null);
    }

    public function store(): void
    {
        $actor = $this->guard('manage_products');
        $this->requireCsrf();
        [$v, $errors] = $this->validate();
        if ($errors !== []) {
            $this->renderForm($v, $errors, null);
            return;
        }
        try {
            $sql = 'INSERT INTO products (' . implode(', ', self::COLUMNS) . ') VALUES ('
                . implode(', ', array_fill(0, count(self::COLUMNS), '?')) . ')';
            $this->pdo->prepare($sql)->execute($this->bindings($v));
            $id = (int) $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log('product store: ' . $e->getMessage());
            $this->renderForm($v, [$this->dbError($e)], null);
            return;
        }
        $this->audit->log($actor, 'product.created', 'product', $id, $v['sku']);
        Session::flash('success', 'Product created.');
        View::redirect('/admin/products/' . $id . '/edit');
    }

    public function edit(string $id): void
    {
        $this->guard('manage_products');
        $product = $this->find((int) $id);
        $this->renderForm($product, [], (int) $id);
    }

    public function update(string $id): void
    {
        $actor = $this->guard('manage_products');
        $this->requireCsrf();
        $productId = (int) $id;
        $this->find($productId);

        [$v, $errors] = $this->validate();
        if ($errors !== []) {
            $this->renderForm($v, $errors, $productId);
            return;
        }
        try {
            $sets = implode(', ', array_map(static fn(string $c): string => "$c = ?", self::COLUMNS));
            $this->pdo->prepare("UPDATE products SET $sets WHERE id = ?")
                ->execute([...$this->bindings($v), $productId]);
        } catch (PDOException $e) {
            error_log('product update: ' . $e->getMessage());
            $this->renderForm($v, [$this->dbError($e)], $productId);
            return;
        }
        $this->audit->log($actor, 'product.updated', 'product', $productId, $v['sku']);
        Session::flash('success', 'Product saved. Changes are live on the storefront.');
        View::redirect('/admin/products/' . $productId . '/edit');
    }

    /** Flips is_active or is_featured. */
    public function toggle(string $id): void
    {
        $actor = $this->guard('manage_products');
        $this->requireCsrf();
        $field = (string) ($_POST['field'] ?? '');
        if (!in_array($field, ['is_active', 'is_featured'], true)) {
            http_response_code(400);
            exit('Unknown field.');
        }
        $productId = (int) $id;
        $product = $this->find($productId);
        $new = $product[$field] ? 0 : 1;
        $this->pdo->prepare("UPDATE products SET $field = ? WHERE id = ?")->execute([$new, $productId]);
        $this->audit->log($actor, "product.$field", 'product', $productId, "set to $new");
        Session::flash('success', 'Product updated.');
        View::redirect('/admin/products');
    }

    public function duplicate(string $id): void
    {
        $actor = $this->guard('manage_products');
        $this->requireCsrf();
        $sourceId = (int) $id;
        $source = $this->find($sourceId);

        $suffix = bin2hex(random_bytes(3));
        $source['sku'] = substr($source['sku'], 0, 46) . '-COPY-' . $suffix;
        $source['slug'] = substr($source['slug'], 0, 200) . '-copy-' . $suffix;
        $source['is_active'] = 0;
        $source['is_featured'] = 0;

        $this->pdo->beginTransaction();
        try {
            $sql = 'INSERT INTO products (' . implode(', ', self::COLUMNS) . ') VALUES ('
                . implode(', ', array_fill(0, count(self::COLUMNS), '?')) . ')';
            $this->pdo->prepare($sql)->execute($this->bindings($source));
            $newId = (int) $this->pdo->lastInsertId();
            // Copies point at the same image files; removeFileIfUnused() protects them.
            $this->pdo->prepare(
                'INSERT INTO product_images (product_id, path, sort_order)
                 SELECT ?, path, sort_order FROM product_images WHERE product_id = ?'
            )->execute([$newId, $sourceId]);
            $this->pdo->commit();
        } catch (PDOException $e) {
            $this->pdo->rollBack();
            error_log('product duplicate: ' . $e->getMessage());
            Session::flash('error', 'Could not duplicate the product.');
            View::redirect('/admin/products');
        }
        $this->audit->log($actor, 'product.duplicated', 'product', $newId, "from #$sourceId");
        Session::flash('success', 'Product duplicated as a hidden copy. Edit the SKU and publish when ready.');
        View::redirect('/admin/products/' . $newId . '/edit');
    }

    public function delete(string $id): void
    {
        $actor = $this->guard('manage_products');
        $this->requireCsrf();
        $productId = (int) $id;
        $product = $this->find($productId);

        $orders = $this->pdo->prepare('SELECT COUNT(*) FROM orders WHERE product_id = ?');
        $orders->execute([$productId]);
        if ((int) $orders->fetchColumn() > 0) {
            Session::flash('error', 'This product has orders and cannot be deleted. Hide it instead.');
            View::redirect('/admin/products/' . $productId . '/edit');
        }

        $files = $this->pdo->prepare('SELECT path FROM product_images WHERE product_id = ?');
        $files->execute([$productId]);
        $paths = $files->fetchAll(PDO::FETCH_COLUMN);

        try {
            $this->pdo->prepare('DELETE FROM products WHERE id = ?')->execute([$productId]);
        } catch (PDOException $e) {
            error_log('product delete: ' . $e->getMessage());
            Session::flash('error', 'This product is referenced by other records and cannot be deleted.');
            View::redirect('/admin/products/' . $productId . '/edit');
        }
        foreach ($paths as $path) {
            $this->removeFileIfUnused((string) $path);
        }
        $this->audit->log($actor, 'product.deleted', 'product', $productId, (string) $product['sku']);
        Session::flash('success', 'Product deleted.');
        View::redirect('/admin/products');
    }

    public function uploadImage(string $id): void
    {
        $actor = $this->guard('manage_products');
        $this->requireCsrf();
        $productId = (int) $id;
        $this->find($productId);
        $back = '/admin/products/' . $productId . '/edit';

        $file = $_FILES['image'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK
            || !is_uploaded_file((string) $file['tmp_name'])) {
            Session::flash('error', 'Choose an image file to upload.');
            View::redirect($back);
        }
        if ((int) $file['size'] > self::IMAGE_MAX_BYTES) {
            Session::flash('error', 'Image must be 2 MB or smaller.');
            View::redirect($back);
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file((string) $file['tmp_name']);
        if (!is_string($mime) || !isset(self::IMAGE_TYPES[$mime]) || getimagesize((string) $file['tmp_name']) === false) {
            Session::flash('error', 'Only JPG, PNG or WebP images are allowed.');
            View::redirect($back);
        }

        $dir = $this->uploadDir();
        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            Session::flash('error', 'Upload folder could not be created on the server.');
            View::redirect($back);
        }
        $name = bin2hex(random_bytes(16)) . '.' . self::IMAGE_TYPES[$mime];
        if (!move_uploaded_file((string) $file['tmp_name'], $dir . '/' . $name)) {
            Session::flash('error', 'Upload failed. Try again.');
            View::redirect($back);
        }

        $next = $this->pdo->prepare('SELECT COALESCE(MAX(sort_order), 0) + 1 FROM product_images WHERE product_id = ?');
        $next->execute([$productId]);
        $this->pdo->prepare('INSERT INTO product_images (product_id, path, sort_order) VALUES (?, ?, ?)')
            ->execute([$productId, self::UPLOAD_SUBDIR . $name, (int) $next->fetchColumn()]);

        $this->audit->log($actor, 'product.image_added', 'product', $productId, $name);
        Session::flash('success', 'Image uploaded.');
        View::redirect($back);
    }

    public function deleteImage(string $id, string $imageId): void
    {
        $actor = $this->guard('manage_products');
        $this->requireCsrf();
        $productId = (int) $id;
        $back = '/admin/products/' . $productId . '/edit';

        $s = $this->pdo->prepare('SELECT path FROM product_images WHERE id = ? AND product_id = ?');
        $s->execute([(int) $imageId, $productId]);
        $path = $s->fetchColumn();
        if ($path === false) {
            Session::flash('error', 'Image not found.');
            View::redirect($back);
        }
        $this->pdo->prepare('DELETE FROM product_images WHERE id = ?')->execute([(int) $imageId]);
        $this->removeFileIfUnused((string) $path);
        $this->audit->log($actor, 'product.image_removed', 'product', $productId, (string) $path);
        Session::flash('success', 'Image removed.');
        View::redirect($back);
    }

    /** Streams all products as CSV. Cells that start with formula characters are neutralised. */
    public function exportCsv(): void
    {
        $actor = $this->guard('manage_products');
        $this->audit->log($actor, 'product.exported', 'product', null, 'CSV export');

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="products-' . date('Ymd-His') . '.csv"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, [
            'id', 'sku', 'name', 'slug', 'service_type', 'category', 'regular_price',
            'discount_price', 'reseller_price', 'delivery_type', 'stock_status',
            'is_active', 'is_featured', 'display_order',
        ]);
        $stmt = $this->pdo->query(
            'SELECT p.id, p.sku, p.name, p.slug, p.service_type, c.name AS category,
                    p.regular_price, p.discount_price, p.reseller_price, p.delivery_type,
                    p.stock_status, p.is_active, p.is_featured, p.display_order
               FROM products p JOIN categories c ON c.id = p.category_id ORDER BY p.id'
        );
        $safe = fn(mixed $v): mixed => $this->csvSafe($v);
        while ($row = $stmt->fetch()) {
            fputcsv($out, array_map($safe, $row));
        }
        fclose($out);
        exit;
    }

    private function csvSafe(mixed $value): mixed
    {
        $s = (string) $value;
        return ($s !== '' && in_array($s[0], ['=', '+', '-', '@'], true)) ? "'" . $s : $value;
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        $s = $this->pdo->prepare('SELECT * FROM products WHERE id = ?');
        $s->execute([$id]);
        $p = $s->fetch();
        if (!$p) {
            http_response_code(404);
            exit('Product not found.');
        }
        return $p;
    }

    /** @param array<string, mixed> $values */
    private function renderForm(array $values, array $errors, ?int $id): void
    {
        $images = [];
        if ($id !== null) {
            $s = $this->pdo->prepare('SELECT id, path FROM product_images WHERE product_id = ? ORDER BY sort_order, id');
            $s->execute([$id]);
            $images = $s->fetchAll();
        }
        View::render('admin/products/form', [
            'product'      => $values,
            'id'           => $id,
            'errors'       => $errors,
            'images'       => $images,
            'categories'   => $this->pdo->query('SELECT id, name FROM categories ORDER BY sort_order, name')->fetchAll(),
            'brands'       => $this->pdo->query('SELECT id, name FROM brands ORDER BY name')->fetchAll(),
            'serviceTypes' => self::SERVICE_TYPES,
            'csrf'         => Session::csrfToken(),
            'flash'        => Session::flash('success') ?? Session::flash('error'),
        ]);
    }

    /** @return array<string, mixed> */
    private function defaults(): array
    {
        return [
            'name' => '', 'sku' => '', 'slug' => '', 'description' => '', 'category_id' => '',
            'brand_id' => '', 'service_type' => 'imei', 'regular_price' => '', 'discount_price' => '',
            'reseller_price' => '', 'processing_time' => '', 'delivery_type' => 'manual',
            'stock_status' => 'in_stock', 'is_active' => 1, 'is_featured' => 0, 'display_order' => '0',
        ];
    }

    /** @return array{0: array<string, mixed>, 1: list<string>} */
    private function validate(): array
    {
        $in = static fn(string $k): string => trim((string) ($_POST[$k] ?? ''));
        $errors = [];
        $v = [
            'name'            => $in('name'),
            'sku'             => strtoupper($in('sku')),
            'description'     => $in('description'),
            'service_type'    => $in('service_type'),
            'delivery_type'   => $in('delivery_type'),
            'stock_status'    => $in('stock_status'),
            'processing_time' => $in('processing_time'),
            'is_active'       => isset($_POST['is_active']) ? 1 : 0,
            'is_featured'     => isset($_POST['is_featured']) ? 1 : 0,
        ];
        $v['slug'] = strtolower($in('slug')) ?: $this->slugify($v['name']);

        $len = mb_strlen($v['name']);
        if ($len < 3 || $len > 200) {
            $errors[] = 'Name must be 3 to 200 characters.';
        }
        if (!preg_match('/^[A-Z0-9_-]{2,60}$/', $v['sku'])) {
            $errors[] = 'SKU must be 2 to 60 letters, numbers, hyphens or underscores.';
        }
        if (!preg_match('/^[a-z0-9-]{2,220}$/', $v['slug'])) {
            $errors[] = 'Slug may contain only lowercase letters, numbers and hyphens.';
        }
        if (mb_strlen($v['description']) > 5000) {
            $errors[] = 'Description must be 5000 characters or fewer.';
        }
        if (mb_strlen($v['processing_time']) > 80) {
            $errors[] = 'Processing time must be 80 characters or fewer.';
        }
        if (!in_array($v['service_type'], self::SERVICE_TYPES, true)) {
            $errors[] = 'Choose a valid service type.';
        }
        if (!in_array($v['delivery_type'], self::DELIVERY_TYPES, true)) {
            $errors[] = 'Choose a valid delivery type.';
        }
        if (!in_array($v['stock_status'], self::STOCK_STATUSES, true)) {
            $errors[] = 'Choose a valid stock status.';
        }

        $v['category_id'] = $in('category_id');
        if (!ctype_digit($v['category_id'])) {
            $errors[] = 'Choose a category.';
        }
        $brand = $in('brand_id');
        if ($brand !== '' && !ctype_digit($brand)) {
            $errors[] = 'Choose a valid brand.';
        }
        $v['brand_id'] = $brand === '' ? null : $brand;

        $order = $in('display_order') === '' ? '0' : $in('display_order');
        if (!ctype_digit($order) || (int) $order > 9999) {
            $errors[] = 'Display order must be a number from 0 to 9999.';
            $order = '0';
        }
        $v['display_order'] = $order;

        $regular = $this->money($in('regular_price'), 'Regular price', true, $errors);
        $discount = $this->money($in('discount_price'), 'Discount price', false, $errors);
        $reseller = $this->money($in('reseller_price'), 'Reseller price', false, $errors);
        if ($regular !== null && $discount !== null && (float) $discount > (float) $regular) {
            $errors[] = 'Discount price cannot be higher than the regular price.';
        }
        $v['regular_price'] = $regular;
        $v['discount_price'] = $discount;
        $v['reseller_price'] = $reseller;

        return [$v, $errors];
    }

    /** @param list<string> $errors */
    private function money(string $raw, string $label, bool $required, array &$errors): ?string
    {
        if ($raw === '') {
            if ($required) {
                $errors[] = "$label is required.";
            }
            return null;
        }
        if (!preg_match('/^\d{1,8}(\.\d{1,2})?$/', $raw)) {
            $errors[] = "$label must be a number with up to 2 decimal places.";
            return null;
        }
        return number_format((float) $raw, 2, '.', '');
    }

    /** @param array<string, mixed> $v @return list<mixed> */
    private function bindings(array $v): array
    {
        $out = [];
        foreach (self::COLUMNS as $column) {
            $value = $v[$column] ?? null;
            $out[] = $value === '' ? null : $value;
        }
        return $out;
    }

    private function dbError(PDOException $e): string
    {
        return str_starts_with((string) $e->getCode(), '23')
            ? 'That SKU or slug is already used by another product.'
            : 'Could not save the product. Please try again.';
    }

    private function slugify(string $text): string
    {
        $slug = preg_replace('/[^a-z0-9]+/', '-', strtolower(trim($text))) ?? '';
        return trim(substr($slug, 0, 200), '-');
    }

    private function uploadDir(): string
    {
        return dirname(__DIR__, 2) . '/public' . rtrim(self::UPLOAD_SUBDIR, '/');
    }

    /** Deletes an uploaded file only when no product still references it. */
    private function removeFileIfUnused(string $publicPath): void
    {
        if (!str_starts_with($publicPath, self::UPLOAD_SUBDIR)) {
            return;
        }
        $s = $this->pdo->prepare('SELECT COUNT(*) FROM product_images WHERE path = ?');
        $s->execute([$publicPath]);
        if ((int) $s->fetchColumn() > 0) {
            return;
        }
        $file = $this->uploadDir() . '/' . basename($publicPath);
        if (is_file($file)) {
            unlink($file);
        }
    }
}
