<?php

namespace App\Services;

use Carbon\CarbonImmutable;

/**
 * Build from completed training, not the mileage implied by a race prediction.
 * Limits below are planning heuristics. Future weeks assume completion of prior weeks.
 */
final class ScreenedRunningPlan
{
    public const DAYS = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

    public static function dayNumber(string $day): int
    {
        return array_search($day, self::DAYS, true) + 1;
    }

    public function __construct(private ProgramBuilderService $builder) {}

    private static function hasConsistentVolume(array $screen): bool
    {
        if (isset($screen['average_km'])) {
            return $screen['average_km'] >= 30 && !empty($screen['consistent_weeks']);
        }

        return min($screen['km']) >= 24 && array_sum($screen['km']) >= 120;
    }

    /** Short blocks sharpen existing fitness. A fast historical PB alone is insufficient. */
    public static function readyForShortBlock(array $form): bool
    {
        $s = $form['screening'];
        return $form['target_distance'] === '5k'
            && ($form['training_status'] ?? 'active') === 'active'
            && $form['runner_level'] !== 'beginner' && $form['frequency'] >= 4
            && ($form['injury_history'] ?? 'none') === 'none'
            && $s['recovery'] === 'normal' && $s['benchmark'] === 'recent'
            && $s['usual_days'] >= 4 && in_array($s['quality_experience'], ['regular', 'twice'], true)
            && self::hasConsistentVolume($s);
    }

