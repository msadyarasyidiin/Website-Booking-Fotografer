<?php

namespace App\Models\Iman;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    protected $table = 'iman_photos';

    protected $guarded = ['id'];

    public function url(): string
    {
        return str_starts_with($this->path, 'iman/photos/') ? asset($this->path) : Storage::disk('public')->url($this->path);
    }
}
