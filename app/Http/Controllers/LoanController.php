<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreLoanRequest;
use App\Http\Requests\UpdateLoanRequest;
use App\Models\Loan;
use App\Services\LoanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LoanController extends Controller
{
    public function __construct(private LoanService $service) {}

    /*
    |--------------------------------------------------------------------------
    | LOAN LIST AND CREATION
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): Response
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1'],
        ]);
        $search = $this->service->normalizeSearch($validated['search'] ?? null);
        $perPage = (int) ($validated['per_page'] ?? 10);

        return Inertia::render('loans/index', [
            'loans' => $this->service->index($search, $perPage),
            'filters' => ['search' => $search ?? ''],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('loans/form', $this->service->formOptions());
    }

    public function store(StoreLoanRequest $request): RedirectResponse
    {
        $loan = $this->service->create($request->validated());

        $message = $loan->reservation_status === 'Reserved'
            ? 'Reservation created. Pick it up on the issue date or within the next 2 days (3 days total).'
            : 'Loan recorded.';

        return redirect()->route('loans.index')->with('success', $message);
    }

    public function pickup(Loan $loan): RedirectResponse
    {
        $this->authorize('update', $loan);
        $this->service->markPickedUp($loan);

        return redirect()->route('loans.index')->with('success', 'Reservation picked up; loan started.');
    }

    /*
    |--------------------------------------------------------------------------
    | LOAN DETAILS AND UPDATES
    |--------------------------------------------------------------------------
    */

    public function show(Loan $loan): Response
    {
        $this->authorize('view', $loan);

        return Inertia::render('loans/show', [
            'loan' => $this->service->show($loan),
        ]);
    }

    public function edit(Loan $loan): Response
    {
        $this->authorize('view', $loan);

        return Inertia::render('loans/form', $this->service->editFormData($loan));
    }

    public function update(UpdateLoanRequest $request, Loan $loan): RedirectResponse
    {
        $this->service->update($loan, $request->validated());

        return redirect()->route('loans.index')->with('success', 'Loan updated.');
    }
}
