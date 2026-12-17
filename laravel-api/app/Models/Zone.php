<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Zone extends Model
{
    protected $fillable = ['name','base_rate','per_gram_rate','is_cod_area','is_active'];
    protected $casts = ['base_rate'=>'integer','per_gram_rate'=>'integer','is_cod_area'=>'boolean','is_active'=>'boolean'];
}
