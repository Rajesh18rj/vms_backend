<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class camera_category extends BaseModel
{
    use HasUuids;
    protected $table = 'camera_category';
    protected $guarded = [];
    public $timestamps = false;
}
