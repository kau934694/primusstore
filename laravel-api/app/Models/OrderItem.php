<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class OrderItem extends Model
{
    public $timestamps = false;
    protected $fillable = ['order_id','sku_id','qty','unit_price','subtotal'];
    protected $casts = ['qty'=>'integer','unit_price'=>'integer','subtotal'=>'integer'];
    public function sku(): BelongsTo { return $this->belongsTo(Sku::class); }
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
