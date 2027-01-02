<?php

use App\Http\Controllers\Runner\CalendarController;
use App\Http\Controllers\Runner\DashboardController;
use App\Services\StravaClubService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/api/moota/webhook', [App\Http\Controllers\MootaWebhookController::class, 'handle'])->name('moota.webhook');
Route::post('/upload-image', [App\Http\Controllers\ImageUploadController::class, 'upload'])->name('image.upload');


Route::get('/', [App\Http\Controllers\PageController::class, 'homepage'])->name('home');









Route::get('/about', function () {
    return view('pages.about');
})->name('about');

Route::get('/rate-card', function () {
    return view('pages.rate-card');
})->name('rate-card');

Route::get('/ratecard', function () {
    return redirect()->route('rate-card', [], 301);
});

Route::get('/rekayasa-lalu-lintas-pelari', function () {
    return view('pages.rekayasa-lalu-lintas-pelari');
})->name('rekayasa-lalu-lintas-pelari');

Route::get('/halaman-baru/rekayasa-lalu-lintas-pelari', function () {
    return redirect()->route('rekayasa-lalu-lintas-pelari', [], 301);
});

Route::get('/legal', function (Illuminate\Http\Request $request) {
    return view('pages.legal', ['tab' => $request->query('tab', 'privacy')]);
})->name('legal');

Route::get('/privacy-policy', function () {
    return redirect()->route('legal', ['tab' => 'privacy'], 301);
})->name('privacy');

Route::get('/terms-and-conditions', function () {
    return redirect()->route('legal', ['tab' => 'terms'], 301);
})->name('terms');

Route::get('/faq', function () {
    return redirect()->route('legal', ['tab' => 'faq'], 301);
})->name('faq');

Route::get('/kebijakan-privasi', function () {
    return redirect()->route('legal', ['tab' => 'privacy'], 301);
});

Route::get('/syarat-ketentuan', function () {
    return redirect()->route('legal', ['tab' => 'terms'], 301);
});

Route::get('/bantuan', function () {
    return redirect()->route('legal', ['tab' => 'faq'], 301);
});

Route::get('/join-now', App\Http\Controllers\JoinNowController::class)->name('home.join-now');

// Challenge: 40 Days Challenge - reuse realistic program design view with challenge mode
Route::get('/challenge/40-days-challenge', function () {
    return view('programs.design', [
        'challengeMode' => true,
        'challengeProgramId' => 9,
    ]);
})->name('challenge.40days');

Route::get('/sitemap.xml', [App\Http\Controllers\SitemapController::class, 'index'])->name('sitemap');
// Community Directory & Landing Pages
Route::get('/komunitas', [App\Http\Controllers\CommunityProfileController::class, 'index'])->name('community.index');
Route::get('/komunitas/{slug}', [App\Http\Controllers\CommunityProfileController::class, 'show'])->name('community.profile');
Route::post('/komunitas/{slug}/join', [App\Http\Controllers\CommunityProfileController::class, 'join'])->middleware('auth')->name('community.join');

Route::get('/card', [App\Http\Controllers\VCardController::class, 'index'])->name('vcard.index');

Route::get('/v-card', function () {
    return redirect()->route('vcard.index', [], 301);
});
Route::get('/vcard', function () {
    return redirect()->route('vcard.index', [], 301);
});
Route::get('/v-card.html', function () {
    return redirect()->route('vcard.index', [], 301);
});
Route::get('/card.html', function () {
    return redirect()->route('vcard.index', [], 301);
});

Route::get('/halaman-lama', function () {
    return redirect('/halaman-baru');
});

// Challenge assessment persistence (auth required)
Route::middleware('auth')->post('/challenge/40-days-challenge/assessment', function (Illuminate\Http\Request $request) {
    $data = $request->validate([
        'name' => 'nullable|string|max:255',
        'age' => 'nullable|integer|min:1|max:120',
        'gender' => 'nullable|string|in:Pria,Wanita',
        'childhood' => 'nullable|string|in:active,labor,sedentary',
        'latestDistance' => 'required|numeric|in:5,10,21.1',
        'timeMin' => 'required|integer|min:1|max:600',
        'timeSec' => 'nullable|integer|min:0|max:59',
        'weeklyVolume' => 'nullable|numeric|min:0|max:1000',
        'targetDistance' => 'nullable|string|in:5k,10k,hm,fm',
        'goalDescription' => 'nullable|string|max:255',
    ]);

    /** @var \App\Models\User $user */
    $user = $request->user();

    // Update user fields (non-destructive)
    $updates = [];
    if (! empty($data['name'])) {
        $updates['name'] = $data['name'];
    }
    if (! empty($data['gender'])) {
        $updates['gender'] = strtolower($data['gender']) === 'wanita' ? 'female' : 'male';
    }
    if (isset($data['weeklyVolume'])) {
        $updates['weekly_volume'] = $data['weeklyVolume'];
    }

    // Prepare audit entry
    $audit = $user->audit_history ?? [];
    $audit[] = [
        'at' => now()->toISOString(),
        'actor' => $user->id,
        'context' => '40-days-challenge-assessment',
        'form' => $data,
    ];

    $updates['audit_history'] = $audit;

    // Persist
    if (! empty($updates)) {
        $user->update($updates);
    }

    return response()->json(['ok' => true]);
})->name('challenge.40days.assessment');

use App\Http\Controllers\ChallengeController;

Route::post('/challenge/join', [ChallengeController::class, 'join'])->name('challenge.join');
Route::post('/challenge/send-otp', [ChallengeController::class, 'sendOtp'])->name('challenge.send-otp');
Route::post('/challenge/verify-otp', [ChallengeController::class, 'verifyOtp'])->name('challenge.verify-otp');

Route::get('/challenge/leaderboard', [ChallengeController::class, 'index'])->name('challenge.index');
Route::get('/challenge/submit', [ChallengeController::class, 'create'])->name('challenge.create');

Route::middleware('auth')->group(function () {
    // Route::get('/challenge/submit', [ChallengeController::class, 'create'])->name('challenge.create'); // Moved to public
    Route::post('/challenge/submit', [ChallengeController::class, 'store'])->name('challenge.store');
});

// Public & Runner Challenge Module (/challenges)
Route::prefix('challenges')->name('challenges.')->group(function () {
    Route::get('/', [App\Http\Controllers\PublicChallengeController::class, 'index'])->name('index');
    Route::get('/{slug}', [App\Http\Controllers\PublicChallengeController::class, 'show'])->name('show');
    Route::get('/{slug}/participants', [App\Http\Controllers\PublicChallengeController::class, 'participants'])->name('participants');

    Route::middleware('auth')->group(function () {
        Route::post('/{slug}/join', [App\Http\Controllers\PublicChallengeController::class, 'join'])
            ->middleware('throttle:10,1')
            ->name('join');
        Route::post('/{slug}/qris-deposit', [App\Http\Controllers\PublicChallengeController::class, 'createQrisDeposit'])
            ->middleware('throttle:10,1')
            ->name('qris-deposit');
        Route::get('/{slug}/qris-status/{topup}', [App\Http\Controllers\PublicChallengeController::class, 'checkQrisDepositStatus'])
            ->middleware('throttle:40,1')
            ->name('qris-status');
        Route::post('/{slug}/sync-progress', [App\Http\Controllers\PublicChallengeController::class, 'syncMyProgress'])
            ->middleware('throttle:6,1')
            ->name('sync-progress');
        Route::post('/{slug}/clues', [App\Http\Controllers\PublicChallengeController::class, 'submitClue'])
            ->middleware('throttle:10,1')
            ->name('clues.store');
    });
});

Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/challenge/approval', [App\Http\Controllers\AdminChallengeController::class, 'index'])->name('challenge.index');
    Route::post('/challenge/approve/{id}', [App\Http\Controllers\AdminChallengeController::class, 'approve'])->name('challenge.approve');
    Route::post('/challenge/reject/{id}', [App\Http\Controllers\AdminChallengeController::class, 'reject'])->name('challenge.reject');
    Route::post('/challenge/sync-strava', [App\Http\Controllers\AdminChallengeController::class, 'syncStrava'])->name('challenge.sync-strava');
    Route::get('/challenge/sync-strava', function () {
        return redirect()->route('admin.challenge.index');
    });

    // Strava Config
    Route::get('/strava/config', [App\Http\Controllers\Admin\StravaConfigController::class, 'index'])->name('strava.config');
    Route::post('/strava/config', [App\Http\Controllers\Admin\StravaConfigController::class, 'update'])->name('strava.update');

    // Pages Management
    Route::resource('pages', App\Http\Controllers\Admin\PageController::class);

    // Homepage Content Management
    Route::get('/homepage/content', [App\Http\Controllers\Admin\HomepageContentController::class, 'index'])->name('homepage.content');
    Route::post('/homepage/content', [App\Http\Controllers\Admin\HomepageContentController::class, 'update'])->name('homepage.content.update');

    Route::get('/popups/scheduled', [App\Http\Controllers\Admin\PopupController::class, 'scheduled'])->name('popups.scheduled');
    Route::post('/popups/bulk', [App\Http\Controllers\Admin\PopupController::class, 'bulk'])->name('popups.bulk');
    Route::post('/popups/{popup}/versions/{version}/restore', [App\Http\Controllers\Admin\PopupController::class, 'restoreVersion'])->name('popups.versions.restore');
    Route::resource('popups', App\Http\Controllers\Admin\PopupController::class);
    Route::get('/popups-analytics', [App\Http\Controllers\Admin\PopupAnalyticsController::class, 'index'])->name('popups.analytics');
    Route::get('/popups-settings', [App\Http\Controllers\Admin\PopupSettingsController::class, 'index'])->name('popups.settings');
    Route::post('/popups-settings', [App\Http\Controllers\Admin\PopupSettingsController::class, 'update'])->name('popups.settings.update');

    // Master GPX Management
    Route::resource('master-gpx', App\Http\Controllers\Admin\MasterGpxController::class);
    Route::post('/master-gpx/{master_gpx}/toggle-publish', [App\Http\Controllers\Admin\MasterGpxController::class, 'togglePublish'])->name('master-gpx.toggle-publish');
    Route::post('/master-gpx/suggestions/{suggestion}/approve', [App\Http\Controllers\Admin\MasterGpxController::class, 'approveSuggestion'])->name('master-gpx.suggestions.approve');
    Route::post('/master-gpx/suggestions/{suggestion}/reject', [App\Http\Controllers\Admin\MasterGpxController::class, 'rejectSuggestion'])->name('master-gpx.suggestions.reject');
    Route::delete('/master-gpx/suggestions/{suggestion}', [App\Http\Controllers\Admin\MasterGpxController::class, 'destroySuggestion'])->name('master-gpx.suggestions.destroy');
});

// Public GPX Database & Submit GPX Modal
Route::redirect('/gpx', '/database-gpx', 301);
Route::get('/database-gpx', [App\Http\Controllers\PublicGpxController::class, 'index'])->name('gpx.index');
Route::get('/api/gpx/published', [App\Http\Controllers\PublicGpxController::class, 'publishedJson'])->name('gpx.published.json');
Route::get('/api/cities/autocomplete', [App\Http\Controllers\PublicGpxController::class, 'searchCities'])->name('gpx.cities.autocomplete');
Route::get('/gpx/my', [App\Http\Controllers\PublicGpxController::class, 'myGpx'])->middleware('auth')->name('gpx.my');
Route::post('/gpx/{master_gpx}/like', [App\Http\Controllers\PublicGpxController::class, 'toggleLike'])->middleware('auth')->name('gpx.like');
Route::post('/gpx/{master_gpx}/save', [App\Http\Controllers\PublicGpxController::class, 'toggleSave'])->middleware('auth')->name('gpx.save');
Route::post('/gpx/{master_gpx}/suggest-title', [App\Http\Controllers\PublicGpxController::class, 'suggestTitle'])->middleware('auth')->name('gpx.suggest-title');
Route::get('/gpx/{identifier}/download', [App\Http\Controllers\PublicGpxController::class, 'download'])->name('gpx.download');
Route::get('/gpx/{identifier}', [App\Http\Controllers\PublicGpxController::class, 'show'])->name('gpx.show');
Route::post('/tools/buat-rute-lari/submit-gpx', [App\Http\Controllers\PublicGpxController::class, 'submitModal'])->middleware('throttle:10,1')->name('tools.buat-rute-lari.submit-gpx');

// Legacy 301 Redirects for /database-gpx and /gps aliases
Route::get('/database-gpx/{identifier}', function($identifier) {
    return redirect()->route('gpx.show', $identifier, 301);
});
Route::get('/database-gpx/{identifier}/download', function($identifier) {
    return redirect()->route('gpx.download', $identifier, 301);
});
Route::get('/gps/{identifier}', function($identifier) {
    return redirect()->route('gpx.show', $identifier, 301);
});
Route::get('/gps/{identifier}/download', function($identifier) {
    return redirect()->route('gpx.download', $identifier, 301);
});

// User Running Activities (Strava-like activities)
Route::get('/activities', [App\Http\Controllers\UserActivityController::class, 'index'])->middleware('auth')->name('activities.index');
Route::get('/run', [App\Http\Controllers\UserActivityController::class, 'freeRun'])->name('run.free');
Route::post('/activities', [App\Http\Controllers\UserActivityController::class, 'store'])->name('activities.store');
Route::get('/activities/{id}', [App\Http\Controllers\UserActivityController::class, 'show'])->name('activities.show');
Route::get('/activities/{id}/download', [App\Http\Controllers\UserActivityController::class, 'downloadGpx'])->name('activities.download');
Route::delete('/activities/{id}', [App\Http\Controllers\UserActivityController::class, 'destroy'])->middleware('auth')->name('activities.destroy');

// Cart count routes (Publicly accessible for header badge, handles guest & auth gracefully)
Route::get('/marketplace/cart/count', [App\Http\Controllers\CartController::class, 'count'])->name('marketplace.cart.count');
Route::get('/cart/count', [App\Http\Controllers\CartController::class, 'count'])->name('cart.count');

Route::get('/popups/active', [App\Http\Controllers\PopupRuntimeController::class, 'active'])->name('popups.active');
Route::post('/popups/{popup}/track', [App\Http\Controllers\PopupRuntimeController::class, 'track'])->name('popups.track');

// Tools Landing Page
Route::get('/tools', function () {
    return view('tools.index');
})->name('tools.index');

Route::get('/tools/trackmaster', function () {
    return view('tools.trackmaster');
})->name('tools.trackmaster');

Route::get('/tools/race-master', function () {
    return view('tools.race-master');
})->name('tools.race-master');

Route::get('/tools/race-master/results/{slug}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicResultsPage'])
    ->name('tools.race-master.results');

Route::get('/r/{slug}', function ($slug) {
    return redirect()->route('tools.race-master.results', ['slug' => $slug]);
})->name('tools.race-master.short-results');

Route::prefix('/api/tools/race-master')->group(function () {
    Route::get('/sessions/{session}/live-sync', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'liveSync'])->name('tools.race-master.api.sessions.live-sync');
    Route::post('/ai-bib-vision', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'recognizeBibVision'])->name('tools.race-master.api.ai-bib-vision');
});

Route::prefix('/api/tools/race-master')->middleware(['auth', 'role:admin|eo'])->group(function () {
    Route::get('/docs', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'docs'])->name('tools.race-master.api.docs');
    Route::get('/eo-events', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'getEoEvents'])->name('tools.race-master.api.eo-events');
    Route::get('/eo-events/{event}/participants', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'getEoEventParticipants'])->name('tools.race-master.api.eo-events.participants');
    Route::get('/races', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'index'])->name('tools.race-master.api.races.index');
    Route::get('/races/{race}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'show'])->name('tools.race-master.api.races.show');
    Route::post('/races', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'storeRace'])->name('tools.race-master.api.races.store');
    Route::put('/races/{race}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'updateRace'])->name('tools.race-master.api.races.update');
    Route::post('/races/{race}/participants/bulk', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'upsertParticipants'])->name('tools.race-master.api.races.participants.bulk');
    Route::delete('/races/{race}/participants', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'clearParticipants'])->name('tools.race-master.api.races.participants.clear');
    Route::delete('/races/{race}/participants/{bib}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'deleteParticipant'])->name('tools.race-master.api.races.participants.destroy');
    Route::post('/races/{race}/participants/{bib}/update', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'updateRaceParticipant'])->name('tools.race-master.api.races.participants.update-post');
    Route::put('/races/{race}/participants/{bib}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'updateRaceParticipant'])->name('tools.race-master.api.races.participants.update');
    Route::post('/sessions/{session}/participants/{bib}/edit-result', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'updateParticipantResult'])->name('tools.race-master.api.sessions.participants.edit-result');
    Route::put('/sessions/{session}/participants/{bib}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'updateParticipantResult'])->name('tools.race-master.api.sessions.participants.update');
    Route::post('/races/{race}/sessions', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'startSession'])->name('tools.race-master.api.races.sessions.start');
    Route::post('/sessions/{session}/laps', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'storeLap'])->name('tools.race-master.api.sessions.laps.store');
    Route::post('/sessions/{session}/laps/bulk', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'storeLapsBulk'])->name('tools.race-master.api.sessions.laps.bulk');
    Route::post('/sessions/{session}/start-timer', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'startSessionTimer'])->name('tools.race-master.api.sessions.start-timer');
    Route::post('/sessions/{session}/update-timing', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'updateSessionTiming'])->name('tools.race-master.api.sessions.update-timing');
    Route::post('/sessions/{session}/finish', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'finishSession'])->name('tools.race-master.api.sessions.finish');
    Route::post('/sessions/{session}/certificates', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'generateCertificates'])->name('tools.race-master.api.sessions.certificates.generate');
    Route::post('/sessions/{session}/poster', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'generatePoster'])->name('tools.race-master.api.sessions.poster');
    Route::post('/sessions/{session}/poster/{participant}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'generateParticipantPoster'])->name('tools.race-master.api.sessions.poster.participant');
    Route::post('/sessions/{session}/reset', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'resetSession'])->name('tools.race-master.api.sessions.reset');
});

