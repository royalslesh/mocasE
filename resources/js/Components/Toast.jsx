import React, { useState, useEffect, useRef, useCallback } from 'react';
import { usePage, router } from '@inertiajs/react';

// ─── Système d'événements découplé ───────────────────────────────────────────
const listeners = new Set();
let toastCount = 0;
let activeToasts = [];

function notifyListeners(list) {
    listeners.forEach((fn) => fn([...list]));
}

// ─── API publique ─────────────────────────────────────────────────────────────
export const toast = {
    show(options) {
        const id = options.id || `t-${Date.now()}-${++toastCount}`;
        const duration =
            options.duration !== undefined
                ? options.duration
                : options.type === 'error'
                ? 6000
                : options.type === 'loading'
                ? Infinity
                : options.type === 'warning'
                ? 5000
                : 4000;

        const next = {
            id,
            type: options.type || 'info',
            title: options.title,
            message: options.message || '',
            duration,
            isClosing: false,
            createdAt: Date.now(),
        };

        const idx = activeToasts.findIndex((t) => t.id === id);
        if (idx !== -1) {
            activeToasts = activeToasts.map((t, i) =>
                i === idx ? { ...t, ...next, isClosing: false } : t
            );
        } else {
            activeToasts = [...activeToasts.slice(-4), next];
        }

        notifyListeners(activeToasts);
        return id;
    },

    success(message, opts = {}) {
        return this.show({ ...opts, type: 'success', title: opts.title || 'Succès', message });
    },
    error(message, opts = {}) {
        return this.show({ ...opts, type: 'error', title: opts.title || 'Erreur', message });
    },
    loading(message, opts = {}) {
        return this.show({ ...opts, type: 'loading', title: opts.title || 'Traitement', message: message || 'Veuillez patienter…', duration: Infinity });
    },
    warning(message, opts = {}) {
        return this.show({ ...opts, type: 'warning', title: opts.title || 'Attention', message });
    },
    info(message, opts = {}) {
        return this.show({ ...opts, type: 'info', title: opts.title || 'Information', message });
    },

    update(id, opts = {}) {
        const existing = activeToasts.find((t) => t.id === id);
        if (!existing) return;
        return this.show({ ...existing, ...opts, id });
    },

    dismiss(id) {
        if (!id) {
            activeToasts = activeToasts.map((t) => ({ ...t, isClosing: true }));
            notifyListeners(activeToasts);
            setTimeout(() => { activeToasts = []; notifyListeners(activeToasts); }, 350);
            return;
        }
        activeToasts = activeToasts.map((t) => (t.id === id ? { ...t, isClosing: true } : t));
        notifyListeners(activeToasts);
        setTimeout(() => {
            activeToasts = activeToasts.filter((t) => t.id !== id);
            notifyListeners(activeToasts);
        }, 350);
    },

    async promise(promFn, { loading = 'Traitement…', success = 'Opération réussie !', error = 'Une erreur est survenue' } = {}) {
        const id = this.loading(loading);
        try {
            const result = typeof promFn === 'function' ? await promFn() : await promFn;
            this.update(id, { type: 'success', title: 'Succès', message: typeof success === 'function' ? success(result) : success, duration: 4000 });
            return result;
        } catch (err) {
            this.update(id, { type: 'error', title: 'Échec', message: typeof error === 'function' ? error(err) : (err?.message || error), duration: 6000 });
            throw err;
        }
    },
};

if (typeof window !== 'undefined') window.toast = toast;
export function useToast() { return toast; }

// ─── Palette de types ─────────────────────────────────────────────────────────
const TYPE_CONFIG = {
    success: {
        accent: '#10b981',
        iconBg: 'rgba(16,185,129,0.12)',
        iconColor: '#10b981',
        label: 'Succès',
        icon: (
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <polyline points="20 6 9 17 4 12" />
            </svg>
        ),
    },
    error: {
        accent: '#ef4444',
        iconBg: 'rgba(239,68,68,0.12)',
        iconColor: '#ef4444',
        label: 'Erreur',
        icon: (
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <line x1="18" y1="6" x2="6" y2="18" /><line x1="6" y1="6" x2="18" y2="18" />
            </svg>
        ),
    },
    loading: {
        accent: '#3b82f6',
        iconBg: 'rgba(59,130,246,0.12)',
        iconColor: '#3b82f6',
        label: 'En cours',
        icon: null, // spinner personnalisé
    },
    warning: {
        accent: '#f59e0b',
        iconBg: 'rgba(245,158,11,0.12)',
        iconColor: '#f59e0b',
        label: 'Attention',
        icon: (
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z" />
                <line x1="12" y1="9" x2="12" y2="13" /><line x1="12" y1="17" x2="12.01" y2="17" />
            </svg>
        ),
    },
    info: {
        accent: '#6366f1',
        iconBg: 'rgba(99,102,241,0.12)',
        iconColor: '#6366f1',
        label: 'Info',
        icon: (
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round">
                <circle cx="12" cy="12" r="10" /><line x1="12" y1="16" x2="12" y2="12" /><line x1="12" y1="8" x2="12.01" y2="8" />
            </svg>
        ),
    },
};

