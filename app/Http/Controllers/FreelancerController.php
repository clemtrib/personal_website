<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\Skill;
use App\Models\Education;
use App\Models\WorkExperience;
use Inertia\Inertia;

class FreelancerController extends Controller
{
    public function index()
    {
        $freelancers = User::where('profile_visible', true)
            ->whereNotNull('slug')
            ->select(['id', 'name', 'slug', 'headline', 'bio', 'freelancer_location'])
            ->get();

        return Inertia::render('Freelancers/Index', ['freelancers' => $freelancers]);
    }

    public function show(string $slug)
    {
        $user = User::where('slug', $slug)
            ->where('profile_visible', true)
            ->select(['id', 'name', 'slug', 'headline', 'bio', 'freelancer_location'])
            ->firstOrFail();

        $skills = Skill::where('user_id', $user->id)->orderBy('order')->get(['label']);
        $education = Education::where('user_id', $user->id)->orderByRaw('date IS NOT NULL, date DESC')->get(['school', 'graduation', 'date']);
        $experiences = WorkExperience::where('user_id', $user->id)->orderByRaw('end_at IS NOT NULL, end_at DESC')->get(['company', 'job', 'location', 'begin_at', 'end_at']);

        return Inertia::render('Freelancers/Show', [
            'freelancer' => $user,
            'skills' => $skills,
            'education' => $education,
            'experiences' => $experiences,
        ]);
    }
}
