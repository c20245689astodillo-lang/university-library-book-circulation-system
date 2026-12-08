import ResourceForm, { type FormField, type FormValue } from '@/components/library/resource-form';

type StudentOption = {
    id: number;
    student_number: string;
    student_name: string;
    active_item_count: number;
    missed_pickup_count: number;
    disabled?: boolean;
};
type BookOption = { id: number; book_isbn: string; book_title: string; disabled?: boolean; unavailable_reason?: string | null };
type Loan = {
    id: number;
    student_id: number;
    book_id: number;
    issue_date: string;
    due_date: string;
    return_date: string | null;
    fine_per_day: string | number;
    fine?: { calculated_fine: string | number; payment_status: 'unpaid' | 'paid' } | null;
};

type Props = { loan?: Loan; students: StudentOption[]; books: BookOption[]; today: string; defaultFinePerDay: number; bookEmptyMessage: string };

// --------------------------------------------------------------------------
// LOAN DATE HELPER
// --------------------------------------------------------------------------

function addDays(date: string, days: number): string {
    const result = new Date(`${date}T00:00:00Z`);
    result.setUTCDate(result.getUTCDate() + days);

    return result.toISOString().slice(0, 10);
}

// --------------------------------------------------------------------------
// LOAN FORM DATA
// --------------------------------------------------------------------------

export default function LoanForm({ loan, students, books, today, defaultFinePerDay, bookEmptyMessage }: Props) {
    const editing = Boolean(loan);
    const path = '/loans';
    const action = loan ? `${path}/${loan.id}` : path;
    const initialIssueDate = loan?.issue_date.slice(0, 10) ?? today;
    const values: Record<string, FormValue> = {
        student_id: loan?.student_id ?? '',
        book_id: loan?.book_id ?? '',
        issue_date: initialIssueDate,
        due_date: loan?.due_date ?? addDays(initialIssueDate, 10),
        fine_per_day: defaultFinePerDay,
        ...(loan ? { return_date: loan.return_date ?? '' } : {}),
        ...(loan?.fine ? { payment_status: loan.fine.payment_status } : {}),
    };

    // Configure borrower, book, dates, return, and fine fields.
    const fields: FormField[] = [
        {
            name: 'student_id',
            label: 'Student',
            type: 'select',
            required: true,
            emptyMessage: 'No eligible students are available. Add a student record before recording a loan.',
            options: students.map((student) => ({
                value: student.id,
                label: `${student.student_name} (${student.student_number})${student.disabled ? ` — limit reached (2 active items, including reservations)` : ''}`,
                disabled: student.disabled,
                warning:
                    student.missed_pickup_count >= 2
                        ? 'This student has missed two reservation pickups. Future reservations are blocked, but same-day checkouts are allowed.'
                        : student.missed_pickup_count === 1
                          ? 'Warning: this student has one missed reservation pickup. Another missed pickup will block future reservations.'
                          : undefined,
            })),
        },
        {
            name: 'book_id',
            label: 'Book',
            type: 'select',
            required: true,
            emptyMessage: bookEmptyMessage,
            options: books.map((book) => ({
                value: book.id,
                label: `${book.book_title} (${book.book_isbn})${book.unavailable_reason ? ` — ${book.unavailable_reason}` : ''}`,
                disabled: book.disabled,
            })),
        },
        {
            name: 'issue_date',
            label: 'Issue date',
            type: 'date',
            required: true,
            description: 'Today starts the loan. For future dates, pick up on the issue date or within 2 days.',
            min: loan?.issue_date.slice(0, 10) ?? today,
            max: addDays(today, 5),
            dateOffset: { target: 'due_date', days: 10 },
        },
        {
            name: 'due_date',
            label: 'Due date',
            type: 'date',
            required: true,
            min: loan ? undefined : today,
            minFrom: 'issue_date',
            maxDateOffset: {
                source: 'issue_date',
                days: 10,
                preserveValue: loan ? { value: loan.due_date.slice(0, 10), whenSourceEquals: loan.issue_date.slice(0, 10) } : undefined,
            },
        },
        ...(editing
            ? [
                  {
                      name: 'return_date',
                      label: 'Return date',
                      type: 'date' as const,
                      minFrom: 'issue_date',
                      max: today,
                      todayAction: { label: 'Mark returned today', value: today, disabledUntilField: 'issue_date' },
                  },
              ]
            : []),
        { name: 'fine_per_day', label: 'Fine per overdue day', type: 'number', required: true, disabled: true, max: 999999.99, decimalPlaces: 2 },
        ...(loan?.fine
            ? [
                  {
                      name: 'payment_status',
                      label: 'Fine payment status',
                      type: 'select' as const,
                      required: true,
                      description: `Calculated fine: PHP ${Number(loan.fine.calculated_fine).toFixed(2)}.`,
                      options: [
                          { value: 'unpaid', label: 'Unpaid' },
                          { value: 'paid', label: 'Paid' },
                      ],
                  },
              ]
            : []),
    ];

    return (
        <ResourceForm
            title={editing ? 'Edit loan' : 'Create loan'}
            path={path}
            action={action}
            method={editing ? 'put' : 'post'}
            values={values}
            fields={fields}
        />
    );
}
