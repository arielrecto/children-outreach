<?php

namespace App\Modules\Booths\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Booths\Models\Booth;
use App\Modules\Booths\Models\BoothItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class BoothItemController extends Controller
{
    public function store(Request $request, Booth $booth): RedirectResponse
    {
        abort_unless($booth->canBeRunBy($request->user()), 403);

        $booth->items()->create($request->validate([
            'name' => ['required', 'string', 'max:100'],
            'points' => ['required', 'integer', 'min:1', 'max:'.config()->integer('outreach.max_points_per_scan')],
        ]));

        return back();
    }

    public function destroy(Request $request, Booth $booth, BoothItem $item): RedirectResponse
    {
        abort_unless($booth->canBeRunBy($request->user()), 403);

        $item->delete();

        return back();
    }
}
