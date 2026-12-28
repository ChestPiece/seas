<?php

namespace App\Http\Controllers\Teacher;

use App\Models\Section;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;

trait PicksSection
{
    /** @return array{0: Collection<int, Section>, 1: ?Section} own sections and the one chosen by ?section= */
    protected function sections(Request $request): array
    {
        if ($id = $request->integer('section')) {
            Gate::authorize('manage', Section::findOrFail($id));
        }
        $sections = $request->user()->teacher->sections()->with('course', 'semester')->get()
            ->sortByDesc(fn ($s) => [$s->semester->is_active, $s->semester->start_date, -$s->id])->values();

        return [$sections, $id ? $sections->firstWhere('id', $id) : $sections->first()];
    }
}
