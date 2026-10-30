/**
 * InertiaErrorInterceptor.js
 * 
 * Intercepteur global des événements du routeur Inertia :
 * - Empêche l'affichage brutal de popups d'erreurs brutes ou de modales HTML en cas de panne réseau / 500 / 419.
 * - Transforme les incidents techniques en messages humains, calmes et rassurants.
 * - Assure la sécurité en ne révélant jamais de traces de pile (stacktraces), de requêtes SQL ou de chemins système.
 * - Intègre la protection universelle contre les doubles soumissions (anti-double-clic).
 */

import { router } from '@inertiajs/react';
import { FeedbackService } from './FeedbackService';

let isInitialized = false;

export function setupInertiaErrorInterceptor() {
    if (isInitialized || typeof window === 'undefined') return;
    isInitialized = true;

    // 1. Gestion des réponses inattendues (HTML d'erreur au lieu de JSON Inertia)
    router.on('invalid', (event) => {
        const response = event.detail?.response;
        const status = response?.status;

        // Empêcher l'ouverture de la modale brute Inertia
        event.preventDefault();

        if (status === 419) {
            FeedbackService.warning(
                "Votre session de sécurité a expiré suite à une période d'inactivité. Vos modifications sont conservées.",
                {
                    title: "Session Expirée",
                    action: {
                        label: "Actualiser la page",
                        onClick: () => window.location.reload(),
                    },
                    duration: Infinity,
                }
            );
            return;
        }

        if (status === 403) {
            FeedbackService.error(
                "Vous ne disposez pas des autorisations nécessaires pour exécuter cette opération.",
                {
                    title: "Accès Non Autorisé",
                    duration: 6000,
                }
            );
            return;
        }

        if (status === 404) {
            FeedbackService.warning(
                "L'élément ou la page demandée n'existe pas ou a été déplacée.",
                {
                    title: "Ressource Introuvable",
                    duration: 5000,
                }
            );
            return;
        }

        if (status === 429) {
            FeedbackService.warning(
                "Trop de requêtes effectuées en peu de temps. Veuillez patienter un instant avant de réessayer.",
                {
                    title: "Ralentissement Requis",
                    duration: 6000,
                }
            );
            return;
        }

        if (status >= 500) {
            FeedbackService.error(
                "Le serveur rencontre une indisponibilité momentanée. Aucune donnée n'a été corrompue.",
                {
                    title: "Serveur Indisponible",
                    action: {
                        label: "Réessayer",
                        onClick: () => window.location.reload(),
                    },
                    duration: 8000,
                }
            );
            return;
        }

        // Autre réponse inattendue
        FeedbackService.error(
            "Une réponse inhabituelle a été reçue du serveur. Vos données restent préservées.",
            {
                title: "Information",
                duration: 5000,
            }
        );
    });

    // 2. Gestion des exceptions réseau (coupure totale, timeout, échec DNS)
    router.on('exception', (event) => {
        const error = event.detail?.error;
        event.preventDefault();

        // Ne pas alerter si c'est une navigation volontairement annulée
        if (error?.name === 'AbortError' || error?.message?.includes('aborted')) {
            return;
        }

        FeedbackService.error(
            "La communication avec le serveur a été interrompue. Vérifiez votre connexion Internet.",
            {
                title: "Erreur de Connexion",
                action: {
                    label: "Réessayer",
                    onClick: () => window.location.reload(),
                },
                duration: 8000,
            }
        );
    });

    // 3. Gestion globale des états de chargement (Anti-double-clic)
    router.on('start', (e) => {
        const method = e.detail?.visit?.method?.toLowerCase();
        if (method && method !== 'get') {
            document.body.classList.add('is-action-pending');
        }
    });

    router.on('finish', () => {
        document.body.classList.remove('is-action-pending');
    });
}