    public function build(array $form, array $paces, array $assessment): array
    {
        $screen = $form['screening'];
        $start = CarbonImmutable::parse($form['start_date'])->startOfDay();
        $days = (int) $start->diffInDays(CarbonImmutable::parse($form['target_date'])) + 1;
        $weeks = (int) ceil($days / 7);
        $history = array_map('floatval', $screen['km'] ?? []);
        $baseline = $history
            ? min(array_sum($history) / 4, ($history[2] + $history[3]) / 2)
            : (float) $screen['average_km'];

        $trainingStatus = (string) ($form['training_status'] ?? 'active');
        $layoffReason = (string) ($form['layoff_reason'] ?? 'lifestyle');
        $isComeback = in_array($trainingStatus, ['layoff_1_3m', 'layoff_3_6m', 'layoff_6m_plus'], true);
        $postInjuryLayoff = $isComeback && $layoffReason === 'injury_illness';
        $rawVdot = (float) ($form['raw_vdot'] ?? 0);
        $effectiveVdot = (float) ($form['effective_vdot'] ?? 0);
        $vdotFactor = (float) ($form['vdot_factor'] ?? 1.0);

        $returning = $isComeback || in_array(0.0, $history, true) || (int) $screen['usual_days'] < 3;
        $cautious = $returning || $postInjuryLayoff || $screen['recovery'] === 'tired' || ($form['injury_history'] ?? 'none') !== 'none';
        $beginner = $form['runner_level'] === 'beginner';
        $hasDiscountedComebackVdot = $isComeback && $trainingStatus !== 'layoff_6m_plus' && empty($paces['is_run_walk']);
        $byEffort = (!$hasDiscountedComebackVdot && $screen['benchmark'] !== 'recent') || $trainingStatus === 'layoff_6m_plus' || !empty($paces['is_run_walk']);
        $goal = $form['target_distance'];
        $limit = (float) $form['weekly_mileage'];
        $conservative = ($form['aggressiveness'] ?? '') === 'conservative' || $postInjuryLayoff;
        $longDay = self::dayNumber($form['long_run_day']);
        $available = array_map('intval', $screen['days']);

        $usualDaysInput = max(0, (int) $screen['usual_days']);
        $effectiveUsualDays = $isComeback ? max(3, $usualDaysInput) : max(1, $usualDaysInput);
        $frequency = min((int) $form['frequency'], count($available), $beginner ? 4 : 6, $effectiveUsualDays + ($cautious && !$isComeback ? 0 : 1));
        $frequency = max(3, $frequency);

        $easyPace = $hasDiscountedComebackVdot
            ? max(3.0, (float) $paces['E'])
            : max(3.0, (float) $paces['E'], $byEffort ? 9.0 : 0);
        $longLimit = match ($goal) {
            '42k' => 32, '21k' => 22, '10k' => 18, default => 15,
        };
        $taperDays = match ($goal) {
            '42k' => 21, '21k' => 14, default => 7,
        };

        // Comeback runners (1-6 months layoff) get a structured Rebuild -> Strides -> Calibration -> Build progression
        // instead of being locked into flat easy-only for the entire 12-16 week plan.
        $rebuildWeeks = 0;
        $retestWeek = 0;
        if ($isComeback) {
            $rebuildWeeks = match ($trainingStatus) {
                'layoff_1_3m' => $postInjuryLayoff ? 3 : 2,
                'layoff_3_6m' => $postInjuryLayoff ? 5 : 4,
                default => $postInjuryLayoff ? 6 : 5,
            };
            $rebuildWeeks = min($rebuildWeeks, max(2, $weeks - 3));
            $retestWeek = $weeks >= 6 ? $rebuildWeeks : 0;
        }

        $qualityPreference = $form['quality_preference'] ?? 'auto';
        $easyOnly = $qualityPreference === 'easy';
        $foundation = $easyOnly || in_array($assessment['feasibility'], ['INFEASIBLE', 'HIGH_RISK'], true)
            || ($byEffort && !$isComeback)
            || ($returning && !$isComeback)
            || ($trainingStatus === 'layoff_6m_plus' && $postInjuryLayoff);
        $newToQuality = $screen['quality_experience'] === 'none';
        $gentle = $beginner || $cautious || $conservative || $newToQuality;

        $trained = !$gentle && !$foundation && !$isComeback && $effectiveUsualDays >= 4 && $frequency >= 4;
        $double = $qualityPreference === 'auto' && $trained && $screen['quality_experience'] === 'twice'
            && self::hasConsistentVolume($screen) && $goal !== '42k';
        $trained5k = $trained && $goal === '5k';
        $shortRace = in_array($goal, ['5k', '10k', 'cooper12'], true);

        // Safe comeback starting floor when 4-week history is 0 or very low
        $usedComebackFloor = false;
        $comebackFloor = 0.0;
        if ($isComeback) {
            $comebackFloor = match ($trainingStatus) {
                'layoff_1_3m' => $postInjuryLayoff ? 12.0 : ($rawVdot >= 45 ? 18.0 : 15.0),
                'layoff_3_6m' => $postInjuryLayoff ? 9.0 : ($rawVdot >= 45 ? 14.0 : 11.0),
                default => $postInjuryLayoff ? 8.0 : 10.0,
            };
            $comebackFloor = min($limit, $comebackFloor);
            if ($baseline < $comebackFloor) {
                $usedComebackFloor = true;
            }
        }

        $longestInitial = (float) $screen['longest'];
        if ($isComeback && $longestInitial < 3.5) {
            $longestInitial = $postInjuryLayoff ? 3.5 : ($trainingStatus === 'layoff_1_3m' ? 6.0 : 4.5);
        }

        $notes = [];
        if (isset($screen['average_km'])) {
            $notes[] = 'Perhitungan memakai perkiraan rata-rata mingguan. Jika sempat jeda atau jarak berubah banyak, masukkan rincian empat pekan agar beban awal lebih sesuai.';
        }
        if ($easyOnly) $notes[] = 'Sesuai pilihanmu, semua sesi lari dilakukan dengan usaha ringan tanpa tempo, interval, atau tes.';
        if ($isComeback) {
            $statusText = match ($trainingStatus) {
                'layoff_1_3m' => 'jeda 1–3 bulan',
                'layoff_3_6m' => 'vakum 3–6 bulan',
                default => 'vakum lebih dari 6 bulan',
            };
            $pctVdot = (int) round($vdotFactor * 100);
            if ($rawVdot > 0 && $effectiveVdot > 0 && abs($rawVdot - $effectiveVdot) >= 0.1) {
                $notes[] = "Mode Comeback ({$statusText}): VDOT disesuaikan dari {$rawVdot} menjadi {$effectiveVdot} ({$pctVdot}% sesuai tabel Jack Daniels Return from Layoff) agar tendon dan sendi beradaptasi aman sebelum kembali ke kecepatan penuh.";
            } else {
                $notes[] = "Mode Comeback ({$statusText}) aktif untuk mengembalikan kebugaran secara bertahap setelah jeda.";
            }
            if ($postInjuryLayoff) {
                $notes[] = 'Karena jeda disebabkan pemulihan cedera/sakit, kenaikan beban dibatasi ketat (+3–4%/pekan) dan latihan kekuatan fokus beban tubuh/isometrik.';
            }
            if ($usedComebackFloor) {
                $notes[] = 'Volume 4 pekan terakhir sangat rendah atau nol. Program dimulai dari perkiraan awal (' . round($comebackFloor, 1) . ' km/pekan) dengan progresi bertahap.';
            }
            if (!$easyOnly && $retestWeek > 0) {
                $notes[] = "Fase Rebuild {$rebuildWeeks} pekan pertama fokus adaptasi jaringan dan strides ringan untuk membangkitkan muscle memory, ditutup sesi Kalibrasi di Pekan {$retestWeek} sebelum masuk latihan tempo/interval.";
            }
        }
        if ($foundation && !$easyOnly && !$isComeback) $notes[] = 'Blok fondasi. Evaluasi kebugaran sebelum mengejar waktu lomba atau tes maksimal.';
        if ($cautious && !$isComeback) $notes[] = 'Beban awal dikurangi karena jeda, pemulihan, frekuensi rendah atau riwayat cedera.';
        if (!$foundation && !$isComeback && $newToQuality) $notes[] = 'Belum terbiasa latihan cepat. Empat pekan pertama ringan, lalu tempo pendek bila sudah pulih.';
        if ($frequency < $form['frequency']) $notes[] = "Frekuensi dibatasi hingga {$frequency} hari lari sesuai kebiasaan dan level.";
        if ($byEffort) $notes[] = 'Gunakan tes bicara dan usaha ringan. Perbarui hasil tes sebelum memakai target pace.';

        $sessions = [];
        $runs = [];
        $effectiveBaseline = $usedComebackFloor ? $comebackFloor : ($baseline * ($cautious && !$isComeback ? 0.8 : ($isComeback ? 0.9 : 1.0)));
        $base = min($limit, $effectiveBaseline);
        $previousKey = -10;
        $qualitySessions = 0;
        $strengthCount = 0;
        $strengthType = $form['strength_type'] ?? 'bodyweight';
        if ($form['combine_plyometric'] ?? false) $strengthType = 'hybrid';
        if ($gentle || $foundation || $isComeback) {
            if (($form['include_strength'] ?? false) && $strengthType !== 'bodyweight' && $strengthType !== 'isometric') {
                $notes[] = 'Latihan kekuatan memakai beban tubuh/isometrik untuk melindungi tendon di fase awal.';
            }
            $strengthType = $postInjuryLayoff ? 'isometric' : 'bodyweight';
        }

        for ($w = 1; $w <= $weeks; $w++) {
            $first = 7 * ($w - 1);
            $remaining = $days - $first;
            $taper = $remaining <= $taperDays;
            $inRebuild = $isComeback && $w <= $rebuildWeeks && !$taper;
            $cutback = !$taper && $w % 4 === 0 && $w !== $retestWeek;
            if ($w > 1 && !$taper && !$cutback && $w % 4 !== 1) {
                $ramp = match (true) {
                    $postInjuryLayoff => 1.035,
                    $isComeback && $inRebuild => 1.08, // muscle memory rebuild ramp for healthy off-season comeback
                    $isComeback => 1.06,
                    ($cautious || $conservative) => 1.03,
                    default => 1.06,
                };
                $base = min($limit, $base * $ramp);
            }
            $phase = $taper
                ? 'Taper'
                : ($inRebuild
                    ? 'Rebuild'
                    : ($w <= max($rebuildWeeks + 1, floor($weeks * 0.3))
                        ? 'Base'
                        : ($w <= $weeks * 0.7 ? 'Build' : 'Peak')));
            if (!$taper && $trained && !$inRebuild) {
                $startPhase = $form['starting_phase'] ?? 'base';
                if ($startPhase === 'peak') $phase = 'Peak';
                if ($startPhase === 'build' && $phase === 'Base') $phase = 'Build';
            }
            $factor = match (true) {
                $cutback => 0.8,
                !$taper => 1,
                $remaining <= 7 => 0.5,
                $remaining <= 14 => 0.65,
                default => 0.8,
            };
            $budget = $base * $factor;
            $count = $isComeback && $inRebuild
                ? min($frequency, $w <= 2 ? 3 : 4)
                : min($frequency, $effectiveUsualDays + ($w > 2 ? 1 : 0));
            $count = max(2, min($count, count($available)));
            $slots = $this->slots($start->addDays($first), $available, $longDay, $count, $double);
            $weekKm = 0;
            $qualityCount = 0;
            $maxQuality = $double && !$taper && !$cutback && ($trained5k || $phase !== 'Base') ? 2 : 1;
            $stridesDone = false;
            $retestDone = false;
            $longShare = match (true) {
                $count <= 2 => 0.50,
                $count === 3 => 0.38,
                $goal === '42k' && !$taper && !$cutback && $budget >= 55 && in_array($phase, ['Build', 'Peak'], true) => 0.40,
                $goal === '42k' => 0.34,
                default => 0.30,
            };
            $ordinary = $budget * (1 - $longShare) / max(1, $count - 1);
            $longIndex = array_search($longDay, $slots, true);
            $candidates = [];
            foreach (array_keys($slots) as $offset) {
                $delta = abs($offset - $longIndex);
                if (min($delta, 7 - $delta) >= 2 && $first + $offset - $previousKey >= 2) {
                    $candidates[] = $offset;
                }
            }
            sort($candidates);
            $firstKey = $candidates[0] ?? -1;
            $secondKey = $candidates ? max($candidates) : -1;
            if ($maxQuality === 2) {
                $pair = $this->spacedPair($candidates);
                if ($pair) {
                    [$firstKey, $secondKey] = $pair;
                } else {
                    $maxQuality = 1;
                }
            }

            // Redistribute the existing budget before deciding whether the sets will fit.
            $keyKm = $ordinary;
            if ($trained5k && $candidates && $count > $maxQuality + 1) {
                $otherRuns = $count - 1 - $maxQuality;
                $spare = max(0, $ordinary - 15 / $easyPace) * $otherRuns;
                $extra = min($spare / $maxQuality, max(0, 5.4 - $ordinary));
                $keyKm += $extra;
                $ordinary -= $extra * $maxQuality / $otherRuns;
                if ($taper) $keyKm = min(5.4, $budget);
            }
            for ($i = 0; $i < min(7, $remaining); $i++) {
                $index = $first + $i;
                $date = $start->addDays($index);
                $until = $days - $index - 1;
                $inTaper = $until < $taperDays;
                $session = [
                    'day' => $index + 1, 'date' => $date->toDateString(), 'week' => $w, 'phase' => $inTaper ? 'Taper' : $phase,
                    'is_deload' => $cutback, 'load_screened' => true, 'type' => 'rest', 'workout_name' => 'Istirahat',
                    'description' => 'Pulihkan tenaga. Tidak perlu mengganti kilometer yang terlewat.',
                    'duration' => null, 'distance' => 0, 'target_pace' => null, 'quality_km' => 0,
                ];
                $gap = min(abs($i - $longIndex), 7 - abs($i - $longIndex));
                if ($until === 0) {
                    $session['workout_name'] = $foundation ? 'Evaluasi fondasi' : 'Hari target';
                    $session['description'] = 'Tinjau kesiapan dan kondisi hari ini. Jarak lomba tidak ditambahkan ke beban latihan.';
                } elseif ($until > 1 && isset($slots[$i])) {
                    $long = $gap === 0 && $until >= $taperDays;
                    $recent = array_filter($runs, fn ($day) => $index - $day <= 30, ARRAY_FILTER_USE_KEY);
                    $reference = max($index < 30 ? $longestInitial : 0, $recent ? max($recent) : 0);
                    $minutes = $long ? $screen['long_minutes'] : $screen['minutes'];
                    $refGrowth = ($isComeback && $inRebuild && !$postInjuryLayoff) ? 1.12 : 1.08;
                    $keyDay = $i === $firstKey || ($maxQuality === 2 && $i === $secondKey);
                    $km = min($long ? $budget * $longShare : ($keyDay ? $keyKm : $ordinary), $budget - $weekKm,
                        $minutes / $easyPace, $longLimit, $reference * ($w === 1 ? 1 : $refGrowth));
                    if (!$taper && $until < $taperDays) $km *= 0.75;
                    if ($until <= 3) $km = min($km, 25 / $easyPace);
                    $km = floor($km * 10) / 10;
                    if ($km * $easyPace >= 10) {
                        $runs[$index] = $km;
                        $weekKm += $km;
                        $isRebuildEffort = $byEffort || ($inRebuild && $w <= 2);
                        $session['distance'] = $km;
                        $session['minutes_limit'] = (int) $minutes;
                        $session['easy_pace'] = $easyPace;
                        $session['effort_only'] = $isRebuildEffort;
                        $session['type'] = $long ? 'long_run' : 'easy_run';
                        $session['workout_name'] = $long ? 'Lari panjang' : ($isRebuildEffort ? 'Lari santai / adaptasi' : 'Lari ringan');
                        $session['description'] = ($long ? 'Bangun ketahanan tanpa finis cepat.' : ($inRebuild ? 'Fase Rebuild: bangun ulang daya tahan tendon & aerobik.' : 'Bangun kapasitas aerobik.'))
                            .' Usaha 2-3/10, bisa bicara dalam kalimat penuh. Jalan bila perlu. Berhenti saat batas waktu tercapai.';
                        $session['target_pace'] = $isRebuildEffort
                            ? ($hasDiscountedComebackVdot ? 'Usaha 2-3/10 (~' . $this->builder->formatPace($easyPace) . ')' : 'Usaha 2-3/10')
                            : $this->builder->formatPace($easyPace);
                        $session['duration'] = $this->builder->calculateDuration($km, $easyPace);

                        // Stage 3 of Comeback: Calibration / Re-test checkpoint at end of Rebuild block
                        $doRetest = !$easyOnly && $isComeback && $retestWeek > 0 && $w === $retestWeek && !$retestDone
                            && !$long && $gap >= 2 && $until >= 7 && $km >= 2.0;
                        // Stage 2 of Comeback: Neuromuscular Strides (weeks 3..rebuildWeeks) to wake up muscle memory safely
                        $doStrides = !$easyOnly && $isComeback && $inRebuild && !$doRetest && !$stridesDone && !$long && !$cutback
                            && $w >= ($postInjuryLayoff ? 4 : 3) && $gap >= 2 && $km >= 2.0;
                        $eligible = !$foundation && !$inRebuild && !$doRetest && (!$cutback || ($trained5k && $double))
                            && $gap >= 2 && $index - $previousKey >= 2 && $until >= 4 && $count >= 3;
                        $quality = $eligible && ($phase !== 'Base' || $trained)
                            && $qualityCount < $maxQuality && ($qualityCount === 0 ? ($maxQuality === 1 || $i === $firstKey) : ($i === $secondKey && !$inTaper))
                            && $km >= ($isComeback || $trained5k ? 4.2 : 5.0)
                            && (!$gentle || $w > max(4, $rebuildWeeks)) && ($until >= 7 || $qualitySessions > 0);
                        $doStrides = $doStrides || ($trained && !$quality && !$stridesDone && !$long
                            && $km >= 3 && $gap >= 2 && $index - $previousKey >= 2 && $until >= 3
                            && ($i === $secondKey || $i === $firstKey) && $qualityCount < 2);

                        if ($doRetest) {
                            $session['type'] = 'threshold';
                            $session['workout_name'] = 'Tes Kalibrasi Comeback';
                            $session['target_pace'] = $hasDiscountedComebackVdot
                                ? 'Kontrol ~' . $this->builder->formatPace($paces['T'])
                                : 'Usaha 7/10 terkendali';
                            $session['quality_km'] = min($km, 3.0);
                            $session['description'] = 'Evaluasi kebugaran pasca-vakum: pemanasan 10–15 menit ringan, lalu lakukan Tes Cooper 12 menit atau 3–5 km usaha terkendali 7–8/10 (jangan all-out bila ada nyeri). Gunakan hasil ini untuk memperbarui VDOT sebelum masuk fase Build.';
                            $retestDone = true;
                            $previousKey = $index;
                        } elseif ($doStrides) {
                            $reps = $cutback || $inTaper ? 3 : ($w === 1 || $postInjuryLayoff ? 4 : 5);
                            $session['strides'] = $reps;
                            $session['workout_name'] = 'Lari ringan + strides';
                            $session['description'] = "Mulai 10 menit ringan. Dalam jarak sesi ini, sisipkan {$reps} x 15 detik akselerasi rileks di lintasan datar. Jog ringan 60-90 detik sampai pulih. Hindari sprint maksimal. Akhiri dengan lari ringan.";
                            $stridesDone = true;
                        } elseif ($quality) {
                            $hmVariety = $goal === '21k' && !$gentle && !$isComeback && !$inTaper && $qualityCount === 1 && in_array($phase, ['Build', 'Peak'], true);
                            $speed = ($shortRace || $hmVariety) && !$gentle && !$isComeback && !$inTaper
                                && ($qualityCount === 1 || ($maxQuality === 1 && ($phase === 'Peak' || ($phase === 'Build' && $qualitySessions % 2 === 1))));
                            if ($trained5k && $inTaper) $speed = true;
                            if ($cutback) $speed = false;
                            $this->quality($session, $paces, $goal, $gentle && !$isComeback, $inTaper, $qualitySessions, $speed, $trained5k);
                            $qualitySessions++;
                            $qualityCount++;
                        }
                        if ($long || $quality) $previousKey = $index;
                    }
                }
                $sessions[] = $session;
            }
        }
        if ($form['include_strength'] ?? false) {
            $strengthCount = $this->scheduleStrength($sessions, $available, $screen['minutes'], $strengthType, $gentle, $taperDays);
            $notes[] = $strengthCount
                ? "{$strengthCount} sesi kekuatan. Sesi gabungan tercantum pada hari lari. Durasi sudah termasuk penguatan."
                : 'Belum tersedia waktu untuk penguatan. Tambah hari atau waktu sesi biasa, lalu susun ulang.';
        }

        // Count only the work bouts. Re-check after strength has consumed part of the time budget.
        $peak = 0;
        $doubleWeeks = 0;
        $noQualityWeeks = [];
        foreach (array_chunk($sessions, 7, true) as $week) {
            $distance = array_sum(array_column($week, 'distance'));
            $peak = max($peak, $distance);
            $excess = array_sum(array_column($week, 'quality_km')) - 0.20 * $distance;
            foreach ($week as $key => $run) {
                if ($excess <= 0.0001) break;
                if (empty($run['repetitions'])) continue;
                $unit = $run['rep_metres'] / 1000;
                $cap = max(1, $run['repetitions'] - (int) ceil($excess / $unit));
                $this->fitRepetitions($sessions[$key], $unit, $cap);
                if (isset($run['strength_description'])) {
                    $sessions[$key]['description'] .= "\nSetelah lari, pisahkan beberapa jam bila memungkinkan. ".$run['strength_description'];
                }
                $excess -= $run['quality_km'] - $sessions[$key]['quality_km'];
            }
        }
        foreach (array_chunk($sessions, 7) as $week) {
            $actualCount = count(array_filter(array_column($week, 'quality_km')));
            if ($actualCount === 2) $doubleWeeks++;
            if ($trained5k && !$actualCount && !$week[0]['is_deload'] && $week[0]['phase'] !== 'Taper') {
                $noQualityWeeks[] = $week[0]['week'];
            }
        }
        if ($noQualityWeeks) {
            $notes[] = 'Sesi kualitas belum muat pada pekan '.implode(', ', $noQualityWeeks).'. Periksa apakah ada waktu untuk lari minimal 4,2 km termasuk pemanasan dan pendinginan, dengan satu hari jeda dari lari panjang.';
        }
        if ($trained && $doubleWeeks) {
            $notes[] = "Dua sesi kualitas pada {$doubleWeeks} pekan. Pada pekan pemulihan dan taper, jumlah atau volume repetisi dikurangi.";
        } elseif ($trained && !$double) {
            $notes[] = match (true) {
                $qualityPreference === 'one' => 'Sesuai batas pilihanmu, maksimal satu sesi kualitas per pekan.',
                $screen['quality_experience'] !== 'twice' => 'Satu sesi utama mengikuti kebiasaan latihan cepatmu. Strides ringan dihitung terpisah.',
                !self::hasConsistentVolume($screen) => 'Dua sesi perlu riwayat rata-rata minimal 30 km dan setidaknya 24 km setiap pekan. Jika sesuai, konfirmasi konsistensi atau isi jarak empat pekan di Jadwalmu.',
                default => 'Satu sesi kualitas disesuaikan dengan jarak lomba dan beban lari panjang.',
            };
        }
        $totalKm = array_sum(array_column($sessions, 'distance'));
        $totalHard = array_sum(array_column($sessions, 'quality_km'));
        $longest = max(array_column($sessions, 'distance'));
        if ($strengthCount > 0) {
            if (in_array($strengthType, ['hybrid', 'plyometric'], true)) {
                $notes[] = 'Pliometrik hanya pada sesi kekuatan mandiri yang cukup panjang ketika segar. Hari gabungan memakai latihan kekuatan tanpa lompatan.';
            }
            $skipped = [];
            foreach (array_chunk($sessions, 7) as $week) {
                if ($week[0]['phase'] !== 'Taper' && !array_column($week, 'strength_minutes')) $skipped[] = $week[0]['week'];
            }
            if ($skipped) $notes[] = 'Kekuatan tidak muat pada pekan '.implode(', ', $skipped).'. Tambah waktu sesi atau sediakan hari lain jika sudah pulih.';
        }
        if ($double && !$doubleWeeks) {
            $days = array_filter($available, fn ($d) => abs($d - $longDay) >= 2 && abs($d - $longDay) <= 5);
            sort($days);
            $notes[] = !$this->spacedPair($days)
                ? 'Sesi kedua belum muat. Dua sesi kualitas dan lari panjang masing-masing perlu satu hari jeda. Contoh yang sesuai adalah Selasa, Kamis, dan Minggu.'
                : 'Sesi kedua belum muat dalam batas jarak atau durasi latihan, termasuk pemanasan dan pendinginan.';
        }
        if ($peak < $limit * 0.95) $notes[] = 'Jarak puncak disesuaikan dengan waktu latihan, kenaikan jarak bertahap, dan pemulihan.';
        if ($peak < ($assessment['min_required_peak_mileage'] ?? 0)) $notes[] = 'Volume aktual di bawah estimasi kebutuhan target. Tinjau ulang jarak, waktu lomba atau tanggal bersama pelatih.';
        return [
            'sessions' => $sessions,
            'coaching' => [
                'baseline' => round($usedComebackFloor ? $comebackFloor : $baseline, 1), 'peak' => round($peak, 1), 'longest' => $longest,
                'strength_sessions' => $strengthCount, 'double_quality_weeks' => $doubleWeeks,
                'quality_km' => round($totalHard, 1), 'total_km' => round($totalKm, 1),
                'effort_only' => $byEffort, 'notes' => $notes,
                'comeback_mode' => $isComeback,
                'rebuild_weeks' => $rebuildWeeks,
                'retest_week' => $easyOnly ? 0 : $retestWeek,
            ],
        ];
    }

