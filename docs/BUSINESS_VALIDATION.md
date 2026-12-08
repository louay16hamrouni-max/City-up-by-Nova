# CityUp — préparation de la validation individuelle (Business)

## Installation sans réinitialiser les données
1. Sauvegarder le dossier du projet et exporter la base `cityup` dans phpMyAdmin.
2. Copier les fichiers de cette version dans `C:\xampp\htdocs\CityUp_MVC_Avis` (conserver `.git` et les éventuels fichiers locaux de configuration).
3. Démarrer Apache et MySQL. Ouvrir `http://localhost/CityUp_MVC_Avis/index.php?page=businesses`.
4. L'installateur applique une migration additive : `owner_id` nullable pour les commerces et catégories, avec clés étrangères vers `users`. Les anciens commerces/catégories restent administrés par le BO. Aucun reset ni import de base vide nécessaire. Le compte MySQL doit avoir les droits ALTER/CREATE.
5. Se connecter puis Ctrl+F5. Pour tester les tarifs, créer une nouvelle réservation. Les anciennes réservations dont le prix n'a jamais été enregistré sont affichées comme telles, sans inventer de montant.

## Correspondance avec la grille (100 points)

| Critère | Points | Éléments à montrer |
|---|---:|---|
| 1.1 CRUD de deux entités avec jointures FO/BO | 15 | `Business`, `BusinessCategory`, `BusinessOwner`, `BusinessController`, vues `business_owner` et `business_admin`. Créer, lire, modifier et supprimer les deux entités. |
| 1.2 Fonctionnalités et règles métiers | 15 | Approbation admin, capacité, créneaux, file d'attente, notification, prix 15/10 DT, promotion, PDF et QR, carte, recommandations. |
| 1.3 Compréhension & architecture | 15 | MVC, routeur, PDO, jointures, validation et transaction. Expliquer réellement les méthodes. |
| 2.1 Validation PHP / JS | 10 | Formulaires `data-validate`, `validation.js`, `business-settings-validation.js`, `business-booking.js`; PHP dans contrôleurs et modèles; faire un essai sans JS. |
| 2.2 Template et ergonomie | 10 | Layout FO/BO partagé, formulaire par étapes, messages d'erreur, affichage mobile et thème à vérifier. |
| 2.3 Scénario de démo | 10 | Démonstration ci-dessous. |
| 3.1 Git/GitHub | 10 | Branche `business`, commits réellement poussés et visibles, preuve de collaboration. |
| 3.2 Project Board | 5 | Créer les issues et les ajouter au projet GitHub; modèle CSV fourni, non importé automatiquement. |
| 4.1 Usage de l'IA | 10 | Déclarer le niveau N1–N5 réel selon les définitions de l'enseignant; ne pas prétendre avoir écrit seul le code assisté. |

Le total détaillé est 100 points. Les sous-totaux des deux premiers axes imprimés dans la grille ne correspondent pas à la somme de leurs critères.

## Démonstration (6–8 minutes)
1. En FO, compte A : aller dans Businesses > My businesses & categories. Créer une catégorie de test, la modifier, créer un commerce de test lié à cette catégorie, le modifier. Montrer le nom de catégorie (jointure) et le statut Pending. Créer une catégorie temporaire non utilisée puis la supprimer; créer/supprimer un commerce temporaire sans réservation.
2. En BO, compte admin : modifier une catégorie, créer et supprimer une catégorie temporaire, créer et supprimer un commerce temporaire, approuver le commerce du compte A. Vérifier qu'il apparaît dans le catalogue public. Tester le refus de supprimer une catégorie liée.
3. Dans Settings, régler capacité 3, horaires 09:00–18:00, promotion 20 % active aujourd'hui et coordonnées valides si souhaité. Ne pas modifier un commerce de production pour la démo.
4. En FO avec compte A, réserver un créneau futur : 2 adultes + 1 enfant = 40 DT, réduction 8 DT, total 32 DT. Télécharger le PDF, montrer la référence et le QR. La réservation ne prélève aucun paiement réel.
5. Compte B : choisir le même créneau complet, demander 1 place via la liste d'attente. Compte A : annuler. Compte B : ouvrir My reservations, constater l'offre et la notification, puis confirmer. L'offre dure au maximum 30 minutes et est actualisée lors des actions/consultations prévues, ou par le script CLI planifié si configuré.
6. Montrer le dashboard admin et la carte, puis les recommandations (basées sur les réservations confirmées, pas sur une IA externe). Montrer la branche GitHub et le Project Board.

## Contrôles à exécuter réellement sur XAMPP

| Cas | Résultat attendu |
|---|---|
| Nom vide / espaces / description trop longue | Refus JS et PHP |
| JS désactivé, formulaire incomplet | Refus PHP |
| Catégorie inexistante ou appartenant à un autre utilisateur | Refus PHP |
| Compte B tente d'éditer/supprimer l'ID du compte A | Refus d'accès à la donnée |
| Catégorie avec commerces | Suppression refusée |
| Modification FO d'un commerce sans réservation future | Statut Pending, revalidation admin |
| Suppression d'un commerce avec historique de réservation | Refus pour conserver l'historique |
| Date passée / heure hors horaires / capacité dépassée | Refus serveur |
| Deux réservations identiques pour le même user | Refus de doublon |
| Deux comptes réservent le dernier créneau simultanément | Pas de surréservation; file d'attente si autorisée |
| Quantités négatives ou prix falsifié dans POST | Quantités invalides refusées; total recalculé serveur |
| Promotion 20 %, 2 adultes + 1 enfant | 32.000 DT dans PDF et historique |
| Ancienne réservation sans tarif enregistré | Message explicite, aucun prix inventé |
| Session admin / user inactive | Expire après 15 / 30 minutes |
| Navigateur mobile + dark mode | Lisibilité et absence de débordement |

