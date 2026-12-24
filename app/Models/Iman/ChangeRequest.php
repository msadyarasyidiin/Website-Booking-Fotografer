<?php

namespace App\Models\Iman;

use Illuminate\Database\Eloquent\Model;

class ChangeRequest extends Model
{
    protected $table = 'iman_changes';

    protected $guarded = ['id'];

    public function slot()
    {
        return $this->belongsTo(Slot::class);
    }
}
