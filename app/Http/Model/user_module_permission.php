<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class user_module_permission extends BaseModel
{
    use HasUuids;

    protected $table = 'user_module_permission';

    protected $guarded = [];

    public $timestamps = false;
}
