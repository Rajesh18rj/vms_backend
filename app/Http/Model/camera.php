<?php

namespace App\Http\Model;

use Illuminate\Database\Eloquent\Concerns\HasUuids;

class camera extends BaseModel
{
    use HasUuids;
    protected $table = 'camera';
    protected $guarded = [];
    public $timestamps = false;

    public function section()
    {
        return  $this->belongsTo('App\Http\Model\section', "section_id", "id");
    }

    public function nvr()
    {
        return  $this->belongsTo('App\Http\Model\nvr', "nvr_id", "id");
    }

    public function department()
    {
        return  $this->belongsTo('App\Http\Model\department', "department_id", "id");
    }

    public function camera_category()
    {
        return  $this->belongsTo('App\Http\Model\camera_category', "camera_category_id", "id");
    }
}
