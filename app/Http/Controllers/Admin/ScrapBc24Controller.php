<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Audit\Services\AuditLogService;
use App\Domain\Companies\Services\CompanyContext;
use App\Http\Controllers\Controller;
use App\Models\ScrapIssueDocument;
use App\Models\ScrapReceiptDocument;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ScrapBc24Controller extends Controller
{
    public const TYPES = [
        'receipt' => [ScrapReceiptDocument::class, 'scrap-receipts', 'receipt_date'],
        'issue' => [ScrapIssueDocument::class, 'scrap-issues', 'issue_date'],
    ];

    public function index(Request $request, CompanyContext $company)
    {
        $type = $request->query('type', $request->user()->can('scrap-receipts.update') ? 'receipt' : 'issue');
        abort_unless(is_string($type) && isset(self::TYPES[$type]), 404);
        [$model, $permission, $dateColumn] = self::TYPES[$type];
        abort_unless($request->user()->can($permission.'.update'), 403);

        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = $filters['search'] ?? null;
        $documents = $model::query()->where('company_id', $company->id())->with('scrapProduct')
            ->when($search, fn (Builder $query) => $query->where(function (Builder $query) use ($search) {
                $query->where('number', 'like', '%'.$search.'%')->orWhere('bc24_number', 'like', '%'.$search.'%');
            }))
            ->orderByDesc($dateColumn)->orderByDesc('id')->paginate(25)->withQueryString();

        $selected = $request->query('document');
        $document = $selected === null ? null : $model::query()->where('company_id', $company->id())
            ->with('scrapProduct')->findOrFail($request->integer('document'));

        return view('super.reports.scrap-bc24', compact('type', 'dateColumn', 'search', 'documents', 'document'));
    }

    public function update(Request $request, string $type, int $document, CompanyContext $company, AuditLogService $audit)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        [$model, $permission] = self::TYPES[$type];
        abort_unless($request->user()->can($permission.'.update'), 403);

        $data = $request->validate([
            'bc24_number' => ['required', 'string', 'max:100'],
            'bc24_date' => ['required', 'date_format:Y-m-d'],
            'bc24_value' => ['required', 'decimal:0,4', 'min:0', 'regex:/^\d{1,20}(?:\.\d{1,4})?$/D'],
        ]);

        DB::transaction(function () use ($model, $document, $company, $audit, $data) {
            $scrap = $model::query()->where('company_id', $company->id())->lockForUpdate()->findOrFail($document);
            $previous = $scrap->only(array_keys($data));
            $scrap->forceFill($data)->save();

            if ($scrap->wasChanged(array_keys($data))) {
                $audit->log('UPDATE', 'BC24', 'BC 2.4 '.$scrap->number, $scrap, $previous, $scrap->only(array_keys($data)));
            }
        });

        return redirect()->route('super.scrap-bc24.index', ['type' => $type, 'document' => $document])
            ->with('status', __('kite_reports.bc24_saved'));
    }
}
