<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Services\AuditService;

final class PackageController extends Controller
{
    public function index(Request $r): Response
    {
        $pkgs = $this->db()->fetchAll("SELECT p.*, (SELECT GROUP_CONCAT(t.code ORDER BY t.code SEPARATOR ', ') FROM test_package_items i JOIN tests t ON t.id = i.test_id WHERE i.package_id = p.id) AS tests,
            (SELECT COALESCE(SUM(t.price),0) FROM test_package_items i JOIN tests t ON t.id = i.test_id WHERE i.package_id = p.id) AS mrp FROM test_packages p ORDER BY p.name");
        return $this->view('tests/packages', ['title' => 'Test Packages', 'packages' => $pkgs]);
    }

    public function create(Request $r): Response
    {
        return $this->view('tests/package_form', ['title' => 'Add Package', 'package' => null, 'selected' => [], 'tests' => $this->tests()]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () use ($r) {
            [$data, $testIds] = $this->data($r);
            $id = $this->db()->transaction(function () use ($data, $testIds) {
                $id = $this->db()->insert('test_packages', $data);
                foreach ($testIds as $t) {
                    $this->db()->insert('test_package_items', ['package_id' => $id, 'test_id' => $t]);
                }
                return $id;
            });
            AuditService::log('package.create', 'package', $id, 'Package created: ' . $data['name'], null, $data + ['tests' => $testIds]);
            $this->flash('success', 'Package created.');
            return $this->redirect('/packages');
        }, '/packages/create');
    }

    public function edit(Request $r, string $id): Response
    {
        $pkg = $this->findOr404('test_packages', (int) $id);
        $sel = array_map('intval', $this->db()->column('SELECT test_id FROM test_package_items WHERE package_id = ?', [$pkg['id']]));
        return $this->view('tests/package_form', ['title' => 'Edit Package', 'package' => $pkg, 'selected' => $sel, 'tests' => $this->tests()]);
    }

    public function update(Request $r, string $id): Response
    {
        $pkg = $this->findOr404('test_packages', (int) $id);
        return $this->attempt(function () use ($r, $pkg) {
            [$data, $testIds] = $this->data($r, (int) $pkg['id']);
            $this->db()->transaction(function () use ($data, $testIds, $pkg) {
                $this->db()->update('test_packages', $data, 'id = :id', ['id' => $pkg['id']]);
                $this->db()->query('DELETE FROM test_package_items WHERE package_id = ?', [$pkg['id']]);
                foreach ($testIds as $t) {
                    $this->db()->insert('test_package_items', ['package_id' => $pkg['id'], 'test_id' => $t]);
                }
            });
            AuditService::log('package.update', 'package', (int) $pkg['id'], 'Package updated: ' . $data['name'], $pkg, $data + ['tests' => $testIds]);
            $this->flash('success', 'Package updated.');
            return $this->redirect('/packages');
        }, '/packages/' . $pkg['id'] . '/edit');
    }

    private function data(Request $r, int $ignoreId = 0): array
    {
        $v = $this->validate(['code' => 'required|max:30|regex:/^[A-Za-z0-9_-]+$/', 'name' => 'required|max:190', 'description' => 'nullable|max:500',
            'price' => 'required|numeric|between:0,9999999', 'is_active' => 'nullable|in:0,1']);
        if ($this->db()->value('SELECT id FROM test_packages WHERE code = ? AND id <> ?', [strtoupper($v['code']), $ignoreId])) {
            throw new ValidationException('Package code already exists.');
        }
        $ids = array_values(array_unique(array_map('intval', $r->arr('test_ids'))));
        if (count($ids) < 1) {
            throw new ValidationException('Select at least one test for the package.');
        }
        $valid = array_map('intval', $this->db()->column('SELECT id FROM tests WHERE deleted_at IS NULL'));
        $ids = array_values(array_intersect($ids, $valid));
        return [['code' => strtoupper($v['code']), 'name' => $v['name'], 'description' => $v['description'], 'price' => round((float) $v['price'], 2),
            'is_active' => (int) ($v['is_active'] ?? 1)], $ids];
    }

    private function tests(): array
    {
        return $this->db()->fetchAll('SELECT t.id, t.code, t.name, t.price, c.name AS category FROM tests t JOIN test_categories c ON c.id = t.category_id
            WHERE t.deleted_at IS NULL AND t.is_active = 1 ORDER BY c.sort_order, t.sort_order');
    }
}
