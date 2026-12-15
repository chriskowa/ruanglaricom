<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Challenge;
use App\Models\ChallengeClueSubmission;
use App\Models\ChallengeParticipant;
use App\Models\ChallengeSponsor;
use App\Services\ChallengeDepositService;
use App\Services\ChallengeStravaSyncService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ChallengeManagementController extends Controller
{
    public function __construct(
        protected ChallengeDepositService $depositService,
        protected ChallengeStravaSyncService $syncService
    ) {}

    public function index(Request $request)
    {
        $status = trim((string) $request->query('status', ''));
        $search = trim((string) $request->query('q', ''));

        $challenges = Challenge::query()
            ->withCount(['sponsors'])
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($search !== '', fn ($q) => $q->where('title', 'like', '%'.$search.'%'))
            ->latest('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.challenges.index', compact('challenges', 'status', 'search'));
    }

    public function create()
    {
        $challenge = new Challenge([
            'type' => Challenge::TYPE_DISTANCE,
            'target_value' => 20,
            'min_daily_distance_km' => 2,
            'deposit_amount' => 15000,
            'status' => Challenge::STATUS_DRAFT,
            'start_date' => now()->addDays(2)->startOfHour(),
            'end_date' => now()->addDays(16)->endOfDay(),
        ]);

        return view('admin.challenges.form', compact('challenge'));
    }

    public function uploadImage(Request $request)
    {
        $validated = $request->validate([
            'file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,svg', 'max:4096'],
            'folder' => ['nullable', 'in:covers,sponsors,gallery,rewards,testimonials'],
        ]);

        $folder = $validated['folder'] ?? 'covers';
        $path = $request->file('file')->store('challenges/'.$folder, 'public');

        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => asset('storage/'.$path),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validateChallenge($request);
        $data['slug'] = Challenge::generateUniqueSlug($data['slug'] ?: $data['title']);
        $data['created_by'] = auth()->id();

        if ($request->hasFile('cover_image')) {
            $data['cover_image_url'] = $request->file('cover_image')->store('challenges/covers', 'public');
        }

        $challenge = Challenge::create($data);
        if ($challenge->is_featured) {
            Challenge::query()->where('id', '!=', $challenge->id)->where('is_featured', true)->update(['is_featured' => false]);
        }
        $this->depositService->invalidateChallengeCache($challenge);

        return redirect()
            ->route('admin.challenges.edit', $challenge)
            ->with('success', 'Challenge berhasil dibuat. Kamu bisa menambahkan sponsor atau langsung mempublikasikannya.');
    }

    public function edit(Challenge $challenge)
    {
        $challenge->load('sponsors');

        return view('admin.challenges.form', compact('challenge'));
    }

    public function update(Request $request, Challenge $challenge)
    {
        $data = $this->validateChallenge($request, $challenge->id);
        $data['slug'] = Challenge::generateUniqueSlug($data['slug'] ?: $data['title'], $challenge->id);

        if ($request->hasFile('cover_image')) {
            if ($challenge->cover_image_url && ! str_starts_with($challenge->cover_image_url, 'http')) {
                Storage::disk('public')->delete($challenge->cover_image_url);
            }
            $data['cover_image_url'] = $request->file('cover_image')->store('challenges/covers', 'public');
        }

        $challenge->update($data);
        if ($challenge->is_featured) {
            Challenge::query()->where('id', '!=', $challenge->id)->where('is_featured', true)->update(['is_featured' => false]);
        }
        $this->depositService->invalidateChallengeCache($challenge);

        return redirect()
            ->route('admin.challenges.edit', $challenge)
            ->with('success', 'Challenge berhasil diperbarui.');
    }

    public function destroy(Challenge $challenge)
    {
        if ($challenge->participants()->where('deposit_status', ChallengeParticipant::DEPOSIT_HELD)->exists()) {
            return back()->with('error', 'Challenge masih memiliki deposit peserta yang ditahan (held). Refund atau selesaikan terlebih dahulu.');
        }

        $this->depositService->invalidateChallengeCache($challenge);
        $challenge->delete();

        return redirect()->route('admin.challenges.index')->with('success', 'Challenge berhasil dihapus.');
    }

    public function storeSponsor(Request $request, Challenge $challenge)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'tier' => ['required', 'in:utama,pendukung,mitra'],
            'website_url' => ['nullable', 'url', 'max:450'],
            'logo_url' => ['nullable', 'url', 'max:450'],
            'logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]);

        $logoUrl = $validated['logo_url'] ?? null;
        if ($request->hasFile('logo_file')) {
            $logoUrl = $request->file('logo_file')->store('challenges/sponsors', 'public');
        }

        $challenge->sponsors()->create([
            'name' => $validated['name'],
            'tier' => $validated['tier'],
            'website_url' => $validated['website_url'] ?? null,
            'logo_url' => $logoUrl,
            'sort_order' => (int) ($validated['sort_order'] ?? 0),
        ]);

        $this->depositService->invalidateChallengeCache($challenge);

        return back()->with('success', 'Sponsor berhasil ditambahkan.');
    }

    public function destroySponsor(Challenge $challenge, ChallengeSponsor $sponsor)
    {
        if ((int) $sponsor->challenge_id !== (int) $challenge->id) {
            abort(404);
        }

        if ($sponsor->logo_url && ! str_starts_with($sponsor->logo_url, 'http')) {
            Storage::disk('public')->delete($sponsor->logo_url);
        }

        $sponsor->delete();
        $this->depositService->invalidateChallengeCache($challenge);

        return back()->with('success', 'Sponsor berhasil dihapus.');
    }

    public function participants(Request $request, Challenge $challenge)
    {
        $status = trim((string) $request->query('status', ''));
        $depositStatus = trim((string) $request->query('deposit_status', ''));
        $search = trim((string) $request->query('q', ''));

        $participants = ChallengeParticipant::query()
            ->with(['user:id,name,email,phone,avatar,strava_id', 'clueSubmissions'])
            ->where('challenge_id', $challenge->id)
            ->when($status !== '', fn ($q) => $q->where('status', $status))
            ->when($depositStatus !== '', fn ($q) => $q->where('deposit_status', $depositStatus))
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('user', function ($u) use ($search) {
                    $u->where('name', 'like', '%'.$search.'%')
                        ->orWhere('email', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->orderByRaw('CASE WHEN final_rank IS NULL THEN 999999 ELSE final_rank END ASC')
            ->orderByDesc('progress_value')
            ->paginate(25)
            ->withQueryString();

        $summary = [
            'total' => ChallengeParticipant::where('challenge_id', $challenge->id)->count(),
            'completed' => ChallengeParticipant::where('challenge_id', $challenge->id)->where('status', ChallengeParticipant::STATUS_COMPLETED)->count(),
            'held' => ChallengeParticipant::where('challenge_id', $challenge->id)->where('deposit_status', ChallengeParticipant::DEPOSIT_HELD)->count(),
            'refunded' => ChallengeParticipant::where('challenge_id', $challenge->id)->where('deposit_status', ChallengeParticipant::DEPOSIT_REFUNDED)->count(),
            'forfeited' => ChallengeParticipant::where('challenge_id', $challenge->id)->where('deposit_status', ChallengeParticipant::DEPOSIT_FORFEITED)->count(),
            'pending_clues' => ChallengeClueSubmission::whereHas('participant', fn ($q) => $q->where('challenge_id', $challenge->id))
                ->where('status', ChallengeClueSubmission::STATUS_PENDING)
                ->count(),
        ];

        $pendingClues = $challenge->type === Challenge::TYPE_CLUE_HUNT
            ? ChallengeClueSubmission::query()
                ->with(['participant.user:id,name,email'])
                ->whereHas('participant', fn ($q) => $q->where('challenge_id', $challenge->id))
                ->orderByRaw("FIELD(status, 'pending', 'approved', 'rejected')")
                ->orderByDesc('submitted_at')
                ->limit(50)
                ->get()
            : collect();

        return view('admin.challenges.participants', compact(
            'challenge',
            'participants',
            'summary',
            'pendingClues',
            'status',
            'depositStatus',
            'search'
        ));
    }

    public function verifyAndRefund(Request $request, Challenge $challenge, ChallengeParticipant $participant)
    {
        if ((int) $participant->challenge_id !== (int) $challenge->id) {
            abort(404);
        }

        $refunded = $this->depositService->refundDeposit($participant, auth()->id(), false);
        $this->syncService->recalculateLeaderboard($challenge);

        if (! $refunded) {
            return back()->with('error', 'Deposit tidak bisa direfund (sudah direfund, hangus, atau peserta didiskualifikasi).');
        }

        return back()->with('success', 'Peserta diverifikasi selesai dan deposit berhasil dikembalikan ke dompet.');
    }

    public function disqualify(Request $request, Challenge $challenge, ChallengeParticipant $participant)
    {
        if ((int) $participant->challenge_id !== (int) $challenge->id) {
            abort(404);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:450'],
        ]);

        $this->depositService->forfeitDeposit($participant, auth()->id(), $validated['reason'] ?? null);
        $this->syncService->recalculateLeaderboard($challenge);

        return back()->with('success', 'Peserta didiskualifikasi dan deposit dinyatakan hangus.');
    }

    public function reviewClue(Request $request, Challenge $challenge, ChallengeClueSubmission $submission)
    {
        $submission->load('participant');
        if (! $submission->participant || (int) $submission->participant->challenge_id !== (int) $challenge->id) {
            abort(404);
        }

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'rejection_reason' => ['nullable', 'string', 'max:450'],
        ]);

        $submission->update([
            'status' => $validated['action'] === 'approve'
                ? ChallengeClueSubmission::STATUS_APPROVED
                : ChallengeClueSubmission::STATUS_REJECTED,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => $validated['action'] === 'reject' ? ($validated['rejection_reason'] ?? 'Bukti belum sesuai ketentuan.') : null,
        ]);

        $this->syncService->evaluateClueHuntProgress($submission->participant);
        $this->syncService->recalculateLeaderboard($challenge);

        return back()->with('success', $validated['action'] === 'approve' ? 'Clue disetujui dan progress peserta diperbarui.' : 'Clue ditolak.');
    }

    public function exportCsv(Challenge $challenge)
    {
        $filename = 'challenge-'.$challenge->slug.'-peserta-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($challenge) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, [
                'Rank',
                'Nama Runner',
                'Email',
                'No HP',
                'Status Partisipasi',
                'Progress',
                'Target',
                'Pace / Hasil',
                'Deposit (Rp)',
                'Status Deposit',
                'Waktu Join',
                'Waktu Verifikasi',
            ]);

            ChallengeParticipant::query()
                ->with(['user:id,name,email,phone'])
                ->where('challenge_id', $challenge->id)
                ->orderByRaw('CASE WHEN final_rank IS NULL THEN 999999 ELSE final_rank END ASC')
                ->orderByDesc('progress_value')
                ->chunk(200, function ($rows) use ($out, $challenge) {
                    foreach ($rows as $p) {
                        $p->setRelation('challenge', $challenge);
                        fputcsv($out, [
                            $p->final_rank ?: '-',
                            $p->user?->name ?? '-',
                            $p->user?->email ?? '-',
                            $p->user?->phone ?? '-',
                            $p->status,
                            $p->progress_value,
                            $challenge->target_value,
                            $p->formatted_pace ?: ($p->final_result['completion_time_formatted'] ?? '-'),
                            $p->deposit_amount_paid,
                            $p->deposit_status,
                            $p->joined_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s'),
                            $p->verified_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i:s') ?: '-',
                        ]);
                    }
                });

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    private function validateChallenge(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'slug' => ['nullable', 'string', 'max:160'],
            'tagline' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string'],
            'terms_and_conditions' => ['nullable', 'string'],
            'cover_image_url' => ['nullable', 'string', 'max:500'],
            'cover_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'type' => ['required', 'in:distance,clue_hunt,streak'],
            'target_value' => ['required', 'numeric', 'min:1', 'max:10000'],
            'min_daily_distance_km' => ['nullable', 'numeric', 'min:0.1', 'max:100'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after:start_date'],
            'deposit_amount' => ['required', 'integer', 'min:0', 'max:10000000'],
            'auto_refund_on_complete' => ['nullable', 'boolean'],
            'refund_policy_note' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'in:draft,upcoming,active,finished,closed'],
            'is_featured' => ['nullable', 'boolean'],
            'is_join_open_override' => ['nullable', 'boolean'],
            'prize_pool_total' => ['nullable', 'integer', 'min:0'],
            'prize_ranks' => ['nullable', 'array'],
            'prize_ranks.*' => ['nullable', 'integer', 'min:1', 'max:100'],
            'prize_labels' => ['nullable', 'array'],
            'prize_labels.*' => ['nullable', 'string', 'max:100'],
            'prize_amounts' => ['nullable', 'array'],
            'prize_amounts.*' => ['nullable', 'integer', 'min:0'],
            'landing' => ['nullable', 'array'],
            'landing.hero_kicker' => ['nullable', 'string', 'max:120'],
            'landing.hero_accent_line' => ['nullable', 'string', 'max:120'],
            'landing.overview_summary' => ['nullable', 'string', 'max:1000'],
            'landing.overview_video_url' => ['nullable', 'url', 'max:450'],
            'landing.contact_whatsapp' => ['nullable', 'string', 'max:250'],
            'landing.journey_steps' => ['nullable', 'array', 'max:8'],
            'landing.reward_items' => ['nullable', 'array', 'max:6'],
            'landing.gallery_items' => ['nullable', 'array', 'max:8'],
            'landing.benefits' => ['nullable', 'array', 'max:6'],
            'landing.testimonials' => ['nullable', 'array', 'max:8'],
            'landing.faqs' => ['nullable', 'array', 'max:12'],
        ]);

        $distribution = [];
        $ranks = $request->input('prize_ranks', []);
        $labels = $request->input('prize_labels', []);
        $amounts = $request->input('prize_amounts', []);

        foreach ($ranks as $i => $rankVal) {
            $amt = isset($amounts[$i]) ? (int) $amounts[$i] : 0;
            $lbl = trim((string) ($labels[$i] ?? ''));
            if ($amt <= 0 && $lbl === '') {
                continue;
            }
            $distribution[] = [
                'rank' => max(1, (int) ($rankVal ?: ($i + 1))),
                'label' => $lbl !== '' ? $lbl : ('Juara '.($rankVal ?: ($i + 1))),
                'amount' => $amt,
            ];
        }

        $computedPool = array_sum(array_column($distribution, 'amount'));
        $prizePool = (int) ($validated['prize_pool_total'] ?? 0);
        if ($prizePool <= 0 && $computedPool > 0) {
            $prizePool = $computedPool;
        }

        $landingData = $this->sanitizeLandingData($request->input('landing', []));

        return [
            'title' => $validated['title'],
            'slug' => $validated['slug'] ?? null,
            'tagline' => $validated['tagline'] ?? null,
            'description' => $validated['description'] ?? null,
            'terms_and_conditions' => $validated['terms_and_conditions'] ?? null,
            'cover_image_url' => $validated['cover_image_url'] ?? null,
            'type' => $validated['type'],
            'target_value' => (float) $validated['target_value'],
            'min_daily_distance_km' => (float) ($validated['min_daily_distance_km'] ?? 1.0),
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'deposit_amount' => (int) $validated['deposit_amount'],
            'auto_refund_on_complete' => $request->boolean('auto_refund_on_complete'),
            'refund_policy_note' => $validated['refund_policy_note'] ?? null,
            'status' => $validated['status'],
            'is_featured' => $request->boolean('is_featured'),
            'is_join_open_override' => $request->boolean('is_join_open_override'),
            'prize_pool_total' => $prizePool,
            'prize_distribution' => ! empty($distribution) ? $distribution : null,
            'landing_data' => $landingData,
        ];
    }

    private function sanitizeLandingData(mixed $raw): array
    {
        $in = is_array($raw) ? $raw : [];

        $cleanText = static fn (mixed $v, int $max = 300): string => mb_substr(trim((string) $v), 0, $max);

        $journey = [];
        foreach (is_array($in['journey_steps'] ?? null) ? $in['journey_steps'] : [] as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = $cleanText($row['title'] ?? '', 120);
            $desc = $cleanText($row['description'] ?? '', 360);
            if ($title === '' && $desc === '') {
                continue;
            }
            $journey[] = [
                'index' => $cleanText($row['index'] ?? '', 40) ?: sprintf('%02d / FASE %d', $idx + 1, $idx + 1),
                'title' => $title,
                'description' => $desc,
                'meta' => $cleanText($row['meta'] ?? '', 100),
            ];
        }

        $allowedVisuals = ['medal', 'certificate', 'badge', 'draw', 'image'];
        $rewards = [];
        foreach (is_array($in['reward_items'] ?? null) ? $in['reward_items'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = $cleanText($row['title'] ?? '', 120);
            $desc = $cleanText($row['description'] ?? '', 320);
            if ($title === '' && $desc === '') {
                continue;
            }
            $visual = $cleanText($row['visual'] ?? 'badge', 20);
            $rewards[] = [
                'tag' => $cleanText($row['tag'] ?? '', 80),
                'title' => $title,
                'description' => $desc,
                'visual' => in_array($visual, $allowedVisuals, true) ? $visual : 'badge',
                'image_url' => $cleanText($row['image_url'] ?? '', 500),
            ];
        }

        $gallery = [];
        foreach (is_array($in['gallery_items'] ?? null) ? $in['gallery_items'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $imgUrl = $cleanText($row['image_url'] ?? '', 500);
            if ($imgUrl === '') {
                continue;
            }
            $gallery[] = [
                'image_url' => $imgUrl,
                'title' => $cleanText($row['title'] ?? '', 120) ?: 'Momen RuangLari',
                'subtitle' => $cleanText($row['subtitle'] ?? '', 120) ?: 'Komunitas / Challenge',
            ];
        }

        $allowedIcons = ['consistency', 'fitness', 'accountable', 'community'];
        $benefits = [];
        foreach (is_array($in['benefits'] ?? null) ? $in['benefits'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $title = $cleanText($row['title'] ?? '', 100);
            $desc = $cleanText($row['description'] ?? '', 280);
            if ($title === '' && $desc === '') {
                continue;
            }
            $icon = $cleanText($row['icon'] ?? 'consistency', 30);
            $benefits[] = [
                'icon' => in_array($icon, $allowedIcons, true) ? $icon : 'consistency',
                'title' => $title,
                'description' => $desc,
            ];
        }

        $testimonials = [];
        foreach (is_array($in['testimonials'] ?? null) ? $in['testimonials'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $quote = $cleanText($row['quote'] ?? '', 420);
            if ($quote === '') {
                continue;
            }
            $testimonials[] = [
                'quote' => $quote,
                'name' => $cleanText($row['name'] ?? '', 100) ?: 'Runner RuangLari',
                'meta' => $cleanText($row['meta'] ?? '', 120),
                'avatar_url' => $cleanText($row['avatar_url'] ?? '', 500),
            ];
        }

        $faqs = [];
        foreach (is_array($in['faqs'] ?? null) ? $in['faqs'] : [] as $row) {
            if (! is_array($row)) {
                continue;
            }
            $q = $cleanText($row['question'] ?? '', 240);
            $a = $cleanText($row['answer'] ?? '', 1200);
            if ($q === '' || $a === '') {
                continue;
            }
            $faqs[] = [
                'question' => $q,
                'answer' => $a,
            ];
        }

        return [
            'hero_kicker' => $cleanText($in['hero_kicker'] ?? '', 120),
            'hero_accent_line' => $cleanText($in['hero_accent_line'] ?? '', 120),
            'overview_summary' => $cleanText($in['overview_summary'] ?? '', 1000),
            'overview_video_url' => $cleanText($in['overview_video_url'] ?? '', 450),
            'contact_whatsapp' => $cleanText($in['contact_whatsapp'] ?? '', 250),
            'journey_steps' => $journey,
            'reward_items' => $rewards,
            'gallery_items' => $gallery,
            'benefits' => $benefits,
            'testimonials' => $testimonials,
            'faqs' => $faqs,
        ];
    }
}
