import { Head, useForm } from '@inertiajs/react';
import { LoaderCircle } from 'lucide-react';
import { FormEventHandler } from 'react';

import InputError from '@/components/input-error';
import TextLink from '@/components/text-link';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { PasswordInput } from '@/components/ui/password-input';
import AuthLayout from '@/layouts/auth-layout';

interface LoginForm {
    [key: string]: string | boolean;
    email: string;
    password: string;
    remember: boolean;
}

interface LoginProps {
    status?: string;
    canResetPassword: boolean;
}

// --------------------------------------------------------------------------
// LOGIN FORM STATE AND SUBMISSION
// --------------------------------------------------------------------------

export default function Login({ status, canResetPassword }: LoginProps) {
    const { data, setData, post, processing, errors, reset } = useForm<LoginForm>({
        email: '',
        password: '',
        remember: false,
    });

    const submit: FormEventHandler = (e) => {
        e.preventDefault();
        post(route('login'), {
            onFinish: () => reset('password'),
        });
    };

    return (
        <AuthLayout title="Welcome back" description="Sign in to manage the university library.">
            <Head title="Log in" />

            {/* Credentials, remember option, and account links */}
            <form className="flex flex-col gap-6" onSubmit={submit}>
                <div className="grid gap-6">
                    <div className="grid gap-2">
                        <Label htmlFor="email">Email address</Label>
                        <Input
                            id="email"
                            type="email"
                            className="h-11 rounded-xl border-slate-200 bg-[#fbfaf8] focus-visible:ring-emerald-800 dark:border-slate-700 dark:bg-slate-950 dark:focus-visible:ring-emerald-300"
                            required
                            autoFocus
                            autoComplete="email"
                            value={data.email}
                            onChange={(e) => setData('email', e.target.value)}
                            placeholder="email@example.com"
                        />
                        <InputError message={errors.email} />
                    </div>

                    <div className="grid gap-2">
                        <div className="flex items-center">
                            <Label htmlFor="password">Password</Label>
                            {canResetPassword && (
                                <TextLink href={route('password.request')} className="ml-auto text-sm text-emerald-800 dark:text-emerald-300">
                                    Forgot password?
                                </TextLink>
                            )}
                        </div>
                        <PasswordInput
                            id="password"
                            className="h-11 rounded-xl border-slate-200 bg-[#fbfaf8] focus-visible:ring-emerald-800 dark:border-slate-700 dark:bg-slate-950 dark:focus-visible:ring-emerald-300"
                            required
                            autoComplete="current-password"
                            value={data.password}
                            onChange={(e) => setData('password', e.target.value)}
                            placeholder="Password"
                        />
                        <InputError message={errors.password} />
                    </div>

                    <div className="flex items-center space-x-3">
                        <Checkbox
                            id="remember"
                            name="remember"
                            checked={data.remember}
                            onCheckedChange={(checked) => setData('remember', checked === true)}
                            className="focus-visible:ring-emerald-800 data-[state=checked]:border-emerald-800 data-[state=checked]:bg-emerald-800 data-[state=checked]:text-white dark:focus-visible:ring-emerald-300 dark:data-[state=checked]:border-emerald-300 dark:data-[state=checked]:bg-emerald-300 dark:data-[state=checked]:text-emerald-950"
                        />
                        <Label htmlFor="remember">Remember me</Label>
                    </div>

                    <Button type="submit" className="mt-2 h-11 w-full shadow-sm" disabled={processing}>
                        {processing && <LoaderCircle className="h-4 w-4 animate-spin" />}
                        Log in
                    </Button>
                </div>
                <div className="text-muted-foreground text-center text-sm">
                    Need an account?{' '}
                    <TextLink href={route('register')} className="text-emerald-800 dark:text-emerald-300">
                        Sign up
                    </TextLink>
                </div>
            </form>

            {status && (
                <Alert className="mb-5 rounded-2xl">
                    <AlertDescription>{status}</AlertDescription>
                </Alert>
            )}
        </AuthLayout>
    );
}
