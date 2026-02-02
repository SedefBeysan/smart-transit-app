<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stop extends Model
{
    use HasFactory;

    protected $guarded = [];

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function lines()
    {
        // İŞTE SİHRİN OLDUĞU YER BURASI!
        // 'order' yazmazsak sistem sırayı göremez.
        return $this->belongsToMany(Line::class, 'line_stop')->withPivot('order');
    }
}
