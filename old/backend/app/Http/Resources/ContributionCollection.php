<?php

namespace App\Http\Resources;

use Illuminate\Http\Resources\Json\ResourceCollection;

class ContributionCollection extends ResourceCollection
{
    public function toArray($request)
    {
        return [
            'data' => $this->collection,
            'meta' => [
                'total' => $this->total(),
                'per_page' => $this->perPage(),
                'current_page' => $this->currentPage(),
                'last_page' => $this->lastPage(),
                'from' => $this->firstItem(),
                'to' => $this->lastItem(),
                'path' => $this->path(),
                'first_page_url' => $this->url(1),
                'last_page_url' => $this->url($this->lastPage()),
                'next_page_url' => $this->nextPageUrl(),
                'prev_page_url' => $this->previousPageUrl(),
            ],
            'links' => [
                'self' => $this->url($this->currentPage()),
                'first' => $this->url(1),
                'last' => $this->url($this->lastPage()),
                'next' => $this->nextPageUrl(),
                'prev' => $this->previousPageUrl(),
            ],
        ];
    }

    public function with($request)
    {
        return [
            'meta' => [
                'total_contributions' => $this->collection->count(),
                'total_amount' => $this->collection->sum('amount'),
                'average_amount' => $this->collection->avg('amount'),
                'pending_contributions' => $this->collection->where('status', 'pending')->count(),
                'completed_contributions' => $this->collection->where('status', 'completed')->count(),
                'failed_contributions' => $this->collection->where('status', 'failed')->count(),
                'refunded_contributions' => $this->collection->where('status', 'refunded')->count(),
                'by_type' => $this->getStatsByType(),
                'by_payment_method' => $this->getStatsByPaymentMethod(),
                'by_status' => $this->getStatsByStatus(),
            ],
        ];
    }

    protected function getStatsByType()
    {
        return $this->collection->groupBy('type')
            ->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('amount'),
                    'average_amount' => $group->avg('amount'),
                ];
            });
    }

    protected function getStatsByPaymentMethod()
    {
        return $this->collection->groupBy('payment_method')
            ->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('amount'),
                    'average_amount' => $group->avg('amount'),
                ];
            });
    }

    protected function getStatsByStatus()
    {
        return $this->collection->groupBy('status')
            ->map(function ($group) {
                return [
                    'count' => $group->count(),
                    'total_amount' => $group->sum('amount'),
                    'average_amount' => $group->avg('amount'),
                ];
            });
    }
} 