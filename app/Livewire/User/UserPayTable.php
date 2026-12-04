<?php

namespace App\Livewire\User;

use App\Models\UserPay;
use Livewire\Component;
use Livewire\WithPagination;

class UserPayTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $searchInput = '';

    public string $bankRefInput = '';

    public string $statusInput = '';

    public string $search = '';

    public string $bankRef = '';

    public string $status = '';

    public function applySearch(): void
    {
        $this->search = trim($this->searchInput);
        $this->bankRef = trim($this->bankRefInput);
        $this->status = in_array($this->statusInput, ['paid', 'unpaid'], true)
            ? $this->statusInput
            : '';

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['searchInput', 'bankRefInput', 'statusInput', 'search', 'bankRef', 'status']);
        $this->resetPage();
    }

    public function render()
    {
        $payments = UserPay::query()
            ->when(! auth()->user()->hasRole('super-admin'), fn ($query) => $query->where('user_id', auth()->id()))
            ->when($this->search !== '', fn ($query) => $query->where('track_number', 'like', '%'.$this->search.'%'))
            ->when($this->bankRef !== '', fn ($query) => $query->where('bank_ref_number', 'like', '%'.$this->bankRef.'%'))
            ->when($this->status === 'paid', fn ($query) => $query->where('is_paid', true))
            ->when($this->status === 'unpaid', fn ($query) => $query->where('is_paid', false))
            ->with('referenceable')->latest()->paginate(10);

        return view('livewire.user.user-pay-table', compact('payments'));
    }
}
