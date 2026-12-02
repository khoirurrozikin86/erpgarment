<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Units\Queries\UnitTableQuery;
use App\Domain\Units\Services\UnitService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UnitStoreRequest;
use App\Http\Requests\Admin\UnitUpdateRequest;
use App\Models\Unit;
use App\Exports\UnitsTemplateExport;
use App\Exports\UnitsExport;
use App\Imports\UnitsImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;
use Yajra\DataTables\Facades\DataTables;

class UnitController extends Controller
{
    public function index()
    {
        return view('super.units.index');
    }

    public function template()
    {
        return Excel::download(new UnitsTemplateExport(), 'template-satuan.xlsx');
    }

    public function export()
    {
        return Excel::download(new UnitsExport(), 'satuan-' . now()->format('Y-m-d-His') . '.xlsx');
    }

    public function import(Request $request, UnitService $service)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']], [
            'file.required' => __('master_validation.validation.file'),
            'file.file' => __('master_validation.validation.file'),
            'file.mimes' => __('master_validation.validation.mimes'),
            'file.max' => __('master_validation.validation.file_max'),
            'file.uploaded' => __('master_validation.validation.uploaded'),
        ]);

        try {
            Excel::import(new UnitsImport($service), $request->file('file'));
        } catch (ExcelValidationException $exception) {
            $message = collect($exception->failures())
                ->map(fn ($failure) => __('master_validation.row_error', [
                    'row' => $failure->row(),
                    'errors' => implode(', ', $failure->errors()),
                ]))
                ->take(10)
                ->implode(' | ');

            return back()->withErrors(['file' => $message ?: __('ui.master.invalid_import', ['type' => __('ui.common.unit')])]);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['file' => __('ui.master.unit_import_failed')]);
        }

        return redirect()->route('super.units.index')->with('unit_import_success', __('ui.master.imported', ['type' => __('ui.common.unit')]));
    }

    public function dt(UnitTableQuery $q)
    {
        return DataTables::eloquent($q->builder())

            ->addColumn('status', function (Unit $unit) {
                return $unit->is_active
                    ? __('ui.master.status_active')
                    : __('ui.master.status_inactive');
            })

            ->addColumn('actions', function (Unit $unit) {

                $actions = [
                    [
                        'type' => 'edit',
                        'label' => __('ui.common.edit'),
                        'icon' => 'edit-2',

                        'update_url' => route(
                            'super.units.update',
                            $unit->getRouteKey()
                        ),

                        'payload' => [
                            'id' => $unit->id,
                            'code' => $unit->code,
                            'name' => $unit->name,
                            'symbol' => $unit->symbol,
                            'description' => $unit->description,
                            'is_active' => $unit->is_active,
                        ],
                    ],

                    [
                        'type' => 'delete',
                        'url' => route(
                            'super.units.destroy',
                            $unit->getRouteKey()
                        ),
                        'label' => __('ui.common.delete'),
                        'icon' => 'trash-2',
                        'confirm' => __('ui.master.delete_confirmation', ['type' => __('ui.common.unit'), 'name' => $unit->name]),
                        'disabled' => false,
                    ],
                ];

                return view(
                    'admin.partials.table-actions',
                    compact('actions')
                )->render();
            })

            ->rawColumns([
                'status',
                'actions',
            ])

            ->toJson();
    }

    public function store(
        UnitStoreRequest $request,
        UnitService $service
    ) {
        $unit = $service->create(
            $request->validated()
        );

        return $request->ajax() || $request->expectsJson()
            ? response()->json([
                'message' => __('ui.master.created', ['type' => __('ui.common.unit')]),
                'id' => $unit->id,
            ], 201)
            : back()->with(
                'success',
                __('ui.master.created', ['type' => __('ui.common.unit')])
            );
    }

    public function update(
        UnitUpdateRequest $request,
        Unit $unit,
        UnitService $service
    ) {
        $service->update(
            $unit,
            $request->validated()
        );

        return $request->ajax() || $request->expectsJson()
            ? response()->json([
                'message' => __('ui.master.updated', ['type' => __('ui.common.unit')]),
            ])
            : back()->with(
                'success',
                __('ui.master.updated', ['type' => __('ui.common.unit')])
            );
    }

    public function destroy(
        Unit $unit,
        UnitService $service
    ) {
        if ($unit->products()->exists()) {
            return response()->json([
                'message' =>
                __('ui.master.in_use_cannot_delete', ['type' => __('ui.common.unit')]),
            ], 422);
        }

        $service->delete($unit);

        return request()->ajax() || request()->expectsJson()
            ? response()->json([
                'message' => __('ui.master.deleted', ['type' => __('ui.common.unit')]),
            ])
            : redirect()
            ->route('super.units.index')
            ->with(
                'success',
                __('ui.master.deleted', ['type' => __('ui.common.unit')])
            );
    }
}
