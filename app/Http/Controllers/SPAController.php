<?php

namespace App\Http\Controllers;

use App\Models\WorkExperience;
use App\Models\Education;
use App\Models\Hobby;
use App\Models\Skill;
use App\Models\LandingContent;
use App\Models\Page;
use App\Models\ServiceOffer;
use App\Models\User;
use App\Models\Timeslot;
use App\Models\Guser;
use App\Services\CvPdfService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Session;
use Inertia\Inertia;

class SPAController extends Controller
{

    public function load()
    {
        $seo = Page::where('page_slug', 'home')->first()?->page_seo ?? [];

        if ($this->stripeIsConfigured()) {
            return Inertia::render('Landing', [
                'content' => LandingContent::first(),
            ]);
        }

        return Inertia::render('Welcome')->withViewData([
            "meta" => [
                "description" => $seo['description'] ?? '',
                "canonical" => $seo['canonical'] ?? '',
                "og:title" => $seo['og:title'] ?? '',
                "og:description" => $seo['og:description'] ?? '',
                "og:image" => $seo['og:image'] ?? '',
                "og:url" => $seo['og:url'] ?? '',
                "og:type" => $seo['og:type'] ?? '',
                "og:site_name" => $seo['og:site_name'] ?? '',
                "twitter:card" => $seo['twitter:card'] ?? '',
                "twitter:title" =>  $seo['twitter:title'] ?? '',
                "twitter:description" => $seo['twitter:description'] ?? '',
                "twitter:image" =>  $seo['twitter:image'] ?? '',
            ]
        ]);
    }

    public function portfolio()
    {
        $seo = Page::where('page_slug', 'home')->first()?->page_seo ?? [];
        return Inertia::render('Welcome')->withViewData([
            "meta" => [
                "description" => $seo['description'] ?? '',
                "canonical" => $seo['canonical'] ?? '',
                "og:title" => $seo['og:title'] ?? '',
                "og:description" => $seo['og:description'] ?? '',
                "og:image" => $seo['og:image'] ?? '',
                "og:url" => $seo['og:url'] ?? '',
                "og:type" => $seo['og:type'] ?? '',
                "og:site_name" => $seo['og:site_name'] ?? '',
                "twitter:card" => $seo['twitter:card'] ?? '',
                "twitter:title" =>  $seo['twitter:title'] ?? '',
                "twitter:description" => $seo['twitter:description'] ?? '',
                "twitter:image" =>  $seo['twitter:image'] ?? '',
            ]
        ]);
    }

    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $key = config('app.cache_key');
        $timeslots = Timeslot::where('start_datetime', '>=', \Illuminate\Support\Carbon::tomorrow())
            ->whereNull('summary')
            ->whereNull('recipient_fullname')
            ->whereNull('recipient_email')
            ->orderBy('start_datetime')
            ->get()
            ->groupBy(fn($slot) => Carbon::parse($slot->start_datetime)->toDateString())
            ->keys();
        $google_auth = Guser::find(Session::get('guser_id'));
        $user_meet = null;
        if ($google_auth) {
            $user_meet = Timeslot::select('start_datetime', 'end_datetime', 'link')
                ->where('start_datetime', '>', now())
                ->where('recipient_email', '=', $google_auth->google_email)
                ->orderBy('start_datetime')
                ->first();
        }
        if (Cache::has($key)) {
            $value = array_merge(Cache::get($key), ['cache' => 1, 'meetings' => $timeslots, 'google_auth' => $google_auth, 'user_meet' => $user_meet]);
        } else {
            $response = $this->getContent();
            Cache::add($key, $response, now()->addHours(12));
            $value = array_merge($response, ['cache' => 0, 'meetings' => $timeslots, 'google_auth' => $google_auth, 'user_meet' => $user_meet]);
        }
        return response()->json($value);
    }

    /**
     *
     */
    public function getMeetingTimeslots(string $date)
    {
        $timeslots = Timeslot::where('start_datetime', '>=', $date . ' 00:00:00')
            ->where('start_datetime', '<=', $date . ' 23:59:59')
            ->where('start_datetime', '>=', \Illuminate\Support\Carbon::tomorrow())
            ->whereNull('summary')
            ->whereNull('recipient_fullname')
            ->whereNull('recipient_email')
            ->orderBy('start_datetime')
            ->get();
        return response()->json($timeslots);
    }

    /**
     *
     */
    public function download(CvPdfService $cvPdfService)
    {
        $pdfPath = $cvPdfService->generate($this->getContent());

        // Pour afficher dans le navigateur :
        return response()->file(
            $pdfPath,
            [
                'Content-Type' => 'application/pdf',
                // "inline" pour affichage, "attachment" pour téléchargement
                'Content-Disposition' => 'inline; filename="' . basename($pdfPath) . '"'
            ]
        );
    }

    /**
     *
     */
    private function getContent(): array
    {
        $admin = User::where('is_admin', true)->first();
        $adminId = $admin?->id;
        return [
            'config' => [
                'social_networks' => [
                    'facebook' => config('site.facebook'),
                    'github' => config('site.github'),
                    'linkedin' => config('site.linkedin'),
                ],
                // TJM éditable dans le backoffice, config('site.tjm') en valeur par défaut
                'tjm' => $admin?->effectiveDailyRate() ?? config('site.tjm'),
                'services_title' => $admin?->services_title ?: ServiceOffer::DEFAULT_TITLE,
                'services_intro' => $admin?->services_intro,
                'template' => $admin?->portfolioTemplate() ?? User::DEFAULT_PORTFOLIO_TEMPLATE,
            ],
            'services' => ServiceOffer::publicFor($adminId),
            'experiences' => WorkExperience::where('user_id', $adminId)->orderByRaw('end_at IS NOT NULL, end_at DESC')->get(),
            'schools' => Education::where('user_id', $adminId)->orderByRaw('date IS NOT NULL, date DESC')->get(),
            'hobbies' => Hobby::where('user_id', $adminId)->orderBy('order', 'asc')->get(),
            'skills' => Skill::where('user_id', $adminId)->orderBy('order', 'asc')->get(),
            'content' => Page::where('page_slug', 'home')->first(),
            'google_auth_url' => route('google.auth'),
            'address' => [
                'fullname' => config('site.billing.fullname'),
                'address_line_1' => config('site.billing.address_line_1'),
                'address_line_2' => config('site.billing.address_line_2'),
                'zip_code' => config('site.billing.zip_code'),
                'city' => config('site.billing.city'),
                'province' => config('site.billing.province'),
                'country' => config('site.billing.country'),
                'email' => config('services.google.meet_email'),
                'app_url' => config('app.url'),
                'phone' => config('site.phone'),
            ]
        ];
    }
}
