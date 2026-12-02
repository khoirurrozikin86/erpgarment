<?php

namespace Database\Seeders;

use App\Domain\Companies\Services\CompanyContext;
use App\Domain\Manufacturing\Actions\CreateProductionOrderAction;
use App\Domain\Products\Services\ProductVariantService;
use App\Models\{BillOfMaterial, Category, Company, Customer, Product, ProductionOrder, ProductionOrderHeader, Style, Unit, User, VariantDimension};
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\{Auth, DB};
use RuntimeException;

class EigerDemoSeeder extends Seeder
{
    private const STYLE = 'DEMO-EIGER-TSHIRT';
    private const BUYER_PO = 'DEMO-EIGER-PO-001';
    private const MO = 'DEMO-EIGER-MO-001';
    private const QUANTITY = 50;
    private const VARIANTS = [
        'WHITE' => ['S', 'M', 'L'],
        'BLUE' => ['S', 'L'],
    ];

    public function run(): void
    {
        $company = Company::query()->where('code', 'SD001')->where('is_active', true)->first();
        $operator = User::query()->whereHas('roles', fn ($roles) => $roles->where('name', 'super_admin'))
            ->orderBy('id')->first();

        if (! $company || ! $operator) {
            throw new RuntimeException('Perusahaan SD001 aktif dan akun Super Admin diperlukan untuk seeder demo Eiger.');
        }

        $context = app(CompanyContext::class);
        $previousCompany = $context->has() ? $context->get() : null;
        $previousUser = Auth::user();

        try {
            $context->set($company);
            Auth::setUser($operator);

            DB::transaction(function () use ($company, $operator) {
                Company::query()->whereKey($company->id)->lockForUpdate()->firstOrFail();

                $existing = ProductionOrderHeader::query()->where('company_id', $company->id)
                    ->where('number', self::MO)->first();
                if ($existing) {
                    $this->checkExistingOrder($existing);

                    return;
                }
                if (ProductionOrder::query()->where('company_id', $company->id)->where('number', self::MO)->exists()) {
                    throw new RuntimeException('Nomor MO demo Eiger sudah dipakai oleh order tanpa header.');
                }

                Style::firstOrCreate(['code' => self::STYLE], ['name' => 'Demo Kaos Polos Eiger']);
                $customer = Customer::firstOrCreate(['code' => 'DEMO-EIGER'], [
                    'name' => 'PT Eiger (Demo)', 'country' => 'Indonesia', 'is_active' => true,
                ]);

                foreach (['WHITE' => 'Putih', 'BLUE' => 'Biru'] as $code => $name) {
                    VariantDimension::firstOrCreate(['kind' => 'color', 'code' => $code], ['name' => $name]);
                }
                foreach (['S', 'M', 'L'] as $size) {
                    VariantDimension::firstOrCreate(['kind' => 'size', 'code' => $size], ['name' => $size]);
                }

                $items = $this->items();
                $variants = app(ProductVariantService::class);
                $bom = $this->billOfMaterials($company->id, $operator->id, $items, $variants);
                $today = now();
                $createOrder = app(CreateProductionOrderAction::class);

                foreach (self::VARIANTS as $color => $sizes) {
                    foreach ($sizes as $size) {
                        $shirt = $variants->resolve($items['TEE']->id, $color, $size);
                        $createOrder([
                            'number' => self::MO,
                            'buyer_po_number' => self::BUYER_PO,
                            'customer_id' => $customer->id,
                            'currency' => 'IDR',
                            'po_date' => $today->toDateString(),
                            'due_date' => $today->copy()->addDays(14)->toDateString(),
                            'style_code' => self::STYLE,
                            'output_product_id' => $shirt->id,
                            'bill_of_material_id' => $bom->id,
                            'planned_quantity' => self::QUANTITY,
                            'price_per_unit' => 0,
                            'description' => 'Demo SDI: kaos polos Eiger, 50 PCS per varian.',
                        ], $operator->id);
                    }
                }

                $this->command?->info(self::BUYER_PO.' / '.self::MO.' / '.$bom->number.' siap dipilih di Material Request. Total 250 PCS, lima varian.');
            });
        } finally {
            $previousCompany ? $context->set($previousCompany) : $context->clear();
            $previousUser ? Auth::setUser($previousUser) : Auth::forgetUser();
        }
    }

