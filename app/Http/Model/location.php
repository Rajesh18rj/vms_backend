<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class location extends BaseModel
{
    use HasUuids;

    protected $table = 'location';
    protected $guarded = [];
    public $timestamps = false;

    public function floor()
    {
        return $this->belongsTo(floor::class, 'floor_id', 'id');
    }
}
