import React, { useState, useEffect } from 'react';

/**
 * NetworkStatusBar.jsx
 * 
 * Indicateur discret et élégant de l'état réseau (connexion / déconnexion).
 * - Apparaît en haut au centre de l'écran sans masquer le contenu ni déplacer la mise en page.
 * - Indique calmement à l'utilisateur que ses saisies sont protégées lors d'une perte de réseau.
 * - Confirme le rétablissement de la connexion puis s'efface automatiquement.
 */
export default function NetworkStatusBar() {
    const [isOnline, setIsOnline] = useState(() => (typeof navigator !== 'undefined' ? navigator.onLine : true));
    const [showReconnected, setShowReconnected] = useState(false);

    useEffect(() => {
        if (typeof window === 'undefined') return;

        let reconnectedTimer = null;

        const handleOffline = () => {
            setIsOnline(false);
            setShowReconnected(false);
            if (reconnectedTimer) clearTimeout(reconnectedTimer);
        };

        const handleOnline = () => {
            setIsOnline(true);
            setShowReconnected(true);
            reconnectedTimer = setTimeout(() => {
                setShowReconnected(false);
            }, 3000);
        };

        window.addEventListener('offline', handleOffline);
        window.addEventListener('online', handleOnline);

        return () => {
            window.removeEventListener('offline', handleOffline);
            window.removeEventListener('online', handleOnline);
            if (reconnectedTimer) clearTimeout(reconnectedTimer);
        };
    }, []);

    // Si l'utilisateur est en ligne et qu'il n'y a pas d'événement récent de reconnexion, rien n'est affiché
    if (isOnline && !showReconnected) {
        return null;
    }

    return (
        <div
            className="fixed top-3 left-1/2 -translate-x-1/2 z-[100000] pointer-events-none px-4 transition-all duration-300 animate-in fade-in slide-in-from-top-2"
            role="status"
            aria-live="polite"
        >
            {!isOnline ? (
                /* État Hors Connexion */
                <div className="flex items-center gap-2.5 px-4 py-2 rounded-full bg-slate-900/95 dark:bg-slate-950/95 text-amber-300 border border-amber-500/30 shadow-2xl backdrop-blur-xl text-xs font-semibold tracking-wide">
                    <span className="relative flex h-2.5 w-2.5">
                        <span className="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75" />
                        <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-amber-500" />
                    </span>
                    <svg className="w-4 h-4 text-amber-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2" d="M18.364 5.636a9 9 0 010 12.728m0 0l-2.829-2.829m2.829 2.829L21 21M15.536 8.464a5 5 0 010 7.072m0 0l-2.829-2.829m-4.243 0a4.978 4.978 0 01-1.414-2.83m-1.414 5.658a9 9 0 01-2.167-9.238m7.824 2.166a5 5 0 00-1.414-1.414M3 3l18 18" />
                    </svg>
                    <span>Connexion Internet interrompue — Vos données restent protégées.</span>
                </div>
            ) : (
                /* État Reconnecté */
                <div className="flex items-center gap-2.5 px-4 py-2 rounded-full bg-slate-900/95 dark:bg-slate-950/95 text-emerald-300 border border-emerald-500/30 shadow-2xl backdrop-blur-xl text-xs font-semibold tracking-wide">
                    <span className="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500" />
                    <svg className="w-4 h-4 text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path strokeLinecap="round" strokeLinejoin="round" strokeWidth="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Connexion rétablie.</span>
                </div>
            )}
        </div>
    );
}
