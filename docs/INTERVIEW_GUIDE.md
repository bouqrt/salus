# Salus en entretien

## Présentation en une minute

« Le projet de départ était une API Laravel pour les rendez-vous médicaux. Le portail React ajouté pendant la modernisation assistée permet de chercher un praticien, de sélectionner un créneau, de revoir une consultation passée et de tenir un journal. J’ai étudié deux risques techniques. D’abord un utilisateur ne doit jamais accéder aux observations d’un autre. Les contrôleurs partent des relations du compte connecté. Ensuite deux personnes peuvent choisir la même heure en parallèle. La base garantit l’unicité et l’API renvoie un conflit si le créneau a disparu. La démonstration utilise uniquement des données fictives et ne fournit aucun diagnostic. »

## Ce qui existait et ce qui a changé

Le dépôt initial contenait les modèles Eloquent, les contrôleurs API, Sanctum et la recherche. La maintenance avait limité les détails et la suppression des rendez-vous au propriétaire. La modernisation a ajouté React, les sessions navigateur, le calcul des disponibilités, l’historique des annulations, le profil, les tests et le mode démo.

Suivre la requête de réservation depuis Directory dans resources/js/app.jsx jusqu’à AppointmentController. Calendar croise les jours de travail et les rendez-vous occupés. La migration réserve deux clés uniques. PatientTest reproduit le conflit et la réutilisation d’une place annulée. Le conteneur assemble les ressources Vite, migre SQLite et expose le dossier public via Apache.

## Quinze questions et réponses

1. **Pourquoi React ?** Le backend fournissait déjà une API. L’état de l’annuaire et des formulaires évolue sans rechargement complet.
2. **Comment démarre la session ?** Le formulaire transmet les identifiants et le jeton CSRF. Laravel vérifie le mot de passe et régénère la session.
3. **Où est stocké le jeton API du navigateur ?** Le portail utilise la session par cookie. Les jetons personnels sont destinés aux autres clients.
4. **Pourquoi Sanctum ?** Il permet de vérifier les requêtes du portail et les jetons d’API dans le même groupe de routes.
5. **Comment modéliser le dossier ?** Les symptômes appartiennent au patient. Les rendez-vous relient patients et praticiens.
6. **Comment éviter une fuite entre comptes ?** On recherche chaque dossier depuis la relation du patient authentifié.
7. **Comment proposer un horaire ?** Parcourir 21 jours, garder les jours travaillés et écarter les heures passées ou occupées.
8. **Pourquoi préciser UTC ?** Les valeurs affichées et envoyées gardent la même référence temporelle.
9. **Pourquoi deux index ?** L’un protège le praticien et l’autre empêche le patient de réserver deux consultations simultanées.
10. **Que signifie HTTP 409 ?** Une demande valide rencontre un conflit avec l’état du calendrier.
11. **Pourquoi un champ active_slot ?** La date reste lisible après annulation. La valeur NULL libère l’unicité.
12. **Comment contrôler une annulation ?** Vérifier le propriétaire, la date future et le statut avant de modifier la ligne.
13. **Quel est le coût du filtrage React ?** Le catalogue complet est chargé. Pour une grande base il faudrait paginer directement dans l’API.
14. **Pourquoi ne pas afficher de conseils automatisés ?** Le service d’origine manque et les données du journal ne doivent pas être envoyées à un tiers dans la démo.
15. **Quelles limites montrer au recruteur ?** Les horaires sont des exemples, les personnes sont fictives et aucun usage clinique n’a été validé.
