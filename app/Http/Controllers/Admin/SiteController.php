<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScheduleAssignment;
use App\Models\Site;
use App\Support\WorkWeek;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SiteController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('q'));

        $sites = Site::query()
            ->withCount(['assignments as active_assignments_count' => fn ($q) => $q->where('status', ScheduleAssignment::STATUS_SCHEDULED)])
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q->where('site_name', 'like', "%{$search}%")->orWhere('address', 'like', "%{$search}%")))
            ->when(array_key_exists($request->query('week'), WorkWeek::OPTIONS), fn ($q) => $q->where('work_week', $request->query('week')))
            ->orderBy('site_name')
            ->paginate(25)->withQueryString();

        return view('admin.sites.index', ['sites' => $sites]);
    }

    public function create()
    {
        return view('admin.sites.form', ['site' => null]);
    }

    public function store(Request $request)
    {
        $site = Site::create($request->validate($this->rules()));

        return redirect()->route('admin.sites.index')->with('status', "Site {$site->site_name} added.");
    }

    public function edit(Site $site)
    {
        return view('admin.sites.form', ['site' => $site]);
    }

    public function update(Request $request, Site $site)
    {
        $site->update($request->validate($this->rules()));

        return redirect()->route('admin.sites.index')->with('status', "Site {$site->site_name} updated.");
    }

    private function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:100'],
            'contact_phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'work_week' => ['required', Rule::in(array_keys(WorkWeek::OPTIONS))],
        ];
    }
}
