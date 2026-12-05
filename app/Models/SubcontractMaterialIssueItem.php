<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubcontractMaterialIssueItem extends Model
{
    protected $fillable=['document_id','product_id','quantity','style','description','production_order_id','source_stage','source_issue_item_id'];
    protected function casts(): array { return ['quantity'=>'decimal:4']; }
    public function document(): BelongsTo { return $this->belongsTo(SubcontractMaterialIssueDocument::class,'document_id'); }
    public function productionOrder(): BelongsTo { return $this->belongsTo(ProductionOrder::class); }
    public function sourceIssueItem(): BelongsTo { return $this->belongsTo(self::class); }
    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
}