## Explication orale en tounsi

« Ena responsable 3al module Business. 3andi deux entités : Business et Catégorie. Kol business marbout b catégorie via clé étrangère `category_id`. Fil FO, l'utilisateur ynajem ya3mel CRUD ken lel commerces w catégories mte3ou; fel BO, l'admin ygérer les données w yvalidi les commerces. El Model yet3amel m3a MySQL, el Controller yverifi requête w ytabba9 logique métier, wel View taffichi résultat. Sta3malt PDO w requêtes préparées bech les valeurs ma ywalliwch code SQL. El réservation tet7seb côté serveur, w transaction avec FOR UPDATE tlocki commerce 9bal contrôle de capacité bech deux clients ma ye5dhouche nafs blassa. Ken complet, fama waiting list. Adult 15 DT, enfant 10 DT, wel promotion tet7seb automatiquement. El prix yet3awed yet7seb fel PHP, moch juste JavaScript. El QR fih référence réservation, moch preuve de paiement. »

Questions possibles :
- Pourquoi `INNER JOIN` ? Récupérer le commerce avec sa catégorie liée. `LEFT JOIN` dans le listing des catégories permet de conserver les catégories sans commerce.
- Pourquoi `owner_id` ? Limiter les mutations FO aux données du compte connecté; ne jamais faire confiance à un owner envoyé dans POST.
- Pourquoi `pending` ? Le propriétaire ne peut pas publier sans modération admin.
- Pourquoi deux validations ? JS = feedback immédiat; PHP = contrôle incontournable côté serveur.
- Pourquoi CSRF ? Empêcher une autre page de provoquer des actions POST au nom de l'utilisateur connecté.
- Pourquoi transaction ? Vérification et enregistrement sont atomiques sous verrou du commerce.
- Pourquoi stocker en millimes ? Calculs entiers exacts pour le prix en TND.
- QR Code : contient la référence CU-ID, à présenter à l'arrivée; pas un paiement ni un scanner de validation intégré.
- Recommandation : score par catégorie à partir de l'historique des réservations confirmées.

## IA — déclaration à personnaliser honnêtement

J'ai utilisé une IA générative pour proposer et modifier des parties du code, améliorer les formulaires, diagnostiquer les erreurs et préparer des cas de test. Mon niveau N1–N5 doit correspondre à la définition officielle et à mon utilisation réelle. Je dois expliquer les fichiers et démontrer les vérifications que j'ai personnellement réalisées. Je ne présente pas les résultats non testés comme validés. Exemples de recul critique : distinguer une réservation d'un paiement, ne pas inventer le tarif des réservations historiques, vérifier les autorisations côté serveur et la capacité en cas de concurrence. Les tests CLI fournis n'attestent pas du fonctionnement complet sous MySQL.

## GitHub — instructions

Depuis le dossier existant (avec `.git`), vérifier `git status`, `git remote -v`, `git branch --show-current`. Ne pas écraser les changements des autres membres. Passer sur `business` avec `git switch business` (si la branche n'existe pas localement, `git fetch origin` puis `git switch --track origin/business`). Si elle n'existe pas sur le serveur non plus, `git switch -c business` à partir de la branche convenue avec l'équipe. Copier les fichiers de ce ZIP après avoir vérifié la branche. Examiner `git diff`. Ajouter seulement les fichiers Business et les changements communs convenus avec l'équipe. Exemples de commandes à adapter selon `git status` :

```bash
git add app/Models/BusinessOwner.php app/Models/Business.php app/Models/BusinessCategory.php app/Controllers/BusinessController.php app/Views/pages/business_owner.php app/Views/pages/businesses.php app/Core/Installer.php app/routes.php database/modules/01_business.sql
git commit -m "feat(business): add owner-scoped front office CRUD"
git add app/Views/pages/business_admin.php app/Views/pages/business_settings.php app/Models/BusinessAdvanced.php public/js/business-settings-validation.js public/js/validation.js app/Services/BusinessTicket.php app/Views/pages/business_bookings.php
git commit -m "fix(business): validate forms and improve ticket pricing"
git add docs/BUSINESS_VALIDATION.md docs/business_project_board.csv scripts/business_validation_test.php docs/BUSINESS_TEST_RESULTS.txt
git commit -m "test(business): add validation smoke tests and demo checklist"
git push -u origin business
```

Si la branche n'a pas encore les versions antérieures de réservation/pricing, examiner `git status` et inclure également les fichiers Business manquants après comparaison avec l'équipe (ex. business-booking.js, business-booking.css, BusinessAdvancedController.php, business_detail.php et 03_business_advanced.sql). Ne pas forcer le push. Ne pas committer les mots de passe personnels, fichiers locaux ou sauvegardes SQL contenant des données. Modifier les identifiants de démonstration par défaut avant un déploiement réel.

Dans GitHub > Projects, ouvrir le tableau de l'équipe ou créer un Board si nécessaire. Créer les issues du CSV, assigner les tâches réellement effectuées, ajouter au projet et définir leur statut réel. Les tests sur XAMPP restent à faire avant de déplacer ces tâches dans Done. Les commits et le Project Board ne sont pas créés à distance par ce ZIP.

## Tests fournis

Dans un terminal du projet : `php scripts/business_validation_test.php` (ou `C:\xampp\php\php.exe scripts/business_validation_test.php`). Ce test sans base vérifie calculs, promotion, contenu PDF, dimensions de la matrice QR, sélection d'une donnée déjà filtrée et accès déclaré par les routes. Pour tester sur une base réelle, exécuter le scénario et les cas ci-dessus.
