<?php

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Http\Requests\StudentImportRequest;
use App\Modules\Students\Services\StudentFile;
use App\Modules\Students\Services\StudentImport;
use Illuminate\Http\JsonResponse;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentImportController extends Controller
{
    public function create(): Response
    {
        return Inertia::render('students/pages/Import', [
            'maxBytes' => StudentImportRequest::maxBytes(),
            'maxRows' => StudentFile::MAX_ROWS,
        ]);
    }

    public function template(StudentFile $files): StreamedResponse
    {
        return response()->streamDownload($files->writeTemplate(...), 'students-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Nothing is saved here, not even the file. The browser sends it again to
     * import it.
     */
    public function check(StudentImportRequest $request, StudentFile $files, StudentImport $import): JsonResponse
    {
        ['rows' => $rows, 'ignored' => $ignored] = $files->read($request->upload());

        return response()->json([...$import->check($rows), 'ignored' => $ignored]);
    }

    public function store(StudentImportRequest $request, StudentFile $files, StudentImport $import): JsonResponse
    {
        ['rows' => $rows, 'ignored' => $ignored] = $files->read($request->upload());

        return response()->json([...$import->save($rows), 'ignored' => $ignored]);
    }
}