// ─── Barre de progression ─────────────────────────────────────────────────────
function ProgressBar({ duration, accent, isPaused, onComplete }) {
    const [pct, setPct] = useState(100);
    const remaining = useRef(duration);
    const raf = useRef(null);

    const tick = useCallback(() => {
        if (!isPaused) {
            const now = Date.now();
            const delta = now - (tick._last || now);
            tick._last = now;
            remaining.current = Math.max(0, remaining.current - delta);
            const p = (remaining.current / duration) * 100;
            setPct(p);
            if (remaining.current <= 0) { onComplete(); return; }
        } else {
            tick._last = Date.now();
        }
        raf.current = requestAnimationFrame(tick);
    }, [duration, isPaused, onComplete]);

    useEffect(() => {
        if (!duration || duration === Infinity) return;
        tick._last = Date.now();
        raf.current = requestAnimationFrame(tick);
        return () => { if (raf.current) cancelAnimationFrame(raf.current); };
    }, [tick]);

    if (!duration || duration === Infinity) return null;

    return (
        <div style={{ position: 'absolute', bottom: 0, left: 0, right: 0, height: '2px', background: 'rgba(0,0,0,0.06)' }}>
            <div
                style={{
                    height: '100%',
                    width: `${Math.max(0, Math.min(100, pct))}%`,
                    background: accent,
                    opacity: 0.7,
                    transition: 'width 80ms linear',
                }}
            />
        </div>
    );
}

// ─── Spinner de chargement ────────────────────────────────────────────────────
function Spinner({ color }) {
    return (
        <svg
            style={{ width: '100%', height: '100%', animation: 'toast-spin 0.8s linear infinite', color }}
            viewBox="0 0 24 24"
            fill="none"
        >
            <circle cx="12" cy="12" r="9" stroke="currentColor" strokeWidth="2.5" strokeOpacity="0.2" />
            <path d="M12 3a9 9 0 0 1 9 9" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" />
        </svg>
    );
}

// ─── Carte toast individuelle ─────────────────────────────────────────────────
function ToastCard({ t, onDismiss }) {
    const [paused, setPaused] = useState(false);
    const cfg = TYPE_CONFIG[t.type] || TYPE_CONFIG.info;
    const title = t.title || cfg.label;

    // Détermine le mode sombre via la classe html
    const isDark = typeof document !== 'undefined' && document.documentElement.classList.contains('dark');

    const cardStyle = {
        position: 'relative',
        display: 'flex',
        alignItems: 'flex-start',
        gap: '12px',
        padding: '14px 14px 16px',
        borderRadius: '14px',
        background: isDark ? 'rgba(18,22,20,0.97)' : 'rgba(255,255,255,0.98)',
        border: isDark ? '1px solid rgba(255,255,255,0.09)' : '1px solid rgba(0,0,0,0.08)',
        boxShadow: isDark
            ? '0 8px 32px rgba(0,0,0,0.55), 0 2px 8px rgba(0,0,0,0.35)'
            : '0 8px 32px rgba(0,0,0,0.12), 0 2px 8px rgba(0,0,0,0.06)',
        // Barre d'accent colorée à gauche
        borderLeft: `3px solid ${cfg.accent}`,
        overflow: 'hidden',
        pointerEvents: 'all',
        transition: 'opacity 0.3s ease, transform 0.3s cubic-bezier(0.34,1.56,0.64,1)',
        opacity: t.isClosing ? 0 : 1,
        transform: t.isClosing ? 'translateY(12px) scale(0.95)' : 'translateY(0) scale(1)',
        willChange: 'opacity, transform',
        minWidth: 0,
        maxWidth: '100%',
    };

    return (
        <div
            style={cardStyle}
            onMouseEnter={() => setPaused(true)}
            onMouseLeave={() => setPaused(false)}
            role="status"
            aria-live="polite"
        >
            {/* Icône */}
            <div
                style={{
                    width: 36,
                    height: 36,
                    borderRadius: 10,
                    background: cfg.iconBg,
                    color: cfg.iconColor,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    flexShrink: 0,
                    padding: '7px',
                }}
            >
                {t.type === 'loading' ? <Spinner color={cfg.iconColor} /> : cfg.icon}
            </div>

            {/* Texte */}
            <div style={{ flex: 1, minWidth: 0, paddingRight: 28 }}>
                <p style={{
                    margin: 0,
                    fontSize: '11px',
                    fontWeight: 800,
                    textTransform: 'uppercase',
                    letterSpacing: '0.08em',
                    color: cfg.accent,
                    lineHeight: 1,
                    marginBottom: 4,
                }}>
                    {title}
                </p>
                {t.message ? (
                    <p style={{
                        margin: 0,
                        fontSize: '13px',
                        fontWeight: 500,
                        color: isDark ? 'rgba(255,255,255,0.88)' : 'rgba(17,24,39,0.88)',
                        lineHeight: 1.45,
                        wordBreak: 'break-word',
                    }}>
                        {t.message}
                    </p>
                ) : null}
            </div>

            {/* Bouton fermer */}
            <button
                onClick={() => onDismiss(t.id)}
                aria-label="Fermer"
                style={{
                    position: 'absolute',
                    top: 10,
                    right: 10,
                    width: 24,
                    height: 24,
                    borderRadius: 6,
                    border: 'none',
                    background: 'transparent',
                    cursor: 'pointer',
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    color: isDark ? 'rgba(255,255,255,0.35)' : 'rgba(0,0,0,0.3)',
                    transition: 'background 0.15s, color 0.15s',
                    padding: 0,
                }}
                onMouseEnter={e => {
                    e.currentTarget.style.background = isDark ? 'rgba(255,255,255,0.08)' : 'rgba(0,0,0,0.06)';
                    e.currentTarget.style.color = isDark ? 'rgba(255,255,255,0.7)' : 'rgba(0,0,0,0.6)';
                }}
                onMouseLeave={e => {
                    e.currentTarget.style.background = 'transparent';
                    e.currentTarget.style.color = isDark ? 'rgba(255,255,255,0.35)' : 'rgba(0,0,0,0.3)';
                }}
            >
                <svg width="12" height="12" viewBox="0 0 12 12" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round">
                    <line x1="1" y1="1" x2="11" y2="11" />
                    <line x1="11" y1="1" x2="1" y2="11" />
                </svg>
            </button>

            {/* Barre de progression */}
            <ProgressBar
                duration={t.duration}
                accent={cfg.accent}
                isPaused={paused}
                onComplete={() => onDismiss(t.id)}
            />
        </div>
    );
}

