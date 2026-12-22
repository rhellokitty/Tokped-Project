<?php

namespace App\Models;

use App\Traits\UUID;
use Illuminate\Database\Eloquent\Model;

class ProductReview extends Model
{
    use UUID;

    protected $fillable = [
        'transaction_id',
        'product_id',
        'rating',
        'riview',
    ];

    public function scopeSearch($query, $search)
    {
        return $query->where('riview', 'like', '%' . $search . '%');
    }

    public function transaction(){
        return $this->belongsTo(Transaction::class);
    }

    public function product(){
        return $this->belongsTo(Product::class);
    }

}
