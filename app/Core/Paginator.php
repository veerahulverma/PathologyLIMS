<?php
declare(strict_types=1);

namespace App\Core;

/** Offset pagination over a SELECT. $countSql and $sql must share the same params. */
final class Paginator
{
    public array $items = [];
    public int $total = 0;
    public int $page = 1;
    public int $perPage = 20;

    public static function query(string $sql, string $countSql, array $params, int $page, int $perPage = 20): self
    {
        $p = new self();
        $p->perPage = max(1, min(200, $perPage));
        $p->total = (int) Database::instance()->value($countSql, $params);
        $p->page = max(1, min($page, $p->lastPage()));
        $offset = ($p->page - 1) * $p->perPage;
        $p->items = Database::instance()->fetchAll($sql . ' LIMIT ' . $p->perPage . ' OFFSET ' . $offset, $params);
        return $p;
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : ($this->page - 1) * $this->perPage + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->page * $this->perPage);
    }

    /** Render Bootstrap pagination links preserving the current query string. */
    public function links(array $query = []): string
    {
        if ($this->lastPage() <= 1) {
            return '<div class="small text-muted">Showing ' . $this->from() . '–' . $this->to() . ' of ' . $this->total . '</div>';
        }
        unset($query['page']);
        $make = function (int $p) use ($query) {
            return '?' . http_build_query(array_merge($query, ['page' => $p]));
        };
        $html = '<div class="d-flex flex-wrap justify-content-between align-items-center gap-2">';
        $html .= '<div class="small text-muted">Showing ' . $this->from() . '–' . $this->to() . ' of ' . $this->total . '</div>';
        $html .= '<nav><ul class="pagination pagination-sm mb-0">';
        $html .= '<li class="page-item' . ($this->page <= 1 ? ' disabled' : '') . '"><a class="page-link" href="' . e($make($this->page - 1)) . '">&laquo;</a></li>';
        $start = max(1, $this->page - 2);
        $end = min($this->lastPage(), $this->page + 2);
        if ($start > 1) {
            $html .= '<li class="page-item"><a class="page-link" href="' . e($make(1)) . '">1</a></li>';
            if ($start > 2) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
        }
        for ($i = $start; $i <= $end; $i++) {
            $html .= '<li class="page-item' . ($i === $this->page ? ' active' : '') . '"><a class="page-link" href="' . e($make($i)) . '">' . $i . '</a></li>';
        }
        if ($end < $this->lastPage()) {
            if ($end < $this->lastPage() - 1) {
                $html .= '<li class="page-item disabled"><span class="page-link">…</span></li>';
            }
            $html .= '<li class="page-item"><a class="page-link" href="' . e($make($this->lastPage())) . '">' . $this->lastPage() . '</a></li>';
        }
        $html .= '<li class="page-item' . ($this->page >= $this->lastPage() ? ' disabled' : '') . '"><a class="page-link" href="' . e($make($this->page + 1)) . '">&raquo;</a></li>';
        return $html . '</ul></nav></div>';
    }
}
