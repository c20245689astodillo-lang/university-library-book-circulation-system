<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreBookRequest;
use App\Http\Requests\UpdateBookRequest;
use App\Models\Book;
use App\Services\BookService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BookController extends Controller
{
    public function __construct(private BookService $service) {}

    /*
    |--------------------------------------------------------------------------
    | CATALOG AND ARCHIVE LISTS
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

        return Inertia::render('books/index', [
            'books' => $this->service->index($search, $perPage),
            'filters' => ['search' => $search ?? ''],
        ]);
    }

    public function archives(Request $request): Response
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', 'in:books,loans'],
            'search' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1'],
        ]);
        $type = $validated['type'] ?? 'books';
        $search = $this->service->normalizeSearch($validated['search'] ?? null);
        $perPage = (int) ($validated['per_page'] ?? 10);

        return Inertia::render('books/index', [
            'records' => $this->service->archivedRecords($type, $search, $perPage),
            'archiveType' => $type,
            'isArchives' => true,
            'filters' => ['search' => $search ?? ''],
        ]);
    }

    public function archiveRecord(string $type, int $id): RedirectResponse
    {
        abort_unless(in_array($type, ['books', 'loans'], true), 404);
        $this->service->archiveRecord($type, $id);

        return redirect()->route('archives.index', ['type' => $type])->with('success', ucfirst(rtrim($type, 's')).' archived.');
    }

    public function restoreRecord(string $type, int $id): RedirectResponse
    {
        abort_unless(in_array($type, ['books', 'loans'], true), 404);
        $this->service->restoreRecord($type, $id);

        return redirect()->route('archives.index', ['type' => $type])->with('success', ucfirst(rtrim($type, 's')).' restored.');
    }

    /*
    |--------------------------------------------------------------------------
    | BOOK FORM AND RESOURCE ACTIONS
    |--------------------------------------------------------------------------
    */

    public function create(): Response
    {
        return Inertia::render('books/form', $this->service->createFormData());
    }

    public function store(StoreBookRequest $request): RedirectResponse
    {
        $this->service->create($request->validated());

        return redirect()->route('books.index')->with('success', 'Book added.');
    }

    public function show(Book $book): Response
    {
        return Inertia::render('books/show', ['book' => $this->service->show($book)]);
    }

    public function edit(Book $book): Response
    {
        return Inertia::render('books/form', $this->service->editFormData($book));
    }

    public function update(UpdateBookRequest $request, Book $book): RedirectResponse
    {
        $this->service->update($book, $request->validated());

        return redirect()->route('books.index')->with('success', 'Book updated.');
    }
}
