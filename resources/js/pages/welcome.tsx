import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { Card, CardContent } from '@/components/ui/card';
import { type SharedData } from '@/types';
import { Head, Link, usePage } from '@inertiajs/react';
import { ArrowRight, BookOpen, Clock3, RotateCcw } from 'lucide-react';

const libraryHeroImage = '/library-hero.webp?v=2mb';
const readingRoomImage = '/library-reading-room.webp?v=2mb';

const focusAreas = [
    {
        icon: BookOpen,
        title: 'Book catalog',
        description: 'Keep titles, authors, and publishers together.',
    },
    {
        icon: RotateCcw,
        title: 'Loan circulation',
        description: 'Record checkouts and returns with clear due dates and loan history.',
    },
    {
        icon: Clock3,
        title: 'Return tracking',
        description: 'See overdue loans and calculate late fines when a book comes back.',
    },
];

export default function Welcome() {
    const { auth } = usePage<SharedData>().props;

    return (
        <>
            <Head title="University Library">
                <meta name="description" content="Book catalog and loan circulation for the University Library BCS." />
            </Head>
            <div className="min-h-screen bg-[#f5f4ef] text-slate-950 dark:bg-slate-950 dark:text-slate-50">
                <header className="sticky top-0 z-50 border-b border-slate-900/5 bg-[#f5f4ef]/95 backdrop-blur-md dark:border-white/10 dark:bg-slate-950/90">
                    <div className="mx-auto flex min-h-20 w-full max-w-7xl flex-wrap items-center gap-x-3 gap-y-2 px-4 py-3 sm:gap-x-6 sm:px-6 lg:grid lg:grid-cols-[1fr_auto_1fr] lg:px-8">
                        <Link
                            href="/"
                            className="flex min-w-0 items-center gap-2 rounded-md focus-visible:outline-2 focus-visible:outline-offset-4 sm:gap-3"
                        >
                            <AppLogoIcon alt="University Library logo" className="size-10 shrink-0 object-contain sm:size-11" />
                            <span className="truncate text-sm font-semibold tracking-tight sm:text-base">University Library BCS</span>
                        </Link>
                        <nav
                            className="order-3 flex basis-full items-center justify-center gap-1 border-t border-slate-900/5 pt-2 lg:order-none lg:basis-auto lg:border-0 lg:pt-0 dark:border-white/10"
                            aria-label="Main navigation"
                        >
                            <a
                                href="#home"
                                className="rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-white/70 hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-emerald-200"
                            >
                                Home
                            </a>
                            <a
                                href="#library-tools"
                                className="rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-white/70 hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-emerald-200"
                            >
                                Tools
                            </a>
                            <a
                                href="#about"
                                className="rounded-full px-3 py-2 text-sm font-medium text-slate-600 transition-colors hover:bg-white/70 hover:text-emerald-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-emerald-200"
                            >
                                About
                            </a>
                        </nav>
                        <nav className="ml-auto flex shrink-0 items-center justify-end gap-1 sm:gap-2" aria-label="Account navigation">
                            {auth.user ? (
                                <>
                                    <Button variant="ghost" size="sm" asChild>
                                        <Link href={route('dashboard')}>Dashboard</Link>
                                    </Button>
                                    <Button variant="ghost" size="sm" asChild>
                                        <Link href="/books">Books</Link>
                                    </Button>
                                    <Button variant="ghost" size="sm" asChild>
                                        <Link href="/loans">Loans</Link>
                                    </Button>
                                </>
                            ) : (
                                <>
                                    <Button
                                        variant="outline"
                                        className="h-9 px-3 text-xs sm:h-10 sm:px-4 sm:text-sm"
                                        asChild
                                    >
                                        <Link href={route('login')}>Sign in</Link>
                                    </Button>
                                    <Button className="h-9 px-3 text-xs sm:h-10 sm:px-4 sm:text-sm" asChild>
                                        <Link href={route('register')}>
                                            Sign up <ArrowRight aria-hidden="true" />
                                        </Link>
                                    </Button>
                                </>
                            )}
                        </nav>
                    </div>
                </header>

                <main>
                    <section
                        id="home"
                        className="mx-auto grid w-full max-w-7xl scroll-mt-32 items-center gap-10 px-4 pt-8 pb-16 sm:px-6 sm:pt-12 sm:pb-20 lg:grid-cols-[0.9fr_1.1fr] lg:gap-16 lg:px-8 lg:pt-14 lg:pb-24"
                    >
                        <div className="max-w-2xl">
                            <h1 className="max-w-xl text-5xl leading-[1.02] font-semibold tracking-[-0.045em] sm:text-6xl lg:text-7xl">
                                Keep knowledge <span className="text-emerald-800 dark:text-emerald-300">in motion.</span>
                            </h1>
                            <p className="mt-6 max-w-xl text-base leading-7 text-slate-600 sm:text-lg sm:leading-8 dark:text-slate-300">
                                A focused workspace for the university book collection: organize the catalog, manage loans, and make returns easier to
                                follow.
                            </p>
                            <div className="mt-8 flex flex-wrap items-center gap-3">
                                {auth.user && (
                                    <Button size="lg" asChild>
                                        <Link href={route('dashboard')}>
                                            Go to the dashboard <ArrowRight aria-hidden="true" />
                                        </Link>
                                    </Button>
                                )}
                            </div>
                        </div>

                        <div className="relative mx-auto w-full max-w-2xl lg:ml-auto">
                            <figure className="relative h-[25rem] overflow-hidden rounded-[1.75rem] bg-slate-300 shadow-2xl shadow-slate-900/10 sm:h-[34rem]">
                                <img
                                    src={libraryHeroImage}
                                    alt="A bright, modern library with wooden shelves and natural light."
                                    className="size-full object-cover"
                                    fetchPriority="high"
                                />
                                <div
                                    className="absolute inset-0 bg-gradient-to-t from-slate-950/75 via-transparent to-slate-950/10"
                                    aria-hidden="true"
                                />
                                <figcaption className="absolute inset-x-0 bottom-0 flex items-end justify-between gap-4 p-6 text-white sm:p-8">
                                    <div>
                                        <p className="text-xs font-medium tracking-[0.2em] text-white/75 uppercase">For the campus collection</p>
                                        <p className="mt-2 text-2xl font-semibold tracking-tight sm:text-3xl">Every title. Every loan.</p>
                                    </div>
                                </figcaption>
                            </figure>
                            <p className="mt-3 text-right text-[11px] text-slate-500 dark:text-slate-400">
                                Photo by{' '}
                                <a className="underline underline-offset-2" href="https://unsplash.com/@okuyama_leo" target="_blank" rel="noreferrer">
                                    Leo Okuyama
                                </a>{' '}
                                on{' '}
                                <a
                                    className="underline underline-offset-2"
                                    href="https://unsplash.com/photos/books-on-shelves-in-a-modern-library-reading-area-kmVR1xWdSxs"
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Unsplash
                                </a>
                            </p>
                        </div>
                    </section>

                    <section
                        id="library-tools"
                        className="scroll-mt-32 border-y border-slate-200 bg-white/70 py-16 sm:py-20 dark:border-white/10 dark:bg-white/[0.03]"
                    >
                        <div className="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8">
                            <div className="mb-8 flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                                <div>
                                    <p className="text-sm font-semibold tracking-wide text-emerald-800 uppercase dark:text-emerald-300">
                                        A simple circulation workflow
                                    </p>
                                    <h2 className="mt-2 text-3xl font-semibold tracking-tight sm:text-4xl">Built around books and loans</h2>
                                </div>
                                <p className="max-w-lg text-sm leading-6 text-slate-600 dark:text-slate-300">
                                    Keep everyday library work connected, from adding a title to recording a return.
                                </p>
                            </div>
                            <div className="grid gap-4 md:grid-cols-3">
                                {focusAreas.map(({ icon: Icon, title, description }) => (
                                    <Card
                                        key={title}
                                        className="rounded-2xl border-slate-200 bg-white shadow-sm dark:border-white/10 dark:bg-slate-900"
                                    >
                                        <CardContent className="p-6 sm:p-7">
                                            <div className="mb-8">
                                                <span className="grid size-11 place-items-center rounded-xl bg-emerald-950 text-white dark:bg-emerald-100 dark:text-emerald-950">
                                                    <Icon className="size-5" aria-hidden="true" />
                                                </span>
                                            </div>
                                            <h3 className="text-lg font-semibold tracking-tight">{title}</h3>
                                            <p className="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{description}</p>
                                        </CardContent>
                                    </Card>
                                ))}
                            </div>
                        </div>
                    </section>

                    <section
                        id="about"
                        className="mx-auto grid w-full max-w-7xl scroll-mt-32 items-center gap-10 px-4 py-16 sm:px-6 sm:py-20 lg:grid-cols-[1fr_0.9fr] lg:gap-16 lg:px-8 lg:py-24"
                    >
                        <figure className="relative order-2 h-[21rem] overflow-hidden rounded-[1.75rem] bg-slate-300 shadow-xl shadow-slate-900/10 sm:h-[27rem] lg:order-1">
                            <img
                                src={readingRoomImage}
                                alt="A quiet university library reading area with shelves and study chairs."
                                className="size-full object-cover"
                                loading="lazy"
                            />
                        </figure>
                        <div className="order-1 max-w-xl lg:order-2">
                            <p className="text-sm font-semibold tracking-wide text-emerald-800 uppercase dark:text-emerald-300">
                                One focused workspace
                            </p>
                            <h2 className="mt-3 text-3xl leading-tight font-semibold tracking-tight sm:text-4xl">
                                From the shelf to the return desk.
                            </h2>
                            <p className="mt-5 text-base leading-7 text-slate-600 dark:text-slate-300">
                                Browse and maintain book records, then follow each loan through its due date and return. Late fines are calculated
                                from the return date, keeping circulation records clear.
                            </p>
                            <Button className="mt-7" variant="outline" asChild>
                                <Link href={auth.user ? route('dashboard') : route('login')}>
                                    {auth.user ? 'Open library dashboard' : 'Sign in to continue'} <ArrowRight aria-hidden="true" />
                                </Link>
                            </Button>
                            <p className="mt-5 text-[11px] text-slate-500 dark:text-slate-400">
                                Photo by{' '}
                                <a
                                    className="underline underline-offset-2"
                                    href="https://unsplash.com/@brookebalentine"
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Brooke Balentine
                                </a>{' '}
                                on{' '}
                                <a
                                    className="underline underline-offset-2"
                                    href="https://unsplash.com/photos/a-library-interior-with-bookshelves-and-chairs-tR5lEkWTkg8"
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    Unsplash
                                </a>
                            </p>
                        </div>
                    </section>
                </main>

                <footer className="border-t border-slate-200 px-4 py-6 text-xs text-slate-600 sm:px-6 lg:px-8 dark:border-white/10 dark:text-slate-400">
                    <div className="mx-auto flex w-full max-w-7xl justify-center">
                        <p className="text-center font-medium">University Library Book Circulation System</p>
                    </div>
                </footer>
            </div>
        </>
    );
}
