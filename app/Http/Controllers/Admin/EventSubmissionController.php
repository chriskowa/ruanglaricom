<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\EventSubmission;
use App\Models\Notification;
use App\Models\User;
use App\Models\UserAchievement;
use App\Mail\EventSubmissionRejectedMail;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class EventSubmissionController extends Controller
{
    public function index(Request $request)
    {
        $query = EventSubmission::query()->with(['city', 'raceType', 'reviewer']);

        $status = $request->input('status', 'pending');
        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($request->filled('search')) {
            $s = trim((string) $request->input('search'));
            $query->where(function ($q) use ($s) {
                $q->where('event_name', 'like', "%{$s}%")
                    ->orWhere('location_name', 'like', "%{$s}%")
                    ->orWhere('contributor_email', 'like', "%{$s}%");
            });
        }

        $submissions = $query->orderBy('id', 'desc')->paginate(20)->appends($request->only('status', 'search'));

        return view('admin.event-submissions.index', [
            'submissions' => $submissions,
            'status' => $status,
            'search' => $request->input('search'),
        ]);
    }

    public function show(EventSubmission $submission)
    {
        $submission->load(['city', 'raceType', 'reviewer']);

        return view('admin.event-submissions.show', [
            'submission' => $submission,
        ]);
    }

    public function approve(Request $request, EventSubmission $submission)
    {
        if ($submission->status !== 'pending') {
            return redirect()->route('admin.event-submissions.show', $submission)->with('error', 'Submission sudah diproses.');
        }

        $request->validate([
            'review_note' => 'nullable|string|max:2000',
            'publish' => 'nullable|boolean',
        ]);

        $startAt = Carbon::parse($submission->event_date);
        if (! empty($submission->start_time)) {
            $startAt->setTimeFromTimeString((string) $submission->start_time);
        }

        $slug = $this->uniqueSlug($submission->event_name);

        $event = Event::create([
            'user_id' => auth()->id() ?? 1,
            'name' => $submission->event_name,
            'slug' => $slug,
            'short_description' => $submission->notes,
            'full_description' => $submission->notes,
            'start_at' => $startAt,
            'city_id' => $submission->city_id,
            'location_name' => $submission->location_name,
            'location_address' => $submission->location_address,
            'race_type_id' => $submission->race_type_id,
            'hero_image_url' => $submission->banner, // Map banner to hero_image_url
            'external_registration_link' => $submission->registration_link,
            'social_media_link' => $submission->social_media_link,
            'organizer_name' => $submission->organizer_name,
            'organizer_contact' => $submission->organizer_contact,
            'contributor_contact' => $submission->contributor_email,
            'event_kind' => 'directory',
            'status' => $request->boolean('publish', true) ? 'published' : 'draft',
            'is_active' => true,
        ]);

        $distanceIds = is_array($submission->race_distance_ids) ? array_values(array_unique($submission->race_distance_ids)) : [];
        if ($distanceIds) {
            $event->raceDistances()->sync($distanceIds);
        }

        $awardedPoints = 0;
        $submitter = $submission->user_id
            ? User::find($submission->user_id)
            : ($submission->contributor_email ? User::where('email', $submission->contributor_email)->first() : null);

        if ($submitter && (int) ($submission->points_awarded ?? 0) === 0) {
            $todayRewardCount = UserAchievement::where('user_id', $submitter->id)
                ->where('activity_type', 'submit_event')
                ->whereDate('created_at', now()->toDateString())
                ->count();

            $pointCfg = \App\Models\PointRedemption::config();
            if ($pointCfg['submit_event'] > 0 && \App\Models\PointRedemption::withinDailyLimit($pointCfg['submit_event_daily_limit'], $todayRewardCount)) {
                $awardedPoints = $pointCfg['submit_event'];
                $submitter->addPoints($awardedPoints);
                UserAchievement::create([
                    'user_id' => $submitter->id,
                    'activity_type' => 'submit_event',
                    'points' => $awardedPoints,
                    'reference_id' => (string) $submission->id,
                ]);
            }

            Notification::create([
                'user_id' => $submitter->id,
                'type' => 'event_submission',
                'title' => 'Event Disetujui!',
                'message' => $awardedPoints > 0
                    ? 'Event "'.$submission->event_name.'" telah disetujui dan tampil di Jadwal Lari. Anda mendapatkan +'.$awardedPoints.' poin runner (Rp '.number_format($awardedPoints * $pointCfg['rate_idr'], 0, ',', '.').').'
                    : 'Event "'.$submission->event_name.'" telah disetujui dan tampil di Jadwal Lari.',
                'reference_type' => EventSubmission::class,
                'reference_id' => $submission->id,
                'is_read' => false,
            ]);
        }

        $submission->update([
            'status' => 'approved',
            'user_id' => $submission->user_id ?? $submitter?->id,
            'points_awarded' => (int) ($submission->points_awarded ?: $awardedPoints),
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $request->input('review_note'),
        ]);

        return redirect()->route('admin.event-submissions.index')->with('success', 'Submission disetujui dan event dibuat.');
    }

    public function reject(Request $request, EventSubmission $submission)
    {
        if ($submission->status !== 'pending') {
            return redirect()->route('admin.event-submissions.show', $submission)->with('error', 'Submission sudah diproses.');
        }

        $request->validate([
            'review_note' => 'required|string|max:2000',
        ]);

        $deductPoints = (int) ($submission->points_awarded ?? 0);
        if ($submission->user_id && $deductPoints > 0) {
            $submitter = \App\Models\User::find($submission->user_id);
            if ($submitter) {
                $actualDeduct = min((int) $submitter->run_points, $deductPoints);
                if ($actualDeduct > 0) {
                    $submitter->decrement('run_points', $actualDeduct);
                }
            }
            \App\Models\UserAchievement::where('user_id', $submission->user_id)
                ->where('activity_type', 'submit_event')
                ->where('reference_id', (string) $submission->id)
                ->delete();
        }

        $submission->update([
            'status' => 'rejected',
            'points_awarded' => 0,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'review_note' => $request->input('review_note'),
        ]);

        if (!empty($submission->contributor_email)) {
            try {
                Mail::to($submission->contributor_email)->send(
                    new EventSubmissionRejectedMail($submission)
                );
            } catch (\Throwable $e) {
                Log::error('Gagal mengirim email penolakan event submission: ' . $e->getMessage());
            }
        }

        return redirect()->route('admin.event-submissions.index')->with('success', 'Submission ditolak dan email pemberitahuan telah dikirim ke pengaju.');
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name);
        $slug = $base !== '' ? $base : Str::random(10);
        $i = 2;
        while (Event::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
