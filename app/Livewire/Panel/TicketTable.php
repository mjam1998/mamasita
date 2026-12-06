<?php

namespace App\Livewire\Panel;

use App\Models\Ticket;
use Livewire\Component;
use Livewire\WithPagination;

class TicketTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    public string $context = 'user';

    public string $searchInput = '';

    public string $statusInput = '';

    public string $search = '';

    public string $status = '';

    public function applySearch(): void
    {
        $this->search = trim($this->searchInput);
        $this->status = in_array($this->statusInput, ['open', 'closed'], true)
            ? $this->statusInput
            : '';

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['searchInput', 'statusInput', 'search', 'status']);
        $this->resetPage();
    }

    public function render()
    {
        $user = auth()->user();
        abort_unless(in_array($this->context, ['user', 'mama'], true), 404);
        $tickets = Ticket::query()
            ->when(! $user->hasRole('super-admin') && $this->context === 'mama', function ($query) use ($user) {
                abort_unless($user->hasRole('mama'), 403);
                $query->where(function ($tickets) use ($user) {
                    $tickets->where(function ($support) use ($user) {
                        $support->where('user_id', $user->id)->whereNull('mama_id');
                    })->orWhere('mama_id', $user->id);
                });
            })
            ->when(! $user->hasRole('super-admin') && $this->context === 'user', function ($query) use ($user) {
                abort_unless($user->hasAnyRole(['user', 'super-admin']), 403);
                $query->where('user_id', $user->id);
            })
            ->when($this->search !== '', function ($query) {
                $query->where(function ($matches) {
                    $matches->where('track_number', 'like', '%'.$this->search.'%')
                        ->orWhere('title', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', $this->status))
            ->withCount('messages')
            ->latest()
            ->paginate(10);

        return view('livewire.panel.ticket-table', compact('tickets'));
    }
}
