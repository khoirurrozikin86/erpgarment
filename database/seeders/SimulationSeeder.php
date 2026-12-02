<?php

namespace Database\Seeders;

use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Customs\Actions\{SaveBc30Action, SaveBc40Action};
use App\Domain\Inventory\DTOs\{StockOpnameCountsData, StockOpnameData};
use App\Domain\Manufacturing\Actions as Manufacturing;
use App\Domain\Purchasing\Actions as Purchasing;
use App\Domain\Purchasing\DTOs as PurchaseData;
use App\Domain\Inventory\Actions as Inventory;
use App\Domain\Products\Services\ProductVariantService;
use App\Models\{AuditLog, BillOfMaterial, Category, Company, Customer, GoodsReceipt, GoodsSentNote, MaterialRequest, Product, ProductionOrder, ProductionOrderHeader, Style, Supplier, Unit, User, WipIssueLine};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{Auth, DB, Hash};
use RuntimeException;

/** Explicit opt-in demo. All stock changes go through normal application actions. */
class SimulationSeeder extends Seeder
{
    private const MO_NUMBER = 'SIM-MO-001';
    private const BUYER_PO = 'SIM-BUYER-001';
    private const STYLE = 'SIM-POLO';
    private const QUANTITY_PER_VARIANT = 25;

    private int $operator;
    private int $reviewer;
    private int $companyId;
    private string $date;
    private array $products = [];
    private Supplier $supplier;
    private Customer $customer;

    public function run(): void
    {
        $context = app(CompanyContext::class);
        $previousCompany = $context->has() ? $context->get() : null;
        $previousUser = Auth::user();
        $company = Company::where('is_active', true)->where('code', 'SD001')->first()
            ?? Company::where('is_active', true)->orderBy('id')->first();
        if (!$company) throw new RuntimeException('Jalankan DatabaseSeeder terlebih dahulu: perusahaan aktif belum tersedia.');
        $this->companyId = $company->id;
        $this->date = now()->toDateString();
        $marker = 'SIMULATION-V7-COMPANY-'.$company->id;

        try {
            $context->set($company);
            DB::transaction(function () use ($company, $marker) {
                // Serializes concurrent runs and commits the marker only with the entire scenario.
                Company::whereKey($company->id)->lockForUpdate()->firstOrFail();
                $existing = AuditLog::where('module', 'SIMULATION')->whereIn('description', [
                    $marker,
                    'SIMULATION-V6-COMPANY-'.$company->id,
                    'SIMULATION-V5-COMPANY-'.$company->id,
                    'SIMULATION-V4-COMPANY-'.$company->id,
                ])->latest('id')->first();
                if ($existing) {
                    $this->linkExistingProcurement($existing);
                    $this->completeExistingBcTrace($existing);
                    $this->command?->info('Simulasi sudah tersedia; tidak membuat transaksi/stok ganda.');
                    return;
                }
                if (AuditLog::where('module', 'SIMULATION')->whereIn('description', [
                    'SIMULATION-V1-COMPANY-'.$company->id,
                    'SIMULATION-V2-COMPANY-'.$company->id,
                    'SIMULATION-V3-COMPANY-'.$company->id,
                ])->exists() || ProductionOrder::where('company_id', $company->id)
                    ->where(fn ($query) => $query->where('number', self::MO_NUMBER)->orWhere('number', 'like', 'SIM2-MO-%')->orWhere('number', 'SIM3-MO-PENDING'))->exists()) {
                    throw new RuntimeException('Simulasi lama masih tersedia. Gunakan database demo kosong untuk skenario satu PO dan satu MO.');
                }

                $this->call(DocumentNumberingSeeder::class);
                app(\App\Domain\Accounting\Services\ChartOfAccountDefaultsService::class)->seedForCompany($company);
                $this->masters();
                Auth::setUser(User::findOrFail($this->operator));
                $this->command?->info('Menyiapkan pembelian dan produksi simulasi...');
                $orders = $this->production();
                $order = $orders->first();
                AuditLog::create(['user_id' => $this->operator, 'action' => 'SEED', 'module' => 'SIMULATION',
                    'description' => $marker, 'new_values' => ['company_id' => $company->id, 'date' => $this->date,
                        'production_order_header_id' => $order->production_order_header_id,
                        'production_order_detail_ids' => $orders->modelKeys(),
                        'bill_of_material_id' => $order->bill_of_material_id]]);
                $this->command?->info('Simulasi lengkap dibuat untuk '.$company->name.' ('.$this->date.').');
            });
        } finally {
            $previousCompany ? $context->set($previousCompany) : $context->clear();
            $previousUser ? Auth::setUser($previousUser) : Auth::forgetUser();
        }
    }

