<?php

namespace Tests\Feature;

use Tests\TestCase;

class ScreenedRunningPlanTest extends TestCase
{
    private function profile(): array
    {
        $start = today()->next('Wednesday');

        return [
            'start_date' => $start->toDateString(),
            'target_date' => $start->copy()->addDays(83)->toDateString(),
            'pb_distance' => '5k', 'pb_time' => '00:25:00',
            'target_distance' => '10k', 'goal_time' => '00:52:00',
            'runner_level' => 'intermediate', 'age' => 32, 'gender' => 'female',
            'weekly_mileage' => 55, 'frequency' => 4, 'long_run_day' => 'sunday',
            'force_infeasible_ack' => true, 'include_strength' => true,
            'screening' => [
                'km' => [36, 36, 30, 34], 'usual_days' => 4, 'longest' => 10,
                'minutes' => 55, 'long_minutes' => 95, 'days' => [1, 3, 4, 5, 7],
                'quality_experience' => 'regular', 'benchmark' => 'recent', 'readiness' => 'ready', 'recovery' => 'normal',
            ],
        ];
    }

    public function test_screening_cannot_be_skipped_or_overridden(): void
    {
        $input = $this->profile();
        foreach (['readiness' => 'pause', 'days' => [1, 2, 3, 4], 'km' => [20, 20, 0, 0], 'minutes' => 0] as $key => $value) {
            $bad = $input;
            $bad['screening'][$key] = $value;
            $this->postJson(route('generator.screened'), $bad)->assertUnprocessable()->assertJsonValidationErrors('screening.'.$key);
        }
        unset($input['screening']);
        $this->postJson(route('generator.screened'), $input)->assertUnprocessable()->assertJsonValidationErrors('screening');
    }

    public function test_calendar_budget_spacing_and_taper(): void
    {
        $input = $this->profile();
        $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        $this->assertEquals(32, $plan['coaching']['baseline']);
        $this->assertCount(84, $plan['sessions']);
        $this->assertSame($input['target_date'], $plan['sessions'][83]['date']);
        $this->assertGreaterThan(0, $plan['coaching']['quality_km']);
        $lastKey = -10;
        $weekly = [];
        $runs = [];
        foreach ($plan['sessions'] as $s) {
            $day = $s['day'];
            $weekday = (int) date('N', strtotime($s['date']));
            $weekly[$s['week']] = ($weekly[$s['week']] ?? 0) + $s['distance'];
            if ($s['type'] === 'rest') continue;
            $this->assertContains($weekday, $input['screening']['days']);
            if ($s['type'] === 'long_run') $this->assertSame(7, $weekday);
            if ($s['type'] === 'strength' || $s['type'] === 'long_run' || $s['quality_km'] > 0) {
                $this->assertGreaterThanOrEqual(2, $day - $lastKey);
                $lastKey = $day;
            }
            if ($s['distance'] <= 0) continue;
            $recent = array_filter($runs, fn ($d) => $day - $d <= 30, ARRAY_FILTER_USE_KEY);
            $reference = max($day <= 30 ? 10 : 0, $recent ? max($recent) : 0);
            $this->assertLessThanOrEqual(1.08 * $reference, $s['distance']);
            $runs[$day] = $s['distance'];
            [$h, $m, $sec] = explode(':', $s['duration']);
            $this->assertLessThanOrEqual($s['type'] === 'long_run' ? 95 : 55, 60 * $h + $m + $sec / 60);
        }
        $this->assertLessThanOrEqual(32, $weekly[1]);
        $this->assertLessThanOrEqual(55, max($weekly));
        $this->assertLessThan($weekly[3], $weekly[4]);
        $this->assertLessThan($weekly[11], $weekly[12]);
    }

    public function test_returning_runner_uses_effort_and_partial_final_week(): void
    {
        $input = $this->profile();
        $input['target_date'] = today()->next('Wednesday')->addDays(80)->toDateString();
        $input['screening']['km'] = [0, 14, 20, 16];
        $input['screening']['benchmark'] = 'old';
        $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        $this->assertCount(81, $plan['sessions']);
        $this->assertEquals(0, $plan['coaching']['quality_km']);
        $this->assertTrue($plan['coaching']['effort_only']);
        $this->assertLessThanOrEqual(10, array_sum(array_column(array_slice($plan['sessions'], 0, 7), 'distance')));
    }

    public function test_checkin_does_not_raise_short_runs_or_preserve_speed_when_tired(): void
    {
        $planner = app(\App\Services\ScreenedRunningPlan::class);
        $paces = ['E' => 7];
        $run = ['type' => 'easy_run', 'distance' => 2, 'effort_only' => true, 'easy_pace' => 9, 'minutes_limit' => 20];
        $this->assertEquals(2, $planner->adaptSession($run, $paces, 1.35, false)['distance']);
        $run = array_merge($run, ['type' => 'threshold', 'quality_km' => 2, 'distance' => 6, 'minutes_limit' => 50]);
        $adjusted = $planner->adaptSession($run, $paces, 0.8, true);
        $this->assertSame('easy_run', $adjusted['type']);
        $this->assertEquals(0, $adjusted['quality_km']);
        $this->assertEquals(4.8, $adjusted['distance']);
    }

