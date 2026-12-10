<?php

namespace App\Models;

use App\Enums\MamaFiled;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MamaType extends Model
{
    protected $fillable = [
        'user_id',
        'type',
        'status',
        'description',
        'pending_description',
        'description_status',
        'description_admin_review',
        'description_submitted_at',
        'description_approved_at',
    ];

    protected $casts = [
        'type' => MamaFiled::class,
        'status' => Status::class,
        'description_status' => Status::class,
        'description_submitted_at' => 'datetime',
        'description_approved_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function scopeActiveOfType($query, MamaFiled $type)
    {
        return $query->where('type', $type->value)->where('status', Status::Active);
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

    /**
     * آیا متنی در انتظار بررسی ادمین وجود دارد؟
     */
    public function hasPendingDescription(): bool
    {
        return $this->description_status === Status::Pending
            && filled($this->pending_description);
    }

    /**
     * متن قابل نمایش عمومی؛ فقط متنی که ادمین تایید کرده است.
     */
    public function publishedDescription(): ?string
    {
        return filled($this->description) ? $this->description : null;
    }
}
