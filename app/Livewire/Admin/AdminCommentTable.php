<?php

namespace App\Livewire\Admin;

use App\Enums\Status;
use App\Models\Comment;
use Livewire\Component;
use Livewire\WithPagination;

class AdminCommentTable extends Component
{
    use WithPagination;

    protected $paginationTheme = 'bootstrap';

    // فیلترها
    public $searchInput = '';

    public $statusInput = '';

    public $typeInput = '';

    // متغیرهای کوئری
    public $search = '';

    public $status = '';

    public $type = '';

    // پاسخ ادمین
    public ?int $responseId = null;

    public string $responseText = '';

    public function applySearch()
    {
        $this->search = trim($this->searchInput);
        $this->status = $this->statusInput;
        $this->type = $this->typeInput;

        $this->resetPage();
    }

    public function resetFilters()
    {
        $this->reset([
            'searchInput', 'search',
            'statusInput', 'status',
            'typeInput', 'type',
        ]);

        $this->resetPage();
    }

    public function approve(int $id)
    {
        Comment::query()->findOrFail($id)->update(['status' => Status::Active]);

        session()->flash('success', 'نظر تایید و در سایت منتشر شد.');
    }

    public function reject(int $id)
    {
        Comment::query()->findOrFail($id)->update(['status' => Status::Inactive]);

        session()->flash('success', 'نظر رد شد و منتشر نمی‌شود.');
    }

    public function editResponse(int $id)
    {
        $comment = Comment::query()->findOrFail($id);

        $this->responseId = $comment->id;
        $this->responseText = (string) ($comment->admin_response ?? '');
    }

    public function cancelResponse()
    {
        $this->reset('responseId', 'responseText');
    }

    public function saveResponse()
    {
        $this->validate([
            'responseText' => ['nullable', 'string', 'max:255'],
        ], [
            'responseText.max' => 'پاسخ ادمین نمی‌تواند بیشتر از ۲۵۵ کاراکتر باشد.',
        ]);

        if ($this->responseId === null) {
            return;
        }

        Comment::query()->findOrFail($this->responseId)->update([
            'admin_response' => filled($this->responseText) ? $this->responseText : null,
        ]);

        $this->reset('responseId', 'responseText');

        session()->flash('success', 'پاسخ ادمین ذخیره شد.');
    }

    public function render()
    {
        $comments = Comment::query()
            ->with(['user', 'commentable'])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($query) {
                    $query->where('body', 'like', "%{$this->search}%")
                        ->orWhereHas('user', fn ($query) => $query
                            ->where('first_name', 'like', "%{$this->search}%")
                            ->orWhere('last_name', 'like', "%{$this->search}%"));
                });
            })
            ->when($this->status !== '', fn ($query) => $query->where('status', (int) $this->status))
            ->when($this->type !== '', fn ($query) => $query->where('commentable_type', $this->type))
            ->latest()
            ->paginate(15);

        return view('livewire.admin.admin-comment-table', compact('comments'));
    }
}
