<?php

namespace App\Http\Controllers;

use App\Models\Classe;
use App\Models\MocasKnowledge;
use App\Models\MocasSetting;
use App\Models\School;
use App\Services\MocasService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class MocasTrainingController extends Controller
{
    /**
     * Interface principale : Cerveau & Centre d'Entraînement de MOCAS
     */
    public function index(Request $request)
    {
        $settings = MocasSetting::current();
        $schools  = School::where('is_active', true)->orderBy('name')->get(['id', 'name', 'ville']);

        $selectedSchoolId = $request->query('school_id', $schools->first()?->id);
        $selectedSchool   = $selectedSchoolId ? School::find($selectedSchoolId) : $schools->first();

        // Récupérer la base de connaissances active
        $knowledges = MocasKnowledge::with('school:id,name')
            ->orderByDesc('priority')
            ->latest()
            ->paginate(15);

        // Récupérer un aperçu du contexte vivant qui sera injecté pour l'école sélectionnée
        $classesPreview = $selectedSchool
            ? Classe::where('school_id', $selectedSchool->id)->withCount('eleves')->orderBy('nom')->get(['id', 'nom'])
            : collect();

        return Inertia::render('SuperAdmin/Mocas/Brain', [
            'settings'        => $settings,
            'schools'         => $schools,
            'selectedSchool'  => $selectedSchool,
            'knowledges'      => $knowledges,
            'classesPreview'  => $classesPreview,
        ]);
    }

    /**
     * Sauvegarder les paramètres IA du Cerveau
     */
    public function updateSettings(Request $request)
    {
        $validated = $request->validate([
            'provider'                => 'required|in:gemini,openai,local_hybrid',
            'gemini_api_key'          => 'nullable|string|max:255',
            'gemini_model'            => 'required|string|max:100',
            'openai_api_key'          => 'nullable|string|max:255',
            'openai_model'            => 'required|string|max:100',
            'temperature'             => 'required|numeric|between:0.0,1.0',
            'humanization_tone'       => 'nullable|string|max:3000',
            'system_prompt_override'  => 'nullable|string|max:5000',
            'web_search_enabled'      => 'boolean',
        ]);

        $settings = MocasSetting::current();
        $settings->update($validated);

        return redirect()->back()->with('success', 'Paramètres du cerveau MOCAS mis à jour avec succès.');
    }

    /**
     * Ajouter une règle / exemple d'entraînement à la base de connaissances
     */
    public function storeKnowledge(Request $request)
    {
        $validated = $request->validate([
            'school_id'        => 'nullable|exists:schools,id',
            'type'             => 'required|in:rule,qa_example,school_fact,curriculum,web_snippet',
            'title'            => 'required|string|max:255',
            'trigger_question' => 'nullable|string|max:500',
            'content'          => 'required|string',
            'category'         => 'required|string|max:50',
            'priority'         => 'nullable|integer|between:1,100',
        ]);

        MocasKnowledge::create([
            'school_id'        => $validated['school_id'] ?? null,
            'type'             => $validated['type'],
            'title'            => $validated['title'],
            'trigger_question' => $validated['trigger_question'] ?? null,
            'content'          => $validated['content'],
            'category'         => $validated['category'],
            'priority'         => $validated['priority'] ?? 10,
            'is_active'        => true,
        ]);

        return redirect()->back()->with('success', 'Connaissance / Règle d\'entraînement ajoutée à MOCAS.');
    }

    /**
     * Modifier ou activer/désactiver une connaissance
     */
    public function updateKnowledge(Request $request, int $id)
    {
        $knowledge = MocasKnowledge::findOrFail($id);

        if ($request->has('toggle_active')) {
            $knowledge->update(['is_active' => !$knowledge->is_active]);
            return redirect()->back()->with('success', 'Statut de la règle mis à jour.');
        }

        $validated = $request->validate([
            'title'            => 'required|string|max:255',
            'trigger_question' => 'nullable|string|max:500',
            'content'          => 'required|string',
            'category'         => 'required|string|max:50',
            'priority'         => 'nullable|integer|between:1,100',
        ]);

        $knowledge->update($validated);

        return redirect()->back()->with('success', 'Règle mise à jour.');
    }

    /**
     * Supprimer une règle
     */
    public function deleteKnowledge(int $id)
    {
        MocasKnowledge::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Règle supprimée.');
    }

    /**
     * Tester en direct dans le simulateur (Playground)
     */
    public function testChat(Request $request, MocasService $mocasService)
    {
        $request->validate([
            'message'   => 'required|string|max:2000',
            'school_id' => 'required|exists:schools,id',
            'history'   => 'nullable|array',
        ]);

        $user   = $request->user();
        $school = School::findOrFail($request->school_id);

        $result = $mocasService->chat(
            $request->message,
            $user,
            $school,
            'active',
            $request->history ?? []
        );

        return response()->json([
            'reply'           => $result['text'] ?? '',
            'provider'        => $result['provider'] ?? 'unknown',
            'used_tool'       => $result['used_tool'] ?? false,
            'actions'         => $result['actions'] ?? [],
            'injectedContext' => $result['injected_context'] ?? null,
        ]);
    }

    /**
     * Apprendre immédiatement à partir d'une correction manuelle du Super Admin
     */
    public function learnCorrection(Request $request)
    {
        $validated = $request->validate([
            'user_question'   => 'required|string|max:500',
            'expected_answer' => 'required|string',
            'school_id'       => 'nullable|exists:schools,id',
            'category'        => 'nullable|string|max:50',
        ]);

        MocasKnowledge::create([
            'school_id'        => $validated['school_id'] ?? null,
            'type'             => 'qa_example',
            'title'            => 'Apprentissage : ' . mb_substr($validated['user_question'], 0, 60),
            'trigger_question' => $validated['user_question'],
            'content'          => $validated['expected_answer'],
            'category'         => $validated['category'] ?? 'training',
            'priority'         => 30, // Priorité haute pour les corrections directes
            'is_active'        => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Règle d\'apprentissage enregistrée avec succès dans le Cerveau de MOCAS !'
        ]);
    }
}
