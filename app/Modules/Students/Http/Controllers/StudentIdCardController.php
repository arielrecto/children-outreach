<?php

namespace App\Modules\Students\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Services\QrCode;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentIdCardController extends Controller
{
    /** Ten sheets of A4. */
    private const int PER_PAGE = 100;

    /**
     * Printable IDs: the chosen students, or every active student.
     */
    public function __invoke(Request $request): Response
    {
        /** @var array{ids?: list<int>} $input */
        $input = $request->validate([
            'ids' => ['sometimes', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        return Inertia::render('students/pages/IdCards', [
            'cards' => Student::query()
                ->when(
                    isset($input['ids']),
                    fn ($query) => $query->whereKey($input['ids'] ?? []),
                    fn ($query) => $query->where('is_active', true),
                )
                ->orderBy('last_name')->orderBy('first_name')->orderBy('id')
                // Making QR codes takes time, so print large groups in batches.
                ->paginate(self::PER_PAGE)
                ->withQueryString()
                ->through(fn (Student $student): array => [
                    'id' => $student->id,
                    'student_number' => $student->student_number,
                    'full_name' => $student->full_name,
                    'photo_url' => $student->photoUrl(),
                    'qr' => QrCode::svg($student->qr_token),
                ]),
        ]);
    }
}
