<?php

namespace Tests\Feature\Coach;

use App\Http\Controllers\Coach\AthleteController;
use App\Http\Controllers\Coach\ProgramController;
use App\Models\Program;
use App\Models\ProgramEnrollment;
use App\Models\ProgramSessionTracking;
use App\Models\User;
use App\Services\CoachRunningPlan;
use App\Services\DanielsRunningService;
use App\Services\ProgramSessionReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class CoachWorkflowTest extends TestCase
{
    private function input(): array
    {
        $start = today()->next('Monday');

        return [
            'start_date' => $start->toDateString(), 'target_date' => $start->copy()->addDays(55)->toDateString(),
            'current_vdot' => app(DanielsRunningService::class)->calculateVDOT('00:20:00', '5k'),
            'goal_time' => '19:24', 'target_distance' => '5k', 'weekly_mileage' => 44,
            'frequency' => 4, 'long_run_day' => 'sunday', 'runner_level' => 'intermediate',
            'starting_phase' => 'base', 'intensity_tone' => 'standard', 'injury_history' => 'none',
            'quality_preference' => 'auto', 'include_strength' => true, 'strength_type' => 'bodyweight',
            'is_tropical' => false,
            'screening' => [
                'km' => [40, 40, 40, 40], 'usual_days' => 4, 'longest' => 12, 'minutes' => 60,
                'long_minutes' => 90, 'days' => [2, 4, 6, 7], 'benchmark' => 'recent',
                'quality_experience' => 'twice', 'recovery' => 'normal', 'readiness' => 'ready',
            ],
        ];
    }

    public function test_trained_runner_gets_specific_paces_and_an_eight_week_block(): void
    {
        $input = $this->input();
        $plan = app(CoachRunningPlan::class)->generate($input);
        $this->assertCount(56, $plan['sessions']);
        $this->assertEquals($input['current_vdot'], $plan['initial_vdot']);
        $this->assertGreaterThan($plan['initial_vdot'], $plan['target_vdot']);
        $this->assertSame([2, 2, 2, 1, 2, 2, 2, 1], array_column($plan['weekly'], 'quality'));
        $this->assertGreaterThan(0, array_sum(array_column($plan['weekly'], 'strength')));
        $this->assertContains('03:06', array_column($plan['sessions'], 'rep_time'));
        $this->assertSame('Hari target', $plan['sessions'][55]['title']);
        $input['quality_preference'] = 'one';
        $this->assertSame(1, max(array_column(app(CoachRunningPlan::class)->generate($input)['weekly'], 'quality')));
    }

    public function test_vdot_endpoint_calculates_fitness_from_the_result(): void
    {
        $input = $this->input();
        $input['current_vdot'] = 80;
        $response = app(ProgramController::class)->generateVDOT(Request::create('/', 'POST', $input + [
            'duration_weeks' => 8, 'current_5k_time' => '00:20:00', 'target_5k_time' => '00:19:24',
        ]))->getData(true);
        $this->assertEquals($this->input()['current_vdot'], $response['initial_vdot']);
        $this->assertCount(56, $response['sessions']);
    }

    public function test_missing_readiness_is_rejected(): void
    {
        $input = $this->input();
        unset($input['screening']['readiness']);
        $this->expectException(ValidationException::class);
        app(CoachRunningPlan::class)->generate($input);
    }

    public function test_report_respects_program_weeks_and_partial_end(): void
    {
        $start = today()->subDays(16);
        $e = new ProgramEnrollment(['start_date' => $start, 'end_date' => today()->subDay()]);
        [$from, $to] = ProgramSessionReview::reportPeriod($e, 3);
        $this->assertTrue($from->isSameDay(today()->subDays(2)));
        $this->assertTrue($to->isYesterday());
        $this->assertSame([3, 30], ProgramSessionReview::progress($start, 8, today()));
        $this->assertSame([0, 0], ProgramSessionReview::progress(today()->addDay(), 8, today()));
        $this->assertFalse(ProgramSessionReview::isTraining(['day' => 1, 'type' => 'rest']));
        $this->assertFalse(ProgramSessionReview::isTraining(['day' => 1, 'type' => 'easy'], [1]));
        $this->expectException(ValidationException::class);
        ProgramSessionReview::reportPeriod($e, 4);
    }

    private function enrollment(): ProgramEnrollment
    {
        config(['database.default' => 'coach_test', 'database.connections.coach_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        DB::statement('create table programs (id integer primary key, coach_id integer, title text, slug text, is_active integer, is_published integer, duration_weeks integer, difficulty text, distance_target text, vdot_score real, target_time text, program_json text, created_at text, updated_at text)');
        DB::statement('create table program_enrollments (id integer primary key, runner_id integer, program_id integer, status text, start_date text, end_date text, current_vdot real, target_race_date text, reschedule_history text, created_at text, updated_at text)');
        DB::statement('create table program_session_tracking (id integer primary key, enrollment_id integer, session_day integer, status text, completed_at text, rescheduled_date text, strava_link text, coach_feedback text, coach_rating integer, created_at text, updated_at text)');
        DB::statement('create table strava_activities (id integer primary key, user_id integer, strava_activity_id integer, type text, distance_m real, start_date text, raw text)');
        DB::statement('create table notifications (id integer primary key, user_id integer, type text, title text, message text, reference_type text, reference_id integer, is_read integer, created_at text, updated_at text)');
        auth()->setUser((new User)->forceFill(['id' => 1, 'name' => 'Coach']));
        $program = Program::create(['coach_id' => 1, 'is_published' => true, 'program_json' => [
            'sessions' => [['day' => 1, 'distance' => 5, 'type' => 'easy_run']],
        ]]);

        return ProgramEnrollment::create(['program_id' => $program->id, 'runner_id' => 2, 'start_date' => today()->subDay(), 'status' => 'active']);
    }

    public function test_dashboard_uses_only_active_training_days_for_queue_and_weekly_totals(): void
    {
        $e = $this->enrollment();
        DB::statement('create table wallets (id integer primary key, user_id integer)');
        DB::statement('create table users (id integer primary key, name text, avatar text, email text, weekly_km_target integer, deleted_at text)');
        DB::statement('create table messages (id integer primary key, sender_id integer, receiver_id integer, is_read integer, deleted_at text)');
        DB::statement('create table custom_workouts (id integer primary key, runner_id integer, status text, completed_at text, deleted_at text)');
        DB::table('users')->insert(['id' => 2, 'name' => 'Runner']);
        $e->update(['start_date' => today()->startOfWeek(), 'reschedule_history' => ['deleted_session_days' => [2]]]);
        $e->program->update(['duration_weeks' => 1, 'program_json' => ['sessions' => [
            ['day' => 1, 'type' => 'easy_run', 'distance' => 5],
            ['day' => 2, 'type' => 'tempo'],
            ['day' => 3, 'type' => 'rest'],
        ]]]);

        $view = app(\App\Http\Controllers\Coach\DashboardController::class)->index();
        $this->assertSame('coach.dashboard', $view->name());
        $data = $view->getData();
        $this->assertSame(1, $data['coachMetrics']['weekly_scheduled']);
        $this->assertCount(1, $data['queueItems']);
        $this->assertSame('easy_run', $data['queueItems'][0]['type']);
    }

    public function test_apply_keeps_history_and_does_not_overwrite_the_public_template(): void
    {
        $e = $this->enrollment();
        $template = $e->program;
        $tracking = ProgramSessionTracking::create(['enrollment_id' => $e->id, 'session_day' => 1, 'status' => 'completed']);
        $input = $this->input() + ['vdot' => 80, 'sessions' => []];
        app(AthleteController::class)->applyAiProgram(Request::create('/', 'POST', $input), $e->id);
        $e->refresh();
        $this->assertNotEquals($template->id, $e->program_id);
        $this->assertFalse((bool) $e->program->is_published);
        $this->assertCount(1, $template->refresh()->program_json['sessions']);
        $this->assertCount(57, $e->program->program_json['sessions']);
        $this->assertSame('completed', $tracking->refresh()->status);
        $this->assertEqualsWithDelta($input['current_vdot'], $e->current_vdot, 0.1);
        $this->assertSame($input['target_date'], $e->end_date->toDateString());
    }

    public function test_linking_is_idempotent_and_review_requires_explicit_confirmation(): void
    {
        $e = $this->enrollment();
        DB::table('strava_activities')->insert(['user_id' => 2, 'strava_activity_id' => 123, 'start_date' => today()->subDay()->setTime(9, 0), 'distance_m' => 5040, 'type' => 'Run']);
        $review = new ProgramSessionReview;
        $this->assertSame(1, $review->linkRuns(2, today()->subDays(2), today()));
        $this->assertSame(0, $review->linkRuns(2, today()->subDays(2), today()));
        $row = ProgramSessionTracking::firstOrFail();
        $coach = app(AthleteController::class);
        $data = ['session_day' => 1, 'coach_rating' => 4];
        $coach->storeFeedback(Request::create('/', 'POST', $data), $e->id);
        $this->assertSame('pending', $row->refresh()->status);
        $coach->storeFeedback(Request::create('/', 'POST', $data + ['confirm_completion' => true]), $e->id);
        $this->assertSame('completed', $row->refresh()->status);
        $this->assertNotNull($row->completed_at);
    }

    public function test_replacement_will_not_erase_a_future_session_with_feedback(): void
    {
        $e = $this->enrollment();
        $row = ProgramSessionTracking::create([
            'enrollment_id' => $e->id, 'session_day' => 12, 'coach_feedback' => 'Cek kondisi', 'status' => 'pending',
        ]);
        try {
            app(AthleteController::class)->applyAiProgram(Request::create('/', 'POST', $this->input()), $e->id);
            $this->fail('Expected a conflict');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('start_date', $error->errors());
        }
        $this->assertSame('Cek kondisi', $row->refresh()->coach_feedback);
        $this->assertSame(1, Program::count());
    }

    public function test_unlinked_session_cannot_be_confirmed_by_the_coach(): void
    {
        $e = $this->enrollment();
        $this->expectException(ValidationException::class);
        app(AthleteController::class)->storeFeedback(Request::create('/', 'POST', [
            'session_day' => 1, 'coach_rating' => 4, 'confirm_completion' => true,
        ]), $e->id);
    }

    public function test_ambiguous_and_distant_activities_stay_unlinked(): void
    {
        $this->enrollment();
        $run = ['user_id' => 2, 'start_date' => today()->subDay()->setTime(9, 0), 'type' => 'Run'];
        $review = new ProgramSessionReview;
        foreach ([8000, 5020] as $distance) {
            DB::table('strava_activities')->insert($run + ['strava_activity_id' => $distance, 'distance_m' => $distance]);
            $this->assertSame(0, $review->linkRuns(2, today()->subDays(2), today()));
        }
        $this->assertSame(0, ProgramSessionTracking::count());
    }

    public function test_dashboard_empty_state_and_honest_recovery_and_race_countdown(): void
    {
        $e = $this->enrollment();
        DB::statement('create table wallets (id integer primary key, user_id integer)');
        DB::statement('create table users (id integer primary key, name text, avatar text, email text, weekly_km_target integer, deleted_at text)');
        DB::statement('create table messages (id integer primary key, sender_id integer, receiver_id integer, is_read integer, deleted_at text)');
        DB::statement('create table custom_workouts (id integer primary key, runner_id integer, status text, completed_at text, deleted_at text)');
        DB::table('users')->insert(['id' => 2, 'name' => 'Runner']);

        // 1. Stale session >10 days ago with RPE 10 should NOT flag risk today
        $e->update(['start_date' => today()->subDays(15), 'target_race_date' => today()->addDays(14)->toDateString()]);
        $e->program->update(['duration_weeks' => 4, 'distance_target' => '5k', 'program_json' => ['sessions' => [
            ['day' => 1, 'type' => 'easy_run', 'distance' => 5],
        ]]]);
        ProgramSessionTracking::create(['enrollment_id' => $e->id, 'session_day' => 1, 'status' => 'completed', 'completed_at' => today()->subDays(15)]);
        $staleData = app(\App\Http\Controllers\Coach\DashboardController::class)->index()->getData();
        $this->assertSame(0, $staleData['coachMetrics']['risk']);
        $this->assertSame('data_kosong', $staleData['mappedAthletes'][0]['recovery_status']);
        $this->assertCount(1, $staleData['upcomingRaces']);
        $this->assertSame(14, $staleData['upcomingRaces'][0]['days_left']);

        // 2. Dashboard with zero active enrollments works cleanly
        $e->update(['status' => 'completed']);
        $emptyData = app(\App\Http\Controllers\Coach\DashboardController::class)->index()->getData();
        $this->assertSame(0, $emptyData['coachMetrics']['active_athletes']);
        $this->assertSame([], $emptyData['queueItems']);
        $this->assertSame([], $emptyData['upcomingRaces']);
    }

    public function test_cooper_test_saves_to_pb_cooper_without_fabricating_5k_pb(): void
    {
        $e = $this->enrollment();
        DB::statement('create table users (id integer primary key, name text, email text, pb_5k text, pb_10k text, pb_hm text, pb_fm text, pb_cooper integer, pb_balke integer, weekly_km_target integer, custom_training_paces text, updated_at text, deleted_at text)');
        DB::table('users')->insert(['id' => 2, 'name' => 'Runner']);

        $res = app(AthleteController::class)->updateVdot(Request::create('/', 'POST', [
            'mode' => 'cooper',
            'cooper_distance' => 2800,
        ]), $e->id)->getData(true);

        $this->assertTrue($res['success']);
        $runner = DB::table('users')->where('id', 2)->first();
        $this->assertSame(2800, (int) $runner->pb_cooper);
        $this->assertNull($runner->pb_balke);
        $this->assertNull($runner->pb_5k);
        $this->assertStringContainsString('Cooper', $res['trainingProfile']['vdot_source']);
    }

    public function test_reschedule_validates_session_and_uses_inclusive_end_date(): void
    {
        $e = $this->enrollment();
        $e->program->update(['duration_weeks' => 8]);
        $start = today()->next('Monday');
        $res = app(AthleteController::class)->reschedule(Request::create('/', 'POST', [
            'new_start_date' => $start->toDateString(),
        ]), $e->id)->getData(true);
        $this->assertTrue($res['success']);
        $this->assertSame($start->copy()->addDays(55)->toDateString(), $res['end_date']);

        $this->expectException(ValidationException::class);
        app(AthleteController::class)->reschedule(Request::create('/', 'POST', [
            'type' => 'program_session',
            'session_day' => 999,
            'new_date' => $start->toDateString(),
        ]), $e->id);
    }

    public function test_multi_profile_strength_variety_and_marathon_long_run(): void
    {
        $planner = app(CoachRunningPlan::class);
        $daniels = app(DanielsRunningService::class);
        $start = today()->next('Monday');

        // 1. Returning runner with 1 zero week stays conservative (effort-only, reduced initial load)
        $returning = $this->input();
        $returning['target_distance'] = '10k';
        $returning['goal_time'] = '52:00';
        $returning['current_vdot'] = $daniels->calculateVDOT('00:50:00', '10k');
        $returning['target_date'] = $start->copy()->addWeeks(12)->subDay()->toDateString();
        $returning['weekly_mileage'] = 35;
        $returning['screening']['km'] = [0, 10, 14, 16];
        $returning['screening']['usual_days'] = 3;
        $returning['screening']['longest'] = 6;
        $returning['screening']['quality_experience'] = 'regular';
        $retPlan = $planner->generate($returning);
        $this->assertLessThanOrEqual(10.0, $retPlan['coaching']['baseline']);
        $this->assertEquals(0, $retPlan['coaching']['quality_km']);

        // 2. Strength descriptions include tujuan, progresi, and alternatif
        $strengthSessions = array_filter($retPlan['sessions'], fn ($s) => isset($s['strength_minutes']));
        $this->assertNotEmpty($strengthSessions);
        $sampleStr = reset($strengthSessions)['strength_description'];
        $this->assertStringContainsString('Tujuan:', $sampleStr);
        $this->assertStringContainsString('Progresi', $sampleStr);
        $this->assertStringContainsString('Alternatif', $sampleStr);

        // 3. Marathon 16w reaches specific long run >= 27 km
        $fm = $this->input();
        $fm['target_distance'] = '42k';
        $fm['goal_time'] = '03:35:00';
        $fm['current_vdot'] = $daniels->calculateVDOT('01:42:00', '21k');
        $fm['target_date'] = $start->copy()->addWeeks(16)->subDay()->toDateString();
        $fm['weekly_mileage'] = 75;
        $fm['frequency'] = 5;
        $fm['screening']['km'] = [48, 50, 52, 50];
        $fm['screening']['usual_days'] = 5;
        $fm['screening']['longest'] = 20;
        $fm['screening']['minutes'] = 80;
        $fm['screening']['long_minutes'] = 180;
        $fm['screening']['days'] = [2, 3, 4, 6, 7];
        $fmPlan = $planner->generate($fm);
        $this->assertGreaterThanOrEqual(27.0, $fmPlan['coaching']['longest']);
    }

    public function test_weekly_report_returns_structured_summary_when_ai_is_unavailable(): void
    {
        $e = $this->enrollment();
        DB::statement('create table users (id integer primary key, name text, email text, pb_5k text, pb_10k text, pb_hm text, pb_fm text, pb_cooper integer, pb_balke integer, weekly_km_target integer, strava_access_token text, deleted_at text)');
        DB::statement('create table custom_workouts (id integer primary key, runner_id integer, workout_date text, type text, distance real, status text, deleted_at text)');
        DB::table('users')->insert(['id' => 2, 'name' => 'Runner', 'weekly_km_target' => 20]);
        $e->update(['start_date' => today()->startOfWeek()]);
        $e->program->update(['duration_weeks' => 4, 'program_json' => ['sessions' => [
            ['day' => 1, 'type' => 'easy_run', 'distance' => 6],
        ]]]);
        ProgramSessionTracking::create([
            'enrollment_id' => $e->id, 'session_day' => 1, 'status' => 'completed',
            'completed_at' => today()->startOfWeek(),
        ]);

        $mockAi = $this->createMock(\App\Services\OpenAiService::class);
        $mockAi->method('getAiResponse')->willReturn('');
        $this->app->instance(\App\Services\OpenAiService::class, $mockAi);

        $res = app(AthleteController::class)->generateWeeklyReport(Request::create('/', 'POST', [
            'week_number' => 1,
        ]), $e->id)->getData(true);

        $this->assertTrue($res['success']);
        $this->assertFalse($res['ai_used']);
        $this->assertSame(1, $res['summary']['completed_sessions']);
        $this->assertSame(1, $res['summary']['planned_sessions']);
        $this->assertSame(100, $res['summary']['compliance_pct']);
        $this->assertStringContainsString('Ringkasan Pekan 1', $res['draft']);
    }

    public function test_guest_is_redirected_from_coach_dashboard(): void
    {
        $this->get('/coach/dashboard')->assertRedirect();
    }

    public function test_store_race_upserts_existing_date_and_sets_numeric_distance(): void
    {
        $e = $this->enrollment();
        DB::statement('create table custom_workouts (id integer primary key, runner_id integer, workout_date text, type text, difficulty text, distance real, description text, status text, workout_structure text, created_at text, updated_at text, unique(runner_id, workout_date))');

        $date = today()->addDays(10)->toDateString();
        $ctrl = app(AthleteController::class);

        $first = $ctrl->storeRace(Request::create('/', 'POST', [
            'race_name' => 'Jakarta 10K',
            'workout_date' => $date,
            'dist_label' => '10K',
            'goal_time' => '00:45:00',
        ]), $e->id)->getData(true);
        $this->assertTrue($first['success']);
        $this->assertEquals(10.0, DB::table('custom_workouts')->value('distance'));

        $second = $ctrl->storeRace(Request::create('/', 'POST', [
            'race_name' => 'Jakarta Half Marathon',
            'workout_date' => $date,
            'dist_label' => '21K',
            'goal_time' => '01:38:00',
        ]), $e->id)->getData(true);
        $this->assertTrue($second['success']);
        $this->assertSame(1, DB::table('custom_workouts')->count());
        $this->assertEquals(21.1, DB::table('custom_workouts')->value('distance'));
    }

    public function test_print_sheet_renders_macro_matrix_and_weekly_grids_for_owner(): void
    {
        $e = $this->enrollment();
        DB::statement('create table users (id integer primary key, name text, deleted_at text)');
        DB::table('users')->insert(['id' => 1, 'name' => 'Coach Agung']);
        $program = $e->program;
        $program->update([
            'title' => '12W 10K Block',
            'distance_target' => '10k',
            'difficulty' => 'intermediate',
            'duration_weeks' => 2,
            'program_json' => [
                'planning_matrix' => [
                    'test_type' => 'cooper12',
                    'test_value' => '2800',
                    'target_value' => '3000',
                    'max_volume' => 40,
                    'weeks' => [
                        ['week' => 1, 'phase' => 'BASE', 'pct' => 80],
                        ['week' => 2, 'phase' => 'BUILD', 'pct' => 90],
                    ],
                ],
                'sessions' => [
                    ['day' => 2, 'type' => 'recovery_run', 'session_code' => 'RR', 'title' => 'Recovery Run', 'distance' => 6, 'wu_text' => 'D. Stretch + R. Drill', 'cd_text' => 'Flexibility'],
                    ['day' => 3, 'type' => 'threshold', 'session_code' => 'TH', 'title' => 'Tempo Run', 'distance' => 8, 'wu_text' => "20' Jogging + Drills", 'cd_text' => "10' RR + Flexibility"],
                ],
            ],
        ]);

        $view = app(ProgramController::class)->printSheet($program);
        $this->assertSame('coach.programs.print-sheet', $view->name());
        $html = $view->render();
        $this->assertStringContainsString('Planning Weekly Volume', $html);
        $this->assertStringContainsString('12W 10K Block', $html);
        $this->assertStringContainsString('3.89 m/s', $html);
        $this->assertStringContainsString('WU: D. Stretch + R. Drill', $html);
        $this->assertStringContainsString('DISTRIBUSI VOLUME', $html);
    }
}
