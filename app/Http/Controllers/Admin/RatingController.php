<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Rating;
use Illuminate\Http\Request;

class RatingController extends Controller
{
    public function index(Request $request)
    {
        $score = $request->query('score');

        $ratings = Rating::with(['user', 'product', 'order'])
            ->when($score && in_array($score, ['1', '2', '3', '4', '5'], true), fn ($query) => $query->where('rating', $score))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.ratings.index', [
            'ratings' => $ratings,
            'score' => $score,
        ]);
    }

    public function destroy(Rating $rating)
    {
        $rating->delete();

        return back()->with('success', 'Rating dihapus.');
    }
}
