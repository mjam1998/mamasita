<?php

namespace App\Models;

use App\Enums\MamaInformationStatus;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class MamaInformation extends Model
{
    protected $fillable = [
        'user_id',
        'province_id',
        'city_id',
        'education_file',
        'national_card_file',
        'bank_name',
        'card_number',
        'iban_number',
        'status',
        'image',
        'image_alt',
        'image_title',
        'doula_price',
        'doula_site_share',
        'admin_review',
    ];

    protected $casts = [
        'status' => MamaInformationStatus::class,
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function province()
    {
        return $this->belongsTo(Province::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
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
     * سهم سایت برای ماما همراه.
     * اگر ماما قیمت اختصاصی داشته باشد، سهم سایت ثبت‌شده استفاده می‌شود؛
     * در غیر این صورت نسبت سهم سایت پلن روی قیمت ماما اعمال می‌شود.
     */
    public function doulaSiteShare(?Plan $plan = null): int
    {
        $mamaPrice = (int) ($this->doula_price ?? 0);

        if ($mamaPrice > 0) {
            if ($this->doula_site_share !== null) {
                return (int) $this->doula_site_share;
            }

            if ($plan && (int) $plan->price > 0) {
                $siteShareRatio = max(0, (int) $plan->price - (int) $plan->mama_share) / (int) $plan->price;

                return (int) round($mamaPrice * $siteShareRatio);
            }

            return 0;
        }

        return $plan ? max(0, (int) $plan->price - (int) $plan->mama_share) : 0;
    }
}
