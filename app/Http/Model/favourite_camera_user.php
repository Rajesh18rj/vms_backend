<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class favourite_camera_user extends BaseModel
{
    use HasUuids;

    protected $table = 'favourite_camera_user';

    protected $guarded = [];

    public $timestamps = false;

    public function favourite_camera()
    {
        return $this->belongsTo(
            favourite_camera::class,
            'favourite_camera_id',
            'id'
        );
    }

    public function user()
    {
        return $this->belongsTo(
            user::class,
            'user_id',
            'id'
        );
    }

    public function assigned_by()
    {
        return $this->belongsTo(
            user::class,
            'assigned_by_id',
            'id'
        );
    }
}
