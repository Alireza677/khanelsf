<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'slug',
        'description',
        'status',
        'parent_id',
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public static function descendantIds(int $id, bool $publishedOnly = true): array
    {
        $rows = self::query()->when($publishedOnly, fn ($query) => $query->published())->get(['id', 'parent_id']);
        if (! $rows->contains('id', $id)) {
            return [];
        }
        $ids = [$id];
        do {
            $before = count($ids);
            foreach ($rows as $row) {
                if (in_array((int) $row->parent_id, $ids, true) && ! in_array($row->id, $ids, true)) {
                    $ids[] = $row->id;
                }
            }
        } while (count($ids) > $before);

        return $ids;
    }
}