    public function test_short_horizon_incorrect_time_and_invalid_day_selection_are_rejected(): void
    {
        $input = $this->profile();
        foreach (['target_date' => today()->addDays(28)->toDateString(), 'pb_time' => '00:00:00', 'goal_time' => '01:60:00'] as $field => $value) {
            $this->postJson(route('generator.screened'), array_merge($input, [$field => $value]))
                ->assertUnprocessable()->assertJsonValidationErrors($field);
        }
        $input['screening']['days'] = [1, 3, 7, 7];
        $this->postJson(route('generator.screened'), $input)->assertUnprocessable();
    }

    public function test_all_targets_respect_a_three_day_schedule_and_beginner_limits(): void
    {
        $input = $this->profile();
        $input['screening']['quality_experience'] = 'none';
        $input['screening']['days'] = [2, 4, 6];
        $input['frequency'] = 3;
        $input['long_run_day'] = 'saturday';
        $input['runner_level'] = 'beginner';
        foreach (['cooper12' => '12:00', '5k' => '26:00', '10k' => '56:00', '21k' => '02:10:00', '42k' => '04:40:00'] as $target => $time) {
            $input['target_distance'] = $target;
            $input['goal_time'] = $time;
            $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
            $this->assertEquals(0, array_sum(array_column(array_slice($plan['sessions'], 0, 28), 'quality_km')));
            foreach (array_chunk($plan['sessions'], 7) as $week) {
                $running = array_filter($week, fn ($s) => $s['distance'] > 0);
                $this->assertLessThanOrEqual(3, count($running));
                $this->assertLessThanOrEqual(0.2 * array_sum(array_column($week, 'distance')), array_sum(array_column($week, 'quality_km')));
                foreach ($running as $run) {
                    $this->assertContains((int) date('N', strtotime($run['date'])), [2, 4, 6]);
                }
            }
        }
    }

    public function test_flexible_week_does_not_cluster_runs_next_to_long_day(): void
    {
        $input = $this->profile();
        $input['screening']['days'] = range(1, 7);
        $input['start_date'] = today()->next('Monday')->toDateString();
        $input['target_date'] = today()->next('Monday')->addDays(83)->toDateString();
        $sessions = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data.sessions');
        $this->assertSame('rest', $sessions[0]['type']);
        $this->assertSame('long_run', $sessions[6]['type']);
        $this->assertSame('rest', $sessions[7]['type']);
        $this->assertCount(4, array_filter(array_slice($sessions, 0, 7), fn ($s) => $s['distance'] > 0));
    }

    private function trained5k(string $pb = '21:40', string $goal = '21:15'): array
    {
        $input = $this->profile();
        $start = today()->next('Monday');
        $input['start_date'] = $start->toDateString();
        $input['target_date'] = $start->copy()->addDays(41)->toDateString();
        $input['target_distance'] = '5k';
        $input['pb_time'] = $pb;
        $input['goal_time'] = $goal;
        $input['screening']['km'] = [40, 40, 40, 40];
        $input['screening']['longest'] = 14;
        $input['screening']['days'] = [2, 4, 6, 7];
        $input['screening']['quality_experience'] = 'twice';
        $input['force_infeasible_ack'] = false;
        $input['weekly_mileage'] = 48;
        return $input;
    }

