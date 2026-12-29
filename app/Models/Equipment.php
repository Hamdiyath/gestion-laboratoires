<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Equipment extends Model
{
    public const STATUSES = ['in_service', 'broken', 'lost', 'retired'];

    protected $table = 'equipment';

    protected $fillable = [
        'laboratory_id', 'category_id', 'name', 'inventory_code', 'price', 'manufacturer', 'model',
        'manufacture_year', 'specifications', 'educational_use', 'location', 'status', 'acquired_at',
    ];

    protected $appends = ['photo_url'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'acquired_at' => 'date:Y-m-d'];
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function laboratory()
    {
        return $this->belongsTo(Laboratory::class);
    }

    public function getPhotoUrlAttribute(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public static function rules(?int $id = null): array
    {
        $req = $id ? 'sometimes' : 'required';

        return [
            'laboratory_id' => [$req, 'integer', 'exists:laboratories,id'],
            'category_id' => ['nullable', 'exists:categories,id,type,equipment'],
            'name' => [$req, 'string', 'max:255'],
            'inventory_code' => [$req, 'string', 'max:255', 'unique:equipment,inventory_code'.($id ? ",$id" : '')],
            'price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'manufacturer' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'manufacture_year' => ['nullable', 'integer', 'between:1900,'.date('Y')],
            'specifications' => ['nullable', 'string'],
            'educational_use' => ['nullable', 'string'],
            'location' => ['nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'in:'.implode(',', self::STATUSES)],
            'acquired_at' => ['nullable', 'date'],
        ];
    }
}
