<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

final class CoachRunningPlan
{
    public function __construct(
        private DanielsRunningService $daniels,
        private CoachFeasibilityService $feasibility,
        private ScreenedRunningPlan $planner,
    ) {}

    public function generate(array $input): array
    {
        $form = validator($input, [
            'start_date' => 'required|date_format:Y-m-d|after_or_equal:today',
            'target_date' => 'required|date_format:Y-m-d|after:start_date',
            'target_distance' => 'required|in:5k,10k,21k,42k',
            'goal_time' => ['required', 'regex:/^(?:\d{1,2}:)?[0-5]?\d:[0-5]\d$/'],
            'current_vdot' => 'required|numeric|between:10,85',
            'weekly_mileage' => 'required|numeric|between:5,200',
            'frequency' => 'required|integer|between:3,6',
            'runner_level' => 'required|in:beginner,intermediate,advanced',
            'long_run_day' => 'required|in:'.implode(',', ScreenedRunningPlan::DAYS),
            'starting_phase' => 'required|in:base,build,peak',
            'intensity_tone' => 'required|in:standard,conservative',
            'include_strength' => 'required|boolean',
            'strength_type' => 'required|in:bodyweight,gym,plyometric,isometric,hybrid',
            'is_tropical' => 'required|boolean',
            'injury_history' => 'required|in:none,previous',
            'quality_preference' => 'required|in:auto,one,easy',
            'screening' => 'required|array:km,usual_days,longest,minutes,long_minutes,days,benchmark,quality_experience,recovery,readiness',
            'screening.km' => 'required|array|list|size:4',
            'screening.km.*' => 'required|numeric|between:0,300',
            'screening.usual_days' => 'required|integer|between:1,7',
            'screening.longest' => 'required|numeric|between:1,100',
            'screening.minutes' => 'required|integer|between:15,180',
            'screening.long_minutes' => 'required|integer|between:20,240',
            'screening.days' => 'required|array|list|min:3|max:7',
            'screening.days.*' => 'required|integer|between:1,7|distinct',
            'screening.quality_experience' => 'required|in:none,regular,twice',
            'screening.benchmark' => 'required|in:recent,old',
            'screening.recovery' => 'required|in:normal,tired',
            'screening.readiness' => 'required|in:ready',
        ], [
            'screening.km.*.required' => 'Isi jarak tiap pekan. Masukkan 0 jika tidak berlari.',
            'screening.readiness.*' => 'Pastikan kesiapan atlet sebelum menyusun program.',
            'start_date.after_or_equal' => 'Tanggal mulai paling awal hari ini.',
            'current_vdot.required' => 'Isi VDOT berdasarkan hasil tes atau lomba atlet.',
        ])->validate();

        $s = $form['screening'];
        $fail = static function (string $field, string $message): never {
            throw ValidationException::withMessages([$field => $message]);
        };
        if (count($s['days']) < $form['frequency'] || !in_array(ScreenedRunningPlan::dayNumber($form['long_run_day']), $s['days'])) {
            $fail('screening.days', 'Pilih cukup hari latihan termasuk hari lari panjang.');
        }
        if ($s['km'][2] + $s['km'][3] <= 0) {
            $fail('screening.km', 'Dua pekan terakhir kosong. Tinjau kesiapan dan susun latihan kembali secara bertahap.');
        }
        $days = (int) Carbon::parse($form['start_date'])->diffInDays(Carbon::parse($form['target_date']), false) + 1;
        $short = ScreenedRunningPlan::readyForShortBlock($form);
        if ($days > 168 || $days < ($short ? 42 : 56)) {
            $fail('target_date', 'Pilih 8 sampai 24 pekan. Blok 6 sampai 7 pekan tersedia bagi atlet 5K yang sudah konsisten.');
        }
        $seconds = 0;
        foreach (explode(':', $form['goal_time']) as $part) $seconds = 60 * $seconds + (int) $part;
        if ($seconds < 300) $fail('goal_time', 'Periksa waktu target, minimal 5 menit.');

        $form['goal_time'] = sprintf('%02d:%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60), $seconds % 60);
        $vdot = (float) $form['current_vdot'];
        $goal = $this->daniels->calculateVDOT($form['goal_time'], $form['target_distance']);
        $weeks = (int) ceil($days / 7);
        $form['aggressiveness'] = $form['intensity_tone'];
        $assessment = $this->feasibility->assess($form + [
            'initial_vdot' => $vdot, 'target_vdot' => $goal, 'weeks' => $weeks,
            'goal_time_sec' => $seconds, 'short_block_ready' => $short,
        ]);
        if ($assessment['feasibility'] === 'INFEASIBLE') {
            $fail('goal_time', $assessment['reason']);
        }
        $paces = $this->daniels->trainingPacesForPlan(
            $vdot, (bool) $form['is_tropical'], $form['target_distance'] === '5k',
            $seconds, $assessment['feasibility'] === 'FEASIBLE'
        );
        $plan = $this->planner->build($form, $paces, $assessment);
        if (!$plan['coaching']['total_km']) $fail('weekly_mileage', 'Belum cukup ruang untuk menyusun sesi. Tinjau waktu dan jarak.');
        if ($form['include_strength'] && !$plan['coaching']['strength_sessions']) {
            $fail('screening.minutes', 'Latihan kekuatan belum muat. Tambah waktu sesi atau sediakan hari lain.');
        }

        $weekly = [];
        foreach ($plan['sessions'] as $i => $session) {
            $plan['sessions'][$i]['title'] = $session['workout_name'];
            $w = $session['week'];
            $weekly[$w] ??= ['week' => $w, 'phase' => $session['phase'], 'km' => 0, 'quality' => 0, 'strength' => 0, 'deload' => $session['is_deload']];
            $weekly[$w]['km'] = round($weekly[$w]['km'] + $session['distance'], 1);
            $weekly[$w]['quality'] += (int) ($session['quality_km'] > 0);
            $weekly[$w]['strength'] += (int) isset($session['strength_minutes']);
        }

        return $plan + [
            'title' => 'Program '.strtoupper($form['target_distance']).' / '.$form['target_date'],
            'start_date' => $form['start_date'], 'target_date' => $form['target_date'],
            'target_distance' => $form['target_distance'], 'goal_time' => $form['goal_time'],
            'weeks' => $weeks, 'weekly' => array_values($weekly), 'paces' => $paces,
            'initial_vdot' => $vdot, 'target_vdot' => round($goal, 2),
            'starting_phase' => $weekly[1]['phase'], 'intensity_tone' => $form['intensity_tone'],
            'difficulty' => $form['runner_level'], 'feasibility' => $assessment['label'],
        ];
    }
}
