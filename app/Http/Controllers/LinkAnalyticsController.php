<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Shortlink;
use App\Models\Location;
use App\Http\Controllers\Api\LinkClicksOverTime;

class LinkAnalyticsController extends Controller
{
    public function index(Request $request)
    {
        $id = $request->route('shortlink_id');

        $userId = $request->user()->id;

        $shortlink = Shortlink::where('user_id', $userId)
            ->where('id', $id)
            ->firstOrFail();

        $data = $this->getClickData($shortlink);

        $graphData = $this->prepareGraphData($shortlink, $data);

        $locations = Location::where('user_id', $userId)->get();

        return Inertia::render('LinkAnalyticsPage', [
            'graphs' => $graphData,
            'locations' => $locations,
            'shortlink' => $shortlink,
        ]);
    }

    private function getClickData(Shortlink $shortlink): array
    {
        return (new LinkClicksOverTime())->chartData($shortlink);
    }

    private function prepareGraphData(Shortlink $shortlink, array $data)
    {
        return collect([[
            'shortlink_id' => $shortlink->id,
            'shortCode' => $shortlink->short_code,
            'labels' => $data['labels'],
            'datasets' => [
                [
                    'label' => "Clicks ({$shortlink->short_code})",
                    'backgroundColor' => '#f87979',
                    'borderColor' => '#fff',
                    'borderWidth' => 3,
                    'pointRadius' => 4,
                    'lineTension' => 0.1,
                    'data' => $data['datasets'][0]['data'],
                ]
            ],
        ]]);
    }
}
