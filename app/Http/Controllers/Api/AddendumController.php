<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Project\ImportAddendaRequest;
use App\Http\Requests\Api\Project\StoreAddendumRequest;
use App\Http\Requests\Api\Project\UpdateAddendumRequest;
use App\Http\Resources\Api\Project\AddendumResource;
use App\Models\Addendum;
use App\Models\Project;
use App\Services\AddendaExportService;
use App\Services\AddendaImportService;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AddendumController extends Controller
{
    public function index(Project $project): JsonResponse
    {
        return AddendumResource::collection(
            $project->addenda()->orderBy('number')->get(),
        )->response();
    }

    public function store(StoreAddendumRequest $request, Project $project): JsonResponse
    {
        $addendum = $project->addenda()->create($request->validated());
        $project->syncContractEndDateWithAddendum();

        return (new AddendumResource($addendum))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateAddendumRequest $request, Addendum $addendum): JsonResponse
    {
        $addendum->update($request->validated());
        $addendum->project->syncContractEndDateWithAddendum();

        return (new AddendumResource($addendum))->response();
    }

    public function destroy(Addendum $addendum): JsonResponse
    {
        $project = $addendum->project;

        $addendum->delete();
        $project->syncContractEndDateWithAddendum();

        return response()->json(['message' => 'الحاقیه حذف شد.']);
    }

    /**
     * Export all addenda of every project to an Excel spreadsheet.
     */
    public function export(AddendaExportService $exports): BinaryFileResponse
    {
        return $exports->download();
    }

    /**
     * Import addenda from an Excel spreadsheet.
     */
    public function import(ImportAddendaRequest $request, AddendaImportService $service): JsonResponse
    {
        $stats = $service->import($request->file('file'));

        return response()->json([
            'message' => 'اطلاعات با موفقیت پردازش و ثبت شد.',
            'data' => $stats,
        ]);
    }
}
