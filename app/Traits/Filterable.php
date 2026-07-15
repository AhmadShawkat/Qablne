<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait Filterable
{
    /**
     * Models opt in by declaring:
     *   protected array $filterable = ['name'];   // exact-match ?name=foo
     *   protected array $searchable = ['name'];   // partial-match ?search=foo
     *
     * Also supports ?sort_by=name&sort_dir=desc
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        $filterable = $this->filterable ?? [];
        $searchable = $this->searchable ?? [];

        foreach ($filterable as $field) {
            if (filled($filters[$field] ?? null)) {
                $query->where($field, $filters[$field]);
            }
        }

        if (filled($filters['search'] ?? null) && !empty($searchable)) {
            $query->where(function (Builder $q) use ($searchable, $filters) {
                foreach ($searchable as $field) {
                    $q->orWhere($field, 'like', '%' . $filters['search'] . '%');
                }
            });
        }

        $sortable = array_merge($filterable, $searchable);
        if (filled($filters['sort_by'] ?? null) && in_array($filters['sort_by'], $sortable, true)) {
            $direction = strtolower($filters['sort_dir'] ?? 'asc') === 'desc' ? 'desc' : 'asc';
            $query->orderBy($filters['sort_by'], $direction);
        }

        return $query;
    }
}
