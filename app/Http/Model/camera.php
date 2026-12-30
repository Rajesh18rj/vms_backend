<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
class camera extends BaseModel
{
    use HasUuids;

    protected $table = 'camera';
    protected $guarded = [];
    public $timestamps = false;

    public function manufacturer()
    {
        return $this->belongsTo(manufacturer::class, 'manufacturer_id', 'id');
    }

    public function branch()
    {
        return $this->belongsTo(branch::class, 'branch_id', 'id');
    }

    public function nvr()
    {
        return $this->belongsTo(nvr::class, 'nvr_id', 'id');
    }

    public function location()
    {
        return $this->belongsTo(location::class, 'location_id', 'id');
    }

    public function user_cameras()
    {
        return $this->hasMany(
            'App\Http\Model\user_camera',
            'camera_id',
            'id'
        );
    }
}