    /** Keep a single calendar entry per day, including run + strength combinations. */
    private function scheduleStrength(array &$sessions, array $available, int $minutes, string $mode, bool $gentle, int $taperDays): int
    {
        $total = 0;
        $last = -10;
        $end = count($sessions) - 1;
        $isKey = static fn ($s) => $s && ($s['type'] === 'long_run' || $s['quality_km'] > 0);
        foreach (array_chunk($sessions, 7, true) as $week) {
            $options = [];
            foreach ($week as $index => $s) {
                if ($end - $index < $taperDays || $index - $last < 2 || $s['type'] === 'long_run'
                    || !in_array(CarbonImmutable::parse($s['date'])->dayOfWeekIso, $available, true)
                    || $isKey($sessions[$index + 1] ?? null)) continue;
                $run = $s['distance'] > 0;
                if (!$run && $isKey($sessions[$index - 1] ?? null)) continue;
                $runTime = $run ? $s['distance'] * $s['easy_pace'] : 0;
                $free = $minutes - $runTime;
                $block = !$run ? min(25, $minutes) : ($free >= 15 ? 15 : 10);
                if ($block < 10) continue;
                if ($free < $block) {
                    // Reserve the block inside the daily limit. Keep enough running for the prescribed set.
                    if ($minutes - $block < 15 || ($isKey($s) && empty($s['repetitions']))) continue;
                    $room = ($minutes - $block) / $s['easy_pace'];
                    if (($isKey($s) && $room < 4.2) || (isset($s['strides']) && $room < 3.5)) continue;
                }
                $options[$index] = [$block, !$run ? 4 : ($isKey($s) ? 3 : ($free >= $block ? 2 : 1))];
            }
            $chosen = [];
            $best = 0;
            foreach ($options as $i => [$block, $score]) {
                if ($score > $best) {
                    $chosen = [$i];
                    $best = $score;
                }
                if ($gentle || $week[$i]['is_deload']) continue;
                foreach ($options as $j => [, $other]) {
                    if ($j - $i < 2 || $score + $other + 5 <= $best) continue;
                    $chosen = [$i, $j];
                    $best = $score + $other + 5;
                }
            }
            foreach ($chosen as $index) {
                $s = &$sessions[$index];
                $block = $options[$index][0];
                $run = $s['distance'] > 0;
                $short = $block <= 15 || $s['is_deload'];
                $rounds = $short ? 1 : 2;
                $exercises = match ($mode) {
                    'isometric' => 'wall sit 20-30 detik, tahan calf raise 20-30 detik, side plank 15-25 detik per sisi',
                    'gym' => 'goblet squat 6 repetisi, Romanian deadlift 6 repetisi, calf raise 8 repetisi',
                    'plyometric', 'hybrid' => !$run && !$short
                        ? 'pogo ringan 2 x 8 saat segar, split squat 6 per sisi, calf raise 8 repetisi'
                        : 'split squat 6 per sisi, calf raise 10 repetisi, side plank 20 detik per sisi',
                    default => 'squat 8 repetisi, glute bridge 10 repetisi, calf raise 10 repetisi',
                };
                $goalText = match ($mode) {
                    'isometric' => 'Tujuan: kapasitas tendon & stabilitas panggul dengan risiko rendah.',
                    'gym' => 'Tujuan: kekuatan maksimal tungkai & ekonomi lari.',
                    'plyometric', 'hybrid' => 'Tujuan: kekakuan tendon, tenaga elastis & stabilitas lutut/betis.',
                    default => 'Tujuan: ketahanan otot dasar & pencegahan cedera.',
                };
                $altText = match ($mode) {
                    'gym' => 'Alternatif tanpa gym: split squat + single-leg RDL + calf raise beban tubuh.',
                    'plyometric', 'hybrid' => 'Alternatif saat lelah: ganti lompatan dengan calf raise lambat 3 detik turun.',
                    default => 'Alternatif progresi: tambah beban ransel/dumbbell ringan bila 2 putaran terasa mudah.',
                };
                $progText = $s['is_deload']
                    ? 'Progresi pekan pemulihan: pertahankan teknik ringan, kurangi volume.'
                    : match ($s['phase'] ?? 'Base') {
                        'Base', 'Rebuild' => 'Progresi Base: fokus kontrol tempo & teknik penuh.',
                        'Build' => 'Progresi Build: tambah beban ringan 5-10% atau 1-2 repetisi bila segar.',
                        default => 'Progresi Peak: pertahankan kualitas tenaga, hindari kelelahan otot.',
                    };
                $combinedNote = ($run && ($s['quality_km'] ?? 0) > 0)
                    ? "\nSetelah lari kualitas (idealnya jeda 4-6 jam agar kaki tetap segar). "
                    : ($run ? "\nSetelah lari, pisahkan beberapa jam bila memungkinkan. " : '');
                $instruction = "Kekuatan {$block} menit. {$goalText} Pemanasan gerak ringan, {$rounds} putaran: {$exercises}. Jeda 60-90 detik. {$progText} {$altText} Sisakan 2-3 repetisi, hentikan bila nyeri.";
                $s['strength_minutes'] = $block;
                $s['strength_description'] = $instruction;
                if ($run) {
                    $s['minutes_limit'] = $minutes - $block;
                    $s['distance'] = min($s['distance'], floor($s['minutes_limit'] / $s['easy_pace'] * 10) / 10);
                    if (!empty($s['repetitions'])) {
                        $this->fitRepetitions($s, $s['rep_metres'] / 1000, $s['repetitions']);
                    }
                    $s['workout_name'] .= ' + kekuatan';
                    $s['description'] .= $combinedNote.$instruction;
                } else {
                    $s['type'] = 'strength';
                    $s['workout_name'] = 'Kekuatan';
                    $s['description'] = $instruction;
                }
                $s['duration'] = $this->sessionDuration($s, $s['easy_pace'] ?? 0);
                $last = $index;
                $total++;
                unset($s);
            }
        }
        return $total;
    }

