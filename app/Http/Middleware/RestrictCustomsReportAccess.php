<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RestrictCustomsReportAccess
{
    public const ROLE = 'bea_cukai';

    public const PERMISSION = 'bc-reports.view';

    public const LANDING = 'super.reports.incoming.index';

    public const REPORTS = [
        'incoming' => 'incoming',
        'outgoing' => 'outgoing',
        'material-mutation' => 'material_mutation',
        'wip-position' => 'wip_position',
        'finished-goods-mutation' => 'finished_goods_mutation',
        'capital-goods-mutation' => 'capital_goods_mutation',
        'reject-scrap-mutation' => 'reject_scrap_mutation',
        'production-plan' => 'production_plan',
        'daily-production-status' => 'daily_production_status',
        'production-result' => 'production_result',
        'supplier-return' => 'supplier_return',
        'warehouse-return' => 'warehouse_return',
        'finished-goods-return' => 'finished_goods_return',
    ];

    public static function appliesTo(?User $user): bool
    {
        return $user !== null && $user->hasRole(self::ROLE) && ! $user->isSuperAdmin();
    }

    public function handle(Request $request, Closure $next): Response
    {
        if (! self::appliesTo($request->user())) {
            return $next($request);
        }

        if ($request->isMethod('POST') && $request->routeIs('logout', 'locale.update')) {
            return $next($request);
        }

        abort_unless($request->isMethodSafe(), 403);

        if ($request->is('/') || $request->routeIs('login', 'super.dashboard', 'super.dashboard.redirect')) {
            return redirect()->route(self::LANDING);
        }

        $indexRoutes = array_map(fn (string $report) => "super.reports.{$report}.index", array_keys(self::REPORTS));
        $traceRoutes = [
            'super.reports.incoming.trace',
            'super.reports.incoming.trace.results',
            'super.reports.outgoing.trace',
            'super.reports.outgoing.trace.results',
        ];

        abort_unless($request->user()->can(self::PERMISSION)
            && $request->routeIs(...[...$indexRoutes, ...$traceRoutes])
            && ! $request->boolean('export'), 403);

        return $next($request);
    }
}
