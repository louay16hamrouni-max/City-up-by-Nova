# Préparation orale — Events & Activities

**Q1. Quelles entités et quelle relation ?** Event 1→N Activity, Activity 1→N Reservation, User 1→N Reservation. Event ⋈ Activity est la jointure du CRUD ; `COUNT/SUM` sur les réservations donnent places prises et taux de remplissage (`EventService::EVENT_AGG`).

**Q2. Comment évitez-vous le surbooking ?** Dans `ReservationService::reserve()` : transaction, `SELECT … FOR UPDATE` sur la ligne `activities`, calcul des places restantes, puis insertion. Deux requêtes concurrentes sont sérialisées.

**Q3. Comment fonctionne la liste d'attente ?** Statut `waitlisted`, ordre par `id` (FIFO). `promoteWaitlist()` est appelé après une annulation ou une hausse de capacité ; il confirme tant que les places suffisent et qu'il n'y a pas de chevauchement. Un nouvel arrivant passe derrière la file même s'il reste 1 place (équité).

**Q4. Détection de chevauchement ?** `a.starts_at < :fin AND a.ends_at > :debut` sur les réservations actives de l'utilisateur ; fin = début est autorisé.

**Q5. Où est la validation ?** JS (`validation.js`, `data-*`) pour l'ergonomie ; PHP (`validateEvent`, `validateActivity`, `reserve`) pour la sécurité. Tests : `tests/test_events.py`, 161 contrôles.

**Q6. Sécurité de l'upload ?** `getimagesize` (type réel, pas l'extension), liste blanche jpg/png/webp, 2 Mo, dimensions max, nom aléatoire, `.htaccess` qui interdit PHP dans le dossier, suppression de l'ancien fichier.

**Q7. Pourquoi pas de paiement ?** Le paiement relève du module Premium/Finance d'un autre membre ; ici le montant est « à payer sur place » (`total_price` stocké). L'intégration se ferait en liant `reservations` à un `payment_id`.

**Q8. Pourquoi une entité Reservation ici et pas dans Premium ?** Elle appartient au périmètre Events & Activities (Event, Activity, Reservation) de la répartition d'équipe.

**Q9. Qu'est-ce que le ticket/QR ?** Le code unique est la preuve ; le motif graphique est décoratif (le staff saisit/valide le code). Un vrai QR serait une amélioration.

**Q10. Rôles ?** `moderator` et `admin` gèrent événements, activités, réservations ; seul `admin` supprime (`routes.php`, `Router::dispatch`).