// ─── Conteneur principal ──────────────────────────────────────────────────────
export default function ToastContainer() {
    const [toasts, setToasts] = useState(activeToasts);
    const page = usePage();
    const flash = page?.props?.flash;
    const errors = page?.props?.errors;
    const lastFlash = useRef(null);
    const lastErrors = useRef(null);

    useEffect(() => {
        listeners.add(setToasts);
        return () => listeners.delete(setToasts);
    }, []);

    // Flash Inertia
    useEffect(() => {
        if (!flash) return;
        const sig = JSON.stringify({ s: flash.success, e: flash.error, w: flash.warning, i: flash.info });
        if (sig === lastFlash.current) return;
        lastFlash.current = sig;
        if (flash.success) toast.success(flash.success);
        if (flash.error)   toast.error(flash.error);
        if (flash.warning) toast.warning(flash.warning);
        if (flash.info)    toast.info(flash.info);
    }, [flash]);

    // Erreurs de validation
    useEffect(() => {
        if (!errors || Object.keys(errors).length === 0) return;
        const sig = JSON.stringify(errors);
        if (sig === lastErrors.current) return;
        lastErrors.current = sig;
        const key = Object.keys(errors)[0];
        if (typeof errors[key] === 'string') toast.error(errors[key], { title: 'Erreur de saisie' });
    }, [errors]);

    // Auto-loading pour les requêtes non-GET longues
    useEffect(() => {
        let timer = null;
        let autoId = null;
        const rmStart = router.on('start', (e) => {
            const method = e.detail?.visit?.method?.toLowerCase();
            if (method && method !== 'get') {
                timer = setTimeout(() => {
                    autoId = toast.loading('Veuillez patienter…', { title: 'Traitement en cours' });
                }, 450);
            }
        });
        const rmFinish = router.on('finish', () => {
            if (timer) { clearTimeout(timer); timer = null; }
            if (autoId) { toast.dismiss(autoId); autoId = null; }
        });
        return () => { rmStart(); rmFinish(); if (timer) clearTimeout(timer); };
    }, []);

    if (toasts.length === 0) return null;

    return (
        <>
            {/* Keyframe pour le spinner */}
            <style>{`
                @keyframes toast-spin { to { transform: rotate(360deg); } }
                @keyframes toast-slide-in {
                    from { opacity: 0; transform: translateY(16px) scale(0.96); }
                    to   { opacity: 1; transform: translateY(0)    scale(1);    }
                }
            `}</style>

            <aside
                aria-label="Notifications"
                style={{
                    position: 'fixed',
                    bottom: '24px',
                    right: '24px',
                    zIndex: 99999,
                    display: 'flex',
                    flexDirection: 'column-reverse',
                    gap: '10px',
                    pointerEvents: 'none',
                    width: '340px',
                    maxWidth: 'calc(100vw - 32px)',
                }}
            >
                {toasts.map((t) => (
                    <div
                        key={t.id}
                        style={{
                            animation: t.isClosing ? 'none' : 'toast-slide-in 0.32s cubic-bezier(0.34,1.56,0.64,1) both',
                        }}
                    >
                        <ToastCard t={t} onDismiss={(id) => toast.dismiss(id)} />
                    </div>
                ))}
            </aside>
        </>
    );
}
