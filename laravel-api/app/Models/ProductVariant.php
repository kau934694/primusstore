<?php
declare(strict_types=1);
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariant extends Model
{
    protected $fillable = ['product_id','name','price','status','is_active'];
    protected $casts = ['price' => 'integer', 'is_active' => 'boolean'];

    public function product(): BelongsTo { return $this->belongsTo(Product::class); }
    public function tags(): BelongsToMany { return $this->belongsToMany(Tag::class, 'variant_tags', 'variant_id', 'tag_id'); }
    public function skus(): HasMany { return $this->hasMany(Sku::class, 'variant_id'); }
}
