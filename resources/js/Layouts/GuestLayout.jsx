import ThemeToggle from '@/Components/ThemeToggle';
import FloatingSupplies from '@/Components/FloatingSupplies';
import MOCAS from '@/Components/MOCAS';
import { Link, usePage } from '@inertiajs/react';

export default function GuestLayout({ header, children, variant = 'wide' }) {
    const { school_name, school_logo } = usePage().props;

    return (
        <div className="min-h-screen bg-slate-50 dark:bg-[#060a08] text-gray-900 dark:text-gray-100 transition-colors duration-300 relative overflow-hidden flex flex-col justify-between selection:bg-emerald-500 selection:text-white">
            {/* Décoration d'arrière-plan harmonieuse */}
            <FloatingSupplies />
            <div className="pointer-events-none fixed inset-0 z-0 overflow-hidden" aria-hidden="true">
                <div
                    className="absolute top-1/4 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[600px] h-[600px] rounded-full blur-[160px] opacity-15 dark:opacity-25 transition-opacity"
                    style={{ backgroundColor: 'var(--primary-color)' }}
                />
            </div>

            {/* Navbar */}
            <nav className="relative z-50 bg-white/80 dark:bg-[#080d0a]/80 backdrop-blur-md border-b border-gray-200/70 dark:border-white/10 px-4 sm:px-6 lg:px-10 py-3 sm:py-4">
                <div className="max-w-7xl mx-auto flex items-center justify-between gap-3">
                    <div className="flex items-center gap-3 min-w-0 flex-1">
                        <Link href="/" className="flex items-center gap-3 group min-w-0">
                            <div
                                className="w-9 h-9 sm:w-10 sm:h-10 rounded-xl flex items-center justify-center shadow-md transition-transform group-hover:scale-105 overflow-hidden shrink-0"
                                style={{ backgroundColor: 'var(--primary-color)' }}
                            >
                                {school_logo ? (
                                    <img src={school_logo} className="w-full h-full object-cover" alt="Logo" />
                                ) : (
                                    <svg className="w-5 h-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5S19.832 5.477 21 6.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                    </svg>
                                )}
                            </div>
                            <span className="text-base sm:text-xl font-black tracking-tight text-gray-900 dark:text-white uppercase truncate">
                                {school_name || 'MOCAS'}
                            </span>
                        </Link>
                    </div>

                    <div className="flex items-center gap-2 sm:gap-3 shrink-0">
                        <Link
                            href={route('visitor.schools')}
                            className="text-xs font-black uppercase tracking-wider text-gray-500 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white px-3 py-2 rounded-xl transition-colors hidden sm:inline-block"
                        >
                            Établissements
                        </Link>

                        <div className="h-5 w-px bg-gray-200 dark:bg-white/10 hidden sm:block" />

                        <ThemeToggle />

                        <Link
                            href={route('login')}
                            className="px-4 sm:px-5 py-2 sm:py-2.5 text-white text-xs font-black rounded-xl shadow-md transition-all active:scale-95 uppercase tracking-wider"
                            style={{ backgroundColor: 'var(--primary-color)' }}
                        >
                            Connexion
                        </Link>
                    </div>
                </div>
            </nav>

            {/* Header if provided */}
            {header && (
                <header className="bg-white/80 dark:bg-[#080d0a]/80 backdrop-blur-md border-b border-gray-100 dark:border-white/10">
                    <div className="max-w-7xl mx-auto py-4 sm:py-6 px-4 sm:px-6 lg:px-10">
                        {header}
                    </div>
                </header>
            )}

            {/* Page Content */}
            <main className="relative z-10 flex flex-col items-center justify-center py-8 sm:py-12 px-4">
                {variant === 'card' ? (
                    <div className="w-full sm:max-w-md p-6 sm:p-10 bg-white/95 dark:bg-[#0f1613]/90 backdrop-blur-2xl border border-gray-200/80 dark:border-white/[0.08] shadow-[0_25px_60px_-15px_rgba(0,0,0,0.07)] dark:shadow-[0_25px_60px_-15px_rgba(0,0,0,0.7)] rounded-[2rem] sm:rounded-[2.5rem] relative transition-all duration-300">
                        {children}
                    </div>
                ) : (
                    <div className="w-full max-w-7xl px-3 sm:px-6 lg:px-10">
                        {children}
                    </div>
                )}
            </main>

            {/* Footer */}
            <footer className="relative z-10 px-4 sm:px-8 py-6 border-t border-gray-200/70 dark:border-white/10 bg-white/40 dark:bg-[#080d0a]/40 backdrop-blur-sm">
                <div className="max-w-7xl mx-auto flex flex-col sm:flex-row justify-between items-center gap-3">
                    <span className="text-xs font-black tracking-wider text-gray-500 dark:text-gray-400 uppercase">
                        {school_name || 'MOCAS'} — Plateforme Scolaire
                    </span>
                    <p className="text-xs text-gray-400 dark:text-gray-500 font-medium">
                        Fait par{' '}
                        <a
                            href="https://wa.me/237679543584"
                            target="_blank"
                            rel="noopener noreferrer"
                            className="font-bold text-emerald-600 dark:text-emerald-400 hover:underline"
                        >
                            Rayan Ngoula
                        </a>
                    </p>
                </div>
            </footer>

            {/* MOCAS — Assistante IA Native */}
            <MOCAS />
        </div>
    );
}
