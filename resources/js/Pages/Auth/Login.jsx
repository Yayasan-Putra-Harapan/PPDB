import { Head, Link, useForm } from '@inertiajs/react';
import AuthLayout from '@/Layouts/AuthLayout';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Alert, AlertDescription } from '@/components/ui/alert';

export default function Login() {
    const { data, setData, post, processing, errors } = useForm({
        email: '',
        password: '',
        remember: false,
    });

    const submit = (e) => {
        e.preventDefault();
        post('/login');
    };

    return (
        <AuthLayout
            title="Login Orang Tua / Wali"
            subtitle="Masuk menggunakan akun PPDB atau akun orang tua yang sudah terdaftar di yayasan."
        >
            <Head title="Login Orang Tua" />

            <form onSubmit={submit} className="space-y-4">
                {errors.email && (
                    <Alert variant="destructive">
                        <AlertDescription>{errors.email}</AlertDescription>
                    </Alert>
                )}

                <div className="space-y-1.5">
                    <Label htmlFor="email">Email atau Username</Label>
                    <Input
                        id="email"
                        type="text"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        placeholder="nama@email.com atau username"
                        required
                        autoFocus
                    />
                </div>

                <div className="space-y-1.5">
                    <Label htmlFor="password">Kata Sandi</Label>
                    <Input
                        id="password"
                        type="password"
                        value={data.password}
                        onChange={(e) => setData('password', e.target.value)}
                        placeholder="••••••••"
                        required
                    />
                    {errors.password && <p className="text-xs text-rose-600">{errors.password}</p>}
                </div>

                <div className="flex items-center justify-between text-sm">
                    <label className="inline-flex items-center gap-2 text-slate-600 dark:text-slate-300 cursor-pointer">
                        <input
                            type="checkbox"
                            checked={data.remember}
                            onChange={(e) => setData('remember', e.target.checked)}
                            className="rounded border-slate-300 text-sky-600 focus:ring-sky-500 dark:border-slate-700 dark:bg-slate-950"
                        />
                        Ingat saya
                    </label>
                </div>

                <Button type="submit" className="w-full" disabled={processing}>
                    {processing ? 'Memproses...' : 'Masuk ke Portal PPDB'}
                </Button>
            </form>

            <div className="mt-6 border-t border-slate-200 dark:border-slate-800 pt-5 text-center text-sm text-slate-600 dark:text-slate-400">
                Belum memiliki akun orang tua?{' '}
                <Link href="/register" className="font-semibold text-sky-600 dark:text-sky-400 hover:underline">
                    Daftar Akun Baru
                </Link>
            </div>
        </AuthLayout>
    );
}
