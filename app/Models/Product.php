<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = ['vendor_id', 'name', 'price'];

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }
}
