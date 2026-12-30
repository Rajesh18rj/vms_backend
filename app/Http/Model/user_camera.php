<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class user_camera extends BaseModel
{
    use HasUuids;

    protected $table = 'user_camera';

    protected $guarded = [];

    public $timestamps = false;

    public function user()
    {
        return $this->belongsTo(user::class, 'user_id', 'id');
    }

    public function camera()
    {
        return $this->belongsTo(camera::class, 'camera_id', 'id');
    }

    public function created_by()
    {
        return $this->belongsTo(user::class, 'created_by_id', 'id');
    }
}
