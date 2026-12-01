<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    use HasFactory;

    public const PROGRAM_TYPE_KKN = 'kkn-tematik';

    public const PROGRAM_TYPE_MBKM = 'mbkm';

    public const PROGRAM_TYPES = [
        self::PROGRAM_TYPE_KKN => 'KKN Tematik',
        self::PROGRAM_TYPE_MBKM => 'MBKM',
    ];

    protected $fillable = [
        'title',
        'slug',
        'year',
        'summary',
        'description',
        'problem_statement',
        'features',
        'gallery_images',
        'partner_name',
        'category',
        'program_type',
        'tech_stacks',
        'dashboard_thumbnail',
        'live_url',
        'supervisor_name',
        'supervisor_title',
        'supervisor_photo_url',
        'supervisors',
        'is_published',
    ];

    protected $casts = [
        'year' => 'integer',
        'tech_stacks' => 'array',
        'features' => 'array',
        'gallery_images' => 'array',
        'supervisors' => 'array',
        'is_published' => 'boolean',
    ];

    public function contributors(): HasMany
    {
        return $this->hasMany(ProjectContributor::class)->orderBy('sort_order');
    }

    public function techStackItems(): BelongsToMany
    {
        return $this->belongsToMany(TechStack::class, 'project_tech_stack');
    }

    public function fieldPosts(): HasMany
    {
        return $this->hasMany(FieldPost::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true);
    }

    public function scopeFilterByYear(Builder $query, ?string $year): Builder
    {
        if ($year && $year !== 'semua') {
            return $query->where('year', (int) $year);
        }

        return $query;
    }

    public function getProgramTypeLabelAttribute(): string
    {
        return self::PROGRAM_TYPES[$this->program_type] ?? 'KKN Tematik';
    }

    /**
     * @return array<int, array{name: string, title: ?string, photo_url: ?string}>
     */
    public function getAllSupervisorsAttribute(): array
    {
        $list = $this->supervisors;
        if (is_array($list) && ! empty($list)) {
            return array_values(array_filter($list, fn ($item) => ! empty($item['name'])));
        }

        if (! empty($this->supervisor_name)) {
            return [[
                'name' => $this->supervisor_name,
                'title' => $this->supervisor_title,
                'photo_url' => $this->supervisor_photo_url,
            ]];
        }

        return [];
    }

    public function scopeFilterByCategory(Builder $query, ?string $category): Builder
    {
        if ($category && $category !== 'semua') {
            return $query->where('category', $category);
        }

        return $query;
    }

    public function scopeFilterByProgramType(Builder $query, ?string $programType): Builder
    {
        if ($programType && $programType !== 'semua' && array_key_exists($programType, self::PROGRAM_TYPES)) {
            return $query->where('program_type', $programType);
        }

        return $query;
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (! empty($term)) {
            return $query->where(function (Builder $q) use ($term) {
                $q->where('title', 'like', "%{$term}%")
                    ->orWhere('summary', 'like', "%{$term}%")
                    ->orWhere('partner_name', 'like', "%{$term}%")
                    ->orWhereHas('contributors', function (Builder $cq) use ($term) {
                        $cq->where('name', 'like', "%{$term}%")
                            ->orWhere('npm', 'like', "%{$term}%")
                            ->orWhere('major', 'like', "%{$term}%");
                    });
            });
        }

        return $query;
    }
}
