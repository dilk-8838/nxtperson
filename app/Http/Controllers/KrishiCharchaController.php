<?php

namespace App\Http\Controllers;

use App\Models\CommunityComment;
use App\Models\CommunityLike;
use App\Models\CommunityPost;
use App\Models\CommunityPostImage;
use App\Models\CommunityReport;
use App\Models\Crop;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class KrishiCharchaController extends Controller
{
    /**
     * Resolve active farmer user with demo fallback.
     */
    protected function getActiveUser(): User
    {
        $user = Auth::user();
        if ($user) {
            return $user;
        }

        if (app()->isProduction() || config('app.env') === 'production' || ! config('app.demo_mode', false)) {
            abort(401, 'Authentication required.');
        }

        return User::firstOrCreate(
            ['email' => 'suresh.patel@demo.nxtperson.farm'],
            [
                'name' => 'Suresh Patel',
                'phone' => '9876543210',
                'role' => 'farmer',
                'status' => 'active',
                'district' => 'Rajkot',
                'state' => 'Gujarat',
                'pincode' => '360311',
                'password' => bcrypt('demo1234'),
            ]
        );
    }

    /**
     * Display the Krishi Charcha community discussions feed.
     */
    public function index(Request $request): View
    {
        $user = $this->getActiveUser();
        $farmerProfile = $user->farmerProfile;
        $myCropSlugs = $farmerProfile->crops_cultivated ?? ['cotton', 'chilli', 'groundnut'];

        $query = CommunityPost::with(['user.farmerProfile', 'crop', 'images', 'comments'])
            ->where('status', '!=', 'hidden');

        // Filter by crop
        $selectedFilter = $request->query('crop', 'all');
        if ($selectedFilter === 'my_crops') {
            $query->whereIn('crop_slug', $myCropSlugs);
        } elseif ($selectedFilter !== 'all' && ! empty($selectedFilter)) {
            $query->where('crop_slug', $selectedFilter);
        }

        // Category filter
        if ($request->filled('category') && $request->query('category') !== 'all') {
            $query->where('category', $request->query('category'));
        }

        // Search filter
        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(function ($q) use ($term) {
                $q->where('title', 'like', $term)
                    ->orWhere('content', 'like', $term);
            });
        }

        $posts = $query->orderBy('is_pinned', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate(10)
            ->withQueryString();

        $activeCrops = Crop::where('is_active', true)
            ->whereNotIn('slug', ['grain', 'rice'])
            ->orderBy('en_name')
            ->get();

        return view('farmer.charcha', compact('posts', 'user', 'activeCrops', 'selectedFilter', 'myCropSlugs'));
    }

    /**
     * Show form to create a new discussion.
     */
    public function create(): View
    {
        $user = $this->getActiveUser();
        $crops = Crop::where('is_active', true)
            ->whereNotIn('slug', ['grain', 'rice'])
            ->orderBy('en_name')
            ->get();

        $myCropSlugs = $user->farmerProfile?->crops_cultivated ?? [];

        return view('farmer.charcha-create', compact('crops', 'myCropSlugs', 'user'));
    }

    /**
     * Store a new community discussion post.
     */
    public function store(Request $request): RedirectResponse
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'content' => 'required|string|min:5|max:3000',
            'crop_slug' => 'nullable|string|exists:crops,slug',
            'category' => 'required|string|in:pest_disease,crop_care,fertilizer,irrigation,market,general',
            'language' => 'nullable|string|in:gu,hi,en',
            'photos' => 'nullable|array|max:4',
            'photos.*' => 'image|mimes:jpeg,png,jpg,webp|max:4096',
        ]);

        $post = CommunityPost::create([
            'user_id' => $user->id,
            'crop_slug' => $validated['crop_slug'] ?? null,
            'category' => $validated['category'],
            'title' => $validated['title'] ?? null,
            'content' => $validated['content'],
            'language' => $validated['language'] ?? app()->getLocale(),
            'likes_count' => 0,
            'comments_count' => 0,
            'status' => 'published',
        ]);

        // Handle uploaded images
        if ($request->hasFile('photos')) {
            foreach ($request->file('photos') as $photo) {
                if ($photo->isValid()) {
                    $path = $photo->store('community', 'public');
                    CommunityPostImage::create([
                        'post_id' => $post->id,
                        'image_path' => '/storage/'.$path,
                    ]);
                }
            }
        }

        return redirect()->route('farmer.charcha.show', $post)
            ->with('success', 'Your farming discussion has been successfully posted to Krishi Charcha!');
    }

    /**
     * View discussion thread, comments, and images.
     */
    public function show(CommunityPost $post): View
    {
        $post->load(['user.farmerProfile', 'crop', 'images', 'comments.user.farmerProfile']);
        $user = $this->getActiveUser();
        $isLiked = $post->isLikedByUser($user);

        return view('farmer.charcha-show', compact('post', 'user', 'isLiked'));
    }

    /**
     * Toggle like/unlike on a discussion post.
     */
    public function like(Request $request, CommunityPost $post): JsonResponse|RedirectResponse
    {
        $user = $this->getActiveUser();

        $existing = CommunityLike::where('post_id', $post->id)
            ->where('user_id', $user->id)
            ->first();

        if ($existing) {
            $existing->delete();
            $post->decrement('likes_count');
            $liked = false;
        } else {
            CommunityLike::create([
                'post_id' => $post->id,
                'user_id' => $user->id,
            ]);
            $post->increment('likes_count');
            $liked = true;
        }

        $post->refresh();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'liked' => $liked,
                'likes_count' => $post->likes_count,
            ]);
        }

        return back();
    }

    /**
     * Add a comment or expert answer to a discussion.
     */
    public function comment(Request $request, CommunityPost $post): RedirectResponse
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'content' => 'required|string|min:2|max:2000',
        ]);

        $isExpert = $user->hasRole('admin') || str_contains(strtolower($user->name), 'expert');

        CommunityComment::create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'content' => $validated['content'],
            'is_expert_response' => $isExpert,
            'expert_title' => $isExpert ? 'NxtPerson Agri Expert' : null,
        ]);

        $post->increment('comments_count');

        return redirect()->route('farmer.charcha.show', $post)
            ->with('success', 'Your reply has been posted successfully!');
    }

    /**
     * Report an inappropriate discussion.
     */
    public function report(Request $request, CommunityPost $post): RedirectResponse
    {
        $user = $this->getActiveUser();

        $validated = $request->validate([
            'reason' => 'required|string|max:500',
        ]);

        CommunityReport::create([
            'post_id' => $post->id,
            'user_id' => $user->id,
            'reason' => $validated['reason'],
            'status' => 'pending',
        ]);

        return back()->with('success', 'Thank you. This post has been reported for agronomic moderation.');
    }
}
