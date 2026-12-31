# Module « Events & Activities » — Modèle et règles métier (Chiraz)

## 1. Entités et relations
```
users 1 ──< reservations >── 1 activities >── 1 events
users 1 ──< event_saves  >── 1 events            (favoris, clé primaire composée)
```
| Table | Rôle | Clés / contraintes |
|---|---|---|
| `events` | Événement (titre, catégorie, lieu, dates, couverture, statut `draft/published/cancelled`, `featured`) | FK `created_by → users` (SET NULL) |
| `activities` | Séance d'un événement (horaire, capacité, prix, max/réservation, statut `open/closed/cancelled`) | FK `event_id → events` (CASCADE) |
| `reservations` | Réservation d'un utilisateur sur une activité (places, total, statut, code ticket unique) | FK `user_id → users`, `activity_id → activities` (CASCADE), `code UNIQUE` |
| `event_saves` | Favoris | PK `(user_id, event_id)` |

**Jointure principale (CRUD de deux entités liées)** : Event (1) → Activity (N). Les réservations ajoutent la jointure à trois niveaux `reservations ⋈ activities ⋈ events ⋈ users`.

## 2. CRUD
| Entité | Front Office | Back Office |
|---|---|---|
| Event | liste (recherche, catégorie, période, tri, gratuit, favoris, pagination) + détail | créer, modifier (+ couverture), annuler, supprimer (admin) |
| Activity | affichage et réservation sur la page de l'événement | créer, modifier, fermer/annuler, supprimer (admin) |
| Reservation | réserver, voir « Mes réservations », ticket, annuler | bureau de réservations : check-in, no-show, annulation, export CSV |

## 3. Règles métier (toutes côté serveur, dans `ReservationService`)
1. Événement `published` et activité `open` uniquement ; pas de réservation sur une activité déjà commencée.
2. Places : 1 à `max_per_booking`. Une seule réservation active par utilisateur et par activité.
3. **Capacité + liste d'attente** : si plus assez de places (ou si une file existe déjà) la réservation passe en `waitlisted` (FIFO). Quand une place se libère (annulation, augmentation de capacité) `promoteWaitlist()` confirme automatiquement les suivants.
4. **Chevauchement** : impossible de réserver deux activités dont les horaires se recouvrent (fin = début autorisé).
5. **Délai d'annulation** : l'utilisateur annule jusqu'à 2 h avant le début (configurable) ; le staff peut toujours annuler.
6. **Anti-spam** : 5 réservations maximum par 10 minutes et 8 réservations à venir maximum par utilisateur.
7. Capacité jamais inférieure aux places déjà réservées ; activité obligatoirement dans les dates de l'événement ; un événement annulé annule toutes ses réservations et ne peut pas être rouvert ; un événement ou une activité avec réservations actives ne peut pas être supprimé.
8. Check-in : ouvert 2 h avant le début jusqu'à la fin, une seule fois ; no-show seulement après la fin.
9. Transaction + `SELECT … FOR UPDATE` sur l'activité : deux utilisateurs simultanés ne peuvent pas dépasser la capacité.

## 4. Fonctionnalités avancées
Ticket électronique (code unique `CU-XXXXXXXXXX`, impression), export calendrier `.ics` avec alarme, bandeau de rappel (< 48 h) avec compte à rebours, favoris, événements à la une, jauge de remplissage et badges « Almost full / Sold out / Live », upload de couverture sécurisé (finfo/getimagesize, nom aléatoire, 2 Mo, `.htaccess` anti-PHP), tableau de bord analytique (KPI, courbe 14 jours, répartition par catégorie, top événements, activités presque pleines), export CSV protégé contre l'injection de formules, journal d'audit.

## 5. Validation
- **JS** (`public/js/validation.js` étendu : `data-after`, `data-min/max`, `data-lte`, fichier image) — messages en direct, bloque l'envoi.
- **PHP** (`EventService::validateEvent / validateActivity`, `ReservationService`) — toutes les règles sont revérifiées, le HTML5 seul n'est jamais suffisant.

## 6. Sécurité
CSRF sur tous les POST, rôles par route (`routes.php`), échappement `h()`, requêtes préparées PDO, CSP stricte sans JS inline, un utilisateur ne voit que ses tickets (404 sinon).