    /** Preserve the original load ceiling when a later calendar check-in changes pace. */
    public function adaptSession(array $session, array $paces, float $factor, bool $fatigued): array
    {
        if (($session['distance'] ?? 0) <= 0) return $session;

        $pace = $session['effort_only'] ? $session['easy_pace'] : max($session['easy_pace'], $paces['E']);
        $distance = min($session['distance'] * min(1, $factor), $session['minutes_limit'] / $pace);
        $distance = floor($distance * 10 + 0.00001) / 10;
        if ($distance < $session['distance'] || $fatigued) {
            $session['type'] = 'easy_run';
            $session['workout_name'] = 'Lari ringan';
            $session['target_pace'] = 'Usaha 2-3/10';
            $session['effort_only'] = true;
            $session['quality_km'] = 0;
            unset($session['repetitions'], $session['rep_metres'], $session['strides'], $session['work_pace'], $session['rep_time'], $session['pace_zone']);
            if ($fatigued) unset($session['strength_minutes'], $session['strength_description']);
            $session['description'] = 'Pemulihan. Jaga usaha ringan dan hentikan bila timbul nyeri.';
            if ($distance * $pace < 10) {
                $session['type'] = 'rest';
                $session['workout_name'] = 'Istirahat';
                $session['description'] = 'Pulihkan tenaga tanpa mengejar jarak.';
                $session['target_pace'] = null;
                $distance = 0;
            }
        }
        $session['distance'] = $distance;
        if ($distance <= 0) unset($session['strength_minutes'], $session['strength_description']);
        if (isset($session['strength_minutes']) && !str_contains($session['description'], $session['strength_description'])) {
            $session['workout_name'] .= ' + kekuatan';
            $session['description'] .= "\n".$session['strength_description'];
        }
        $session['duration'] = $distance > 0 ? $this->sessionDuration($session, $pace) : null;

        return $session;
    }

