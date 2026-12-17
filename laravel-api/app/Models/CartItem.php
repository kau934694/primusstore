<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CartItem extends Model
{
    protected $fillable = ['cart_id','sku_id','qty'];
    protected $casts = ['qty' => 'integer'];
    public function cart(): BelongsTo { return $this->belongsTo(Cart::class); }
    public function sku(): BelongsTo { return $this->belongsTo(Sku::class); }
}
