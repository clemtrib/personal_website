<?php

namespace App\Http\Controllers;

use Inertia\Inertia;
use App\Models\Hobby;
use Illuminate\Http\Request;

class HobbyController extends Controller
{
    const VALIDATION_RULES = [
        'title' => 'required|string|max:255',
        'description' => 'string|max:255',
        'order' => '',
    ];

    public function index()
    {
        $hobbies = Hobby::where('user_id', auth()->id())->orderBy('order', 'ASC')->get();
        return Inertia::render('Hobbies', ['hobbies' => $hobbies]);
    }

    public function store(Request $request)
    {
        $validatedData = $request->validate(self::VALIDATION_RULES);
        $hobby = new Hobby();
        $hobby->user_id = auth()->id();
        $hobby->title = $validatedData['title'];
        $hobby->description = $validatedData['description'];
        $hobby->order = $validatedData['order'];
        try {
            $hobby->save();
            $this->forgetCacheIfAdmin();
            return to_route('hobbies')->with('success', __('Loisir créé avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(Hobby $hobby)
    {
        abort_if($hobby->user_id !== auth()->id(), 403);
        return Inertia::render('HobbiesForm', [
            'hobby' => $hobby->only(['id', 'title', 'description', 'order'])
        ]);
    }

    public function update(Request $request, Hobby $hobby)
    {
        abort_if($hobby->user_id !== auth()->id(), 403);
        $validatedData = $request->validate(self::VALIDATION_RULES);
        try {
            $hobby->update($validatedData);
            $this->forgetCacheIfAdmin();
            return to_route('hobbies')->with('success', __('Loisir modifié avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function reorder(Request $request)
    {
        try {
            $data = $request->validate([
                'hobbies' => 'required|array',
                'hobbies.*.id' => 'required|exists:hobbies,id',
                'hobbies.*.order' => 'required|integer',
            ]);
            foreach ($data['hobbies'] as $hobbyData) {
                Hobby::where('id', $hobbyData['id'])->where('user_id', auth()->id())->update(['order' => $hobbyData['order']]);
            }
            $this->forgetCacheIfAdmin();
            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function destroy(Hobby $hobby)
    {
        abort_if($hobby->user_id !== auth()->id(), 403);
        try {
            $hobby->delete();
            $this->forgetCacheIfAdmin();
            return to_route('hobbies')->with('success', __('Loisir supprimé avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
