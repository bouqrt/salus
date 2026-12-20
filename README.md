# Salus

Espace patient de démonstration réalisé par [Bouchra El Qartit](https://github.com/bouqrt). Le portail réunit la recherche de praticiens, les réservations et un journal personnel dans une interface React en français.

![Tableau de bord](docs/screenshots/patient-1440.png)

## Essayer le produit

Lancer `docker compose up --build demo`, ouvrir [le portail local](http://localhost:8095) puis **Découvrir la démo**. Aucun compte personnel requis. La démo isolée contient une patiente, neuf praticiens fictifs, quatre rendez-vous et trois observations. Elle est en lecture seule. La publication en ligne reste à confirmer.

[Annuaire](docs/screenshots/annuaire-1440.png) · [Agenda mobile](docs/screenshots/agenda-375.png) · [Journal](docs/screenshots/journal-1440.png) · [Réservation sur base de test](docs/screenshots/reservation-1440.png)

**Usage pédagogique uniquement.** Ne pas saisir de données de santé réelles. Le journal ne fournit aucun diagnostic et ne remplace pas une consultation. L’ancien contrôleur de conseils dépend d’un service absent du dépôt. Ces routes sont désactivées par défaut et exclues de la démonstration.

## Architecture

React 19 et Vite utilisent les réponses JSON de Laravel 12. La session du navigateur utilise Sanctum, un cookie de session et la protection CSRF. Les clients API peuvent obtenir un jeton temporaire via POST /api/login. La déconnexion révoque le jeton courant.

- GET /api/doctors/search filtre par nom, spécialité et ville. La vue React filtre également le catalogue chargé et affiche six résultats par page.
- GET /api/doctors/{doctor}/slots propose des créneaux UTC sur 21 jours selon les jours travaillés et les disponibilités du patient.
- POST /api/appointments réserve un créneau. DELETE /api/appointments/{id} le libère en conservant une trace annulée.
- /api/symptoms donne accès aux seules observations du compte connecté. PATCH /api/me modifie le profil.

Un utilisateur possède plusieurs observations et rendez-vous. Chaque rendez-vous appartient aussi à un praticien. Deux contraintes uniques sur active_slot empêchent un conflit de praticien ou de patient. Une annulation met cette colonne à NULL.

## Développement

PHP 8.2.30+, Composer 2, PDO SQLite et Node 22. Dans un terminal POSIX préparer une installation de test.

```sh
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
```

Configurer DB_CONNECTION=sqlite, supprimer DB_DATABASE pour laisser Laravel utiliser le chemin par défaut, définir APP_URL=http://127.0.0.1:8000 et SANCTUM_STATEFUL_DOMAINS=127.0.0.1:8000. Conserver SALUS_DEMO=false et SALUS_ADVICE=false.

```sh
php artisan migrate
php artisan db:seed --class=DoctorSeeder
npm ci
npm run build
php vendor/bin/phpunit
composer audit
npm audit
php artisan serve
```

Pour la démo, Docker active la connexion demo, crée database/demo.sqlite et lance DemoSeeder. Le mode persistant de test utilise PostgreSQL avec `docker compose --profile persistent up --build app`, une clé stable, DB_PASSWORD et un fichier .env local. Le port local est 8096. Utiliser un proxy HTTPS et des cookies sécurisés, vérifier les origines Sanctum et sauvegarder le volume. Contrôler les conflits d’anciens rendez-vous avant migration.

## Publication et évolutions

Importer render.yaml depuis la branche de modernisation sur Render et vérifier le plan gratuit. Le point de santé est /up. Seule la démonstration fictive est prévue pour un accès public. Les améliorations envisagées concernent les horaires propres à chaque praticien, les fuseaux horaires et les rappels. Une application clinique exigerait une revue dédiée de la sécurité et de la confidentialité.

[Guide d’entretien](docs/INTERVIEW_GUIDE.md)
