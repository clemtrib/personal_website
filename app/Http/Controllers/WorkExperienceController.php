<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\WorkExperience;
use Illuminate\Http\Request;

class WorkExperienceController extends Controller
{
    const VALIDATION_RULES = [
        'location' => 'required|string|max:255',
        'company' => 'nullable|string|max:255',
        'job' => 'required|string|max:255',
        'description' => 'string',
        'begin_at' => 'required|date_format:Y-m-d',
        'end_at' => 'nullable|date_format:Y-m-d|after:begin_at',
    ];

    public function index()
    {
        $workExperiences = WorkExperience::where('user_id', auth()->id())->orderByRaw('end_at IS NOT NULL, end_at DESC')->get();
        return Inertia::render('WorkExperiences', ['experiences' => $workExperiences]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate(self::VALIDATION_RULES);
        $workExperience = new WorkExperience();
        $workExperience->user_id = auth()->id();
        $workExperience->location = $validatedData['location'];
        $workExperience->company = $validatedData['company'];
        $workExperience->job = $validatedData['job'];
        $workExperience->description = $validatedData['description'];
        $workExperience->begin_at = $validatedData['begin_at'];
        $workExperience->end_at = $validatedData['end_at'];
        try {
            $workExperience->save();
            $this->forgetCacheIfAdmin();
            return to_route('experiences')->with('success', __('Expérience créée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(WorkExperience $workExperience)
    {
        abort_if($workExperience->user_id !== auth()->id(), 403);
        return Inertia::render('WorkExperiencesForm', [
            'experience' => $workExperience->only(['id', 'location', 'company', 'job', 'description', 'begin_at', 'end_at'])
        ]);
    }

    public function update(Request $request, WorkExperience $workExperience)
    {
        abort_if($workExperience->user_id !== auth()->id(), 403);
        $validatedData = $request->validate(self::VALIDATION_RULES);
        try {
            $workExperience->update($validatedData);
            $this->forgetCacheIfAdmin();
            return to_route('experiences')->with('success', __('Expérience modifiée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(WorkExperience $workExperience)
    {
        abort_if($workExperience->user_id !== auth()->id(), 403);
        try {
            $workExperience->delete();
            $this->forgetCacheIfAdmin();
            return to_route('experiences')->with('success', __('Expérience supprimée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
