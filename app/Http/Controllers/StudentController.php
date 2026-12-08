<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreStudentRequest;
use App\Http\Requests\UpdateStudentRequest;
use App\Models\Student;
use App\Services\StudentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentController extends Controller
{
    public function __construct(private StudentService $service) {}

    /*
    |--------------------------------------------------------------------------
    | STUDENT DIRECTORY
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = $this->service->normalizeSearch($validated['search'] ?? null);

        return Inertia::render('students/index', [
            'students' => $this->service->index($search, (int) ($validated['per_page'] ?? 10)),
            'filters' => ['search' => $search ?? ''],
        ]);
    }

    public function archives(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = $this->service->normalizeSearch($validated['search'] ?? null);

        return Inertia::render('students/index', [
            'students' => $this->service->archived($search, (int) ($validated['per_page'] ?? 10)),
            'filters' => ['search' => $search ?? ''],
            'isArchived' => true,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('students/form', $this->service->createFormData());
    }

    public function store(StoreStudentRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->route('students.index')->with('success', 'Student added.');
    }

    public function edit(Student $student): Response
    {
        $this->authorize('update', $student);

        return Inertia::render('students/form', ['student' => $student]);
    }

    public function update(UpdateStudentRequest $request, Student $student): RedirectResponse
    {
        $this->service->update($student, $request->validated());

        return redirect()->route('students.index')->with('success', 'Student updated.');
    }

    public function archive(Student $student): RedirectResponse
    {
        $this->authorize('archive', $student);
        $this->service->archive($student);

        return redirect()->route('students.index')->with('success', 'Student archived.');
    }

    public function restore(Student $student): RedirectResponse
    {
        $this->authorize('restore', $student);
        $this->service->restore($student);

        return redirect()->route('students.archives')->with('success', 'Student restored.');
    }
}
