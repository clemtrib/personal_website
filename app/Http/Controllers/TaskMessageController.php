<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TaskMessage;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class TaskMessageController extends Controller
{
    /**
     * Afficher tous les messages d'une tâche
     *
     * @param Task $task
     */
    public function index(Task $task): JsonResponse
    {
        $messages = $task->messages()
            ->with('user:id,name,email')
            ->oldest()
            ->get();

        return response()->json([
            'success' => true,
            'messages' => $messages
        ]);
    }

    /**
     * Créer un nouveau message
     *
     * @param Request $request
     * @param Task $task
     */
    public function store(Request $request, Task $task): \Illuminate\Http\RedirectResponse
    {
        $validator = Validator::make($request->all(), [
            'message' => 'required|string|min:1',
        ]);
        if ($validator->fails()) {
            return back()->with('error', $validator->errors());
        }

        try {
            $message = TaskMessage::create([
                'task_id' => $task->id,
                'user_id' => Auth::id(),
                'message' => $request->message,
            ]);

            // Charger les relations pour la réponse
            $message->load('user:id,name,email');

            return back()->with('success', __('Message ajouté avec succès!'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Afficher un message spécifique
     *
     * @param Task $task
     * @param TaskMessage $message
     */
    public function show(Task $task, TaskMessage $message): RedirectResponse
    {
        // Vérifier que le message appartient bien à cette tâche
        if ($message->task_id !== $task->id) {
            return back()->with('error', __('Message non trouvé pour cette tâche'));
        }
        try {
            $message->load('user:id,name,email');
            return back()->with('success', $message);
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Mettre à jour un message
     *
     * @param Request $request
     * @param Task $task
     * @param TaskMessage $message
     */
    public function update(Request $request, Task $task, TaskMessage $message): RedirectResponse
    {
        // Vérifier que le message appartient bien à cette tâche
        if ($message->task_id !== $task->id) {
            return back()->with('error', __('Message non trouvé pour cette tâche'));
        }

        // Vérifier que l'utilisateur est le propriétaire du message
        if ($message->user_id !== Auth::id()) {
            return back()->with('error', __('Vous ne pouvez modifier que vos propres messages'));
        }

        $validator = Validator::make($request->all(), [
            'message' => 'required|string|min:1',
        ]);

        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }
        try {
            $message->update([
                'message' => $request->message,
            ]);
            $message->load('user:id,name,email');
            return back()->with('success', __('Message modifié avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Supprimer un message
     *
     * @param Task $task
     * @param TaskMessage $message
     */
    public function destroy(Task $task, TaskMessage $message): RedirectResponse
    {
        // Vérifier que le message appartient bien à cette tâche
        if ($message->task_id !== $task->id) {
            return back()->with('error', __('Message non trouvé pour cette tâche'));
        }

        // Vérifier que l'utilisateur est le propriétaire du message
        if ($message->user_id !== Auth::id()) {
            return back()->with('error', __('Vous ne pouvez modifier que vos propres messages'));
        }

        try {
            $message->delete();
            return back()->with('success', __('Message supprimé avec succès !'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
