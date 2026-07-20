<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Media extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'model_id',
        'model_type',
        'file_name',
        'file_type',
        'mime_type',
        'disk',
        'directory',
        'path',
        'url',
        'manipulations',
        'custom_properties',
        'responsive_images',
        'size',
        'order_column',
        'alt_text',
        'caption',
        'is_primary',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'manipulations' => 'array',
        'custom_properties' => 'array',
        'responsive_images' => 'array',
        'size' => 'integer',
        'order_column' => 'integer',
        'is_primary' => 'boolean',
    ];

    /**
     * Get the parent model of the media.
     */
    public function model()
    {
        return $this->morphTo();
    }
}
