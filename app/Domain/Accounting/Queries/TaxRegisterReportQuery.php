<?php

namespace App\Domain\Accounting\Queries;

use App\Domain\Companies\Services\CompanyContext;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class TaxRegisterReportQuery
{
    public function __construct(private CompanyContext $company) {}

    public function entries(string $from, string $to): Builder
    {
        $companyId = $this->company->id();
        $incoming = DB::table('incoming_tax_invoices as tax')
            ->join('goods_receipts as source', 'source.id', '=', 'tax.goods_receipt_id')
            ->join('suppliers as party', 'party.id', '=', 'tax.supplier_id')
            ->where('tax.company_id', $companyId)->whereBetween('tax.tax_date', [$from, $to])
            ->select('tax.id', 'tax.number', 'tax.tax_date', 'tax.tax_base', 'tax.tax_amount', 'source.number as source_number', 'party.name as party_name')
            ->selectRaw('? as kind', ['incoming']);
        $outgoing = DB::table('outgoing_tax_invoices as tax')
            ->join('customer_invoices as source', 'source.id', '=', 'tax.customer_invoice_id')
            ->join('customers as party', 'party.id', '=', 'source.customer_id')
            ->where('tax.company_id', $companyId)->whereBetween('tax.tax_date', [$from, $to])
            ->select('tax.id', 'tax.number', 'tax.tax_date', 'tax.tax_base', 'tax.tax_amount', 'source.number as source_number', 'party.name as party_name')
            ->selectRaw('? as kind', ['outgoing']);

        return DB::query()->fromSub($incoming->unionAll($outgoing), 'tax_register');
    }
}