    /** Both gaps must leave at least one day between efforts, even when the week repeats. */
    private function spacedPair(array $offsets): array
    {
        foreach ($offsets as $first) {
            foreach (array_reverse($offsets) as $second) {
                $gap = $second - $first;
                if ($gap >= 2 && $gap <= 5) return [$first, $second];
            }
        }

        return [];
    }

    /** Anchor the preferred long run and spread other runs across available days. */
    private function slots(CarbonImmutable $start, array $available, int $longDay, int $count, bool $double): array
    {
        $options = [];
        for ($i = 0; $i < 7; $i++) {
            $day = $start->addDays($i)->dayOfWeekIso;
            if (in_array($day, $available, true)) $options[$i] = $day;
        }
        $index = array_search($longDay, $options, true);
        $selected = [$index => $longDay];
        // Secure both quality days before filling easy days, including spacing across the week boundary.
        if ($double) {
            $keys = array_filter(array_keys($options), fn ($i) => abs($index - $i) >= 2 && abs($index - $i) <= 5);
            foreach ($this->spacedPair($keys) as $i) {
                $selected[$i] = $options[$i];
            }
        }
        while (count($selected) < $count) {
            $scores = [];
            foreach (array_diff_key($options, $selected) as $i => $day) {
                $gaps = array_map(fn ($j) => min(abs($i - $j), 7 - abs($i - $j)), array_keys($selected));
                // Prefer the largest gap, then avoid sandwiching another run or running after the long day.
                $adjacent = count(array_keys($gaps, 1, true));
                $afterLong = $i === ($index + 1) % 7;
                $beforeLong = $i === ($index + 6) % 7;
                $scores[$i] = 100 * min($gaps) - 10 * $adjacent - 2 * $afterLong - $beforeLong;
            }
            arsort($scores);
            $next = array_key_first($scores);
            $selected[$next] = $options[$next];
        }
        return $selected;
    }

