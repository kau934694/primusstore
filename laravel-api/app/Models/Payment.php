<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Payment extends Model
{
    protected $fillable = ['order_id','method','status','reference','verified_by','is_verified_api','api_verification_failed','paid_at'];
    protected $casts = ['is_verified_api'=>'boolean','api_verification_failed'=>'boolean','paid_at'=>'datetime'];
    public function order(): BelongsTo { return $this->belongsTo(Order::class); }
}
