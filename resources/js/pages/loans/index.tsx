import ResourceIndex, { type Paginated, type ResourceColumn } from '@/components/library/resource-index';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Link } from '@inertiajs/react';

type Loan = {
    id: number;
    issue_date: string;
    due_date: string;
    return_date: string | null;
    reservation_status: 'Reserved' | 'Expired' | 'Checked out' | 'Returned';
    reservation_date: string | null;
    pickup_deadline: string | null;
    can_pick_up: boolean;
    student: { student_number: string; student_name: string };
    book: { book_isbn: string; book_title: string };
    fine: { calculated_fine: string | number; payment_status: string } | null;
};

// --------------------------------------------------------------------------
// LOAN LIST AND ACTIONS
// --------------------------------------------------------------------------

export default function LoansIndex({ loans, filters }: { loans: Paginated<Loan>; filters: { search?: string } }) {
    const columns: ResourceColumn<Loan>[] = [
        { label: 'Student', render: (loan) => `${loan.student.student_name} (${loan.student.student_number})` },
        { label: 'Book', render: (loan) => `${loan.book.book_title} (${loan.book.book_isbn})` },
        { label: 'Issue date', render: (loan) => loan.issue_date.slice(0, 10) },
        { label: 'Due', render: (loan) => loan.due_date.slice(0, 10) },
        {
            label: 'Status',
            render: (loan) => (
                <div className="flex flex-wrap items-center gap-2">
                    <Badge
                        variant={
                            loan.reservation_status === 'Expired' ? 'destructive' : loan.reservation_status === 'Returned' ? 'outline' : 'secondary'
                        }
                    >
                        {loan.reservation_status}
                    </Badge>
                    {loan.reservation_date && loan.pickup_deadline && (
                        <span className="text-muted-foreground text-xs">
                            Pick up from {loan.reservation_date} until {loan.pickup_deadline}
                        </span>
                    )}
                </div>
            ),
        },
        { label: 'Fine', render: (loan) => (loan.fine ? `${loan.fine.calculated_fine} (${loan.fine.payment_status})` : '—') },
    ];

    return (
        <ResourceIndex
            title="Loans"
            path="/loans"
            rows={loans}
            columns={columns}
            layout="cards"
            search={filters.search ?? ''}
            headerAction={
                <Button variant="outline" asChild>
                    <Link href="/archives?type=loans">View Archives</Link>
                </Button>
            }
            rowAction={(loan) => {
                const canArchive = (loan.return_date !== null || loan.reservation_status === 'Expired') && loan.fine?.payment_status !== 'unpaid';

                if (!loan.can_pick_up && !canArchive) return null;

                return (
                    <>
                        {loan.can_pick_up && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={`/loans/${loan.id}/pickup`} method="post" as="button">
                                    Mark picked up
                                </Link>
                            </Button>
                        )}
                        {canArchive && (
                            <Button variant="outline" size="sm" asChild>
                                <Link href={`/archives/loans/${loan.id}/archive`} method="post" as="button">
                                    Archive
                                </Link>
                            </Button>
                        )}
                    </>
                );
            }}
        />
    );
}
