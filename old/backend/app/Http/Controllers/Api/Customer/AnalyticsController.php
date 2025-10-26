<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Api\Customer\BaseController;
use App\Models\Order;
use App\Models\Product;
use App\Models\Post;
use App\Models\Campaign;
use App\Models\Earning;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class AnalyticsController extends BaseController
{
    public function dashboard(Request $request)
    {
        try {
            $user = auth()->user();
            $period = $request->input('period', 'month');
            $startDate = $this->getStartDate($period);

            $data = [
                'overview' => $this->getOverviewStats($user, $startDate),
                'earnings' => $this->getEarningsStats($user, $startDate),
                'engagement' => $this->getEngagementStats($user, $startDate),
                'performance' => $this->getPerformanceStats($user, $startDate)
            ];

            return $this->sendResponse(
                $data,
                'Dashboard analytics retrieved successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error retrieving dashboard analytics: ' . $e->getMessage());
        }
    }

    protected function getOverviewStats($user, $startDate)
    {
        return [
            'total_orders' => $user->orders()->where('created_at', '>=', $startDate)->count(),
            'total_spent' => $user->orders()->where('created_at', '>=', $startDate)->sum('total'),
            'total_earnings' => $user->earnings()->where('created_at', '>=', $startDate)->sum('amount'),
            'total_campaigns' => $user->campaigns()->where('created_at', '>=', $startDate)->count(),
            'total_posts' => $user->posts()->where('created_at', '>=', $startDate)->count(),
            'total_followers' => $user->followers()->count(),
            'total_following' => $user->following()->count()
        ];
    }

    protected function getEarningsStats($user, $startDate)
    {
        $earnings = $user->earnings()
            ->where('created_at', '>=', $startDate)
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(amount) as total')
            )
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return [
            'total' => $earnings->sum('total'),
            'trend' => $earnings->pluck('total', 'date'),
            'by_source' => $user->earnings()
                ->where('created_at', '>=', $startDate)
                ->select('source', DB::raw('SUM(amount) as total'))
                ->groupBy('source')
                ->get()
        ];
    }

    protected function getEngagementStats($user, $startDate)
    {
        return [
            'posts' => [
                'total' => $user->posts()->where('created_at', '>=', $startDate)->count(),
                'likes' => $user->posts()
                    ->where('created_at', '>=', $startDate)
                    ->withCount('likes')
                    ->get()
                    ->sum('likes_count'),
                'comments' => $user->posts()
                    ->where('created_at', '>=', $startDate)
                    ->withCount('comments')
                    ->get()
                    ->sum('comments_count')
            ],
            'campaigns' => [
                'total' => $user->campaigns()->where('created_at', '>=', $startDate)->count(),
                'completed' => $user->campaigns()
                    ->where('created_at', '>=', $startDate)
                    ->where('status', 'completed')
                    ->count(),
                'engagement_rate' => $this->calculateEngagementRate($user, $startDate)
            ]
        ];
    }

    protected function getPerformanceStats($user, $startDate)
    {
        return [
            'orders' => [
                'total' => $user->orders()->where('created_at', '>=', $startDate)->count(),
                'completed' => $user->orders()
                    ->where('created_at', '>=', $startDate)
                    ->where('status', 'completed')
                    ->count(),
                'average_value' => $user->orders()
                    ->where('created_at', '>=', $startDate)
                    ->avg('total')
            ],
            'reviews' => [
                'total' => $user->reviews()->where('created_at', '>=', $startDate)->count(),
                'average_rating' => $user->reviews()
                    ->where('created_at', '>=', $startDate)
                    ->avg('rating')
            ]
        ];
    }

    protected function calculateEngagementRate($user, $startDate)
    {
        $totalFollowers = $user->followers()->count();
        if ($totalFollowers === 0) return 0;

        $totalEngagements = $user->posts()
            ->where('created_at', '>=', $startDate)
            ->withCount(['likes', 'comments'])
            ->get()
            ->sum(function ($post) {
                return $post->likes_count + $post->comments_count;
            });

        return ($totalEngagements / $totalFollowers) * 100;
    }

    public function earningsReport(Request $request)
    {
        try {
            $user = auth()->user();
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            $groupBy = $request->input('group_by', 'day');

            $earnings = $user->earnings()
                ->when($startDate, function ($query) use ($startDate) {
                    $query->where('created_at', '>=', $startDate);
                })
                ->when($endDate, function ($query) use ($endDate) {
                    $query->where('created_at', '<=', $endDate);
                })
                ->select(
                    DB::raw($this->getGroupByClause($groupBy)),
                    DB::raw('SUM(amount) as total'),
                    DB::raw('COUNT(*) as count')
                )
                ->groupBy(DB::raw($this->getGroupByClause($groupBy)))
                ->orderBy(DB::raw($this->getGroupByClause($groupBy)))
                ->get();

            return $this->sendResponse(
                $earnings,
                'Earnings report generated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error generating earnings report: ' . $e->getMessage());
        }
    }

    public function campaignReport(Request $request)
    {
        try {
            $user = auth()->user();
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');

            $campaigns = $user->campaigns()
                ->when($startDate, function ($query) use ($startDate) {
                    $query->where('created_at', '>=', $startDate);
                })
                ->when($endDate, function ($query) use ($endDate) {
                    $query->where('created_at', '<=', $endDate);
                })
                ->with(['brand', 'submissions'])
                ->get()
                ->map(function ($campaign) {
                    return [
                        'id' => $campaign->id,
                        'name' => $campaign->name,
                        'brand' => $campaign->brand->name,
                        'status' => $campaign->status,
                        'budget' => $campaign->budget,
                        'earnings' => $campaign->earnings,
                        'submissions' => $campaign->submissions->count(),
                        'engagement_rate' => $this->calculateCampaignEngagementRate($campaign)
                    ];
                });

            return $this->sendResponse(
                $campaigns,
                'Campaign report generated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error generating campaign report: ' . $e->getMessage());
        }
    }

    public function engagementReport(Request $request)
    {
        try {
            $user = auth()->user();
            $startDate = $request->input('start_date');
            $endDate = $request->input('end_date');
            $groupBy = $request->input('group_by', 'day');

            $engagement = $user->posts()
                ->when($startDate, function ($query) use ($startDate) {
                    $query->where('created_at', '>=', $startDate);
                })
                ->when($endDate, function ($query) use ($endDate) {
                    $query->where('created_at', '<=', $endDate);
                })
                ->withCount(['likes', 'comments'])
                ->get()
                ->groupBy(function ($post) use ($groupBy) {
                    return $post->created_at->format($this->getDateFormat($groupBy));
                })
                ->map(function ($posts) {
                    return [
                        'total_posts' => $posts->count(),
                        'total_likes' => $posts->sum('likes_count'),
                        'total_comments' => $posts->sum('comments_count'),
                        'average_engagement' => $posts->avg(function ($post) {
                            return $post->likes_count + $post->comments_count;
                        })
                    ];
                });

            return $this->sendResponse(
                $engagement,
                'Engagement report generated successfully'
            );
        } catch (\Exception $e) {
            return $this->sendServerError('Error generating engagement report: ' . $e->getMessage());
        }
    }

    protected function getStartDate($period)
    {
        return match ($period) {
            'week' => Carbon::now()->subWeek(),
            'month' => Carbon::now()->subMonth(),
            'year' => Carbon::now()->subYear(),
            default => Carbon::now()->subMonth()
        };
    }

    protected function getGroupByClause($groupBy)
    {
        return match ($groupBy) {
            'day' => 'DATE(created_at)',
            'week' => 'YEARWEEK(created_at)',
            'month' => 'DATE_FORMAT(created_at, "%Y-%m")',
            'year' => 'YEAR(created_at)',
            default => 'DATE(created_at)'
        };
    }

    protected function getDateFormat($groupBy)
    {
        return match ($groupBy) {
            'day' => 'Y-m-d',
            'week' => 'Y-W',
            'month' => 'Y-m',
            'year' => 'Y',
            default => 'Y-m-d'
        };
    }

    protected function calculateCampaignEngagementRate($campaign)
    {
        $totalSubmissions = $campaign->submissions->count();
        if ($totalSubmissions === 0) return 0;

        $totalEngagements = $campaign->submissions->sum(function ($submission) {
            return $submission->likes_count + $submission->comments_count;
        });

        return ($totalEngagements / $totalSubmissions) * 100;
    }
} 