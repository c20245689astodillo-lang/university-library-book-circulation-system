import { Alert, AlertDescription } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Table, TableBody, TableCell, TableHead, TableHeader, TableRow } from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { type BreadcrumbItem, type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import type { LucideIcon } from 'lucide-react';
import { ArrowRight, BookOpen, CalendarDays, CircleAlert, Clock3, Plus } from 'lucide-react';

const breadcrumbs: BreadcrumbItem[] = [{ title: 'Dashboard', href: '/dashboard' }];

type DashboardStats = {
    books: number;
    activeLoans: number;
    overdueLoans: number;
    dueSoon: number;
    unpaidFineCount: number;
};

type RecentLoan = {
    id: number;
    issue_date: string;
    due_date: string;
    return_date: string | null;
    student: { student_number: string; student_name: string };
    book: { book_title: string };
};

type RecentFine = {
    id: number;
    calculated_fine: string | number;
    payment_status: 'paid' | 'unpaid';
    loan: {
        return_date: string | null;
        student: { student_number: string; student_name: string };
        book: { book_title: string };
    };
};

type LoanStatus = {
    label: string;
    variant: 'default' | 'secondary' | 'destructive' | 'outline';
};

const formatDate = (value: string) =>
    new Intl.DateTimeFormat('en-PH', { month: 'short', day: 'numeric' }).format(new Date(`${value.slice(0, 10)}T12:00:00`));
const formatPHP = (value: number | string) => new Intl.NumberFormat('en-PH', { style: 'currency', currency: 'PHP' }).format(Number(value));

// --------------------------------------------------------------------------
// LOAN STATUS AND SUMMARY CARDS
// --------------------------------------------------------------------------

function loanStatus(loan: RecentLoan, today: string): LoanStatus {
    if (loan.return_date) return { label: 'Returned', variant: 'outline' };
    if (loan.issue_date.slice(0, 10) > today) return { label: 'Reserved', variant: 'secondary' };

    const dueDate = loan.due_date.slice(0, 10);
    if (dueDate < today) return { label: 'Overdue', variant: 'destructive' };
    if (dueDate === today) return { label: 'Due today', variant: 'secondary' };

    const soon = new Date(`${today}T12:00:00`);
    soon.setDate(soon.getDate() + 3);
    const soonDate = `${soon.getFullYear()}-${String(soon.getMonth() + 1).padStart(2, '0')}-${String(soon.getDate()).padStart(2, '0')}`;

    if (dueDate <= soonDate) return { label: 'Due soon', variant: 'secondary' };
    return { label: 'On loan', variant: 'secondary' };
}

function MetricCard({ title, value, note, href, icon: Icon }: { title: string; value: number; note: string; href: string; icon: LucideIcon }) {
    return (
        <Link
            href={href}
            className="focus-visible:ring-ring block h-full rounded-xl focus-visible:ring-2 focus-visible:ring-offset-2 focus-visible:outline-none"
        >
            <Card className="h-full transition-colors hover:border-emerald-800/25 hover:bg-white/80 hover:shadow-sm dark:hover:bg-white/[0.06]">
                <CardContent className="p-5">
                    <div className="flex items-start justify-between gap-4">
                        <div>
                            <p className="text-muted-foreground text-sm font-medium">{title}</p>
                            <p className="mt-3 text-3xl font-semibold tracking-tight tabular-nums">{value.toLocaleString()}</p>
                            <p className="text-muted-foreground mt-1 text-xs">{note}</p>
                        </div>
                        <Badge className="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-900 p-0 text-white dark:bg-emerald-200 dark:text-emerald-950">
                            <Icon className="size-4" aria-hidden="true" />
                        </Badge>
                    </div>
                </CardContent>
            </Card>
        </Link>
    );
}

export default function Dashboard({
    today,
    stats,
    recentLoans,
    recentFines,
}: {
    today: string;
    stats: DashboardStats;
    recentLoans: RecentLoan[];
    recentFines: RecentFine[];
}) {
    const { flash } = usePage<SharedData>().props;
    const displayDate = new Intl.DateTimeFormat('en-PH', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric',
    }).format(new Date(`${today}T12:00:00`));

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="University Library Dashboard" />
            <main className="w-full flex-1 bg-[#f5f4ef] text-slate-950 dark:bg-slate-950 dark:text-slate-50">
                <div className="mx-auto flex w-full max-w-7xl min-w-0 flex-col gap-5 p-4 sm:p-5 lg:p-6">
                    {/* Dashboard heading and quick actions */}
                    <header className="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
                        <div className="min-w-0">
                            <p className="text-muted-foreground text-sm font-medium">Library records</p>
                            <h1 className="mt-1 text-2xl font-semibold tracking-tight">Dashboard</h1>
                            <p className="text-muted-foreground mt-1 text-sm">A quick view of the catalog and current circulation.</p>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Badge variant="outline" className="text-muted-foreground h-9 gap-2 rounded-md px-3 font-normal">
                                <CalendarDays className="size-4" aria-hidden="true" /> {displayDate}
                            </Badge>
                            <Button asChild>
                                <Link href="/books/create">
                                    <Plus aria-hidden="true" /> Add a book
                                </Link>
                            </Button>
                            <Button asChild>
                                <Link href="/loans/create">
                                    <Plus aria-hidden="true" /> Record a loan
                                </Link>
                            </Button>
                        </div>
                    </header>

                    {flash?.success && (
                        <Alert className="border-green-600/30 bg-green-50 text-green-800 dark:border-green-500/30 dark:bg-green-950/30 dark:text-green-300">
                            <AlertDescription>{flash.success}</AlertDescription>
                        </Alert>
                    )}

                    {/* Circulation overview */}
                    <Card className="relative isolate overflow-hidden rounded-[1.75rem] border border-emerald-950/10 bg-emerald-950 text-white">
                        <img
                            src="/library-hero.webp?v=2mb"
                            alt=""
                            aria-hidden="true"
                            className="absolute inset-0 -z-20 size-full object-cover object-center opacity-70"
                            loading="lazy"
                        />
                        <div
                            className="absolute inset-0 -z-10 bg-gradient-to-r from-emerald-950/85 via-emerald-950/60 to-emerald-950/25"
                            aria-hidden="true"
                        />
                        <CardContent className="relative flex flex-col justify-between gap-5 p-6 sm:flex-row sm:items-center sm:p-8">
                            <div>
                                <p className="text-sm font-medium text-emerald-200">University library circulation</p>
                                <h2 className="mt-2 text-2xl font-semibold tracking-tight text-white">Keep the campus collection moving.</h2>
                                <p className="mt-2 text-sm text-white/85">
                                    {stats.dueSoon === 1 ? 'One loan is' : `${stats.dueSoon} loans are`} due within the next three days.
                                </p>
                            </div>
                            <Button
                                asChild
                                className="bg-emerald-300 text-emerald-950 hover:bg-emerald-200 dark:bg-emerald-300 dark:text-emerald-950 dark:hover:bg-emerald-200"
                            >
                                <Link href="/loans">
                                    Review circulation <ArrowRight aria-hidden="true" />
                                </Link>
                            </Button>
                        </CardContent>
                    </Card>

                    {/* Library totals */}
                    <section className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4" aria-label="Book and loan statistics">
                        <MetricCard title="Books in catalog" value={stats.books} note="Titles in catalog" href="/books" icon={BookOpen} />
                        <MetricCard title="On loan" value={stats.activeLoans} note="Awaiting return" href="/loans" icon={Clock3} />
                        <MetricCard title="Overdue loans" value={stats.overdueLoans} note="Past the due date" href="/loans" icon={CircleAlert} />
                        <MetricCard title="Due within 3 days" value={stats.dueSoon} note="Upcoming returns" href="/loans" icon={CalendarDays} />
                    </section>

                    <div className="grid gap-5 xl:grid-cols-[minmax(0,1.7fr)_minmax(18rem,0.8fr)]">
                        {/* Recent loans */}
                        <section aria-labelledby="recent-circulation-title">
                            <Card>
                                <CardHeader className="flex-col items-start justify-between gap-2 border-b sm:flex-row sm:items-center sm:space-y-0">
                                    <div className="space-y-1.5">
                                        <CardTitle id="recent-circulation-title" className="text-base">
                                            Recent circulation
                                        </CardTitle>
                                        <CardDescription>The latest checkouts and return dates.</CardDescription>
                                    </div>
                                    <Button size="sm" asChild>
                                        <Link href="/loans">
                                            All loans <ArrowRight aria-hidden="true" />
                                        </Link>
                                    </Button>
                                </CardHeader>
                                {recentLoans.length ? (
                                    <>
                                        <CardContent className="grid gap-3 p-4 lg:hidden">
                                            {recentLoans.map((loan) => {
                                                const status = loanStatus(loan, today);

                                                return (
                                                    <article key={loan.id} className="min-w-0 rounded-lg border p-3">
                                                        <div className="flex min-w-0 items-start justify-between gap-3">
                                                            <div className="min-w-0">
                                                                <Link
                                                                    href={`/loans/${loan.id}`}
                                                                    className="text-sm font-medium break-words hover:underline"
                                                                >
                                                                    {loan.book.book_title}
                                                                </Link>
                                                                <p className="text-muted-foreground mt-1 text-xs break-words">
                                                                    {loan.student.student_name} · {loan.student.student_number}
                                                                </p>
                                                            </div>
                                                            <Badge className="shrink-0" variant={status.variant}>
                                                                {status.label}
                                                            </Badge>
                                                        </div>
                                                        <p className="text-muted-foreground mt-3 text-sm">
                                                            {loan.return_date
                                                                ? 'Returned ' + formatDate(loan.return_date)
                                                                : loan.issue_date.slice(0, 10) > today
                                                                  ? 'Starts ' + formatDate(loan.issue_date)
                                                                  : 'Due ' + formatDate(loan.due_date)}
                                                        </p>
                                                    </article>
                                                );
                                            })}
                                        </CardContent>
                                        <CardContent className="hidden p-0 lg:block">
                                            <Table className="min-w-[36rem]">
                                                <TableHeader>
                                                    <TableRow>
                                                        <TableHead>Book and borrower</TableHead>
                                                        <TableHead>Schedule</TableHead>
                                                        <TableHead>Status</TableHead>
                                                    </TableRow>
                                                </TableHeader>
                                                <TableBody>
                                                    {recentLoans.map((loan) => {
                                                        const status = loanStatus(loan, today);

                                                        return (
                                                            <TableRow key={loan.id}>
                                                                <TableCell>
                                                                    <div className="min-w-48">
                                                                        <Link href={'/loans/' + loan.id} className="font-medium hover:underline">
                                                                            {loan.book.book_title}
                                                                        </Link>
                                                                        <p className="text-muted-foreground mt-1 text-xs">
                                                                            {loan.student.student_name} · {loan.student.student_number}
                                                                        </p>
                                                                    </div>
                                                                </TableCell>
                                                                <TableCell className="text-muted-foreground whitespace-nowrap">
                                                                    {loan.return_date
                                                                        ? 'Returned ' + formatDate(loan.return_date)
                                                                        : loan.issue_date.slice(0, 10) > today
                                                                          ? 'Starts ' + formatDate(loan.issue_date)
                                                                          : 'Due ' + formatDate(loan.due_date)}
                                                                </TableCell>
                                                                <TableCell>
                                                                    <Badge variant={status.variant}>{status.label}</Badge>
                                                                </TableCell>
                                                            </TableRow>
                                                        );
                                                    })}
                                                </TableBody>
                                            </Table>
                                        </CardContent>
                                    </>
                                ) : (
                                    <CardContent className="py-12 text-center">
                                        <BookOpen className="text-muted-foreground mx-auto size-8" aria-hidden="true" />
                                        <p className="mt-3 text-sm font-medium">No loans yet</p>
                                        <p className="text-muted-foreground mt-1 text-sm">Your recent circulation will show up here.</p>
                                        <Button asChild className="mt-2">
                                            <Link href="/loans/create">
                                                Record the first loan <ArrowRight aria-hidden="true" />
                                            </Link>
                                        </Button>
                                    </CardContent>
                                )}
                            </Card>
                        </section>

                        <aside className="flex flex-col gap-5">
                            {/* Items needing attention */}
                            <Card>
                                <CardHeader>
                                    <CardTitle className="text-base">Needs attention</CardTitle>
                                    <CardDescription>A few things to keep an eye on.</CardDescription>
                                </CardHeader>
                                <CardContent className="grid gap-1">
                                    <Button asChild className="h-auto justify-between px-3 py-3 font-normal">
                                        <Link href="/loans">
                                            <span className="flex items-center gap-2">
                                                <CircleAlert className="size-4" aria-hidden="true" /> Overdue loans
                                            </span>
                                            <span className="font-medium tabular-nums">{stats.overdueLoans}</span>
                                        </Link>
                                    </Button>
                                    <Button asChild className="h-auto justify-between px-3 py-3 font-normal">
                                        <Link href="/loans">
                                            <span className="flex items-center gap-2">
                                                <Clock3 className="size-4" aria-hidden="true" /> Due within 3 days
                                            </span>
                                            <span className="font-medium tabular-nums">{stats.dueSoon}</span>
                                        </Link>
                                    </Button>
                                    <Button asChild className="h-auto justify-between px-3 py-3 font-normal">
                                        <a href="#fine-payments">
                                            <span className="flex items-center gap-2">
                                                <CircleAlert className="size-4" aria-hidden="true" /> Unpaid fines
                                            </span>
                                            <span className="font-medium tabular-nums">{stats.unpaidFineCount}</span>
                                        </a>
                                    </Button>
                                </CardContent>
                            </Card>
                        </aside>
                    </div>

                    {/* Fine payment overview */}
                    <section id="fine-payments" aria-labelledby="fine-payments-title">
                        <Card>
                            <CardHeader className="flex-col items-start justify-between gap-2 border-b sm:flex-row sm:items-center sm:space-y-0">
                                <div className="space-y-1.5">
                                    <CardTitle id="fine-payments-title" className="text-base">
                                        Fine payments
                                    </CardTitle>
                                    <CardDescription>
                                        Overdue books accrue daily until returned. Mark the current balance paid or unpaid.
                                    </CardDescription>
                                </div>
                                <Button size="sm" variant="outline" asChild>
                                    <Link href="/loans">
                                        View loans <ArrowRight aria-hidden="true" />
                                    </Link>
                                </Button>
                            </CardHeader>
                            {recentFines.length ? (
                                <>
                                    <CardContent className="grid gap-3 p-4 lg:hidden">
                                        {recentFines.map((fine) => (
                                            <article key={fine.id} className="min-w-0 rounded-lg border p-3">
                                                <div className="flex min-w-0 items-start justify-between gap-3">
                                                    <div className="min-w-0">
                                                        <p className="text-sm font-medium break-words">{fine.loan.student.student_name}</p>
                                                        <p className="text-muted-foreground mt-1 text-xs break-words">
                                                            {fine.loan.student.student_number} · {fine.loan.book.book_title}
                                                        </p>
                                                        <p className="text-muted-foreground mt-1 text-xs">
                                                            {fine.loan.return_date
                                                                ? `Returned ${formatDate(fine.loan.return_date)}`
                                                                : 'Book still out'}
                                                        </p>
                                                    </div>
                                                    <Badge variant={fine.payment_status === 'paid' ? 'outline' : 'destructive'}>
                                                        {fine.payment_status === 'paid' ? 'Paid' : 'Unpaid'}
                                                    </Badge>
                                                </div>
                                                <div className="mt-3 flex items-center justify-between gap-3">
                                                    <span className="font-medium tabular-nums">{formatPHP(fine.calculated_fine)}</span>
                                                    <Button size="sm" variant="outline" asChild>
                                                        <Link
                                                            href={`/fines/${fine.id}/payment-status`}
                                                            method="patch"
                                                            data={{ payment_status: fine.payment_status === 'paid' ? 'unpaid' : 'paid' }}
                                                            as="button"
                                                            preserveScroll
                                                        >
                                                            Mark {fine.payment_status === 'paid' ? 'unpaid' : 'paid'}
                                                        </Link>
                                                    </Button>
                                                </div>
                                            </article>
                                        ))}
                                    </CardContent>
                                    <CardContent className="hidden p-0 lg:block">
                                        <Table className="min-w-[48rem]">
                                            <TableHeader>
                                                <TableRow>
                                                    <TableHead>Student</TableHead>
                                                    <TableHead>Book</TableHead>
                                                    <TableHead>Loan status</TableHead>
                                                    <TableHead>Amount</TableHead>
                                                    <TableHead>Status</TableHead>
                                                    <TableHead className="text-right">Action</TableHead>
                                                </TableRow>
                                            </TableHeader>
                                            <TableBody>
                                                {recentFines.map((fine) => (
                                                    <TableRow key={fine.id}>
                                                        <TableCell>
                                                            <div className="font-medium">{fine.loan.student.student_name}</div>
                                                            <div className="text-muted-foreground text-xs">{fine.loan.student.student_number}</div>
                                                        </TableCell>
                                                        <TableCell>{fine.loan.book.book_title}</TableCell>
                                                        <TableCell>
                                                            <Badge variant={fine.loan.return_date ? 'outline' : 'secondary'}>
                                                                {fine.loan.return_date ? 'Returned' : 'Still out'}
                                                            </Badge>
                                                        </TableCell>
                                                        <TableCell className="font-medium tabular-nums">{formatPHP(fine.calculated_fine)}</TableCell>
                                                        <TableCell>
                                                            <Badge variant={fine.payment_status === 'paid' ? 'outline' : 'destructive'}>
                                                                {fine.payment_status === 'paid' ? 'Paid' : 'Unpaid'}
                                                            </Badge>
                                                        </TableCell>
                                                        <TableCell className="text-right">
                                                            <Button size="sm" variant="outline" asChild>
                                                                <Link
                                                                    href={`/fines/${fine.id}/payment-status`}
                                                                    method="patch"
                                                                    data={{ payment_status: fine.payment_status === 'paid' ? 'unpaid' : 'paid' }}
                                                                    as="button"
                                                                    preserveScroll
                                                                >
                                                                    Mark {fine.payment_status === 'paid' ? 'unpaid' : 'paid'}
                                                                </Link>
                                                            </Button>
                                                        </TableCell>
                                                    </TableRow>
                                                ))}
                                            </TableBody>
                                        </Table>
                                    </CardContent>
                                </>
                            ) : (
                                <CardContent className="py-10 text-center">
                                    <p className="text-sm font-medium">No fines recorded</p>
                                    <p className="text-muted-foreground mt-1 text-sm">
                                        Overdue books appear here with their current fine, even before they are returned.
                                    </p>
                                </CardContent>
                            )}
                        </Card>
                    </section>
                </div>
            </main>
        </AppLayout>
    );
}
