<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerInvoiceLine extends Model
{
    public $timestamps = false;

    protected $fillable = ['description', 'quantity', 'unit_price', 'total', 'goods_sent_note_item_id', 'source_unit_price', 'product_id'];

    protected function casts(): array
    {
        return ['quantity' => 'decimal:4', 'unit_price' => 'decimal:4', 'source_unit_price' => 'decimal:4', 'total' => 'decimal:2'];
    }
}
