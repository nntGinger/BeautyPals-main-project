<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'status' => ['nullable', Rule::in(['visible', 'hidden'])],
            'q' => ['nullable', 'string', 'max:120'],
        ]);

        $status = (string) ($validated['status'] ?? '');
        $q = trim((string) ($validated['q'] ?? ''));

        $reviews = Review::query()
            ->with(['product:id,name,slug', 'customer:id,name,email'])
            ->when($status !== '', fn ($query) => $query->where('status', $status))
            ->when($q !== '', function ($query) use ($q): void {
                $escaped = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q);
                $pattern = '%'.$escaped.'%';
                $query->where(function ($sub) use ($pattern): void {
                    $sub->whereRaw("comment LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereHas('product', fn ($p) => $p->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]))
                        ->orWhereHas('customer', fn ($u) => $u->whereRaw("name LIKE ? ESCAPE '!'", [$pattern]));
                });
            })
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.reviews.index', compact('reviews', 'status', 'q'));
    }

    public function toggle(Request $request, Review $review): RedirectResponse
    {
        $newStatus = '';

        DB::transaction(function () use ($request, $review, &$newStatus): void {
            $locked = Review::query()->lockForUpdate()->findOrFail($review->id);
            $oldStatus = (string) $locked->status;
            $newStatus = $oldStatus === 'visible' ? 'hidden' : 'visible';

            $locked->update(['status' => $newStatus]);

            AuditLog::query()->create([
                'actor_id' => $request->user()->id,
                'action' => $newStatus === 'hidden' ? 'review.hidden' : 'review.restored',
                'entity_type' => 'review',
                'entity_id' => $locked->id,
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => $newStatus],
                'ip' => $request->ip(),
            ]);
        });

        $message = $newStatus === 'hidden'
            ? 'Đã ẩn đánh giá sản phẩm.'
            : 'Đã hiển thị lại đánh giá sản phẩm.';

        return redirect()
            ->back()
            ->with('status', $message);
    }
}
