<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\MasterWorkout;
use App\Models\Program;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ProgramController extends Controller
{
    public function index()
    {
        $programs = Program::where('coach_id', auth()->id())
            ->withCount('enrollments')
            ->latest()
            ->paginate(10);

        return view('coach.programs.index', compact('programs'));
    }

    public function create()
    {
        $cities = City::orderBy('name')->get();
        $masterWorkouts = MasterWorkout::visibleFor(auth()->user())->get()->groupBy('type');

        return view('coach.programs.create', compact('cities', 'masterWorkouts'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'difficulty' => 'required|in:beginner,intermediate,advanced',
            'distance_target' => 'required|in:5k,10k,21k,42k,fm',
            'target_time' => 'nullable|date_format:H:i:s',
            'price' => 'required|numeric|min:0',
            'pricing_model' => 'nullable|in:one_time,hourly,daily,weekly,monthly,custom_package',
            'price_hourly' => 'nullable|numeric|min:0',
            'price_daily' => 'nullable|numeric|min:0',
            'price_weekly' => 'nullable|numeric|min:0',
            'price_monthly' => 'nullable|numeric|min:0',
            'session_quota' => 'nullable|integer|min:1',
            'allow_manual_payment' => 'nullable|boolean',
            'city_id' => 'nullable|exists:cities,id',
            'program_json' => 'required|json',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'duration_weeks' => 'nullable|integer|min:1',
            'is_published' => 'nullable|boolean',
            'is_challenge' => 'nullable|boolean',
        ]);

        $validated['coach_id'] = auth()->id();
        $validated['slug'] = $this->generateUniqueSlug($validated['title']);
        $validated['program_json'] = json_decode($validated['program_json'], true);
        $validated['is_published'] = $request->has('is_published') ? (bool) $request->is_published : false;
        $validated['is_challenge'] = $request->boolean('is_challenge');

        // Handle file uploads
        if ($request->hasFile('thumbnail')) {
            $validated['thumbnail'] = $request->file('thumbnail')->store('programs/thumbnails', 'public');
        }
        if ($request->hasFile('banner')) {
            $validated['banner'] = $request->file('banner')->store('programs/banners', 'public');
        }

        Program::create($validated);

        return redirect()->route('coach.programs.index')
            ->with('success', 'Program berhasil dibuat!');
    }

    public function show(Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        return redirect()->route('programs.show', $program->slug);
    }

    public function printSheet(Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $program->load('coach:id,name');
        $json = is_array($program->program_json) ? $program->program_json : [];
        $sessions = collect($json['sessions'] ?? [])->filter(fn ($s) => is_array($s) && isset($s['day']))->values();
        $matrix = is_array($json['planning_matrix'] ?? null) ? $json['planning_matrix'] : [];

        $durationWeeks = max(1, (int) ($program->duration_weeks ?: ceil(($sessions->max('day') ?? 7) / 7)));
        $matrixWeeks = collect($matrix['weeks'] ?? [])->keyBy(fn ($w) => (int) ($w['week'] ?? 0));
        $maxVolume = (float) ($matrix['max_volume'] ?? 0);

        $testType = (string) ($matrix['test_type'] ?? 'cooper12');
        $computeVcr = static function ($val, string $type): float {
            $raw = trim((string) $val);
            if ($raw === '') {
                return 0.0;
            }
            if ($type === 'cooper12' || $type === 'balke15') {
                $meters = (float) $raw;
                return $meters > 0 ? $meters / ($type === 'cooper12' ? 720 : 900) : 0.0;
            }
            $distMap = ['5k' => 5000, '10k' => 10000, '21k' => 21097.5, '42k' => 42195];
            $parts = array_map('intval', explode(':', $raw));
            $secs = match (count($parts)) {
                3 => $parts[0] * 3600 + $parts[1] * 60 + $parts[2],
                2 => $parts[0] * 60 + $parts[1],
                default => 0,
            };
            return $secs > 0 ? ($distMap[$type] ?? 5000) / $secs : 0.0;
        };

        $testVcr = $computeVcr($matrix['test_value'] ?? '', $testType);
        $targetVcr = $computeVcr($matrix['target_value'] ?? '', $testType);
        $achieveVcr = $computeVcr($matrix['achieve_value'] ?? '', $testType);
        $macroMap = ['BASE' => 1, 'BUILD' => 2, 'PEAK' => 3, 'TAP' => 4];

        $weeks = [];
        for ($w = 1; $w <= $durationWeeks; $w++) {
            $mw = $matrixWeeks->get($w);
            $remaining = $durationWeeks - $w + 1;
            $phase = strtoupper((string) ($mw['phase'] ?? match (true) {
                $remaining <= 2 => 'TAP',
                $w > ceil($durationWeeks * 0.7) => 'PEAK',
                $w > ceil($durationWeeks * 0.35) => 'BUILD',
                default => 'BASE',
            }));
            $pct = isset($mw['pct']) ? (float) $mw['pct'] : null;
            $targetKm = ($maxVolume > 0 && $pct !== null) ? round($maxVolume * $pct / 100, 1) : null;
            $stepVcr = ($testVcr > 0 || $targetVcr > 0)
                ? round(($testVcr ?: $targetVcr) + ((($targetVcr ?: $testVcr) - ($testVcr ?: $targetVcr)) * ($w - 1) / max(1, $durationWeeks - 1)), 2)
                : null;

            $startDay = ($w - 1) * 7 + 1;
            $endDay = $startDay + 6;
            $days = [];
            $buckets = ['RR' => 0.0, 'EN' => 0.0, 'LR' => 0.0, 'TH' => 0.0, 'SP' => 0.0, 'WUCD' => 0.0];
            $strengthCount = 0;

            for ($offset = 0; $offset < 7; $offset++) {
                $absDay = $startDay + $offset;
                $daySessions = $sessions->filter(fn ($s) => (int) $s['day'] === $absDay)->values()->all();
                foreach ($daySessions as $s) {
                    $dist = (float) ($s['distance'] ?? 0);
                    $type = strtolower((string) ($s['type'] ?? ''));
                    $code = strtoupper((string) ($s['session_code'] ?? ''));
                    if ($type === 'strength' || str_contains($code, 'ST')) {
                        $strengthCount++;
                    }
                    $wucd = 0.0;
                    if (! empty($s['advanced_config'])) {
                        $cfg = is_string($s['advanced_config']) ? json_decode($s['advanced_config'], true) : $s['advanced_config'];
                        foreach (['warmup', 'cooldown'] as $blk) {
                            if (! empty($cfg[$blk]['enabled']) && ($cfg[$blk]['by'] ?? '') === 'distance') {
                                $d = (float) ($cfg[$blk]['distance'] ?? 0);
                                $wucd += (($cfg[$blk]['unit'] ?? 'km') === 'm') ? $d / 1000 : $d;
                            }
                        }
                    }
                    $mainDist = max(0.0, $dist - $wucd);
                    $buckets['WUCD'] += $wucd;

                    if ($type === 'recovery_run' || $code === 'RR') $buckets['RR'] += $mainDist;
                    elseif (in_array($type, ['long_run', 'long_run_quality'], true) || $code === 'LR') $buckets['LR'] += $mainDist;
                    elseif (in_array($type, ['tempo', 'tempo_run', 'threshold', 'marathon_pace'], true) || $code === 'TH') $buckets['TH'] += $mainDist;
                    elseif (in_array($type, ['interval', 'repetition', 'hill', 'time_trial'], true) || $code === 'SP') $buckets['SP'] += $mainDist;
                    elseif (! in_array($type, ['rest', 'strength'], true)) $buckets['EN'] += $mainDist;
                }
                $days[] = [
                    'abs_day' => $absDay,
                    'day_name' => ['MONDAY', 'TUESDAY', 'WEDNESDAY', 'THURSDAY', 'FRIDAY', 'SATURDAY', 'SUNDAY'][$offset],
                    'sessions' => $daySessions,
                ];
            }

            $actualKm = round(array_sum($buckets), 1);
            $weeks[] = [
                'week' => $w,
                'phase' => $phase,
                'macro' => $macroMap[$phase] ?? 1,
                'pct' => $pct,
                'target_km' => $targetKm,
                'vcr' => $stepVcr,
                'actual_km' => $actualKm,
                'buckets' => $buckets,
                'strength_count' => $strengthCount,
                'days' => $days,
            ];
        }

        return view('coach.programs.print-sheet', [
            'program' => $program,
            'matrix' => $matrix,
            'testType' => $testType,
            'testVcr' => $testVcr,
            'targetVcr' => $targetVcr,
            'achieveVcr' => $achieveVcr,
            'maxVolume' => $maxVolume,
            'durationWeeks' => $durationWeeks,
            'weeks' => $weeks,
            'weekPairs' => array_chunk($weeks, 2),
        ]);
    }

    public function edit(Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }
        $cities = City::orderBy('name')->get();
        $masterWorkouts = MasterWorkout::visibleFor(auth()->user())->get()->groupBy('type');

        return view('coach.programs.edit', compact('program', 'cities', 'masterWorkouts'));
    }

    public function update(Request $request, Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'difficulty' => 'required|in:beginner,intermediate,advanced',
            'distance_target' => 'required|in:5k,10k,21k,42k,fm',
            'target_time' => 'nullable|date_format:H:i:s',
            'price' => 'required|numeric|min:0',
            'pricing_model' => 'nullable|in:one_time,hourly,daily,weekly,monthly,custom_package',
            'price_hourly' => 'nullable|numeric|min:0',
            'price_daily' => 'nullable|numeric|min:0',
            'price_weekly' => 'nullable|numeric|min:0',
            'price_monthly' => 'nullable|numeric|min:0',
            'session_quota' => 'nullable|integer|min:1',
            'allow_manual_payment' => 'nullable|boolean',
            'city_id' => 'nullable|exists:cities,id',
            'program_json' => 'required|json',
            'thumbnail' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            'banner' => 'nullable|image|mimes:jpeg,png,jpg|max:5120',
            'duration_weeks' => 'nullable|integer|min:1',
            'is_published' => 'nullable|boolean',
            'is_challenge' => 'nullable|boolean',
        ]);

        if ($validated['title'] !== $program->title) {
            $validated['slug'] = $this->generateUniqueSlug($validated['title'], $program->id);
        }

        $validated['program_json'] = json_decode($validated['program_json'], true);
        $validated['is_published'] = $request->has('is_published') ? (bool) $request->is_published : $program->is_published;
        $validated['is_challenge'] = $request->boolean('is_challenge');

        // Handle file uploads
        if ($request->hasFile('thumbnail')) {
            // Delete old thumbnail if exists
            if ($program->thumbnail) {
                Storage::disk('public')->delete($program->thumbnail);
            }
            $validated['thumbnail'] = $request->file('thumbnail')->store('programs/thumbnails', 'public');
        }
        if ($request->hasFile('banner')) {
            // Delete old banner if exists
            if ($program->banner) {
                Storage::disk('public')->delete($program->banner);
            }
            $validated['banner'] = $request->file('banner')->store('programs/banners', 'public');
        }

        $program->update($validated);

        return redirect()->route('coach.programs.index')
            ->with('success', 'Program berhasil diperbarui!');
    }

    public function destroy(Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }
        $program->delete();

        return redirect()->route('coach.programs.index')
            ->with('success', 'Program berhasil dihapus!');
    }

    /**
     * Generate program using VDOT method (placeholder - implementasi nanti)
     */
    public function generateVDOT(Request $request)
    {
        $validated = $request->validate([
            'current_5k_time' => 'required|date_format:H:i:s|not_in:00:00:00',
            'target_5k_time' => 'required|date_format:H:i:s',
            'duration_weeks' => 'required|integer|min:6|max:24',
        ]);

        $request->validate(['start_date' => 'sometimes|date_format:Y-m-d|after_or_equal:today']);
        $start = $request->has('start_date') ? \Illuminate\Support\Carbon::parse($request->start_date) : today()->next('Monday');
        $plan = app(\App\Services\CoachRunningPlan::class)->generate(array_replace([
            'starting_phase' => 'base', 'intensity_tone' => 'standard', 'quality_preference' => 'auto',
            'include_strength' => false, 'strength_type' => 'bodyweight', 'is_tropical' => false,
        ], $request->all(), [
            'target_distance' => '5k',
            'current_vdot' => app(\App\Services\DanielsRunningService::class)->calculateVDOT($validated['current_5k_time'], '5k'),
            'goal_time' => $validated['target_5k_time'],
            'start_date' => $start->toDateString(),
            'target_date' => $start->copy()->addWeeks((int) $validated['duration_weeks'])->subDay()->toDateString(),
        ]));

        return response()->json(['duration_weeks' => $plan['weeks']] + $plan);
    }

    /**
     * Publish program
     */
    public function publish(Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $program->update(['is_published' => true]);

        return back()->with('success', 'Program berhasil dipublikasikan!');
    }

    /**
     * Unpublish program
     */
    public function unpublish(Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $program->update(['is_published' => false]);

        return back()->with('success', 'Program berhasil diunpublish!');
    }

    /**
     * Generate program JSON template
     */
    public function generateTemplate(Request $request)
    {
        $validated = $request->validate([
            'duration_weeks' => 'required|integer|min:1|max:52',
        ]);

        $sessions = [];
        $totalDays = $validated['duration_weeks'] * 7;

        // Generate more realistic weekly pattern
        // Pattern per 7-day block:
        // 1: Easy Run, 2: Intervals, 3: Easy Run, 4: Tempo (or Time Trial on w4, w8, w12), 5: Strength, 6: Long Run, 7: Rest
        for ($day = 1; $day <= $totalDays; $day++) {
            $weekDay = (($day - 1) % 7) + 1;
            $advancedConfig = [];

            switch ($weekDay) {
                case 1:
                case 3:
                    $type = 'easy_run';
                    $distance = 5;
                    $duration = '00:35:00';
                    $description = 'Easy run';
                    $advancedConfig = [
                        'type' => 'easy_run',
                        'title' => 'Easy Run 5K',
                        'description' => 'Easy run',
                        'intensity' => 'low',
                        'warmup' => ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''],
                        'cooldown' => ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''],
                        'main' => ['by' => 'distance', 'distance' => 5, 'unit' => 'km', 'duration' => '', 'pace' => '']
                    ];
                    break;
                case 2:
                    $type = 'interval';
                    $distance = 6;
                    $duration = '00:45:00';
                    $description = 'Interval session';
                    $advancedConfig = [
                        'type' => 'interval',
                        'title' => 'Interval Session',
                        'description' => 'Interval session',
                        'intensity' => 'high',
                        'warmup' => ['enabled' => true, 'by' => 'time', 'duration' => '00:10:00'],
                        'cooldown' => ['enabled' => true, 'by' => 'time', 'duration' => '00:10:00'],
                        'interval' => ['reps' => 6, 'by' => 'distance', 'repDistance' => 0.8, 'repDistanceUnit' => 'km', 'repTime' => '', 'pace' => '', 'recovery' => 'Jog 2:00']
                    ];
                    break;
                case 4:
                    $weekNum = ceil($day / 7);
                    if ($weekNum % 4 === 0) {
                        $type = 'time_trial';
                        $distance = 5;
                        $duration = '00:20:00';
                        $description = 'Time Trial 5K Max Effort';
                        $advancedConfig = [
                            'type' => 'time_trial',
                            'title' => 'Time Trial 5K',
                            'description' => 'Max effort 5km time trial to test current fitness.',
                            'intensity' => 'high',
                            'warmup' => ['enabled' => true, 'by' => 'time', 'duration' => '00:10:00'],
                            'cooldown' => ['enabled' => true, 'by' => 'time', 'duration' => '00:10:00'],
                            'timeTrial' => ['by' => 'distance', 'distance' => 5, 'unit' => 'km', 'duration' => '', 'pace' => '', 'effort' => 'max_effort']
                        ];
                    } else {
                        $type = 'tempo';
                        $distance = 8;
                        $duration = '00:45:00';
                        $description = 'Tempo run';
                        $advancedConfig = [
                            'type' => 'tempo',
                            'title' => 'Tempo Run 8K',
                            'description' => 'Tempo run',
                            'intensity' => 'medium',
                            'warmup' => ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''],
                            'cooldown' => ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''],
                            'tempo' => ['by' => 'distance', 'distance' => 8, 'unit' => 'km', 'duration' => '', 'pace' => '', 'effort' => 'moderate']
                        ];
                    }
                    break;
                case 5:
                    $type = 'strength';
                    $distance = null;
                    $duration = '00:40:00';
                    $description = 'Strength & mobility';
                    $advancedConfig = [
                        'type' => 'strength',
                        'title' => 'Strength & Mobility',
                        'description' => 'Strength & mobility',
                        'intensity' => 'medium',
                        'strength' => [
                            'category' => 'core',
                            'plan' => [
                                ['name' => 'Plank', 'sets' => '3', 'reps' => '45-60s', 'equipment' => 'Bodyweight'],
                                ['name' => 'Russian Twist', 'sets' => '3', 'reps' => '20', 'equipment' => 'Bodyweight']
                            ]
                        ]
                    ];
                    break;
                case 6:
                    $type = 'long_run';
                    $distance = 12;
                    $duration = '01:30:00';
                    $description = 'Long run';
                    $advancedConfig = [
                        'type' => 'long_run',
                        'title' => 'Long Run 12K',
                        'description' => 'Long run',
                        'intensity' => 'medium',
                        'warmup' => ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''],
                        'cooldown' => ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''],
                        'main' => ['by' => 'distance', 'distance' => 12, 'unit' => 'km', 'duration' => '', 'pace' => ''],
                        'longRun' => ['fastFinish' => ['enabled' => false, 'distance' => 0, 'unit' => 'km', 'pace' => '']]
                    ];
                    break;
                default:
                    $type = 'rest';
                    $distance = null;
                    $duration = null;
                    $description = 'Rest day';
                    $advancedConfig = [
                        'type' => 'rest',
                        'title' => 'Rest Day',
                        'description' => 'Rest day',
                        'intensity' => 'low'
                    ];
                    break;
            }

            $sessions[] = [
                'day' => $day,
                'type' => $type,
                'distance' => $distance,
                'duration' => $duration,
                'description' => $description,
                'advanced_config' => json_encode($advancedConfig)
            ];
        }

        return response()->json([
            'sessions' => $sessions,
            'duration_weeks' => $validated['duration_weeks'],
        ]);
    }

    /**
     * Import JSON program from file
     */
    public function importJson(Request $request)
    {
        // Removed mimes:json validation as it's unreliable for some environments
        $request->validate([
            'json_file' => 'required|file|max:2048',
        ]);

        $file = $request->file('json_file');
        $content = file_get_contents($file->getRealPath());

        // Attempt to decode
        $json = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json([
                'message' => 'The uploaded file is not a valid JSON file.',
                'errors' => ['json_file' => ['Invalid JSON format.']],
            ], 422);
        }

        if (! isset($json['sessions']) || ! is_array($json['sessions'])) {
            return response()->json([
                'message' => 'Invalid JSON structure.',
                'errors' => ['json_file' => ['Missing "sessions" array in JSON.']],
            ], 422);
        }

        return response()->json($json);
    }

    /**
     * Import CSV program
     */
    public function importCsv(Request $request)
    {
        $request->validate([
            'csv_file' => 'required|file|max:2048',
        ]);

        $file = $request->file('csv_file');
        $filePath = $file->getRealPath();

        $sessions = [];
        $maxDay = 0;

        if (($handle = fopen($filePath, "r")) !== FALSE) {
            // Read header
            $header = fgetcsv($handle, 1000, ",");
            if (!$header) {
                fclose($handle);
                return response()->json([
                    'message' => 'Empty CSV file.',
                    'errors' => ['csv_file' => ['File has no content.']],
                ], 422);
            }

            // Normalize header (lowercase, trim)
            $header = array_map(function($h) {
                return strtolower(trim($h));
            }, $header);

            // Find column indices
            $dayIdx = array_search('day', $header);
            $typeIdx = array_search('type', $header);
            $distanceIdx = array_search('distance', $header);
            $durationIdx = array_search('duration', $header);
            $descriptionIdx = array_search('description', $header);
            $advancedConfigIdx = array_search('advanced_config', $header);

            if ($dayIdx === FALSE || $typeIdx === FALSE) {
                fclose($handle);
                return response()->json([
                    'message' => 'Invalid CSV structure.',
                    'errors' => ['csv_file' => ['Missing required columns: "day" and "type".']],
                ], 422);
            }

            while (($data = fgetcsv($handle, 1000, ",")) !== FALSE) {
                // Skip empty rows or rows without day/type
                if (count($data) <= max($dayIdx, $typeIdx) || empty($data[$dayIdx])) continue;

                $day = intval($data[$dayIdx]);
                $type = trim($data[$typeIdx]);
                $distance = $distanceIdx !== FALSE && isset($data[$distanceIdx]) && $data[$distanceIdx] !== '' ? floatval($data[$distanceIdx]) : null;
                $duration = $durationIdx !== FALSE && isset($data[$durationIdx]) ? trim($data[$durationIdx]) : null;
                $description = $descriptionIdx !== FALSE && isset($data[$descriptionIdx]) ? trim($data[$descriptionIdx]) : '';
                
                if ($day > $maxDay) {
                    $maxDay = $day;
                }

                // Clean/normalize type
                $type = strtolower(str_replace(' ', '_', $type));
                if (!in_array($type, ['easy_run', 'interval', 'tempo', 'strength', 'long_run', 'rest', 'time_trial', 'custom'])) {
                    $type = 'easy_run'; // fallback
                }

                // Generate advanced config if not provided or empty
                $advancedConfigStr = $advancedConfigIdx !== FALSE && isset($data[$advancedConfigIdx]) ? trim($data[$advancedConfigIdx]) : '';
                $advancedConfig = [];
                if (!empty($advancedConfigStr)) {
                    $advancedConfig = json_decode($advancedConfigStr, true) ?? [];
                }

                if (empty($advancedConfig)) {
                    // Generate basic advanced config based on type
                    $advancedConfig = [
                        'type' => $type,
                        'title' => ucwords(str_replace('_', ' ', $type)),
                        'description' => $description,
                        'intensity' => in_array($type, ['interval', 'time_trial']) ? 'high' : (in_array($type, ['easy_run', 'rest']) ? 'low' : 'medium'),
                    ];
                    // Add type-specific defaults
                    if ($type === 'easy_run' || $type === 'long_run') {
                        $advancedConfig['warmup'] = ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''];
                        $advancedConfig['cooldown'] = ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''];
                        $advancedConfig['main'] = ['by' => 'distance', 'distance' => $distance ?? 5, 'unit' => 'km', 'duration' => $duration ?? '', 'pace' => ''];
                        if ($type === 'long_run') {
                            $advancedConfig['longRun'] = ['fastFinish' => ['enabled' => false, 'distance' => 0, 'unit' => 'km', 'pace' => '']];
                        }
                    } elseif ($type === 'tempo') {
                        $advancedConfig['warmup'] = ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''];
                        $advancedConfig['cooldown'] = ['enabled' => false, 'by' => 'distance', 'distance' => 0, 'unit' => 'km', 'duration' => ''];
                        $advancedConfig['tempo'] = ['by' => 'distance', 'distance' => $distance ?? 8, 'unit' => 'km', 'duration' => $duration ?? '', 'pace' => '', 'effort' => 'moderate'];
                    } elseif ($type === 'interval') {
                        $advancedConfig['warmup'] = ['enabled' => true, 'by' => 'time', 'duration' => '00:10:00'];
                        $advancedConfig['cooldown'] = ['enabled' => true, 'by' => 'time', 'duration' => '00:10:00'];
                        $advancedConfig['interval'] = ['reps' => 6, 'by' => 'distance', 'repDistance' => 0.8, 'repDistanceUnit' => 'km', 'repTime' => '', 'pace' => '', 'recovery' => 'Jog 2:00'];
                    } elseif ($type === 'time_trial') {
                        $advancedConfig['warmup'] = ['enabled' => true, 'by' => 'time', 'duration' => '00:10:00'];
                        $advancedConfig['cooldown'] = ['enabled' => true, 'by' => 'time', 'duration' => '00:10:00'];
                        $advancedConfig['timeTrial'] = ['by' => 'distance', 'distance' => $distance ?? 5, 'unit' => 'km', 'duration' => $duration ?? '', 'pace' => '', 'effort' => 'max_effort'];
                    } elseif ($type === 'strength') {
                        $advancedConfig['strength'] = [
                            'category' => 'core',
                            'plan' => [
                                ['name' => 'Plank', 'sets' => '3', 'reps' => '45-60s', 'equipment' => 'Bodyweight']
                            ]
                        ];
                    } else {
                        $advancedConfig['intensity'] = 'low';
                    }
                }

                $sessions[] = [
                    'day' => $day,
                    'type' => $type,
                    'distance' => $distance,
                    'duration' => $duration,
                    'description' => $description,
                    'advanced_config' => json_encode($advancedConfig)
                ];
            }
            fclose($handle);
        }

        $durationWeeks = ceil($maxDay / 7);
        if ($durationWeeks < 1) $durationWeeks = 1;

        return response()->json([
            'sessions' => $sessions,
            'duration_weeks' => $durationWeeks,
        ]);
    }

    /**
     * Import JSON program and save it directly to database as a new draft
     */
    public function importAndSaveJson(Request $request)
    {
        $request->validate([
            'json_file' => 'required|file|max:2048',
        ]);

        $file = $request->file('json_file');
        $content = file_get_contents($file->getRealPath());
        $json = json_decode($content, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            return response()->json([
                'success' => false,
                'message' => 'The uploaded file is not a valid JSON file.'
            ], 422);
        }

        // Validate structure: can be either flat {sessions: [...]} or nested {program_json: {sessions: [...]}}
        $programJson = isset($json['program_json']) ? $json['program_json'] : (isset($json['sessions']) ? $json : null);
        if (!$programJson || !isset($programJson['sessions']) || !is_array($programJson['sessions'])) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid JSON structure: Missing "sessions" array.'
            ], 422);
        }

        $title = $json['title'] ?? 'Imported Program ' . date('Y-m-d H:i');
        $slug = $this->generateUniqueSlug($title);

        $program = Program::create([
            'coach_id' => auth()->id(),
            'title' => $title,
            'slug' => $slug,
            'description' => $json['description'] ?? 'Imported from JSON.',
            'difficulty' => $json['difficulty'] ?? 'beginner',
            'distance_target' => $json['distance_target'] ?? '5k',
            'price' => 0.00,
            'program_json' => $programJson,
            'duration_weeks' => $json['duration_weeks'] ?? 12,
            'is_published' => false,
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Program imported successfully as draft!',
            'program' => $program
        ]);
    }


    /**
     * Export program as JSON
     */
    public function exportJson(Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $programJson = $program->program_json;
        $rawSessions = $programJson['sessions'] ?? [];
        $sessions = [];

        foreach ($rawSessions as $session) {
            $advancedConfig = $session['advanced_config'] ?? null;
            if (is_string($advancedConfig)) {
                $advancedConfig = json_decode($advancedConfig, true) ?? [];
            }

            $sessions[] = [
                'day' => (int) ($session['day'] ?? 1),
                'type' => $session['type'] ?? 'easy_run',
                'distance' => isset($session['distance']) && $session['distance'] !== '' ? (float) $session['distance'] : null,
                'duration' => $session['duration'] ?? '',
                'description' => $session['description'] ?? '',
                'advanced_config' => $advancedConfig
            ];
        }

        $programData = [
            'title' => $program->title,
            'description' => $program->description,
            'difficulty' => $program->difficulty,
            'distance_target' => $program->distance_target,
            'duration_weeks' => (int) $program->duration_weeks,
            'sessions' => $sessions,
        ];

        return response()->json($programData)
            ->header('Content-Disposition', 'attachment; filename="'.Str::slug($program->title).'.json"');
    }

    /**
     * Export program as Excel
     */
    public function exportExcel(Program $program)
    {
        return $this->exportCsv($program);
    }

    /**
     * Export program as CSV
     */
    public function exportCsv(Program $program)
    {
        if ((int) $program->coach_id !== (int) auth()->id()) {
            abort(403);
        }

        $programJson = $program->program_json;
        $sessions = $programJson['sessions'] ?? [];

        // Sort sessions by day
        usort($sessions, function($a, $b) {
            return ($a['day'] ?? 0) <=> ($b['day'] ?? 0);
        });

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . Str::slug($program->title) . '.csv"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0'
        ];

        $callback = function() use ($sessions) {
            $file = fopen('php://output', 'w');
            
            // Add UTF-8 BOM for proper Excel encoding
            fprintf($file, chr(0xEF).chr(0xBB).chr(0xBF));

            // Write table header matching CSV template columns
            fputcsv($file, ['day', 'type', 'distance', 'duration', 'description', 'advanced_config']);

            foreach ($sessions as $session) {
                $day = $session['day'] ?? 1;
                $type = $session['type'] ?? 'easy_run';
                $distance = $session['distance'] ?? '';
                $duration = $session['duration'] ?? '';
                $description = $session['description'] ?? '';
                
                $advancedConfig = $session['advanced_config'] ?? null;
                if (is_array($advancedConfig)) {
                    $advancedConfig = json_encode($advancedConfig);
                }

                fputcsv($file, [
                    $day,
                    $type,
                    $distance,
                    $duration,
                    $description,
                    $advancedConfig
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    private function generateUniqueSlug(string $title, ?int $excludeId = null): string
    {
        $slug = Str::slug($title);
        $originalSlug = $slug;
        $count = 1;

        while (true) {
            $query = Program::where('slug', $slug);
            if ($excludeId) {
                $query->where('id', '!=', $excludeId);
            }
            if (!$query->exists()) {
                break;
            }
            $slug = $originalSlug . '-' . $count;
            $count++;
        }

        return $slug;
    }
}
