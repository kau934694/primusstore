<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = ['order_no','user_id','address_id','courier_id','zone_id','subtotal','shipping_cost','discount','total','voucher_id','status','cancel_reason','cancelled_by','paid_at','ready_at','cs_ticket_id','is_active'];
    protected $casts = ['subtotal'=>'integer','shipping_cost'=>'integer','discount'=>'integer','total'=>'integer','is_active'=>'boolean','paid_at'=>'datetime','ready_at'=>'datetime'];

    public function items(): HasMany { return $this->hasMany(OrderItem::class); }
    public function payment(): HasOne { return $this->hasOne(Payment::class); }
    public function shipment(): HasOne { return $this->hasOne(Shipment::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function address(): BelongsTo { return $this->belongsTo(Address::class); }
    public function voucher(): BelongsTo { return $this->belongsTo(Voucher::class); }
}
