<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\BookAuthor;
use App\Models\BookCategory;
use App\Models\BookIssue;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    // ── Categories ───────────────────────────────────────────────────

    public function categories(): JsonResponse
    {
        return $this->success(BookCategory::withCount('books')->orderBy('name')->get());
    }

    public function storeCategory(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:100|unique:book_categories,name']);
        $cat = BookCategory::create($request->only(['name', 'description']));
        return $this->created($cat);
    }

    public function destroyCategory(int $id): JsonResponse
    {
        $cat = BookCategory::find($id);
        if (! $cat) return $this->notFound('Category not found.');
        $cat->delete();
        return $this->success(null, 'Category deleted.');
    }

    // ── Authors ──────────────────────────────────────────────────────

    public function authors(): JsonResponse
    {
        return $this->success(BookAuthor::withCount('books')->orderBy('name')->get());
    }

    public function storeAuthor(Request $request): JsonResponse
    {
        $request->validate(['name' => 'required|string|max:150']);
        $author = BookAuthor::create($request->only(['name', 'bio']));
        return $this->created($author);
    }

    // ── Books ────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $books = Book::with(['category', 'author'])
            ->when($request->search, fn($q, $s) => $q->where('title', 'like', "%$s%")
                ->orWhere('isbn', 'like', "%$s%"))
            ->when($request->category_id, fn($q, $c) => $q->where('category_id', $c))
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($books);
    }

    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'title'         => 'required|string|max:255',
            'category_id'   => 'nullable|exists:book_categories,id',
            'author_id'     => 'nullable|exists:book_authors,id',
            'total_copies'  => 'required|integer|min:1',
        ]);

        $data = $request->only([
            'category_id', 'author_id', 'title', 'isbn', 'publisher',
            'publish_year', 'edition', 'total_copies', 'price',
            'shelf_number', 'description',
        ]);
        $data['available_copies'] = $data['total_copies'];
        $data['status'] = 'available';

        $book = Book::create($data);
        return $this->created($book->load(['category', 'author']));
    }

    public function show(int $id): JsonResponse
    {
        $book = Book::with(['category', 'author', 'issues'])->find($id);
        return $book ? $this->success($book) : $this->notFound('Book not found.');
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $book = Book::find($id);
        if (! $book) return $this->notFound('Book not found.');

        $book->update($request->only([
            'category_id', 'author_id', 'title', 'isbn', 'publisher',
            'publish_year', 'edition', 'total_copies', 'available_copies',
            'price', 'shelf_number', 'description', 'status',
        ]));

        return $this->success($book->fresh(['category', 'author']));
    }

    public function destroy(int $id): JsonResponse
    {
        $book = Book::find($id);
        if (! $book) return $this->notFound('Book not found.');
        $book->delete();
        return $this->success(null, 'Book deleted.');
    }

    // ── Issue / Return ───────────────────────────────────────────────

    public function issues(Request $request): JsonResponse
    {
        $issues = BookIssue::with(['book'])
            ->when($request->status, fn($q, $s) => $q->where('status', $s))
            ->when($request->overdue, fn($q) => $q->where('due_date', '<', today())->where('status', 'issued'))
            ->latest()
            ->paginate($request->input('per_page', 20));

        return $this->success($issues);
    }

    public function issueBook(Request $request): JsonResponse
    {
        $request->validate([
            'book_id'    => 'required|exists:books,id',
            'due_date'   => 'required|date|after:today',
            'borrowable_type' => 'required|in:student,teacher',
            'borrowable_id'   => 'required|integer',
        ]);

        $book = Book::find($request->book_id);
        if ($book->available_copies < 1) {
            return $this->error('No copies available for issue.');
        }

        $morphMap = ['student' => \App\Models\Student::class, 'teacher' => \App\Models\Teacher::class];

        $issue = BookIssue::create([
            'book_id'         => $book->id,
            'borrowable_type' => $morphMap[$request->borrowable_type],
            'borrowable_id'   => $request->borrowable_id,
            'issue_date'      => today(),
            'due_date'        => $request->due_date,
            'status'          => 'issued',
            'issued_by'       => $request->user()->id,
        ]);

        $book->decrement('available_copies');

        return $this->created($issue->load('book'));
    }

    public function returnBook(Request $request, int $issueId): JsonResponse
    {
        $issue = BookIssue::find($issueId);
        if (! $issue) return $this->notFound('Issue record not found.');
        if ($issue->status === 'returned') return $this->error('Book already returned.');

        $returnDate = Carbon::today();
        $fine = 0;

        if ($returnDate->gt($issue->due_date)) {
            $overdueDays = $returnDate->diffInDays($issue->due_date);
            $fine = $overdueDays * ($request->fine_per_day ?? 1);
        }

        $issue->update([
            'return_date'  => $returnDate,
            'fine_amount'  => $fine,
            'fine_paid'    => $fine === 0,
            'status'       => 'returned',
            'returned_to'  => $request->user()->id,
            'remarks'      => $request->remarks,
        ]);

        $issue->book->increment('available_copies');

        return $this->success($issue->fresh(['book']), 'Book returned successfully.');
    }

    // ── Stats ────────────────────────────────────────────────────────

    public function stats(): JsonResponse
    {
        return $this->success([
            'total_books'     => Book::sum('total_copies'),
            'available_books' => Book::sum('available_copies'),
            'issued_books'    => BookIssue::where('status', 'issued')->count(),
            'overdue_books'   => BookIssue::where('status', 'issued')->where('due_date', '<', today())->count(),
            'total_titles'    => Book::count(),
            'categories'      => BookCategory::count(),
        ]);
    }
}
