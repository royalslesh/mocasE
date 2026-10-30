/**
 * FeedbackService.js — Système centralisé de feedback & notifications pour mocasE
 * 
 * Principes clés :
 * 1. Discret, non-bloquant et respectueux de la concentration de l'utilisateur.
 * 2. Déduplication intelligente des messages identiques (anti-spam / anti-flood).
 * 3. Hiérarchie par priorité (les erreurs critiques ne sont pas écrasées par de simples infos).
 * 4. Support complet des actions contextuelles (bouton "Réessayer", "Voir les détails").
 * 5. Accessibilité native (WAI-ARIA live regions, navigation clavier, support reduced-motion).
 */

const listeners = new Set();
let activeNotifications = [];
let recentSignatures = new Map(); // signature -> timestamp (pour déduplication sous 4s)

const DEDUPLICATION_WINDOW_MS = 4000;
const MAX_CONCURRENT_NOTIFICATIONS = 3;

/**
 * Calcul d'une empreinte unique pour dédupliquer les messages identiques
 */
function getSignature(type, title, message) {
    return `${type}:${title || ''}:${message || ''}`.trim().toLowerCase();
}

/**
 * Nettoyage des anciennes empreintes
 */
function cleanSignatures() {
    const now = Date.now();
    for (const [sig, timestamp] of recentSignatures.entries()) {
        if (now - timestamp > DEDUPLICATION_WINDOW_MS) {
            recentSignatures.delete(sig);
        }
    }
}

/**
 * Notification des abonnés (composant ToastContainer / UI)
 */
function broadcast() {
    const list = [...activeNotifications];
    listeners.forEach((fn) => {
        try {
            fn(list);
        } catch (e) {
            console.error('Erreur listener notification:', e);
        }
    });
}

export const FeedbackService = {
    /**
     * S'abonner aux changements de la liste de notifications
     */
    subscribe(callback) {
        listeners.add(callback);
        callback([...activeNotifications]);
        return () => listeners.delete(callback);
    },

    /**
     * Afficher une notification générique
     */
    show(options) {
        if (!options || (!options.message && !options.title)) return null;

        cleanSignatures();

        const type = options.type || 'info';
        const title = options.title || this.getDefaultTitle(type);
        const message = options.message || '';
        const sig = getSignature(type, title, message);

        // Déduplication : si une notification identique a été émise il y a moins de 4 secondes
        const now = Date.now();
        if (recentSignatures.has(sig) && !options.force) {
            // Mettre à jour l'existante plutôt que de créer un clone
            const existing = activeNotifications.find((n) => n.signature === sig);
            if (existing) {
                existing.updatedAt = now;
                broadcast();
                return existing.id;
            }
        }
        recentSignatures.set(sig, now);

        // Durées adaptées au type d'événement
        let duration = options.duration;
        if (duration === undefined) {
            switch (type) {
                case 'success':
                    duration = 3800; // 3.8s : rapide et discret
                    break;
                case 'info':
                    duration = 4500;
                    break;
                case 'warning':
                    duration = 6000; // Temps pour comprendre
                    break;
                case 'error':
                    // Erreur avec action = persistant jusqu'à clic, sinon 7 secondes
                    duration = options.action ? Infinity : 7000;
                    break;
                case 'loading':
                    duration = Infinity;
                    break;
                default:
                    duration = 4000;
            }
        }

        const id = options.id || `fb-${Date.now()}-${Math.random().toString(36).slice(2, 7)}`;

        const notification = {
            id,
            signature: sig,
            type,
            title,
            message,
            duration,
            action: options.action || null, // { label: string, onClick: () => void }
            isClosing: false,
            createdAt: now,
            updatedAt: now,
            priority: type === 'error' ? 3 : type === 'warning' ? 2 : 1,
        };

        // Remplacement si id existant
        const existingIndex = activeNotifications.findIndex((n) => n.id === id);
        if (existingIndex !== -1) {
            activeNotifications = activeNotifications.map((n, i) =>
                i === existingIndex ? { ...n, ...notification, isClosing: false } : n
            );
        } else {
            // Limiter le nombre de toasts concurrents en gardant les plus prioritaires
            const nextList = [...activeNotifications, notification];
            if (nextList.length > MAX_CONCURRENT_NOTIFICATIONS) {
                // Trouver la notification la moins prioritaire et la plus ancienne
                const minPriority = Math.min(...nextList.map((n) => n.priority));
                const dropIdx = nextList.findIndex((n) => n.priority === minPriority);
                if (dropIdx !== -1) {
                    nextList.splice(dropIdx, 1);
                }
            }
            activeNotifications = nextList;
        }

        broadcast();
        return id;
    },

    /**
     * Raccourcis sémantiques
     */
    success(message, opts = {}) {
        return this.show({ ...opts, type: 'success', message });
    },

    error(message, opts = {}) {
        return this.show({ ...opts, type: 'error', message });
    },

    warning(message, opts = {}) {
        return this.show({ ...opts, type: 'warning', message });
    },

    info(message, opts = {}) {
        return this.show({ ...opts, type: 'info', message });
    },

    loading(message, opts = {}) {
        return this.show({ ...opts, type: 'loading', message });
    },

    /**
     * Accompagnement d'une promesse asynchrone avec retour de chargement -> succès/échec
     */
    async promise(promFn, { loading = 'Traitement en cours...', success = 'Opération terminée avec succès.', error = 'Impossible de terminer l’opération.' } = {}) {
        const id = this.loading(loading);
        try {
            const result = typeof promFn === 'function' ? await promFn() : await promFn;
            this.show({
                id,
                type: 'success',
                message: typeof success === 'function' ? success(result) : success,
                duration: 3800,
            });
            return result;
        } catch (err) {
            const errorMsg = typeof error === 'function'
                ? error(err)
                : err?.response?.data?.message || err?.message || error;

            this.show({
                id,
                type: 'error',
                message: errorMsg,
                duration: 7000,
            });
            throw err;
        }
    },

    /**
     * Fermer une notification avec animation fluide de sortie
     */
    dismiss(id) {
        if (!id) {
            // Tout fermer
            activeNotifications = activeNotifications.map((n) => ({ ...n, isClosing: true }));
            broadcast();
            setTimeout(() => {
                activeNotifications = [];
                broadcast();
            }, 250);
            return;
        }

        activeNotifications = activeNotifications.map((n) =>
            n.id === id ? { ...n, isClosing: true } : n
        );
        broadcast();

        setTimeout(() => {
            activeNotifications = activeNotifications.filter((n) => n.id !== id);
            broadcast();
        }, 250);
    },

    /**
     * Supprimer immédiatement toutes les notifications sans animation
     */
    clear() {
        activeNotifications = [];
        broadcast();
    },

    getDefaultTitle(type) {
        switch (type) {
            case 'success': return 'Succès';
            case 'error': return 'Erreur';
            case 'warning': return 'Attention';
            case 'loading': return 'Traitement';
            case 'info':
            default:
                return 'Information';
        }
    }
};

// Alias global pour rétrocompatibilité
if (typeof window !== 'undefined') {
    window.feedback = FeedbackService;
    window.toast = FeedbackService;
}

export const feedback = FeedbackService;
export const toast = FeedbackService;
export default FeedbackService;
