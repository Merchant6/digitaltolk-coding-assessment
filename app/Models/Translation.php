<?php

namespace App\Models;

use Database\Factories\TranslationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Translation extends Model
{
    /** @use HasFactory<TranslationFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'locale_id',
        'key',
        'content',
    ];

    protected static function booted(): void
    {
        static::creating(function (Translation $translation): void {
            $translation->uuid ??= (string) Str::uuid();
        });
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    /**
     * @return BelongsTo<Locale, $this>
     */
    public function locale(): BelongsTo
    {
        return $this->belongsTo(Locale::class);
    }

    /**
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    /**
     * @param  Builder<Translation>  $query
     * @return Builder<Translation>
     */
    public function scopeForLocale(Builder $query, ?string $locale): Builder
    {
        return $query->when($locale, function (Builder $query, string $locale): void {
            $query->whereHas('locale', fn (Builder $query) => $query->where('code', $locale));
        });
    }

    /**
     * @param  Builder<Translation>  $query
     * @return Builder<Translation>
     */
    public function scopeWithTag(Builder $query, ?string $tag): Builder
    {
        return $query->when($tag, function (Builder $query, string $tag): void {
            $query->whereHas('tags', fn (Builder $query) => $query->where('name', $tag));
        });
    }
}
