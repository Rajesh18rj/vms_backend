<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class nvr extends BaseModel
{
    use HasUuids;

    protected $table = 'nvr';
    protected $guarded = [];
    public $timestamps = false;

    public function manufacturer()
    {
        return $this->belongsTo(manufacturer::class, 'manufacturer_id', 'id');
    }

    public function location()
    {
        return $this->belongsTo(location::class, 'location_id', 'id');
    }

    public function cameras()
    {
        return $this->hasMany(camera::class, 'nvr_id', 'id');
    }
}
