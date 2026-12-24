<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class favourite_camera extends BaseModel
{
    use HasUuids;
    protected $table = 'favourite_camera';
    protected $guarded = [];
    public $timestamps = false;

    public function user()
    {
        return $this->belongsTo(user::class, 'assigned_by_id', 'id');
    }

    public function details()
    {
        return $this->hasMany(favourite_camera_detail::class, 'favourite_camera_id');
    }
}