    private function linkExistingProcurement(AuditLog $marker): void
    {
        $data = $marker->new_values ?? [];
        $headerId = ProductionOrderHeader::query()->where('company_id', $this->companyId)
            ->where('number', self::MO_NUMBER)->whereKey($data['production_order_header_id'] ?? 0)->value('id');
        if (!$headerId || !$marker->user_id || empty($data['date'])) {
            $this->command?->warn('Tautan pengadaan tidak diubah karena penanda simulasi tidak lengkap.');
            return;
        }

        $requests = MaterialRequest::query()
            ->where('requested_by', $marker->user_id)
            ->where('department', 'SIM-Gudang')->where('reason', 'SIM-Stok untuk '.self::MO_NUMBER)
            ->whereDate('created_at', $data['date'])
            ->whereHas('purchaseRequests.purchaseOrder.goodsReceipts')
            ->lockForUpdate()->limit(2)->get();

        if ($requests->count() !== 1) {
            $this->command?->warn('Tautan pengadaan tidak diubah karena MR simulasi tidak dapat dipastikan.');
            return;
        }

        $request = $requests->first();
        if ((int) $request->production_order_header_id === (int) $headerId) {
            return;
        }
        if ($request->production_order_header_id || $request->production_order_id) {
            $this->command?->warn('Tautan pengadaan tidak diubah karena MR sudah terhubung ke MO lain.');
            return;
        }

        $request->update(['production_order_header_id' => $headerId]);
        AuditLog::create([
            'user_id' => $marker->user_id, 'action' => 'UPDATE', 'module' => 'SIMULATION',
            'description' => 'Menautkan MR simulasi '.$request->number.' ke '.self::MO_NUMBER,
            'auditable_type' => MaterialRequest::class, 'auditable_id' => $request->id,
            'new_values' => ['production_order_header_id' => $headerId],
        ]);
        $this->command?->info('MR '.$request->number.' ditautkan ke '.self::MO_NUMBER.' untuk Lacak Progres.');
    }

