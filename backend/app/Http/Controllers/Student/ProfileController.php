<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Services\OjtProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(
        private readonly OjtProgressService $progressService,
    ) {}

    public function show(Request $request): View
    {
        $user = $request->user();
        $student = $user->studentProfile;
        $placement = $student?->activePlacement();
        $progress = $this->progressService->forPlacement($placement);

        return view('student.profile', [
            'user' => $user,
            'student' => $student,
            'placement' => $placement,
            'progress' => $progress,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $student = $user->studentProfile;
        abort_unless($student, 404, 'Student profile not found.');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_number' => ['required', 'string', 'max:30'],
            'program' => ['required', 'string', 'max:100'],
            'year_level' => ['required', 'integer', 'between:1,5'],
        ]);

        DB::transaction(function () use ($user, $student, $validated): void {
            $user->update(['name' => $validated['name']]);
            $student->update([
                'contact_number' => $validated['contact_number'],
                'program' => $validated['program'],
                'year_level' => $validated['year_level'],
            ]);
        });

        return redirect()
            ->route('student.profile.show')
            ->with('status', 'Profile information updated successfully.');
    }
}
