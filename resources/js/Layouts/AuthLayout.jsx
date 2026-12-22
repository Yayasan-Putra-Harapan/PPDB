import { ThemeToggle } from '@/components/ThemeToggle';

export default function AuthLayout({ title, subtitle, children, wide = false }) {
    const widthClass = wide ? 'sm:max-w-2xl' : 'sm:max-w-md';

    return (
        <div className="relative min-h-screen bg-gradient-to-br from-sky-900 via-sky-700 to-blue-950 dark:from-slate-950 dark:via-sky-950 dark:to-slate-900 flex flex-col justify-center py-12 px-4 sm:px-6 lg:px-8 transition-colors">
            <div className="absolute right-4 top-4 sm:right-6 sm:top-6">
                <ThemeToggle className="bg-white/90 border-white/30 dark:bg-slate-900/90 dark:border-slate-700" />
            </div>

            <div className={`sm:mx-auto sm:w-full ${widthClass} text-center`}>
                <div className="mx-auto mb-4 inline-flex h-20 w-20 items-center justify-center rounded-2xl bg-white/95 p-2 shadow-lg ring-1 ring-white/40 dark:bg-slate-900/90 dark:ring-sky-500/30">
                    <img
                        src="/images/logo-ph.png"
                        alt="Logo Yayasan Putra Harapan"
                        className="h-full w-full object-contain"
                    />
                </div>
                <p className="text-xs font-semibold uppercase tracking-widest text-sky-200">
                    Yayasan Pendidikan Putra Harapan Purwokerto
                </p>
                <h1 className="mt-2 text-2xl font-bold tracking-tight text-white">
                    {title}
                </h1>
                {subtitle && (
                    <p className="mt-1.5 text-sm text-sky-100/85">
                        {subtitle}
                    </p>
                )}
            </div>

            <div className={`mt-8 sm:mx-auto sm:w-full ${widthClass}`}>
                <div className="rounded-2xl bg-white p-6 sm:p-8 shadow-2xl border border-sky-900/10 dark:bg-slate-900 dark:border-slate-800">
                    {children}
                </div>
            </div>
        </div>
    );
}
