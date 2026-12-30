<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class favourite_camera extends BaseModel
{
    use HasUuids;
    protected $table = 'favourite_camera';
    protected $guarded = [];
    public $timestamps = false;

    public function favourite_camera_users()
    {
        return $this->hasMany(
            favourite_camera_user::class,
            'favourite_camera_id',
            'id'
        );
    }

    public function favourite_camera_details()
    {
        return $this->hasMany(
            favourite_camera_detail::class,
            'favourite_camera_id',
            'id'
        );
    }
}