    private function checkExistingOrder(ProductionOrderHeader $header): void
    {
        $lines = $header->details()->with('outputProduct')->get();
        $actual = $lines->map(fn (ProductionOrder $line) => $line->line_color.'/'.$line->line_size)->sort()->values();
        $expected = collect(self::VARIANTS)->flatMap(fn (array $sizes, string $color) =>
            array_map(fn (string $size) => $color.'/'.$size, $sizes))->sort()->values();

        if ($header->buyer_po_number !== self::BUYER_PO || $actual->all() !== $expected->all()
            || $lines->contains(fn (ProductionOrder $line) => $line->style_code !== self::STYLE
                || (float) $line->planned_quantity !== (float) self::QUANTITY || ! $line->bill_of_material_id)) {
            throw new RuntimeException('MO demo Eiger sudah ada dengan rincian berbeda. Seeder tidak membuat order ganda.');
        }

        $this->command?->info(self::MO.' sudah tersedia. Tidak ada order atau BOM tambahan.');
    }

    private function items(): array
    {
        $categories = [];
        foreach (['FG' => 'Finished Goods', 'FAB' => 'Fabric', 'ACC' => 'Accessories', 'PACK' => 'Packaging'] as $code => $name) {
            $categories[$code] = Category::firstOrCreate(['code' => $code], ['name' => $name, 'is_active' => true])->id;
        }

        $units = [];
        foreach (['PCS' => 'Pieces', 'MTR' => 'Meter'] as $code => $name) {
            $units[$code] = Unit::firstOrCreate(['code' => $code], ['name' => $name, 'symbol' => $code, 'is_active' => true])->id;
        }

        $items = [];
        foreach ([
            ['TEE', 'Kaos Polos Eiger', 'FG', 'PCS', 'finished_good', 0],
            ['FABRIC', 'Kain Jersey Kaos Eiger', 'FAB', 'MTR', 'fabric', 45000],
            ['RIB', 'Rib Leher Kaos Eiger', 'FAB', 'MTR', 'fabric', 25000],
            ['SIZE', 'Label Ukuran Kaos Eiger', 'ACC', 'PCS', 'accessory', 500],
            ['CARE', 'Care Label Kaos Eiger', 'ACC', 'PCS', 'accessory', 500],
            ['BRAND', 'Label Merek Eiger', 'ACC', 'PCS', 'accessory', 750],
            ['POLYBAG', 'Polybag Kaos Eiger', 'PACK', 'PCS', 'packaging', 500],
        ] as [$key, $name, $category, $unit, $kind, $price]) {
            $items[$key] = Product::firstOrCreate(['code' => 'DEMO-EIGER-'.$key], [
                'name' => $name,
                'category_id' => $categories[$category],
                'unit_id' => $units[$unit],
                'product_type' => 'stock',
                'garment_item_type' => $kind,
                'style_code' => $key === 'TEE' ? self::STYLE : null,
                'purchase_price' => $price,
                'is_active' => true,
                'is_available' => true,
                'track_stock' => true,
            ]);
        }

        return $items;
    }

    private function billOfMaterials(int $companyId, int $userId, array $items, ProductVariantService $variants): BillOfMaterial
    {
        $bom = BillOfMaterial::firstOrCreate([
            'company_id' => $companyId, 'style_code' => self::STYLE, 'version' => 'DEMO-1',
        ], [
            'bom_type' => 'general',
            'name' => 'Demo Kaos Polos Eiger',
            'status' => 'active',
            'output_quantity' => 1,
            'notes' => 'Konsumsi dan harga bahan adalah angka simulasi untuk demo SDI.',
            'created_by' => $userId,
        ]);

        $components = [];
        foreach (array_keys(self::VARIANTS) as $color) {
            $variants->resolve($items['FABRIC']->id, $color, null);
            $variants->resolve($items['RIB']->id, $color, null);
            $components[] = ['FABRIC', 'Cutting', $color, null, 0.8, 5];
            $components[] = ['RIB', 'Sewing', $color, null, 0.05, 0];
        }
        foreach (['S', 'M', 'L'] as $size) {
            $variants->resolve($items['SIZE']->id, '', $size);
            $components[] = ['SIZE', 'Sewing', null, $size, 1, 0];
        }
        $components[] = ['CARE', 'Sewing', null, null, 1, 0];
        $components[] = ['BRAND', 'Sewing', null, null, 1, 0];
        $components[] = ['POLYBAG', 'Finishing', null, null, 1, 0];

        foreach ($components as [$key, $operation, $color, $size, $quantity, $allowance]) {
            $bom->items()->firstOrCreate([
                'product_id' => $items[$key]->id,
                'operation' => $operation,
                'applies_to_color' => $color,
                'applies_to_size' => $size,
            ], ['quantity' => $quantity, 'wastage_percent' => $allowance]);
        }

        return $bom;
    }
}
