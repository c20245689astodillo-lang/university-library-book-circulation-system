import AppLogoIcon from '@/components/app-logo-icon';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

const libraryHeroImage = '/library-hero.webp?v=2mb';

// --------------------------------------------------------------------------
// AUTHENTICATION CARD LAYOUT
// --------------------------------------------------------------------------

export default function AuthCardLayout({
    children,
    title,
    description,
}: {
    children: React.ReactNode;
    name?: string;
    title?: string;
    description?: string;
}) {
    return (
        <div className="flex min-h-svh flex-col bg-[#f5f4ef] text-slate-950 dark:bg-slate-950 dark:text-slate-50">
            {/* Home and account navigation */}
            <header className="mx-auto flex w-full max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
                <Link
                    href={route('home')}
                    className="flex min-w-0 items-center gap-3 rounded-md focus-visible:outline-2 focus-visible:outline-offset-4"
                >
                    <AppLogoIcon alt="University Library logo" className="size-10 shrink-0 object-contain" />
                    <span className="text-sm font-semibold tracking-tight">University Library BCS</span>
                </Link>
                <nav className="flex shrink-0 items-center gap-2" aria-label="Account navigation">
                    <Button variant="outline" asChild>
                        <Link href={route('login')}>Sign in</Link>
                    </Button>
                    <Button asChild>
                        <Link href={route('register')}>
                            Sign up <ArrowRight aria-hidden="true" />
                        </Link>
                    </Button>
                </nav>
            </header>

            <main className="mx-auto grid w-full max-w-7xl flex-1 items-center gap-6 px-4 pb-4 sm:px-6 lg:grid-cols-[1.05fr_0.95fr] lg:gap-10 lg:px-8 lg:pb-6">
                {/* Library introduction panel */}
                <section className="relative hidden min-h-[34rem] overflow-hidden rounded-[1.75rem] bg-slate-950 shadow-2xl shadow-slate-900/10 lg:block">
                    <img
                        src={libraryHeroImage}
                        alt="A bright university library with shelves and natural light."
                        className="absolute inset-0 size-full object-cover"
                    />
                    <div className="absolute inset-0 bg-gradient-to-t from-slate-950/90 via-slate-950/25 to-slate-950/5" aria-hidden="true" />
                    <div className="absolute inset-x-0 bottom-0 p-8 text-white xl:p-10">
                        <h1 className="max-w-xl text-4xl leading-tight font-semibold tracking-tight xl:text-5xl">
                            Keep knowledge <span className="text-emerald-300">in motion.</span>
                        </h1>
                        <p className="mt-4 max-w-lg text-sm leading-6 text-white/80">
                            Organize the university collection, manage circulation, and keep every return on track.
                        </p>
                        <Link
                            href={route('home')}
                            className="mt-6 inline-flex items-center gap-2 text-sm font-medium text-white hover:text-emerald-200"
                        >
                            Explore the library <ArrowRight className="size-4" aria-hidden="true" />
                        </Link>
                    </div>
                </section>

                {/* Authentication form card */}
                <section className="mx-auto w-full max-w-md">
                    <Card className="rounded-[1.75rem] border-slate-200 bg-white shadow-xl shadow-slate-900/5 dark:border-white/10 dark:bg-slate-900">
                        <CardHeader className="gap-2 px-6 pt-6 text-left sm:px-8 sm:pt-7">
                            <CardTitle className="text-2xl tracking-tight">{title}</CardTitle>
                            <CardDescription className="text-sm leading-6">{description}</CardDescription>
                        </CardHeader>
                        <CardContent className="px-6 pt-4 pb-6 sm:px-8 sm:pt-4 sm:pb-6">{children}</CardContent>
                    </Card>
                </section>
            </main>
        </div>
    );
}
