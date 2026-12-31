<?php

namespace App\Http\Controllers;

use App\Jobs\RunDailyJob;
use App\Models\DailyJob;
use App\Models\Site;
use App\Support\Districts;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DailyController extends Controller
{
    private function own(Site $site): Site
    {
        abort_unless($site->user_id === auth()->id(), 403);

        return $site;
    }

    private function jobs(Site $site)
    {
        foreach (DailyJob::TYPES as $type) {
            DailyJob::firstOrCreate(
                ['site_id' => $site->id, 'type' => $type],
                ['enabled' => false, 'run_time' => DailyJob::DEFAULT_TIMES[$type]]
            );
        }

        return $site->dailyJobs()->get()
            ->sortBy(fn ($j) => array_search($j->type, DailyJob::TYPES))->values();
    }

    public function index(Site $site)
    {
        $this->own($site);

        return view('sites.daily', ['site' => $site, 'jobs' => $this->jobs($site)]);
    }

    public function update(Request $request, Site $site)
    {
        $this->own($site);

        $request->validate([
            'district' => ['nullable', Rule::in(Districts::keys())],
            'jobs.*.time' => ['required', 'date_format:H:i'],
        ]);

        $site->update(['district' => $request->input('district') ?: null]);

        $hm = now('Asia/Dhaka')->format('H:i');

        foreach ($this->jobs($site) as $job) {
            $in = $request->input('jobs.' . $job->type, []);
            $enabled = !empty($in['enabled']);
            $time = $in['time'] ?? $job->run_time;
            $changed = $job->enabled !== $enabled || $job->run_time !== $time;

            $job->enabled = $enabled;
            $job->run_time = $time;

            // সময় পেরিয়ে যাওয়ার পর চালু/বদল করলে সঙ্গে সঙ্গে পোস্ট হবে না, কাল থেকে চলবে
            if ($changed && $time <= $hm) {
                $job->last_run_date = now('Asia/Dhaka')->toDateString();
            }

            $job->save();
        }

        return back()->with('ok', __('Daily posts saved.'));
    }

    // "এখনই টেস্ট পাঠান" বোতাম
    public function run(Site $site, string $type)
    {
        $this->own($site);
        abort_unless(in_array($type, DailyJob::TYPES, true), 404);

        $job = $this->jobs($site)->firstWhere('type', $type);
        $job->update(['last_status' => 'queued', 'last_message' => null, 'progress' => null]);
        RunDailyJob::dispatch($job->id);

        return back()->with('ok', __('The test job was queued.'));
    }
}
