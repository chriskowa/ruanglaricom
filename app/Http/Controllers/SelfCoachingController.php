<?php

namespace App\Http\Controllers;

use App\Models\AppSettings;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

class SelfCoachingController extends Controller
{
    public function index(Request $request): Response
    {
        $lang = $request->query('lang');
        if (in_array($lang, ['id', 'en'], true)) {
            $request->session()->put('self_coaching_lang', $lang);
        } else {
            $lang = $request->session()->get('self_coaching_lang', 'id');
        }
        $enPath = resource_path('self-coaching/reader.en.html');
        $activeLang = ($lang === 'en' && is_file($enPath)) ? 'en' : 'id';
        $readerPath = $activeLang === 'en' ? $enPath : resource_path('self-coaching/reader.html');

        $record = DB::table('self_coaching_workspaces')
            ->where('user_id', $request->user()->getKey())->first();

        return response()->view('self-coaching.index', [
            'theme' => AppSettings::resolvePageTheme(true, true),
            'dashboard' => $request->user()->isCoach() ? 'coach.dashboard' : 'runner.dashboard',
            'reader' => file_get_contents($readerPath),
            'snapshot' => $record ? Crypt::decryptString($record->payload) : '{}',
            'revision' => $record->revision ?? 0,
            'lang' => $activeLang,
            'hasEnglish' => is_file($enPath),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function update(Request $request): JsonResponse
    {
        $input = $request->validate([
            'revision' => ['required', 'integer', 'min:0'],
            'snapshot' => ['required', 'string', 'max:10485760', 'json'],
            'user_id' => ['prohibited'],
        ]);

        // Preserve the distinction between empty objects and arrays on JSON round trips.
        $snapshot = json_decode($input['snapshot']);
        $state = $snapshot->state ?? null;
        $draft = $snapshot->draft ?? null;
        $reading = $snapshot->reading ?? null;
        $readingValid = ! property_exists($snapshot, 'reading') || $reading === null || (
            is_object($reading)
            && (! property_exists($reading, 'last') || is_string($reading->last))
            && (! property_exists($reading, 'read') || is_array($reading->read))
            && (! property_exists($reading, 'bookmarks') || is_array($reading->bookmarks))
            && (! property_exists($reading, 'notes') || is_object($reading->notes))
            && (! property_exists($reading, 'prefs') || is_object($reading->prefs))
        );
        abort_unless(is_object($snapshot)
            && property_exists($snapshot, 'state') && property_exists($snapshot, 'draft')
            && $readingValid
            && ($draft === null || (is_object($draft->values ?? null)
                && is_array($draft->slot ?? null) && is_array($draft->issue ?? null)
                && is_array($draft->open ?? null)))
            && ($state === null || (($state->edition ?? null) === 10
                && is_object($state->profile ?? null) && is_object($state->plans ?? null)
                && is_object($state->checks ?? null) && is_object($state->reviews ?? null)
                && is_array($state->sessions ?? null) && is_object($state->races ?? null))),
            422, 'Format data latihan tidak sesuai.');

        $owner = $request->user()->getKey();
        $version = (int) $input['revision'];
        $values = [
            'revision' => $version + 1,
            'payload' => Crypt::encryptString($input['snapshot']),
            'updated_at' => now(),
        ];
        $table = DB::table('self_coaching_workspaces');
        $written = $version === 0
            ? $table->insertOrIgnore($values + ['user_id' => $owner, 'created_at' => now()])
            : $table->where('user_id', $owner)->where('revision', $version)->update($values);

        abort_unless($written === 1, 409, 'Data sudah berubah. Muat ulang sebelum mengedit.');

        return response()->json(['revision' => $version + 1]);
    }
}

