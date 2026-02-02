<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Line extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function stops()
    {
        // BURASI DA ÇOK ÖNEMLİ
        return $this->belongsToMany(Stop::class, 'line_stop')->withPivot('order');
    }
}
