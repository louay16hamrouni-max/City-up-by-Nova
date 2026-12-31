# Scénario de démonstration (≈ 6 min) — Events & Activities

Comptes : `user@cityup.local / User@12345` (FO), `admin@cityup.local / Admin@12345` (BO). Des événements et 3 réservations de démo sont créés automatiquement.

1. **FO – découvrir** (`Events`) : hero + recherche « jazz », filtre catégorie « Food », « Free only », tri « Most booked », pagination. Montrer les badges (Almost full, Live).
2. **FO – détail** : activités, jauges de places, stepper de places avec total en direct, règles affichées en bas.
3. **Réserver** : « Jam session » 2 places → ticket avec code. « Add to calendar » (.ics). Réserver une activité qui chevauche → refus avec message.
4. **Liste d'attente** : (BO) mettre la capacité d'une activité = places déjà prises, réserver avec un 2ᵉ compte → « Waiting list #1 ». Annuler la première réservation → le 2ᵉ compte est confirmé automatiquement.
5. **Annulation** : « My reservations » → Cancel ; montrer qu'une activité dans moins de 2 h ne peut plus être annulée.
6. **BO – CRUD** : créer un événement avec couverture, puis ses activités ; montrer la validation JS (titre court, fin avant début, capacité 0) puis contourner le JS (curl/DevTools) pour montrer le refus PHP.
7. **BO – réservations** : filtre, Check-in, export CSV.
8. **BO – Analytics** : KPI, courbe, top événements.
9. **Sécurité** : essayer `?page=events-admin` en user → refusé ; ticket d'un autre → 404.
