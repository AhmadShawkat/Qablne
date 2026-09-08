<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddSheetProblemRequest;
use App\Http\Requests\ListSheetsRequest;
use App\Http\Requests\ReorderSheetRequest;
use App\Http\Requests\StoreSheetRequest;
use App\Http\Requests\UpdateSheetRequest;
use App\Http\Resources\SheetDetailResource;
use App\Http\Resources\SheetSummaryResource;
use App\Models\Question;
use App\Models\Sheet;
use App\Services\SheetService;
use App\Traits\HasPagination;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SheetController extends Controller
{
    use HasPagination;

    public function __construct(
        private readonly SheetService $service
    ) {}

    public function index(ListSheetsRequest $request): JsonResponse
    {
        $this->authorize('viewAny', Sheet::class);

        $sheets = $this->service->getAllVisible(
            $request->user(),
            $request->validated(),
            $this->perPage($request)
        );

        $sheets->through(
            fn (Sheet $sheet) => SheetSummaryResource::make($sheet)->resolve($request)
        );

        return $this->success(
            $sheets,
            trans('messages.list_retrieved', ['model' => trans('models.sheet')])
        );
    }

    public function show(Request $request, Sheet $sheet): JsonResponse
    {
        $this->authorize('view', $sheet);

        $sheet = $this->service->loadForView($sheet, $request->user());

        return $this->success(
            SheetDetailResource::make($sheet)->resolve($request),
            trans('messages.retrieved', ['model' => trans('models.sheet')])
        );
    }

    public function store(StoreSheetRequest $request): JsonResponse
    {
        $this->authorize('create', Sheet::class);

        $sheet = $this->service->createForOwner($request->validated(), $request->user());

        return $this->created(
            SheetSummaryResource::make($sheet)->resolve($request),
            trans('messages.created', ['model' => trans('models.sheet')])
        );
    }

    public function update(UpdateSheetRequest $request, Sheet $sheet): JsonResponse
    {
        $this->authorize('update', $sheet);

        $sheet = $this->service->updateForOwner($sheet, $request->validated(), $request->user());

        return $this->success(
            SheetSummaryResource::make($sheet->loadCount('questions'))->resolve($request),
            trans('messages.updated', ['model' => trans('models.sheet')])
        );
    }

    public function destroy(Sheet $sheet): JsonResponse
    {
        $this->authorize('delete', $sheet);

        $this->service->delete($sheet);

        return $this->noContent(
            trans('messages.deleted', ['model' => trans('models.sheet')])
        );
    }

    public function addProblem(AddSheetProblemRequest $request, Sheet $sheet): JsonResponse
    {
        $this->authorize('manageProblems', $sheet);

        $this->service->addProblem(
            $sheet,
            (int) $request->validated('question_id'),
            $request->validated('position') !== null ? (int) $request->validated('position') : null
        );

        return $this->success(
            SheetDetailResource::make($this->service->loadForView($sheet, $request->user()))->resolve($request),
            trans('sheets.problem_added')
        );
    }

    public function removeProblem(Request $request, Sheet $sheet, Question $question): JsonResponse
    {
        $this->authorize('manageProblems', $sheet);

        $this->service->removeProblem($sheet, $question->id);

        return $this->success(
            SheetDetailResource::make($this->service->loadForView($sheet, $request->user()))->resolve($request),
            trans('sheets.problem_removed')
        );
    }

    public function reorder(ReorderSheetRequest $request, Sheet $sheet): JsonResponse
    {
        $this->authorize('manageProblems', $sheet);

        $this->service->reorder($sheet, $request->validated('items'));

        return $this->success(
            SheetDetailResource::make($this->service->loadForView($sheet, $request->user()))->resolve($request),
            trans('sheets.problems_reordered')
        );
    }
}
