<?php

namespace App\Http\Controllers;

use App\Models\ServiceOffer;
use App\Models\User;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class FreelancerController extends Controller
{
    public function index()
    {
        $freelancers = User::where('profile_visible', true)
            ->whereNotNull('slug')
            ->select(['id', 'name', 'slug', 'headline', 'bio', 'freelancer_location', 'profile_photo', 'latitude', 'longitude', 'show_on_map'])
            ->get()
            ->map(function ($u) {
                // Position (approximative, niveau ville) uniquement si le freelance a choisi d'apparaître sur la carte
                $onMap = $u->show_on_map && $u->latitude !== null && $u->longitude !== null;

                return array_merge($u->only(['id', 'name', 'slug', 'headline', 'bio', 'freelancer_location']), [
                    'profile_photo_url' => $u->profile_photo ? Storage::disk('public')->url($u->profile_photo) : null,
                    'latitude'          => $onMap ? $u->latitude : null,
                    'longitude'         => $onMap ? $u->longitude : null,
                ]);
            });

        return Inertia::render('Freelancers/Index', ['freelancers' => $freelancers]);
    }

    public function show(string $slug)
    {
        $user = User::where('slug', $slug)
            ->where('profile_visible', true)
            ->select(['id', 'name', 'slug', 'headline', 'bio', 'freelancer_location',
                      'profile_formation', 'profile_competences', 'profile_experiences', 'hourly_rate_min',
                      'profile_photo', 'public_email', 'public_phone', 'public_website', 'public_linkedin',
                      'services_title', 'services_intro', 'daily_rate', 'portfolio_template'])
            ->firstOrFail();

        return Inertia::render('Freelancers/Show', [
            'freelancer' => array_merge($user->toArray(), [
                'profile_photo_url' => $user->profile_photo ? Storage::disk('public')->url($user->profile_photo) : null,
                'services_title'    => $user->services_title ?: ServiceOffer::DEFAULT_TITLE,
            ]),
            'services' => ServiceOffer::publicFor($user->id),
            'template' => $user->portfolioTemplate(),
        ]);
    }
}
