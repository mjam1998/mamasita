<?php

namespace App\Http\Controllers\Mama;

use App\Enums\MamaFiled;
use App\Enums\MamaInformationStatus;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Province;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;

class MamaInformationController extends Controller
{
    private const MAX_WIDTH = 1800;

    private const PUBLIC_DIR = 'mamas/images';

    private const DOCS_DIR = 'mamas/documents';

    private const EDITABLE_STATUSES = [
        MamaInformationStatus::CompletingInformation,
        MamaInformationStatus::NeedEdit,
        MamaInformationStatus::Rejected,
    ];

    // -------------------------------------------------------------------------

    public function edit(Request $request)
    {
        $user = $request->user();
        $information = $user->mamaInformation;


        return view('panel.mama.information', [
            'user' => $user,
            'information' => $information,
            'statusEnum' => $information->status,
            'isEditable' =>$this->isEditable($information),
            'provinces' => Province::orderBy('name')->get(),
            'cities' => City::where('province_id', $information->province_id)->orderBy('name')->get(),
            'activityTypes' => MamaFiled::cases(),
            // حوزه‌های فعلی کاربر از جدول mama_types
            'existingTypes' => $user->mamaTypes()->get(),
        ]);
    }

    // -------------------------------------------------------------------------

    public function update(Request $request)
    {
        $user = $request->user();
        $information = $user->mamaInformation;

        abort_unless($information, 404);
        abort_unless($this->isEditable($information), 403);

        $validTypes = array_column(MamaFiled::cases(), 'value'); // [1, 2, 3]

        $data = $request->validate([
            // مشخصات فردی
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'national_code' => [
                'required', 'digits:10',
                Rule::unique('users', 'national_code')->ignore($user->id),
            ],

            // موقعیت و تعرفه
            'province_id' => ['required', 'exists:provinces,id'],
            'city_id' => ['required', 'exists:cities,id'],
            'doula_price' => ['nullable', 'numeric', 'min:0', 'max:1000000000'],

            // بانک
            'bank_name' => ['required', 'string', 'max:255'],
            'card_number' => ['required', 'digits:16'],
            'iban_number' => ['required', 'digits:24'],

            // تصویر پروفایل
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'image_title' => ['nullable', 'string', 'max:255'],

            // مدارک
            'national_card_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'education_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],

            // حوزه‌های فعالیت — مقدار int است (value روی MamaFiled)
            'types' => ['required', 'array', 'min:1'],
            'types.*' => ['integer', Rule::in($validTypes)],
        ], [
            'first_name.required' => 'نام الزامی است.',
            'last_name.required' => 'نام خانوادگی الزامی است.',
            'national_code.required' => 'کد ملی الزامی است.',
            'national_code.digits' => 'کد ملی باید دقیقاً ۱۰ رقم باشد.',
            'national_code.unique' => 'این کد ملی قبلاً ثبت شده است.',
            'province_id.required' => 'انتخاب استان الزامی است.',
            'province_id.exists' => 'استان انتخاب شده نامعتبر است.',
            'city_id.required' => 'انتخاب شهر الزامی است.',
            'city_id.exists' => 'شهر انتخاب شده نامعتبر است.',
            'doula_price.numeric' => 'قیمت پیشنهادی باید عدد باشد.',
            'bank_name.required' => 'نام بانک الزامی است.',
            'card_number.required' => 'شماره کارت بانکی الزامی است.',
            'card_number.digits' => 'شماره کارت بانکی باید دقیقاً ۱۶ رقم باشد.',
            'iban_number.required' => 'شماره شبا الزامی است.',
            'iban_number.digits' => 'شماره شبا باید دقیقاً ۲۴ رقم (بدون IR) باشد.',
            'image.image' => 'فایل تصویر پروفایل باید عکس باشد.',
            'image.mimes' => 'فرمت‌های مجاز تصویر پروفایل: jpg, jpeg, png, webp.',
            'image.max' => 'حداکثر حجم تصویر پروفایل ۴ مگابایت است.',
            'national_card_file.image' => 'فایل کارت ملی باید عکس باشد.',
            'national_card_file.mimes' => 'فرمت‌های مجاز تصویر کارت ملی: jpg, jpeg, png, webp.',
            'national_card_file.max' => 'حداکثر حجم تصویر کارت ملی ۴ مگابایت است.',
            'education_file.file' => 'فایل مدرک تحصیلی نامعتبر است.',
            'education_file.mimes' => 'مدرک تحصیلی باید PDF یا عکس (jpg, png, webp) باشد.',
            'education_file.max' => 'حداکثر حجم فایل مدرک تحصیلی ۱۰ مگابایت است.',
            'types.required' => 'حداقل یک حوزه فعالیت را انتخاب کنید.',
            'types.min' => 'حداقل یک حوزه فعالیت را انتخاب کنید.',
            'types.*.integer' => 'حوزه فعالیت انتخاب شده نامعتبر است.',
            'types.*.in' => 'حوزه فعالیت انتخاب شده نامعتبر است.',
        ]);