    public function test_trained_5k_gets_speed_and_strength_on_four_available_days(): void
    {
        foreach ([['21:40', '21:15'], ['20:50', '20:20']] as [$pb, $goal]) {
            $input = $this->trained5k($pb, $goal);
            $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
            $this->assertSame(6, $plan['weeks']);
            $this->assertSame(6, $plan['feasibility']['min_weeks']);
            $this->assertCount(42, $plan['sessions']);
            $weeks = array_chunk($plan['sessions'], 7);
            $this->assertSame('threshold', $weeks[0][1]['type']);
            $this->assertSame('interval', $weeks[0][3]['type']);
            $this->assertSame(200, $weeks[0][3]['rep_metres']);
            $this->assertSame(4, $weeks[0][3]['repetitions']);
            $this->assertSame('interval', $weeks[1][3]['type']);
            $this->assertSame('threshold', $weeks[1][1]['type']);
            $this->assertSame(800, $weeks[4][3]['rep_metres']);
            $this->assertTrue($weeks[3][0]['is_deload']);
            $this->assertCount(1, array_filter(array_column($weeks[3], 'quality_km')));
            $this->assertLessThan(array_sum(array_column($weeks[2], 'quality_km')), array_sum(array_column($weeks[3], 'quality_km')));
            $this->assertEmpty(array_column($weeks[5], 'strength_minutes'));
            $lastKey = -10;
            $lastStrength = -10;
            foreach ($weeks as $w => $week) {
                if ($w < 5) $this->assertCount($w === 3 ? 1 : 2, array_column($week, 'strength_minutes'));
                $this->assertLessThanOrEqual(0.20 * array_sum(array_column($week, 'distance')), array_sum(array_column($week, 'quality_km')));
                foreach ($week as $day) {
                    if ($day['type'] === 'long_run' || $day['quality_km'] > 0) {
                        $this->assertGreaterThanOrEqual(2, $day['day'] - $lastKey);
                        $lastKey = $day['day'];
                    }
                    if (isset($day['strength_minutes'])) {
                        $this->assertGreaterThanOrEqual(2, $day['day'] - $lastStrength);
                        $lastStrength = $day['day'];
                        $this->assertStringContainsString('Kekuatan', $day['description']);
                        $this->assertLessThanOrEqual(55, $day['strength_minutes'] + $day['distance'] * $day['easy_pace']);
                    }
                    if ($day['quality_km']) {
                        $this->assertEquals($day['quality_km'], $day['repetitions'] * $day['rep_metres'] / 1000);
                        $this->assertGreaterThanOrEqual(1, $day['distance'] - $day['quality_km'] - 1.5 - ($day['repetitions'] - 1) * 0.2);
                    }
                }
            }
        }
    }

    public function test_quick_pb_alone_does_not_grant_short_block_or_second_session(): void
    {
        $input = $this->trained5k();
        $input['screening']['recovery'] = 'tired';
        $this->postJson(route('generator.screened'), $input)->assertJsonValidationErrors('target_date');
        $input['screening']['recovery'] = 'normal';
        $input['screening']['quality_experience'] = 'regular';
        $input['include_strength'] = false;
        $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        $this->assertSame(0, $plan['coaching']['double_quality_weeks']);
        $this->assertEmpty(array_column($plan['sessions'], 'strength_minutes'));
        $this->assertContains('interval', array_column($plan['sessions'], 'type'));
    }

    public function test_time_limited_days_include_strength_without_extra_mileage(): void
    {
        $input = $this->trained5k();
        $input['screening']['minutes'] = 35;
        $input['screening']['km'] = [30, 30, 30, 30];
        $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        foreach (array_chunk($plan['sessions'], 7) as $week) {
            if ($week[0]['phase'] !== 'Taper') {
                $this->assertNotEmpty(array_column($week, 'strength_minutes'));
            }
            foreach ($week as $day) {
                if (!$day['distance'] || $day['type'] === 'long_run') continue;
                $this->assertLessThanOrEqual(35, $day['distance'] * $day['easy_pace'] + ($day['strength_minutes'] ?? 0));
            }
        }
        $input['screening']['minutes'] = 15;
        $this->postJson(route('generator.screened'), $input)->assertJsonValidationErrors('screening.days');
    }

    public function test_manual_average_and_weekday_long_run_work_without_gender(): void
    {
        $input = $this->trained5k();
        unset($input['screening']['km']);
        $input['gender'] = null;
        $input['screening']['average_km'] = 40;
        $input['screening']['days'] = [1, 2, 4, 5];
        $input['long_run_day'] = 'friday';
        $input['quality_preference'] = 'one';
        $this->postJson(route('generator.screened'), $input)->assertJsonValidationErrors('target_date');
        $input['screening']['consistent_weeks'] = true;
        $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        $this->assertEquals(40, $plan['coaching']['baseline']);
        $this->assertStringContainsString('perkiraan', implode(' ', $plan['coaching']['notes']));
        $this->assertSame(0, $plan['coaching']['double_quality_weeks']);
        $this->assertGreaterThan(0, $plan['coaching']['strength_sessions']);
        $this->assertContains('long_run', array_column($plan['sessions'], 'type'));
        foreach ($plan['sessions'] as $session) {
            if ($session['type'] === 'rest' || $session['date'] === $input['target_date']) continue;
            $day = (int) date('N', strtotime($session['date']));
            $this->assertContains($day, $input['screening']['days']);
            if ($session['type'] === 'long_run') $this->assertSame(5, $day);
        }
    }

