<?php
declare(strict_types=1);

namespace App\Core;

abstract class Controller
{
    public function __construct(protected Request $request)
    {
    }

    protected function view(string $view, array $data = [], string $layout = 'layouts/app'): Response
    {
        return Response::html(View::render($view, $data, $layout));
    }

    protected function json(mixed $data, int $status = 200): Response
    {
        return Response::json($data, $status);
    }

    protected function redirect(string $path): Response
    {
        return Response::redirect(str_starts_with($path, 'http') ? $path : url($path));
    }

    /** Redirect back to the referring page (same-origin only) or a fallback. */
    protected function back(string $fallback = '/'): Response
    {
        $ref = (string) ($this->request->server['HTTP_REFERER'] ?? '');
        $base = App::config('app.url');
        if ($ref !== '' && str_starts_with($ref, $base)) {
            return Response::redirect($ref);
        }
        return $this->redirect($fallback);
    }

    protected function authorize(string $permission): void
    {
        if (!Auth::can($permission)) {
            throw new HttpException(403);
        }
    }

    protected function flash(string $type, string $message): void
    {
        Session::flash($type, $message);
    }

    /** Validate request data; on failure redirect back with errors (or JSON 422 for AJAX). */
    protected function validate(array $rules, array $labels = [], ?array $data = null): array
    {
        $data ??= array_merge($this->request->query, $this->request->post, $this->request->json());
        $v = Validator::make($data, $rules, $labels);
        if ($v->fails()) {
            Session::setOld($this->request->post);
            throw new ValidationException($v->firstError(), $v->errors());
        }
        return $v->validated();
    }

    /** Wrap a form action: ValidationException → flash + redirect back, preserving input. */
    protected function attempt(callable $fn, string $fallback): Response
    {
        try {
            return $fn();
        } catch (ValidationException $e) {
            if ($this->request->isAjax()) {
                return $this->json(['ok' => false, 'message' => $e->getMessage(), 'errors' => $e->errors], 422);
            }
            Session::setOld($this->request->post);
            $this->flash('danger', $e->getMessage());
            return $this->back($fallback);
        }
    }

    protected function findOr404(string $table, int $id, string $extraWhere = ''): array
    {
        Database::assertIdentifier($table);
        $row = Database::instance()->fetch("SELECT * FROM `{$table}` WHERE id = ? {$extraWhere} LIMIT 1", [$id]);
        if (!$row) {
            throw new HttpException(404);
        }
        return $row;
    }

    protected function page(): int
    {
        return max(1, $this->request->int('page', 1));
    }

    protected function perPage(): int
    {
        return max(5, min(100, $this->request->int('per_page', \App\Services\Settings::int('items_per_page', 20))));
    }

    protected function db(): Database
    {
        return Database::instance();
    }
}
