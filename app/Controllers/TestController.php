<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\HttpException;
use App\Core\Paginator;
use App\Core\Request;
use App\Core\Response;
use App\Services\TestService;

final class TestController extends Controller
{
    public function index(Request $r): Response
    {
        $where = ['t.deleted_at IS NULL'];
        $params = [];
        if ($q = $r->str('q')) {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = '(t.name LIKE ? OR t.code LIKE ?)';
            array_push($params, $like, $like);
        }
        if ($c = $r->int('category_id')) {
            $where[] = 't.category_id = ?';
            $params[] = $c;
        }
        if (($s = $r->str('status')) !== '') {
            $where[] = 't.is_active = ?';
            $params[] = $s === 'active' ? 1 : 0;
        }
        $w = implode(' AND ', $where);
        $p = Paginator::query(
            "SELECT t.*, c.name AS category_name, (SELECT COUNT(*) FROM test_parameters tp WHERE tp.test_id = t.id) AS params_count
             FROM tests t JOIN test_categories c ON c.id = t.category_id WHERE {$w} ORDER BY c.sort_order, t.sort_order, t.name",
            "SELECT COUNT(*) FROM tests t WHERE {$w}", $params, $this->page(), max(50, $this->perPage()));
        return $this->view('tests/index', ['title' => 'Tests', 'p' => $p, 'categories' => $this->categories()]);
    }

    public function create(Request $r): Response
    {
        return $this->view('tests/form', ['title' => 'Add Test', 'test' => null, 'categories' => $this->categories(), 'templates' => $this->templates()]);
    }

    public function store(Request $r): Response
    {
        return $this->attempt(function () use ($r) {
            $id = (new TestService())->saveTest($r->post, (int) Auth::id());
            $this->flash('success', 'Test created. Now add its parameters and reference ranges.');
            return $this->redirect('/tests/' . $id);
        }, '/tests/create');
    }

    public function show(Request $r, string $id): Response
    {
        $test = $this->test((int) $id);
        return $this->view('tests/show', [
            'title' => $test['name'], 'test' => $test, 'params' => (new TestService())->parameters((int) $test['id']),
            'types' => TestService::RESULT_TYPES,
        ]);
    }

    public function edit(Request $r, string $id): Response
    {
        return $this->view('tests/form', ['title' => 'Edit Test', 'test' => $this->test((int) $id), 'categories' => $this->categories(), 'templates' => $this->templates()]);
    }

    public function update(Request $r, string $id): Response
    {
        $this->test((int) $id);
        return $this->attempt(function () use ($r, $id) {
            (new TestService())->saveTest($r->post, (int) Auth::id(), (int) $id);
            $this->flash('success', 'Test updated.');
            return $this->redirect('/tests/' . (int) $id);
        }, '/tests/' . $id . '/edit');
    }

    public function toggle(Request $r, string $id): Response
    {
        $this->test((int) $id);
        $active = (new TestService())->toggleTest((int) $id, (int) Auth::id());
        if ($r->isAjax()) {
            return $this->json(['ok' => true, 'active' => $active, 'message' => $active ? 'Test activated' : 'Test deactivated']);
        }
        $this->flash('success', $active ? 'Test activated.' : 'Test deactivated.');
        return $this->back('/tests');
    }

    public function destroy(Request $r, string $id): Response
    {
        $this->test((int) $id);
        (new TestService())->deleteTest((int) $id, (int) Auth::id());
        $this->flash('success', 'Test deleted. Existing reports keep their results.');
        return $this->redirect('/tests');
    }

    public function storeParameter(Request $r, string $id): Response
    {
        $this->test((int) $id);
        return $this->attempt(function () use ($r, $id) {
            (new TestService())->saveParameter((int) $id, $r->post, (int) Auth::id());
            $this->flash('success', 'Parameter added.');
            return $this->redirect('/tests/' . (int) $id);
        }, '/tests/' . $id);
    }

    public function updateParameter(Request $r, string $testId, string $id): Response
    {
        $this->test((int) $testId);
        return $this->attempt(function () use ($r, $testId, $id) {
            (new TestService())->saveParameter((int) $testId, $r->post, (int) Auth::id(), (int) $id);
            $this->flash('success', 'Parameter updated.');
            return $this->redirect('/tests/' . (int) $testId . '#param-' . (int) $id);
        }, '/tests/' . $testId);
    }

    public function deleteParameter(Request $r, string $testId, string $id): Response
    {
        return $this->attempt(function () use ($testId, $id) {
            (new TestService())->deleteParameter((int) $testId, (int) $id, (int) Auth::id());
            $this->flash('success', 'Parameter deleted.');
            return $this->redirect('/tests/' . (int) $testId);
        }, '/tests/' . $testId);
    }

    public function saveRanges(Request $r, string $testId, string $id): Response
    {
        $p = $this->db()->fetch('SELECT id FROM test_parameters WHERE id = ? AND test_id = ?', [(int) $id, (int) $testId]);
        if (!$p) {
            throw new HttpException(404);
        }
        return $this->attempt(function () use ($r, $testId, $id) {
            (new TestService())->saveRanges((int) $id, $r->arr('ranges'), (int) Auth::id());
            $this->flash('success', 'Reference ranges saved. New reports will use them; existing reports keep their original ranges.');
            return $this->redirect('/tests/' . (int) $testId . '#param-' . (int) $id);
        }, '/tests/' . $testId);
    }

    public function search(Request $r): Response
    {
        return $this->json(['ok' => true, 'data' => (new TestService())->searchActive($r->str('q'))]);
    }

    private function test(int $id): array
    {
        $t = $this->db()->fetch('SELECT t.*, c.name AS category_name, rt.name AS template_name FROM tests t JOIN test_categories c ON c.id = t.category_id
            LEFT JOIN report_templates rt ON rt.id = t.report_template_id WHERE t.id = ? AND t.deleted_at IS NULL', [$id]);
        if (!$t) {
            throw new HttpException(404);
        }
        return $t;
    }

    private function categories(): array
    {
        return $this->db()->fetchAll('SELECT id, name, department FROM test_categories ORDER BY sort_order, name');
    }

    private function templates(): array
    {
        return $this->db()->fetchAll('SELECT id, name FROM report_templates ORDER BY name');
    }
}
