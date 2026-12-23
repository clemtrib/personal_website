<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Skill;
use Illuminate\Http\Request;

class SkillController extends Controller
{

    const VALIDATION_RULES = [
        'label' => 'required|string|max:255',
        'order' => '',
    ];

    /**
     * Display a listing of the resource.
     */
    public function index(bool $json = true)
    {
        $skills = Skill::where('user_id', auth()->id())->orderBy('order', 'ASC')->get();
        return Inertia::render('Skills', ['skills' => $skills]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate(self::VALIDATION_RULES);
        $skill = new Skill();
        $skill->user_id = auth()->id();
        $skill->label = $validatedData['label'];
        $skill->order = $validatedData['order'];
        try {
            $skill->save();
            $this->forgetCacheIfAdmin();
            return to_route('skills', ['json' => false])->with('success', __('Compétence créée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(Skill $skill)
    {
        abort_if($skill->user_id !== auth()->id(), 403);
        return Inertia::render('SkillsForm', ['skill' => $skill->only(['id', 'label', 'order'])]);
    }

    public function update(Request $request, Skill $skill)
    {
        abort_if($skill->user_id !== auth()->id(), 403);
        $validatedData = $request->validate(self::VALIDATION_RULES);
        try {
            $skill->update($validatedData);
            $this->forgetCacheIfAdmin();
            return to_route('skills', ['json' => false])->with('success', __('Compétence modifiée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reorder(Request $request)
    {
        try {
            $data = $request->validate([
                'skills' => 'required|array',
                'skills.*.id' => 'required|exists:skills,id',
                'skills.*.order' => 'required|integer',
            ]);
            foreach ($data['skills'] as $skillData) {
                Skill::where('id', $skillData['id'])->where('user_id', auth()->id())->update(['order' => $skillData['order']]);
            }
            $this->forgetCacheIfAdmin();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Skill $skill)
    {
        abort_if($skill->user_id !== auth()->id(), 403);
        try {
            $skill->delete();
            $this->forgetCacheIfAdmin();
            return to_route('skills', ['json' => false])->with('success', __('Compétence supprimée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