    private function quality(array &$session, array $paces, string $goal, bool $gentle, bool $taper, int $previous, bool $speed, bool $trained5k): void
    {
        $base = $session['phase'] === 'Base';
        $peak = $session['phase'] === 'Peak';
        $marathon = !$gentle && $goal === '42k' && $session['phase'] !== 'Build';
        $shortReps = $trained5k && $speed && $base;
        $specific = $goal === '5k' && $speed && ($peak || $taper);
        $unit = match (true) {
            $shortReps => 0.2,
            $specific && $taper => 0.4,
            $trained5k && $session['is_deload'] => 0.6,
            $speed && $peak && $session['distance'] >= 6 => $goal === '10k' ? 1.0 : 0.8,
            $speed => 0.4,
            $marathon => 1.0,
            $gentle || $taper => 0.6,
            $base => 0.8,
            default => 1.0,
        };
        $cap = match (true) {
            $shortReps => min(6, 4 + ($session['week'] - 1) * 2),
            $specific && $taper => 3,
            $trained5k && $session['is_deload'] => 2,
            $taper => 2, $gentle => 3, $base => min(3, 2 + $previous),
            $speed && !$peak => $previous <= 2 ? 5 : 6,
            !$speed && ($peak || $previous <= 1) => 3,
            default => 4,
        };
        $session['type'] = $speed ? 'interval' : ($marathon ? 'marathon_pace' : 'threshold');
        $session['workout_name'] = $speed ? 'Interval' : ($marathon ? 'Pace maraton' : 'Tempo terkendali');
        $workPace = $paces[$speed ? 'I' : ($marathon ? 'M' : 'T')];
        if ($shortReps) {
            $session['workout_name'] = 'Repetisi pendek';
            $workPace = $paces['R'];
        } elseif ($specific) {
            $session['workout_name'] = $taper ? 'Aktivasi 5K' : 'Ritme 5K';
            $workPace = $paces['specific_5k'] ?? $paces['I'];
        } elseif ($speed && $peak) {
            $workPace = $goal === '10k' ? $paces['T'] : ($paces['I'] + $paces['T']) / 2;
        }
        $session['pace_zone'] = match (true) {
            $shortReps => 'R', $specific => 'specific_5k', $speed => 'I', $marathon => 'M', default => 'T',
        };
        $session['work_pace'] = $workPace;
        $session['target_pace'] = $this->builder->formatPace($workPace);
        $this->fitRepetitions($session, $unit, $cap);
    }

