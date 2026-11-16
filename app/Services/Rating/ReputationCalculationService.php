<?php

namespace App\Services\Rating;

use App\Models\Rating;
use App\Models\RatingScore;
use Illuminate\Support\Facades\Cache;

class ReputationCalculationService
{
    protected const CACHE_TTL_SECONDS = 3600; // 1 hour

    protected const BAYESIAN_PRIOR_MEAN = 4.0;

    protected const BAYESIAN_PRIOR_WEIGHT = 2.0;

    /**
     * Get or calculate complete reputation breakdown for any target entity.
     *
     * @return array{
     *     target_type: string,
     *     target_id: int,
     *     total_reviews: int,
     *     average_rating: float,
     *     bayesian_score: float,
     *     has_ratings: bool,
     *     distribution: array<int, int>,
     *     percentages: array<int, float>,
     *     categories: array<string, array{name: string, average: float, count: int}>,
     *     recent_reviews: array
     * }
     */
    public function getReputation(string $targetType, int|string $targetId): array
    {
        $cacheKey = $this->getCacheKey($targetType, $targetId);

        return Cache::remember($cacheKey, self::CACHE_TTL_SECONDS, function () use ($targetType, $targetId) {
            return $this->calculateReputation($targetType, $targetId);
        });
    }

    /**
     * Calculate fresh reputation summary without reading from cache.
     */
    public function calculateReputation(string $targetType, int|string $targetId): array
    {
        // Strictly consider published and verified ratings
        $ratingsQuery = Rating::where('target_type', $targetType)
            ->where('target_id', $targetId)
            ->where('status', Rating::STATUS_PUBLISHED);

        $totalReviews = (clone $ratingsQuery)->count();

        if ($totalReviews === 0) {
            return [
                'target_type' => $targetType,
                'target_id' => (int) $targetId,
                'total_reviews' => 0,
                'average_rating' => 0.0,
                'bayesian_score' => 0.0,
                'has_ratings' => false,
                'distribution' => [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0],
                'percentages' => [5 => 0.0, 4 => 0.0, 3 => 0.0, 2 => 0.0, 1 => 0.0],
                'categories' => [],
                'recent_reviews' => [],
            ];
        }

        $sumOverall = (clone $ratingsQuery)->sum('overall_rating');
        $averageRating = round($sumOverall / $totalReviews, 1);

        // Bayesian shrinkage calculation
        $bayesianScore = round(
            ((self::BAYESIAN_PRIOR_WEIGHT * self::BAYESIAN_PRIOR_MEAN) + $sumOverall) / (self::BAYESIAN_PRIOR_WEIGHT + $totalReviews),
            1
        );

        // 1 to 5 Star Distribution
        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $starCounts = (clone $ratingsQuery)
            ->selectRaw('overall_rating, count(*) as count')
            ->groupBy('overall_rating')
            ->pluck('count', 'overall_rating')
            ->toArray();

        foreach ($starCounts as $stars => $cnt) {
            if (isset($distribution[(int) $stars])) {
                $distribution[(int) $stars] = (int) $cnt;
            }
        }

        $percentages = [];
        foreach ($distribution as $star => $count) {
            $percentages[$star] = round(($count / $totalReviews) * 100, 1);
        }

        // Category breakdown scores
        $ratingIds = (clone $ratingsQuery)->pluck('id');
        $categoryScores = RatingScore::whereIn('rating_id', $ratingIds)
            ->join('rating_categories', 'rating_scores.rating_category_id', '=', 'rating_categories.id')
            ->selectRaw('rating_categories.slug, rating_categories.name, AVG(rating_scores.score) as avg_score, COUNT(rating_scores.id) as score_count')
            ->groupBy('rating_categories.slug', 'rating_categories.name')
            ->get();

        $categories = [];
        foreach ($categoryScores as $cs) {
            $categories[$cs->slug] = [
                'name' => $cs->name,
                'average' => round((float) $cs->avg_score, 1),
                'count' => (int) $cs->score_count,
            ];
        }

        // Recent reviews with reviewer name and evidence count
        $recentReviews = (clone $ratingsQuery)
            ->with(['reviewer', 'evidence', 'response.responder', 'scores.category'])
            ->orderBy('published_at', 'desc')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get()
            ->toArray();

        return [
            'target_type' => $targetType,
            'target_id' => (int) $targetId,
            'total_reviews' => $totalReviews,
            'average_rating' => $averageRating,
            'bayesian_score' => $bayesianScore,
            'has_ratings' => true,
            'distribution' => $distribution,
            'percentages' => $percentages,
            'categories' => $categories,
            'recent_reviews' => $recentReviews,
        ];
    }

    /**
     * Clear cached reputation when review status changes or new rating is created.
     */
    public function clearCache(string $targetType, int|string $targetId): void
    {
        Cache::forget($this->getCacheKey($targetType, $targetId));
    }

    protected function getCacheKey(string $targetType, int|string $targetId): string
    {
        $normalizedType = class_basename($targetType);

        return "reputation:{$normalizedType}:{$targetId}";
    }
}
