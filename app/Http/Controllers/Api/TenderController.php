<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TenderResource;
use App\Models\Tender;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TenderController extends Controller
{
    /**
     * Return tenders grouped by category.
     */
    public function index(Request $request): JsonResponse
    {
        $tenders = Tender::query()
            ->when(
                $request->filled('due_date_from') && $request->filled('due_date_to'),
                function (Builder $query) use ($request) {
                    $from = $request->input('due_date_from');
                    $to = $request->input('due_date_to');

                    $query->where(function (Builder $query) use ($from, $to) {
                        $query->where(function (Builder $query) use ($from, $to) {
                            // Purchase and Auction follow the requested due-date range.
                            $query->whereIn('category', ['Purchase', 'Auction'])
                                ->where(function (Builder $query) use ($from, $to) {
                                    $query->where(function (Builder $query) use ($from, $to) {
                                        $query->whereDate('due_date', '>=', $from)
                                            ->whereDate('due_date', '<=', $to);
                                    });

                                    // Current-year lists must also show uploads whose due date is next year.
                                    if ($this->rangeEndsInCurrentYear($to)) {
                                        $query->orWhere(function (Builder $query) use ($from, $to) {
                                            $this->applyYearBoundaryFilter($query, $from, $to);
                                        });
                                    }
                                });
                        })->orWhere(function (Builder $query) {
                            // Tender, Quotation, and Pre-Qualification keep the current-year filter.
                            $query->whereNotIn('category', ['Purchase', 'Auction']);
                            $this->applyCurrentYearFilter($query);
                        });
                    });
                },
                function (Builder $query) {
                    $this->applyCurrentYearFilter($query);
                }
            )
            ->orderByDesc('uploaded_date')
            ->orderByDesc('id')
            ->get();

        $grouped = $tenders->groupBy('category')->map(function ($items, $category) {
            return [
                'category' => $category,
                'tenders' => TenderResource::collection($items)->resolve(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $grouped,
        ]);
    }

    /**
     * Show tenders due this year, plus this year's uploads that are due next year.
     */
    private function applyCurrentYearFilter(Builder $query): void
    {
        $currentYear = now()->year;
        $nextYear = $currentYear + 1;

        $query->where(function (Builder $query) use ($currentYear, $nextYear) {
            $query->whereYear('due_date', $currentYear)
                ->orWhere(function (Builder $query) use ($currentYear, $nextYear) {
                    $query->whereYear('uploaded_date', $currentYear)
                        ->whereYear('due_date', $nextYear);
                });
        });
    }

    /**
     * Include uploads inside the requested range whose due date falls after that range.
     */
    private function applyYearBoundaryFilter(Builder $query, string $from, string $to): void
    {
        $query->whereDate('uploaded_date', '>=', $from)
            ->whereDate('uploaded_date', '<=', $to)
            ->whereDate('due_date', '>', $to)
            ->whereYear('due_date', now()->year + 1);
    }

    /**
     * Year-boundary records belong on the current-year list only.
     */
    private function rangeEndsInCurrentYear(string $to): bool
    {
        return (int) date('Y', strtotime($to)) === now()->year;
    }
}
