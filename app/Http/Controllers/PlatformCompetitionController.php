<?php

namespace App\Http\Controllers;

use App\Models\Competition;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

class PlatformCompetitionController extends Controller
{
    public function index()
    {
        Gate::authorize('viewAny', Competition::class);
        $query = Competition::query()->with('creator:id,name')->withCount(['competitionBranches', 'registrations']);
        if ($search = trim((string) request('search'))) {
            $query->where(fn ($q) => $q->where('title', 'like', "%{$search}%")
                ->orWhereHas('creator', fn ($creator) => $creator->where('name', 'like', "%{$search}%")));
        }
        $query->when(request('organizer'), fn ($q, $id) => $q->where('created_by', $id));
        $query->when(request('status'), fn ($q, $status) => $q->where('status', $status));
        $competitions = $query->latest()->paginate(15)->withQueryString();
        $organizers = User::where('role', 'User')->orderBy('name')->get(['id', 'name']);

        return view('platform-admin.competitions.index', compact('competitions', 'organizers'));
    }

    public function show(Competition $competition)
    {
        Gate::authorize('view', $competition);
        $competition->load('creator:id,name')->loadCount(['competitionBranches', 'registrations']);

        return view('platform-admin.competitions.show', compact('competition'));
    }
}
