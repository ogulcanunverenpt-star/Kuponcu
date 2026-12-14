<?php

namespace App\Http\Controllers;

use App\Models\Fixture;
use App\Models\LineupPrediction;
use App\Services\Lineup\LineupPredictionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LineupPredictionController extends Controller
{
    public function store(Request $request, Fixture $fixture, LineupPredictionService $service): RedirectResponse
    {
        $validated = $request->validate([
            'team_id' => ['required', 'integer', 'exists:teams,id'],
            'formation' => ['required', 'string', 'in:'.implode(',', LineupPrediction::FORMATIONS)],
            'players' => ['required', 'array', 'size:'.LineupPrediction::STARTERS],
            'players.*' => ['required', 'integer', 'distinct'],
        ]);

        $team = $fixture->homeTeam->id === (int) $validated['team_id']
            ? $fixture->homeTeam
            : $fixture->awayTeam;

        $service->save($request->user(), $fixture, $team, $validated['formation'], array_map('intval', $validated['players']));

        return redirect()
            ->route('predictions.show', $fixture)
            ->with('success', __('Your starting XI prediction has been saved.'));
    }

    public function comment(Request $request, LineupPrediction $lineupPrediction, LineupPredictionService $service): RedirectResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $service->addComment($request->user(), $lineupPrediction, $validated['body']);

        return redirect()
            ->route('predictions.show', $lineupPrediction->fixture_id)
            ->with('success', __('Comment posted.'));
    }
}
