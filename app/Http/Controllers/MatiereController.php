<?php
namespace App\Http\Controllers;

use App\Models\Matiere;
use App\Models\Note;
use App\Models\TeacherAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MatiereController extends Controller
{
    public function index()
    {
        $matieres = Matiere::all();
        return response()->json($matieres);
    }

    public function store(Request $request)
    {
        $request->validate([
            'nom' => 'required|string',
        ]);

        $matiere = new Matiere();
        $matiere->nom = $request->input('nom');
        $matiere->save();

        return response()->json($matiere, 201);
    }

    public function show($id)
    {
        $matiere = Matiere::find($id);
        if (!$matiere) {
            return response()->json(['error' => 'matière non trouvée'], 404);
        }
        return response()->json($matiere);
    }

    public function update(Request $request, $id)
    {
        $matiere = Matiere::find($id);
        if (!$matiere) {
            return response()->json(['error' => 'matière non trouvée'], 404);
        }

        $request->validate([
            'nom' => 'string',
        ]);

        $matiere->update($request->all());

        return response()->json($matiere);
    }

    public function destroy($id)
    {
        $matiere = Matiere::find($id);
        if (!$matiere) {
            return response()->json(['error' => 'matière non trouvée'], 404);
        }

        try {
            DB::transaction(function () use ($matiere) {
                $matiereId = $matiere->id;
                $matiere->classes()->detach();
                Note::where('matiere_id', $matiereId)->delete();
                DB::table('trimestre')->where('matiere_id', $matiereId)->delete();
                TeacherAssignment::where('subject_id', $matiereId)->delete();
                DB::table('timetables')->where('matiere_id', $matiereId)->delete();
                DB::table('grade_extension_requests')->where('subject_id', $matiereId)->delete();
                if (\Illuminate\Support\Facades\Schema::hasTable('enseignants')) {
                    DB::table('enseignants')->where('matiere_id', $matiereId)->update(['matiere_id' => 0]);
                }
                $matiere->delete();
            });

            return response()->json(['message' => 'matière et dépendances supprimées avec succès']);
        } catch (\Throwable $e) {
            Log::error("Erreur suppression matiere {$id}: " . $e->getMessage());
            return response()->json(['error' => 'Erreur lors de la suppression : ' . $e->getMessage()], 500);
        }
    }
}
