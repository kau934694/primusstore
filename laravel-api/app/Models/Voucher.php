<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use SoftDeletes;
    protected $fillable = ['code','type','value','min_purchase','min_items','usage_limit','used_count','valid_from','valid_until','is_active'];
    protected $casts = ['value'=>'integer','min_purchase'=>'integer','min_items'=>'integer','usage_limit'=>'integer','used_count'=>'integer','is_active'=>'boolean','valid_from'=>'date','valid_until'=>'date'];
}
