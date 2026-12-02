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

    public const LANDING = 'super.reports.kite.index';

    public const LANDING_PARAMETERS = ['report' => 'pemasukan-bahan-baku'];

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

        if ($request->routeIs('profile.edit', 'profile.signature')) {
            return $next($request);
        }

        abort_unless($request->isMethodSafe(), 403);

        if ($request->is('/') || $request->routeIs('login', 'super.dashboard', 'super.dashboard.redirect')) {
            return redirect()->route(self::LANDING, self::LANDING_PARAMETERS);
        }

        $kiteReport = $request->routeIs(self::LANDING);
        $kiteTrace = $request->routeIs(
            'super.reports.kite.pemasukan-bahan-baku.trace',
            'super.reports.kite.pemasukan-bahan-baku.trace.results',
            'super.reports.kite.pengeluaran-hasil-produksi.trace',
            'super.reports.kite.pengeluaran-hasil-produksi.trace.results',
        ) && ! $request->boolean('export');

        abort_unless($request->user()->can(self::PERMISSION) && ($kiteReport || $kiteTrace), 403);

        return $next($request);
    }
}
