<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCourseOfferingRequest;
use App\Http\Requests\UpdateCourseOfferingRequest;
use App\Http\Resources\CourseOfferingResource;
use App\Models\OfertaComponente;
use App\Models\ComponenteCurricular;
use App\Models\Usuario;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\RedirectResponse; 
use App\Models\Turma;
use Illuminate\Support\Facades\Redirect; 
use Illuminate\Support\Facades\Auth;

class CourseOfferingController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = OfertaComponente::query()->with(['turma', 'professor', 'componenteCurricular']);
        $user = Auth::user();
        if ($user->tipo_usuario !== 'administrador') {
            if (!$user->id_escola) {
                $query->whereRaw('1 = 0');
            } else {
                $query->whereHas('turma', fn ($q) => $q->where('id_escola', $user->id_escola));
            }
        }
        $query->when($request->query('turma_id'), function ($q, $turmaId) {
            return $q->where('id_turma', $turmaId);
        });
        $query->when($request->query('professor_id'), function ($q, $professorId) {
            return $q->where('id_professor', $professorId);
        });

        $ofertas = $query->paginate(15);
        return CourseOfferingResource::collection($ofertas);
    }

    public function store(StoreCourseOfferingRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $this->authorizeOfferingData($data);

        $exists = OfertaComponente::where('id_turma', $data['id_turma'])
            ->where('id_componente', $data['id_componente'])
            ->where('id_professor', $data['id_professor'])
            ->exists();
            
        if ($exists) {
            return Redirect::back()->with('error', 'Esta combinação de professor/disciplina já existe para esta turma.');
        }
        OfertaComponente::create($data);
        return Redirect::route('turmas.show', $data['id_turma'])
                         ->with('success', 'Oferta (Professor/Disciplina) adicionada à turma com sucesso!');
    }

    public function show(OfertaComponente $ofertaComponente): CourseOfferingResource
    {
        $this->authorizeTurmaAccess($ofertaComponente->turma()->firstOrFail());
        $ofertaComponente->load(['turma', 'professor', 'componenteCurricular', 'agendamentos']);
        return new CourseOfferingResource($ofertaComponente);
    }

    public function update(UpdateCourseOfferingRequest $request, OfertaComponente $ofertaComponente): CourseOfferingResource
    {
        $this->authorizeTurmaAccess($ofertaComponente->turma()->firstOrFail());
        $data = array_merge($ofertaComponente->only(['id_turma', 'id_professor', 'id_componente']), $request->validated());
        $this->authorizeOfferingData($data);
        $ofertaComponente->update($request->validated());
        return new CourseOfferingResource($ofertaComponente->fresh()->load(['turma', 'professor', 'componenteCurricular']));
    }

    public function destroy(OfertaComponente $ofertaComponente): RedirectResponse
    {
        $this->authorizeTurmaAccess($ofertaComponente->turma()->firstOrFail());
        $turmaId = $ofertaComponente->id_turma;
        if ($ofertaComponente->agendamentos()->exists()) {
             return Redirect::route('turmas.show', $turmaId)
                         ->with('error', 'Não é possível remover. Esta oferta (professor/disciplina) já possui agendamentos ativos.');
        }

        $ofertaComponente->delete();
        return Redirect::route('turmas.show', $turmaId)
                         ->with('success', 'Oferta (Professor/Disciplina) removida da turma com sucesso!');
    }

    private function authorizeOfferingData(array $data): void
    {
        $turma = Turma::findOrFail($data['id_turma']);
        $this->authorizeTurmaAccess($turma);

        $professor = Usuario::findOrFail($data['id_professor']);
        if (!in_array($professor->tipo_usuario, ['professor', 'diretor'], true)) {
            abort(422, 'A oferta deve estar associada a um professor ou diretor.');
        }

        $componente = ComponenteCurricular::findOrFail($data['id_componente']);
        if ($componente->status !== 'aprovado') {
            abort(422, 'A oferta deve utilizar uma disciplina aprovada.');
        }

        $user = Auth::user();
        if ($user->tipo_usuario !== 'administrador') {
            if ((string) $professor->id_escola !== (string) $turma->id_escola
                || ($componente->id_escola !== null && (string) $componente->id_escola !== (string) $turma->id_escola)) {
                abort(403, 'Professor ou disciplina fora da escola autorizada.');
            }
        }
    }

    private function authorizeTurmaAccess(Turma $turma): void
    {
        $user = Auth::user();
        if ($user->tipo_usuario !== 'administrador'
            && (!$user->id_escola || (string) $user->id_escola !== (string) $turma->id_escola)) {
            abort(403, 'Acesso nÃ£o autorizado a esta turma.');
        }
    }
}
