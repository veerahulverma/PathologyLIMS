<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Core\ValidationException;
use App\Services\AuditService;

final class TestCategoryController extends Controller
{
    public function index(Request $r): Response
    {
        $cats = $this->db()->fetchAll('SELECT c.*, t.name AS template_name, (SELECT COUNT(*) FROM tests x WHERE x.category_id = c.id AND x.deleted_at IS NULL) AS tests_count
            FROM test_categories c LEFT JOIN report_templates t ON t.id = c.report_template_id ORDER BY c.sort_order, c.name');
        return $this->view('tests/categories', ['title' => 'Test Categories', 'categories' => $cats,
            'templates' => $this->db()->fetchAll('SELECT id, name FROM report_templates ORDER BY name')]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () {
            $data = $this->data();
            if ($this->db()->value('SELECT id FROM test_categories WHERE name = ?', [$data['name']])) {
                throw new ValidationException('Category already exists.');
            }
            $id = $this->db()->insert('test_categories', $data);
            AuditService::log('category.create', 'test_category', $id, 'Category created: ' . $data['name']);
            $this->flash('success', 'Category created.');
            return $this->redirect('/test-categories');
        }, '/test-categories');
    }

    public function update(Request $r, string $id): Response
    {
        $old = $this->findOr404('test_categories', (int) $id);
        return $this->attempt(function () use ($old) {
            $data = $this->data();
            if ($this->db()->value('SELECT id FROM test_categories WHERE name = ? AND id <> ?', [$data['name'], $old['id']])) {
                throw new ValidationException('Category name already exists.');
            }
            $this->db()->update('test_categories', $data, 'id = :id', ['id' => $old['id']]);
            [$o, $n] = AuditService::diff($old, $data);
            AuditService::log('category.update', 'test_category', (int) $old['id'], 'Category updated', $o, $n);
            $this->flash('success', 'Category updated.');
            return $this->redirect('/test-categories');
        }, '/test-categories');
    }

    private function data(): array
    {
        $v = $this->validate(['name' => 'required|max:120', 'department' => 'nullable|max:120', 'description' => 'nullable|max:255',
            'report_template_id' => 'nullable|integer', 'sort_order' => 'nullable|integer', 'is_active' => 'nullable|in:0,1']);
        return ['name' => $v['name'], 'department' => $v['department'], 'description' => $v['description'],
            'report_template_id' => $v['report_template_id'] ? (int) $v['report_template_id'] : null, 'sort_order' => (int) ($v['sort_order'] ?? 0),
            'is_active' => (int) ($v['is_active'] ?? 1)];
    }
}
