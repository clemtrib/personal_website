<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Education;
use Illuminate\Http\Request;

class EducationController extends Controller
{
    const VALIDATION_RULES = [
        'school' => 'required|string|max:255',
        'graduation' => 'string',
        'date' => 'required|date_format:Y-m-d',
    ];

    public function index()
    {
        $educations = Education::where('user_id', auth()->id())->orderByRaw('date IS NOT NULL, date DESC')->get();
        return Inertia::render('Education', ['educations' => $educations]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate(self::VALIDATION_RULES);
        $education = new Education();
        $education->user_id = auth()->id();
        $education->school = $validatedData['school'];
        $education->graduation = $validatedData['graduation'];
        $education->date = $validatedData['date'];
        try {
            $education->save();
            $this->forgetCacheIfAdmin();
            return to_route('education')->with('success', __('Diplôme créé avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(Education $education)
    {
        abort_if($education->user_id !== auth()->id(), 403);
        return Inertia::render('EducationForm', [
            'education' => $education->only(['id', 'school', 'graduation', 'date'])
        ]);
    }

    public function update(Request $request, Education $education)
    {
        abort_if($education->user_id !== auth()->id(), 403);
        $validatedData = $request->validate(self::VALIDATION_RULES);
        try {
            $education->update($validatedData);
            $this->forgetCacheIfAdmin();
            return to_route('education')->with('success', __('Diplôme modifié avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Education $education)
    {
        abort_if($education->user_id !== auth()->id(), 403);
        try {
            $education->delete();
            $this->forgetCacheIfAdmin();
            return to_route('education')->with('success', __('Diplôme supprimé avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
