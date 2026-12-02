<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Super\{RoleController, PermissionController, UserManageController, UserController};
use App\Http\Controllers\Admin\{
    DashboardController,
    AuditLogController,
    CompanyController,
    GeneralSettingController,
    EmailSettingController,
    DocumentNumberingController,
    CategoryController,
    UnitController,
    SupplierController,
    ImporterController,
    ExporterController,
    CustomerController,
    ProductController,
    BillOfMaterialController,
    ProductionOrderController,
    MaterialRequestController,
    PurchaseRequestController,
    PurchaseOrderController,
    GoodsReceiptController,
    PurchaseReturnController,
    CashBankController,
    CashBankTransferController,
    GeneralCashTransactionController,
    ExchangeRateController,
    TaxRateController,
    OutgoingTaxInvoiceController,
    IncomingTaxInvoiceController,
    TaxRegisterReportController,
    ProductionMaterialCostController,
    FixedAssetController,
    GeneralPurchaseOrderController,
    DirectPurchaseController,
    AccountPayableController,
    ChartOfAccountController,
    JournalEntryController,
    GeneralLedgerController,
    TrialBalanceController,
    BalanceSheetController,
    AccountingPeriodController,
    CustomerInvoiceController,
    CustomerReceivableAccountController,
    CustomerAdvanceController,
    SupplierAdvanceController,
    SupplierPayableAccountController,
    OpeningBalanceController,
    OpeningAdvanceController,
    OpeningDocumentController,
    ProfitLossController,
    PurchaseReportController,
    InventoryReportController,
    CashBankReportController,
    StockController,
    StockCardController,
    FinishedGoodsStockCardController,
    StockOpnameController,
    DamagedItemController,
    LostItemController,
    RawMaterialOrderController,
    MaterialIssueController,
    ProductionReceiptController,
    NonProductionMaterialUsageController,
    WipIssueController,
    ProductionReturnController,
    SupportMaterialOrderController,
    CuttingController,
    SewingController,
    PackingController,
    FinishedGoodsController,
    GoodsSentNoteController,
    DeliveryNoteApprovalController,
    ScrapReceiptController,
    ScrapIssueController,
    ScrapStockCardController,
    EquipmentStockCardController,
    EquipmentReceiptController,
    EquipmentIssueController,
    SubcontractController,
    SubcontractSemiFinishedController,
};

