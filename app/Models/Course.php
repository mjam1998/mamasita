<?php

namespace App\Models;

use App\Enums\Status;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Course extends Model
{
    protected $fillable = [
        'name',
        'spot_player_code',
        'spot_offline',
        'slug',
        'price',
        'discount_amount',
        'description',
        'is_active',
        'image',
        'image_alt',
        'image_title',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function freeVideos()
    {
        return $this->hasMany(Video::class);
    }

    public function courseLimit()
    {
        return $this->hasOne(CourseLimit::class);
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    public function approvedComments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')
            ->where('status', Status::Active)
            ->with(['user']);
    }

    protected function hasDiscount(): Attribute
    {
        return Attribute::get(
            fn () => ($this->discount_amount ?? 0) > 0
        );
    }

    protected function finalPrice(): Attribute
    {
        return Attribute::get(fn () => max(0, $this->price - ($this->discount_amount ?? 0)));
    }

    protected function discountPercent(): Attribute
    {
        return Attribute::get(function () {
            if (! $this->price || ! $this->has_discount) {
                return 0;
            }

            return (int) round(($this->discount_amount / $this->price) * 100);
        });
    }
}
