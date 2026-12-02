<?php

namespace App\Domain\Purchasing\Queries\Concerns;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

trait AppliesDateRange
{
    protected function applyDateRange(Builder $query, string $column, ?string $fromDate, ?string $toDate): Builder
    {
        if ($fromDate) {
            $query->where($column, '>=', CarbonImmutable::parse($fromDate)->startOfDay());
        }

        if ($toDate) {
            $query->where($column, '<', CarbonImmutable::parse($toDate)->addDay()->startOfDay());
        }

        return $query;
    }

    protected function applyDocumentDateRange(Builder $query, ?string $fromDate, ?string $toDate): Builder
    {
        $date = DB::raw('COALESCE(document_date, DATE(created_at))');

        return $query
            ->when($fromDate, fn (Builder $query) => $query->where($date, '>=', $fromDate))
            ->when($toDate, fn (Builder $query) => $query->where($date, '<=', $toDate));
    }
}
