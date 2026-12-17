<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
class Address extends Model
{
    use SoftDeletes;
    protected $fillable = ['user_id','recipient_name','contact_phone','address','city','zone_id','is_default','is_active'];
    protected $casts = ['is_default'=>'boolean','is_active'=>'boolean'];
    public function zone(): BelongsTo { return $this->belongsTo(Zone::class); }
    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
