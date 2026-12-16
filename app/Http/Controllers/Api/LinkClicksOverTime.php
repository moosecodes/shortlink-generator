<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ClicksOverTime;
use App\Models\Shortlink;
use Exception;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class LinkClicksOverTime extends Controller
{
    public function index(Request $request, $id)
    {
        try {
            $shortlink = Shortlink::ownedBy($request->user())
                ->where('id', $id)
                ->firstOrFail();

            return response()->json($this->chartData($shortlink));
        } catch (ModelNotFoundException $e) {
            return response()->json(['error' => 'Shortlink not found'], 404);
        } catch (Exception $e) {
            Log::error('Error fetching clicks data: ' . $e->getMessage());
            return response()->json(['error' => 'An unexpected error occurred.'], 500);
        }
    }

    /**
     * Build chart data for a shortlink. Callers must check ownership first.
     */
    public function chartData(Shortlink $shortlink): array
    {
        $clicks = $this->getClicksByShortlinkId($shortlink->id);

        return $this->prepareResponse($this->aggregateClicksByDay($clicks));
    }

    private function getClicksByShortlinkId($id)
    {
        return ClicksOverTime::where('shortlink_id', $id)->get();
    }

    private function aggregateClicksByDay($clicks)
    {
        return $clicks->groupBy(function ($click) {
            return $click->created_at->format('Y-m-d');
        })->map(function ($group) {
            return $group->count();
        });
    }

    private function prepareResponse($aggregatedData)
    {
        // Sort the aggregated data by keys (dates)
        $sortedAggregatedData = $aggregatedData->sortKeys();

        $labels = $sortedAggregatedData->keys()->toArray(); // Extract the dates as labels
        $data = $sortedAggregatedData->values()->toArray(); // Extract counts as data points

        return [
            'labels' => $labels,
            'datasets' => [
                [
                    'data' => $data,
                    'label' => 'Clicks Over Time',
                    'backgroundColor' => 'rgba(75, 192, 192, 0.2)',
                    'borderColor' => 'rgba(75, 192, 192, 1)',
                    'borderWidth' => 1,
                ],
            ],
        ];
    }
}
