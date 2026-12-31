# Module Smart Mobility & Transport Management

## Installation
1. Importer `database/schema.sql`, puis **`database/mobility_module.sql`** (tables + données d'exemple fictives), puis **`database/mobility_features.sql`** (favoris, avis, alertes).
2. Lancer le projet (`php -S localhost:8000`) et ouvrir `index.php?page=mobility`.

## Pages
| Page | Accès | Rôle |
|---|---|---|
| `mobility` | public | Recherche (départ, arrivée, mode), comparaison des tarifs (Cheapest / Fastest), horaires, réservation |
| `mobility-parking` | public | Places disponibles et tarif horaire des parkings |
| `mobility-bookings` | connecté | Mes réservations, annulation |
| `mobility-route&id=N` | public | Détail d'un trajet : alertes, horaires, avis des voyageurs |
| `mobility-favorites` | connecté | Trajets favoris (bouton cœur sur chaque trajet) |
| `mobility-booking-edit&id=N` | connecté | Modifier la date / le nombre de places d'une réservation à venir |
| `mobility-ticket&id=N` | connecté | Billet imprimable avec référence `CU-000123` |
| `mobility-admin` | admin | CRUD transports / trajets / horaires / parkings / **alertes**, gestion des réservations, **modération des avis**, **statistiques** |
| `mobility-export` | admin | Export CSV de toutes les réservations |

## Modèle de données
`transports` 1—* `transport_routes` 1—* `transportations` (départs) 1—* `mobility_bookings` *—1 `users`  ·  `parkings` (indépendant).

## Fonctionnalités avancées
- **Modifier une réservation** : nouvelle date et/ou nombre de places, capacité revérifiée (en excluant ses propres places si la date ne change pas), total recalculé.
- **Billet imprimable** : référence, trajet, passager, total ; styles d'impression dédiés.
- **Favoris** : bascule ajout/retrait, page dédiée.
- **Avis & notes** : 1 avis par utilisateur et par trajet (modifiable), uniquement après un voyage effectué (date passée ou statut *completed*) ; moyenne affichée sur les cartes ; tri « Best rated » ; modération admin.
- **Alertes de service** : générales ou par ligne, niveaux info / warning / critical, affichées sur les pages front ; l'admin les active ou les résout.
- **Statistiques admin** : réservations par statut, chiffre d'affaires et places par ligne, note moyenne ; export CSV (cellules protégées contre l'injection de formules).

## Règles métier
- Réservation : date entre aujourd'hui et +90 jours, 1 à 8 places, jour de circulation respecté (quotidien / lun–ven / week-end), capacité vérifiée dans une transaction avec verrou (`FOR UPDATE`) pour éviter la sur-réservation.
- Prix total = tarif du trajet × places. Annulation possible seulement pour une réservation confirmée à venir.
- Sécurité : requêtes préparées, jeton CSRF sur tous les POST, contrôle du rôle admin côté serveur, échappement `h()` en sortie.
