<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CategoryStoreRequest;
use App\Http\Requests\Admin\CategoryUpdateRequest;

use App\Domain\Categories\Queries\CategoryTableQuery;
use App\Domain\Categories\Services\CategoryService;

use App\Models\Category;
use App\Exports\CategoriesTemplateExport;
use App\Exports\CategoriesExport;
use App\Imports\CategoriesImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Maatwebsite\Excel\Validators\ValidationException as ExcelValidationException;

use Yajra\DataTables\Facades\DataTables;

class CategoryController extends Controller
{
    public function index()
    {
        return view('super.categories.index');
    }

    public function template()
    {
        return Excel::download(new CategoriesTemplateExport(), 'template-kategori.xlsx');
    }

    public function export()
    {
        return Excel::download(new CategoriesExport(), 'kategori-' . now()->format('Y-m-d-His') . '.xlsx');
    }

    public function import(Request $request, CategoryService $service)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240']], [
            'file.required' => __('master_validation.validation.file'),
            'file.file' => __('master_validation.validation.file'),
            'file.mimes' => __('master_validation.validation.mimes'),
            'file.max' => __('master_validation.validation.file_max'),
            'file.uploaded' => __('master_validation.validation.uploaded'),
        ]);

        try {
            Excel::import(new CategoriesImport($service), $request->file('file'));
        } catch (ExcelValidationException $exception) {
            $message = collect($exception->failures())
                ->map(fn ($failure) => __('master_validation.row_error', [
                    'row' => $failure->row(),
                    'errors' => implode(', ', $failure->errors()),
                ]))
                ->take(10)
                ->implode(' | ');

            return back()->withErrors(['file' => $message ?: __('ui.master.invalid_import', ['type' => __('ui.common.category')])]);
        } catch (\Throwable $exception) {
            report($exception);
            return back()->withErrors(['file' => __('categories.import_failed')]);
        }

        return redirect()->route('super.categories.index')->with('category_import_success', __('ui.master.imported', ['type' => __('ui.common.category')]));
    }

    public function dt(CategoryTableQuery $q)
    {
        return DataTables::eloquent($q->builder())

            // =========================
            // STATUS
            // =========================
            ->addColumn('status', function (Category $category) {
                return $category->is_active
                    ? __('ui.master.status_active')
                    : __('ui.master.status_inactive');
            })

            // =========================
            // ACTIONS
            // =========================
            ->addColumn('actions', function (Category $category) {

                $actions = [

                    // EDIT
                    [
                        'type' => 'edit',

                        'label' => __('ui.common.edit'),

                        'icon' => 'edit-2',

                        'update_url' => route(
                            'super.categories.update',
                            $category->getRouteKey()
                        ),

                        'payload' => [
                            'id' => $category->id,
                            'code' => $category->code,
                            'name' => $category->name,
                            'description' => $category->description,
                            'is_active' => $category->is_active,
                        ],
                    ],

                    // DELETE
                    [
                        'type' => 'delete',

                        'url' => route(
                            'super.categories.destroy',
                            $category->getRouteKey()
                        ),

                        'label' => __('ui.common.delete'),

                        'icon' => 'trash-2',

                        'confirm' =>
                        __('ui.master.delete_confirmation', ['type' => __('ui.common.category'), 'name' => $category->name]),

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

    // =========================
    // STORE
    // =========================

    public function store(
        CategoryStoreRequest $request,
        CategoryService $service
    ) {
        $category = $service->create(
            $request->validated()
        );

        return $request->ajax() || $request->expectsJson()
            ? response()->json([
                'message' => __('ui.master.created', ['type' => __('ui.common.category')]),
                'id' => $category->id,
            ], 201)

            : back()->with(
                'success',
                __('ui.master.created', ['type' => __('ui.common.category')])
            );
    }

    // =========================
    // UPDATE
    // =========================

    public function update(
        CategoryUpdateRequest $request,
        Category $category,
        CategoryService $service
    ) {
        $service->update(
            $category,
            $request->validated()
        );

        return $request->ajax() || $request->expectsJson()
            ? response()->json([
                'message' => __('ui.master.updated', ['type' => __('ui.common.category')]),
            ])

            : back()->with(
                'success',
                __('ui.master.updated', ['type' => __('ui.common.category')])
            );
    }

    // =========================
    // DELETE
    // =========================

    public function destroy(
        Category $category,
        CategoryService $service
    ) {
        // Jangan hapus kategori yang sudah digunakan product
        if ($category->products()->exists()) {

            return response()->json([
                'message' =>
                __('ui.master.in_use_cannot_delete', ['type' => __('ui.common.category')]),
            ], 422);
        }

        $service->delete($category);

        return request()->ajax() || request()->expectsJson()
            ? response()->json([
                'message' => __('ui.master.deleted', ['type' => __('ui.common.category')]),
            ])

            : redirect()
            ->route('super.categories.index')
            ->with(
                'success',
                __('ui.master.deleted', ['type' => __('ui.common.category')])
            );
    }
}
