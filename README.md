# Réseau de médiathèques

Sujet 4 du PFE Challenge EMC. Le catalogue commun affiche les exemplaires de deux médiathèques. On peut chercher un titre et voir dans quel site se trouve chaque exemplaire.

## État du projet

- Niveau 1 en cours. Modèle du catalogue, migration, jeu de démonstration et recherche.
- À faire au niveau 1. Abonnements, adhérents, prêts et back-office.
- Les réservations, rôles, import Open Library et l’installation Docker complète restent à faire.

## Démarrer

Il faut PHP 8.2 ou plus, Composer, `pdo_mysql` et MySQL 8. Le fichier `compose.yaml` peut lancer MySQL seul si Docker est disponible. Définissez `MYSQL_PASSWORD` et `MYSQL_ROOT_PASSWORD` localement, puis lancez `docker compose up -d database`.

Copiez `.env.example` vers `.env.local` et renseignez le mot de passe encodé dans l’URL MySQL. Exécutez ensuite les commandes suivantes.

```bash
composer install
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console app:catalog:seed
php -S 127.0.0.1:8000 -t public
```

Ouvrez http://127.0.0.1:8000/ et recherchez « Tour du monde ». Les deux exemplaires apparaissent, un par site.

## Tests

`php vendor/bin/phpunit` utilise une base SQLite en mémoire et nécessite `pdo_sqlite`. Les tests vérifient la recherche et l’affichage des exemplaires.