    private function fitRepetitions(array &$session, float $unit, int $cap): void
    {
        if ($session['distance'] < 5.2 && $unit >= 0.8) {
            $unit = $session['type'] === 'interval' ? 0.4 : 0.6;
        }
        // 1.5 km warm-up, at least 1 km cool-down. Recovery is only between repetitions.
        $reps = (int) min($cap, floor(($session['distance'] - 2.3 + 1e-6) / ($unit + 0.2)));
        $work = round($unit * $reps, 1);
        $cool = round($session['distance'] - 1.5 - $work - ($reps - 1) * 0.2, 1);
        $session['quality_km'] = $work;
        $session['repetitions'] = $reps;
        $session['rep_metres'] = (int) ($unit * 1000);
        $speed = $session['type'] === 'interval';
        $marathon = $session['type'] === 'marathon_pace';
        $purpose = match (true) {
            $speed && $unit === 0.2 => 'Jaga langkah cepat dan rileks. Hindari sprint maksimal.',
            $session['pace_zone'] === 'specific_5k' =>
                'Kenali ritme 5K. Turunkan kecepatan bila ritme sulit dijaga.',
            $speed => 'Latih kecepatan aerobik, usaha 8/10.',
            $marathon => 'Latih ritme lomba, usaha 5-6/10.',
            default => 'Latih ambang, usaha 6-7/10.',
        };
        $session['rep_time'] = gmdate('i:s', (int) round($unit * $session['work_pace'] * 60));
        $recovery = $reps > 1 ? ' Jog 200 m di antara repetisi.' : '';
        $session['description'] = "{$purpose} Pemanasan 1,5 km ringan. {$reps} x {$session['rep_metres']} m {$session['target_pace']} (sekitar {$session['rep_time']} per repetisi).{$recovery}"
            ." Pendinginan {$cool} km ringan. Pace hanya untuk repetisi. Ganti dengan lari ringan bila belum pulih.";
        $session['duration'] = $this->sessionDuration($session, $session['easy_pace']);
    }

    private function sessionDuration(array $session, float $easyPace): string
    {
        $work = $session['quality_km'] ?? 0;
        $minutes = ($session['distance'] - $work) * $easyPace + $work * ($session['work_pace'] ?? $easyPace);
        return gmdate('H:i:s', (int) round(60 * ($minutes + ($session['strength_minutes'] ?? 0))));
    }
}
