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
}
