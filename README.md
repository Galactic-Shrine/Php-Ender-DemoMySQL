# Ender + MySQL

Application autonome **ender/demo-mysql**, profil **web**, stockage **mysql** par défaut. Ses dépendances, son espace de noms App et ses données lui appartiennent.

## Démarrage

Depuis ce dossier :

    composer install
    php bin/console about
    composer test

Pour servir l'application :

    php bin/console assets:install
    php -S 127.0.0.1:8081 -t public

## Base de données

MySQL est obligatoire pour ce profil : aucun repli SQLite n'est effectué. L'extension pdo_mysql est requise. Les paramètres non secrets sont dans .env ; renseigner DB_PASSWORD et MYSQL_ROOT_PASSWORD dans .env.local, ou les fournir par l'environnement. Pour le serveur Docker local, compose.yaml utilise un volume propre et le port 127.0.0.1:13306.

    docker compose --env-file .env --env-file .env.local up -d --wait

Le démarrage HTTP ne crée pas de table. Initialiser explicitement la démonstration :

    php bin/console migrations:plan
    php bin/console migrations:migrate --execute
    php bin/console demo:notes add "Ma première note"
    php bin/console demo:notes

La page d'accueil affiche les notes via Controller → Service → Repository → Doctrine ORM, avec des identifiants GsId. La saisie en base est disponible par la console. Un retour arrière avec migrations:migrate --target=0 --execute supprime la table et ses notes.

Le test tests/database.php utilise un schéma MySQL dédié nommé ender_test_*. Fournir ENDER_TEST_APP_DATABASE ; le test refuse les tables de démonstration déjà présentes. Les paramètres DB_HOST/DB_PORT/DB_USER/DB_PASSWORD peuvent être fournis par le processus. Il vérifie migrations, ORM, GsId, rendu HTML et descente, puis nettoie ses propres tables.

## Organisation

- public/index.php : entrée HTTP lorsque le profil en dispose.
- bin/console : entrée CLI commune.
- src/Kernel.php : noyau propre à l'application.
- config/packages/ : paramètres ; config/services.php : services ; config/routes.php et config/routes/ : routes pour les profils HTTP.
- config/bundles.php : modules Ender explicitement activés par environnement.
- src/Controller, Service, Repository, Entity et Command : responsabilités séparées, selon les besoins du profil.
- templates et translations : vues Odyssey et catalogues JSON pour les applications web.
- assets : sources ; public/assets : copie installée avec assets:install.
- var/cache et var/log : données d'exécution ; var/storage : données persistantes à conserver.
- tests/smoke.php : vérifications propres au projet, sans dépendance au projet QualityAssurance.

La configuration PHP est active par défaut. Un fichier packages, services ou routes peut être remplacé par son équivalent .yaml/.yml avec ext-yaml ; ne pas conserver deux formats pour le même nom. Les services YAML utilisent une déclaration class/arguments explicite. Il ne s'agit pas de la syntaxe complète de Symfony DI et aucun autowiring implicite n'est activé.

[Architecture et configuration](../../Php-Ender-Documentation/APPLICATIONS.md). Les versions des dépendances sont conservées dans composer.lock. Les dépôts path locaux ne ciblent que les composants requis.
