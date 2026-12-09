<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Review;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReviewController extends Controller
{
    public function index(): View
    {
        return view('admin.reviews.index', [
            'reviews' => Review::with(['user', 'reservation.room'])->latest()->paginate(20),
        ]);
    }

    public function update(Request $request, Review $review): RedirectResponse
    {
        abort_unless($review->reservation()->where('status', 'checked_out')->exists(), 404);
        $isPublished = $request->validate([
            'is_published' => ['required', 'boolean'],
        ])['is_published'];

        $review->update(['is_published' => $isPublished]);
        ActivityLog::create([
            'user_id' => $request->user()->id,
            'action' => $isPublished ? 'review.published' : 'review.unpublished',
            'subject_type' => Review::class,
            'subject_id' => $review->id,
        ]);

        return back()->with('status', $isPublished ? 'Review published.' : 'Review hidden.');
    }
}
