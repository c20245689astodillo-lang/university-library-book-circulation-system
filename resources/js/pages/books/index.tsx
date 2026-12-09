import ResourceIndex, { type Paginated, type ResourceColumn } from '@/components/library/resource-index';
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';

type Book = {
    id: number;
    book_isbn: string;
    book_title: string;
    author_name: string;
    active_loans_count: number;
    publisher: { publisher_name: string } | null;
};

type ArchiveType = 'books' | 'loans' | 'students';
type ArchivedRecord = {
    id: number;
    type: ArchiveType;
    name: string;
    archived_at: string;
    book_code?: string;
    author?: string;
    publisher?: string;
    student_name?: string;
    student_number?: string;
    issue_date?: string;
    return_date?: string;
    student_email?: string;
};
type Filters = { search?: string };
type BooksPageProps =
    | { isArchives: true; records: Paginated<ArchivedRecord>; archiveType: ArchiveType; filters: Filters }
    | { isArchives?: false; books: Paginated<Book>; filters: Filters };

const archiveCategories: { type: ArchiveType; label: string }[] = [
    { type: 'books', label: 'Books' },
    { type: 'loans', label: 'Loans' },
    { type: 'students', label: 'Students' },
];

const archiveColumns: Record<ArchiveType, ResourceColumn<ArchivedRecord>[]> = {
    books: [
        { label: 'Book title', render: (record) => record.name },
        { label: 'Book code', render: (record) => record.book_code ?? '—' },
        { label: 'Author', render: (record) => record.author ?? '—' },
        { label: 'Publisher', render: (record) => record.publisher ?? '—' },
        { label: 'Archived on', render: (record) => record.archived_at },
    ],
    loans: [
        { label: 'Book title', render: (record) => record.name },
        { label: 'Student', render: (record) => record.student_name ?? '—' },
        { label: 'Student number', render: (record) => record.student_number ?? '—' },
        { label: 'Issue date', render: (record) => record.issue_date ?? '—' },
        { label: 'Return date', render: (record) => record.return_date ?? '—' },
        { label: 'Archived on', render: (record) => record.archived_at },
    ],
    students: [
        { label: 'Student name', render: (record) => record.name },
        { label: 'Student number', render: (record) => record.student_number ?? '—' },
        { label: 'Email', render: (record) => record.student_email ?? '—' },
        { label: 'Archived on', render: (record) => record.archived_at },
    ],
};

// --------------------------------------------------------------------------
// ARCHIVED BOOK, LOAN, AND STUDENT LISTS
// --------------------------------------------------------------------------

export default function BooksIndex(props: BooksPageProps) {
    if (props.isArchives) {
        const columns = archiveColumns[props.archiveType];

        return (
            <ResourceIndex
                title="Archives"
                path={`/archives?type=${props.archiveType}`}
                rows={props.records}
                columns={columns}
                canCreate={false}
                canEdit={() => false}
                search={props.filters.search ?? ''}
                headerAction={
                    <nav aria-label="Archive categories" className="flex flex-wrap gap-1 rounded-lg border p-1">
                        {archiveCategories.map((category) => (
                            <Button key={category.type} variant={props.archiveType === category.type ? 'default' : 'ghost'} size="sm" asChild>
                                <Link href={`/archives?type=${category.type}`}>{category.label}</Link>
                            </Button>
                        ))}
                    </nav>
                }
                rowAction={(record) => (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={`/archives/${record.type}/${record.id}/restore`} method="post" as="button">
                            Restore
                        </Link>
                    </Button>
                )}
            />
        );
    }

    // Active catalog columns and archive action.
    const columns: ResourceColumn<Book>[] = [
        { label: 'ISBN / Book code', render: (book) => book.book_isbn },
        { label: 'Title', render: (book) => book.book_title },
        { label: 'Author', render: (book) => book.author_name },
        { label: 'Publisher', render: (book) => book.publisher?.publisher_name ?? '-' },
    ];

    return (
        <ResourceIndex
            title="Books"
            path="/books"
            rows={props.books}
            columns={columns}
            search={props.filters.search ?? ''}
            headerAction={
                <Button variant="outline" asChild>
                    <Link href="/archives">View Archives</Link>
                </Button>
            }
            rowAction={(book) =>
                book.active_loans_count > 0 ? (
                    <Button variant="outline" size="sm" disabled title="Return the book before archiving it">
                        Archive
                    </Button>
                ) : (
                    <Button variant="outline" size="sm" asChild>
                        <Link href={`/archives/books/${book.id}/archive`} method="post" as="button">
                            Archive
                        </Link>
                    </Button>
                )
            }
        />
    );
}
