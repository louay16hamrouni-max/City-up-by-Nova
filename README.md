# CityUp — Smart City Platform (PHP MVC)

Plateforme web « ville intelligente » : gestion complète des **utilisateurs** (CRUD, rôles, autorisations, sécurité des sessions) et module **Avis & Évaluations** (deux entités liées par jointure), avec **Front Office** et **Back Office**.

- PHP 8+, architecture **MVC**, **POO**, accès base de données **PDO** obligatoire (requêtes préparées partout)
- MySQL / MariaDB (XAMPP)
- Aucune dépendance externe (polices et icônes sont embarquées, pas de CDN)

## 1. Installation (XAMPP) — zéro configuration

1. Copier le dossier `CityUp_MVC_Avis` dans `C:\xampp\htdocs\`.
2. Lancer **Apache** et **MySQL** depuis le panneau XAMPP.
3. Ouvrir : **http://localhost/CityUp_MVC_Avis/**

Au premier accès, l'application (classe `Installer`) :
- crée la base `cityup` si elle n'existe pas ;
- crée toutes les tables (script idempotent `database/cityup.sql`) ;
- met à niveau une ancienne table `users` (ajout de `role`, `status`, `last_login_at`…) sans perdre les données ;
- crée 3 comptes de démonstration si aucun utilisateur n'existe.

### Configuration (si nécessaire)
Valeurs par défaut XAMPP : hôte `127.0.0.1`, port `3306`, base `cityup`, utilisateur `root`, mot de passe vide.
Modifier `config/config.php` ou définir les variables d'environnement `CITYUP_DB_HOST`, `CITYUP_DB_PORT`, `CITYUP_DB_NAME`, `CITYUP_DB_USER`, `CITYUP_DB_PASSWORD`.
Import manuel possible : phpMyAdmin → importer `database/cityup.sql`.

### Comptes de démonstration (à changer !)
| Rôle | Email | Mot de passe |
|---|---|---|
| admin | admin@cityup.local | Admin@12345 |
| moderator | moderator@cityup.local | Moderator@12345 |
| user | user@cityup.local | User@12345 |

(Affichés sur la page de connexion uniquement en local, tant que le mot de passe par défaut est utilisé.)

### Mot de passe oublié par Gmail (optionnel)
Copier `config/gmail.local.example.php` en `config/gmail.local.php` et renseigner l'adresse Gmail + mot de passe d'application. Ce fichier est ignoré par Git. Sans cela, en local, le lien de réinitialisation s'affiche directement à l'écran.

## 2. Fonctionnalités

### Gestion des utilisateurs (Back Office, admin)
- CRUD complet : liste (recherche, filtres rôle/statut, pagination), détail, création, modification, suppression
- Gestion des rôles (`user`, `moderator`, `admin`) et blocage / déblocage de comptes
- Journal d'activité (audit log)
- Règles métier : impossible de supprimer/bloquer/rétrograder le dernier admin ; un admin ne peut pas se supprimer ou se bloquer lui-même

### Front Office (visiteur / utilisateur)
- Inscription, connexion, déconnexion, mot de passe oublié / réinitialisation
- Mon compte, modification du profil (changement de mot de passe), suppression de mon compte
- Préférences, favoris (CRUD), suggestions
- Avis & Évaluations : consultation publique, publication/modification/suppression de ses propres avis

### Avis & Évaluations (2 entités liées)
`users` ⟵ `reviews` ⟶ `review_targets` (jointures, clés étrangères, `UNIQUE(user_id, target_id)`, `CHECK rating 1–5`).
- Règles simples : note 1–5, commentaire 10–1200 caractères, un avis par utilisateur et par lieu
- Règles avancées : modération (en attente → approuvé / refusé), moyennes calculées sur les avis approuvés uniquement, classement pondéré bayésien (évite qu'un seul 5★ batte un lieu très bien noté), toute modification repasse en modération
- Note par étoiles interactives (5 étoiles vides qui deviennent dorées au survol et au clic, avec message d'aide), étoiles dorées partielles pour les moyennes
- Signalement : un utilisateur peut signaler l'avis d'un autre (motif au choix, un signalement par personne, jamais son propre avis) ; à 3 signalements l'avis repasse automatiquement en modération
- Back Office : modération (admin + modérateur) avec filtre « reported » et compteur de signalements, CRUD des destinations (suppression réservée à l'admin)

## 3. Rôles et autorisations

| Page / action | Visiteur | user | moderator | admin |
|---|:-:|:-:|:-:|:-:|
| Accueil, modules, avis publics | ✔ | ✔ | ✔ | ✔ |
| Compte, profil, favoris, écrire un avis | ✖ | ✔ | ✔ | ✔ |
| Dashboard, modération, destinations | ✖ | ✖ | ✔ | ✔ |
| Gestion utilisateurs, journal, suppression de destination | ✖ | ✖ | ✖ | ✔ |

Les droits sont déclarés dans une **table de routes centrale** (`app/routes.php`) et appliqués par le `Router` avant tout contrôleur (réponses 403 / 404 / 405). Le rôle est relu en base à chaque requête.

## 4. Sécurité (atelier « Sessions et Sécurité PHP »)
- `password_hash` / `password_verify`, message de connexion générique, temps de réponse constant
- `session_regenerate_id(true)` après connexion ; cookies `HttpOnly`, `SameSite=Lax`, `Secure` en HTTPS ; `use_strict_mode`, `use_only_cookies`
- Expiration de session après 30 min d'inactivité ; déconnexion en POST + CSRF
- Jetons CSRF sur tous les formulaires POST ; échappement systématique (`h()`)
- Anti brute-force : 5 échecs / 15 min par email (+ limite par IP)
- En-têtes : CSP stricte (aucun JS inline), X-Frame-Options, nosniff, Referrer-Policy, no-store
- `.htaccess` : interdit l'accès direct à `app/`, `config/`, `database/`, `storage/`, `docs/`

## 5. Validation des formulaires
Double validation : côté serveur (classe `Validator`) et côté client (`public/js/validation.js`, attributs `data-validate`, indicateur de force du mot de passe, confirmation).

## 6. Architecture
```
index.php            contrôleur frontal (?page=...)
config/              configuration + classe Database (PDO singleton)
app/routes.php       table des routes + politique d'accès
app/Core/            Router, Validator, Audit, Installer
app/Models/          UserModel, TargetModel, ReviewModel (attributs privés, getters/setters, sans SQL)
app/Controllers/     Auth, User, UserAdmin, Review, ReviewAdmin, Home, Module, PasswordReset
app/Services/        GmailResetMailer
app/Views/           pages + partials (front et back office)
database/cityup.sql  schéma complet
database/modules/    scripts SQL supplémentaires par module
public/              CSS (dont theme.css : étoiles et animations), JS, polices, icônes
docs/historique/     anciens README
```

## 7. Base de données
Tables : `users`, `user_preferences`, `favorites`, `password_resets`, `review_targets`, `reviews`, `review_reports`, `login_attempts`, `audit_log`.

Chaque membre de l'équipe peut ajouter ses propres tables dans `database/modules/*.sql` : ces fichiers sont exécutés automatiquement après `cityup.sql` (utiliser `CREATE TABLE IF NOT EXISTS`, une instruction par `;`, pas de point-virgule dans les textes).

## 8. Remarque
Les éléments liés à Git / GitHub / Project Board ne sont pas inclus dans cette version.


## Business module
The installer creates tables from database/modules/01_business.sql and 02_business_registrations.sql automatically. Start Apache and MySQL. Admin: index.php?page=business-admin. Create a category, then a business with approved status. Public: index.php?page=businesses. Existing local Gmail configuration is not included; restore your local configuration from your original copy if needed. Cinema is not included in this integration.

## Business avancé
Voir [installation et scénarios de test](docs/BUSINESS_ADVANCED.md).

## Integrated modules (27 December 2026)

This package keeps the main CityUp project as its base (including its payment and shopping-mall video features) and integrates:

- **Events & Activities:** event and activity management, reservations, saved events, tickets, calendar export, and administration.
- **Advanced Reviews:** anonymous reviews, review photos, helpful votes, official replies, moderation flags, and review reputation/ranking support.

The application installer runs the SQL files in `database/modules/` and upgrades the `reviews.is_anonymous` column automatically. Make sure the database user configured in `config/database.php` has permission to create and alter tables.

The new public pages are available at `index.php?page=events` and `index.php?page=reviews`; the Events & Activities and Reviews & Moderation tools are available from the back office for authorized roles.

### Important database note — Events & Activities
The Events module stores its bookings in `activity_reservations`. The legacy `reservations` table belongs to the existing seances/booking feature and must not be reused or renamed. For an existing `cityup` database, import `database/repair_event_reservations.sql` once in phpMyAdmin (select `cityup` first). This creates the new table without deleting or modifying existing records. New installations use the corrected `database/modules/events.sql` automatically.


## Event venue location fields

Import `database/migrations/20261227_add_event_location.sql` once into the existing `cityup` database. Then edit each event and enter its full street address. Latitude and longitude are optional, but enter both to show an embedded map and exact directions on the event details page. Existing events are backfilled with their current venue and city text.


## Design System & améliorations
Voir `docs/DESIGN_SYSTEM_ET_AMELIORATIONS.md` : loader, recherche Ctrl+K, nouvelle page d'accueil, toasts, dark mode harmonisé, responsive et accessibilité.