        // شهر باید متعلق به استان انتخابی باشد
        abort_unless(
            City::whereKey($data['city_id'])->where('province_id', $data['province_id'])->exists(),
            422
        );

        // مدارک الزامی وقتی فایل قبلی وجود ندارد
        foreach (['national_card_file' => 'تصویر کارت ملی', 'education_file' => 'مدرک تحصیلی'] as $field => $label) {
            if (! $request->hasFile($field) && ! $information->{$field}) {
                throw ValidationException::withMessages([
                    $field => "{$label} الزامی است.",
                ]);
            }
            // در وضعیت رد شده فایل جدید اجباری است
            if (! $request->hasFile($field) && $information->status === MamaInformationStatus::Rejected) {
                throw ValidationException::withMessages([
                    $field => "لطفاً {$label} جدید بارگذاری کنید.",
                ]);
            }
        }

        // ---- پردازش فایل‌ها ----
        $manager = new ImageManager(new Driver);

        $oldImage = $information->image;
        $oldNationalCard = $information->national_card_file;
        $oldEducation = $information->education_file;

        $newImage = $oldImage;
        $newNationalCard = $oldNationalCard;
        $newEducation = $oldEducation;

        if ($request->hasFile('image')) {
            $newImage = $this->storePublicImage(
                file: $request->file('image'),
                dir: self::PUBLIC_DIR,
                prefix: 'mama_'.$user->id,
                manager: $manager,
                maxWidth: 1200,
                quality: 82,
            );
        }

        if ($request->hasFile('national_card_file')) {
            $newNationalCard = $this->storeImageAsWebp(
                file: $request->file('national_card_file'),
                dir: self::DOCS_DIR,
                prefix: 'national_card_'.$user->id,
                manager: $manager,
                maxWidth: self::MAX_WIDTH,
            );
        }

        if ($request->hasFile('education_file')) {
            $newEducation = $this->storeEducationFile(
                file: $request->file('education_file'),
                dir: self::DOCS_DIR,
                prefix: 'education_'.$user->id,
                manager: $manager,
                maxWidth: self::MAX_WIDTH,
            );
        }

        // ---- ذخیره در دیتابیس ----
        DB::transaction(function () use ($user, $information, $data, $newImage, $newNationalCard, $newEducation) {
            $user->update([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'national_code' => $data['national_code'],
            ]);

            $information->update([
                'province_id' => $data['province_id'],
                'city_id' => $data['city_id'],
                'doula_price' => $data['doula_price'] ?? null,
                'bank_name' => $data['bank_name'],
                'card_number' => $data['card_number'],
                'iban_number' => $data['iban_number'],
                'image' => $newImage,
                'image_alt' => $data['image_alt'] ?? null,
                'image_title' => $data['image_title'] ?? null,
                'national_card_file' => $newNationalCard,
                'education_file' => $newEducation,
                'status' => MamaInformationStatus::Pending,
                'admin_review' => null,
                'submitted_at' => now(),
            ]);

            // حوزه‌های فعالیت: حذف قبلی‌ها و ثبت جدید با Status::Pending
            // متن‌های تاییدشده/در انتظار هر حوزه برای حفظ شدن نگه داشته می‌شوند
            $existingDescriptions = $user->mamaTypes()
                ->get()
                ->keyBy(fn ($item) => $item->type->value)
                ->map(fn ($item) => $item->only([
                    'description',
                    'pending_description',
                    'description_status',
                    'description_admin_review',
                    'description_submitted_at',
                    'description_approved_at',
                ]));

            $user->mamaTypes()->delete();

            foreach ($data['types'] as $typeValue) {
                $mamaType = $user->mamaTypes()->create([
                    'type' => (int) $typeValue,
                    'status' => Status::Pending,
                ]);

                if ($existing = $existingDescriptions->get((int) $typeValue)) {
                    $mamaType->update($existing);
                }
            }
        });

