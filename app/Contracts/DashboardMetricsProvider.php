<?php

namespace App\Contracts;

use App\Models\User;
use DateTimeInterface;

/**
 * Reusable query-service contract for role-scoped dashboard KPIs & summaries (DASH-001).
 * Designed so Blade dashboards and future Android JSON APIs share identical authorized queries.
 */
interface DashboardMetricsProvider
{
    /**
     * Return database-backed KPI entries scoped strictly to the authorized actor & context.
     *
     * @param  array<string, mixed>  $scope  Organization/facility identifiers and allowed filters.
     * @return array<int, array{
     *     key: string,
     *     label: string,
     *     value: int|float|string|null,
     *     unit?: string,
     *     source: string,
     *     calculation: string,
     *     status_filter?: string,
     *     ca_approved?: bool
     * }>
     */
    public function metricsFor(
        User $actor,
        array $scope = [],
        ?DateTimeInterface $from = null,
        ?DateTimeInterface $to = null
    ): array;
}
