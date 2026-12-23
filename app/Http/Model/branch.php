<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class branch extends BaseModel
{
    use HasUuids;

    protected $table = 'branch';
    protected $guarded = [];
    public $timestamps = false;
}