        // ---- پاک‌سازی فایل‌های قدیمی ----
        if ($oldImage && $oldImage !== $newImage) {
            Storage::disk('public')->delete(self::PUBLIC_DIR.'/'.$oldImage);
        }
        if ($oldNationalCard && $oldNationalCard !== $newNationalCard) {
            Storage::disk('local')->delete(self::DOCS_DIR.'/'.$oldNationalCard);
        }
        if ($oldEducation && $oldEducation !== $newEducation) {
            Storage::disk('local')->delete(self::DOCS_DIR.'/'.$oldEducation);
        }

        return redirect()->route('mama.information.edit')
            ->with('success', 'اطلاعات و مدارک شما برای بررسی ارسال شد.');
    }

    // -------------------------------------------------------------------------

    public function document(Request $request, string $field)
    {
        abort_unless(in_array($field, ['national_card_file', 'education_file'], true), 404);

        $information = $request->user()->mamaInformation;
        abort_unless($information, 404);

        $name = $information->{$field};
        abort_unless($name, 404);

        $path = self::DOCS_DIR.'/'.$name;
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $name, [
            'Cache-Control' => 'private, no-store',
        ]);
    }

    // -------------------------------------------------------------------------

    public function cities(Request $request)
    {
        $request->validate(['province_id' => ['required', 'exists:provinces,id']]);

        return response()->json([
            'cities' => City::where('province_id', $request->input('province_id'))
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }

    // =========================================================================
    // Helpers
    // =========================================================================

    private function isEditable($information): bool
    {
        return in_array($information->status, self::EDITABLE_STATUSES, true);
    }

    private function storePublicImage(
        UploadedFile $file,
        string $dir,
        string $prefix,
        ImageManager $manager,
        int $quality = 82,
        ?int $maxWidth = null,
    ): string {
        $name = $prefix.'_'.now()->timestamp.'_'.Str::random(6).'.webp';
        $image = $manager->decode($file);
        if ($maxWidth) {
            $image->scaleDown(width: $maxWidth);
        }
        $encoded = $image->encode(new WebpEncoder(quality: $quality));
        Storage::disk('public')->put($dir.'/'.$name, (string) $encoded);

        return $name;
    }

    private function storeImageAsWebp(
        UploadedFile $file,
        string $dir,
        string $prefix,
        ImageManager $manager,
        int $quality = 80,
        ?int $maxWidth = null,
    ): string {
        $name = $prefix.'_'.now()->timestamp.'_'.Str::random(6).'.webp';
        $image = $manager->decode($file);
        if ($maxWidth) {
            $image->scaleDown(width: $maxWidth);
        }
        $encoded = $image->encode(new WebpEncoder(quality: $quality));
        Storage::disk('local')->put($dir.'/'.$name, (string) $encoded);

        return $name;
    }

    private function storeEducationFile(
        UploadedFile $file,
        string $dir,
        string $prefix,
        ImageManager $manager,
        int $quality = 80,
        ?int $maxWidth = null,
    ): string {
        $ext = strtolower($file->getClientOriginalExtension());

        if ($ext === 'pdf') {
            $name = $prefix.'_'.now()->timestamp.'_'.Str::random(6).'.pdf';
            Storage::disk('local')->putFileAs($dir, $file, $name);

            return $name;
        }

        return $this->storeImageAsWebp($file, $dir, $prefix, $manager, $quality, $maxWidth);
    }
}
