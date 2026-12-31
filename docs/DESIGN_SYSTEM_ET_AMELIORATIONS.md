# CityUp — Design System & améliorations (version finale)

## Principe
Architecture MVC, routes, permissions, CSRF, validation serveur et CSP stricte **inchangées**.
Une couche d'amélioration a été ajoutée, chargée en dernier, sur le Front Office et le Back Office.

## Fichiers ajoutés
| Fichier | Rôle |
|---|---|
| `public/polish.css` | Design System : tokens (couleurs, rayons, ombres, mouvement), boutons, champs, cartes, toasts, loader, palette, dark mode, responsive, `prefers-reduced-motion`, impression |
| `public/js/polish-boot.js` | Marque le support JS avant le premier rendu et saute le loader après la 1re page de la session |
| `public/js/polish.js` | Loader, révélation au scroll, compteurs, transitions de page, toasts, ripple, état « chargement » des boutons, palette Ctrl+K, bouton retour en haut, tableaux scrollables |
| `app/Views/partials/loader.php` | Écran de chargement + lien « Aller au contenu » + barre de progression |
| `app/Views/partials/palette.php` | Recherche rapide (liens filtrés selon le rôle) |

## Fichiers modifiés
`front_layout.php`, `layout.php`, `front_head.php`, `head.php`, `front_scripts.php`, `scripts.php` (inclusion des nouveautés),
`home.php` + `HomeController.php` (nouvelle page d'accueil), `reviews.php` (suppression du JavaScript inline bloqué par la CSP),
`Installer.php` (données de démonstration).

## Nouvelles fonctionnalités
1. **Loading screen** une fois par session, minimum ~0,6 s, disparaît toujours (même sans JS).
2. **Recherche globale Ctrl+K** (ou `/`) : navigation rapide selon le rôle + recherche dans tout CityUp via le Smart Hub.
3. **Page d'accueil** : chiffres clés animés, événements à venir, grille des modules, avis les mieux notés, mobilité, appel à l'action (visiteurs).
4. **Notifications (toasts)** auto-masquées, avec barre de temps.
5. **Boutons** avec état de chargement (anti double-clic) et retour visuel.
6. **Accessibilité** : lien d'évitement, focus visible, `aria` sur les nouveaux composants, `prefers-reduced-motion`.
7. **Back Office** : en-tête collant, tables défilantes sur mobile, sélection de menu plus lisible.
8. **Données de démonstration** (une seule fois, base vide) : 8 commerces avec photos, 8 événements + réservations, avis approuvés.

## Corrections
- JavaScript inline bloqué par la CSP sur la page Avis (bouton « Retour ») → `data-history-back`.
- Débordement horizontal de l'en-tête admin sur mobile.
- Accueil et événements vides au premier lancement (aucune donnée de démonstration).

## Migration
Aucune migration SQL. `SCHEMA_VERSION` change, donc les données de démonstration sont créées au prochain accès **uniquement si les tables sont vides**.

## Tests exécutés
- 44 pages × 4 rôles (visiteur, user, moderator, admin) : aucune erreur 500, aucun message PHP, matrice des permissions conforme.
- Parcours : inscription, connexion, déconnexion, réservation (CSRF absent refusé), avis, portefeuille.
- Navigateur (Chromium) desktop 1440 px et mobile 390 px : aucune erreur console, dark mode, palette, loader.
Limites : paiements en ligne réels et envoi d'e-mails non testés (services externes).