Route::middleware(['auth'])
    ->prefix('super')->name('super.')->group(function () {


        Route::get(
            '/',
            [DashboardController::class, 'index']
        )
            ->name('dashboard')
            ->middleware('role_or_permission:accounting|dashboard.view');

        /* ===== Access Control ===== */

        // ROLES
        Route::middleware('permission:role.read')->get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::middleware('permission:role.read')->get('/roles/dt', [RoleController::class, 'datatable'])->name('roles.dt');
        Route::middleware('permission:role.create')->get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::middleware('permission:role.create')->post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::middleware('permission:role.update')->get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::middleware('permission:role.update')->put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::middleware('permission:role.delete')->delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
        Route::middleware('permission:role.update')->get('/roles/{role}/permissions', [RoleController::class, 'editPermissions'])->name('roles.permissions.edit');
        Route::middleware('permission:role.update')->put('/roles/{role}/permissions', [RoleController::class, 'updatePermissions'])->name('roles.permissions.update');

        // PERMISSIONS
        Route::middleware('permission:permission.read')->get('/permissions', [PermissionController::class, 'index'])->name('permissions.index');
        Route::middleware('permission:permission.read')->get('/permissions/dt', [PermissionController::class, 'datatable'])->name('permissions.dt');
        Route::middleware('permission:permission.create')->get('/permissions/create', [PermissionController::class, 'create'])->name('permissions.create');
        Route::middleware('permission:permission.create')->post('/permissions', [PermissionController::class, 'store'])->name('permissions.store');
        Route::middleware('permission:permission.update')->get('/permissions/{permission}/edit', [PermissionController::class, 'edit'])->name('permissions.edit');
        Route::middleware('permission:permission.update')->put('/permissions/{permission}', [PermissionController::class, 'update'])->name('permissions.update');
        Route::middleware('permission:permission.delete')->delete('/permissions/{permission}', [PermissionController::class, 'destroy'])->name('permissions.destroy');

        // USERS (manajemen user)
        Route::prefix('users')->name('user.')->group(function () {
            Route::middleware('permission:user.read')->get('/', [UserController::class, 'index'])->name('index');
            Route::middleware('permission:user.read')->get('/dt', [UserController::class, 'datatable'])->name('dt');
            Route::middleware('permission:user.create')->get('/create', [UserController::class, 'create'])->name('create');
            Route::middleware('permission:user.create')->post('/', [UserController::class, 'store'])->name('store');
            Route::middleware('permission:user.update')->get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
            Route::middleware('permission:user.update')->put('/{user}', [UserController::class, 'update'])->name('update');
            Route::middleware('permission:user.delete')->delete('/{user}', [UserController::class, 'destroy'])->name('destroy');

            Route::get('/users/export', [UserController::class, 'export'])
                ->name('export');

            Route::middleware('permission:user.update')->put('/{user}/roles', [UserManageController::class, 'syncRoles'])->name('roles.sync');
            Route::middleware('permission:user.update')->put('/{user}/perms', [UserManageController::class, 'syncPermissions'])->name('perms.sync');
        });

        /* ===== Settings ===== */




        Route::prefix('audit-logs')
            ->name('audit-logs.')
            ->group(function () {

                Route::get('/', [
                    AuditLogController::class,
                    'index'
                ])
                    ->middleware('permission:audit-logs.view')
                    ->name('index');

                Route::get('/dt', [
                    AuditLogController::class,
                    'dt'
                ])
                    ->middleware('permission:audit-logs.view')
                    ->name('dt');



                Route::get('/export', [
                    AuditLogController::class,
                    'export'
                ])
                    ->middleware('permission:audit-logs.view')
                    ->name('export');




                Route::get('/{auditLog}', [
                    AuditLogController::class,
                    'show'
                ])
                    ->middleware('permission:audit-logs.view')
                    ->name('show');
            });







        // COMPANY
        Route::prefix('companies')
            ->name('companies.')
            ->group(function () {

                // VIEW
                Route::middleware('permission:company.view')
                    ->get('/', [CompanyController::class, 'index'])
                    ->name('index');

                Route::middleware('permission:company.view')
                    ->get('/dt', [CompanyController::class, 'dt'])
                    ->name('dt');

                // CREATE
                Route::middleware('permission:company.create')
                    ->get('/create', [CompanyController::class, 'create'])
                    ->name('create');

                Route::middleware('permission:company.create')
                    ->post('/', [CompanyController::class, 'store'])
                    ->name('store');

                // UPDATE
                Route::middleware('permission:company.update')
                    ->put('/{company}', [CompanyController::class, 'update'])
                    ->name('update');

                // DELETE
                Route::middleware('permission:company.delete')
                    ->delete('/{company}', [CompanyController::class, 'destroy'])
                    ->name('destroy');
            });


        // SETTINGS

        Route::prefix('settings')->name('settings.')->group(function () {

            Route::middleware('permission:general-settings.view')
                ->get('/general', [GeneralSettingController::class, 'index'])
                ->name('general');

            Route::middleware('permission:general-settings.update')
                ->put('/general', [GeneralSettingController::class, 'update'])
                ->name('general.update');
        });



        Route::prefix('settings')->name('settings.')->group(function () {

            // General
            Route::middleware('permission:general-settings.view')
                ->get('/general', [GeneralSettingController::class, 'index'])
                ->name('general');

            Route::middleware('permission:general-settings.update')
                ->put('/general', [GeneralSettingController::class, 'update'])
                ->name('general.update');


            // Email
            Route::middleware('permission:email-settings.view')
                ->get('/email', [EmailSettingController::class, 'index'])
                ->name('email');

            Route::middleware('permission:email-settings.update')
                ->put('/email', [EmailSettingController::class, 'update'])
                ->name('email.update');

            Route::middleware('permission:email-settings.update')
                ->post('/email/test', [EmailSettingController::class, 'test'])
                ->name('email.test');



            // Document Numbering
            Route::middleware('permission:document-numbering.view')
                ->get('/document-numbering', [
                    DocumentNumberingController::class,
                    'index'
                ])
                ->name('document-numbering');

            Route::middleware('permission:document-numbering.update')
                ->put('/document-numbering/{numbering}', [
                    DocumentNumberingController::class,
                    'update'
                ])
                ->name('document-numbering.update');
        });


        Route::prefix('categories')
            ->name('categories.')
            ->group(function () {

                Route::middleware('permission:categories.view')
                    ->get('/', [
                        CategoryController::class,
                        'index',
                    ])
                    ->name('index');

                Route::middleware('permission:categories.view')
                    ->get('/dt', [
                        CategoryController::class,
                        'dt',
                    ])
                    ->name('dt');

                Route::middleware('permission:categories.view')
                    ->get('/template', [CategoryController::class, 'template'])
                    ->name('template');

                Route::middleware('permission:categories.view')
                    ->get('/export', [CategoryController::class, 'export'])
                    ->name('export');

                Route::middleware('permission:categories.create')
                    ->post('/import', [CategoryController::class, 'import'])
                    ->name('import');

                Route::middleware('permission:categories.create')
                    ->post('/', [
                        CategoryController::class,
                        'store',
                    ])
                    ->name('store');

                Route::middleware('permission:categories.update')
                    ->put('/{category}', [
                        CategoryController::class,
                        'update',
                    ])
                    ->name('update');

                Route::middleware('permission:categories.delete')
                    ->delete('/{category}', [
                        CategoryController::class,
                        'destroy',
                    ])
                    ->name('destroy');
            });





        Route::prefix('units')->name('units.')->group(function () {

            Route::middleware('permission:units.view')
                ->get('/', [UnitController::class, 'index'])
                ->name('index');

            Route::middleware('permission:units.view')
                ->get('/dt', [UnitController::class, 'dt'])
                ->name('dt');

            Route::middleware('permission:units.view')
                ->get('/template', [UnitController::class, 'template'])
                ->name('template');

            Route::middleware('permission:units.view')
                ->get('/export', [UnitController::class, 'export'])
                ->name('export');

            Route::middleware('permission:units.create')
                ->post('/import', [UnitController::class, 'import'])
                ->name('import');

            Route::middleware('permission:units.create')
                ->post('/', [UnitController::class, 'store'])
                ->name('store');

            Route::middleware('permission:units.update')
                ->put('/{unit}', [UnitController::class, 'update'])
                ->name('update');

            Route::middleware('permission:units.delete')
                ->delete('/{unit}', [UnitController::class, 'destroy'])
                ->name('destroy');
        });


        Route::prefix('suppliers')->name('suppliers.')->group(function () {

            Route::middleware('permission:suppliers.view')
                ->get('/', [SupplierController::class, 'index'])
                ->name('index');

            Route::middleware('permission:suppliers.view')
                ->get('/dt', [SupplierController::class, 'dt'])
                ->name('dt');

            Route::middleware('permission:suppliers.view')
                ->get('/export', [SupplierController::class, 'export'])
                ->name('export');

            Route::middleware('permission:suppliers.view')
                ->get('/template', [SupplierController::class, 'template'])
                ->name('template');



            Route::middleware('permission:suppliers.create')
                ->post('/', [SupplierController::class, 'store'])
                ->name('store');

            Route::middleware('permission:suppliers.create')
                ->post('/import', [SupplierController::class, 'import'])
                ->name('import');

            Route::middleware('permission:suppliers.update')
                ->put('/{supplier}', [SupplierController::class, 'update'])
                ->name('update');

            Route::middleware('permission:suppliers.delete')
                ->delete('/{supplier}', [SupplierController::class, 'destroy'])
                ->name('destroy');
        });

        Route::prefix('importers')->name('importers.')->group(function () {
            Route::middleware('permission:importers.view')->get('/', [ImporterController::class, 'index'])->name('index');
            Route::middleware('permission:importers.view')->get('/dt', [ImporterController::class, 'dt'])->name('dt');
            Route::middleware('permission:importers.create')->post('/', [ImporterController::class, 'store'])->name('store');
            Route::middleware('permission:importers.update')->put('/{importer}', [ImporterController::class, 'update'])->name('update');
            Route::middleware('permission:importers.delete')->delete('/{importer}', [ImporterController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('exporters')->name('exporters.')->group(function () {
            Route::middleware('permission:exporters.view')->get('/', [ExporterController::class, 'index'])->name('index');
            Route::middleware('permission:exporters.view')->get('/dt', [ExporterController::class, 'dt'])->name('dt');
            Route::middleware('permission:exporters.create')->post('/', [ExporterController::class, 'store'])->name('store');
            Route::middleware('permission:exporters.update')->put('/{exporter}', [ExporterController::class, 'update'])->name('update');
            Route::middleware('permission:exporters.delete')->delete('/{exporter}', [ExporterController::class, 'destroy'])->name('destroy');
        });


        Route::prefix('material-requests')->name('material-requests.')->group(function () {
            Route::middleware('permission:material-requests.view')->get('/', [MaterialRequestController::class, 'index'])->name('index');
            Route::middleware('permission:material-requests.create')->get('/create', [MaterialRequestController::class, 'index'])->name('create');
            Route::middleware('permission:material-requests.view')->get('/dt', [MaterialRequestController::class, 'dt'])->name('dt');
            Route::middleware('permission:material-requests.view')->get('/export', [MaterialRequestController::class, 'export'])->name('export');
            Route::middleware('permission:material-requests.create')->get('/bom-requirements', [MaterialRequestController::class, 'bomRequirements'])->name('bom-requirements');
            Route::middleware('permission:material-requests.create')->get('/material-orders/{productionOrder}/requirements', [MaterialRequestController::class, 'productionOrderRequirements'])->name('material-order-requirements');
            Route::middleware('permission:material-requests.view')->get('/{materialRequest}', [MaterialRequestController::class, 'show'])->name('show');
            Route::middleware('permission:material-requests.view')->get('/{materialRequest}/pdf', [MaterialRequestController::class, 'pdf'])->name('pdf');
            Route::middleware('permission:material-requests.view')->get('/{materialRequest}/pdf/download', [MaterialRequestController::class, 'downloadPdf'])->name('pdf.download');
            Route::middleware('permission:material-requests.create')->post('/', [MaterialRequestController::class, 'store'])->name('store');
            Route::middleware('permission:material-requests.delete')->delete('/{materialRequest}', [MaterialRequestController::class, 'destroy'])->name('destroy');
            Route::middleware('permission:material-requests.approve')->put('/{materialRequest}/approve', [MaterialRequestController::class, 'approve'])->name('approve');
            Route::middleware('permission:material-requests.approve')->put('/{materialRequest}/reject', [MaterialRequestController::class, 'reject'])->name('reject');
            Route::middleware('permission:material-requests.issue')->put('/{materialRequest}/issue', [MaterialRequestController::class, 'issue'])->name('issue');
        });

        Route::prefix('material-orders')->name('material-orders.')->group(function () {
            Route::middleware('permission:production-orders.view')->get('/', [ProductionOrderController::class, 'index'])->name('index');
            Route::middleware('permission:production-orders.view')->get('/export', [ProductionOrderController::class, 'export'])->name('export');
            Route::middleware('permission:production-orders.create')->get('/import-template', [ProductionOrderController::class, 'importTemplate'])->name('import-template');
            Route::middleware('permission:production-orders.create')->post('/import-lines', [ProductionOrderController::class, 'importLines'])->name('import-lines');
            Route::middleware('permission:production-orders.create')->get('/full-import-template', [ProductionOrderController::class, 'fullImportTemplate'])->name('full-import-template');
            Route::middleware('permission:production-orders.create')->post('/full-import', [ProductionOrderController::class, 'fullImport'])->name('full-import');
            Route::middleware('permission:production-orders.create')->get('/create', [ProductionOrderController::class, 'create'])->name('create');
            Route::middleware('permission:production-orders.update')->get('/{productionOrder}/edit', [ProductionOrderController::class, 'edit'])->name('edit');
            Route::middleware('permission:production-orders.view')->get('/{productionOrder}/progress', [ProductionOrderController::class, 'progress'])->name('progress');
            Route::middleware('permission:production-orders.view')->get('/{productionOrder}', [ProductionOrderController::class, 'show'])->name('show');
            Route::middleware('permission:production-orders.update')->post('/{productionOrder}/stages', [ProductionOrderController::class, 'recordStage'])->name('stages.store');
            Route::middleware('permission:production-orders.create')->post('/', [ProductionOrderController::class, 'store'])->name('store');
            Route::middleware('permission:production-orders.update')->put('/{productionOrder}', [ProductionOrderController::class, 'update'])->name('update');
            Route::middleware('permission:production-orders.delete')->delete('/{productionOrder}', [ProductionOrderController::class, 'destroy'])->name('destroy');
            Route::middleware('permission:production-orders.release')->put('/{productionOrder}/transition', [ProductionOrderController::class, 'transition'])->name('transition');
        });

        Route::prefix('support-material-orders')->name('support-material-orders.')->group(function () {
            Route::middleware('permission:support-material-orders.view')->get('/', [SupportMaterialOrderController::class, 'index'])->name('index');
            Route::middleware('permission:support-material-orders.view')->get('/dt', [SupportMaterialOrderController::class, 'dt'])->name('dt');
            Route::middleware('permission:support-material-orders.view')->get('/export', [SupportMaterialOrderController::class, 'export'])->name('export');
            Route::middleware('permission:support-material-orders.view')->get('/products/dt', [SupportMaterialOrderController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:support-material-orders.create')->get('/create', [SupportMaterialOrderController::class, 'create'])->name('create');
            Route::middleware('permission:support-material-orders.update')->get('/items/{item}/edit', [SupportMaterialOrderController::class, 'edit'])->name('edit');
            Route::middleware('permission:support-material-orders.create')->get('/number-preview', [SupportMaterialOrderController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:support-material-orders.create')->post('/items', [SupportMaterialOrderController::class, 'store'])->name('store');
            Route::middleware('permission:support-material-orders.update')->put('/items/{item}', [SupportMaterialOrderController::class, 'update'])->name('update');
            Route::middleware('permission:support-material-orders.delete')->delete('/items/{item}', [SupportMaterialOrderController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('cutting')->name('cutting.')->group(function () {
            Route::middleware('permission:cutting.view')->get('/', [CuttingController::class,'index'])->name('index');
            Route::middleware('permission:cutting.view')->get('/dt', [CuttingController::class,'dt'])->name('dt');
            Route::middleware('permission:cutting.view')->get('/variant-summary', [CuttingController::class, 'variantSummary'])->name('variant-summary');
            Route::middleware('permission:cutting.view')->get('/export', [CuttingController::class,'export'])->name('export');
            Route::middleware('permission:cutting.create')->get('/create', [CuttingController::class,'create'])->name('create');
            Route::middleware('permission:cutting.create')->get('/number-preview', [CuttingController::class,'preview'])->name('number-preview');
            Route::middleware('permission:cutting.create')->get('/production-orders/dt', [CuttingController::class,'ordersDt'])->name('production-orders.dt');
            Route::middleware('permission:cutting.create')->get('/materials/dt', [CuttingController::class,'materialsDt'])->name('materials.dt');
            Route::middleware('permission:cutting.create')->post('/', [CuttingController::class,'store'])->name('store');
            Route::middleware('permission:cutting.update')->put('/{entry}', [CuttingController::class,'update'])->name('update');
            Route::middleware('permission:cutting.update')->get('/{entry}/edit', [CuttingController::class,'edit'])->name('edit');
            Route::middleware('permission:cutting.delete')->delete('/{entry}', [CuttingController::class,'destroy'])->name('destroy');
        });

        Route::prefix('sewing')->name('sewing.')->group(function () {
            Route::middleware('permission:sewing.view')->get('/', [SewingController::class,'index'])->name('index');
            Route::middleware('permission:sewing.create')->get('/create', [SewingController::class,'create'])->name('create');
            Route::middleware('permission:sewing.view')->get('/dt', [SewingController::class,'dt'])->name('dt');
            Route::middleware('permission:sewing.view')->get('/summary/dt', [SewingController::class,'summaryDt'])->name('summary.dt');
            Route::middleware('permission:sewing.view')->get('/export', [SewingController::class,'export'])->name('export');
            Route::middleware('permission:sewing.create')->get('/number-preview', [SewingController::class,'preview'])->name('number-preview');
            Route::middleware('permission:sewing.create')->get('/production-orders/dt', [SewingController::class,'ordersDt'])->name('production-orders.dt');
            Route::middleware('permission:sewing.create|sewing.update')->get('/materials/dt', [SewingController::class,'materialsDt'])->name('materials.dt');
            Route::middleware('permission:sewing.create')->get('/production-orders/{order}/details', [SewingController::class,'orderDetails'])->name('production-orders.details');
            Route::middleware('permission:sewing.create')->post('/', [SewingController::class,'store'])->name('store');
            Route::middleware('permission:sewing.update')->put('/{entry}', [SewingController::class,'update'])->name('update');
            Route::middleware('permission:sewing.delete')->delete('/{entry}', [SewingController::class,'destroy'])->name('destroy');
        });

        Route::prefix('packing')->name('packing.')->group(function () {
            Route::middleware('permission:packing.view')->get('/', [PackingController::class,'index'])->name('index');
            Route::middleware('permission:packing.view')->get('/dt', [PackingController::class,'dt'])->name('dt');
            Route::middleware('permission:packing.view')->get('/summary/dt', [PackingController::class,'summaryDt'])->name('summary.dt');
            Route::middleware('permission:packing.view')->get('/export', [PackingController::class,'export'])->name('export');
            Route::middleware('permission:packing.create')->get('/create', [PackingController::class, 'create'])->name('create');
            Route::middleware('permission:packing.update')->get('/{entry}/edit', [PackingController::class, 'edit'])->name('edit');
            Route::middleware('permission:packing.create')->get('/number-preview', [PackingController::class,'preview'])->name('number-preview');
            Route::middleware('permission:packing.create')->get('/production-orders/dt', [PackingController::class,'ordersDt'])->name('production-orders.dt');
            Route::middleware('permission:packing.create|packing.update')->get('/materials/dt', [PackingController::class,'materialsDt'])->name('materials.dt');
            Route::middleware('permission:packing.create')->post('/', [PackingController::class,'store'])->name('store');
            Route::middleware('permission:packing.update')->put('/{entry}', [PackingController::class,'update'])->name('update');
            Route::middleware('permission:packing.delete')->delete('/{entry}', [PackingController::class,'destroy'])->name('destroy');
        });

        Route::prefix('finished-goods')->name('finished-goods.')->group(function () {
            Route::middleware('permission:finished-goods.view')->get('/', [FinishedGoodsController::class, 'index'])->name('index');
            Route::middleware('permission:finished-goods.view')->get('/dt', [FinishedGoodsController::class, 'dt'])->name('dt');
            Route::middleware('permission:finished-goods.view')->get('/summary/dt', [FinishedGoodsController::class, 'summaryDt'])->name('summary.dt');
            Route::middleware('permission:finished-goods.view')->get('/export', [FinishedGoodsController::class, 'export'])->name('export');
            Route::middleware('permission:finished-goods.create')->get('/create', [FinishedGoodsController::class, 'create'])->name('create');
            Route::middleware('permission:finished-goods.update')->get('/{entry}/edit', [FinishedGoodsController::class, 'edit'])->name('edit');
            Route::middleware('permission:finished-goods.view')->get('/{entry}/materials', [FinishedGoodsController::class, 'materials'])->name('materials');
            Route::middleware('permission:finished-goods.create')->get('/number-preview', [FinishedGoodsController::class, 'preview'])->name('number-preview');
            Route::middleware('permission:finished-goods.create')->get('/orders/dt', [FinishedGoodsController::class, 'ordersDt'])->name('orders.dt');
            Route::middleware('permission:finished-goods.create')->post('/', [FinishedGoodsController::class, 'store'])->name('store');
            Route::middleware('permission:finished-goods.update')->put('/{entry}', [FinishedGoodsController::class, 'update'])->name('update');
            Route::middleware('permission:finished-goods.delete')->delete('/{entry}', [FinishedGoodsController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('goods-sent-notes')->name('goods-sent-notes.')->group(function () {
            Route::middleware('permission:goods-sent-notes.view')->get('/', [GoodsSentNoteController::class, 'index'])->name('index');
            Route::middleware('permission:goods-sent-notes.view')->get('/dt', [GoodsSentNoteController::class, 'dt'])->name('dt');
            Route::middleware('permission:goods-sent-notes.view')->get('/summary/dt', [GoodsSentNoteController::class, 'summaryDt'])->name('summary.dt');
            Route::middleware('permission:goods-sent-notes.view')->get('/export', [GoodsSentNoteController::class, 'export'])->name('export');
            Route::middleware('permission:goods-sent-notes.create')->get('/number-preview', [GoodsSentNoteController::class, 'preview'])->name('number-preview');
            Route::middleware('permission:goods-sent-notes.create')->get('/orders/dt', [GoodsSentNoteController::class, 'ordersDt'])->name('orders.dt');
            Route::middleware('permission:goods-sent-notes.create')->get('/create', [GoodsSentNoteController::class, 'create'])->name('create');
            Route::middleware('permission:goods-sent-notes.create')->post('/', [GoodsSentNoteController::class, 'store'])->name('store');
            Route::middleware('permission:goods-sent-notes.update')->put('/{note}', [GoodsSentNoteController::class, 'update'])->name('update');
            Route::middleware('permission:goods-sent-notes.delete')->delete('/{note}', [GoodsSentNoteController::class, 'destroy'])->name('destroy');
            Route::middleware('permission:goods-sent-notes.view')->get('/{note}/print', [GoodsSentNoteController::class, 'print'])->name('print');
            Route::middleware('permission:goods-sent-notes.update')->get('/{note}/edit', [GoodsSentNoteController::class, 'edit'])->name('edit');
            Route::middleware('permission:goods-sent-notes.view')->get('/{note}', [GoodsSentNoteController::class, 'show'])->name('show');
        });

        Route::prefix('delivery-note-approvals')->name('delivery-note-approvals.')->group(function () {
            Route::middleware('permission:goods-sent-approvals.view')->get('/', [DeliveryNoteApprovalController::class, 'index'])->name('index');
            Route::middleware('permission:goods-sent-approvals.view')->get('/dt', [DeliveryNoteApprovalController::class, 'dt'])->name('dt');
            Route::middleware('permission:goods-sent-approvals.view')->get('/{note}', [DeliveryNoteApprovalController::class, 'show'])->name('show');
            Route::middleware('permission:goods-sent-approvals.approve')->post('/{note}/approve', [DeliveryNoteApprovalController::class, 'approve'])->name('approve');
            Route::middleware('permission:goods-sent-approvals.cancel')->post('/{note}/cancel', [DeliveryNoteApprovalController::class, 'cancel'])->name('cancel');
        });

        Route::prefix('purchase-requests')->name('purchase-requests.')->group(function () {
            Route::middleware('permission:purchase-requests.view')->get('/', [PurchaseRequestController::class, 'index'])->name('index');
            Route::middleware('permission:purchase-requests.view')->get('/dt', [PurchaseRequestController::class, 'dt'])->name('dt');
            Route::middleware('permission:purchase-requests.view')->get('/export', [PurchaseRequestController::class, 'export'])->name('export');
            Route::middleware('permission:purchase-requests.create')->get('/material-requests/eligible', [PurchaseRequestController::class, 'eligible'])->name('eligible');
            Route::middleware('permission:purchase-requests.create')->get('/material-requests/eligible/{materialRequestId}', [PurchaseRequestController::class, 'source'])->whereNumber('materialRequestId')->name('source');
            Route::middleware('permission:purchase-requests.create')->get('/create', [PurchaseRequestController::class, 'create'])->name('create');
            Route::middleware('permission:purchase-requests.create')->post('/', [PurchaseRequestController::class, 'store'])->name('store');
            Route::middleware('permission:purchase-requests.view')->get('/{purchaseRequest}', [PurchaseRequestController::class, 'show'])->name('show');
            Route::middleware('permission:purchase-requests.view')->get('/{purchaseRequest}/pdf', [PurchaseRequestController::class, 'pdf'])->name('pdf');
            Route::middleware('permission:purchase-requests.view')->get('/{purchaseRequest}/pdf/download', [PurchaseRequestController::class, 'downloadPdf'])->name('pdf.download');
            Route::middleware(['role:manager_indonesia', 'permission:purchase-requests.approve'])->put('/{purchaseRequest}/approve', [PurchaseRequestController::class, 'approve'])->name('approve');
            Route::middleware(['role:manager_indonesia', 'permission:purchase-requests.approve'])->put('/{purchaseRequest}/reject', [PurchaseRequestController::class, 'reject'])->name('reject');
        });

        Route::prefix('purchase-order-check')->name('purchase-order-check.')->middleware('permission:purchase-orders.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\PurchaseOrderCheckController::class, 'index'])->name('index');
            Route::get('/dt', [\App\Http\Controllers\Admin\PurchaseOrderCheckController::class, 'datatable'])->name('dt');
            Route::get('/{purchaseOrder}', [\App\Http\Controllers\Admin\PurchaseOrderCheckController::class, 'show'])->whereNumber('purchaseOrder')->name('show');
        });

        Route::prefix('purchase-orders')->name('purchase-orders.')->group(function () {
            Route::middleware('permission:purchase-orders.view')->get('/', [PurchaseOrderController::class, 'index'])->name('index');
            Route::middleware('permission:purchase-orders.view')->get('/dt', [PurchaseOrderController::class, 'dt'])->name('dt');
            Route::middleware('permission:purchase-orders.view')->get('/export', [PurchaseOrderController::class, 'export'])->name('export');
            Route::middleware('permission:purchase-orders.create')->get('/purchase-requests/eligible', [PurchaseOrderController::class, 'eligible'])->name('eligible');
            Route::middleware('permission:purchase-orders.create')->get('/purchase-requests/eligible/{purchaseRequestId}', [PurchaseOrderController::class, 'source'])->whereNumber('purchaseRequestId')->name('source');
            Route::middleware('permission:purchase-orders.create')->get('/create', [PurchaseOrderController::class, 'create'])->name('create');
            Route::middleware('permission:purchase-orders.create')->post('/', [PurchaseOrderController::class, 'store'])->name('store');
            Route::middleware('permission:purchase-orders.view')->get('/{purchaseOrder}', [PurchaseOrderController::class, 'show'])->name('show');
            Route::middleware('permission:purchase-orders.view')->get('/{purchaseOrder}/pdf', [PurchaseOrderController::class, 'pdf'])->name('pdf');
            Route::middleware('permission:purchase-orders.view')->get('/{purchaseOrder}/pdf/download', [PurchaseOrderController::class, 'downloadPdf'])->name('pdf.download');
            Route::middleware('permission:purchase-orders.view')->get('/{purchaseOrder}/emails', [PurchaseOrderController::class, 'emailHistory'])->name('emails');
            Route::middleware('permission:purchase-orders.create')->put('/{purchaseOrder}/submit', [PurchaseOrderController::class, 'submitApproval'])->name('submit');
            Route::middleware(['role:manager_china', 'permission:purchase-orders.approve'])->put('/{purchaseOrder}/review', [PurchaseOrderController::class, 'reviewApproval'])->name('review');
            Route::middleware('permission:purchase-orders.issue')->put('/{purchaseOrder}/issue', [PurchaseOrderController::class, 'issue'])->name('issue');
            Route::middleware('permission:purchase-orders.email')->post('/{purchaseOrder}/email', [PurchaseOrderController::class, 'email'])->name('email');
        });

        Route::prefix('goods-receipts')->name('goods-receipts.')->group(function () {
            Route::middleware('permission:goods-receipts.view')->get('/', [GoodsReceiptController::class, 'index'])->name('index');
            Route::middleware('permission:goods-receipts.view')->get('/dt', [GoodsReceiptController::class, 'dt'])->name('dt');
            Route::middleware('permission:goods-receipts.view')->get('/export', [GoodsReceiptController::class, 'export'])->name('export');
            Route::middleware('permission:goods-receipts.create')->get('/purchase-orders/eligible', [GoodsReceiptController::class, 'eligible'])->name('eligible');
            Route::middleware('permission:goods-receipts.create')->get('/purchase-orders/eligible/{purchaseOrderId}', [GoodsReceiptController::class, 'source'])->whereNumber('purchaseOrderId')->name('source');
            Route::middleware('permission:goods-receipts.create')->get('/create', [GoodsReceiptController::class, 'create'])->name('create');
            Route::middleware('permission:goods-receipts.create')->post('/', [GoodsReceiptController::class, 'store'])->name('store');
            Route::middleware('permission:goods-receipts.approve')->put('/{goodsReceipt}/approve', [GoodsReceiptController::class, 'approve'])->name('approve');
            Route::middleware('permission:goods-receipts.delete')->delete('/{goodsReceipt}', [GoodsReceiptController::class, 'destroy'])->name('destroy');
            Route::middleware('permission:goods-receipts.view')->get('/{goodsReceipt}', [GoodsReceiptController::class, 'show'])->name('show');
            Route::middleware('permission:goods-receipts.view')->get('/{goodsReceipt}/pdf', [GoodsReceiptController::class, 'pdf'])->name('pdf');
            Route::middleware('permission:goods-receipts.view')->get('/{goodsReceipt}/pdf/download', [GoodsReceiptController::class, 'downloadPdf'])->name('pdf.download');
        });

        Route::prefix('purchase-returns')->name('purchase-returns.')->group(function () {
            Route::middleware('permission:purchase-returns.view')->get('/', [PurchaseReturnController::class, 'index'])->name('index');
            Route::middleware('permission:purchase-returns.view')->get('/dt', [PurchaseReturnController::class, 'dt'])->name('dt');
            Route::middleware('permission:purchase-returns.create')->get('/goods-receipts/eligible', [PurchaseReturnController::class, 'eligible'])->name('eligible');
            Route::middleware('permission:purchase-returns.create')->get('/goods-receipts/eligible/{goodsReceiptId}', [PurchaseReturnController::class, 'source'])->whereNumber('goodsReceiptId')->name('source');
            Route::middleware('permission:purchase-returns.create')->get('/create', [PurchaseReturnController::class, 'create'])->name('create');
            Route::middleware('permission:purchase-returns.create')->post('/', [PurchaseReturnController::class, 'store'])->name('store');
            Route::middleware('permission:purchase-returns.delete')->delete('/{purchaseReturn}', [PurchaseReturnController::class, 'destroy'])->name('destroy');
            Route::middleware('permission:purchase-returns.view')->get('/{purchaseReturn}', [PurchaseReturnController::class, 'show'])->name('show');
            Route::middleware('permission:purchase-returns.view')->get('/{purchaseReturn}/pdf', [PurchaseReturnController::class, 'pdf'])->name('pdf');
            Route::middleware('permission:purchase-returns.view')->get('/{purchaseReturn}/pdf/download', [PurchaseReturnController::class, 'downloadPdf'])->name('pdf.download');
        });

        Route::prefix('account-payable')->name('account-payable.')->group(function () {
            Route::middleware('permission:account-payable.view')->get('/', [AccountPayableController::class, 'index'])->name('index');
            Route::middleware('permission:account-payable.view')->get('/dt', [AccountPayableController::class, 'dt'])->name('dt');
            Route::middleware('permission:account-payable.pay')->post('/receipts/{goodsReceipt}/payments', [AccountPayableController::class, 'pay'])->name('payments.store');
            Route::middleware('permission:account-payable.view')->get('/receipts/{goodsReceipt}/payments', [AccountPayableController::class, 'history'])->name('payments.history');
        });

        Route::prefix('customer-invoices')->name('customer-invoices.')->middleware('permission:customer-invoice.view')->group(function () {
            Route::get('/', [CustomerInvoiceController::class, 'index'])->name('index');
            Route::get('/create', [CustomerInvoiceController::class, 'create'])->middleware('permission:customer-invoice.issue')->name('create');
            Route::get('/shipments/{shipment}/lines', [CustomerInvoiceController::class, 'shipmentLines'])
                ->whereNumber('shipment')->middleware('permission:customer-invoice.issue')->name('shipment-lines');
            Route::post('/', [CustomerInvoiceController::class, 'store'])->middleware('permission:customer-invoice.issue')->name('store');
            Route::get('/{invoice}', [CustomerInvoiceController::class, 'show'])->whereNumber('invoice')->name('show');
            Route::get('/{invoice}/pdf', [CustomerInvoiceController::class, 'pdf'])->whereNumber('invoice')->name('pdf');
            Route::post('/{invoice}/receipts', [CustomerInvoiceController::class, 'receive'])
                ->whereNumber('invoice')->middleware('permission:customer-invoice.receive')->name('receipts.store');
            Route::post('/{invoice}/advances', [CustomerAdvanceController::class, 'allocate'])
                ->whereNumber('invoice')->middleware('permission:customer-advance.allocate')->name('advances.store');
        });
        Route::prefix('cash-sales')->name('cash-sales.')->middleware('permission:customer-invoice.view')->group(function () {
            Route::get('/', [CustomerInvoiceController::class, 'cashIndex'])->name('index');
            Route::middleware(['permission:customer-invoice.issue', 'permission:customer-invoice.receive'])->group(function () {
                Route::get('/create', [CustomerInvoiceController::class, 'createCash'])->name('create');
                Route::post('/', [CustomerInvoiceController::class, 'storeCash'])->name('store');
            });
        });
        Route::prefix('customer-advances')->name('customer-advances.')->middleware('permission:customer-advance.view')->group(function () {
            Route::get('/', [CustomerAdvanceController::class, 'index'])->name('index');
            Route::post('/', [CustomerAdvanceController::class, 'store'])->middleware('permission:customer-advance.receive')->name('store');
        });
        Route::prefix('customer-receivable-accounts')->name('customer-receivable-accounts.')
            ->middleware('permission:customer-receivable-account.view')->group(function () {
                Route::get('/', [CustomerReceivableAccountController::class, 'index'])->name('index');
                Route::post('/', [CustomerReceivableAccountController::class, 'store'])
                    ->middleware('permission:customer-receivable-account.save')->name('store');
            });
        Route::prefix('supplier-advances')->name('supplier-advances.')->middleware('permission:supplier-advance.view')->group(function () {
            Route::get('/', [SupplierAdvanceController::class, 'index'])->name('index');
            Route::post('/', [SupplierAdvanceController::class, 'store'])->middleware('permission:supplier-advance.pay')->name('store');
            Route::get('/{advance}', [SupplierAdvanceController::class, 'show'])->whereNumber('advance')->name('show');
            Route::post('/{advance}/allocations', [SupplierAdvanceController::class, 'allocate'])->whereNumber('advance')
                ->middleware('permission:supplier-advance.allocate')->name('allocate');
        });
        Route::prefix('supplier-payable-accounts')->name('supplier-payable-accounts.')
            ->middleware('permission:supplier-payable-account.view')->group(function () {
                Route::get('/', [SupplierPayableAccountController::class, 'index'])->name('index');
                Route::post('/', [SupplierPayableAccountController::class, 'store'])
                    ->middleware('permission:supplier-payable-account.save')->name('store');
            });

        Route::prefix('cash-bank')->name('cash-bank.')->group(function () {
            Route::middleware('permission:cash-bank.view')->get('/', [CashBankController::class, 'index'])->name('index');
            Route::middleware('permission:cash-bank.view')->get('/accounts/dt', [CashBankController::class, 'accountsDt'])->name('accounts.dt');
            Route::middleware('permission:cash-bank.view')->get('/transactions/dt', [CashBankController::class, 'transactionsDt'])->name('transactions.dt');
            Route::middleware('permission:cash-bank.create')->post('/accounts', [CashBankController::class, 'storeAccount'])->name('accounts.store');
            Route::middleware('permission:cash-bank.create')->post('/transactions', [CashBankController::class, 'storeTransaction'])->name('transactions.store');
            Route::middleware('permission:cash-bank.update')->put('/transactions/{cashBankTransaction}', [CashBankController::class, 'updateTransaction'])->name('transactions.update');
            Route::middleware('permission:cash-bank.delete')->delete('/transactions/{cashBankTransaction}', [CashBankController::class, 'deleteTransaction'])->name('transactions.destroy');
        });
        Route::prefix('cash-bank-transfers')->name('cash-bank-transfers.')->middleware('permission:cash-bank.view')->group(function () {
            Route::get('/', [CashBankTransferController::class, 'index'])->name('index');
            Route::post('/', [CashBankTransferController::class, 'store'])->middleware('permission:cash-bank.transfer')->name('store');
        });
        Route::prefix('general-cash/{direction}')->name('general-cash-transactions.')
            ->where(['direction' => 'in|out'])->middleware('permission:cash-bank.view')->group(function () {
                Route::get('/', [GeneralCashTransactionController::class, 'index'])->name('index');
                Route::post('/', [GeneralCashTransactionController::class, 'store'])->middleware('permission:cash-bank.create')->name('store');
            });
        Route::prefix('exchange-rates')->name('exchange-rates.')->middleware('permission:exchange-rate.view')->group(function () {
            Route::get('/', [ExchangeRateController::class, 'index'])->name('index');
            Route::post('/', [ExchangeRateController::class, 'store'])->middleware('permission:exchange-rate.save')->name('store');
        });
        Route::prefix('tax-rates')->name('tax-rates.')->middleware('permission:tax-rate.view')->group(function () {
            Route::get('/', [TaxRateController::class, 'index'])->name('index');
            Route::post('/', [TaxRateController::class, 'store'])->middleware('permission:tax-rate.save')->name('store');
        });
        Route::prefix('outgoing-tax-invoices')->name('outgoing-tax-invoices.')->middleware('permission:outgoing-tax-invoice.view')->group(function () {
            Route::get('/', [OutgoingTaxInvoiceController::class, 'index'])->name('index');
            Route::post('/', [OutgoingTaxInvoiceController::class, 'store'])->middleware('permission:outgoing-tax-invoice.create')->name('store');
        });
        Route::prefix('incoming-tax-invoices')->name('incoming-tax-invoices.')->middleware('permission:incoming-tax-invoice.view')->group(function () {
            Route::get('/', [IncomingTaxInvoiceController::class, 'index'])->name('index');
            Route::post('/', [IncomingTaxInvoiceController::class, 'store'])->middleware('permission:incoming-tax-invoice.create')->name('store');
        });
        Route::prefix('reports/tax-register')->name('reports.tax-register.')->middleware('permission:tax-register-report.view')->group(function () {
            Route::get('/', [TaxRegisterReportController::class, 'index'])->name('index');
            Route::get('/export', [TaxRegisterReportController::class, 'export'])->name('export');
        });
        Route::get('/reports/production-material-cost', [ProductionMaterialCostController::class, 'index'])
            ->middleware('permission:production-material-cost.view')->name('reports.production-material-cost.index');
        Route::prefix('fixed-assets')->name('fixed-assets.')->middleware('permission:fixed-asset.view')->group(function () {
            Route::get('/', [FixedAssetController::class, 'index'])->name('index');
            Route::get('/create', [FixedAssetController::class, 'create'])->middleware('permission:fixed-asset.create')->name('create');
            Route::post('/', [FixedAssetController::class, 'store'])->middleware('permission:fixed-asset.create')->name('store');
            Route::get('/{asset}', [FixedAssetController::class, 'show'])->whereNumber('asset')->name('show');
            Route::post('/{asset}/depreciations', [FixedAssetController::class, 'depreciate'])->whereNumber('asset')
                ->middleware('permission:fixed-asset.depreciate')->name('depreciate');
        });
        Route::prefix('general-purchase-orders')->name('general-purchase-orders.')
            ->middleware('permission:general-purchase-order.view')->group(function () {
                Route::get('/', [GeneralPurchaseOrderController::class, 'index'])->name('index');
                Route::get('/create', [GeneralPurchaseOrderController::class, 'create'])
                    ->middleware('permission:general-purchase-order.create')->name('create');
                Route::post('/', [GeneralPurchaseOrderController::class, 'store'])
                    ->middleware('permission:general-purchase-order.create')->name('store');
                Route::get('/{order}', [GeneralPurchaseOrderController::class, 'show'])->whereNumber('order')->name('show');
                Route::get('/{order}/pdf', [GeneralPurchaseOrderController::class, 'pdf'])->whereNumber('order')->name('pdf');
                Route::post('/{order}/issue', [GeneralPurchaseOrderController::class, 'issue'])->whereNumber('order')
                    ->middleware('permission:general-purchase-order.issue')->name('issue');
            });
        Route::prefix('direct-purchases')->name('direct-purchases.')->middleware('permission:direct-purchase.view')->group(function () {
            Route::get('/', [DirectPurchaseController::class, 'index'])->name('index');
            Route::get('/create', [DirectPurchaseController::class, 'create'])->middleware('permission:direct-purchase.create')->name('create');
            Route::post('/', [DirectPurchaseController::class, 'store'])->middleware('permission:direct-purchase.create')->name('store');
        });

        Route::prefix('chart-of-accounts')->name('chart-of-accounts.')->group(function () {
            Route::middleware('permission:chart-of-accounts.view')->get('/', [ChartOfAccountController::class, 'index'])->name('index');
            Route::middleware('permission:chart-of-accounts.view')->get('/dt', [ChartOfAccountController::class, 'dt'])->name('dt');
            Route::middleware('permission:chart-of-accounts.create')->post('/', [ChartOfAccountController::class, 'store'])->name('store');
            Route::middleware('permission:chart-of-accounts.update')->put('/{chartOfAccount}', [ChartOfAccountController::class, 'update'])->name('update');
        });

        Route::prefix('journals')->name('journals.')->group(function () {
            Route::middleware('permission:journal.view')->get('/', [JournalEntryController::class, 'index'])->name('index');
            Route::middleware('permission:journal.view')->get('/dt', [JournalEntryController::class, 'dt'])->name('dt');
            Route::middleware('permission:journal.create')->get('/create', [JournalEntryController::class, 'create'])->name('create');
            Route::middleware('permission:journal.create')->post('/', [JournalEntryController::class, 'store'])->name('store');
            Route::middleware('permission:journal.view')->get('/{journalEntry}', [JournalEntryController::class, 'show'])->name('show');
            Route::middleware('permission:journal.post')->put('/{journalEntry}/post', [JournalEntryController::class, 'post'])->name('post');
            Route::middleware('permission:journal.delete')->delete('/{journalEntry}', [JournalEntryController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('permission:journal.view')->get('/general-ledger', [GeneralLedgerController::class, 'index'])->name('general-ledger.index');
        Route::middleware('permission:journal.view')->get('/trial-balance', [TrialBalanceController::class, 'index'])->name('trial-balance.index');
        Route::middleware('permission:journal.view')->get('/balance-sheet', [BalanceSheetController::class, 'index'])->name('balance-sheet.index');
        Route::prefix('opening-balance')->name('opening-balance.')->middleware('permission:opening-balance.post')->group(function () {
            Route::get('/', [OpeningBalanceController::class, 'index'])->name('index');
            Route::post('/', [OpeningBalanceController::class, 'store'])->name('store');
        });
        Route::prefix('opening-advances/{kind}')->name('opening-advances.')
            ->where(['kind' => 'sales|purchase'])->middleware('permission:opening-balance.post')->group(function () {
                Route::get('/', [OpeningAdvanceController::class, 'index'])->name('index');
                Route::post('/', [OpeningAdvanceController::class, 'store'])->name('store');
            });
        Route::prefix('opening-documents/{kind}')->name('opening-documents.')
            ->where(['kind' => 'receivable|payable'])
            ->middleware('permission:opening-balance.post')->group(function () {
                Route::get('/', [OpeningDocumentController::class, 'index'])->name('index');
                Route::post('/', [OpeningDocumentController::class, 'store'])->name('store');
                Route::get('/{document}', [OpeningDocumentController::class, 'show'])->whereNumber('document')->name('show');
                Route::post('/{document}/payments', [OpeningDocumentController::class, 'pay'])->whereNumber('document')->name('pay');
            });
        Route::get('/accounting-periods', [AccountingPeriodController::class, 'index'])
            ->middleware('permission:accounting-period.close')->name('accounting-periods.index');
        Route::post('/accounting-periods', [AccountingPeriodController::class, 'close'])
            ->middleware('permission:accounting-period.close')->name('accounting-periods.close');
        Route::post('/accounting-periods/{closure}/reopen', [AccountingPeriodController::class, 'reopen'])
            ->whereNumber('closure')->middleware(['role:super_admin', 'permission:accounting-period.reopen'])->name('accounting-periods.reopen');
        Route::middleware('permission:profit-loss.view')->get('/profit-loss', [ProfitLossController::class, 'index'])->name('profit-loss.index');
        Route::get('reports/kite/{report}', \App\Http\Controllers\Admin\KiteInventoryReportController::class)
            ->name('reports.kite.index');

        foreach ([
            'pemasukan-bahan-baku' => [\App\Http\Controllers\Admin\IncomingGoodsReportController::class, 'purchase-report.view'],
            'pengeluaran-hasil-produksi' => [\App\Http\Controllers\Admin\OutgoingGoodsReportController::class, 'inventory-report.view'],
        ] as $report => [$controller, $permission]) {
            Route::prefix("reports/kite/{$report}/trace/{product}")
                ->name("reports.kite.{$report}.")
                ->middleware("permission:{$permission}|bc-reports.view")
                ->group(function () use ($controller) {
                    Route::get('/', [$controller, 'trace'])->whereNumber('product')->name('trace');
                    Route::get('/results', [$controller, 'trace'])->whereNumber('product')->name('trace.results');
                });
        }

        Route::prefix('reports/wip-position')->name('reports.wip-position.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\WipPositionReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\WipPositionReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/finished-goods-return')->name('reports.finished-goods-return.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\FinishedGoodsReturnReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\FinishedGoodsReturnReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/warehouse-return')->name('reports.warehouse-return.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\WarehouseReturnReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\WarehouseReturnReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/supplier-return')->name('reports.supplier-return.')->middleware('permission:purchase-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\SupplierReturnReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\SupplierReturnReportController::class, 'export'])->middleware('permission:purchase-report.view')->name('export');
        });

        Route::prefix('reports/production-result')->name('reports.production-result.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ProductionResultReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\ProductionResultReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/daily-production-status')->name('reports.daily-production-status.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\DailyProductionStatusReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\DailyProductionStatusReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/production-plan')->name('reports.production-plan.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\ProductionPlanReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\ProductionPlanReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/reject-scrap-mutation')->name('reports.reject-scrap-mutation.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\RejectScrapMutationReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\RejectScrapMutationReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/capital-goods-mutation')->name('reports.capital-goods-mutation.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\CapitalGoodsMutationReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\CapitalGoodsMutationReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/finished-goods-mutation')->name('reports.finished-goods-mutation.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\FinishedGoodsMutationReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\FinishedGoodsMutationReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/material-mutation')->name('reports.material-mutation.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\MaterialMutationReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\MaterialMutationReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
        });

        Route::prefix('reports/outgoing-goods')->name('reports.outgoing.')->middleware('permission:inventory-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\OutgoingGoodsReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\OutgoingGoodsReportController::class, 'export'])->middleware('permission:inventory-report.view')->name('export');
            Route::get('/trace/{product}', [\App\Http\Controllers\Admin\OutgoingGoodsReportController::class, 'trace'])->name('trace')->whereNumber('product');
            Route::get('/trace/{product}/results', [\App\Http\Controllers\Admin\OutgoingGoodsReportController::class, 'trace'])->name('trace.results')->whereNumber('product');
        });

        Route::prefix('reports/incoming-goods')->name('reports.incoming.')->middleware('permission:purchase-report.view|bc-reports.view')->group(function () {
            Route::get('/', [\App\Http\Controllers\Admin\IncomingGoodsReportController::class, 'index'])->name('index');
            Route::get('/export', [\App\Http\Controllers\Admin\IncomingGoodsReportController::class, 'export'])->middleware('permission:purchase-report.view')->name('export');
            Route::get('/trace/{product}', [\App\Http\Controllers\Admin\IncomingGoodsReportController::class, 'trace'])->name('trace')->whereNumber('product');
            Route::get('/trace/{product}/results', [\App\Http\Controllers\Admin\IncomingGoodsReportController::class, 'trace'])->name('trace.results')->whereNumber('product');
        });

        Route::prefix('reports/purchase')->name('reports.purchase.')->group(function () {
            Route::middleware('permission:purchase-report.view')->get('/', [PurchaseReportController::class, 'index'])->name('index');
            Route::middleware('permission:purchase-report.view')->get('/export', [PurchaseReportController::class, 'export'])->name('export');
        });
        Route::prefix('reports/inventory')->name('reports.inventory.')->group(function () {
            Route::middleware('permission:inventory-report.view')->get('/', [InventoryReportController::class, 'index'])->name('index');
            Route::middleware('permission:inventory-report.view')->get('/dt', [InventoryReportController::class, 'dt'])->name('dt');
            Route::middleware('permission:inventory-report.view')->get('/export', [InventoryReportController::class, 'export'])->name('export');
        });
        Route::prefix('reports/cash-bank')->name('reports.cash-bank.')->group(function () {
            Route::middleware('permission:cash-bank-report.view')->get('/', [CashBankReportController::class, 'index'])->name('index');
            Route::middleware('permission:cash-bank-report.view')->get('/export', [CashBankReportController::class, 'export'])->name('export');
        });

        Route::prefix('stocks')->name('stocks.')->group(function () {
            Route::middleware('permission:stocks.view')->get('/', [StockController::class, 'index'])->name('index');
            Route::middleware('permission:stocks.view')->get('/scan', [StockController::class, 'scan'])->name('scan');
            Route::middleware('permission:stocks.view')->get('/dt', [StockController::class, 'dt'])->name('dt');
            Route::middleware('permission:stocks.view')->get('/export', [StockController::class, 'export'])->name('export');
            Route::middleware('permission:stocks.view')->get('/lots/{product}', [StockController::class, 'lots'])->name('lots');
        });

        Route::prefix('stock-card')->name('stock-card.')->group(function () {
            Route::middleware('permission:stock-card.view')->get('/', [StockCardController::class, 'index'])->name('index');
            Route::middleware('permission:stock-card.view')->get('/products/dt', [StockCardController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:stock-card.view')->get('/dt', [StockCardController::class, 'dt'])->name('dt');
            Route::middleware('permission:stock-card.view')->get('/summary', [StockCardController::class, 'summary'])->name('summary');
            Route::middleware('permission:stock-card.view')->get('/export', [StockCardController::class, 'export'])->name('export');
        });

        Route::prefix('finished-goods-stock-card')->name('finished-goods-stock-card.')->middleware('permission:stock-card.view')->group(function () {
            Route::get('/', [FinishedGoodsStockCardController::class, 'index'])->name('index');
            Route::get('/products/dt', [FinishedGoodsStockCardController::class, 'productsDt'])->name('products.dt');
            Route::get('/products/{product}', [FinishedGoodsStockCardController::class, 'show'])->name('show');
            Route::get('/products/{product}/movements/dt', [FinishedGoodsStockCardController::class, 'movementsDt'])->name('movements.dt');
            Route::get('/export', [FinishedGoodsStockCardController::class, 'exportProducts'])->name('export');
            Route::get('/products/{product}/export', [FinishedGoodsStockCardController::class, 'exportMovements'])->name('movements.export');
        });

        Route::prefix('scrap-stock-card')->name('scrap-stock-card.')->middleware('permission:stock-card.view')->group(function () {
            Route::get('/', [ScrapStockCardController::class, 'index'])->name('index');
            Route::get('/products/dt', [ScrapStockCardController::class, 'productsDt'])->name('products.dt');
            Route::get('/products/{product}', [ScrapStockCardController::class, 'show'])->name('show');
            Route::get('/products/{product}/movements/dt', [ScrapStockCardController::class, 'movementsDt'])->name('movements.dt');
            Route::get('/products/{product}/export', [ScrapStockCardController::class, 'exportMovements'])->name('movements.export');
        });

        Route::prefix('equipment-stock-card')->name('equipment-stock-card.')->middleware('permission:stock-card.view')->group(function () {
            Route::get('/', [EquipmentStockCardController::class, 'index'])->name('index');
            Route::get('/products/dt', [EquipmentStockCardController::class, 'productsDt'])->name('products.dt');
            Route::get('/export', [EquipmentStockCardController::class, 'exportProducts'])->name('export');
            Route::get('/products/{product}', [EquipmentStockCardController::class, 'show'])->name('show');
            Route::get('/products/{product}/movements/dt', [EquipmentStockCardController::class, 'movementsDt'])->name('movements.dt');
            Route::get('/products/{product}/export', [EquipmentStockCardController::class, 'exportMovements'])->name('movements.export');
        });

        Route::prefix('stock-opnames')->name('stock-opnames.')->group(function () {
            Route::middleware('permission:stock-opnames.view')->get('/', [StockOpnameController::class, 'index'])->name('index');
            Route::middleware('permission:stock-opnames.view')->get('/dt', [StockOpnameController::class, 'dt'])->name('dt');
            Route::middleware('permission:stock-opnames.create')->get('/products/dt', [StockOpnameController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:stock-opnames.create')->get('/create', [StockOpnameController::class, 'create'])->name('create');
            Route::middleware('permission:stock-opnames.create')->post('/', [StockOpnameController::class, 'store'])->name('store');
            Route::middleware(['permission:stock-opnames.create', 'permission:stock-opnames.count'])->get('/template', [StockOpnameController::class, 'template'])->name('template');
            Route::middleware(['permission:stock-opnames.create', 'permission:stock-opnames.count'])->post('/import', [StockOpnameController::class, 'import'])->name('import');
            Route::middleware('permission:stock-opnames.view')->get('/{stockOpname}', [StockOpnameController::class, 'show'])->name('show');
            Route::middleware('permission:stock-opnames.count')->get('/{stockOpname}/count', [StockOpnameController::class, 'count'])->name('count');
            Route::middleware('permission:stock-opnames.count')->put('/{stockOpname}/count', [StockOpnameController::class, 'saveCounts'])->name('count.save');
            Route::middleware('permission:stock-opnames.post')->put('/{stockOpname}/post', [StockOpnameController::class, 'post'])->name('post');
        });

        Route::prefix('damaged-items')->name('damaged-items.')->group(function () {
            Route::middleware('permission:damaged-items.view')->get('/', [DamagedItemController::class, 'index'])->name('index');
            Route::middleware('permission:damaged-items.view')->get('/dt', [DamagedItemController::class, 'dt'])->name('dt');
            Route::middleware('permission:damaged-items.create|damaged-items.update')->get('/products/dt', [DamagedItemController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:damaged-items.create')->get('/number-preview', [DamagedItemController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:damaged-items.create')->get('/create', [DamagedItemController::class, 'create'])->name('create');
            Route::middleware('permission:damaged-items.update')->get('/{damagedItemLine}/edit', [DamagedItemController::class, 'edit'])->name('edit');
            Route::middleware('permission:damaged-items.create')->post('/', [DamagedItemController::class, 'store'])->name('store');
            Route::middleware('permission:damaged-items.update')->put('/{damagedItemLine}', [DamagedItemController::class, 'update'])->name('update');
            Route::middleware('permission:damaged-items.delete')->delete('/{damagedItemLine}', [DamagedItemController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('lost-items')->name('lost-items.')->group(function () {
            Route::middleware('permission:lost-items.view')->get('/', [LostItemController::class, 'index'])->name('index');
            Route::middleware('permission:lost-items.view')->get('/dt', [LostItemController::class, 'dt'])->name('dt');
            Route::middleware('permission:lost-items.view')->get('/export', [LostItemController::class, 'export'])->name('export');
            Route::middleware('permission:lost-items.create|lost-items.update')->get('/products/dt', [LostItemController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:lost-items.create')->get('/number-preview', [LostItemController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:lost-items.create')->get('/create', [LostItemController::class, 'create'])->name('create');
            Route::middleware('permission:lost-items.update')->get('/{lostItemLine}/edit', [LostItemController::class, 'edit'])->name('edit');
            Route::middleware('permission:lost-items.create')->post('/', [LostItemController::class, 'store'])->name('store');
            Route::middleware('permission:lost-items.update')->put('/{lostItemLine}', [LostItemController::class, 'update'])->name('update');
            Route::middleware('permission:lost-items.delete')->delete('/{lostItemLine}', [LostItemController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('non-production-material-usages')->name('non-production-material-usages.')->group(function () {
            Route::middleware('permission:non-production-material-usages.view')->get('/', [NonProductionMaterialUsageController::class, 'index'])->name('index');
            Route::view('/create', 'super.non-production-material-usages.index')->middleware('permission:non-production-material-usages.create')->name('create');
            Route::middleware('permission:non-production-material-usages.view')->get('/dt', [NonProductionMaterialUsageController::class, 'dt'])->name('dt');
            Route::middleware('permission:non-production-material-usages.view')->get('/export', [NonProductionMaterialUsageController::class, 'export'])->name('export');
            Route::middleware('permission:non-production-material-usages.view')->get('/products/dt', [NonProductionMaterialUsageController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:non-production-material-usages.create')->get('/number-preview', [NonProductionMaterialUsageController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:non-production-material-usages.create')->post('/', [NonProductionMaterialUsageController::class, 'store'])->name('store');
            Route::middleware('permission:non-production-material-usages.update')->put('/{usageItem}', [NonProductionMaterialUsageController::class, 'update'])->name('update');
            Route::middleware('permission:non-production-material-usages.delete')->delete('/{usageItem}', [NonProductionMaterialUsageController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('wip-issues')->name('wip-issues.')->group(function () {
            Route::middleware('permission:wip-issues.view')->get('/', [WipIssueController::class, 'index'])->name('index');
            Route::view('/create', 'super.wip-issues.index')->middleware('permission:wip-issues.create')->name('create');
            Route::middleware('permission:wip-issues.view')->get('/dt', [WipIssueController::class, 'dt'])->name('dt');
            Route::middleware('permission:wip-issues.create|wip-issues.update')->get('/orders', [WipIssueController::class, 'orders'])->name('orders');
            Route::middleware('permission:wip-issues.view')->get('/export', [WipIssueController::class, 'export'])->name('export');
            Route::middleware('permission:wip-issues.create')->get('/products/dt', [WipIssueController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:wip-issues.create')->get('/number-preview', [WipIssueController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:wip-issues.create')->post('/', [WipIssueController::class, 'store'])->name('store');
            Route::middleware('permission:wip-issues.update')->put('/{wipIssueLine}', [WipIssueController::class, 'update'])->name('update');
            Route::middleware('permission:wip-issues.delete')->delete('/{wipIssueLine}', [WipIssueController::class, 'destroy'])->name('destroy');
        });

        Route::get('scrap-bc24', [\App\Http\Controllers\Admin\ScrapBc24Controller::class, 'index'])->name('scrap-bc24.index');
        Route::put('scrap-bc24/{type}/{document}', [\App\Http\Controllers\Admin\ScrapBc24Controller::class, 'update'])
            ->whereNumber('document')->name('scrap-bc24.update');

        Route::prefix('scrap-receipts')->name('scrap-receipts.')->group(function () {
            Route::middleware('permission:scrap-receipts.view')->get('/', [ScrapReceiptController::class, 'index'])->name('index');
            Route::middleware('permission:scrap-receipts.view')->get('/dt', [ScrapReceiptController::class, 'dt'])->name('dt');
            Route::middleware('permission:scrap-receipts.view')->get('/export', [ScrapReceiptController::class, 'export'])->name('export');
            Route::middleware('permission:scrap-receipts.create|scrap-receipts.update')->get('/products/dt', [ScrapReceiptController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:scrap-receipts.create|scrap-receipts.update')->get('/production-orders/dt', [ScrapReceiptController::class, 'productionOrdersDt'])->name('production-orders.dt');
            Route::middleware('permission:scrap-receipts.create')->get('/number-preview', [ScrapReceiptController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:scrap-receipts.create')->get('/create', [ScrapReceiptController::class, 'create'])->name('create');
            Route::middleware('permission:scrap-receipts.update')->get('/{scrapReceipt}/edit', [ScrapReceiptController::class, 'edit'])->name('edit');
            Route::middleware('permission:scrap-receipts.create')->post('/', [ScrapReceiptController::class, 'store'])->name('store');
            Route::middleware('permission:scrap-receipts.update')->put('/{scrapReceipt}', [ScrapReceiptController::class, 'update'])->name('update');
            Route::middleware('permission:scrap-receipts.delete')->delete('/{scrapReceipt}', [ScrapReceiptController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('scrap-issues')->name('scrap-issues.')->group(function () {
            Route::middleware('permission:scrap-issues.view')->get('/', [ScrapIssueController::class, 'index'])->name('index');
            Route::middleware('permission:scrap-issues.view')->get('/dt', [ScrapIssueController::class, 'dt'])->name('dt');
            Route::middleware('permission:scrap-issues.view')->get('/export', [ScrapIssueController::class, 'export'])->name('export');
            Route::middleware('permission:scrap-issues.create|scrap-issues.update')->get('/products/dt', [ScrapIssueController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:scrap-issues.create|scrap-issues.update')->get('/customers/dt', [ScrapIssueController::class, 'customersDt'])->name('customers.dt');
            Route::middleware('permission:scrap-issues.create')->get('/number-preview', [ScrapIssueController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:scrap-issues.create')->get('/create', [ScrapIssueController::class, 'create'])->name('create');
            Route::middleware('permission:scrap-issues.update')->get('/{scrapIssue}/edit', [ScrapIssueController::class, 'edit'])->name('edit');
            Route::middleware('permission:scrap-issues.create')->post('/', [ScrapIssueController::class, 'store'])->name('store');
            Route::middleware('permission:scrap-issues.update')->put('/{scrapIssue}', [ScrapIssueController::class, 'update'])->name('update');
            Route::middleware('permission:scrap-issues.delete')->delete('/{scrapIssue}', [ScrapIssueController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('equipment-receipts')->name('equipment-receipts.')->group(function () {
            Route::middleware('permission:equipment-receipts.view')->get('/', [EquipmentReceiptController::class, 'index'])->name('index');
            Route::middleware('permission:equipment-receipts.view')->get('/dt', [EquipmentReceiptController::class, 'dt'])->name('dt');
            Route::middleware('permission:equipment-receipts.view')->get('/export', [EquipmentReceiptController::class, 'export'])->name('export');
            Route::middleware('permission:equipment-receipts.create|equipment-receipts.update')->get('/products/dt', [EquipmentReceiptController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:equipment-receipts.create|equipment-receipts.update')->get('/suppliers/dt', [EquipmentReceiptController::class, 'suppliersDt'])->name('suppliers.dt');
            Route::middleware('permission:equipment-receipts.create')->get('/number-preview', [EquipmentReceiptController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:equipment-receipts.create')->post('/', [EquipmentReceiptController::class, 'store'])->name('store');
            Route::middleware('permission:equipment-receipts.create')->get('/create', [EquipmentReceiptController::class, 'create'])->name('create');
            Route::middleware('permission:equipment-receipts.update')->get('/{equipmentReceipt}/edit', [EquipmentReceiptController::class, 'edit'])->name('edit');
            Route::middleware('permission:equipment-receipts.view')->get('/{equipmentReceipt}', [EquipmentReceiptController::class, 'show'])->name('show');
            Route::middleware('permission:equipment-receipts.update')->put('/{equipmentReceipt}', [EquipmentReceiptController::class, 'update'])->name('update');
            Route::middleware('permission:equipment-receipts.delete')->delete('/{equipmentReceipt}', [EquipmentReceiptController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('equipment-issues')->name('equipment-issues.')->group(function () {
            Route::middleware('permission:equipment-issues.view')->get('/', [EquipmentIssueController::class, 'index'])->name('index');
            Route::middleware('permission:equipment-issues.view')->get('/dt', [EquipmentIssueController::class, 'dt'])->name('dt');
            Route::middleware('permission:equipment-issues.view')->get('/export', [EquipmentIssueController::class, 'export'])->name('export');
            Route::middleware('permission:equipment-issues.create|equipment-issues.update')->get('/products/dt', [EquipmentIssueController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:equipment-issues.create')->get('/number-preview', [EquipmentIssueController::class, 'numberPreview'])->name('number-preview');
            Route::middleware('permission:equipment-issues.create')->post('/', [EquipmentIssueController::class, 'store'])->name('store');
            Route::middleware('permission:equipment-issues.create')->get('/create', [EquipmentIssueController::class, 'create'])->name('create');
            Route::middleware('permission:equipment-issues.update')->get('/{equipmentIssue}/edit', [EquipmentIssueController::class, 'edit'])->name('edit');
            Route::middleware('permission:equipment-issues.view')->get('/{equipmentIssue}', [EquipmentIssueController::class, 'show'])->name('show');
            Route::middleware('permission:equipment-issues.update')->put('/{equipmentIssue}', [EquipmentIssueController::class, 'update'])->name('update');
            Route::middleware('permission:equipment-issues.delete')->delete('/{equipmentIssue}', [EquipmentIssueController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('bc-in/bc23')->name('bc-in.bc23.')->group(function () {
            Route::middleware('permission:bc23.view')->get('/', [\App\Http\Controllers\Admin\Bc23Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc23.view')->get('/export', [\App\Http\Controllers\Admin\Bc23Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc23.create')->get('/create', [\App\Http\Controllers\Admin\Bc23Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc23.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc23')->defaults('bcDirection', 'bc-in')->defaults('bcDocumentType', 'BC 2.3')->name('documents');
            Route::middleware('permission:bc23.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 2.3')->name('detail');
            Route::middleware('permission:bc23.create|bc23.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc23.create|bc23.update')->get('/grns', [\App\Http\Controllers\Admin\Bc23Controller::class, 'grns'])->name('grns');
            Route::middleware('permission:bc23.create')->post('/', [\App\Http\Controllers\Admin\Bc23Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc23.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc23Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc23.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc23Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc23.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc23Controller::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-out/bc30')->name('bc-out.bc30.')->group(function () {
            Route::middleware('permission:bc30.view')->get('/', [\App\Http\Controllers\Admin\Bc30Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc30.view')->get('/export', [\App\Http\Controllers\Admin\Bc30Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc30.create')->get('/create', [\App\Http\Controllers\Admin\Bc30Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc30.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc30')->defaults('bcDirection', 'bc-out')->defaults('bcDocumentType', 'BC 3.0')->name('documents');
            Route::middleware('permission:bc30.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 3.0')->name('detail');
            Route::middleware('permission:bc30.create|bc30.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc30.create|bc30.update')->get('/gsns', [\App\Http\Controllers\Admin\Bc30Controller::class, 'gsns'])->name('gsns');
            Route::middleware('permission:bc30.create')->post('/', [\App\Http\Controllers\Admin\Bc30Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc30.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc30Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc30.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc30Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc30.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc30Controller::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-out/bc261')->name('bc-out.bc261.')->group(function () {
            Route::middleware('permission:bc261.view')->get('/', [\App\Http\Controllers\Admin\Bc261Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc261.view')->get('/export', [\App\Http\Controllers\Admin\Bc261Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc261.create')->get('/create', [\App\Http\Controllers\Admin\Bc261Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc261.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc261')->defaults('bcDirection', 'bc-out')->defaults('bcDocumentType', 'BC 2.6.1')->name('documents');
            Route::middleware('permission:bc261.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 2.6.1')->name('detail');
            Route::middleware('permission:bc261.create|bc261.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc261.create|bc261.update')->get('/gsns', [\App\Http\Controllers\Admin\Bc261Controller::class, 'gsns'])->name('gsns');
            Route::middleware('permission:bc261.create')->post('/', [\App\Http\Controllers\Admin\Bc261Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc261.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc261Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc261.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc261Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc261.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc261Controller::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-out/bc25')->name('bc-out.bc25.')->group(function () {
            Route::middleware('permission:bc25.view')->get('/', [\App\Http\Controllers\Admin\Bc25Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc25.view')->get('/export', [\App\Http\Controllers\Admin\Bc25Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc25.create')->get('/create', [\App\Http\Controllers\Admin\Bc25Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc25.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc25')->defaults('bcDirection', 'bc-out')->defaults('bcDocumentType', 'BC 2.5')->name('documents');
            Route::middleware('permission:bc25.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 2.5')->name('detail');
            Route::middleware('permission:bc25.create|bc25.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc25.create|bc25.update')->get('/gsns', [\App\Http\Controllers\Admin\Bc25Controller::class, 'gsns'])->name('gsns');
            Route::middleware('permission:bc25.create')->post('/', [\App\Http\Controllers\Admin\Bc25Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc25.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc25Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc25.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc25Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc25.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc25Controller::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-out/bc41')->name('bc-out.bc41.')->group(function () {
            Route::middleware('permission:bc41.view')->get('/', [\App\Http\Controllers\Admin\Bc41Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc41.view')->get('/export', [\App\Http\Controllers\Admin\Bc41Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc41.create')->get('/create', [\App\Http\Controllers\Admin\Bc41Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc41.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc41')->defaults('bcDirection', 'bc-out')->defaults('bcDocumentType', 'BC 4.1')->name('documents');
            Route::middleware('permission:bc41.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 4.1')->name('detail');
            Route::middleware('permission:bc41.create|bc41.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc41.create|bc41.update')->get('/gsns', [\App\Http\Controllers\Admin\Bc41Controller::class, 'gsns'])->name('gsns');
            Route::middleware('permission:bc41.create|bc41.update')->get('/grns', [\App\Http\Controllers\Admin\Bc41Controller::class, 'grns'])->name('grns');
            Route::middleware('permission:bc41.create')->post('/', [\App\Http\Controllers\Admin\Bc41Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc41.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc41Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc41.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc41Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc41.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc41Controller::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-out/bc27out')->name('bc-out.bc27out.')->group(function () {
            Route::middleware('permission:bc27out.view')->get('/', [\App\Http\Controllers\Admin\Bc27OutController::class, 'index'])->name('index');
            Route::middleware('permission:bc27out.view')->get('/export', [\App\Http\Controllers\Admin\Bc27OutController::class, 'export'])->name('export');
            Route::middleware('permission:bc27out.create')->get('/create', [\App\Http\Controllers\Admin\Bc27OutController::class, 'create'])->name('create');
            Route::middleware('permission:bc27out.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc27out')->defaults('bcDirection', 'bc-out')->defaults('bcDocumentType', 'BC 2.7 OUT')->name('documents');
            Route::middleware('permission:bc27out.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 2.7 OUT')->name('detail');
            Route::middleware('permission:bc27out.create|bc27out.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc27out.create|bc27out.update')->get('/gsns', [\App\Http\Controllers\Admin\Bc27OutController::class, 'gsns'])->name('gsns');
            Route::middleware('permission:bc27out.create')->post('/', [\App\Http\Controllers\Admin\Bc27OutController::class, 'store'])->name('store');
            Route::middleware('permission:bc27out.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc27OutController::class, 'edit'])->name('edit');
            Route::middleware('permission:bc27out.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc27OutController::class, 'update'])->name('update');
            Route::middleware('permission:bc27out.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc27OutController::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-in/bc20')->name('bc-in.bc20.')->group(function () {
            Route::middleware('permission:bc20.view')->get('/', [\App\Http\Controllers\Admin\Bc20Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc20.view')->get('/export', [\App\Http\Controllers\Admin\Bc20Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc20.create')->get('/create', [\App\Http\Controllers\Admin\Bc20Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc20.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc20')->defaults('bcDirection', 'bc-in')->defaults('bcDocumentType', 'BC 2.0')->name('documents');
            Route::middleware('permission:bc20.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 2.0')->name('detail');
            Route::middleware('permission:bc20.create|bc20.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc20.create|bc20.update')->get('/grns', [\App\Http\Controllers\Admin\Bc20Controller::class, 'grns'])->name('grns');
            Route::middleware('permission:bc20.create')->post('/', [\App\Http\Controllers\Admin\Bc20Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc20.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc20Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc20.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc20Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc20.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc20Controller::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-in/bc27')->name('bc-in.bc27.')->group(function () {
            Route::middleware('permission:bc27.view')->get('/', [\App\Http\Controllers\Admin\Bc27Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc27.view')->get('/export', [\App\Http\Controllers\Admin\Bc27Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc27.create')->get('/create', [\App\Http\Controllers\Admin\Bc27Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc27.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc27')->defaults('bcDirection', 'bc-in')->defaults('bcDocumentType', 'BC 2.7')->name('documents');
            Route::middleware('permission:bc27.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 2.7')->name('detail');
            Route::middleware('permission:bc27.create|bc27.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc27.create|bc27.update')->get('/grns', [\App\Http\Controllers\Admin\Bc27Controller::class, 'grns'])->name('grns');
            Route::middleware('permission:bc27.create')->post('/', [\App\Http\Controllers\Admin\Bc27Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc27.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc27Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc27.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc27Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc27.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc27Controller::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-in/bc40')->name('bc-in.bc40.')->group(function () {
            Route::middleware('permission:bc40.view')->get('/', [\App\Http\Controllers\Admin\Bc40Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc40.view')->get('/export', [\App\Http\Controllers\Admin\Bc40Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc40.create')->get('/create', [\App\Http\Controllers\Admin\Bc40Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc40.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc40')->defaults('bcDirection', 'bc-in')->defaults('bcDocumentType', 'BC 4.0')->name('documents');
            Route::middleware('permission:bc40.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 4.0')->name('detail');
            Route::middleware('permission:bc40.create|bc40.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc40.create|bc40.update')->get('/grns', [\App\Http\Controllers\Admin\Bc40Controller::class, 'grns'])->name('grns');
            Route::middleware('permission:bc40.create')->post('/', [\App\Http\Controllers\Admin\Bc40Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc40.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc40Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc40.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc40Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc40.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc40Controller::class, 'destroy'])->name('destroy');
        });
        Route::prefix('bc-in/bc262')->name('bc-in.bc262.')->group(function () {
            Route::middleware('permission:bc262.view')->get('/', [\App\Http\Controllers\Admin\Bc262Controller::class, 'index'])->name('index');
            Route::middleware('permission:bc262.view')->get('/export', [\App\Http\Controllers\Admin\Bc262Controller::class, 'export'])->name('export');
            Route::middleware('permission:bc262.create')->get('/create', [\App\Http\Controllers\Admin\Bc262Controller::class, 'create'])->name('create');
            Route::middleware('permission:bc262.update')->get('/documents', [\App\Http\Controllers\Admin\BcPickerController::class, 'documents'])->defaults('bcModule', 'bc262')->defaults('bcDirection', 'bc-in')->defaults('bcDocumentType', 'BC 2.6.2')->name('documents');
            Route::middleware('permission:bc262.view')->get('/{document}/detail', [\App\Http\Controllers\Admin\BcPickerController::class, 'detail'])->defaults('bcDocumentType', 'BC 2.6.2')->name('detail');
            Route::middleware('permission:bc262.create|bc262.update')->get('/products', [\App\Http\Controllers\Admin\BcPickerController::class, 'products'])->name('products');
            Route::middleware('permission:bc262.create|bc262.update')->get('/grns', [\App\Http\Controllers\Admin\Bc262Controller::class, 'grns'])->name('grns');
            Route::middleware('permission:bc262.create')->post('/', [\App\Http\Controllers\Admin\Bc262Controller::class, 'store'])->name('store');
            Route::middleware('permission:bc262.update')->get('/{document}/edit', [\App\Http\Controllers\Admin\Bc262Controller::class, 'edit'])->name('edit');
            Route::middleware('permission:bc262.update')->put('/{document}', [\App\Http\Controllers\Admin\Bc262Controller::class, 'update'])->name('update');
            Route::middleware('permission:bc262.delete')->delete('/{document}', [\App\Http\Controllers\Admin\Bc262Controller::class, 'destroy'])->name('destroy');
        });

        Route::prefix('subcontract')->name('subcontract.')->group(function () {
            Route::middleware('permission:subcontract-contracts.view')->get('/goods-monitoring', [\App\Http\Controllers\Admin\SubcontractGoodsMonitoringController::class, 'index'])->name('goods-monitoring.index');

            Route::middleware('permission:subcontract-contracts.view')->get('/contract-monitoring', [\App\Http\Controllers\Admin\SubcontractContractMonitoringController::class, 'index'])->name('contract-monitoring.index');

            Route::middleware('permission:subcontract-receipts.view')->get('/receipts', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'index'])->name('receipts.index');
            Route::middleware('permission:subcontract-receipts.view')->get('/receipts/export', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'export'])->name('receipts.export');
            Route::middleware('permission:subcontract-receipts.create')->get('/receipts/create', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'create'])->name('receipts.create');
            Route::middleware('permission:subcontract-receipts.create|subcontract-receipts.update')->get('/receipts/products', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'products'])->name('receipts.products');
            Route::middleware('permission:subcontract-receipts.create')->post('/receipts', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'store'])->name('receipts.store');
            Route::middleware('permission:subcontract-receipts.update')->get('/receipts/{document}/edit', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'edit'])->name('receipts.edit');
            Route::middleware('permission:subcontract-receipts.update')->put('/receipts/{document}', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'update'])->name('receipts.update');
            Route::middleware('permission:subcontract-receipts.confirm')->post('/receipts/{document}/confirm', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'confirm'])->name('receipts.confirm');
            Route::middleware('permission:subcontract-receipts.delete')->delete('/receipts/{document}', [\App\Http\Controllers\Admin\SubcontractReceiptController::class, 'destroy'])->name('receipts.destroy');

            Route::middleware('permission:subcontract-wip-issues.view')->get('/wip-issues', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'index'])->name('wip-issues.index');
            Route::middleware('permission:subcontract-wip-issues.view')->get('/wip-issues/export', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'export'])->name('wip-issues.export');
            Route::middleware('permission:subcontract-wip-issues.create')->get('/wip-issues/create', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'create'])->name('wip-issues.create');
            Route::middleware('permission:subcontract-wip-issues.create|subcontract-wip-issues.update')->get('/wip-issues/products', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'products'])->name('wip-issues.products');
            Route::middleware('permission:subcontract-wip-issues.create')->post('/wip-issues', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'store'])->name('wip-issues.store');
            Route::middleware('permission:subcontract-wip-issues.update')->get('/wip-issues/{document}/edit', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'edit'])->name('wip-issues.edit');
            Route::middleware('permission:subcontract-wip-issues.update')->put('/wip-issues/{document}', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'update'])->name('wip-issues.update');
            Route::middleware('permission:subcontract-wip-issues.confirm')->post('/wip-issues/{document}/confirm', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'confirm'])->name('wip-issues.confirm');
            Route::middleware('permission:subcontract-wip-issues.delete')->delete('/wip-issues/{document}', [\App\Http\Controllers\Admin\SubcontractWipIssueController::class, 'destroy'])->name('wip-issues.destroy');

            Route::middleware('permission:subcontract-material-issues.view')->get('/material-issues', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'index'])->name('material-issues.index');
            Route::middleware('permission:subcontract-material-issues.view')->get('/material-issues/export', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'export'])->name('material-issues.export');
            Route::middleware('permission:subcontract-material-issues.create')->get('/material-issues/create', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'create'])->name('material-issues.create');
            Route::middleware('permission:subcontract-material-issues.create|subcontract-material-issues.update')->get('/material-issues/products', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'products'])->name('material-issues.products');
            Route::middleware('permission:subcontract-material-issues.create')->post('/material-issues', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'store'])->name('material-issues.store');
            Route::middleware('permission:subcontract-material-issues.update')->get('/material-issues/{document}/edit', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'edit'])->name('material-issues.edit');
            Route::middleware('permission:subcontract-material-issues.update')->put('/material-issues/{document}', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'update'])->name('material-issues.update');
            Route::middleware('permission:subcontract-material-issues.confirm')->post('/material-issues/{document}/confirm', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'confirm'])->name('material-issues.confirm');
            Route::middleware('permission:subcontract-material-issues.delete')->delete('/material-issues/{document}', [\App\Http\Controllers\Admin\SubcontractMaterialIssueController::class, 'destroy'])->name('material-issues.destroy');

            Route::middleware('permission:subcontract-semi-finished.view')->get('/semi-finished', [SubcontractSemiFinishedController::class, 'index'])->name('semi-finished.index');
            Route::middleware('permission:subcontract-semi-finished.view')->get('/semi-finished/dt', [SubcontractSemiFinishedController::class, 'dt'])->name('semi-finished.dt');
            Route::middleware('permission:subcontract-semi-finished.create|subcontract-semi-finished.update')->get('/semi-finished/products/dt', [SubcontractSemiFinishedController::class, 'productsDt'])->name('semi-finished.products.dt');
            Route::middleware('permission:subcontract-semi-finished.create|subcontract-semi-finished.update')->get('/semi-finished/production-orders/dt', [SubcontractSemiFinishedController::class, 'productionOrdersDt'])->name('semi-finished.production-orders.dt');
            Route::middleware('permission:subcontract-semi-finished.create')->get('/semi-finished/number-preview', [SubcontractSemiFinishedController::class, 'numberPreview'])->name('semi-finished.number-preview');
            Route::middleware('permission:subcontract-semi-finished.create')->post('/semi-finished', [SubcontractSemiFinishedController::class, 'store'])->name('semi-finished.store');
            Route::middleware('permission:subcontract-semi-finished.create')->get('/semi-finished/create', [SubcontractSemiFinishedController::class, 'create'])->name('semi-finished.create');
            Route::middleware('permission:subcontract-semi-finished.update')->get('/semi-finished/{document}/edit', [SubcontractSemiFinishedController::class, 'edit'])->name('semi-finished.edit');
            Route::middleware('permission:subcontract-semi-finished.view')->get('/semi-finished/{document}', [SubcontractSemiFinishedController::class, 'show'])->name('semi-finished.show');
            Route::middleware('permission:subcontract-semi-finished.update')->put('/semi-finished/{document}', [SubcontractSemiFinishedController::class, 'update'])->name('semi-finished.update');
            Route::middleware('permission:subcontract-semi-finished.delete')->delete('/semi-finished/{document}', [SubcontractSemiFinishedController::class, 'destroy'])->name('semi-finished.destroy');
            Route::middleware('permission:subcontract-contracts.view')->get('/', [SubcontractController::class, 'index'])->name('index');
            Route::middleware('permission:subcontractors.view')->get('/subcontractors/dt', [SubcontractController::class, 'subcontractorsDt'])->name('subcontractors.dt');
            Route::middleware('permission:subcontractors.create')->post('/subcontractors', [SubcontractController::class, 'storeSubcontractor'])->name('subcontractors.store');
            Route::middleware('permission:subcontractors.view')->get('/subcontractors/{subcontractor}', [SubcontractController::class, 'showSubcontractor'])->name('subcontractors.show');
            Route::middleware('permission:subcontractors.update')->put('/subcontractors/{subcontractor}', [SubcontractController::class, 'updateSubcontractor'])->name('subcontractors.update');
            Route::middleware('permission:subcontractors.delete')->delete('/subcontractors/{subcontractor}', [SubcontractController::class, 'destroySubcontractor'])->name('subcontractors.destroy');
            Route::middleware('permission:subcontract-contracts.view')->get('/contracts/dt', [SubcontractController::class, 'contractsDt'])->name('contracts.dt');
            Route::middleware('permission:subcontract-contracts.create')->get('/contracts/number-preview', [SubcontractController::class, 'numberPreview'])->name('contracts.number-preview');
            Route::middleware('permission:subcontract-contracts.create|subcontract-contracts.update')->get('/contracts/customers/dt', [SubcontractController::class, 'customersDt'])->name('contracts.customers.dt');
            Route::middleware('permission:subcontract-contracts.create')->get('/contracts/create', [SubcontractController::class, 'createContract'])->name('contracts.create');
            Route::middleware('permission:subcontract-contracts.update')->get('/contracts/{contract}/edit', [SubcontractController::class, 'editContract'])->name('contracts.edit');
            Route::middleware('permission:subcontract-contracts.create')->post('/contracts', [SubcontractController::class, 'storeContract'])->name('contracts.store');
            Route::middleware('permission:subcontract-contracts.view')->get('/contracts/{contract}', [SubcontractController::class, 'showContract'])->name('contracts.show');
            Route::middleware('permission:subcontract-contracts.update')->put('/contracts/{contract}', [SubcontractController::class, 'updateContract'])->name('contracts.update');
            Route::middleware('permission:subcontract-contracts.delete')->delete('/contracts/{contract}', [SubcontractController::class, 'destroyContract'])->name('contracts.destroy');
        });

        Route::prefix('raw-material-orders')->name('raw-material-orders.')->group(function () {
            Route::middleware('permission:raw-material-orders.view')->get('/', [RawMaterialOrderController::class, 'index'])->name('index');
            Route::middleware('permission:raw-material-orders.view')->get('/dt', [RawMaterialOrderController::class, 'dt'])->name('dt');
            Route::middleware('permission:raw-material-orders.view')->get('/export', [RawMaterialOrderController::class, 'export'])->name('export');
            Route::middleware('permission:raw-material-orders.view')->get('/{document}/pdf', [RawMaterialOrderController::class, 'pdf'])->name('pdf');
            Route::middleware('permission:raw-material-orders.create')->get('/create', [RawMaterialOrderController::class, 'create'])->name('create');
            Route::middleware('permission:raw-material-orders.create')->get('/mo/dt', [RawMaterialOrderController::class, 'mosDt'])->name('mos.dt');
            Route::middleware('permission:raw-material-orders.create')->get('/mo/materials', [RawMaterialOrderController::class, 'moMaterials'])->name('materials');
            Route::middleware('permission:raw-material-orders.create')->get('/manual-products/dt', [RawMaterialOrderController::class, 'manualProducts'])->name('manual-products.dt');
            Route::middleware('permission:raw-material-orders.create')->post('/', [RawMaterialOrderController::class, 'store'])->name('store');
            Route::middleware('permission:raw-material-orders.update')->get('/{document}/edit', [RawMaterialOrderController::class, 'edit'])->name('edit');
            Route::middleware('permission:raw-material-orders.update')->put('/{document}', [RawMaterialOrderController::class, 'update'])->name('update');
            Route::middleware('permission:raw-material-orders.delete')->delete('/{document}', [RawMaterialOrderController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('material-issues')->name('material-issues.')->group(function () {
            Route::middleware('permission:material-issues.view')->get('/', [MaterialIssueController::class, 'index'])->name('index');
            Route::middleware('permission:material-issues.view')->get('/requests/dt', [MaterialIssueController::class, 'requestsDt'])->name('requests.dt');
            Route::middleware('permission:material-issues.view')->get('/history/dt', [MaterialIssueController::class, 'historyDt'])->name('history.dt');
            Route::middleware('permission:material-issues.create')->post('/bulk', [MaterialIssueController::class, 'issueBulk'])->name('bulk.store');
            Route::middleware('permission:material-issues.view')->get('/requests/{rawMaterialOrderDocument}', [MaterialIssueController::class, 'requestDetails'])->name('requests.show');
            Route::middleware('permission:material-issues.update')->put('/items/{materialIssueItem}', [MaterialIssueController::class, 'updateItem'])->name('items.update');
            Route::middleware('permission:material-issues.delete')->delete('/items/{materialIssueItem}', [MaterialIssueController::class, 'destroyItem'])->name('items.destroy');
            Route::middleware('permission:material-issues.view')->get('/documents/{document}/pdf', [MaterialIssueController::class, 'pdf'])->name('documents.pdf');
            Route::middleware('permission:material-issues.view')->get('/documents/{document}/pdf/download', [MaterialIssueController::class, 'downloadPdf'])->name('documents.pdf.download');
            Route::middleware('permission:material-issues.view')->get('/documents/{document}', [MaterialIssueController::class, 'documentDetails'])->name('documents.show');
            Route::middleware('permission:material-issues.view')->get('/export', [MaterialIssueController::class, 'export'])->name('export');
            Route::middleware('permission:material-issues.create')->post('/requests/{rawMaterialOrderItem}', [MaterialIssueController::class, 'issue'])->name('store');
        });

        Route::prefix('production-receipts')->name('production-receipts.')->group(function () {
            Route::middleware('permission:production-receipts.view')->get('/', [ProductionReceiptController::class, 'index'])->name('index');
            Route::middleware('permission:production-receipts.view')->get('/dt', [ProductionReceiptController::class, 'datatable'])->name('dt');
            Route::middleware('permission:production-receipts.view')->get('/documents/{document}', [ProductionReceiptController::class, 'details'])->name('documents.show');
            Route::middleware('permission:production-receipts.approve')->put('/documents/{document}/approve', [ProductionReceiptController::class, 'approve'])->name('approve');
        });

        Route::prefix('return-to-warehouse')->name('return-to-warehouse.')->group(function () {
            Route::middleware('permission:return-to-warehouse.view')->get('/', [ProductionReturnController::class, 'index'])->name('index');
            Route::middleware('permission:return-to-warehouse.create')->get('/create', [ProductionReturnController::class, 'index'])->name('create');
            Route::middleware('permission:return-to-warehouse.create')->get('/orders/dt', [ProductionReturnController::class, 'ordersDt'])->name('orders.dt');
            Route::middleware('permission:return-to-warehouse.view')->get('/dt', [ProductionReturnController::class, 'dt'])->name('dt');
            Route::middleware('permission:return-to-warehouse.view')->get('/export', [ProductionReturnController::class, 'export'])->name('export');
            Route::middleware('permission:return-to-warehouse.create')->get('/products/dt', [ProductionReturnController::class, 'productsDt'])->name('products.dt');
            Route::middleware('permission:return-to-warehouse.update')->get('/{document}/edit-data', [ProductionReturnController::class, 'editDetails'])->name('edit-data');
            Route::middleware('permission:return-to-warehouse.create')->get('/number-preview', [ProductionReturnController::class, 'preview'])->name('number-preview');
            Route::middleware('permission:return-to-warehouse.create')->post('/', [ProductionReturnController::class, 'store'])->name('store');
            Route::middleware('permission:return-to-warehouse.update')->put('/items/{item}', [ProductionReturnController::class, 'update'])->name('update');
            Route::middleware('permission:return-to-warehouse.delete')->delete('/{document}', [ProductionReturnController::class, 'destroy'])->name('destroy');
        });

        Route::prefix('warehouse-production-receipts')->name('warehouse-production-receipts.')->group(function () {
            Route::middleware('permission:warehouse-production-receipts.view')->get('/', [ProductionReturnController::class, 'warehouseIndex'])->name('index');
            Route::middleware('permission:warehouse-production-receipts.view')->get('/dt', [ProductionReturnController::class, 'warehouseDt'])->name('dt');
            Route::middleware('permission:warehouse-production-receipts.view')->get('/export', [ProductionReturnController::class, 'export'])->name('export');
            Route::middleware('permission:warehouse-production-receipts.view')->get('/{document}', [ProductionReturnController::class, 'show'])->name('show');
            Route::middleware('permission:warehouse-production-receipts.approve')->put('/{document}/approve', [ProductionReturnController::class, 'approve'])->name('approve');
            Route::middleware('permission:warehouse-production-receipts.cancel')->put('/{document}/cancel', [ProductionReturnController::class, 'cancel'])->name('cancel');
        });

        Route::prefix('customers')->name('customers.')->group(function () {

            // List / halaman Customer
            Route::middleware('permission:customers.view')
                ->get('/', [CustomerController::class, 'index'])
                ->name('index');

            // DataTables
            Route::middleware('permission:customers.view')
                ->get('/dt', [CustomerController::class, 'dt'])
                ->name('dt');

            // Export Excel
            Route::middleware('permission:customers.view')
                ->get('/export', [CustomerController::class, 'export'])
                ->name('export');

            Route::middleware('permission:customers.view')
                ->get('/template', [CustomerController::class, 'template'])
                ->name('template');

            // Create
            Route::middleware('permission:customers.create')
                ->post('/', [CustomerController::class, 'store'])
                ->name('store');

            Route::middleware('permission:customers.create')
                ->post('/import', [CustomerController::class, 'import'])
                ->name('import');

            // Update
            Route::middleware('permission:customers.update')
                ->put('/{customer}', [CustomerController::class, 'update'])
                ->name('update');

            // Delete
            Route::middleware('permission:customers.delete')
                ->delete('/{customer}', [CustomerController::class, 'destroy'])
                ->name('destroy');
        });



        Route::prefix('products')
            ->name('products.')
            ->group(function () {
                Route::middleware('permission:products.view')
                    ->get('/', [ProductController::class, 'index'])
                    ->name('index');

                Route::middleware('permission:products.view')
                    ->get('/dt', [ProductController::class, 'dt'])
                    ->name('dt');

                Route::middleware('permission:products.view')->group(function () {
                    Route::get('/qr-labels', [\App\Http\Controllers\Admin\ProductQrLabelController::class, 'index'])->name('qr.index');
                    Route::post('/qr-labels/print', [\App\Http\Controllers\Admin\ProductQrLabelController::class, 'print'])->name('qr.print');
                    Route::get('/qr/{product}', [\App\Http\Controllers\Admin\ProductQrLabelController::class, 'show'])->name('qr.show');
                });

                Route::middleware('permission:products.view')->get('/{product}/variants', [ProductController::class, 'variants'])->name('variants');
                Route::middleware('permission:products.create')->post('/{product}/variants', [ProductController::class, 'storeVariant'])->name('variants.store');

                Route::middleware('permission:products.view')
                    ->get('/export', [ProductController::class, 'export'])
                    ->name('export');

                Route::middleware('permission:products.view')
                    ->get('/template', [ProductController::class, 'template'])
                    ->name('template');

                Route::middleware('permission:products.create')
                    ->post('/import', [ProductController::class, 'import'])
                    ->name('import');

                Route::middleware('permission:products.create')
                    ->post('/', [ProductController::class, 'store'])
                    ->name('store');

                Route::middleware('permission:products.update')
                    ->put('/{product}', [ProductController::class, 'update'])
                    ->name('update');

                Route::middleware('permission:products.delete')
                    ->delete('/{product}', [ProductController::class, 'destroy'])
                    ->name('destroy');
            });

        Route::prefix('variant-dimensions')->name('variant-dimensions.')->group(function () {
            Route::middleware('permission:products.view')->get('/{kind}', [\App\Http\Controllers\Admin\VariantDimensionController::class, 'index'])->whereIn('kind', ['color', 'size'])->name('index');
            Route::middleware('permission:products.create')->post('/{kind}', [\App\Http\Controllers\Admin\VariantDimensionController::class, 'save'])->whereIn('kind', ['color', 'size'])->name('store');
            Route::middleware('permission:products.update')->put('/{kind}/{id}', [\App\Http\Controllers\Admin\VariantDimensionController::class, 'save'])->whereIn('kind', ['color', 'size'])->whereNumber('id')->name('update');
        });

        Route::prefix('boms')->name('boms.')->group(function () {
            Route::middleware('permission:boms.view')->get('/', [BillOfMaterialController::class, 'index'])->name('index');
            Route::middleware('permission:boms.view')->get('/styles', [BillOfMaterialController::class, 'styles'])->name('styles');
            Route::middleware(['permission:boms.view', 'permission:styles.delete'])->delete('/styles/{style}', [BillOfMaterialController::class, 'destroyStyle'])->name('styles.destroy');
            Route::middleware('permission:boms.view')->get('/export', [BillOfMaterialController::class, 'export'])->name('export');
            Route::middleware('permission:boms.create')->get('/create', [BillOfMaterialController::class, 'create'])->name('create');
            Route::middleware('permission:boms.create')->post('/', [BillOfMaterialController::class, 'store'])->name('store');
            Route::middleware('permission:boms.view')->get('/products/{product}/detail', [BillOfMaterialController::class, 'detail'])->name('detail');
            Route::middleware('permission:boms.create')->get('/products/{product}/input', [BillOfMaterialController::class, 'input'])->name('input');
            Route::middleware('permission:boms.update')->get('/{bom}/edit', [BillOfMaterialController::class, 'edit'])->name('edit');
            Route::middleware('permission:boms.update')->put('/{bom}', [BillOfMaterialController::class, 'update'])->name('update');
            Route::middleware('permission:boms.delete')->delete('/{bom}', [BillOfMaterialController::class, 'destroy'])->name('destroy');
            Route::middleware('permission:boms.delete')->delete('/{bom}/items/{item}', [BillOfMaterialController::class, 'destroyItem'])->name('items.destroy');
        });

    });
