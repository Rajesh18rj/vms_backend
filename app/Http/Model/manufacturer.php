<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class manufacturer extends BaseModel
{
    use HasUuids;

    protected $table = 'manufacturer';
    protected $guarded = [];
    public $timestamps = false;
}