Route::prefix('/api/tools/race-master/public')->group(function () {
    Route::get('/{slug}/results', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicResultsJson'])->name('tools.race-master.api.public.results');
    Route::get('/{slug}/live-sync', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'liveSync'])->name('tools.race-master.api.public.live-sync');
    Route::post('/{slug}/start-timer', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicStartSessionTimer'])->name('tools.race-master.api.public.start-timer');
    Route::post('/{slug}/update-timing', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicUpdateSessionTiming'])->name('tools.race-master.api.public.update-timing');
    Route::post('/{slug}/laps', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicStoreLap'])->name('tools.race-master.api.public.laps.store');
    Route::post('/{slug}/laps/bulk', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicStoreLapsBulk'])->name('tools.race-master.api.public.laps.bulk');
    Route::post('/{slug}/participants/{bib}/poster', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicParticipantPoster'])->name('tools.race-master.api.public.poster');
    Route::post('/{slug}/participants/{bib}/certificate', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicParticipantCertificate'])->name('tools.race-master.api.public.certificate');
    Route::delete('/{slug}/participants', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicClearParticipants'])->name('tools.race-master.api.public.participants.clear');
    Route::delete('/{slug}/participants/{bib}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicDeleteParticipant'])->name('tools.race-master.api.public.participants.destroy');
    Route::post('/{slug}/participants/{bib}/edit-result', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicUpdateParticipantResult'])->name('tools.race-master.api.public.participants.edit-result');
    Route::post('/{slug}/participants/{bib}/update', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicUpdateRaceParticipant'])->name('tools.race-master.api.public.participants.update');
    Route::post('/{slug}/reset', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicResetSession'])->name('tools.race-master.api.public.reset');
    Route::post('/{slug}/finish', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'publicFinishSession'])->name('tools.race-master.api.public.finish');
});

Route::get('/races/{slug}', function (string $slug) {
    $race = \App\Models\Race::query()
        ->where('slug', $slug)
        ->with(['sessions' => function ($q) {
            $q->orderBy('id', 'asc');
        }])
        ->firstOrFail();

    if (! $race->is_published) {
        if (! auth()->check()) {
            abort(404);
        }

        $u = auth()->user();
        if (! $u->isAdmin() && (int) $race->created_by !== (int) $u->id) {
            abort(404);
        }
    }

    $joinedBySession = [];
    if (auth()->check()) {
        $joinedBySession = \App\Models\RaceSessionParticipant::query()
            ->where('race_id', $race->id)
            ->where('user_id', auth()->id())
            ->get()
            ->keyBy('race_session_id')
            ->all();
    }

    return view('races.show', [
        'race' => $race,
        'joinedBySession' => $joinedBySession,
    ]);
})->name('races.show');

Route::middleware(['auth', 'role:runner'])->post('/races/{slug}/categories/{session}/join', function (\Illuminate\Http\Request $request, string $slug, string $session) {
    $race = \App\Models\Race::query()
        ->where('slug', $slug)
        ->where('is_published', true)
        ->firstOrFail();

    $raceSession = \App\Models\RaceSession::query()
        ->where('id', $session)
        ->where('race_id', $race->id)
        ->firstOrFail();

    $existing = \App\Models\RaceSessionParticipant::query()
        ->where('race_session_id', $raceSession->id)
        ->where('user_id', auth()->id())
        ->first();

    if ($existing) {
        return redirect()->route('races.show', ['slug' => $race->slug])->with('success', 'Kamu sudah terdaftar di kategori ini. BIB: '.$existing->bib_number);
    }

    $created = \Illuminate\Support\Facades\DB::transaction(function () use ($race, $raceSession) {
        $max = \App\Models\RaceSessionParticipant::query()
            ->where('race_id', $race->id)
            ->selectRaw('MAX(CAST(bib_number AS UNSIGNED)) as max_bib')
            ->value('max_bib');

        $next = (int) ($max ?: 1000) + 1;

        $tries = 0;
        while (\App\Models\RaceSessionParticipant::query()->where('race_id', $race->id)->where('bib_number', (string) $next)->exists()) {
            $next++;
            $tries++;
            if ($tries > 5000) {
                throw new \RuntimeException('Gagal menentukan BIB.');
            }
        }

        return \App\Models\RaceSessionParticipant::create([
            'race_id' => $race->id,
            'race_session_id' => $raceSession->id,
            'participant_id' => null,
            'user_id' => auth()->id(),
            'bib_number' => (string) $next,
            'name' => auth()->user()->name ?? 'Runner',
            'predicted_time_ms' => null,
            'result_time_ms' => null,
            'rank' => null,
            'finished_at' => null,
        ]);
    }, 3);

    return redirect()->route('races.show', ['slug' => $race->slug])->with('success', 'Berhasil join! BIB kamu: '.$created->bib_number);
})->name('races.join');

Route::middleware('auth')->get('/tools/race-master/certificates/{certificate}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'downloadCertificate'])
    ->name('tools.race-master.certificates.download');

Route::middleware('signed')->get('/tools/race-master/certificates/public/{certificate}', [App\Http\Controllers\Tools\RaceMasterApiController::class, 'downloadCertificatePublic'])
    ->name('tools.race-master.certificates.public');

Route::get('/tools/calculator', [App\Http\Controllers\CalculatorController::class, 'index'])->name('calculator');
Route::get('/tools/form-analyzer', [App\Http\Controllers\FormAnalyzerController::class, 'index'])->name('tools.form-analyzer');
Route::post('/tools/form-analyzer/analyze', [App\Http\Controllers\FormAnalyzerController::class, 'analyze'])->name('tools.form-analyzer.analyze');
Route::post('/tools/form-analyzer/report', [App\Http\Controllers\FormAnalyzerController::class, 'report'])->name('tools.form-analyzer.report');
Route::post('/tools/form-analyzer/support', [App\Http\Controllers\FormAnalyzerController::class, 'support'])
    ->withoutMiddleware([\Illuminate\Routing\Middleware\ThrottleRequests::class])
    ->name('tools.form-analyzer.support');
Route::post('/tools/paid-feature/checkout', [App\Http\Controllers\PaidFeatureController::class, 'checkout'])
    ->name('tools.paid-feature.checkout');
Route::post('/tools/paid-feature/confirm', [App\Http\Controllers\PaidFeatureController::class, 'confirm'])
    ->name('tools.paid-feature.confirm');
Route::get('/tools/buat-rute-lari', function (\Illuminate\Http\Request $request) {
    $initialGpx = null;
    if ($request->filled('gpx_id')) {
        $initialGpx = \App\Models\MasterGpx::find($request->gpx_id);
    } elseif ($request->filled('gpx_slug')) {
        $initialGpx = \App\Models\MasterGpx::where('slug', $request->gpx_slug)->first();
    }
    return view('tools.buat-rute-lari', compact('initialGpx'));
})->name('tools.buat-rute-lari');

Route::post('/tools/buat-rute-lari/ai-generate', [App\Http\Controllers\Tools\AiRouteController::class, 'generate'])->name('tools.buat-rute-lari.ai-generate');

Route::get('/tools/qr-generator', function () {
    return view('tools.qr-generator');
})->name('tools.qr-generator');

Route::get('/tools/shortlink', function () {
    return view('tools.shortlink');
})->name('tools.shortlink');

Route::post('/tools/shortlink', [App\Http\Controllers\ShortLinkController::class, 'store'])->name('tools.shortlink.store');

Route::get('/tools/shoe-analyzer', function () {
    return view('tools.shoe-analyzer');
})->name('tools.shoe-analyzer');

Route::post('/api/tools/analyze-shoe', [App\Http\Controllers\Tools\ShoeAnalyzerController::class, 'analyze'])
    ->name('tools.shoe-analyzer.analyze');
Route::get('/s/{code}', [App\Http\Controllers\ShortLinkController::class, 'redirect'])->name('shortlink.redirect');
Route::middleware('auth')->post('/tools/buat-rute-lari/strava-upload', [App\Http\Controllers\CalendarController::class, 'uploadRouteToStrava'])->name('tools.buat-rute-lari.strava-upload');
Route::middleware('auth')->post('/tools/buat-rute-lari/strava-authorize-and-post', [App\Http\Controllers\CalendarController::class, 'authorizeAndPostRouteToStrava'])->name('tools.buat-rute-lari.strava-authorize-and-post');
Route::get('/tools/pace-pro', [App\Http\Controllers\PaceProController::class, 'index'])->name('tools.pace-pro');
Route::get('/tools/pace-pro/gpx/{masterGpx}', [App\Http\Controllers\PaceProController::class, 'gpx'])->name('tools.pace-pro.gpx');
Route::get('/calendar', [App\Http\Controllers\CalendarController::class, 'index'])->name('calendar.public');
Route::get('/calendar/events-proxy', [App\Http\Controllers\CalendarController::class, 'getEvents'])->name('calendar.events.proxy');
Route::middleware('auth')->group(function () {
    Route::get('/calendar/strava/connect', [App\Http\Controllers\CalendarController::class, 'stravaConnect'])->name('calendar.strava.connect');
    Route::get('/calendar/strava/callback', [App\Http\Controllers\CalendarController::class, 'stravaCallback'])->name('calendar.strava.callback');
    Route::post('/calendar/strava/disconnect', [App\Http\Controllers\CalendarController::class, 'stravaDisconnect'])->name('calendar.strava.disconnect');
});
Route::post('/calendar/ai-analysis', [App\Http\Controllers\CalendarController::class, 'getAiAnalysis'])->name('calendar.ai.analysis');

// Pacer Marketplace: profile, rates, addons, earnings (must be registered BEFORE /pacer/{slug})
Route::middleware('auth')->group(function () {
    Route::get('/pacer/profile', [App\Http\Controllers\PacerProfileController::class, 'edit'])->name('pacer.profile.edit');
    Route::put('/pacer/profile', [App\Http\Controllers\PacerProfileController::class, 'update'])->name('pacer.profile.update');
    Route::get('/pacer/rates', [App\Http\Controllers\PacerRateController::class, 'index'])->name('pacer.rates.index');
    Route::post('/pacer/rates', [App\Http\Controllers\PacerRateController::class, 'store'])->name('pacer.rates.store');
    Route::put('/pacer/rates/{rate}', [App\Http\Controllers\PacerRateController::class, 'update'])->name('pacer.rates.update');
    Route::delete('/pacer/rates/{rate}', [App\Http\Controllers\PacerRateController::class, 'destroy'])->name('pacer.rates.destroy');

    // Runner Community Management & RunConnect Community Schedules
    Route::prefix('dashboard/komunitas')->name('runner.communities.')->group(function () {
        Route::get('/', [App\Http\Controllers\Runner\CommunityManageController::class, 'index'])->name('index');
        Route::get('/daftar', [App\Http\Controllers\Runner\CommunityManageController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\Runner\CommunityManageController::class, 'store'])->name('store');
        Route::get('/{community}/edit', [App\Http\Controllers\Runner\CommunityManageController::class, 'edit'])->name('edit');
        Route::put('/{community}', [App\Http\Controllers\Runner\CommunityManageController::class, 'update'])->name('update');
        Route::post('/{community}/subdomain', [App\Http\Controllers\Runner\CommunityManageController::class, 'requestSubdomain'])->name('subdomain.request');
        Route::delete('/{community}/subdomain', [App\Http\Controllers\Runner\CommunityManageController::class, 'cancelSubdomain'])->name('subdomain.cancel');
        Route::post('/{community}/upload-media', [App\Http\Controllers\Runner\CommunityManageController::class, 'uploadMedia'])->name('media.upload');
        Route::delete('/{community}/gallery-item', [App\Http\Controllers\Runner\CommunityManageController::class, 'destroyGalleryItem'])->name('gallery.destroy');
        Route::get('/{community}/search-runners', [App\Http\Controllers\Runner\CommunityManageController::class, 'searchRunners'])->name('runners.search');
        Route::post('/{community}/members', [App\Http\Controllers\Runner\CommunityManageController::class, 'storeMember'])->name('members.store');
        Route::post('/{community}/members/{member}/approve', [App\Http\Controllers\Runner\CommunityManageController::class, 'approveMember'])->name('members.approve');
        Route::post('/{community}/members/{member}/reject', [App\Http\Controllers\Runner\CommunityManageController::class, 'rejectMember'])->name('members.reject');
        Route::delete('/{community}/members/{member}', [App\Http\Controllers\Runner\CommunityManageController::class, 'destroyMember'])->name('members.destroy');
        Route::post('/{community}/schedules', [App\Http\Controllers\Runner\CommunityManageController::class, 'storeSchedule'])->name('schedules.store');
        Route::delete('/{community}/schedules/{thread}', [App\Http\Controllers\Runner\CommunityManageController::class, 'destroySchedule'])->name('schedules.destroy');
    });
    Route::post('/pacer/addons', [App\Http\Controllers\PacerRateController::class, 'storeAddon'])->name('pacer.addons.store');
    Route::put('/pacer/addons/{addon}', [App\Http\Controllers\PacerRateController::class, 'updateAddon'])->name('pacer.addons.update');
    Route::post('/pacer/rates/{rate}/addons', [App\Http\Controllers\PacerRateController::class, 'storeAddon'])->name('pacer.rates.addons.store');
    Route::delete('/pacer/addons/{addon}', [App\Http\Controllers\PacerRateController::class, 'destroyAddon'])->name('pacer.rates.addons.destroy');
    Route::get('/pacer/earnings', [App\Http\Controllers\PacerEarningsController::class, 'index'])->name('pacer.earnings.index');
});

// Pacer listing, city SEO archive, and profile
Route::get('/pacers', [App\Http\Controllers\PacerController::class, 'index'])->name('pacer.index');
Route::get('/pacer-lari-{citySlug}', [App\Http\Controllers\PacerController::class, 'cityArchive'])->name('pacer.city');
Route::get('/pacer/{slug}', [App\Http\Controllers\PacerController::class, 'show'])->name('pacer.show');
Route::middleware(['auth', 'role:runner', 'throttle:10,60'])->post('/pacer/{slug}/book', [App\Http\Controllers\PacerBookingController::class, 'store'])->name('pacer.bookings.store');
Route::middleware(['auth', 'role:runner'])->get('/pacer-bookings/{booking}/pay', [App\Http\Controllers\PacerBookingController::class, 'pay'])->name('pacer.bookings.pay');
Route::middleware(['auth', 'role:runner'])->get('/pacer-bookings/{booking}/pay-balance', [App\Http\Controllers\PacerBookingController::class, 'payBalance'])->name('pacer.bookings.pay-balance');
Route::middleware('auth')->post('/pacer-bookings/{booking}/confirm', [App\Http\Controllers\PacerBookingController::class, 'confirm'])->name('pacer.bookings.confirm');
Route::middleware('auth')->post('/pacer-bookings/{booking}/decline', [App\Http\Controllers\PacerBookingController::class, 'decline'])->name('pacer.bookings.decline');
Route::middleware('auth')->post('/pacer-bookings/{booking}/actual-pace', [App\Http\Controllers\PacerBookingController::class, 'submitActualPace'])->name('pacer.bookings.actual-pace');
Route::middleware(['auth', 'role:runner'])->post('/pacer-bookings/{booking}/complete', [App\Http\Controllers\PacerBookingController::class, 'complete'])->name('pacer.bookings.complete');
Route::middleware('auth')->post('/pacer-bookings/{booking}/cancel', [App\Http\Controllers\PacerBookingController::class, 'cancel'])->name('pacer.bookings.cancel');
Route::middleware(['auth', 'role:runner'])->post('/pacer-bookings/{booking}/dispute', [App\Http\Controllers\PacerBookingController::class, 'dispute'])->name('pacer.bookings.dispute');
Route::middleware(['auth', 'role:runner'])->post('/pacer-bookings/{booking}/review', [App\Http\Controllers\PacerBookingController::class, 'storeReview'])->name('pacer.bookings.review');
Route::middleware(['auth', 'role:runner'])->get('/pacer-bookings/my', [App\Http\Controllers\PacerBookingDashboardController::class, 'my'])->name('runner.pacer-bookings.my');
Route::middleware('auth')->get('/pacer-bookings/inbox', [App\Http\Controllers\PacerBookingDashboardController::class, 'inbox'])->name('pacer.bookings.inbox');
Route::get('/pacer-register', [App\Http\Controllers\PacerRegistrationController::class, 'create'])->name('pacer.register');
Route::post('/pacer-register', [App\Http\Controllers\PacerRegistrationController::class, 'store'])->name('pacer.register.store');
Route::get('/pacer-register/status', [App\Http\Controllers\PacerRegistrationController::class, 'status'])->name('pacer.register.status');
Route::get('/pacer-otp', function (Illuminate\Http\Request $request) {
    return view('pacer.otp');
})->name('pacer.otp');
Route::post('/pacer-otp', function (Illuminate\Http\Request $request) {
    $data = $request->validate(['user_id' => 'required|integer', 'code' => 'required|string|size:6']);
    $user = App\Models\User::findOrFail($data['user_id']);
    $otpService = app(App\Services\OtpService::class);
    if (!$otpService->verify($user, $data['code'])) {
        return back()->withErrors(['code' => 'Kode OTP tidak valid atau kedaluwarsa']);
    }
    Illuminate\Support\Facades\Auth::login($user);
    $user->update(['is_active' => true]);

    return redirect()->route('dashboard')->with('success', 'Verifikasi berhasil!');
})->name('pacer.otp.verify');

// Midtrans webhook for pacer bookings (no auth)
Route::post('/pacer-bookings/webhook', [App\Http\Controllers\PacerBookingWebhookController::class, 'handle'])->name('pacer.bookings.webhook');

// Runner Profile (Public) - avoid conflicts with runner dashboard/calendar routes
Route::get('/runner/{username}', [App\Http\Controllers\RunnerProfileController::class, 'show'])
    ->where('username', '^(?!(dashboard|calendar|programs|analysis-requests|running-analysis|profile|strava|gpx|event-poin|invoices|integrations|wa-subscription)$)[A-Za-z0-9._-]+$')
    ->name('runner.profile.show');

// Coach Registration Routes
Route::get('/coach-register', [App\Http\Controllers\CoachRegistrationController::class, 'create'])->name('coach.register');
Route::post('/coach-register', [App\Http\Controllers\CoachRegistrationController::class, 'store'])->name('coach.register.store');

// Add Image Proxy Route
Route::get('/image-proxy', function (Illuminate\Http\Request $request) {
    $url = $request->query('url');
    if (! $url) {
        abort(404);
    }

    try {
        $response = Illuminate\Support\Facades\Http::withHeaders([
            'User-Agent' => 'RuangLari/1.0 (contact@ruanglari.com)',
        ])->withoutVerifying()->get($url);

        return response($response->body())
            ->header('Content-Type', $response->header('Content-Type'))
            ->header('Access-Control-Allow-Origin', '*');
    } catch (\Exception $e) {
        return response()->json(['error' => $e->getMessage()], 500);
    }
})->name('image.proxy');

use App\Http\Controllers\SelfGeneratedProgramController;

// Running Program Generator V2 (SEO Optimized Slug: /buat-program-lari)
Route::redirect('/realistic-running-program', '/buat-program-lari', 301);
Route::redirect('/tools/realistic-running-program', '/buat-program-lari', 301);
Route::redirect('/buat-program', '/buat-program-lari?start=1', 301);
Route::get('/buat-program-lari', [SelfGeneratedProgramController::class, 'index'])->name('programs.realistic');
Route::post('/api/programs/generate', [SelfGeneratedProgramController::class, 'generate'])->name('generator.generate');
Route::post('/api/programs/generate-screened', [SelfGeneratedProgramController::class, 'generate'])->name('generator.screened');
Route::post('/api/programs/store-pending', [SelfGeneratedProgramController::class, 'storePending'])->name('generator.store-pending');
Route::middleware('auth')->group(function() {
    Route::post('/api/programs/ai-chat/turn', [SelfGeneratedProgramController::class, 'aiChatTurn'])
        ->middleware('throttle:20,1')
        ->name('generator.ai-chat.turn');
    Route::post('/api/programs/save', [SelfGeneratedProgramController::class, 'saveToCalendar'])->name('generator.save');
    Route::post('/api/programs/pay', [SelfGeneratedProgramController::class, 'createPayment'])->name('api.programs.pay');
    Route::post('/api/programs/verify-promo', [SelfGeneratedProgramController::class, 'verifyPromoCode'])->name('api.programs.verify-promo');
    Route::post('/api/programs/unlock-promo', [SelfGeneratedProgramController::class, 'unlockWithPromo'])->name('api.programs.unlock-promo');
});

Route::get('/reports/{event}', [App\Http\Controllers\PublicEventReportController::class, 'show'])->name('report.show');
Route::post('/reports/{event}/participants/{participant}', [App\Http\Controllers\PublicEventReportController::class, 'updateParticipant'])->name('report.participant.update');
Route::get('/reports/{event}/export', [App\Http\Controllers\PublicEventReportController::class, 'exportParticipants'])->name('report.export');
Route::get('/reports/{event}/export-xlsx', [App\Http\Controllers\PublicEventReportController::class, 'exportParticipantsXlsx'])->name('report.export.xlsx');
Route::post('/reports/{event}/participants/{participant}/status', [App\Http\Controllers\PublicEventReportController::class, 'updateParticipantStatus'])->name('report.participant.status');
Route::post('/reports/{event}/participants/{participant}/podium', [App\Http\Controllers\PublicEventReportController::class, 'updateParticipantPodium'])->name('report.participant.podium');
Route::post('/reports/{event}/podium-visibility', [App\Http\Controllers\PublicEventReportController::class, 'togglePodiumVisibility'])->name('report.podium.visibility');
Route::post('/reports/{event}/scan-qr', [App\Http\Controllers\PublicEventReportController::class, 'scanQr'])->name('report.scan-qr');
Route::get('/reports/{event}/recent-scans', [App\Http\Controllers\PublicEventReportController::class, 'recentScans'])->name('report.recent-scans');
Route::get('/reports/{event}/offline-snapshot', [App\Http\Controllers\PublicEventReportController::class, 'offlineSnapshot'])
    ->withoutMiddleware([\App\Http\Middleware\HandleInertiaRequests::class])
    ->name('report.offline-snapshot');
Route::post('/reports/{event}/offline-sync', [App\Http\Controllers\PublicEventReportController::class, 'offlineSync'])
    ->withoutMiddleware([\App\Http\Middleware\HandleInertiaRequests::class])
    ->name('report.offline-sync');
Route::options('/reports/{event}/offline-sync', function () {
    return response('', 204, [
        'Access-Control-Allow-Origin' => '*',
        'Access-Control-Allow-Methods' => 'POST, OPTIONS',
        'Access-Control-Allow-Headers' => 'Content-Type, Accept, X-Requested-With',
        'Access-Control-Max-Age' => '86400',
    ]);
});
Route::get('/reports/{event}/rpc-export', [App\Http\Controllers\PublicEventReportController::class, 'exportRpcSummary'])->name('report.rpc-export');
Route::get('/reports/{event}/export-html', [App\Http\Controllers\PublicEventReportController::class, 'exportStaticHtml'])->name('report.export-html');
Route::get('/reports/{event}/doorprize-list', [App\Http\Controllers\PublicEventReportController::class, 'doorprizeList'])->name('report.doorprize-list');


Route::get('/coach-ladder-program', function () {
    return view('coach.hub');
})->name('coach.hub');

// 301 Redirects for Clean SEO Slugs
Route::redirect('/programs/beginner-5k-training-plan-6a1266c2896ee', '/programs/program-lari-5k-pemula', 301);
Route::redirect('/programs/advanced-5k-training-plan-6982840438301', '/programs/program-lari-5k-advanced', 301);
Route::redirect('/programs/program-5k-sub-20-menit-6972facae618a', '/programs/program-lari-5k-sub-20-menit', 301);

Route::get('/programs', [App\Http\Controllers\PublicProgramController::class, 'index'])->name('programs.index');
Route::get('/programs/{slug}', [App\Http\Controllers\PublicProgramController::class, 'show'])->name('programs.show');

// SEO Keyword Landing Pages
Route::get('/program-lari-5k', [App\Http\Controllers\ProgramLandingPageController::class, 'program5k'])->name('landing.program-lari-5k');
Route::get('/program-lari-5k-pemula', [App\Http\Controllers\ProgramLandingPageController::class, 'program5kPemula'])->name('landing.program-lari-5k-pemula');
Route::get('/program-lari-10k', [App\Http\Controllers\ProgramLandingPageController::class, 'program10k'])->name('landing.program-lari-10k');
Route::get('/program-half-marathon', [App\Http\Controllers\ProgramLandingPageController::class, 'programHalfMarathon'])->name('landing.program-half-marathon');
Route::get('/program-lari-sub-20', [App\Http\Controllers\ProgramLandingPageController::class, 'programSub20'])->name('landing.program-lari-sub-20');
Route::get('/coach-lari-online', [App\Http\Controllers\ProgramLandingPageController::class, 'coachOnline'])->name('landing.coach-lari-online');

// Run Connect Feature Routes
use App\Http\Controllers\RunConnectController;
Route::get('/cari-teman-lari', [RunConnectController::class, 'index'])->name('run-connect.index');
Route::get('/api/run-connect/threads', [RunConnectController::class, 'getThreads'])->name('api.run-connect.threads');
Route::get('/api/run-connect/threads/{id}', [RunConnectController::class, 'showThread'])->name('api.run-connect.thread');
Route::post('/api/run-connect/threads', [RunConnectController::class, 'storeThread'])->name('api.run-connect.store');
Route::post('/api/run-connect/generate-description', [RunConnectController::class, 'generateAiDescription'])->middleware('throttle:10,1')->name('api.run-connect.generate-description');
Route::post('/api/run-connect/threads/{id}/join', [RunConnectController::class, 'joinThread'])->name('api.run-connect.join');
Route::post('/api/run-connect/threads/{id}/snap-payment', [RunConnectController::class, 'createSnapPayment'])->name('api.run-connect.snap-payment');
Route::post('/api/run-connect/threads/{id}/snap-verify/{topup}', [RunConnectController::class, 'verifySnapPayment'])->name('api.run-connect.snap-verify');
Route::post('/api/run-connect/threads/{id}/leave', [RunConnectController::class, 'leaveThread'])->name('api.run-connect.leave');
Route::post('/api/run-connect/threads/{id}/report', [RunConnectController::class, 'reportThread'])->name('api.run-connect.report');
Route::get('/api/run-connect/random-match', [RunConnectController::class, 'randomMatch'])->name('api.run-connect.random-match');
Route::get('/api/run-connect/history', [RunConnectController::class, 'getHistory'])->name('api.run-connect.history');
Route::get('/api/run-connect/approvals', [RunConnectController::class, 'getApprovals'])->name('api.run-connect.approvals');
// Run Connect Enhancements
Route::get('/api/run-connect/threads/{id}/messages', [RunConnectController::class, 'getMessages'])->name('api.run-connect.messages');
Route::post('/api/run-connect/threads/{id}/messages', [RunConnectController::class, 'sendMessage'])->middleware('throttle:30,1')->name('api.run-connect.messages.store');
Route::post('/api/run-connect/threads/{id}/rate', [RunConnectController::class, 'rateThread'])->name('api.run-connect.rate');
Route::post('/api/run-connect/threads/{id}/upload-gpx', [RunConnectController::class, 'uploadGpx'])->name('api.run-connect.gpx');
Route::delete('/api/run-connect/threads/{id}/gpx', [RunConnectController::class, 'deleteGpx'])->name('api.run-connect.gpx.delete');
Route::put('/api/run-connect/threads/{id}', [RunConnectController::class, 'updateThread'])->name('api.run-connect.update');
Route::delete('/api/run-connect/threads/{id}', [RunConnectController::class, 'destroyThread'])->name('api.run-connect.destroy');
Route::post('/api/run-connect/threads/{id}/approve/{participantId}', [RunConnectController::class, 'approveParticipant'])->name('api.run-connect.approve');
Route::post('/api/run-connect/threads/{id}/reject/{participantId}', [RunConnectController::class, 'rejectParticipant'])->name('api.run-connect.reject');
Route::post('/api/run-connect/threads/{id}/check-in/{participantId}', [RunConnectController::class, 'checkInParticipant'])->name('api.run-connect.check-in');
Route::get('/api/run-connect/runner/{userId}/profile', [RunConnectController::class, 'getRunnerProfile'])->name('api.run-connect.runner-profile');
Route::get('/api/run-connect/buddies', [RunConnectController::class, 'getRunningBuddies'])->name('api.run-connect.buddies');
Route::post('/api/run-connect/threads/{id}/recap', [RunConnectController::class, 'uploadRecap'])->name('api.run-connect.recap');
Route::get('/api/run-connect/leaderboard', [RunConnectController::class, 'getLeaderboard'])->name('api.run-connect.leaderboard');
Route::get('/api/strava/leaderboard', [App\Http\Controllers\HomeController::class, 'stravaLeaderboard'])->name('api.strava.leaderboard');

// Notifications API
Route::get('/api/quick-search', [App\Http\Controllers\GlobalSearchController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('api.quick-search');

Route::get('/api/notifications', [RunConnectController::class, 'getNotifications'])->name('api.notifications.index');
Route::post('/api/notifications/read-all', [RunConnectController::class, 'readAllNotifications'])->name('api.notifications.read-all');
Route::post('/api/notifications/{id}/read', [RunConnectController::class, 'readNotification'])->name('api.notifications.read');

// Public Marketplace
Route::get('/marketplace', [App\Http\Controllers\Marketplace\MarketplaceController::class, 'index'])->name('marketplace.index');
Route::get('/marketplace/kebijakan', [App\Http\Controllers\Marketplace\MarketplaceController::class, 'policy'])->name('marketplace.policy');
Route::get('/marketplace/policy', function () {
    return redirect()->route('marketplace.policy', [], 301);
});
Route::get('/kebijakan-marketplace', function () {
    return redirect()->route('marketplace.policy', [], 301);
});
Route::get('/marketplace/product/{slug}', [App\Http\Controllers\Marketplace\MarketplaceController::class, 'show'])
    ->where('slug', '[a-zA-Z0-9\-_]+')
    ->name('marketplace.show');
Route::post('/marketplace/product/{slug}/report', [App\Http\Controllers\Marketplace\MarketplaceController::class, 'report'])
    ->where('slug', '[a-zA-Z0-9\-_]+')
    ->middleware('throttle:10,1')
    ->name('marketplace.report');


// Newsletter
Route::post('/subscribe', [App\Http\Controllers\NewsletterController::class, 'store'])->name('newsletter.subscribe');

// Public race results API (must be before /events/{slug} to avoid route conflict)
Route::get('/api/events/{slug}/results', [App\Http\Controllers\RaceResultController::class, 'index'])
    ->where('slug', '[a-z0-9\-]+')
    ->name('api.events.results');

Route::get('/registrasi-komunitas', [App\Http\Controllers\CommunityRegistrationController::class, 'index'])->name('community.register.index');
Route::post('/registrasi-komunitas', [App\Http\Controllers\CommunityRegistrationController::class, 'start'])->name('community.register.start');
Route::get('/registrasi-komunitas/{event:slug}/{community:slug}', [App\Http\Controllers\CommunityRegistrationController::class, 'show'])
    ->withoutScopedBindings()
    ->name('community.register.show');
Route::post('/registrasi-komunitas/{event:slug}/{community:slug}/pic', [App\Http\Controllers\CommunityRegistrationController::class, 'updatePic'])
    ->withoutScopedBindings()
    ->name('community.register.pic');
Route::get('/registrasi-komunitas/{event:slug}/{community:slug}/participants', [App\Http\Controllers\CommunityRegistrationController::class, 'listParticipants'])
    ->withoutScopedBindings()
    ->name('community.register.participants');
Route::post('/registrasi-komunitas/{event:slug}/{community:slug}/participants', [App\Http\Controllers\CommunityRegistrationController::class, 'storeParticipant'])
    ->withoutScopedBindings()
    ->name('community.register.participants.store');
Route::put('/registrasi-komunitas/{event:slug}/{community:slug}/participants/{participant}', [App\Http\Controllers\CommunityRegistrationController::class, 'updateParticipant'])
    ->withoutScopedBindings()
    ->name('community.register.participants.update');
Route::delete('/registrasi-komunitas/{event:slug}/{community:slug}/participants/{participant}', [App\Http\Controllers\CommunityRegistrationController::class, 'deleteParticipant'])
    ->withoutScopedBindings()
    ->name('community.register.participants.delete');
Route::post('/registrasi-komunitas/{event:slug}/{community:slug}/invoice', [App\Http\Controllers\CommunityRegistrationController::class, 'generateInvoice'])
    ->withoutScopedBindings()
    ->name('community.register.invoice');
Route::post('/registrasi-komunitas/{event:slug}/{community:slug}/invoice/cancel', [App\Http\Controllers\CommunityRegistrationController::class, 'cancelInvoice'])
    ->withoutScopedBindings()
    ->name('community.register.invoice.cancel');

Route::get('/registrasi-komunitas/{event:slug}/{registration}', [App\Http\Controllers\CommunityRegistrationController::class, 'legacyShow'])
    ->whereNumber('registration')
    ->name('community.register.show.legacy');

// Public event routes (Kalender Lari)
Route::get('/jadwal-lari', [App\Http\Controllers\PublicRunningEventController::class, 'index'])->name('events.index');
Route::post('/jadwal-lari/submissions/request-otp', [App\Http\Controllers\PublicRunningEventSubmissionController::class, 'requestOtp'])->middleware('throttle:3,1')->name('events.submissions.request-otp');
Route::post('/jadwal-lari/submissions', [App\Http\Controllers\PublicRunningEventSubmissionController::class, 'store'])->middleware('throttle:5,1')->name('events.submissions.store');
Route::get('/event-lari-di-{city}', [App\Http\Controllers\PublicRunningEventController::class, 'cityArchive'])->name('events.city');
Route::get('/jadwal-{category}', [App\Http\Controllers\PublicRunningEventController::class, 'categoryArchive'])
    ->where('category', '(5k|10k|half-marathon|marathon|trail-run|fun-run|virtual-run|ultra-marathon)')
    ->name('events.category');
Route::get('/event-category/event-lari-{city}', function (Request $request, $city) {
    $to = route('events.city', ['city' => $city]);
    $qs = $request->getQueryString();
    if ($qs) {
        $to .= '?'.$qs;
    }

    return redirect()->to($to, 301);
})->where('city', '[a-z0-9\-]+');
Route::get('/event-lari/{slug}', [App\Http\Controllers\PublicRunningEventController::class, 'show'])->name('running-event.detail');
Route::post('/event-lari/{slug}/reminder', [App\Http\Controllers\PublicRunningEventController::class, 'toggleReminder'])->middleware('throttle:20,1')->name('running-event.reminder.toggle');
Route::post('/event-lari/{slug}/report', [App\Http\Controllers\PublicRunningEventController::class, 'report'])->middleware('throttle:10,1')->name('running-event.report');
Route::post('/api/running-events/{slug}/rating', [App\Http\Controllers\EventRatingController::class, 'store'])->name('api.running-events.rating.store');
Route::get('/paolorunfest', function (Request $request) {
    $to = route('events.show', 'paolorunfest-2026');
    $qs = $request->getQueryString();
    if ($qs) {
        $to .= '?'.$qs;
    }

    return redirect()->to($to, 301);
});
Route::get('/gajayana-track', function (Request $request) {
    $to = route('events.show', 'latihan-bersama-kamis-gajayana');
    $qs = $request->getQueryString();
    if ($qs) {
        $to .= '?'.$qs;
    }

    return redirect()->to($to, 301);
});

// Legacy public event routes redirects
Route::get('/events/{slug}/participants-list', function ($slug) {
    return redirect()->route('events.participants-list', $slug, 301);
});
Route::get('/events/{slug}', function ($slug) {
    return redirect()->route('events.show', $slug, 301);
});
Route::get('/events/{slug}/register', function ($slug) {
    return redirect()->route('events.register', $slug, 301);
});
Route::get('/events/{slug}/payment/{transaction}', function ($slug, $transaction) {
    return redirect()->route('events.payment', ['slug' => $slug, 'transaction' => $transaction], 301);
});

Route::get('/legacy-events', [App\Http\Controllers\PublicEventController::class, 'index'])->name('legacy.events.index');

// New event routes (event/{slug})
Route::get('/event/{slug}/participants-list', [App\Http\Controllers\PublicEventController::class, 'getParticipants'])->name('events.participants-list');
Route::get('/event/{slug}/bib-check', [App\Http\Controllers\EventBibCheckController::class, 'show'])->name('events.bib-check');
Route::get('/event/{slug}/bib-check/export-html', [App\Http\Controllers\EventBibCheckController::class, 'exportStaticHtml'])->middleware('auth')->name('events.bib-check.export-html');
Route::get('/event/{slug}/bib/{bib}', [App\Http\Controllers\EventBibCheckController::class, 'show'])->where('bib', '[^/]+')->name('events.bib-check.bib');
Route::get('/event/{slug}/certificate/{bib}', [App\Http\Controllers\EventCertificateController::class, 'download'])
    ->where('bib', '[^/]+')
    ->middleware('throttle:60,1')
    ->name('events.certificate.download');
Route::get('/api/events/{slug}/podium', [App\Http\Controllers\EventCertificateController::class, 'podiumJson'])
    ->middleware('throttle:120,1')
    ->name('api.events.podium');
Route::get('/api/events/{slug}/bib-check', [App\Http\Controllers\EventBibCheckController::class, 'lookup'])->middleware('throttle:120,1')->name('api.events.bib-check');
Route::get('/api/events/{slug}/waiting-room/status', [App\Http\Controllers\PublicEventController::class, 'waitingRoomStatus'])
    ->withoutMiddleware([
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,
        \App\Http\Middleware\SetLocaleFromSession::class,
        \App\Http\Middleware\HandleInertiaRequests::class,
        \App\Http\Middleware\AfterLoginTrialRestore::class,
    ])
    ->middleware('throttle:180,1')
    ->name('api.events.waiting-room.status');
Route::get('/event/{slug}', [App\Http\Controllers\PublicEventController::class, 'show'])->name('events.show');

Route::get('/event/{slug}/register', [App\Http\Controllers\EventRegistrationController::class, 'show'])->name('events.register');
Route::get('/event/{slug}/payment/{transaction}', [App\Http\Controllers\EventRegistrationController::class, 'payment'])->name('events.payment');
Route::post('/event/{slug}/payment/{transaction}/upload-proof', [App\Http\Controllers\EventRegistrationController::class, 'uploadProof'])->middleware('throttle:30,1')->name('events.payment.upload-proof');
Route::get('/event/{slug}/prediction', [App\Http\Controllers\EventPredictionController::class, 'show'])->name('events.prediction');
Route::post('/event/{slug}/prediction/predict', [App\Http\Controllers\EventPredictionController::class, 'predict'])->middleware('throttle:30,1')->name('events.prediction.predict');
Route::get('/event/{slug}/lanjutkan-pembayaran', [App\Http\Controllers\EventPaymentRecoveryController::class, 'show'])->name('events.payments.continue');
Route::post('/event/{slug}/register', [App\Http\Controllers\EventRegistrationController::class, 'store'])->middleware('throttle:20,1')->name('events.register.store');
Route::post('/event/{slug}/register/coupon', [App\Http\Controllers\EventRegistrationController::class, 'applyCoupon'])->middleware('throttle:20,1')->name('events.register.coupon');
Route::post('/event/{slug}/register/quota', [App\Http\Controllers\EventRegistrationController::class, 'checkQuota'])->middleware('throttle:60,1')->name('events.register.quota');
Route::post('/event/{slug}/register/check-unique', [App\Http\Controllers\EventRegistrationController::class, 'checkUnique'])->middleware('throttle:30,1')->name('events.register.check-unique');

Route::post('/ocr/ktp', [App\Http\Controllers\OCRController::class, 'scanKTP'])->name('ocr.ktp')->middleware('throttle:10,1');
Route::post('/event/{slug}/support', [App\Http\Controllers\PublicEventController::class, 'storeSupport'])->name('events.support.store');

Route::prefix('/event/{slug}/latbar-race')->group(function () {
    Route::get('/status', [App\Http\Controllers\EO\LatbarRaceController::class, 'status'])->name('events.latbar-race.status');

    Route::middleware('auth')->group(function () {
        Route::post('/setup', [App\Http\Controllers\EO\LatbarRaceController::class, 'setup'])->name('events.latbar-race.setup');
        Route::post('/start', [App\Http\Controllers\EO\LatbarRaceController::class, 'start'])->name('events.latbar-race.start');
        Route::post('/finish', [App\Http\Controllers\EO\LatbarRaceController::class, 'finish'])->name('events.latbar-race.finish');
        Route::post('/winner', [App\Http\Controllers\EO\LatbarRaceController::class, 'setWinner'])->name('events.latbar-race.winner');
        Route::post('/reset', [App\Http\Controllers\EO\LatbarRaceController::class, 'reset'])->name('events.latbar-race.reset');
        Route::post('/target-time', [App\Http\Controllers\EO\LatbarRaceController::class, 'updateTargetTime'])->name('events.latbar-race.target-time');
    });
});

Route::post('/api/events/{slug}/payments/pending', [App\Http\Controllers\EventPaymentRecoveryController::class, 'pending'])->middleware('throttle:20,1')->name('api.events.payments.pending');
Route::get('/api/events/{slug}/payments/{transaction}/status', [App\Http\Controllers\EventPaymentRecoveryController::class, 'status'])->middleware('throttle:30,1')->name('api.events.payments.status');
Route::post('/api/events/{slug}/payments/{transaction}/resume', [App\Http\Controllers\EventPaymentRecoveryController::class, 'resume'])->middleware('throttle:20,1')->name('api.events.payments.resume');
Route::get('/api/events/{slug}/tickets/{transaction}', [App\Http\Controllers\EventPaymentRecoveryController::class, 'ticket'])->middleware('throttle:30,1')->name('api.events.tickets.show');
Route::get('/api/events/{slug}/success-ticket', [App\Http\Controllers\PublicEventController::class, 'getSuccessTicket'])->middleware('throttle:60,1')->name('api.events.success-ticket');

// EO Landing Page
Route::get('/event-organizer', function () {
    return view('eo.landing');
})->name('eo.landing');

// Public Pages
Route::get('/p/{slug}', [App\Http\Controllers\PageController::class, 'show'])->name('pages.show');

Route::get('/lang/{locale}', function (Illuminate\Http\Request $request, string $locale) {
    $locale = strtolower(trim($locale));
    if (! in_array($locale, ['id', 'en'], true)) {
        $locale = 'id';
    }

    $request->session()->put('locale', $locale);
    app()->setLocale($locale);

    $referer = $request->headers->get('referer');
    if ($referer) {
        $parsed = parse_url($referer);
        $path = $parsed['path'] ?? '/';
        parse_str($parsed['query'] ?? '', $queryParams);
        $queryParams['lang'] = $locale;
        $newUrl = $path . '?' . http_build_query($queryParams);
        return redirect($newUrl);
    }

    return redirect()->back();
})->name('lang.switch');

// Public Blog
Route::get('/blog', [App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/kategori/{slug}', [App\Http\Controllers\BlogController::class, 'category'])->name('blog.category');
Route::get('/blog/{slug}', [App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');

// Public API: Upcoming events for home page
Route::get('/api/events/upcoming', function () {
    $result = Illuminate\Support\Facades\Cache::remember('api.events.upcoming', 600, function () {
        try {
            if (! Illuminate\Support\Facades\Schema::hasTable('events')) {
                return [];
            }

            $now = now();

            $baseQuery = App\Models\Event::with('categories')
                ->select('id', 'name', 'slug', 'start_at', 'location_name', 'created_at', 'user_id', 'external_registration_link')
                ->published()
                ->where('start_at', '>=', $now)
                ->orderBy('start_at', 'asc');

            $events = (clone $baseQuery)
                ->whereYear('start_at', $now->year)
                ->whereMonth('start_at', $now->month)
                ->limit(4)
                ->get();

            if ($events->isEmpty()) {
                $nextMonth = $now->copy()->addMonth();

                $events = (clone $baseQuery)
                    ->whereYear('start_at', $nextMonth->year)
                    ->whereMonth('start_at', $nextMonth->month)
                    ->limit(4)
                    ->get();
            }

            return $events->map(function ($e) {
                $dt = $e->start_at ?: $e->created_at;

                return [
                    'name'      => $e->name,
                    'slug'      => $e->slug ?: Illuminate\Support\Str::slug($e->name),
                    'is_eo'     => $e->is_eo,
                    'date'      => optional($dt)->format('Y-m-d'),
                    'time'      => (function() use ($dt) {
                        $t = optional($dt)->format('H:i');
                        return ($t === '00:00') ? '05:00' : $t;
                    })(),
                    'location'  => $e->location_name,
                    'url'       => $e->public_url,
                    'distances' => $e->categories->pluck('name')->toArray(),
                ];
            })->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    });
    return response()->json($result ?? []);
})->middleware('throttle:60,1')->name('api.events.upcoming');

// Public API: Latest blog articles for home page
Route::get('/api/blog/latest', function () {
    $result = Illuminate\Support\Facades\Cache::remember('api.blog.latest_v2', 600, function () {
        try {
            if (! Illuminate\Support\Facades\Schema::hasTable('articles')) {
                return [];
            }

            return \App\Models\Article::published()
                ->orderByRaw('COALESCE(published_at, created_at, updated_at) DESC')
                ->limit(3)
                ->get()
                ->map(function ($a) {
                    $img = $a->getFeaturedImageUrl();
                    $dt = $a->published_at ?: $a->created_at;

                    return [
                        'title'   => $a->localized_title,
                        'slug'    => $a->slug,
                        'excerpt' => $a->localized_excerpt,
                        'date'    => optional($dt)->format('Y-m-d'),
                        'image'   => $img,
                        'url'     => $a->localized_canonical_url ?: route('blog.show', $a->slug),
                    ];
                })->toArray();
        } catch (\Throwable $e) {
            return [];
        }
    });
    return response()->json($result ?? []);
})->middleware('throttle:60,1')->name('api.blog.latest');

// Public API: Cyberpunk Leaderboard (40days)
Route::get('/api/leaderboard/40days', [\App\Http\Controllers\LeaderboardController::class, 'index'])
    ->name('api.leaderboard.40days');
Route::get('/api/club/members', [\App\Http\Controllers\LeaderboardController::class, 'clubMembers'])
    ->name('api.club.members');

// Leaderboard UI
Route::get('/leaderboard/40days', function () {
    return view('leaderboard.cyberpunk');
})->name('leaderboard.cyberpunk');

// Auth routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [App\Http\Controllers\Auth\AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [App\Http\Controllers\Auth\AuthController::class, 'login']);
    Route::post('/login/phone/request', [App\Http\Controllers\Auth\AuthController::class, 'requestPhoneOtp'])->name('login.phone.request');
    Route::post('/login/phone/verify', [App\Http\Controllers\Auth\AuthController::class, 'verifyPhoneOtp'])->name('login.phone.verify');
    Route::get('/register', [App\Http\Controllers\Auth\AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [App\Http\Controllers\Auth\AuthController::class, 'register']);

    // Runner special registration
    Route::get('/runner-register', [App\Http\Controllers\Runner\RunnerRegistrationController::class, 'create'])->name('runner.register');
    Route::post('/runner-register', [App\Http\Controllers\Runner\RunnerRegistrationController::class, 'store'])->name('runner.register.store');
    Route::get('/forgot-password', [App\Http\Controllers\Auth\AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password', [App\Http\Controllers\Auth\AuthController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [App\Http\Controllers\Auth\AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password', [App\Http\Controllers\Auth\AuthController::class, 'updatePassword'])->name('password.update');

    // Google Auth
    Route::get('auth/google', [App\Http\Controllers\Auth\AuthController::class, 'redirectToGoogle'])->name('auth.google');
    Route::get('auth/google/callback', [App\Http\Controllers\Auth\AuthController::class, 'handleGoogleCallback']);

    // Strava Auth (Login / Register using Strava)
    Route::get('auth/strava', [App\Http\Controllers\Auth\AuthController::class, 'redirectToStrava'])->name('auth.strava');
    Route::get('auth/strava/callback', [App\Http\Controllers\Auth\AuthController::class, 'handleStravaCallback'])->name('auth.strava.callback');
});

// Public Pages
Route::get('/p/{slug}', [App\Http\Controllers\PageController::class, 'show'])->name('pages.show');

// User directory routes (Public)
Route::get('/users', [App\Http\Controllers\UserController::class, 'index'])->name('users.index');
Route::get('/runners', function (Illuminate\Http\Request $request) {
    $request->merge(['role' => 'runner']);

    return app(App\Http\Controllers\UserController::class)->index($request);
})->name('runners.index');
Route::get('/users/runners', function (Illuminate\Http\Request $request) {
    $request->merge(['role' => 'runner']);

    return app(App\Http\Controllers\UserController::class)->index($request);
})->name('users.runners');
Route::get('/coaches', [App\Http\Controllers\CoachListController::class, 'index'])->name('coaches.index');
Route::get('/users/coaches', [App\Http\Controllers\CoachListController::class, 'index'])->name('users.coaches');

Route::get('/login/token/{user}', [App\Http\Controllers\Auth\AuthController::class, 'autoLogin'])
    ->name('login.token')
    ->middleware('signed');

Route::middleware('auth')->group(function () {
    // Challenge / Leaderboard Routes
    // Route::get('/challenge/submit', [App\Http\Controllers\ChallengeController::class, 'create'])->name('challenge.create'); // Moved to public
    Route::post('/challenge/submit', [App\Http\Controllers\ChallengeController::class, 'store'])->name('challenge.store');

    Route::post('/logout', [App\Http\Controllers\Auth\AuthController::class, 'logout'])->name('logout');

    // Profile routes (accessible by all authenticated users)
    Route::get('/profile', function () {
        $role = auth()->user()->role ?? 'runner';
        return match ($role) {
            'admin' => redirect()->route('admin.profile'),
            'eo' => redirect()->route('eo.profile'),
            'coach' => redirect()->route('coach.profile'),
            default => redirect()->route('runner.profile'),
        };
    })->name('profile.show');
    Route::put('/profile', [App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/upload-avatar', [App\Http\Controllers\ProfileController::class, 'uploadAvatar'])->name('profile.upload-avatar');
    Route::post('/profile/upload-banner', [App\Http\Controllers\ProfileController::class, 'uploadBanner'])->name('profile.upload-banner');
    Route::post('/profile/upload-gallery', [App\Http\Controllers\ProfileController::class, 'uploadGallery'])->name('profile.upload-gallery');
    Route::post('/profile/delete-gallery', [App\Http\Controllers\ProfileController::class, 'deleteGalleryImage'])->name('profile.delete-gallery');
    Route::post('/profile/update-phone', [App\Http\Controllers\ProfileController::class, 'updatePhone'])->name('profile.update-phone');

    // Follow routes
    Route::post('/follow/{user}', [App\Http\Controllers\FollowController::class, 'follow'])->name('follow');
    Route::post('/unfollow/{user}', [App\Http\Controllers\FollowController::class, 'unfollow'])->name('unfollow');

    Route::middleware('role:runner|coach')->prefix('self-coaching')->name('self-coaching.')->group(function () {
        Route::get('/', [App\Http\Controllers\SelfCoachingController::class, 'index'])->name('index');
        Route::put('/', [App\Http\Controllers\SelfCoachingController::class, 'update'])->middleware('throttle:90,1')->name('update');
    });

    // Chat routes
    Route::middleware('role:runner|coach|admin')->group(function () {
        Route::get('/chat', [App\Http\Controllers\ChatController::class, 'index'])->name('chat.index');
        Route::get('/chat/{user}', [App\Http\Controllers\ChatController::class, 'show'])->name('chat.show');
        Route::post('/chat/{user}', [App\Http\Controllers\ChatController::class, 'store'])->name('chat.store');
        Route::get('/api/chat/conversations', [App\Http\Controllers\ChatController::class, 'getConversations'])->name('chat.conversations');
        Route::get('/api/chat/{userId}/messages', [App\Http\Controllers\ChatController::class, 'getMessages'])->name('chat.messages');
    });

    // Feed routes
    Route::get('/feed', [App\Http\Controllers\FeedController::class, 'index'])->name('feed.index');
    Route::post('/feed', [App\Http\Controllers\FeedController::class, 'store'])->name('feed.store');
    Route::delete('/feed/{post}', [App\Http\Controllers\FeedController::class, 'destroy'])->name('feed.destroy');
    Route::post('/feed/{post}/like', [App\Http\Controllers\FeedController::class, 'like'])->name('feed.like');
    Route::post('/feed/{post}/unlike', [App\Http\Controllers\FeedController::class, 'unlike'])->name('feed.unlike');
    Route::post('/feed/{post}/comment', [App\Http\Controllers\FeedController::class, 'comment'])->name('feed.comment');

    // Notification routes
    Route::middleware(['role:runner|user|coach|eo|admin'])->group(function () {
        Route::get('/notifications', [App\Http\Controllers\NotificationController::class, 'index'])->name('notifications.index');
        Route::get('/api/notifications/unread', [App\Http\Controllers\NotificationController::class, 'getUnread'])->name('notifications.unread');
        Route::post('/notifications/{notification}/read', [App\Http\Controllers\NotificationController::class, 'markAsRead'])->name('notifications.read');
        Route::post('/notifications/read-all', [App\Http\Controllers\NotificationController::class, 'markAllAsRead'])->name('notifications.read-all');
    });

    // Race Master Management (Admin / EO)
    Route::middleware('role:admin|eo')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('races', App\Http\Controllers\Admin\RaceController::class);
        Route::post('races/{race}/participants', [App\Http\Controllers\Admin\RaceParticipantController::class, 'store'])->name('races.participants.store');
        Route::put('races/{race}/participants/{raceSessionParticipant}', [App\Http\Controllers\Admin\RaceParticipantController::class, 'update'])->name('races.participants.update');
        Route::delete('races/{race}/participants/{raceSessionParticipant}', [App\Http\Controllers\Admin\RaceParticipantController::class, 'destroy'])->name('races.participants.destroy');

        // Race Sessions Management & Cleanup
        Route::get('race-sessions', [App\Http\Controllers\Admin\RaceSessionController::class, 'index'])->name('race-sessions.index');
        Route::delete('race-sessions/{session}', [App\Http\Controllers\Admin\RaceSessionController::class, 'destroy'])->name('race-sessions.destroy');
        Route::post('race-sessions/{session}/reset', [App\Http\Controllers\Admin\RaceSessionController::class, 'reset'])->name('race-sessions.reset');
        Route::post('race-sessions/bulk-destroy', [App\Http\Controllers\Admin\RaceSessionController::class, 'bulkDestroy'])->name('race-sessions.bulk-destroy');
        Route::post('race-sessions/clean-empty', [App\Http\Controllers\Admin\RaceSessionController::class, 'cleanEmpty'])->name('race-sessions.clean-empty');
    });

    // Admin routes
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'show'])->name('profile');

        // Running Analysis (Admin)
        Route::prefix('running-analysis')->name('running-analysis.')->group(function () {
            // Sessions
            Route::get('/sessions', [App\Http\Controllers\Admin\RunningAnalysis\SessionController::class, 'index'])->name('sessions.index');
            Route::post('/sessions', [App\Http\Controllers\Admin\RunningAnalysis\SessionController::class, 'store'])->name('sessions.store');
            Route::get('/sessions/{session}', [App\Http\Controllers\Admin\RunningAnalysis\SessionController::class, 'show'])->name('sessions.show');
            Route::patch('/sessions/{session}', [App\Http\Controllers\Admin\RunningAnalysis\SessionController::class, 'update'])->name('sessions.update');
            Route::post('/sessions/{session}/runners', [App\Http\Controllers\Admin\RunningAnalysis\SessionController::class, 'addRunners'])->name('sessions.runners.add');
            Route::delete('/sessions/{session}/runners/{user}', [App\Http\Controllers\Admin\RunningAnalysis\SessionController::class, 'removeRunner'])->name('sessions.runners.remove');
            Route::get('/sessions/{session}/search-runners', [App\Http\Controllers\Admin\RunningAnalysis\SessionController::class, 'searchRunners'])->name('sessions.runners.search');
            
            // Capture
            Route::get('/capture/{session}', [App\Http\Controllers\Admin\RunningAnalysis\CaptureController::class, 'show'])->name('capture');
            
            // Upload Manual Video
            Route::get('/sessions/{session}/upload-video', [App\Http\Controllers\Admin\RunningAnalysis\CaptureController::class, 'showUploadForm'])->name('upload-video.form');
            
            // Trial API (used by Capture UI)
            Route::post('/sessions/{session}/trials', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'store'])->name('trials.store');
            Route::post('/trials/{trial}/artifacts', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'uploadArtifact'])->name('trials.artifacts.upload');
            Route::post('/trials/{trial}/finalize', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'finalize'])->name('trials.finalize');
            
            // Trial Review placeholders
            Route::get('/trials/{trial}/review', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'review'])->name('trials.review');
            Route::get('/trials/{trial}/pdf', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'downloadPdf'])->name('trials.pdf');
            Route::post('/trials/{trial}/reject', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'reject'])->name('trials.reject');
            Route::post('/trials/{trial}/approve', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'approve'])->name('trials.approve');
            Route::get('/trials/{trial}/artifacts/{artifact}', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'serveArtifact'])->name('trials.artifact');
            Route::post('/trials/{trial}/analyze-sync', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'analyzeSync'])->name('trials.analyze-sync');

            // Runner Analysis Requests (Admin management)
            Route::prefix('requests')->name('requests.')->group(function () {
                Route::get('/', [App\Http\Controllers\Admin\RunningAnalysis\AnalysisRequestController::class, 'index'])->name('index');
                Route::get('/{analysisRequest}', [App\Http\Controllers\Admin\RunningAnalysis\AnalysisRequestController::class, 'show'])->name('show');
                Route::post('/{analysisRequest}/approve', [App\Http\Controllers\Admin\RunningAnalysis\AnalysisRequestController::class, 'approve'])->name('approve');
                Route::post('/{analysisRequest}/reject', [App\Http\Controllers\Admin\RunningAnalysis\AnalysisRequestController::class, 'reject'])->name('reject');
                Route::post('/{analysisRequest}/schedule', [App\Http\Controllers\Admin\RunningAnalysis\AnalysisRequestController::class, 'schedule'])->name('schedule');
                Route::post('/{analysisRequest}/complete', [App\Http\Controllers\Admin\RunningAnalysis\AnalysisRequestController::class, 'complete'])->name('complete');
            });
        });

        // Kalender Pelari Management (Admin)
        Route::prefix('kalender-pelari')->name('kalender-pelari.')->group(function () {
            // Proyek Pengguna & Cetak
            Route::get('/proyek', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'projectsIndex'])->name('projects.index');
            Route::get('/proyek/{project}', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'projectsShow'])->name('projects.show');
            Route::patch('/proyek/{project}/status', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'projectsUpdateStatus'])->name('projects.update-status');
            Route::delete('/proyek/{project}', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'projectsDestroy'])->name('projects.destroy');

            // Template Idola / Atlet Lari
            Route::get('/templates', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'templatesIndex'])->name('templates.index');
            Route::get('/templates/create', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'templatesCreate'])->name('templates.create');
            Route::post('/templates', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'templatesStore'])->name('templates.store');
            Route::get('/templates/{template}/edit', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'templatesEdit'])->name('templates.edit');
            Route::put('/templates/{template}', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'templatesUpdate'])->name('templates.update');
            Route::delete('/templates/{template}', [App\Http\Controllers\Admin\KalenderPelariAdminController::class, 'templatesDestroy'])->name('templates.destroy');
        });

        // Event Calendar Management
        Route::get('events/import', [App\Http\Controllers\Admin\EventController::class, 'import'])->name('events.import');
        Route::post('events/import', [App\Http\Controllers\Admin\EventController::class, 'storeImport'])->name('events.import.store');
        Route::get('events/schedules-run', [App\Http\Controllers\Admin\EventController::class, 'schedulesRun'])->name('events.schedules-run');
        Route::post('events/schedules-run/sync', [App\Http\Controllers\Admin\EventController::class, 'syncSchedulesRun'])->name('events.schedules-run.sync');
        Route::get('events/indonesia-marathon', [App\Http\Controllers\Admin\EventController::class, 'indonesiaMarathon'])->name('events.indonesia-marathon');
        Route::post('events/indonesia-marathon/sync', [App\Http\Controllers\Admin\EventController::class, 'syncIndonesiaMarathon'])->name('events.indonesia-marathon.sync');
        Route::post('events/sync', [App\Http\Controllers\Admin\EventController::class, 'sync'])->name('events.sync');
        Route::post('events/rewrite-drafts', [App\Http\Controllers\Admin\EventController::class, 'rewriteDraftDescriptions'])->name('events.rewrite-drafts');
        Route::post('events/parse-banner', [App\Http\Controllers\Admin\EventController::class, 'parseBannerWithAi'])->name('events.parse-banner');
        Route::delete('events/drafts', [App\Http\Controllers\Admin\EventController::class, 'destroyAllDrafts'])->name('events.destroy-drafts');
        Route::get('events/reports', [App\Http\Controllers\Admin\RunningEventReportController::class, 'index'])->name('events.reports.index');
        Route::post('events/reports/{report}/status', [App\Http\Controllers\Admin\RunningEventReportController::class, 'updateStatus'])->name('events.reports.status');
        Route::resource('events', App\Http\Controllers\Admin\EventController::class);
        Route::resource('communities', App\Http\Controllers\Admin\CommunityController::class);

        // WhatsApp Logs (Admin)
        Route::get('whatsapp-logs', [App\Http\Controllers\Admin\WhatsAppLogController::class, 'index'])->name('whatsapp-logs.index');
        Route::post('whatsapp-logs/{log}/resend', [App\Http\Controllers\Admin\WhatsAppLogController::class, 'resend'])->name('whatsapp-logs.resend');
        Route::post('events/{event}/toggle-featured', [App\Http\Controllers\Admin\EventController::class, 'toggleFeatured'])->name('events.toggle-featured');
        Route::post('events/{event}/toggle-active', [App\Http\Controllers\Admin\EventController::class, 'toggleActive'])->name('events.toggle-active');
        Route::post('events/{event}/set-status', [App\Http\Controllers\Admin\EventController::class, 'setStatus'])->name('events.set-status');
        Route::post('events/{event}/download-banner', [App\Http\Controllers\Admin\EventController::class, 'downloadBannerToGallery'])->name('events.download-banner');
        Route::post('events/{event}/remove-gallery-image', [App\Http\Controllers\Admin\EventController::class, 'removeGalleryImage'])->name('events.remove-gallery-image');
        Route::get('event-submissions', [App\Http\Controllers\Admin\EventSubmissionController::class, 'index'])->name('event-submissions.index');
        Route::get('event-submissions/{submission}', [App\Http\Controllers\Admin\EventSubmissionController::class, 'show'])->name('event-submissions.show');
        Route::post('event-submissions/{submission}/approve', [App\Http\Controllers\Admin\EventSubmissionController::class, 'approve'])->name('event-submissions.approve');
        Route::post('event-submissions/{submission}/reject', [App\Http\Controllers\Admin\EventSubmissionController::class, 'reject'])->name('event-submissions.reject');
        Route::resource('master-gpx', App\Http\Controllers\Admin\MasterGpxController::class)->except(['show']);
        
        // Strength Exercises Management
        Route::post('strength-exercises/seed', [App\Http\Controllers\Admin\StrengthExerciseController::class, 'seedDefaults'])->name('strength-exercises.seed');
        Route::resource('strength-exercises', App\Http\Controllers\Admin\StrengthExerciseController::class)->except(['create', 'show', 'edit']);

        // User Management
        Route::post('users/disable-all-wa', [App\Http\Controllers\Admin\UserController::class, 'disableAllWaNotify'])->name('users.disable-all-wa');
        Route::resource('users', App\Http\Controllers\Admin\UserController::class);
        Route::get('users/{user}/transactions', [App\Http\Controllers\Admin\UserController::class, 'transactions'])->name('users.transactions');
        Route::post('users/{user}/wallet', [App\Http\Controllers\Admin\UserController::class, 'adjustWallet'])->name('users.wallet');
        Route::post('users/{user}/reward', [App\Http\Controllers\Admin\UserController::class, 'grantReward'])->name('users.reward');
        Route::post('users/{user}/toggle-status', [App\Http\Controllers\Admin\UserController::class, 'toggleStatus'])->name('users.toggle-status');
        Route::post('users/{user}/toggle-runlink', [App\Http\Controllers\Admin\UserController::class, 'toggleRunLink'])->name('users.toggle-runlink');
        Route::post('users/{user}/toggle-wa', [App\Http\Controllers\Admin\UserController::class, 'toggleWaNotify'])->name('users.toggle-wa');
        Route::post('users/{user}/toggle-wa-whitelist', [App\Http\Controllers\Admin\UserController::class, 'toggleWaWhitelist'])->name('users.toggle-wa-whitelist');
        Route::post('users/{user}/impersonate', [App\Http\Controllers\Admin\UserController::class, 'impersonate'])->name('users.impersonate');
        Route::post('users/{user}/login-token', [App\Http\Controllers\Admin\UserController::class, 'generateLoginToken'])->name('users.login-token');
        Route::post('users/{user}/send-whatsapp', [App\Http\Controllers\Admin\UserController::class, 'sendWhatsApp'])->name('users.send-whatsapp');

        // RunLink Ecosystem Admin Hub
        Route::prefix('runlink')->name('runlink.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'index'])->name('index');
            Route::get('/pages', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'pages'])->name('pages');
            Route::post('/pages/{page}/toggle', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'togglePage'])->name('pages.toggle');
            Route::post('/pages/{page}/featured', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'toggleFeaturedPage'])->name('pages.featured');
            Route::get('/subdomains', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'subdomains'])->name('subdomains');
            Route::post('/subdomains/{page}/handle', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'handleSubdomain'])->name('subdomains.handle');
            Route::post('/subdomains/community/{community}/handle', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'handleCommunitySubdomain'])->name('subdomains.community.handle');
            Route::post('/subdomains/event/{event}/handle', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'handleEventSubdomain'])->name('subdomains.event.handle');
            Route::get('/products', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'products'])->name('products');
            Route::post('/products/{product}/moderate', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'moderateProduct'])->name('products.moderate');
            Route::get('/products/{product}/download', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'downloadProductFile'])->name('products.download');
            Route::get('/services', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'services'])->name('services');
            Route::post('/services/{service}/moderate', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'moderateService'])->name('services.moderate');
            Route::get('/service-orders', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'serviceOrders'])->name('service-orders');
            Route::post('/service-orders/{order}/resolve', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'resolveServiceOrder'])->name('service-orders.resolve');
            Route::get('/orders', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'orders'])->name('orders');
            Route::post('/orders/{order}/resolve', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'resolveOrder'])->name('orders.resolve');
            Route::post('/orders/{order}/reset-download', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'resetDownloadLimit'])->name('orders.reset-download');
            Route::get('/reports', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'reports'])->name('reports');
            Route::post('/reports/{report}/handle', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'handleReport'])->name('reports.handle');
            Route::get('/settings', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'settings'])->name('settings');
            Route::post('/settings', [App\Http\Controllers\Admin\RunLinkAdminController::class, 'updateSettings'])->name('settings.update');
        });

        Route::get('/marketplace/settings', [App\Http\Controllers\Admin\MarketplaceSettingsController::class, 'index'])->name('marketplace.settings');
        Route::post('/marketplace/settings', [App\Http\Controllers\Admin\MarketplaceSettingsController::class, 'update'])->name('marketplace.settings.update');
        Route::resource('marketplace/categories', App\Http\Controllers\Admin\MarketplaceCategoryController::class)->names('marketplace.categories');
        Route::resource('marketplace/brands', App\Http\Controllers\Admin\MarketplaceBrandController::class)->names('marketplace.brands');
        Route::get('/marketplace/auctions', [App\Http\Controllers\Admin\MarketplaceAuctionController::class, 'index'])->name('marketplace.auctions.index');
        Route::get('/marketplace/auctions/{product}', [App\Http\Controllers\Admin\MarketplaceAuctionController::class, 'show'])->name('marketplace.auctions.show');
        Route::post('/marketplace/auctions/{product}/cancel', [App\Http\Controllers\Admin\MarketplaceAuctionController::class, 'cancel'])->name('marketplace.auctions.cancel');
        Route::post('/marketplace/auctions/{product}/finalize', [App\Http\Controllers\Admin\MarketplaceAuctionController::class, 'finalize'])->name('marketplace.auctions.finalize');
        Route::get('/marketplace/consignments', [App\Http\Controllers\Admin\MarketplaceConsignmentController::class, 'index'])->name('marketplace.consignments.index');
        Route::post('/marketplace/consignments/{intake}/received', [App\Http\Controllers\Admin\MarketplaceConsignmentController::class, 'markReceived'])->name('marketplace.consignments.received');
        Route::post('/marketplace/consignments/{intake}/listed', [App\Http\Controllers\Admin\MarketplaceConsignmentController::class, 'markListed'])->name('marketplace.consignments.listed');

        // Marketplace Admin Order & Dispute Resolution Management
        Route::get('/marketplace/orders', [App\Http\Controllers\Admin\MarketplaceOrderController::class, 'index'])->name('marketplace.orders.index');
        Route::get('/marketplace/orders/{order}', [App\Http\Controllers\Admin\MarketplaceOrderController::class, 'show'])->name('marketplace.orders.show');
        Route::post('/marketplace/orders/{order}/tracking', [App\Http\Controllers\Admin\MarketplaceOrderController::class, 'updateTracking'])->name('marketplace.orders.tracking');
        Route::post('/marketplace/orders/{order}/resolve-release', [App\Http\Controllers\Admin\MarketplaceOrderController::class, 'resolveReleaseToSeller'])->name('marketplace.orders.resolve-release');
        Route::post('/marketplace/orders/{order}/resolve-refund', [App\Http\Controllers\Admin\MarketplaceOrderController::class, 'resolveRefundToBuyer'])->name('marketplace.orders.resolve-refund');

        // Marketplace Admin Product Oversight & Moderation
        Route::get('/marketplace/products', [App\Http\Controllers\Admin\MarketplaceProductManagementController::class, 'index'])->name('marketplace.products.index');
        Route::post('/marketplace/products/toggle-require-approval', [App\Http\Controllers\Admin\MarketplaceProductManagementController::class, 'toggleRequireApproval'])->name('marketplace.products.toggle-require-approval');
        Route::post('/marketplace/products/{product}/approve', [App\Http\Controllers\Admin\MarketplaceProductManagementController::class, 'approve'])->name('marketplace.products.approve');
        Route::post('/marketplace/products/{product}/reject', [App\Http\Controllers\Admin\MarketplaceProductManagementController::class, 'reject'])->name('marketplace.products.reject');
        Route::post('/marketplace/products/{product}/toggle-featured', [App\Http\Controllers\Admin\MarketplaceProductManagementController::class, 'toggleFeatured'])->name('marketplace.products.toggle-featured');
        Route::post('/marketplace/products/{product}/toggle-active', [App\Http\Controllers\Admin\MarketplaceProductManagementController::class, 'toggleActive'])->name('marketplace.products.toggle-active');
        Route::delete('/marketplace/products/{product}', [App\Http\Controllers\Admin\MarketplaceProductManagementController::class, 'destroy'])->name('marketplace.products.destroy');
        Route::get('/marketplace/reports', [App\Http\Controllers\Admin\MarketplaceReportController::class, 'index'])->name('marketplace.reports.index');
        Route::post('/marketplace/reports/{report}/status', [App\Http\Controllers\Admin\MarketplaceReportController::class, 'updateStatus'])->name('marketplace.reports.status');

        // Program Management (Admin)
        Route::get('programs', [App\Http\Controllers\Admin\ProgramController::class, 'index'])->name('programs.index');
        Route::get('programs/{program}', [App\Http\Controllers\Admin\ProgramController::class, 'show'])->name('programs.show');
        Route::post('programs/{program}/toggle-publish', [App\Http\Controllers\Admin\ProgramController::class, 'togglePublish'])->name('programs.toggle-publish');
        Route::post('programs/{program}/toggle-featured', [App\Http\Controllers\Admin\ProgramController::class, 'toggleFeatured'])->name('programs.toggle-featured');
        Route::post('programs/{program}/toggle-active', [App\Http\Controllers\Admin\ProgramController::class, 'toggleActive'])->name('programs.toggle-active');
        Route::post('programs/bulk-status', [App\Http\Controllers\Admin\ProgramController::class, 'bulkUpdateStatus'])->name('programs.bulk-status');
        Route::delete('programs/{program}', [App\Http\Controllers\Admin\ProgramController::class, 'destroy'])->name('programs.destroy');

        // Page Management
        Route::resource('pages', App\Http\Controllers\Admin\PageController::class);

        // Menu Management
        Route::resource('menus', App\Http\Controllers\Admin\MenuController::class)->except(['show', 'create']);
        Route::post('menus/{menu}/items', [App\Http\Controllers\Admin\MenuController::class, 'addItem'])->name('menus.items.store');
        Route::put('menus/items/{item}', [App\Http\Controllers\Admin\MenuController::class, 'updateItem'])->name('menus.items.update');
        Route::delete('menus/items/{item}', [App\Http\Controllers\Admin\MenuController::class, 'deleteItem'])->name('menus.items.destroy');
        Route::post('menus/{menu}/reorder', [App\Http\Controllers\Admin\MenuController::class, 'reorder'])->name('menus.reorder');

        // Blog Management
        Route::post('blog/articles/generate', [App\Http\Controllers\Admin\Blog\ArticleController::class, 'generate'])->name('blog.articles.generate');
        Route::post('blog/articles/refine', [App\Http\Controllers\Admin\Blog\ArticleController::class, 'refine'])->name('blog.articles.refine');
        Route::post('blog/articles/suggest-topics', [App\Http\Controllers\Admin\Blog\ArticleController::class, 'suggestTopics'])->name('blog.articles.suggest-topics');
        Route::post('blog/articles/agent/brainstorm', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'brainstorm'])->name('blog.articles.agent.brainstorm');
        Route::post('blog/articles/agent/research', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'research'])->name('blog.articles.agent.research');
        Route::post('blog/articles/agent/write', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'write'])->name('blog.articles.agent.write');
        Route::post('blog/articles/agent/write-en', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'writeEn'])->name('blog.articles.agent.write-en');
        Route::get('blog/articles/agent/status/{uuid}', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'status'])->name('blog.articles.agent.status');
        Route::post('blog/articles/agent/translate', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'translate'])->name('blog.articles.agent.translate');
        Route::post('blog/articles/agent/apply', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'apply'])->name('blog.articles.agent.apply');
        Route::post('blog/articles/agent/search-images', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'searchImages'])->name('blog.articles.agent.search-images');
        Route::post('blog/articles/agent/attach-image', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'attachImage'])->name('blog.articles.agent.attach-image');
        Route::post('blog/articles/agent/auto-fetch-images', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'autoFetchAllImages'])->name('blog.articles.agent.auto-fetch-images');
        Route::post('blog/articles/agent/fetch-featured-image', [App\Http\Controllers\Admin\Blog\ArticleAgentController::class, 'fetchFeaturedImage'])->name('blog.articles.agent.fetch-featured-image');
        Route::post('blog/articles/{article}/toggle-featured', [App\Http\Controllers\Admin\Blog\ArticleController::class, 'toggleFeatured'])->name('blog.articles.toggle-featured');
        Route::resource('blog/articles', App\Http\Controllers\Admin\Blog\ArticleController::class)->names('blog.articles');
        Route::resource('blog/categories', App\Http\Controllers\Admin\Blog\CategoryController::class)->names('blog.categories');
        Route::resource('blog/ai-topics', App\Http\Controllers\Admin\Blog\AiArticleTopicController::class)->names('blog.ai-topics')->except(['show']);
        Route::post('blog/ai-topics/seed', [App\Http\Controllers\Admin\Blog\AiArticleTopicController::class, 'seed'])->name('blog.ai-topics.seed');
        Route::post('blog/images/upload', [App\Http\Controllers\Admin\Blog\ImageController::class, 'upload'])->name('blog.images.upload');
        Route::get('blog/import', [App\Http\Controllers\Admin\Blog\ImportController::class, 'index'])->name('blog.import');
        Route::post('blog/import', [App\Http\Controllers\Admin\Blog\ImportController::class, 'store'])->name('blog.import.store');

        // Media Library
        Route::get('blog/media', [App\Http\Controllers\Admin\Blog\MediaController::class, 'index'])->name('blog.media.index');
        Route::post('blog/media', [App\Http\Controllers\Admin\Blog\MediaController::class, 'store'])->name('blog.media.store');
        Route::delete('blog/media/{media}', [App\Http\Controllers\Admin\Blog\MediaController::class, 'destroy'])->name('blog.media.destroy');

        Route::post('/leaderboard/sync', function () {
            Illuminate\Support\Facades\Artisan::call('leaderboard:sync');

            return response()->json(['ok' => true]);
        })->name('leaderboard.sync');

        // Photo Tagging Management
        Route::get('photo-tagging/events', [\App\Http\Controllers\Admin\PhotoTaggingEventController::class, 'index'])->name('photo-tagging.events.index');
        Route::get('photo-tagging/events/{event}/photos', [\App\Http\Controllers\Admin\PhotoTaggingPhotoController::class, 'index'])->name('photo-tagging.photos.index');
        Route::post('photo-tagging/events/{event}/photos/upload', [\App\Http\Controllers\Admin\PhotoTaggingPhotoController::class, 'upload'])->name('photo-tagging.photos.upload');
        Route::post('photo-tagging/photos/{photo}/tags', [\App\Http\Controllers\Admin\PhotoTaggingPhotoController::class, 'tags'])->name('photo-tagging.photos.tags');
        Route::post('photo-tagging/photos/{photo}/publish', [\App\Http\Controllers\Admin\PhotoTaggingPhotoController::class, 'publish'])->name('photo-tagging.photos.publish');
        Route::delete('photo-tagging/photos/{photo}', [\App\Http\Controllers\Admin\PhotoTaggingPhotoController::class, 'destroy'])->name('photo-tagging.photos.destroy');

        // Pacer Marketplace Administration (Verification, Fee Config, Escrow & Disputes)
        Route::get('pacers', [App\Http\Controllers\Admin\PacerAdminController::class, 'index'])->name('pacers.index');
        Route::post('pacers/fee', [App\Http\Controllers\Admin\PacerAdminController::class, 'updateFee'])->name('pacers.fee.update');
        Route::post('pacers/{pacer}/approve', [App\Http\Controllers\Admin\PacerAdminController::class, 'approve'])->name('pacers.approve');
        Route::post('pacers/{pacer}/reject', [App\Http\Controllers\Admin\PacerAdminController::class, 'reject'])->name('pacers.reject');
        Route::get('pacer-bookings', [App\Http\Controllers\Admin\PacerBookingAdminController::class, 'index'])->name('pacer-bookings.index');
        Route::post('pacer-bookings/{booking}/resolve', [App\Http\Controllers\Admin\PacerBookingAdminController::class, 'resolveDispute'])->name('pacer-bookings.resolve');

        // Transaction Management
        Route::get('transactions', [App\Http\Controllers\Admin\TransactionController::class, 'index'])->name('transactions.index');
        Route::post('transactions/withdrawals/{withdrawal}/approve', [App\Http\Controllers\Admin\TransactionController::class, 'approveWithdrawal'])->name('transactions.withdrawals.approve');
        Route::post('transactions/withdrawals/{withdrawal}/reject', [App\Http\Controllers\Admin\TransactionController::class, 'rejectWithdrawal'])->name('transactions.withdrawals.reject');
        Route::delete('transactions/events/{transaction}', [App\Http\Controllers\Admin\TransactionController::class, 'destroyEventTransaction'])->name('transactions.events.destroy');
        Route::delete('transactions/ledger/{transaction}', [App\Http\Controllers\Admin\TransactionController::class, 'destroyLedgerTransaction'])->name('transactions.ledger.destroy');

        // Integration Settings
        Route::get('/integration-settings', [App\Http\Controllers\Admin\IntegrationSettingsController::class, 'index'])->name('integration.settings');
        Route::post('/integration-settings', [App\Http\Controllers\Admin\IntegrationSettingsController::class, 'update'])->name('integration.settings.update');
        Route::post('/integration-settings/mail-test', [App\Http\Controllers\Admin\IntegrationSettingsController::class, 'testMailAccount'])->name('integration.settings.mail-test');
        Route::post('/integration-settings/mail-reset-cooldown', [App\Http\Controllers\Admin\IntegrationSettingsController::class, 'resetMailCooldown'])->name('integration.settings.mail-reset-cooldown');

        // V-Card Settings
        Route::get('/vcard-settings', [App\Http\Controllers\Admin\VCardSettingsController::class, 'index'])->name('vcard.settings');
        Route::post('/vcard-settings', [App\Http\Controllers\Admin\VCardSettingsController::class, 'update'])->name('vcard.settings.update');

        // SEO Settings
        Route::get('/seo-settings', [App\Http\Controllers\Admin\SeoSettingsController::class, 'index'])->name('seo.settings');
        Route::post('/seo-settings', [App\Http\Controllers\Admin\SeoSettingsController::class, 'update'])->name('seo.settings.update');

        // Theme & Appearance Settings (Global Public & Dashboard Presets)
        Route::get('/theme-settings', [App\Http\Controllers\Admin\ThemeSettingsController::class, 'index'])->name('theme.settings');
        Route::post('/theme-settings', [App\Http\Controllers\Admin\ThemeSettingsController::class, 'update'])->name('theme.settings.update');
        Route::post('/theme-settings/reset', [App\Http\Controllers\Admin\ThemeSettingsController::class, 'reset'])->name('theme.settings.reset');

        // Contribution Points Settings (Events, GPX, RunConnect, Redeem Rate)
        Route::get('/point-settings', [App\Http\Controllers\Admin\PointSettingsController::class, 'index'])->name('point.settings');
        Route::post('/point-settings', [App\Http\Controllers\Admin\PointSettingsController::class, 'update'])->name('point.settings.update');
        Route::post('/point-settings/reset', [App\Http\Controllers\Admin\PointSettingsController::class, 'reset'])->name('point.settings.reset');

        Route::get('reports/event-finance', [App\Http\Controllers\Admin\EventFinanceReportController::class, 'index'])->name('reports.event-finance.index');
        Route::get('reports/event-finance/{event}', [App\Http\Controllers\Admin\EventFinanceReportController::class, 'show'])->name('reports.event-finance.show');
        Route::get('reports/event-finance/{event}/export-excel', [App\Http\Controllers\Admin\EventFinanceReportController::class, 'exportExcel'])->name('reports.event-finance.export-excel');
        Route::post('reports/event-finance/{event}/payouts', [App\Http\Controllers\Admin\EventFinanceReportController::class, 'storePayout'])->name('reports.event-finance.payouts.store');
        Route::delete('reports/event-finance/payouts/{payout}', [App\Http\Controllers\Admin\EventFinanceReportController::class, 'destroyPayout'])->name('reports.event-finance.payouts.destroy');
        Route::put('reports/event-finance/payouts/{payout}', [App\Http\Controllers\Admin\EventFinanceReportController::class, 'updatePayout'])->name('reports.event-finance.payouts.update');

        Route::get('email-reports', [App\Http\Controllers\Admin\EmailReportController::class, 'index'])->name('email-reports.index');
        Route::get('email-reports/export', [App\Http\Controllers\Admin\EmailReportController::class, 'export'])->name('email-reports.export');
        Route::get('email-reports/print', [App\Http\Controllers\Admin\EmailReportController::class, 'print'])->name('email-reports.print');
        Route::get('email-monitoring', [App\Http\Controllers\Admin\EmailMonitoringController::class, 'index'])->name('email-monitoring.index');

        // Challenges Module Management (Admin CRUD, Sponsors, Participants, Clues, Refunds, CSV)
        Route::prefix('challenges')->name('challenges.')->group(function () {
            Route::get('/', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'create'])->name('create');
            Route::post('/upload-image', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'uploadImage'])->name('upload-image');
            Route::post('/', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'store'])->name('store');
            Route::get('/{challenge}/edit', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'edit'])->name('edit');
            Route::put('/{challenge}', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'update'])->name('update');
            Route::delete('/{challenge}', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'destroy'])->name('destroy');

            Route::post('/{challenge}/sponsors', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'storeSponsor'])->name('sponsors.store');
            Route::delete('/{challenge}/sponsors/{sponsor}', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'destroySponsor'])->name('sponsors.destroy');

            Route::get('/{challenge}/participants', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'participants'])->name('participants');
            Route::post('/{challenge}/participants/{participant}/verify-refund', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'verifyAndRefund'])->name('participants.verify-refund');
            Route::post('/{challenge}/participants/{participant}/disqualify', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'disqualify'])->name('participants.disqualify');
            Route::post('/{challenge}/clues/{submission}/review', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'reviewClue'])->name('clues.review');
            Route::get('/{challenge}/export-csv', [App\Http\Controllers\Admin\ChallengeManagementController::class, 'exportCsv'])->name('export-csv');
        });
    });

    // Runner routes
    Route::middleware('role:runner|user|admin|coach|eo')->prefix('runner')->name('runner.')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'show'])->name('profile');
        
        // Running Analysis Requests (Runner-initiated)
        Route::prefix('analysis-requests')->name('analysis-requests.')->group(function () {
            Route::get('/', [App\Http\Controllers\Runner\AnalysisRequestController::class, 'index'])->name('index');
            Route::get('/create', [App\Http\Controllers\Runner\AnalysisRequestController::class, 'create'])->name('create');
            Route::post('/', [App\Http\Controllers\Runner\AnalysisRequestController::class, 'store'])->name('store');
        });

        // Running Analysis Review for Runner
        Route::get('/running-analysis/trials/{trial}', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'runnerReview'])->name('running-analysis.trials.review');
        Route::get('/running-analysis/trials/{trial}/pdf', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'runnerDownloadPdf'])->name('running-analysis.trials.pdf');
        Route::get('/running-analysis/trials/{trial}/artifacts/{artifact}', [App\Http\Controllers\Admin\RunningAnalysis\TrialController::class, 'serveRunnerArtifact'])->name('running-analysis.trials.artifact');

        Route::post('/profile/toggle-wa', [DashboardController::class, 'toggleWaNotification'])->name('profile.toggle-wa');
        
        // WA Subscription routes (Program Reminder Rp 20rb/bln)
        Route::prefix('wa-subscription')->name('wa-subscription.')->group(function () {
            Route::post('/checkout', [App\Http\Controllers\Runner\WaSubscriptionController::class, 'checkout'])->name('checkout');
            Route::post('/confirm', [App\Http\Controllers\Runner\WaSubscriptionController::class, 'confirm'])->name('confirm');
            Route::get('/history', [App\Http\Controllers\Runner\WaSubscriptionController::class, 'history'])->name('history');
        });
        Route::get('/programs', [App\Http\Controllers\Runner\ProgramController::class, 'index'])->name('programs');

        // Runner Integrations (Strava, Garmin, Email, WhatsApp)
        Route::get('/integrations', [App\Http\Controllers\Runner\IntegrationController::class, 'index'])->name('integrations.index');
        Route::post('/integrations/verify-email', [App\Http\Controllers\Runner\IntegrationController::class, 'sendVerificationEmail'])->name('integrations.verify-email');

        Route::get('/garmin/connect', [App\Http\Controllers\Runner\GarminController::class, 'connect'])->name('garmin.connect');
        Route::get('/garmin/callback', [App\Http\Controllers\Runner\GarminController::class, 'callback'])->name('garmin.callback');
        Route::post('/garmin/disconnect', [App\Http\Controllers\Runner\GarminController::class, 'disconnect'])->name('garmin.disconnect');
        Route::post('/garmin/sync-program', [App\Http\Controllers\Runner\GarminController::class, 'syncProgram'])->name('garmin.sync-program');
        Route::post('/garmin/sync-self-coaching', [App\Http\Controllers\Runner\GarminController::class, 'syncSelfCoaching'])->name('garmin.sync-self-coaching');
        Route::get('/garmin/export-ics', [App\Http\Controllers\Runner\GarminController::class, 'exportIcs'])->name('garmin.export-ics');
        Route::post('/garmin/watch-token', [App\Http\Controllers\Runner\GarminController::class, 'issueWatchToken'])->name('garmin.watch-token');
        Route::delete('/garmin/watch-token', [App\Http\Controllers\Runner\GarminController::class, 'revokeWatchToken'])->name('garmin.watch-token.revoke');

        Route::get('/strava/connect', [App\Http\Controllers\Runner\StravaController::class, 'connect'])->name('strava.connect');
        Route::get('/strava/callback', [App\Http\Controllers\Runner\StravaController::class, 'callback'])->name('strava.callback');
        Route::match(['get', 'post'], '/strava/disconnect', [App\Http\Controllers\Runner\StravaController::class, 'disconnect'])->name('strava.disconnect');
        Route::post('/strava/sync', [App\Http\Controllers\Runner\StravaController::class, 'sync'])->name('strava.sync');
        Route::get('/strava/activities/{stravaActivityId}/details', [App\Http\Controllers\Runner\StravaController::class, 'activityDetails'])->name('strava.activities.details');
        Route::get('/strava/activities/{stravaActivityId}/streams', [App\Http\Controllers\Runner\StravaController::class, 'activityStreams'])->name('strava.activities.streams');
        Route::get('/strava/activities/{stravaActivityId}/ai-analysis', [App\Http\Controllers\Runner\StravaController::class, 'activityAiAnalysis'])->name('strava.activities.ai-analysis');
        // Challenge Programs listing (filtered)
        Route::get('/programs/challenges', function (Illuminate\Http\Request $request) {
            $request->merge(['challenge' => 1]);

            return app(App\Http\Controllers\PublicProgramController::class)->index($request);
        })->name('programs.challenges');
        Route::get('/calendar', [CalendarController::class, 'index'])->name('calendar');
        Route::get('/calendar/events', [CalendarController::class, 'events'])->name('calendar.events');
        Route::get('/calendar/workout-plans', [CalendarController::class, 'workoutPlans'])->name('calendar.workout-plans');
        Route::post('/calendar/update-session-status', [CalendarController::class, 'updateSessionStatus'])->name('calendar.update-session-status');
        Route::post('/calendar/custom-workout', [CalendarController::class, 'storeCustomWorkout'])->name('calendar.custom-workout.store');
        Route::delete('/calendar/custom-workout/{customWorkout}', [CalendarController::class, 'deleteCustomWorkout'])->name('calendar.custom-workout.delete');
        Route::post('/calendar/custom-workout/{customWorkout}/delete', [CalendarController::class, 'deleteCustomWorkout'])->name('calendar.custom-workout.delete.post');
        Route::delete('/calendar/program-session/{enrollment}/{sessionDay}', [CalendarController::class, 'deleteProgramSession'])->name('calendar.program-session.delete');
        Route::post('/calendar/program-session/{enrollment}/{sessionDay}/delete', [CalendarController::class, 'deleteProgramSession'])->name('calendar.program-session.delete.post');
        Route::delete('/calendar/enrollment/{enrollment}', [CalendarController::class, 'deleteEnrollment'])->name('calendar.enrollment.delete');
        Route::post('/calendar/enrollment/{enrollment}/delete', [CalendarController::class, 'deleteEnrollment'])->name('calendar.enrollment.delete.post');
        Route::post('/calendar/reset-plan', [CalendarController::class, 'resetPlan'])->name('calendar.reset-plan');
        Route::post('/calendar/reset-plan-list', [CalendarController::class, 'resetPlanList'])->name('calendar.reset-plan-list');
        Route::post('/calendar/apply-program', [CalendarController::class, 'applyProgram'])->name('calendar.apply-program');
        Route::post('/calendar/restore-program', [CalendarController::class, 'restoreProgram'])->name('calendar.restore-program');
        Route::post('/calendar/update-pb', [CalendarController::class, 'updatePb'])->name('calendar.update-pb');
        Route::post('/calendar/apply-program-adaptation', [CalendarController::class, 'applyProgramAdaptation'])->name('calendar.apply-program-adaptation');
        Route::get('/calendar/training-status', [CalendarController::class, 'trainingStatus'])->name('calendar.training-status');
        Route::post('/calendar/update-weekly-target', [CalendarController::class, 'updateWeeklyTarget'])->name('calendar.update-weekly-target');
        Route::post('/calendar/reset-plan-list', [CalendarController::class, 'resetPlanList'])->name('calendar.reset-plan-list');
        Route::post('/calendar/reschedule', [CalendarController::class, 'reschedule'])->name('calendar.reschedule');
        Route::post('/calendar/reschedule-program', [CalendarController::class, 'rescheduleProgram'])->name('calendar.reschedule-program');
        Route::post('/calendar/adaptive-reschedule/preview', [CalendarController::class, 'previewAdaptiveReschedule'])->name('calendar.adaptive-reschedule.preview');
        Route::post('/calendar/adaptive-reschedule/apply', [CalendarController::class, 'applyAdaptiveReschedule'])->name('calendar.adaptive-reschedule.apply');

        // My GPX Management (Runner)
        Route::get('/gpx', [App\Http\Controllers\PublicGpxController::class, 'myGpx'])->name('gpx.index');
        Route::get('/gpx/{masterGpx}/edit', [App\Http\Controllers\PublicGpxController::class, 'editMyGpx'])->name('gpx.edit');
        Route::put('/gpx/{masterGpx}', [App\Http\Controllers\PublicGpxController::class, 'updateMyGpx'])->name('gpx.update');
        Route::delete('/gpx/{masterGpx}', [App\Http\Controllers\PublicGpxController::class, 'destroyMyGpx'])->name('gpx.destroy');

        // Event & Points Contribution Management (Runner)
        Route::get('/event-poin', [App\Http\Controllers\Runner\EventContributionController::class, 'index'])->name('contributions.index');
        Route::post('/event-poin/redeem', [App\Http\Controllers\Runner\EventContributionController::class, 'redeem'])->name('contributions.redeem');
        Route::delete('/event-poin/submissions/{submission}', [App\Http\Controllers\Runner\EventContributionController::class, 'destroy'])->name('contributions.destroy');

        Route::get('/calendar/weekly-volume', [CalendarController::class, 'weeklyVolume'])->name('calendar.weekly-volume');

        // Program purchase & enrollment
        Route::post('/programs/{program}/purchase', [App\Http\Controllers\Runner\ProgramPurchaseController::class, 'purchase'])->name('programs.purchase');
        Route::post('/programs/{program}/enroll-free', [App\Http\Controllers\Runner\ProgramEnrollmentController::class, 'enrollFree'])->name('programs.enroll-free');

        // Program reviews
        Route::post('/programs/{program}/reviews', [App\Http\Controllers\Runner\ProgramReviewController::class, 'store'])->name('programs.reviews.store');

        // Generate program (Daniels Formula)
        Route::post('/programs/generate', [App\Http\Controllers\Runner\GenerateProgramController::class, 'generate'])->name('programs.generate');

        // Strava AI Analysis (Strava MCP)
        Route::get('/strava/analysis-status', [App\Http\Controllers\Runner\StravaAnalysisController::class, 'status'])->name('strava.analysis.status');
        Route::post('/strava/analyze', [App\Http\Controllers\Runner\StravaAnalysisController::class, 'analyze'])->name('strava.analyze');

        // Athlete Invoices (Tagihan Coach)
        Route::prefix('invoices')->name('invoices.')->group(function () {
            Route::get('/', [App\Http\Controllers\Runner\InvoiceController::class, 'index'])->name('index');
            Route::get('/{invoice}', [App\Http\Controllers\Runner\InvoiceController::class, 'show'])->name('show');
            Route::get('/{invoice}/print', [App\Http\Controllers\Runner\InvoiceController::class, 'printInvoice'])->name('print');
            Route::post('/{invoice}/confirm-payment', [App\Http\Controllers\Runner\InvoiceController::class, 'confirmPayment'])->name('confirm-payment');
            Route::post('/{invoice}/pay-wallet', [App\Http\Controllers\Runner\InvoiceController::class, 'payWithWallet'])->name('pay-wallet');
        });
    });

    // Marketplace routes (accessible by all authenticated users)
    Route::middleware(['role:runner,coach,eo,admin'])->prefix('marketplace')->name('marketplace.')->group(function () {
        // City autocomplete & Shipping cost API
        Route::get('/api/cities', [App\Http\Controllers\Marketplace\CheckoutController::class, 'searchCities'])->name('cities.autocomplete');
        Route::post('/checkout/shipping-cost', [App\Http\Controllers\Marketplace\CheckoutController::class, 'calculateShipping'])->name('checkout.shipping-cost');

        // Seller Management
        Route::resource('seller/products', App\Http\Controllers\Marketplace\ProductController::class)->names('seller.products');
        Route::post('seller/products/{product}/mark-sold', [App\Http\Controllers\Marketplace\ProductController::class, 'markSold'])->name('seller.products.mark-sold');
        Route::post('seller/products/{product}/mark-unsold', [App\Http\Controllers\Marketplace\ProductController::class, 'markUnsold'])->name('seller.products.mark-unsold');
        Route::post('seller/products/{product}/toggle-archive', [App\Http\Controllers\Marketplace\ProductController::class, 'toggleArchive'])->name('seller.products.toggle-archive');
        Route::post('seller/products/{product}/boost', [App\Http\Controllers\Marketplace\ProductController::class, 'boost'])->name('seller.products.boost');
        Route::post('seller/products/{product}/featured', [App\Http\Controllers\Marketplace\ProductController::class, 'requestFeatured'])->name('seller.products.featured');
        Route::post('seller/orders/{order}/process', [App\Http\Controllers\Marketplace\ProductController::class, 'processOrder'])->name('seller.orders.process');
        Route::post('seller/orders/{order}/pack', [App\Http\Controllers\Marketplace\ProductController::class, 'packOrder'])->name('seller.orders.pack');
        Route::post('seller/orders/{order}/ship', [App\Http\Controllers\Marketplace\ProductController::class, 'shipOrder'])->name('seller.orders.ship');
        Route::post('seller/orders/{order}/cancel', [App\Http\Controllers\Marketplace\ProductController::class, 'cancelOrder'])->name('seller.orders.cancel');

        Route::post('/product/{slug}/bid', [App\Http\Controllers\Marketplace\AuctionController::class, 'bid'])->name('auction.bid')->middleware('throttle:20,1');

        // Cart routes
        Route::get('/cart', [App\Http\Controllers\CartController::class, 'index'])->name('cart.index');
        Route::post('/cart/add-product/{product}', [App\Http\Controllers\CartController::class, 'addProduct'])->name('cart.add-product');

        // Wishlist routes
        Route::get('/wishlist', [App\Http\Controllers\Marketplace\WishlistController::class, 'index'])->name('wishlist.index');
        Route::post('/wishlist/toggle/{product}', [App\Http\Controllers\Marketplace\WishlistController::class, 'toggle'])->name('wishlist.toggle');

        // Checkout routes (Marketplace products: shipping + wallet/Midtrans)
        Route::post('/checkout/init', [App\Http\Controllers\Marketplace\CheckoutController::class, 'init'])->name('checkout.init');
        Route::get('/checkout/{order}', [App\Http\Controllers\Marketplace\CheckoutController::class, 'show'])->name('checkout.show');
        Route::post('/checkout/{order}', [App\Http\Controllers\Marketplace\CheckoutController::class, 'process'])->name('checkout.process');
        Route::get('/checkout/{order}/pay', [App\Http\Controllers\Marketplace\CheckoutController::class, 'getSnapToken'])->name('checkout.pay');

        // My Orders (Marketplace physical products)
        Route::get('/orders', [App\Http\Controllers\Marketplace\OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}', [App\Http\Controllers\Marketplace\OrderController::class, 'show'])->name('orders.show');
        Route::post('/orders/{order}/shipped', [App\Http\Controllers\Marketplace\OrderController::class, 'markShipped'])->name('orders.shipped');
        Route::post('/orders/{order}/delivered', [App\Http\Controllers\Marketplace\OrderController::class, 'markDelivered'])->name('orders.delivered');
        Route::post('/orders/{order}/completed', [App\Http\Controllers\Marketplace\OrderController::class, 'markCompleted'])->name('orders.completed');
        Route::post('/orders/{order}/dispute', [App\Http\Controllers\Marketplace\OrderController::class, 'submitDispute'])->name('orders.dispute');
        Route::post('/orders/{order}/accept-return', [App\Http\Controllers\Marketplace\OrderController::class, 'acceptReturn'])->name('orders.accept-return');
        Route::post('/orders/{order}/return-tracking', [App\Http\Controllers\Marketplace\OrderController::class, 'submitReturnTracking'])->name('orders.return-tracking');
        Route::post('/orders/{order}/confirm-return', [App\Http\Controllers\Marketplace\OrderController::class, 'confirmReturnReceived'])->name('orders.confirm-return');
        Route::delete('/orders/{order}', [App\Http\Controllers\Marketplace\OrderController::class, 'destroy'])->name('orders.destroy');
        Route::post('/cart/add/{program}', [App\Http\Controllers\CartController::class, 'add'])->name('cart.add');
        Route::match(['get', 'delete'], '/cart/{cart}', [App\Http\Controllers\CartController::class, 'remove'])->name('cart.remove');
        Route::get('/cart/{cart}/remove', [App\Http\Controllers\CartController::class, 'remove']);
        Route::put('/cart/{cart}', [App\Http\Controllers\CartController::class, 'update'])->name('cart.update');
        Route::delete('/cart', [App\Http\Controllers\CartController::class, 'clear'])->name('cart.clear');

        // Checkout routes (Program cart: wallet / Midtrans)
        Route::get('/checkout', [App\Http\Controllers\CheckoutController::class, 'index'])->name('checkout.index');
        Route::post('/checkout', [App\Http\Controllers\CheckoutController::class, 'store'])->name('checkout.store');
        Route::get('/checkout/program/{order}/pay', [App\Http\Controllers\CheckoutController::class, 'pay'])->name('checkout.program.pay');

        // Program Order routes (to avoid collision with Marketplace physical product orders)
        Route::get('/program-orders', [App\Http\Controllers\OrderController::class, 'index'])->name('program-orders.index');
        Route::get('/program-orders/{order}', [App\Http\Controllers\OrderController::class, 'show'])->name('program-orders.show');
        Route::get('/program-orders/{order}/invoice', [App\Http\Controllers\OrderController::class, 'invoice'])->name('program-orders.invoice');
        Route::delete('/program-orders/{order}', [App\Http\Controllers\OrderController::class, 'destroy'])->name('program-orders.destroy');
    });

    // Compatibility Alias for legacy orders.show & orders.index
    Route::middleware('auth')->get('/orders/{order}', function ($order) {
        return redirect()->route('marketplace.orders.show', $order);
    })->name('orders.show');
    Route::middleware('auth')->get('/orders', function () {
        return redirect()->route('marketplace.orders.index');
    })->name('orders.index');

    // Coach routes
    Route::middleware('role:coach')->prefix('coach')->name('coach.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\Coach\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'show'])->name('profile');

        // Master Workouts
        Route::resource('master-workouts', App\Http\Controllers\Coach\MasterWorkoutController::class);

        // Custom Workouts
        Route::resource('custom-workouts', App\Http\Controllers\Coach\CustomWorkoutController::class);

        // Coach Programs specific routes (placed before resource to prevent route shadowing)
        Route::post('/programs/generate-template', [App\Http\Controllers\Coach\ProgramController::class, 'generateTemplate'])->name('programs.generate-template');
        Route::post('/programs/import-json', [App\Http\Controllers\Coach\ProgramController::class, 'importJson'])->name('programs.import-json');
        Route::post('/programs/import-csv', [App\Http\Controllers\Coach\ProgramController::class, 'importCsv'])->name('programs.import-csv');
        Route::post('/programs/import-and-save', [App\Http\Controllers\Coach\ProgramController::class, 'importAndSaveJson'])->name('programs.import-and-save');
        Route::post('/programs/generate-vdot', [App\Http\Controllers\Coach\ProgramController::class, 'generateVDOT'])->name('programs.generate-vdot');
        Route::post('/programs/{program}/publish', [App\Http\Controllers\Coach\ProgramController::class, 'publish'])->name('programs.publish');
        Route::post('/programs/{program}/unpublish', [App\Http\Controllers\Coach\ProgramController::class, 'unpublish'])->name('programs.unpublish');
        Route::get('/programs/{program}/export-json', [App\Http\Controllers\Coach\ProgramController::class, 'exportJson'])->name('programs.export-json');
        Route::get('/programs/{program}/export-csv', [App\Http\Controllers\Coach\ProgramController::class, 'exportCsv'])->name('programs.export-csv');
        Route::get('/programs/{program}/export-excel', [App\Http\Controllers\Coach\ProgramController::class, 'exportExcel'])->name('programs.export-excel');
        Route::get('/programs/{program}/print-sheet', [App\Http\Controllers\Coach\ProgramController::class, 'printSheet'])->name('programs.print-sheet');
        Route::resource('programs', App\Http\Controllers\Coach\ProgramController::class);

        // Finance & Billing
        Route::get('/finance', [App\Http\Controllers\Coach\FinanceController::class, 'index'])->name('finance.index');
        Route::get('/invoices', [App\Http\Controllers\Coach\InvoiceController::class, 'index'])->name('invoices.index');
        Route::post('/invoices', [App\Http\Controllers\Coach\InvoiceController::class, 'store'])->name('invoices.store');
        Route::post('/invoices/{invoice}/mark-paid', [App\Http\Controllers\Coach\InvoiceController::class, 'markPaid'])->name('invoices.mark-paid');
        Route::post('/invoices/{invoice}/cancel', [App\Http\Controllers\Coach\InvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::post('/athletes/{enrollment}/record-session', [App\Http\Controllers\Coach\InvoiceController::class, 'recordSessionUsage'])->name('athletes.record-session');

        // Withdrawals
        Route::get('/withdrawals', [App\Http\Controllers\Coach\WithdrawalController::class, 'index'])->name('withdrawals.index');
        Route::post('/withdrawals/request', [App\Http\Controllers\Coach\WithdrawalController::class, 'request'])->name('withdrawals.request');

        // Athlete Monitoring
        Route::get('/athletes', [App\Http\Controllers\Coach\AthleteController::class, 'index'])->name('athletes.index');
        Route::get('/athletes/search-users', [App\Http\Controllers\Coach\AthleteController::class, 'searchUsers'])->name('athletes.search-users');
        Route::post('/athletes/enroll', [App\Http\Controllers\Coach\AthleteController::class, 'enrollRunner'])->name('athletes.enroll');
        Route::post('/athletes/import-enroll', [App\Http\Controllers\Coach\AthleteController::class, 'importEnroll'])->name('athletes.import-enroll');
        Route::get('/athletes/import-template', [App\Http\Controllers\Coach\AthleteController::class, 'downloadImportTemplate'])->name('athletes.import-template');
        Route::get('/athletes/{enrollment}', [App\Http\Controllers\Coach\AthleteController::class, 'show'])->name('athletes.show');
        Route::delete('/athletes/{enrollment}', [App\Http\Controllers\Coach\AthleteController::class, 'destroy'])->name('athletes.destroy');
        Route::post('/athletes/{enrollment}/toggle-status', [App\Http\Controllers\Coach\AthleteController::class, 'toggleStatus'])->name('athletes.toggle-status');
        Route::get('/athletes/{enrollment}/events', [App\Http\Controllers\Coach\AthleteController::class, 'calendarEvents'])->name('athletes.events');
        Route::get('/athletes/{enrollment}/strava/activities/{stravaActivityId}/details', [App\Http\Controllers\Coach\AthleteController::class, 'stravaActivityDetails'])->name('athletes.strava.activities.details');
        Route::get('/athletes/{enrollment}/strava/activities/{stravaActivityId}/streams', [App\Http\Controllers\Coach\AthleteController::class, 'stravaActivityStreams'])->name('athletes.strava.activities.streams');
        Route::post('/athletes/{enrollment}/feedback', [App\Http\Controllers\Coach\AthleteController::class, 'storeFeedback'])->name('athletes.feedback');
        Route::post('/athletes/{enrollment}/race', [App\Http\Controllers\Coach\AthleteController::class, 'storeRace'])->name('athletes.race.store');
        Route::post('/athletes/{enrollment}/workout', [App\Http\Controllers\Coach\AthleteController::class, 'storeWorkout'])->name('athletes.workout.store');
        Route::put('/athletes/{enrollment}/workout/{customWorkout}', [App\Http\Controllers\Coach\AthleteController::class, 'updateWorkout'])->name('athletes.workout.update');
        Route::delete('/athletes/{enrollment}/workout/{customWorkout}', [App\Http\Controllers\Coach\AthleteController::class, 'destroyWorkout'])->name('athletes.workout.destroy');
        Route::post('/athletes/{enrollment}/update-weekly-target', [App\Http\Controllers\Coach\AthleteController::class, 'updateWeeklyTarget'])->name('athletes.update-weekly-target');
        Route::post('/athletes/{enrollment}/update-vdot', [App\Http\Controllers\Coach\AthleteController::class, 'updateVdot'])->name('athletes.update-vdot');
        Route::post('/athletes/{enrollment}/update-paces', [App\Http\Controllers\Coach\AthleteController::class, 'updatePaces'])->name('athletes.update-paces');
        Route::post('/athletes/{enrollment}/nudge-strava', [App\Http\Controllers\Coach\AthleteController::class, 'nudgeStrava'])->name('athletes.nudge-strava');
        Route::post('/athletes/{enrollment}/sync-strava', [App\Http\Controllers\Coach\AthleteController::class, 'syncStrava'])->name('athletes.sync-strava');
        Route::post('/athletes/{enrollment}/generate-weekly-report', [App\Http\Controllers\Coach\AthleteController::class, 'generateWeeklyReport'])->name('athletes.generate-weekly-report');
        Route::post('/athletes/{enrollment}/store-weekly-report', [App\Http\Controllers\Coach\AthleteController::class, 'storeWeeklyReport'])->name('athletes.store-weekly-report');
        Route::post('/athletes/{enrollment}/reschedule', [App\Http\Controllers\Coach\AthleteController::class, 'reschedule'])->name('athletes.reschedule');
        Route::post('/athletes/{enrollment}/reset-program', [App\Http\Controllers\Coach\AthleteController::class, 'resetProgram'])->name('athletes.reset-program');
        Route::delete('/athletes/{enrollment}/sessions/{sessionDay}', [App\Http\Controllers\Coach\AthleteController::class, 'destroySession'])->name('athletes.sessions.destroy');
        Route::post('/athletes/{enrollment}/generate-ai-program', [App\Http\Controllers\Coach\AthleteController::class, 'generateAiProgram'])->name('athletes.generate-ai-program');
        Route::post('/athletes/{enrollment}/apply-ai-program', [App\Http\Controllers\Coach\AthleteController::class, 'applyAiProgram'])->name('athletes.apply-ai-program');
        Route::post('/athletes/{enrollment}/send-reminder', [App\Http\Controllers\Coach\AthleteController::class, 'sendReminder'])->name('athletes.send-reminder');
        Route::post('/athletes/{enrollment}/send-login-access', [App\Http\Controllers\Coach\AthleteController::class, 'sendLoginAccess'])->name('athletes.send-login-access');
        Route::get('/athletes/{enrollment}/strava/activities/{stravaActivityId}/ai-analysis', [App\Http\Controllers\Coach\AthleteController::class, 'stravaActivityAiAnalysis'])->name('athletes.strava.activities.ai-analysis');
    });

    // EO routes
    Route::middleware('role:eo')->prefix('eo')->name('eo.')->group(function () {
        Route::get('/dashboard', [App\Http\Controllers\EO\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/profile', [App\Http\Controllers\ProfileController::class, 'show'])->name('profile');

        // Membership routes
        Route::get('/membership/packages', [App\Http\Controllers\EO\MembershipController::class, 'index'])->name('packages.index');
        Route::post('/membership/select', [App\Http\Controllers\EO\MembershipController::class, 'selectPackage'])->name('membership.select');
        Route::get('/membership/payment/{transaction}', [App\Http\Controllers\EO\MembershipController::class, 'payment'])->name('membership.payment');

        // Coupon Management (Master)
        Route::get('coupons/search', [App\Http\Controllers\EO\MasterCouponController::class, 'search'])->name('coupons.search');
        Route::get('coupons/generate-code', [App\Http\Controllers\EO\MasterCouponController::class, 'generateCode'])->name('coupons.generate');
        Route::resource('coupons', App\Http\Controllers\EO\MasterCouponController::class)->names('coupons');

        // Event management
        Route::post('events/upload-media', [App\Http\Controllers\EO\EventController::class, 'uploadMedia'])->name('events.upload-media');
        Route::post('events/live-preview', [App\Http\Controllers\EO\EventController::class, 'livePreview'])->name('events.live-preview');
        Route::get('events/theme-demo/{template}', [App\Http\Controllers\EO\EventController::class, 'themeDemo'])->name('events.theme-demo');
        Route::post('events/preview-email', [App\Http\Controllers\EO\EventController::class, 'previewEmail'])->name('events.preview-email-create');
        Route::get('events/{event}/preview', [App\Http\Controllers\EO\EventController::class, 'preview'])->name('events.preview');
        Route::post('events/{event}/duplicate', [App\Http\Controllers\EO\EventController::class, 'duplicate'])->name('events.duplicate');
        Route::post('events/{event}/toggle-active', [App\Http\Controllers\EO\EventController::class, 'toggleActive'])->name('events.toggle-active');
        Route::post('events/{event}/subdomain', [App\Http\Controllers\EO\EventController::class, 'requestSubdomain'])->name('events.subdomain.request');
        Route::delete('events/{event}/subdomain', [App\Http\Controllers\EO\EventController::class, 'cancelSubdomain'])->name('events.subdomain.cancel');
        Route::post('events/{event}/preview-email', [App\Http\Controllers\EO\EventController::class, 'previewEmail'])->name('events.preview-email');
        Route::resource('events', App\Http\Controllers\EO\EventController::class);
        Route::post('events/{event}/send-test-email', [App\Http\Controllers\EO\EventController::class, 'sendTestEmail'])->name('events.send-test-email');
        Route::get('events/{event}/participants', [App\Http\Controllers\EO\EventController::class, 'participants'])->name('events.participants');
        Route::post('events/{event}/report-link/regenerate', [App\Http\Controllers\EO\EventController::class, 'regenerateReportLink'])->name('events.report-link.regenerate');
        Route::post('events/{event}/participants', [App\Http\Controllers\EO\EventController::class, 'storeParticipant'])->name('events.participants.store');
        Route::post('events/{event}/participants/import-csv', [App\Http\Controllers\EO\EventController::class, 'importParticipantsCsv'])->name('events.participants.import-csv');
        Route::get('events/{event}/participants/import-template', [App\Http\Controllers\EO\EventController::class, 'downloadParticipantsImportTemplate'])->name('events.participants.import-template');
        Route::put('events/{event}/participants/{participant}', [App\Http\Controllers\EO\EventController::class, 'updateParticipant'])->name('events.participants.update');
Route::post('events/{event}/participants/{participant}/duplicate', [App\Http\Controllers\EO\EventController::class, 'duplicateParticipant'])->name('events.participants.duplicate');
        Route::post('events/{event}/transactions/{transaction}/remind-pending', [App\Http\Controllers\EO\EventController::class, 'remindPending'])->name('events.transactions.remind-pending');
        Route::post('events/{event}/remind-pending-bulk', [App\Http\Controllers\EO\EventController::class, 'remindPendingBulk'])->name('events.remind-pending.bulk');
        Route::post('events/{event}/remind-whatsapp-custom', [App\Http\Controllers\EO\EventController::class, 'sendCustomWaReminderBulk'])->name('events.remind-whatsapp-custom');
        Route::post('events/{event}/participants/bulk-delete', [App\Http\Controllers\EO\EventController::class, 'bulkDelete'])->name('events.participants.bulk-delete');
        Route::delete('events/{event}/participants/clear', [App\Http\Controllers\EO\EventController::class, 'clearParticipants'])->name('events.participants.clear');
        Route::get('email-reports', [App\Http\Controllers\EO\EmailReportController::class, 'index'])->name('email-reports.index');
        Route::get('email-reports/data', [App\Http\Controllers\EO\EmailReportController::class, 'data'])->name('email-reports.data');
        Route::post('email-reports/send', [App\Http\Controllers\EO\EmailReportController::class, 'send'])->name('email-reports.send');
        Route::post('email-reports/{delivery}/resend', [App\Http\Controllers\EO\EmailReportController::class, 'resend'])->name('email-reports.resend');
        Route::get('email-monitoring', [App\Http\Controllers\EO\EmailMonitoringController::class, 'index'])->name('email-monitoring.index');
        Route::get('email-campaigns', [App\Http\Controllers\EO\EventEmailCampaignController::class, 'all'])->name('email-campaigns.index');
        Route::get('events/{event}/blast', [App\Http\Controllers\EO\EventController::class, 'blast'])->name('events.blast');
        Route::post('events/{event}/blast', [App\Http\Controllers\EO\EventController::class, 'sendBlast'])->name('events.blast.send');
        Route::delete('events/{event}/participants/{participant}', [App\Http\Controllers\EO\EventController::class, 'destroyParticipant'])->name('events.participants.destroy');
        Route::get('events/{event}/participants/export', [App\Http\Controllers\EO\EventController::class, 'exportParticipants'])->name('events.participants.export');
        Route::get('events/{event}/participants/export-xlsx', [App\Http\Controllers\EO\EventController::class, 'exportParticipantsXlsx'])->name('events.participants.export-xlsx');
Route::get('events/{event}/participants/static-export/download', [App\Http\Controllers\EO\EventController::class, 'downloadStaticHtml'])->name('events.participants.static-export.download');
Route::post('events/{event}/participants/static-export/publish', [App\Http\Controllers\EO\EventController::class, 'publishStaticHtml'])->name('events.participants.static-export.publish');
        Route::post('events/{event}/participants/print-bib', [App\Http\Controllers\EO\EventController::class, 'printBibPdf'])->name('events.participants.print-bib');
        Route::get('events/{event}/participants/bib-list', [App\Http\Controllers\EO\EventController::class, 'bibParticipantsList'])->name('events.participants.bib-list');
        Route::post('events/{event}/participants/bib-check-settings', [App\Http\Controllers\EO\EventController::class, 'saveBibCheckSettings'])->name('events.participants.bib-check-settings');
        Route::get('events/{event}/participants/doorprize-list', [App\Http\Controllers\EO\EventController::class, 'doorprizeList'])->name('events.participants.doorprize-list');
        Route::post('events/{event}/participants/{participant}/status', [App\Http\Controllers\EO\EventController::class, 'updateParticipantStatus'])->name('events.participants.status');
Route::post('events/{event}/participants/{participant}/podium', [App\Http\Controllers\EO\EventController::class, 'updateParticipantPodium'])->name('events.participants.podium');
Route::post('events/{event}/podium-visibility', [App\Http\Controllers\EO\EventController::class, 'togglePodiumVisibility'])->name('events.podium.visibility');
        Route::post('events/{event}/participants/{participant}/approve', [App\Http\Controllers\EO\EventController::class, 'approveParticipant'])->name('events.participants.approve');
        Route::post('events/{event}/participants/{participant}/reject', [App\Http\Controllers\EO\EventController::class, 'rejectParticipant'])->name('events.participants.reject');
        Route::post('events/{event}/participants/bulk-approve', [App\Http\Controllers\EO\EventController::class, 'bulkApproveParticipants'])->name('events.participants.bulk-approve');
        Route::post('events/{event}/participants/bulk-reject', [App\Http\Controllers\EO\EventController::class, 'bulkRejectParticipants'])->name('events.participants.bulk-reject');
        Route::post('events/{event}/participants/{participant}/create-user', [App\Http\Controllers\EO\EventController::class, 'createUserFromParticipant'])->name('events.participants.create-user');
        Route::post('events/{event}/participants/resend-email', [App\Http\Controllers\EO\EventController::class, 'resendEmail'])->name('events.participants.resend-email');
        Route::post('events/{event}/participants/resend-email-bulk', [App\Http\Controllers\EO\EventController::class, 'resendEmailBulk'])->name('events.participants.resend-email-bulk');
        Route::get('events/{event}/racepack-reminders/status', [App\Http\Controllers\EO\RacepackReminderController::class, 'status'])->name('events.racepack-reminders.status');
        Route::post('events/{event}/racepack-reminders/preview', [App\Http\Controllers\EO\RacepackReminderController::class, 'preview'])->name('events.racepack-reminders.preview');
        Route::post('events/{event}/racepack-reminders/upload-image', [App\Http\Controllers\EO\RacepackReminderController::class, 'uploadImage'])->name('events.racepack-reminders.upload-image');
        Route::post('events/{event}/racepack-reminders/test', [App\Http\Controllers\EO\RacepackReminderController::class, 'sendTest'])->name('events.racepack-reminders.test');
        Route::post('events/{event}/racepack-reminders/send', [App\Http\Controllers\EO\RacepackReminderController::class, 'send'])->name('events.racepack-reminders.send');
        Route::get('events/{event}/racepack-reminders/{campaign}/deliveries', [App\Http\Controllers\EO\RacepackReminderController::class, 'deliveries'])->name('events.racepack-reminders.deliveries');
        Route::post('events/{event}/racepack-reminders/{campaign}/toggle', [App\Http\Controllers\EO\RacepackReminderController::class, 'toggle'])->name('events.racepack-reminders.toggle');
        Route::post('events/{event}/participants/bulk-status', [App\Http\Controllers\EO\EventController::class, 'bulkUpdateStatus'])->name('events.participants.bulk-status');
        Route::post('events/{event}/transactions/{transaction_id}/payment-status', [App\Http\Controllers\EO\EventController::class, 'updatePaymentStatus'])->name('events.transactions.payment-status');
        Route::post('events/{event}/transactions/{transaction}/midtrans-payment', [App\Http\Controllers\EO\EventController::class, 'generateOfflineMidtransPayment'])->name('events.transactions.midtrans-payment');
        Route::get('events/{event}/transactions/{transaction}/midtrans-status', [App\Http\Controllers\EO\EventController::class, 'checkOfflineMidtransStatus'])->name('events.transactions.midtrans-status');
        Route::post('events/{event}/packages', [App\Http\Controllers\EO\EventPackageController::class, 'store'])->name('events.packages.store');
        Route::put('events/packages/{package}', [App\Http\Controllers\EO\EventPackageController::class, 'update'])->name('events.packages.update');
        Route::delete('events/packages/{package}', [App\Http\Controllers\EO\EventPackageController::class, 'destroy'])->name('events.packages.destroy');
        Route::post('events/{event}/coupons', [App\Http\Controllers\EO\CouponController::class, 'store'])->name('events.coupons.store');
        Route::delete('events/coupons/{coupon}', [App\Http\Controllers\EO\CouponController::class, 'destroy'])->name('events.coupons.destroy');

        Route::get('community-participants', [App\Http\Controllers\EO\CommunityParticipantController::class, 'index'])->name('community.index');
        Route::get('events/{event}/community-participants', [App\Http\Controllers\EO\CommunityParticipantController::class, 'show'])->name('events.community.index');
        Route::post('events/{event}/community-participants/{registration}/import', [App\Http\Controllers\EO\CommunityParticipantController::class, 'import'])->name('events.community.import');

        Route::get('events/{event}/campaigns', [\App\Http\Controllers\EO\EventEmailCampaignController::class, 'index'])->name('events.campaigns.index');
        Route::get('events/{event}/campaigns/create', [\App\Http\Controllers\EO\EventEmailCampaignController::class, 'create'])->name('events.campaigns.create');
        Route::post('events/{event}/campaigns', [\App\Http\Controllers\EO\EventEmailCampaignController::class, 'store'])->name('events.campaigns.store');
        Route::post('events/{event}/campaigns/preview', [\App\Http\Controllers\EO\EventEmailCampaignController::class, 'preview'])->name('events.campaigns.preview');
        Route::get('events/{event}/campaigns/{campaign}', [\App\Http\Controllers\EO\EventEmailCampaignController::class, 'show'])->name('events.campaigns.show');

        // Email Blasts (Custom HTML to Single/CSV)
        Route::get('blasts', [\App\Http\Controllers\EO\EoEmailBlastController::class, 'index'])->name('blasts.index');
        Route::get('blasts/create', [\App\Http\Controllers\EO\EoEmailBlastController::class, 'create'])->name('blasts.create');
        Route::post('blasts', [\App\Http\Controllers\EO\EoEmailBlastController::class, 'store'])->name('blasts.store');
        Route::post('blasts/preview', [\App\Http\Controllers\EO\EoEmailBlastController::class, 'preview'])->name('blasts.preview');
        Route::post('blasts/parse-csv', [\App\Http\Controllers\EO\EoEmailBlastController::class, 'parseCsvHeader'])->name('blasts.parse_csv');
        Route::get('blasts/{blast}', [\App\Http\Controllers\EO\EoEmailBlastController::class, 'show'])->name('blasts.show');

        // Race results management
        Route::get('events/{event}/results', [App\Http\Controllers\EO\RaceResultController::class, 'index'])->name('events.results');
        Route::post('events/{event}/results', [App\Http\Controllers\EO\RaceResultController::class, 'store'])->name('events.results.store');
        Route::get('events/{event}/results/{raceResult}', [App\Http\Controllers\EO\RaceResultController::class, 'show'])->name('events.results.show');
        Route::put('events/{event}/results/{raceResult}', [App\Http\Controllers\EO\RaceResultController::class, 'update'])->name('events.results.update');
        Route::delete('events/{event}/results/{raceResult}', [App\Http\Controllers\EO\RaceResultController::class, 'destroy'])->name('events.results.destroy');
        Route::post('events/{event}/results/upload-csv', [App\Http\Controllers\EO\RaceResultController::class, 'uploadCsv'])->name('events.results.upload-csv');
    });

    // Wallet routes (accessible by all authenticated users)
    Route::get('/wallet', [App\Http\Controllers\WalletController::class, 'index'])->name('wallet.index');
    Route::post('/wallet/topup', [App\Http\Controllers\WalletController::class, 'topup'])->name('wallet.topup');
    Route::post('/wallet/withdraw', [App\Http\Controllers\WalletController::class, 'withdraw'])->name('wallet.withdraw');
});

// Public Seller Store (placed outside auth group & after /marketplace/seller/products/* to prevent route collision)
Route::get('/marketplace/seller/{username}', [App\Http\Controllers\Marketplace\MarketplaceController::class, 'sellerStore'])
    ->where('username', '^(?!products$)[a-zA-Z0-9_\-\.]+$')
    ->name('marketplace.seller.store');

Route::get('/dashboard', function () {
    if (! Illuminate\Support\Facades\Auth::check()) {
        return redirect()->route('home');
    }
    $user = Illuminate\Support\Facades\Auth::user();

    if (session()->has('pending_program_data')) {
        $savedEnrollment = app(\App\Http\Controllers\SelfGeneratedProgramController::class)->processAutoSaveDirect($user);
        if ($savedEnrollment) {
            return redirect()->route('runner.calendar')->with('success', 'Program latihan Anda telah berhasil disimpan ke kalender!');
        }
    }

    return match ($user->role) {
        'admin' => redirect()->route('admin.dashboard'),
        'coach' => redirect()->route('coach.dashboard'),
        'runner' => redirect()->route('runner.dashboard'),
        'eo' => redirect()->route('eo.dashboard'),
        default => redirect()->route('home'),
    };
})->middleware('auth')->name('dashboard');

// Midtrans webhook (no auth required)
Route::post('/wallet/topup/callback', [App\Http\Controllers\WalletController::class, 'topupCallback'])->name('wallet.topup.callback');
Route::post('/events/transactions/webhook', [App\Http\Controllers\EventTransactionWebhookController::class, 'handle'])->name('events.transactions.webhook');
Route::post('/membership/webhook', [App\Http\Controllers\MembershipWebhookController::class, 'handle'])->name('membership.webhook');
Route::post('/marketplace/webhook', [App\Http\Controllers\Marketplace\WebhookController::class, 'handle'])->name('marketplace.webhook');
Route::post('/webhook/whatsapp', [App\Http\Controllers\WhatsAppWebhookController::class, 'handle'])->name('webhook.whatsapp');
Route::post('/midtrans/webhook', function (\Illuminate\Http\Request $request) {
    $orderId = (string) $request->input('order_id', '');

    if ($orderId === '') {
        return response()->json(['message' => 'Missing order_id'], 400);
    }

    if (str_starts_with($orderId, 'EVENT-')) {
        return app(\App\Http\Controllers\EventTransactionWebhookController::class)->handle($request);
    }

    if (str_starts_with($orderId, 'TOPUP-')) {
        return app(\App\Http\Controllers\WalletController::class)->topupCallback($request);
    }

    if (str_starts_with($orderId, 'MEMBERSHIP-')) {
        return app(\App\Http\Controllers\MembershipWebhookController::class)->handle($request);
    }

    if (str_starts_with($orderId, 'WA-SUB-')) {
        return app(\App\Http\Controllers\Runner\WaSubscriptionController::class)->webhook($request);
    }

    if (str_starts_with($orderId, 'GEN-DONATE-')) {
        return app(\App\Http\Controllers\SelfGeneratedProgramController::class)->webhook($request);
    }

    return app(\App\Http\Controllers\Marketplace\WebhookController::class)->handle($request);
})->name('midtrans.webhook');
Route::post('/webhook/moota', [App\Http\Controllers\Api\MootaWebhookController::class, 'handle'])->name('webhook.moota');

Route::get('/run-queue-worker', function () {
    // Security: Only allow admin or secure usage (optional, for now open for debug)

    $exitCode = Illuminate\Support\Facades\Artisan::call('queue:work', [
        '--queue' => 'emails-tickets,default,emails-reports,emails-blast',
        '--stop-when-empty' => true,
    ]);

    return 'Worker executed. Output: '.Illuminate\Support\Facades\Artisan::output();
});

// Photo Tagging Public Routes
Route::get('/photo-tagging', [\App\Http\Controllers\PhotoTaggingController::class, 'index'])->name('photo-tagging.index');
Route::get('/photo-tagging/{event_slug}', [\App\Http\Controllers\PhotoTaggingController::class, 'show'])->name('photo-tagging.show');

// Public Strength Exercises API
Route::get('/api/strength-exercises', function () {
    if (!\Illuminate\Support\Facades\Schema::hasTable('strength_exercises')) {
        return response()->json([
            'success' => true,
            'source' => 'default',
            'data' => \App\Models\StrengthExercise::getDefaultLibrary()
        ]);
    }

    $exercises = \App\Models\StrengthExercise::where('is_active', true)
        ->orderBy('category')
        ->orderBy('sort_order')
        ->orderBy('name')
        ->get(['id', 'name', 'category', 'equipment', 'default_sets', 'default_reps', 'media_type', 'media_url', 'instructions', 'target_muscles']);

    if ($exercises->isEmpty()) {
        return response()->json([
            'success' => true,
            'source' => 'default',
            'data' => \App\Models\StrengthExercise::getDefaultLibrary()
        ]);
    }

    $grouped = [
        'full_body' => [],
        'legs_lower_body' => [],
        'core' => [],
        'upper_body' => [],
    ];

    foreach ($exercises as $ex) {
        $cat = $ex->category;
        if (!isset($grouped[$cat])) {
            $grouped[$cat] = [];
        }
        $grouped[$cat][] = [
            'id' => $ex->id,
            'name' => $ex->name,
            'sets' => $ex->default_sets,
            'reps' => $ex->default_reps,
            'equipment' => $ex->equipment,
            'media_type' => $ex->media_type,
            'media_url' => $ex->media_url,
            'instructions' => $ex->instructions,
            'target_muscles' => $ex->target_muscles,
        ];
    }

    return response()->json([
        'success' => true,
        'source' => 'database',
        'data' => $grouped,
        'all' => $exercises
    ]);
})->name('api.strength-exercises');

require __DIR__.'/kalender-pelari.php';

// Dynamic pages with template support (must be at the end)
// RunLink Runner/Coach Editor, Links, Digital Products & Purchases
Route::middleware('auth')->prefix('runlink')->name('runlink.')->group(function () {
    Route::get('/', [App\Http\Controllers\Runner\RunLinkController::class, 'edit'])->name('edit');
    Route::post('/page', [App\Http\Controllers\Runner\RunLinkController::class, 'updatePage'])->name('page.update');
    Route::post('/subdomain', [App\Http\Controllers\Runner\RunLinkController::class, 'requestSubdomain'])->name('subdomain.request');
    Route::delete('/subdomain', [App\Http\Controllers\Runner\RunLinkController::class, 'cancelSubdomain'])->name('subdomain.cancel');
    Route::post('/links', [App\Http\Controllers\Runner\RunLinkController::class, 'storeLink'])->name('links.store');
    Route::put('/links/{link}', [App\Http\Controllers\Runner\RunLinkController::class, 'updateLink'])->name('links.update');
    Route::delete('/links/{link}', [App\Http\Controllers\Runner\RunLinkController::class, 'destroyLink'])->name('links.destroy');
    Route::post('/products', [App\Http\Controllers\Runner\RunLinkController::class, 'storeProduct'])->name('products.store');
    Route::put('/products/{product}', [App\Http\Controllers\Runner\RunLinkController::class, 'updateProduct'])->name('products.update');
    Route::delete('/products/{product}', [App\Http\Controllers\Runner\RunLinkController::class, 'destroyProduct'])->name('products.destroy');
    Route::post('/services', [App\Http\Controllers\Runner\RunLinkController::class, 'storeService'])->name('services.store');
    Route::put('/services/{service}', [App\Http\Controllers\Runner\RunLinkController::class, 'updateService'])->name('services.update');
    Route::delete('/services/{service}', [App\Http\Controllers\Runner\RunLinkController::class, 'destroyService'])->name('services.destroy');
    Route::post('/services/{service}/packages', [App\Http\Controllers\Runner\RunLinkController::class, 'storeServicePackage'])->name('services.packages.store');
    Route::delete('/service-packages/{package}', [App\Http\Controllers\Runner\RunLinkController::class, 'destroyServicePackage'])->name('services.packages.destroy');
    Route::post('/service-orders/{order}/approve', [App\Http\Controllers\Runner\RunLinkController::class, 'approveServiceOrder'])->name('service-orders.approve');
    Route::post('/service-orders/{order}/decline', [App\Http\Controllers\Runner\RunLinkController::class, 'declineServiceOrder'])->name('service-orders.decline');
    Route::post('/service-orders/{order}/progress', [App\Http\Controllers\Runner\RunLinkController::class, 'updateServiceOrderProgress'])->name('service-orders.progress');
    Route::post('/service-orders/{order}/complete', [App\Http\Controllers\Runner\RunLinkController::class, 'completeServiceOrder'])->name('service-orders.complete');
    Route::post('/service-orders/{order}/dispute', [App\Http\Controllers\Runner\RunLinkController::class, 'disputeServiceOrder'])->name('service-orders.dispute');
    Route::get('/service-orders/{order}/pay', [App\Http\Controllers\RunLinkPublicController::class, 'payServiceOrder'])->name('service-orders.pay');
    Route::get('/purchases', [App\Http\Controllers\Runner\RunLinkController::class, 'purchases'])->name('purchases');
    Route::get('/orders/{order}/pay', [App\Http\Controllers\RunLinkPublicController::class, 'payOrder'])->name('orders.pay');
    Route::post('/orders/{order}/dispute', [App\Http\Controllers\Runner\RunLinkController::class, 'disputeOrder'])->name('orders.dispute');
    Route::get('/downloads/{order}', [App\Http\Controllers\RunLinkPublicController::class, 'download'])->name('orders.download');
});

// RunLink Midtrans Webhook (no auth)
Route::post('/runlink/webhook', [App\Http\Controllers\RunLinkPublicController::class, 'webhook'])->name('runlink.webhook');

// RunLink Approved Custom Subdomains ({subdomain}.ruanglari.com / .id)
foreach (['ruanglari.com', 'ruanglari.id'] as $rlBaseDomain) {
    Route::domain('{subdomain}.'.$rlBaseDomain)
        ->where(['subdomain' => '^(?!(www|app|chris|mail|mailserver|ftp|rsend|send|cpanel|webmail|whm|autodiscover|autoconfig|ns1|ns2|cdn|assets|static|staging|dev|api|admin)$)[a-z0-9][a-z0-9-]*[a-z0-9]$'])
        ->group(function () {
            Route::get('/', [App\Http\Controllers\RunLinkPublicController::class, 'showSubdomain']);
            Route::get('/register', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventRegister']);
            Route::get('/event/{slug}/register', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'register.show');
            Route::post('/event/{slug}/register', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'register.store')->middleware('throttle:20,1');
            Route::post('/event/{slug}/register/coupon', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'register.coupon')->middleware('throttle:20,1');
            Route::post('/event/{slug}/register/quota', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'register.quota')->middleware('throttle:60,1');
            Route::post('/event/{slug}/register/check-unique', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'register.check-unique')->middleware('throttle:30,1');
            Route::get('/event/{slug}/payment/{transaction}', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'payment.show');
            Route::post('/event/{slug}/payment/{transaction}/upload-proof', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'payment.proof')->middleware('throttle:30,1');
            Route::get('/event/{slug}/lanjutkan-pembayaran', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'payment.continue');
            Route::get('/event/{slug}/participants-list', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'participants');
            Route::get('/event/{slug}/bib-check', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'bib.show');
            Route::get('/event/{slug}/bib/{bib}', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'bib.show')->where('bib', '[^/]+');
            Route::get('/api/events/{slug}/bib-check', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'bib.lookup')->middleware('throttle:120,1');
            Route::get('/api/events/{slug}/waiting-room/status', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'waiting-room')->middleware('throttle:180,1');
            Route::post('/event/{slug}/support', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainEventAction'])->defaults('action', 'support');
            Route::post('/komunitas/{slug}/join', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainCommunityJoin'])->middleware('auth');
            Route::get('/go/{link}', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainGo']);
            Route::get('/d/{slug}', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainProduct']);
            Route::post('/d/{slug}/buy', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainPurchase'])->middleware(['auth', 'throttle:20,60']);
            Route::get('/s/{slug}', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainService']);
            Route::post('/s/{slug}/order', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainOrderService'])->middleware(['auth', 'throttle:20,60']);
            Route::post('/report', [App\Http\Controllers\RunLinkPublicController::class, 'subdomainReport'])->middleware('throttle:5,10');
        });
}

// RunLink Public Pages (/@username) — placed before catch-all CMS /{slug}
Route::get('/@{username}', [App\Http\Controllers\RunLinkPublicController::class, 'show'])
    ->where('username', '[A-Za-z0-9._-]+')
    ->name('runlink.show');
Route::get('/@{username}/go/{link}', [App\Http\Controllers\RunLinkPublicController::class, 'go'])
    ->where('username', '[A-Za-z0-9._-]+')
    ->name('runlink.go');
Route::get('/@{username}/d/{slug}', [App\Http\Controllers\RunLinkPublicController::class, 'product'])
    ->where('username', '[A-Za-z0-9._-]+')
    ->name('runlink.product');
Route::post('/@{username}/d/{slug}/buy', [App\Http\Controllers\RunLinkPublicController::class, 'purchase'])
    ->where('username', '[A-Za-z0-9._-]+')
    ->middleware(['auth', 'throttle:20,60'])
    ->name('runlink.product.buy');
Route::get('/@{username}/s/{slug}', [App\Http\Controllers\RunLinkPublicController::class, 'service'])
    ->where('username', '[A-Za-z0-9._-]+')
    ->name('runlink.service');
Route::post('/@{username}/s/{slug}/order', [App\Http\Controllers\RunLinkPublicController::class, 'orderService'])
    ->where('username', '[A-Za-z0-9._-]+')
    ->middleware(['auth', 'throttle:20,60'])
    ->name('runlink.service.order');
Route::post('/@{username}/report', [App\Http\Controllers\RunLinkPublicController::class, 'report'])
    ->where('username', '[A-Za-z0-9._-]+')
    ->middleware('throttle:5,10')
    ->name('runlink.report');

Route::get('/{slug}', [App\Http\Controllers\PageController::class, 'show'])->name('page.show');