    public function test_eight_week_5k_has_two_spaced_sessions_from_base_and_specific_pace_at_peak(): void
    {
        $input = $this->trained5k('20:00', '19:24');
        $input['target_date'] = today()->next('Monday')->addDays(55)->toDateString();
        $input['screening']['minutes'] = 45;
        foreach ([[4, 40, [2, 4, 6, 7]], [6, 30, range(1, 7)], [4, 40, range(1, 7)]] as [$days, $km, $available]) {
            $input['screening']['days'] = $available;
            $input['frequency'] = $input['screening']['usual_days'] = $days;
            $input['screening']['km'] = array_fill(0, 4, $km);
            $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
            $this->assertSame('FEASIBLE', $plan['feasibility']['feasibility']);
            $this->assertSame(6, $plan['coaching']['double_quality_weeks']);
            $this->assertGreaterThan(0, $plan['coaching']['strength_sessions']);
            $last = -10;
            foreach (array_chunk($plan['sessions'], 7) as $w => $week) {
                $work = array_values(array_filter($week, fn ($d) => $d['quality_km'] > 0));
                $this->assertCount(in_array($w, [3, 7]) ? 1 : 2, $work, "Week ".($w + 1));
                $distance = array_sum(array_column($week, 'distance'));
                if (!$w) $this->assertLessThanOrEqual($km, $distance);
                $this->assertLessThanOrEqual($distance * 0.20 + 1e-6, array_sum(array_column($week, 'quality_km')));
                foreach ($week as $day) {
                    if ($day['type'] === 'long_run' || $day['quality_km'] > 0) {
                        $this->assertGreaterThanOrEqual(2, $day['day'] - $last);
                        $last = $day['day'];
                    }
                    if (!$day['quality_km']) continue;
                    $seconds = 60 * (($day['distance'] - $day['quality_km']) * $day['easy_pace']
                        + $day['quality_km'] * $day['work_pace'] + ($day['strength_minutes'] ?? 0));
                    $this->assertSame(gmdate('H:i:s', (int) round($seconds)), $day['duration']);
                    $this->assertLessThanOrEqual(45 * 60, $seconds);
                    $this->assertGreaterThanOrEqual(2, $day['repetitions']);
                }
                if ($w < 2) {
                    $this->assertSame(['T', 'R'], array_column($work, 'pace_zone'));
                    $this->assertSame(200, $work[1]['rep_metres']);
                }
                if (in_array($w, [5, 6, 7])) {
                    $specific = end($work);
                    $this->assertSame('@ 3:53 min/km', $specific['target_pace']);
                    $this->assertSame($specific['rep_metres'] === 800 ? '03:06' : '01:33', $specific['rep_time']);
                }
            }
        }
    }

    public function test_5k_respects_an_unavailable_second_day_heat_and_a_one_session_limit(): void
    {
        $input = $this->trained5k('20:00', '19:24');
        $input['target_date'] = today()->next('Monday')->addDays(55)->toDateString();
        $input['screening']['days'] = [1, 2, 4, 5];
        $input['long_run_day'] = 'friday';
        $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        $this->assertSame(0, $plan['coaching']['double_quality_weeks']);
        $this->assertStringContainsString('satu hari jeda', implode(' ', $plan['coaching']['notes']));
        $input['screening']['days'] = range(1, 7);
        $input['quality_preference'] = 'one';
        $input['is_tropical'] = true;
        $warm = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        $this->assertSame(0, $warm['coaching']['double_quality_weeks']);
        $this->assertGreaterThan(0, $warm['coaching']['quality_km']);
        foreach (['E', 'E_high', 'E_low', 'T', 'I', 'specific_5k'] as $zone) {
            $this->assertGreaterThan($plan['paces'][$zone], $warm['paces'][$zone]);
        }
    }

    public function test_an_average_alone_does_not_unlock_double_quality_weeks(): void
    {
        $input = $this->trained5k();
        unset($input['screening']['km']);
        $input['screening']['average_km'] = 40;
        $input['target_date'] = today()->next('Monday')->addDays(55)->toDateString();

        $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        $this->assertSame(8, $plan['weeks']);
        $this->assertSame(0, $plan['coaching']['double_quality_weeks']);
        $this->assertGreaterThan(0, $plan['coaching']['quality_km']);
    }

    public function test_easy_preference_removes_speedwork_and_strides(): void
    {
        $input = $this->profile();
        $input['quality_preference'] = 'easy';
        $plan = $this->postJson(route('generator.screened'), $input)->assertOk()->json('data');
        $this->assertEquals(0, $plan['coaching']['quality_km']);
        $this->assertEmpty(array_column($plan['sessions'], 'strides'));
        $this->assertGreaterThan(0, $plan['coaching']['strength_sessions']);
    }

    public function test_conflicting_history_and_unavailable_long_day_are_rejected(): void
    {
        $input = $this->profile();
        $input['screening']['average_km'] = 40;
        $this->postJson(route('generator.screened'), $input)->assertJsonValidationErrors('screening.km');
        unset($input['screening']['average_km']);
        $input['long_run_day'] = 'tuesday';
        $this->postJson(route('generator.screened'), $input)->assertJsonValidationErrors('screening.days');
    }
}
