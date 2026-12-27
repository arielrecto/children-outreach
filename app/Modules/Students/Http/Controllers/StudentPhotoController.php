<?php

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Access\Enums\PermissionName;
use App\Modules\Students\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StudentPhotoController extends Controller
{
    /**
     * Photos of children stay on the private disk and need a login to view.
     */
    public function __invoke(Request $request, Student $student): StreamedResponse
    {
        abort_unless($request->user()->canAny([
            PermissionName::ViewStudents->value,
            PermissionName::PrintStudentIds->value,
        ]), 403);
        abort_if($student->photo_path === null || ! Storage::disk('local')->exists($student->photo_path), 404);

        return Storage::disk('local')->response($student->photo_path, headers: [
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
