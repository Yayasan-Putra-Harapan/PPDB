import { Link, router, usePage } from '@inertiajs/react';
import { LogOut } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { ThemeToggle } from '@/components/ThemeToggle';

export default function AppLayout({ title, children }) {
    const { auth, flash } = usePage().props;
    const user = auth?.user;
    const isAdmin = user?.role === 'admin_ppdb';

    const handleLogout = () => {
        router.post('/logout');
    };

    return (
        <div className="min-h-screen bg-slate-50 dark:bg-slate-950 flex flex-col transition-colors">
            <header className="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur dark:border-slate-800 dark:bg-slate-900/95">
                <div className="mx-auto flex h-16 max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
                    <div className="flex items-center gap-6">
                        <Link
                            href={isAdmin ? '/admin/pendaftar' : '/dashboard'}
                            className="flex items-center gap-3 group"
                        >
                            <img
                                src="/images/logo-ph.png"
                                alt="Logo Putra Harapan"
                                className="h-10 w-10 object-contain drop-shadow-xs transition-transform group-hover:scale-105"
                            />
                            <div className="leading-tight">
                                <span className="block text-sm font-bold text-slate-900 dark:text-white">
                                    PPDB Putra Harapan
                                </span>
                                <span className="block text-[11px] font-medium text-sky-700 dark:text-sky-400">
                                    {isAdmin ? 'Panel Panitia / Admin' : 'Portal Orang Tua & Wali'}
                                </span>
                            </div>
                        </Link>
                    </div>

                    <div className="flex items-center gap-2.5 sm:gap-3">
                        <div className="hidden sm:block text-right">
                            <p className="text-sm font-semibold text-slate-900 dark:text-slate-100">{user?.name}</p>
                            <p className="text-xs text-slate-500 dark:text-slate-400">{user?.email}</p>
                        </div>
                        <ThemeToggle />
                        <Button variant="outline" size="sm" onClick={handleLogout}>
                            <LogOut className="h-4 w-4" />
                            <span className="hidden sm:inline">Keluar</span>
                        </Button>
                    </div>
                </div>
            </header>

            <main className="mx-auto w-full max-w-7xl flex-1 px-4 py-8 sm:px-6 lg:px-8">
                {title && (
                    <div className="mb-6">
                        <h1 className="text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{title}</h1>
                    </div>
                )}

                {flash?.success && (
                    <Alert variant="success" className="mb-6">
                        <AlertDescription>{flash.success}</AlertDescription>
                    </Alert>
                )}

                {flash?.error && (
                    <Alert variant="destructive" className="mb-6">
                        <AlertDescription>{flash.error}</AlertDescription>
                    </Alert>
                )}

                {children}
            </main>

            <footer className="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-500 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400">
                © {new Date().getFullYear()} Yayasan Pendidikan Putra Harapan Purwokerto — PPDB Online
            </footer>
        </div>
    );
}
