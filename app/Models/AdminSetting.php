<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AdminSetting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $fillable = ['key', 'value'];
}
