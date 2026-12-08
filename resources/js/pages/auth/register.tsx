import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PasswordInput } from '@/components/ui/password-input';
import AuthLayout from '@/layouts/auth-layout';

interface RegisterForm {
    [key: string]: string;
    name: string;
    email: string;
    password: string;
    password_confirmation: string;
}

// --------------------------------------------------------------------------
// REGISTRATION FORM STATE AND SUBMISSION
// --------------------------------------------------------------------------

export default function Register() {
    const { data, setData, post, processing, errors, reset } = useForm<RegisterForm>({
        name: '',
        email: '',
        password: '',
        password_confirmation: '',
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('register'), {
            onFinish: () => reset('password', 'password_confirmation'),
        });
    };

    return (
        <AuthLayout title="Create your librarian account" description="Set up access to manage the catalog and loan circulation.">
            <Head title="Create librarian account" />
            {/* Name, email, and password fields */}
            <form className="flex flex-col gap-4" onSubmit={submit}>
                <div className="grid gap-4">
                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            className="h-11 rounded-xl border-slate-200 bg-[#fbfaf8] focus-visible:ring-emerald-800 dark:border-slate-700 dark:bg-slate-950 dark:focus-visible:ring-emerald-300"
                            required
                            autoFocus
                            autoComplete="name"
                            value={data.name}
                            onChange={(e) => setData('name', e.target.value)}
                            disabled={processing}
                            placeholder="Full name"
                        />
                        <InputError message={errors.name} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            className="h-11 rounded-xl border-slate-200 bg-[#fbfaf8] focus-visible:ring-emerald-800 dark:border-slate-700 dark:bg-slate-950 dark:focus-visible:ring-emerald-300"
                            required
                            autoComplete="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            disabled={processing}
                            placeholder="email@example.com"
                        />
                        <InputError message={errors.email} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="password">Password</Label>
                        <PasswordInput
                            id="password"
                            className="h-11 rounded-xl border-slate-200 bg-[#fbfaf8] focus-visible:ring-emerald-800 dark:border-slate-700 dark:bg-slate-950 dark:focus-visible:ring-emerald-300"
                            required
                            autoComplete="new-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            disabled={processing}
                            placeholder="Password"
                        />
                        <InputError message={errors.password} />
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="password_confirmation">Confirm password</Label>
                        <PasswordInput
                            id="password_confirmation"
                            className="h-11 rounded-xl border-slate-200 bg-[#fbfaf8] focus-visible:ring-emerald-800 dark:border-slate-700 dark:bg-slate-950 dark:focus-visible:ring-emerald-300"
                            required
                            autoComplete="new-password"
                            value={data.password_confirmation}
                            onChange={(e) => setData('password_confirmation', e.target.value)}
                            disabled={processing}
                            placeholder="Confirm password"
                        />
                        <InputError message={errors.password_confirmation} />
                    </div>
                    <Button type="submit" className="mt-1 h-11 w-full shadow-sm" disabled={processing}>
                        {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                        Create account
                    </Button>
                </div>
                <div className="text-muted-foreground text-center text-sm">
                    Already have an account?{' '}
                    <TextLink href={route('login')} className="text-emerald-800 dark:text-emerald-300">
                        Log in
                    </TextLink>
                </div>
            </form>
        </AuthLayout>
    );
}
