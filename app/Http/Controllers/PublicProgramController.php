<?php

namespace App\Http\Controllers;

use App\Models\Program;
use App\Models\User;
use Illuminate\Http\Request;

class PublicProgramController extends Controller
{
    /**
     * Show marketplace/landing page for programs
     */
    public function index(Request $request)
    {
        $nonAiCoachProgramScope = function ($q) {
            $q->where('is_published', true)
                ->where('is_active', true)
                ->where(function ($sq) {
                    $sq->whereNull('is_self_generated')->orWhere('is_self_generated', false);
                })
                ->where(function ($sq) {
                    $sq->whereNull('is_vdot_generated')->orWhere('is_vdot_generated', false);
                });
        };

        $baseQuery = function () use ($nonAiCoachProgramScope) {
            $q = Program::query();
            $nonAiCoachProgramScope($q);

            return $q->whereHas('coach', function ($cq) {
                $cq->where('role', 'coach');
            });
        };

        $query = $baseQuery()->with(['coach.city', 'city']);

        // Filter by category / CRO program group
        if ($request->filled('category') && $request->category !== 'all') {
            $cat = strtolower(trim($request->category));
            if ($cat === '21k' || $cat === 'hm') {
                $query->whereIn('distance_target', ['21k', 'hm']);
            } elseif ($cat === '42k' || $cat === 'fm') {
                $query->whereIn('distance_target', ['42k', 'fm']);
            } elseif ($cat === 'pemula') {
                $query->where(function ($q) {
                    $q->where('difficulty', 'beginner')
                        ->orWhere('title', 'like', '%pemula%')
                        ->orWhere('title', 'like', '%beginner%');
                });
            } elseif (in_array($cat, ['weight_loss', 'weight-loss'], true)) {
                $query->where(function ($q) {
                    $q->where('title', 'like', '%weight%')
                        ->orWhere('title', 'like', '%lemak%')
                        ->orWhere('title', 'like', '%kalori%')
                        ->orWhere('title', 'like', '%fat%')
                        ->orWhere('title', 'like', '%bugar%')
                        ->orWhere('description', 'like', '%lemak%')
                        ->orWhere('description', 'like', '%kalori%')
                        ->orWhere('description', 'like', '%berat badan%')
                        ->orWhere(function ($sq) {
                            $sq->where('difficulty', 'beginner')
                                ->where('distance_target', '5k');
                        });
                });
            } elseif (in_array($cat, ['race_prep', 'race-prep', 'race_preparation'], true)) {
                $query->where(function ($q) {
                    $q->whereIn('distance_target', ['10k', '21k', 'hm', '42k', 'fm'])
                        ->orWhereIn('difficulty', ['intermediate', 'advanced'])
                        ->orWhere('title', 'like', '%sub%')
                        ->orWhere('title', 'like', '%race%')
                        ->orWhere('title', 'like', '%marathon%')
                        ->orWhere('title', 'like', '%threshold%');
                });
            } else {
                $query->where('distance_target', $cat);
            }
        }

        // Filter by difficulty
        if ($request->filled('difficulty') && $request->difficulty !== 'all') {
            $query->where('difficulty', $request->difficulty);
        }

        // Filter by price type (free or paid)
        if ($request->filled('price_type') && $request->price_type !== 'all') {
            if ($request->price_type === 'free') {
                $query->where(function ($q) {
                    $q->whereNull('price')->orWhere('price', 0);
                });
            } elseif ($request->price_type === 'paid') {
                $query->where('price', '>', 0);
            }
        }

        // Filter by price range
        if ($request->has('price_min') && $request->price_min) {
            $query->where('price', '>=', $request->price_min);
        }
        if ($request->has('price_max') && $request->price_max) {
            $query->where('price', '<=', $request->price_max);
        }

        // Filter by rating
        if ($request->has('rating') && $request->rating) {
            $query->where('average_rating', '>=', $request->rating);
        }

        // Filter by challenge programs
        if ($request->boolean('challenge')) {
            $query->where('is_challenge', true);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%")
                    ->orWhereHas('coach', function ($q) use ($search) {
                        $q->where('name', 'like', "%{$search}%");
                    });
            });
        }

        // Sort (default popular/featured first for higher conversion when sort not explicitly chosen)
        $sort = $request->get('sort', 'popular');
        switch ($sort) {
            case 'price_asc':
                $query->orderBy('price', 'asc');
                break;
            case 'price_desc':
                $query->orderBy('price', 'desc');
                break;
            case 'rating':
                $query->orderBy('average_rating', 'desc');
                break;
            case 'newest':
                $query->orderBy('created_at', 'desc');
                break;
            case 'popular':
            default:
                $query->orderByDesc('is_featured')
                    ->orderByDesc('enrolled_count')
                    ->orderByDesc('average_rating')
                    ->orderByDesc('created_at');
                break;
        }

        $programs = $query->paginate(12);

        // Load coaches for "Meet the Coach" section (eager-load published programs & city to prevent N+1)
        $coaches = User::where('role', 'coach')
            ->where('is_active', true)
            ->whereNotIn('email', ['ai-coach@ruanglari.com', 'testcoach@ruanglari.com'])
            ->where('username', '!=', 'coach-ai')
            ->where('username', '!=', 'test-coach')
            ->where('name', 'not like', '%Coach AI%')
            ->where('name', 'not like', '%AI Coach%')
            ->where('name', 'not like', '%Test Coach%')
            ->whereHas('programs', $nonAiCoachProgramScope)
            ->with([
                'city',
                'programs' => $nonAiCoachProgramScope,
            ])
            ->withCount(['programs as published_programs_count' => $nonAiCoachProgramScope])
            ->orderByDesc('published_programs_count')
            ->limit(6)
            ->get();

        // Single query for all published coach programs to power stats, group counts, and instant Quick Assessment recommendations
        $allCoachPrograms = $baseQuery()
            ->with(['coach', 'city'])
            ->orderByDesc('is_featured')
            ->orderByDesc('enrolled_count')
            ->orderByDesc('average_rating')
            ->get();

        $totalPrograms = $allCoachPrograms->count();
        $totalCoaches = $allCoachPrograms->pluck('coach_id')->filter()->unique()->count();
        $ratedPrograms = $allCoachPrograms->filter(fn ($p) => (float) $p->average_rating > 0);
        $averageRating = $ratedPrograms->isNotEmpty()
            ? round((float) $ratedPrograms->avg('average_rating'), 1)
            : 4.9;

        $featuredProgram = $allCoachPrograms->first();

        $categoryCounts = [];
        $groupCounts = [
            'all' => $totalPrograms,
            'pemula' => 0,
            '5k' => 0,
            '10k' => 0,
            '21k' => 0,
            '42k' => 0,
            'weight_loss' => 0,
            'race_prep' => 0,
        ];

        $assessmentPrograms = $allCoachPrograms->map(function (Program $program) use (&$categoryCounts, &$groupCounts) {
            $dist = strtolower((string) ($program->distance_target ?? '5k'));
            $diff = strtolower((string) ($program->difficulty ?? 'beginner'));
            $titleLower = strtolower((string) $program->title);
            $descLower = strtolower(strip_tags((string) ($program->description ?? '')));

            $categoryCounts[$dist] = ($categoryCounts[$dist] ?? 0) + 1;

            $groups = [];
            if ($dist === '5k') {
                $groupCounts['5k']++;
                $groups[] = '5k';
            } elseif ($dist === '10k') {
                $groupCounts['10k']++;
                $groups[] = '10k';
            } elseif (in_array($dist, ['21k', 'hm'], true)) {
                $groupCounts['21k']++;
                $groups[] = '21k';
            } elseif (in_array($dist, ['42k', 'fm'], true)) {
                $groupCounts['42k']++;
                $groups[] = '42k';
            }

            $isPemula = $diff === 'beginner'
                || str_contains($titleLower, 'pemula')
                || str_contains($titleLower, 'beginner');
            if ($isPemula) {
                $groupCounts['pemula']++;
                $groups[] = 'pemula';
            }

            $isWeightLoss = str_contains($titleLower, 'weight')
                || str_contains($titleLower, 'lemak')
                || str_contains($titleLower, 'kalori')
                || str_contains($titleLower, 'fat')
                || str_contains($titleLower, 'bugar')
                || str_contains($descLower, 'lemak')
                || str_contains($descLower, 'kalori')
                || str_contains($descLower, 'berat badan')
                || ($diff === 'beginner' && $dist === '5k');
            if ($isWeightLoss) {
                $groupCounts['weight_loss']++;
                $groups[] = 'weight_loss';
            }

            $isRacePrep = in_array($dist, ['10k', '21k', 'hm', '42k', 'fm'], true)
                || in_array($diff, ['intermediate', 'advanced'], true)
                || str_contains($titleLower, 'sub')
                || str_contains($titleLower, 'race')
                || str_contains($titleLower, 'marathon')
                || str_contains($titleLower, 'threshold');
            if ($isRacePrep) {
                $groupCounts['race_prep']++;
                $groups[] = 'race_prep';
            }

            $weeklySessions = $diff === 'beginner' ? 3 : ($diff === 'advanced' ? 5 : 4);
            if (! empty($program->program_json['sessions']) && is_array($program->program_json['sessions'])) {
                $activeSess = array_filter($program->program_json['sessions'], function ($s) {
                    return isset($s['type']) && $s['type'] !== 'rest';
                });
                $durationWeeks = max(1, (int) ($program->duration_weeks ?? 8));
                $computed = (int) round(count($activeSess) / $durationWeeks);
                if ($computed > 0) {
                    $weeklySessions = min(6, max(2, $computed));
                }
            }

            $defaultFallback = match ($dist) {
                '10k' => asset('images/hero/indonesian-runner-sunrise.jpg'),
                '21k', 'hm' => asset('images/hero/marathon-hero-cinematic.jpg'),
                '42k', 'fm' => asset('images/hero/jadwal-lari.webp'),
                default => asset('images/hero/runner-hero.jpg'),
            };

            $featuredImg = $defaultFallback;
            foreach ([
                $program->thumbnail_url ?? null,
                $program->banner_url ?? null,
                $program->thumbnail ? asset('storage/'.ltrim($program->thumbnail, '/')) : null,
                $program->banner ? asset('storage/'.ltrim($program->banner, '/')) : null,
            ] as $cand) {
                if ($cand && is_string($cand) && trim($cand) !== '') {
                    $featuredImg = str_starts_with($cand, 'http') ? $cand : asset('storage/'.ltrim($cand, '/'));
                    break;
                }
            }

            $coachAvatar = ($program->coach && $program->coach->avatar)
                ? (str_starts_with($program->coach->avatar, 'http')
                    ? $program->coach->avatar
                    : asset('storage/'.ltrim($program->coach->avatar, '/')))
                : asset('images/profile/17.jpg');

            $targetRunner = match ($diff) {
                'advanced', 'lanjutan' => 'Pelari Lanjutan & Pemburu Personal Best',
                'intermediate', 'menengah' => 'Pelari Rutin & Persiapan Lomba Terukur',
                default => 'Pelari Pemula & Fondasi Aerobik Aman',
            };

            if (! empty($program->is_featured)) {
                $badgeLabel = 'Recommended';
                $badgeTone = 'recommended';
            } elseif ((int) $program->enrolled_count >= 20) {
                $badgeLabel = 'Terlaris';
                $badgeTone = 'bestseller';
            } elseif ($isPemula) {
                $badgeLabel = 'Pemula';
                $badgeTone = 'beginner';
            } else {
                $badgeLabel = 'Race Ready';
                $badgeTone = 'raceready';
            }

            $distLabel = match ($dist) {
                '10k' => '10K',
                '21k', 'hm' => 'Half Marathon 21K',
                '42k', 'fm' => 'Marathon 42K',
                default => '5K',
            };

            return [
                'id' => $program->id,
                'title' => $program->title,
                'slug' => $program->slug,
                'url' => url('/programs/'.$program->slug),
                'distance' => in_array($dist, ['21k', 'hm'], true) ? '21k' : (in_array($dist, ['42k', 'fm'], true) ? '42k' : $dist),
                'distance_label' => $distLabel,
                'difficulty' => $diff,
                'target_runner' => $targetRunner,
                'duration_weeks' => (int) ($program->duration_weeks ?: 8),
                'weekly_sessions' => $weeklySessions,
                'is_free' => $program->isFree(),
                'price' => (float) ($program->price ?? 0),
                'price_formatted' => $program->isFree() ? 'Gratis' : 'Rp '.number_format((float) $program->price, 0, ',', '.'),
                'enrolled_count' => (int) ($program->enrolled_count ?? 0),
                'rating' => number_format((float) ($program->average_rating > 0 ? $program->average_rating : 4.9), 1),
                'is_featured' => (bool) $program->is_featured,
                'coach_name' => $program->coach->name ?? 'Coach Ruang Lari',
                'coach_avatar' => $coachAvatar,
                'featured_img' => $featuredImg,
                'badge_label' => $badgeLabel,
                'badge_tone' => $badgeTone,
                'groups' => array_values(array_unique($groups)),
            ];
        })->values();

        // Hero Background Slides (Synchronized with Homepage Management)
        $homepageContent = \Illuminate\Support\Facades\Cache::remember('home.content', 3600, function () {
            return \App\Models\HomepageContent::first();
        });

        $heroSlides = ($homepageContent && ! empty($homepageContent->hero_slides))
            ? $homepageContent->hero_slides
            : [
                'https://ruanglari.com/storage/blog/media/92e97762-78b7-48e4-8b94-176b4e7fdf95.webp',
                'https://ruanglari.com/storage/blog/media/305fd042-17e8-4e89-86d7-8666d4e2229f.webp',
                'https://ruanglari.com/storage/blog/media/21bb785d-d104-4129-99ce-d84ae98afd3a.webp',
            ];

        return view('programs.index', [
            'programs' => $programs,
            'filters' => $request->only(['category', 'difficulty', 'price_type', 'price_min', 'price_max', 'rating', 'search', 'sort']),
            'totalPrograms' => $totalPrograms,
            'totalCoaches' => $totalCoaches,
            'averageRating' => $averageRating,
            'featuredProgram' => $featuredProgram,
            'coaches' => $coaches,
            'categoryCounts' => $categoryCounts,
            'groupCounts' => $groupCounts,
            'assessmentPrograms' => $assessmentPrograms,
            'heroSlides' => $heroSlides,
        ]);
    }

    /**
     * Show program detail page
     */
    public function show($slug)
    {
        $program = Program::where('slug', $slug)
            ->where('is_published', true)
            ->where('is_active', true)
            ->with(['coach', 'city', 'reviews.runner'])
            ->firstOrFail();

        // Check if user is enrolled (if authenticated)
        $isEnrolled = false;
        $userEnrollment = null;
        if (auth()->check() && auth()->user()->role === 'runner') {
            $userEnrollment = $program->enrollments()
                ->where('runner_id', auth()->id())
                ->whereIn('status', ['purchased', 'active'])
                ->first();
            $isEnrolled = (bool) $userEnrollment;
        }

        // Get reviews with pagination
        $reviews = $program->reviews()
            ->with('runner')
            ->approved()
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        // Build dynamic SEO Title & Meta Description
        $dt = strtolower($program->distance_target ?? '');
        if ($dt === '5k') {
            $distanceName = '5K';
        } elseif ($dt === '10k') {
            $distanceName = '10K';
        } elseif ($dt === '21k' || $dt === 'hm') {
            $distanceName = 'Half Marathon 21K';
        } elseif ($dt === '42k' || $dt === 'fm') {
            $distanceName = 'Marathon 42K';
        } else {
            $distanceName = strtoupper($program->distance_target ?? '');
        }

        $difficultyName = ucfirst($program->difficulty ?? 'Pemula');
        $weeks = $program->duration_weeks ?? 12;
        $coachName = $program->coach?->name ?? 'Coach Ruang Lari';

        if ($dt === '5k') {
            $seoTitle = "Program Lari 5K {$difficultyName} {$weeks} Minggu | Ruang Lari";
        } elseif ($dt === '10k') {
            $seoTitle = "Program Lari 10K {$difficultyName} bersama Coach {$coachName}";
        } elseif ($dt === '21k' || $dt === 'hm') {
            $seoTitle = "Program Half Marathon 21K untuk Race Preparation | Ruang Lari";
        } else {
            $seoTitle = "Program Lari {$distanceName} {$difficultyName} - {$program->title} | Ruang Lari";
        }

        $rawDescription = strip_tags($program->description ?? '');
        $seoDesc = "Ikuti program latihan {$distanceName} ({$difficultyName}) selama {$weeks} minggu bersama Coach {$coachName}. " . \Illuminate\Support\Str::limit($rawDescription, 110);

        return view('programs.show', [
            'program' => $program,
            'isEnrolled' => $isEnrolled,
            'userEnrollment' => $userEnrollment,
            'reviews' => $reviews,
            'seoTitle' => $seoTitle,
            'seoDesc' => $seoDesc,
            'distanceName' => $distanceName,
            'difficultyName' => $difficultyName,
            'weeks' => $weeks,
            'coachName' => $coachName,
        ]);
    }
}
