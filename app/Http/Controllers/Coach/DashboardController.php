<?php

namespace App\Http\Controllers\Coach;

use App\Http\Controllers\Controller;
use App\Models\CustomWorkout;
use App\Models\Message;
use App\Models\ProgramEnrollment;
use App\Models\ProgramSessionTracking;
use App\Services\ProgramSessionReview;
use Carbon\Carbon;

class DashboardController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        $user->load('wallet');

        // Calculate total earnings from program sales
        $totalEarnings = 0;
        if ($user->wallet) {
            $totalEarnings = $user->wallet->transactions()
                ->whereIn('type', ['commission', 'deposit'])
                ->where('status', 'completed')
                ->sum('amount');
        }

        $today = Carbon::now()->startOfDay();
        $startRange = $today->copy()->subDays(14);
        $endRange = $today->copy()->endOfWeek();

        $enrollments = ProgramEnrollment::whereHas('program', function ($q) use ($user) {
            $q->where('coach_id', $user->id);
        })
            ->where('status', 'active')
            ->with([
                'runner:id,name,avatar,email,weekly_km_target',
                'program:id,coach_id,title,program_json,difficulty,duration_weeks,distance_target',
            ])
            ->get();

        $enrollmentIds = $enrollments->pluck('id')->values();
        $runnerIds = $enrollments->pluck('runner_id')->unique()->values();

        $unreadCounts = collect();
        if ($runnerIds->isNotEmpty()) {
            $unreadCounts = Message::query()
                ->selectRaw('sender_id, COUNT(*) AS unread_count')
                ->whereIn('sender_id', $runnerIds)
                ->where('receiver_id', $user->id)
                ->where('is_read', false)
                ->groupBy('sender_id')
                ->pluck('unread_count', 'sender_id');
        }

        $trackings = collect();
        if ($enrollmentIds->isNotEmpty()) {
            $trackings = ProgramSessionTracking::query()
                ->whereIn('enrollment_id', $enrollmentIds)
                ->get();
        }

        $trackingsByEnrollmentDay = [];
        foreach ($trackings as $t) {
            $trackingsByEnrollmentDay[(int) $t->enrollment_id][(int) $t->session_day] = $t;
        }

        $sessionsByEnrollmentDay = [];
        foreach ($enrollments as $en) {
            $sessions = data_get($en->program, 'program_json.sessions', []);
            if (! is_array($sessions)) {
                $sessions = [];
            }
            foreach ($sessions as $s) {
                $day = (int) data_get($s, 'day', 0);
                if (! is_array($s) || ! ProgramSessionReview::isTraining($s, $en->reschedule_history['deleted_session_days'] ?? [])) {
                    continue;
                }
                $sessionsByEnrollmentDay[(int) $en->id][$day] = [
                    'type' => data_get($s, 'type'),
                    'distance' => data_get($s, 'distance'),
                    'duration' => data_get($s, 'duration'),
                    'description' => data_get($s, 'description'),
                ];
            }
        }

        $bestByRunner = [];
        $dueTodayRunners = [];
        $overdueRunners = [];
        $needsReviewRunners = [];
        $riskRunners = [];

        $startOfWeek = $today->copy()->startOfWeek()->startOfDay();
        $endOfWeek = $today->copy()->endOfWeek()->endOfDay();
        $riskCutoff = $today->copy()->subDays(10);
        $qualityTypes = ['tempo', 'tempo_run', 'threshold', 'interval', 'repetition', 'hill', 'hill_repeats', 'marathon_pace', 'progression'];
        $weekScheduled = 0;
        $weekCompleted = 0;
        $weekDue = 0;
        $weekDoneToDate = 0;
        $plannedWeekKm = 0.0;
        $completedWeekKm = 0.0;
        $qualityByRunner7d = [];
        $missedByRunner7d = [];
        $latestRecoveryByRunner = [];
        $upcomingRaces = [];
        $todayWorkoutCounts = [
            'easy' => 0,
            'quality' => 0,
            'long' => 0,
            'recovery' => 0,
        ];

        foreach ($enrollments as $enrollment) {
            if (! $enrollment->program) {
                continue;
            }

            $raceDate = $enrollment->target_race_date ?: $enrollment->end_date;
            if ($raceDate) {
                try {
                    $parsedRace = Carbon::parse($raceDate)->startOfDay();
                    if ($parsedRace->gte($today)) {
                        $upcomingRaces[] = [
                            'enrollment_id' => (int) $enrollment->id,
                            'runner_id' => (int) $enrollment->runner_id,
                            'runner_name' => data_get($enrollment->runner, 'name', 'Runner'),
                            'program_title' => data_get($enrollment->program, 'title', 'Program'),
                            'distance_target' => strtoupper((string) data_get($enrollment->program, 'distance_target', '')),
                            'race_date' => $parsedRace->toDateString(),
                            'race_date_label' => $parsedRace->translatedFormat('d M Y'),
                            'days_left' => (int) $today->diffInDays($parsedRace, false),
                        ];
                    }
                } catch (\Throwable $e) {
                }
            }

            if (! $enrollment->start_date) {
                continue;
            }

            foreach ($sessionsByEnrollmentDay[(int) $enrollment->id] ?? [] as $day => $session) {
                try {
                    $sessionDate = $enrollment->start_date->copy()->addDays($day - 1);
                } catch (\Exception $e) {
                    continue;
                }

                $tracking = $trackingsByEnrollmentDay[(int) $enrollment->id][$day] ?? null;
                if ($tracking && $tracking->rescheduled_date) {
                    $sessionDate = Carbon::parse($tracking->rescheduled_date)->startOfDay();
                }

                if ($sessionDate->lt($startRange) || $sessionDate->gt($endRange)) {
                    continue;
                }

                $status = $tracking ? ($tracking->status ?: 'pending') : 'pending';
                $isCompleted = $status === 'completed';
                $isSkippedOrMissed = in_array($status, ['missed', 'skipped'], true);
                $awaitingConfirmation = in_array($status, ['pending', 'started'], true) && !empty($tracking?->strava_link);
                $needsReview = $awaitingConfirmation || ($isCompleted && empty($tracking?->coach_rating));

                $rpe = $tracking?->rpe !== null ? (int) $tracking->rpe : null;
                $feeling = $tracking?->feeling;
                $isRecent = $sessionDate->gte($riskCutoff) && $sessionDate->lte($today);
                $risk = $isRecent && (
                    $feeling === 'terrible'
                    || ($feeling === 'weak' && $rpe !== null && $rpe >= 8)
                    || ($rpe !== null && $rpe >= 9)
                );

                $isToday = $sessionDate->isSameDay($today);
                $isOverdue = $sessionDate->lt($today) && !$isCompleted && !$awaitingConfirmation && !$isSkippedOrMissed;
                $isDueToday = $isToday && !$isCompleted && !$awaitingConfirmation && !$isSkippedOrMissed;

                $sessionDist = (float) ($session['distance'] ?? 0);
                if ($sessionDate->betweenIncluded($startOfWeek, $endOfWeek)) {
                    $weekScheduled++;
                    $plannedWeekKm += $sessionDist;
                    if ($sessionDate->lte($today)) {
                        $weekDue++;
                        if ($isCompleted) $weekDoneToDate++;
                    }
                    if ($isCompleted) {
                        $weekCompleted++;
                        $completedWeekKm += $sessionDist;
                    }
                }

                $runnerId = (int) $enrollment->runner_id;
                $sType = strtolower((string) ($session['type'] ?? ''));
                if ($sessionDate->gte($today->copy()->subDays(6)) && $sessionDate->lte($today)) {
                    if ($isCompleted && in_array($sType, $qualityTypes, true)) {
                        $qualityByRunner7d[$runnerId] = ($qualityByRunner7d[$runnerId] ?? 0) + 1;
                    }
                    if ($isSkippedOrMissed) {
                        $missedByRunner7d[$runnerId] = ($missedByRunner7d[$runnerId] ?? 0) + 1;
                    }
                }

                if ($isRecent && ($rpe !== null || !empty($feeling))) {
                    $prevRec = $latestRecoveryByRunner[$runnerId] ?? null;
                    if (!$prevRec || $sessionDate->toDateString() >= $prevRec['date']) {
                        $latestRecoveryByRunner[$runnerId] = [
                            'date' => $sessionDate->toDateString(),
                            'date_label' => $sessionDate->translatedFormat('d M'),
                            'rpe' => $rpe,
                            'feeling' => $feeling,
                            'risk' => $risk,
                        ];
                    }
                }

                if ($isDueToday) {
                    $dueTodayRunners[$runnerId] = true;
                }
                if ($isOverdue) {
                    $overdueRunners[$runnerId] = true;
                }
                if ($needsReview) {
                    $needsReviewRunners[$runnerId] = true;
                }
                if ($risk) {
                    $riskRunners[$runnerId] = true;
                }

                if ($sessionDate->gt($today)) continue;

                $unread = (int) ($unreadCounts[$runnerId] ?? 0);

                $priority = 0;
                if ($risk) {
                    $priority = 100;
                } elseif ($isOverdue) {
                    $priority = 80;
                } elseif ($needsReview) {
                    $priority = 60;
                } elseif ($isDueToday) {
                    $priority = 50;
                } elseif ($unread > 0) {
                    $priority = 40;
                }

                if ($priority <= 0) {
                    continue;
                }

                $item = [
                    'runner_id' => $runnerId,
                    'runner_name' => data_get($enrollment->runner, 'name', 'Runner'),
                    'runner_avatar' => $enrollment->runner ? $enrollment->runner->avatar_url : null,
                    'enrollment_id' => (int) $enrollment->id,
                    'program_title' => data_get($enrollment->program, 'title', 'Program'),
                    'date' => $sessionDate->toDateString(),
                    'date_label' => $sessionDate->translatedFormat('D, d M'),
                    'session_day' => $day,
                    'type' => data_get($session, 'type', 'run'),
                    'distance' => data_get($session, 'distance'),
                    'duration' => data_get($session, 'duration'),
                    'status' => $status,
                    'completed_at' => $tracking?->completed_at,
                    'notes' => $tracking?->notes,
                    'strava_link' => $tracking?->strava_link,
                    'rpe' => $rpe,
                    'feeling' => $feeling,
                    'coach_rating' => $tracking?->coach_rating,
                    'unread_count' => $unread,
                    'flags' => [
                        'awaiting_confirmation' => $awaitingConfirmation,
                        'risk' => $risk,
                        'overdue' => $isOverdue,
                        'needs_review' => $needsReview,
                        'due_today' => $isDueToday,
                    ],
                    'priority' => $priority,
                ];

                $prev = $bestByRunner[$runnerId] ?? null;
                if (! $prev) {
                    $bestByRunner[$runnerId] = $item;
                    continue;
                }
                if ($item['priority'] > $prev['priority']) {
                    $bestByRunner[$runnerId] = $item;
                    continue;
                }
                if ($item['priority'] === $prev['priority']) {
                    if ($item['date'] < $prev['date']) {
                        $bestByRunner[$runnerId] = $item;
                    }
                }
            }
        }

        $queueItems = array_values($bestByRunner);
        usort($queueItems, function ($a, $b) {
            if ($a['priority'] !== $b['priority']) {
                return $b['priority'] <=> $a['priority'];
            }
            return strcmp($a['date'], $b['date']);
        });
        $queueItems = array_slice($queueItems, 0, 12);

        $recentActivities = [];
        if ($enrollmentIds->isNotEmpty()) {
            $recentTrackings = ProgramSessionTracking::query()
                ->whereIn('enrollment_id', $enrollmentIds)
                ->where('status', 'completed')
                ->whereNotNull('completed_at')
                ->where('completed_at', '>=', $today->copy()->subDays(7))
                ->with(['enrollment.runner:id,name,avatar', 'enrollment.program:id,title'])
                ->latest('completed_at')
                ->limit(20)
                ->get();

            foreach ($recentTrackings as $t) {
                $enrollment = $t->enrollment;
                if (! $enrollment) {
                    continue;
                }
                $meta = $sessionsByEnrollmentDay[(int) $enrollment->id][(int) $t->session_day] ?? null;
                if (! $meta) {
                    continue;
                }
                $recentActivities[] = [
                    'kind' => 'program',
                    'completed_at' => $t->completed_at,
                    'runner_id' => (int) $enrollment->runner_id,
                    'runner_name' => data_get($enrollment->runner, 'name', 'Runner'),
                    'runner_avatar' => $enrollment->runner ? $enrollment->runner->avatar_url : null,
                    'enrollment_id' => (int) $enrollment->id,
                    'program_title' => data_get($enrollment->program, 'title', 'Program'),
                    'session_day' => (int) $t->session_day,
                    'type' => data_get($meta, 'type', 'program_session'),
                    'distance' => data_get($meta, 'distance'),
                    'duration' => data_get($meta, 'duration'),
                    'rpe' => $t->rpe,
                    'feeling' => $t->feeling,
                    'notes' => $t->notes,
                    'strava_link' => $t->strava_link,
                    'coach_rating' => $t->coach_rating,
                ];
            }
        }

        if ($runnerIds->isNotEmpty()) {
            $recentCustom = CustomWorkout::query()
                ->whereIn('runner_id', $runnerIds)
                ->where('status', 'completed')
                ->whereNotNull('completed_at')
                ->where('completed_at', '>=', $today->copy()->subDays(7))
                ->with('runner:id,name,avatar')
                ->latest('completed_at')
                ->limit(10)
                ->get();

            foreach ($recentCustom as $cw) {
                $recentActivities[] = [
                    'kind' => 'custom',
                    'completed_at' => $cw->completed_at,
                    'runner_id' => (int) $cw->runner_id,
                    'runner_name' => data_get($cw->runner, 'name', 'Runner'),
                    'runner_avatar' => $cw->runner ? $cw->runner->avatar_url : null,
                    'enrollment_id' => null,
                    'program_title' => 'Custom Workout',
                    'session_day' => null,
                    'type' => $cw->type ?: 'custom',
                    'distance' => $cw->distance,
                    'duration' => $cw->duration,
                    'rpe' => null,
                    'feeling' => null,
                    'notes' => $cw->notes,
                    'strava_link' => null,
                    'coach_rating' => null,
                ];
            }
        }

        usort($recentActivities, function ($a, $b) {
            $at = $a['completed_at'] ? Carbon::parse($a['completed_at'])->timestamp : 0;
            $bt = $b['completed_at'] ? Carbon::parse($b['completed_at'])->timestamp : 0;
            return $bt <=> $at;
        });
        $recentActivities = array_slice($recentActivities, 0, 20);

        $weeklyCompletionRate = $weekScheduled > 0 ? round(($weekCompleted / $weekScheduled) * 100) : 0;
        $complianceToDateRate = $weekDue > 0 ? round(($weekDoneToDate / $weekDue) * 100) : 0;

        usort($upcomingRaces, fn ($a, $b) => $a['days_left'] <=> $b['days_left']);
        $upcomingRaces = array_slice($upcomingRaces, 0, 6);

        $qualityOverloadRunners = array_keys(array_filter($qualityByRunner7d, fn ($c) => $c >= 3));

        $myPrograms = \App\Models\Program::where('coach_id', $user->id)
            ->withCount(['enrollments' => function ($q) {
                $q->where('status', 'active');
            }])
            ->latest()
            ->get();

        $riskRunnerIds = array_keys($riskRunners);
        $needsReviewRunnerIds = array_keys($needsReviewRunners);
        $unreadCountsArray = $unreadCounts->toArray();

        $mappedAthletes = $enrollments->map(function($en) use ($riskRunnerIds, $needsReviewRunnerIds, $unreadCountsArray, $latestRecoveryByRunner, $missedByRunner7d, $qualityByRunner7d) {
            [$currentWeek, $progress] = ProgramSessionReview::progress(
                $en->start_date, (int) $en->program->duration_weeks, today()
            );

            $rec = $latestRecoveryByRunner[$en->runner_id] ?? null;
            $missed7 = (int) ($missedByRunner7d[$en->runner_id] ?? 0);
            $qual7 = (int) ($qualityByRunner7d[$en->runner_id] ?? 0);
            if ($rec) {
                if ($rec['risk'] || in_array($en->runner_id, $riskRunnerIds, true)) {
                    $recoveryStatus = 'perlu_pemulihan';
                    $recoveryLabel = 'Perlu Pemulihan';
                } elseif (($rec['rpe'] !== null && $rec['rpe'] >= 8) || $rec['feeling'] === 'weak' || $missed7 >= 2 || $qual7 >= 3) {
                    $recoveryStatus = 'pantau';
                    $recoveryLabel = 'Pantau';
                } else {
                    $recoveryStatus = 'normal';
                    $recoveryLabel = 'Normal';
                }
                $parts = [];
                if ($rec['rpe'] !== null) $parts[] = 'RPE ' . $rec['rpe'];
                if (!empty($rec['feeling'])) $parts[] = ucfirst($rec['feeling']);
                $recoverySource = implode(' · ', $parts) . ' (' . $rec['date_label'] . ')';
            } elseif ($missed7 >= 2 || $qual7 >= 3) {
                $recoveryStatus = 'pantau';
                $recoveryLabel = 'Pantau';
                $recoverySource = $qual7 >= 3 ? "{$qual7} sesi kualitas / 7 hari" : "{$missed7} sesi terlewat / 7 hari";
            } else {
                $recoveryStatus = 'data_kosong';
                $recoveryLabel = 'Belum ada log';
                $recoverySource = 'Belum ada RPE / feeling 10 hari terakhir';
            }

            return [
                'id' => $en->id,
                'runner_id' => $en->runner_id,
                'runner_name' => $en->runner->name,
                'runner_email' => $en->runner->email,
                'runner_avatar' => $en->runner->avatar_url,
                'program_id' => $en->program_id,
                'program_title' => $en->program->title,
                'program_difficulty' => $en->program->difficulty,
                'start_date_formatted' => $en->start_date ? $en->start_date->format('d M Y') : 'Not Started',
                'progress_pct' => round($progress),
                'current_week' => (int) $currentWeek,
                'weekly_km_target' => $en->runner->weekly_km_target,
                'is_risk' => in_array($en->runner_id, $riskRunnerIds),
                'needs_review' => in_array($en->runner_id, $needsReviewRunnerIds),
                'quality_overload' => $qual7 >= 3,
                'recovery_status' => $recoveryStatus,
                'recovery_label' => $recoveryLabel,
                'recovery_source' => $recoverySource,
                'unread_count' => (int) ($unreadCountsArray[$en->runner_id] ?? 0),
            ];
        });

        $mappedPrograms = $myPrograms->map(function($p) {
            return [
                'id' => $p->id,
                'title' => $p->title,
                'difficulty' => $p->difficulty,
                'distance_target' => $p->distance_target,
                'price' => $p->price,
                'duration_weeks' => $p->duration_weeks,
                'is_published' => (bool) $p->is_published,
                'enrollments_count' => $p->enrollments_count,
                'publish_url' => route('coach.programs.publish', $p->id),
                'unpublish_url' => route('coach.programs.unpublish', $p->id),
            ];
        });

        // Count today's scheduled sessions across all active athletes (including rest/recovery)
        foreach ($enrollments as $en) {
            if (! $en->start_date || ! $en->program) continue;
            $deletedDays = $en->reschedule_history['deleted_session_days'] ?? [];
            foreach (data_get($en->program, 'program_json.sessions', []) as $sess) {
                if (! is_array($sess)) continue;
                $d = (int) ($sess['day'] ?? 0);
                if ($d <= 0 || in_array($d, $deletedDays, true)) continue;
                $tr = $trackingsByEnrollmentDay[(int) $en->id][$d] ?? null;
                $sDate = ($tr && $tr->rescheduled_date)
                    ? Carbon::parse($tr->rescheduled_date)->startOfDay()
                    : $en->start_date->copy()->addDays($d - 1)->startOfDay();
                if (! $sDate->isSameDay($today)) continue;

                $t = strtolower(trim((string) ($sess['type'] ?? '')));
                if ($t === 'long_run' || $t === 'long_run_quality') {
                    $todayWorkoutCounts['long']++;
                } elseif (in_array($t, $qualityTypes, true)) {
                    $todayWorkoutCounts['quality']++;
                } elseif (in_array($t, ['rest', 'rest_day', 'rest day', 'istirahat', 'recovery', 'recovery_run'], true)) {
                    $todayWorkoutCounts['recovery']++;
                } else {
                    $todayWorkoutCounts['easy']++;
                }
            }
        }

        // Build clean, honest "PRIORITAS HARI INI" rows from real signals
        $priorities = [];
        $prioritySeen = [];
        foreach ($queueItems as $q) {
            $rid = (int) $q['runner_id'];
            if (isset($prioritySeen[$rid])) continue;
            $prioritySeen[$rid] = true;

            $workoutLabel = ucfirst(str_replace('_', ' ', (string) ($q['type'] ?? 'Latihan')));
            $missed7 = (int) ($missedByRunner7d[$rid] ?? 0);
            if (! empty($q['flags']['risk'])) {
                $reason = $q['feeling'] === 'terrible'
                    ? 'Melaporkan kondisi sangat lelah'
                    : ($q['rpe'] !== null ? "{$workoutLabel} RPE {$q['rpe']}/10" : 'Sinyal risiko kelelahan');
                $action = 'Tinjau kondisi';
                $urgent = true;
                $url = route('coach.athletes.show', $q['enrollment_id']);
            } elseif ($missed7 >= 2) {
                $reason = "{$missed7} sesi terlewat pekan ini";
                $action = 'Hubungi atlet';
                $urgent = true;
                $url = route('chat.show', $rid);
            } elseif (! empty($q['flags']['overdue'])) {
                $reason = "{$workoutLabel} belum selesai ({$q['date_label']})";
                $action = 'Hubungi atlet';
                $urgent = true;
                $url = route('chat.show', $rid);
            } elseif (! empty($q['flags']['awaiting_confirmation'])) {
                $reason = "{$workoutLabel} · cek Strava";
                $action = 'Review latihan';
                $urgent = false;
                $url = route('coach.athletes.show', $q['enrollment_id']);
            } elseif (! empty($q['flags']['needs_review'])) {
                $reason = "{$workoutLabel} selesai";
                $action = 'Beri feedback';
                $urgent = false;
                $url = route('coach.athletes.show', $q['enrollment_id']);
            } elseif (! empty($q['flags']['due_today'])) {
                $reason = "{$workoutLabel} dijadwalkan hari ini";
                $action = 'Lihat sesi';
                $urgent = false;
                $url = route('coach.athletes.show', $q['enrollment_id']);
            } else {
                $reason = ((int) $q['unread_count']) . ' pesan belum dibaca';
                $action = 'Buka chat';
                $urgent = false;
                $url = route('chat.show', $rid);
            }

            $priorities[] = [
                'urgent' => $urgent,
                'athlete_name' => $q['runner_name'],
                'reason' => $reason,
                'action_label' => $action,
                'url' => $url,
            ];
        }

        // Include athletes with upcoming race within 14 days
        foreach ($upcomingRaces as $race) {
            if ($race['days_left'] <= 14 && ! isset($prioritySeen[$race['runner_id']])) {
                $priorities[] = [
                    'urgent' => false,
                    'athlete_name' => $race['runner_name'],
                    'reason' => $race['days_left'] === 0 ? 'Hari lomba hari ini' : "Race dalam {$race['days_left']} hari",
                    'action_label' => 'Cek taper',
                    'url' => route('coach.athletes.show', $race['enrollment_id']),
                ];
            }
        }
        $priorities = array_slice($priorities, 0, 8);

        // Match actual Strava distances for recent program reviews without N+1 queries
        $stravaDistById = [];
        $stravaActIds = [];
        foreach ($recentActivities as $act) {
            if (! empty($act['strava_link']) && preg_match('/activities\/(\d+)/i', (string) $act['strava_link'], $m)) {
                $stravaActIds[] = $m[1];
            }
        }
        if (! empty($stravaActIds) && $runnerIds->isNotEmpty()) {
            try {
                $stravaRows = \App\Models\StravaActivity::whereIn('user_id', $runnerIds)
                    ->whereIn('strava_activity_id', array_unique($stravaActIds))
                    ->get(['strava_activity_id', 'distance_m']);
                foreach ($stravaRows as $sr) {
                    $stravaDistById[(string) $sr->strava_activity_id] = round(((float) $sr->distance_m) / 1000, 1);
                }
            } catch (\Throwable $e) {
            }
        }

        $recentReviews = [];
        foreach ($recentActivities as $act) {
            if ($act['kind'] !== 'program') continue;
            $actualKm = null;
            if (! empty($act['strava_link']) && preg_match('/activities\/(\d+)/i', (string) $act['strava_link'], $m)) {
                $actualKm = $stravaDistById[$m[1]] ?? null;
            }
            $rpeVal = $act['rpe'] !== null ? (int) $act['rpe'] : null;
            $feelingVal = $act['feeling'] ?? null;
            if ($feelingVal === 'terrible' || $feelingVal === 'weak' || ($rpeVal !== null && $rpeVal >= 8)) {
                $statusLabel = 'Perhatian';
                $statusKey = 'attention';
            } elseif (empty($act['coach_rating'])) {
                $statusLabel = 'Review';
                $statusKey = 'review';
            } else {
                $statusLabel = 'Sesuai';
                $statusKey = 'ok';
            }
            $recentReviews[] = [
                'athlete_name' => $act['runner_name'],
                'target_km' => $act['distance'] !== null && (float) $act['distance'] > 0 ? (float) $act['distance'] : null,
                'actual_km' => $actualKm,
                'rpe' => $rpeVal,
                'status_label' => $statusLabel,
                'status_key' => $statusKey,
                'url' => $act['enrollment_id'] ? route('coach.athletes.show', $act['enrollment_id']) : route('coach.athletes.index'),
            ];
            if (count($recentReviews) >= 8) break;
        }

        $attentionCount = $mappedAthletes->filter(fn ($a) => in_array($a['recovery_status'], ['perlu_pemulihan', 'pantau'], true))->count();

        $hour = (int) now()->format('H');
        $greeting = match (true) {
            $hour < 11 => 'Selamat pagi',
            $hour < 15 => 'Selamat siang',
            $hour < 18 => 'Selamat sore',
            default => 'Selamat malam',
        };

        return view('coach.dashboard', [
            'greeting' => $greeting,
            'attentionCount' => $attentionCount,
            'priorities' => $priorities,
            'todayWorkoutCounts' => $todayWorkoutCounts,
            'recentReviews' => $recentReviews,
            'walletBalance' => $user->wallet ? $user->wallet->balance : 0,
            'totalEarnings' => $totalEarnings,
            'queueItems' => $queueItems,
            'upcomingRaces' => $upcomingRaces,
            'myPrograms' => $myPrograms,
            'enrollments' => $enrollments,
            'mappedAthletes' => $mappedAthletes,
            'mappedPrograms' => $mappedPrograms,
            'coachMetrics' => [
                'due_today' => count($dueTodayRunners),
                'needs_review' => count($needsReviewRunners),
                'overdue' => count($overdueRunners),
                'risk' => count($riskRunners),
                'quality_overload' => count($qualityOverloadRunners),
                'unread_chats' => $unreadCounts->filter(fn ($c) => (int) $c > 0)->count(),
                'weekly_completion_rate' => $weeklyCompletionRate,
                'compliance_to_date_rate' => $complianceToDateRate,
                'due_to_date' => $weekDue,
                'done_to_date' => $weekDoneToDate,
                'weekly_scheduled' => $weekScheduled,
                'weekly_completed' => $weekCompleted,
                'planned_week_km' => round($plannedWeekKm, 1),
                'completed_week_km' => round($completedWeekKm, 1),
                'active_athletes' => $runnerIds->count(),
            ],
            'recentActivities' => $recentActivities,
        ]);
    }
}
