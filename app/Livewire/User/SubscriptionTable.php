<?php

namespace App\Livewire\User;

use App\Enums\DoulaSubscriptionStatus;
use App\Enums\SubscriptionStatus;
use App\Models\DoulaSubscription;
use App\Models\MonthlySubscription;
use App\Models\OnlineVisit;
use App\Models\Province;
use Livewire\Component;
use Livewire\WithPagination;
use Morilog\Jalali\Jalalian;

class SubscriptionTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $type = 'online-visits';
    public string $searchInput = '';
    public string $statusInput = '';
    public string $dateInput = '';
    public string $monthPeriodInput = '';
    public string $provinceInput = '';
    public string $cityInput = '';
    public string $search = '';
    public string $status = '';
    public string $date = '';
    public string $monthPeriod = '';
    public string $provinceId = '';
    public string $cityId = '';

    public function mount(string $type): void
    {
        abort_unless(in_array($type, ['online-visits', 'doula', 'monthly'], true), 404);
        $this->type = $type;
    }

    public function applySearch(): void
    {
        $this->search = trim($this->searchInput);
        $this->status = $this->statusInput;
        $this->monthPeriod = $this->monthPeriodInput;
        $this->provinceId = $this->provinceInput;
        $this->cityId = $this->cityInput;
        $this->date = $this->dateInput
            ? Jalalian::fromFormat('Y/n/j', $this->dateInput)->toCarbon()->format('Y-m-d')
            : '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['searchInput', 'statusInput', 'dateInput', 'monthPeriodInput', 'provinceInput', 'cityInput', 'search', 'status', 'date', 'monthPeriod', 'provinceId', 'cityId']);
        $this->resetPage();
        $this->dispatch('subscription-filters-reset');
    }

    public function updatedProvinceInput(): void
    {
        $this->cityInput = '';
        $this->cityId = '';
    }

    public function render()
    {
        $model = match ($this->type) {
            'online-visits' => OnlineVisit::class,
            'doula' => DoulaSubscription::class,
            default => MonthlySubscription::class,
        };
        $statusCases = $this->type === 'doula' ? DoulaSubscriptionStatus::cases() : SubscriptionStatus::cases();
        $query = $model::query()->where('user_id', auth()->id())->with(['mama', 'plan']);

        $query->when($this->search !== '', fn ($q) => $q->where('track_number', 'like', "%{$this->search}%"))
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($this->date !== '', fn ($q) => $q->whereDate('created_at', $this->date));

        if ($this->type === 'doula') {
            $query->with(['province', 'city'])
                ->when($this->provinceId !== '', fn ($q) => $q->where('province_id', $this->provinceId))
                ->when($this->cityId !== '', fn ($q) => $q->where('city_id', $this->cityId));
        }
        if ($this->type === 'monthly') {
            $query->when($this->monthPeriod !== '', fn ($q) => $q->where('month_period', $this->monthPeriod));
        }

        return view('livewire.user.subscription-table', [
            'records' => $query->latest()->paginate(15),
            'statuses' => $statusCases,
            'provinces' => $this->type === 'doula' ? Province::query()->orderBy('name')->get() : collect(),
        ]);
    }
}
