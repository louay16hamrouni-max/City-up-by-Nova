# Suivi 2 — Module Business
## Entités
Business (id, category_id, name, address, description, status) et Category / BusinessType (id, name, description). Une catégorie possède zéro ou plusieurs commerces. Chaque commerce possède exactement une catégorie.
## CRUD et jointure
Les deux CRUD sont accessibles au Back Office. Le Front Office permet de consulter et filtrer les commerces approuvés et leurs catégories. Jointure INNER JOIN businesses / business_categories sur category_id. LEFT JOIN pour compter les commerces par catégorie.
## Règles métiers simples
- Nom, adresse et description du commerce obligatoires et longueurs limitées (HTML et PHP).
- Catégorie existante et obligatoire. Nom de catégorie unique. Couple nom/adresse du commerce unique.
- Suppression d'une catégorie interdite si elle contient un commerce (clé étrangère).
- Accès à la gestion réservé aux administrateurs. Formulaires POST protégés par CSRF, requêtes préparées PDO.
## Règles métiers avancées
- Workflow de publication : pending, approved, rejected. Seuls les commerces approved apparaissent publiquement.
- Recherche par nom, adresse ou catégorie et filtrage par catégorie.
- Statistiques du nombre de commerces par catégorie et par statut.
## Tests manuels à réaliser sous XAMPP
1. Importer business.sql. Se connecter en administrateur.
2. Créer catégorie Restaurant et modifier sa description. Essayer de créer une catégorie identique : refus.
3. Créer un commerce avec cette catégorie, statut pending. Vérifier son absence en Front Office.
4. Modifier le commerce et passer son statut à approved. Vérifier affichage, recherche et filtre en Front Office.
5. Essayer de supprimer la catégorie utilisée : refus. Supprimer le commerce, puis la catégorie : succès.
6. Tester champs vides et accès Back Office avec un compte normal : refus.
7. Vérifier les statistiques après chaque modification.
## Git (à effectuer réellement)
Commits suggérés : add business schema and models ; implement business CRUD controller ; integrate business FO and BO views ; document business rules and tests. Mettre à jour GitHub Projects avec les tâches et résultats de tests réels.