    private function masters(): void
    {
        // Existing account credentials and roles are never overwritten.
        foreach (['operator', 'reviewer'] as $role) {
            $user = User::firstOrCreate(['email' => 'sim.'.$role.'@localhost.test'],
                ['name' => 'SIM-'.ucfirst($role), 'password' => Hash::make('passwrod')]);
            $this->{$role} = $user->id;
        }
        $this->supplier = Supplier::firstOrCreate(['code' => 'SIM-SUPPLIER'],
            ['name' => 'SIM-Supplier Garment', 'is_active' => true, 'email' => 'supplier@example.test', 'address' => 'Data simulasi']);
        $this->customer = Customer::firstOrCreate(['code' => 'SIM-CUSTOMER'],
            ['name' => 'SIM-Customer Garment', 'is_active' => true, 'email' => 'buyer@example.test', 'country' => 'Indonesia']);
        Style::firstOrCreate(['code' => self::STYLE], ['name' => 'SIM-Polo Shirt']);
        foreach ([['FAB', 'Fabric'], ['ACC', 'Accessories'], ['FG', 'Finished Goods'], ['PACK', 'Packaging']] as [$code, $name]) {
            Category::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true]);
        }
        foreach (['PCS', 'MTR'] as $code) {
            Unit::firstOrCreate(['code' => $code], ['name' => $code, 'symbol' => $code, 'is_active' => true]);
        }
        foreach ([
            ['FABRIC', 'Kain polo', 'FAB', 'MTR', 'fabric', 40000],
            ['SIZE-LABEL', 'Label ukuran polo', 'ACC', 'PCS', 'accessory', 1000],
            ['CARE-LABEL', 'Care label polo', 'ACC', 'PCS', 'accessory', 750],
            ['MAIN-LABEL', 'Label merek polo', 'ACC', 'PCS', 'accessory', 1000],
            ['BASIC-BUTTON', 'Kancing standar polo', 'ACC', 'PCS', 'accessory', 500],
            ['POLO', 'Polo shirt hasil produksi', 'FG', 'PCS', 'finished_good', 65000],
            ['POLYBAG', 'Polybag polo', 'PACK', 'PCS', 'packaging', 500],
            ['HANGTAG', 'Hangtag polo', 'PACK', 'PCS', 'packaging', 500],
        ] as [$key, $name, $category, $unit, $type, $price]) {
            $this->products[$key] = Product::firstOrCreate(['code' => 'SIM-'.$key], ['name' => 'SIM-'.$name,
                'category_id' => Category::where('code', $category)->value('id'), 'unit_id' => Unit::where('code', $unit)->value('id'),
                'product_type' => 'stock', 'garment_item_type' => $type, 'style_code' => self::STYLE,
                'purchase_price' => $price, 'track_stock' => true, 'is_active' => true]);
        }
    }

    private function production(): \Illuminate\Database\Eloquent\Collection
    {
        $variants = app(ProductVariantService::class);
        $combinations = ['BLACK' => ['S', 'M'], 'NAVY' => ['M']];
        $bom = BillOfMaterial::create([
            'company_id' => $this->companyId, 'style_code' => self::STYLE, 'bom_type' => 'general',
            'version' => 'SIM-1', 'name' => 'SIM-BOM Polo', 'status' => 'active', 'output_quantity' => 1,
        ]);

        foreach (array_keys($combinations) as $color) {
            $bom->items()->create([
                'product_id' => $this->id('FABRIC'), 'applies_to_color' => $color,
                'quantity' => 1, 'wastage_percent' => 0, 'operation' => 'Cutting',
            ]);
        }
        foreach (['S', 'M'] as $size) {
            $bom->items()->create([
                'product_id' => $this->id('SIZE-LABEL'), 'applies_to_size' => $size,
                'quantity' => 1, 'wastage_percent' => 0, 'operation' => 'Sewing',
            ]);
        }
        foreach (['CARE-LABEL' => 'Sewing', 'MAIN-LABEL' => 'Sewing', 'POLYBAG' => 'Finishing', 'HANGTAG' => 'Finishing'] as $key => $operation) {
            $bom->items()->create([
                'product_id' => $this->id($key), 'quantity' => 1,
                'wastage_percent' => 0, 'operation' => $operation,
            ]);
        }
        $bom->items()->create([
            'product_id' => $this->id('BASIC-BUTTON'), 'quantity' => 2,
            'wastage_percent' => 0, 'operation' => 'Sewing',
        ]);

        $orders = new \Illuminate\Database\Eloquent\Collection();
        foreach ($combinations as $color => $sizes) {
            foreach ($sizes as $size) {
                $finished = $variants->resolve($this->id('POLO'), $color, $size);
                $orders->push(app(Manufacturing\CreateProductionOrderAction::class)([
                    'number' => self::MO_NUMBER, 'buyer_po_number' => self::BUYER_PO, 'currency' => 'IDR',
                    'po_date' => $this->date, 'due_date' => now()->addDays(14)->toDateString(),
                    'customer_id' => $this->customer->id, 'style_code' => self::STYLE,
                    'output_product_id' => $finished->id, 'bill_of_material_id' => $bom->id,
                    'planned_quantity' => self::QUANTITY_PER_VARIANT, 'price_per_unit' => 100000,
                ], $this->operator));
            }
        }

        $materials = $orders->flatMap(fn ($order) => $order->materials);
        $materialsBySku = [];
        foreach ($materials as $material) {
            $sku = $variants->forStockMovement($material->product, $material->color, $material->size);
            $materialsBySku[$sku->id] = ($materialsBySku[$sku->id] ?? 0) + (float) $material->required_quantity;
        }
        $purchases = collect($materialsBySku)->map(fn ($quantity, $id) => [
            'product_id' => $id, 'quantity' => $quantity,
        ])->values();
        $mr = app(Purchasing\CreateMaterialRequestAction::class)(PurchaseData\MaterialRequestData::fromArray([
            'department' => 'SIM-Gudang', 'reason' => 'SIM-Stok untuk '.self::MO_NUMBER,
            'production_order_header_id' => $orders->first()->production_order_header_id,
            'items' => $purchases->all(),
        ]), $this->operator);
        app(Purchasing\ReviewMaterialRequestAction::class)($mr, new PurchaseData\MaterialRequestReviewData($this->reviewer, 'approved', 'SIM-Disetujui'));
        $pr = app(Purchasing\CreatePurchaseRequestAction::class)(PurchaseData\PurchaseRequestData::fromArray([
            'material_request_id' => $mr->id, 'supplier_id' => $this->supplier->id, 'notes' => 'SIM-Pengadaan',
            'items' => $mr->items->map(fn ($item) => ['material_request_item_id' => $item->id, 'quantity' => $item->quantity,
                'unit_price' => (float) $item->product->purchase_price])->all(),
        ]), $this->operator);
        app(Purchasing\ReviewPurchaseRequestAction::class)($pr, new PurchaseData\PurchaseRequestReviewData($this->reviewer, 'approved', 'SIM-Disetujui'));
        $po = app(Purchasing\CreatePurchaseOrderAction::class)(PurchaseData\PurchaseOrderData::fromArray([
            'purchase_request_id' => $pr->id, 'notes' => 'SIM-PO', 'payment_terms' => 'SIM-30 hari',
        ]), $this->operator);
        $po->forceFill(['approval_status' => 'approved', 'approval_note' => 'SIM — PO contoh tanpa tanda tangan pengguna'])->save();
        app(Purchasing\IssuePurchaseOrderAction::class)($po);
        $receipt = app(Purchasing\CreateGoodsReceiptAction::class)(PurchaseData\GoodsReceiptData::fromArray([
            'purchase_order_id' => $po->id, 'received_at' => $this->date, 'notes' => 'SIM-GRN disetujui', 'currency' => 'IDR',
            'invoice_number' => 'SIM-INV-001', 'invoice_date' => $this->date,
            'items' => $po->items->map(fn ($item) => ['purchase_order_item_id' => $item->id, 'quantity' => $item->quantity,
                'lot_number' => 'SIM-LOT-'.$item->product_id])->all(),
        ]), $this->operator);
        app(Purchasing\ApproveGoodsReceiptAction::class)($receipt, $this->reviewer);
        $raw = app(Manufacturing\CreateRawMaterialOrderAction::class)(
            \App\Domain\Manufacturing\DTOs\RawMaterialOrderData::fromArray([
                'order_date' => $this->date, 'production_order_number' => self::MO_NUMBER,
                'items' => $materials->map(fn ($item) => [
                    'production_order_material_id' => $item->id, 'quantity' => $item->required_quantity,
                ])->all(),
            ]), $this->operator);
        $issue = app(Inventory\IssueRawMaterialOrderItemAction::class)->issueMany(
            $raw->items->map(fn ($item) => ['raw_material_order_item_id' => $item->id, 'quantity' => $item->quantity])->all(),
            $this->date, $this->operator);
        app(Manufacturing\ApproveWarehouseMaterialReceiptAction::class)($issue, $this->companyId, $this->reviewer);

        $shipments = [];
        foreach ($orders as $order) {
            $base = ['production_order_id' => $order->id, 'material_waste_quantity' => 0];
            $fabric = $order->materials->firstWhere('operation', 'Cutting');
            $label = $order->materials->firstWhere('product_id', $this->id('SIZE-LABEL'));
            app(Manufacturing\SaveCuttingAction::class)->create($base + [
                'material_product_id' => $fabric->product_id, 'input_quantity' => self::QUANTITY_PER_VARIANT,
                'send_to_sewing' => 24, 'rejected_quantity' => 1, 'cutting_date' => $this->date,
            ], $this->operator);
            app(Manufacturing\SaveSewingAction::class)->create($base + [
                'material_product_id' => $label->product_id, 'input_quantity' => 24,
                'send_to_packing' => 23, 'rejected_quantity' => 1, 'sewing_date' => $this->date,
            ], $this->operator);
            app(Manufacturing\SavePackingAction::class)->create($base + [
                'input_quantity' => 23, 'send_to_finished_goods' => 22,
                'rejected_quantity' => 1, 'packing_date' => $this->date,
            ], $this->operator);
            app(Manufacturing\SaveFinishedGoodsAction::class)->create($base + [
                'receive_from_packing' => 22, 'finished_good_quantity' => 22, 'finished_goods_date' => $this->date,
            ], $this->operator);
            $shipments[] = [
                'production_order_id' => $order->id, 'product_id' => $order->output_product_id,
                'customer_id' => $this->customer->id, 'quantity' => 10, 'cartons' => 1,
            ];
        }
        $note = app(Manufacturing\SaveGoodsSentNoteAction::class)->create([
            'sent_date' => $this->date, 'items' => $shipments,
        ], $this->operator);
        app(Manufacturing\SaveGoodsSentNoteAction::class)->approve($note, $this->reviewer);
        $this->completeBcTrace($orders->first(), $receipt, $note, $this->operator, $this->reviewer);

        return $orders;
    }

    private function completeExistingBcTrace(AuditLog $marker): void
    {
        if ($this->bcTraceSeeded()) {
            return;
        }

        $data = $marker->new_values ?? [];
        $actor = User::find($marker->user_id);
        if (! $actor || empty($data['date']) || empty($data['production_order_header_id'])) {
            $this->command?->warn('Penelusuran BC simulasi belum ditambahkan karena penanda sumber tidak lengkap.');
            return;
        }

        $orders = ProductionOrder::query()->where('company_id', $this->companyId)
            ->where('production_order_header_id', $data['production_order_header_id'])
            ->where('number', self::MO_NUMBER)->where('buyer_po_number', self::BUYER_PO)
            ->orderBy('id')->get();
        if ($orders->count() !== 3) {
            $this->command?->warn('Penelusuran BC simulasi belum ditambahkan karena tiga baris MO atau penanda sumber tidak ditemukan.');
            return;
        }

        $receipts = GoodsReceipt::query()->where('invoice_number', 'SIM-INV-001')->where('received_by', $actor->id)
            ->where('status', 'approved')->whereDate('received_at', $data['date'])
            ->whereHas('purchaseOrder.purchaseRequest.materialRequest', fn ($requests) => $requests
                ->where('production_order_header_id', $orders->first()->production_order_header_id)
                ->where('reason', 'SIM-Stok untuk '.self::MO_NUMBER))
            ->limit(2)->get();
        $shipments = GoodsSentNote::query()->where('company_id', $this->companyId)->where('created_by', $actor->id)
            ->whereDate('sent_date', $data['date'])->whereNotNull('approved_at')
            ->whereHas('items', fn ($items) => $items->whereIn('production_order_id', $orders->modelKeys()), '=', 3)
            ->whereDoesntHave('items', fn ($items) => $items->whereNotIn('production_order_id', $orders->modelKeys()))
            ->limit(2)->get();
        if ($receipts->count() !== 1 || $shipments->count() !== 1) {
            $this->command?->warn('Penelusuran BC simulasi belum ditambahkan karena penerimaan atau Surat Jalan sumber tidak dapat dipastikan.');
            return;
        }

        $this->call(DocumentNumberingSeeder::class);
        $this->date = $data['date'];
        Auth::setUser($actor);
        $this->completeBcTrace($orders->first(), $receipts->first(), $shipments->first(), $actor->id, $shipments->first()->approved_by ?: $actor->id);
    }

    private function bcTraceSeeded(): bool
    {
        return AuditLog::query()->where('module', 'SIMULATION')
            ->where('description', 'SIMULATION-BC-TRACE-COMPANY-'.$this->companyId)->exists();
    }

    private function completeBcTrace(ProductionOrder $order, GoodsReceipt $receipt, GoodsSentNote $shipment, int $operator, int $reviewer): void
    {
        $receiptItems = $receipt->items()->with('purchaseOrderItem')->get();
        $shipmentItems = $shipment->items()->with('productionOrder')->get();
        $suffix = str_pad((string) $this->companyId, 3, '0', STR_PAD_LEFT);
        $incomingNumber = 'SIM-BC40-'.$suffix;
        $outgoingNumber = 'SIM-BC30-'.$suffix;
        $receiptDate = $receipt->received_at->toDateString();
        $shipmentDate = $shipment->sent_date->toDateString();

        app(SaveBc40Action::class)->save(null, [
            'supplier_id' => $receipt->supplier_id,
            'submission_number' => 'SIM-AJU-IN-'.$suffix,
            'document_number' => $incomingNumber,
            'document_date' => $receiptDate,
            'currency' => 'IDR',
            'items' => $receiptItems->map(fn ($item) => [
                'product_id' => $item->product_id,
                'goods_receipt_item_id' => $item->id,
                'quantity' => $item->quantity,
                'unit_price' => $item->purchaseOrderItem?->unit_price ?? 0,
            ])->all(),
        ], $this->companyId, $operator, true);

        if (blank($receipt->customs_document_code) && blank($receipt->customs_document_number) && blank($receipt->customs_document_date)) {
            $receipt->update([
                'customs_document_code' => 'BC 4.0',
                'customs_document_number' => $incomingNumber,
                'customs_document_date' => $receiptDate,
            ]);
        }

        app(SaveBc30Action::class)->save(null, [
            'customer_id' => $order->customer_id,
            'submission_number' => 'SIM-AJU-OUT-'.$suffix,
            'document_number' => $outgoingNumber,
            'document_date' => $shipmentDate,
            'currency' => 'IDR',
            'items' => $shipmentItems->map(fn ($item) => [
                'product_id' => $item->product_id,
                'goods_sent_note_item_id' => $item->id,
                'quantity' => $item->quantity,
                'unit_price' => $item->productionOrder->price_per_unit,
            ])->all(),
        ], $this->companyId, $operator, true);

        $wip = $this->seedWipIssue($order, $operator, $reviewer);
        AuditLog::create([
            'user_id' => $operator,
            'action' => 'SEED',
            'module' => 'SIMULATION',
            'description' => 'SIMULATION-BC-TRACE-COMPANY-'.$this->companyId,
            'new_values' => ['goods_receipt_id' => $receipt->id, 'goods_sent_note_id' => $shipment->id,
                'wip_issue_line_id' => $wip->id, 'production_order_id' => $order->id],
        ]);
        $this->command?->info('Penelusuran BC simulasi lengkap untuk MO '.self::MO_NUMBER.' / '.$order->line_color.' / '.$order->line_size.'.');
    }

    private function seedWipIssue(ProductionOrder $order, int $operator, int $reviewer): WipIssueLine
    {
        $category = Category::firstOrCreate(['code' => 'WIP'], ['name' => 'Barang Setengah Jadi', 'is_active' => true]);
        $product = Product::create([
            'code' => 'SIM-WIP-PANEL-'.$this->companyId,
            'name' => 'SIM-Panel potongan contoh',
            'category_id' => $category->id,
            'unit_id' => Unit::where('code', 'PCS')->value('id'),
            'color' => $order->line_color,
            'size' => $order->line_size,
            'style_code' => self::STYLE,
            'product_type' => 'stock',
            'garment_item_type' => 'work_in_process',
            'track_stock' => true,
            'is_active' => true,
        ]);

        $count = app(Inventory\CreateStockOpnameAction::class)(
            new StockOpnameData([$product->id], 'SIM-Stok awal panel WIP contoh untuk '.self::MO_NUMBER), $operator);
        $count = app(Inventory\SaveStockOpnameCountsAction::class)(
            $count, new StockOpnameCountsData([['product_id' => $product->id, 'counted_quantity' => 1]]), $operator);
        app(Inventory\PostStockOpnameAction::class)($count, $reviewer);

        return app(Inventory\SaveWipIssueAction::class)->create([
            'transaction_date' => now()->toDateString(),
            'product_id' => $product->id,
            'production_order_id' => $order->id,
            'quantity' => 1,
            'description' => 'SIM-Pengeluaran satu panel WIP contoh untuk evaluasi produksi',
        ], $operator);
    }

    private function id(string $key): int
    {
        return $this->products[$key]->id;
    }
}
