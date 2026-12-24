<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class favourite_camera_detail extends BaseModel
{
    use HasUuids;
    protected $table = 'favourite_camera_detail';
    protected $guarded = [];
    public $timestamps = false;

    public function favourite_camera()
    {
        return  $this->belongsTo('App\Http\Model\favourite_camera', "favourite_camera_id", "id");
    }

    public function camera()
    {
        return  $this->belongsTo('App\Http\Model\camera', "camera_id", "id");
    }
}
