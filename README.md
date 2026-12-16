# Boilerplate Docker pour CakePHP

Ce répertoire fournit l'infrastructure locale d'une application CakePHP : PHP 8.3 avec Apache, Composer, Xdebug, PCOV, Mailpit, Docker Compose et commandes Make. Le code applicatif est monté dans `app/` et possède son dépôt Git indépendant.

Cette racine est un dépôt Git consacré à l’infrastructure. Le répertoire
`app/` est un dépôt Git imbriqué, indépendant et ignoré par le dépôt racine.

## Architecture

```text
.
├── .dockerfile/Dockerfile  Image PHP 8.3, Apache, Composer, Xdebug et PCOV
├── .env                   Configuration locale et secrets (non versionnée)
├── .env.example           Modèle de configuration sans secret
├── docker-compose.yml     Service PHP/Apache, projet Compose configurable
├── docker-compose.e2e.yml Pile E2E isolée (PHP, MySQL, Mailpit, Playwright)
├── docker-compose.override.yml  Surcharge locale facultative (Mailpit)
├── Makefile               Commandes d'exploitation, qualité et tests
├── docs/adr/              Décisions d’architecture du dépôt racine
└── app/                   Application CakePHP et son dépôt Git propre
```

La base MySQL de développement n'est volontairement pas définie dans
`docker-compose.yml`. Elle est un service externe ou partagé, accessible avec
les variables `DATABASE_URL` et `DATABASE_TEST_URL` du fichier `.env`. La pile
E2E autonome utilise son propre MySQL 8.4 jetable.

Le projet Compose racine utilise `COMPOSE_PROJECT_NAME` (par défaut
`gdaetf2`) et son service applicatif `daeia`. Attribuez un nom différent à
chaque checkout dans `.env` pour isoler ses conteneurs. La pile E2E reprend ce
nom avec le suffixe `-e2e`. Le fichier local ignoré
`docker-compose.override.yml` peut ajouter Mailpit au poste de développement ;
le fichier exemple n'est jamais chargé automatiquement ni utilisé par la pile
E2E.

## Prérequis

- Docker Engine et Docker Compose v2 ;
- GNU Make ;
- Git ;
- un serveur MySQL compatible avec l'application, accessible depuis le réseau Docker configuré ;
- les certificats locaux `localhost.crt` et `localhost.key` à la racine si HTTPS est utilisé.

## Installation

1. Créer la configuration locale et remplacer toutes les valeurs `CHANGE_ME_*` :

   ```bash
   cp .env.example .env
   ```

2. Placer ou cloner l'application CakePHP dans `app/`.

3. Vérifier que les bases de développement et de test existent et que leurs accès sont corrects. La base de test doit être distincte de toute base de développement, recette ou production.

4. Construire l'image et démarrer les services :

   ```bash
   make init
   ```

Pour activer Mailpit local, copiez `docker-compose.override.example.yml` vers
`docker-compose.override.yml`.

L'application est accessible sur `http://localhost:${FORWARD_APACHE_PORT}`
et, si les certificats sont présents, sur
`https://localhost:${FORWARD_APACHE_PORT_HTTPS}`. Mailpit est disponible sur
`http://localhost:8025` uniquement si le fichier local ignoré
`docker-compose.override.yml` est présent.

## Configuration d'environnement

Le fichier `.env` est local et ne doit jamais être commité. Il contient notamment les accès MySQL, les paramètres SMTP et les clés CakePHP. Configurez `APP_FULL_BASE_URL` avec l'URL publique complète de l'application, schéma et hôte compris, ainsi que le port non standard et le chemin de base s'il y en a.

| Variable | Rôle |
| --- | --- |
| `COMPOSE_PROJECT_NAME` | Nom isolé des conteneurs de ce checkout. |
| `PROJECT_NETWORK` / `PROJECT_SUBNET` | Réseau Docker externe du projet. |
| `FORWARD_APACHE_PORT` / `FORWARD_APACHE_PORT_HTTPS` | Ports HTTP et HTTPS publiés sur l'hôte. |
| `APP_FULL_BASE_URL` | URL canonique des liens de courriel, avec schéma, hôte, port non standard et chemin de base éventuels. |
| `DATABASE_URL` | Connexion MySQL utilisée par l'application. |
| `DATABASE_TEST_URL` | Connexion MySQL réservée à PHPUnit ; elle doit viser `daetf2_test`. |
| `MAIL_*` | Paramètres du serveur SMTP ; Mailpit est proposé en local. |
| `APP_INSTANCE_NAME` | Nom stable de l’instance, affiché dans les alertes techniques. |
| `TREE_INTEGRITY_ALERT_RECIPIENT` | Destinataire des alertes d’intégrité TreeBehavior. |
| `APP_HOST_HOSTNAME` | Surcharge facultative du nom d’hôte remonté automatiquement par Docker dans l’alerte. |
| `SECURITY_SALT` / `SECURITY_CIPHERSEED` | Secrets CakePHP à générer pour chaque environnement. |

Exemples de génération de secrets :

```bash
openssl rand -hex 32
openssl rand -hex 16
```

Ne réutilisez jamais les valeurs fictives de `.env.example` et ne copiez jamais un fichier `.env` d'un autre environnement.

## Commandes courantes

| Commande | Effet |
| --- | --- |
| `make help` / `make menu` | Affiche les commandes les plus fréquentes. |
| `make init` | Crée le réseau si nécessaire, construit l'image et démarre les services. |
| `make up` / `make down` | Démarre / arrête les conteneurs. |
| `make ps` / `make logs` | Affiche l'état / les journaux du service PHP. |
| `make shell` | Ouvre un shell dans le conteneur PHP (`make php.bash` reste disponible). |
| `make composer.install` | Installe les dépendances de l'application. |
| `make ide-helper.sync` | Actualise les annotations et les fichiers d’aide IDE CakePHP. |
| `make db.migrate` / `make db.seed` | Applique les migrations / jeux de données CakePHP. |
| `make check` | Lance PHP_CodeSniffer, PHPStan et les tests unitaires PHP et JavaScript. |

### Réparer les outils Composer du conteneur

Le code applicatif, y compris `vendor/`, est monté dans le conteneur depuis `./app`.
Après un clonage, un changement de dépendances ou un répertoire `vendor/` incomplet,
réinstallez les dépendances **dans le conteneur** :

```bash
make composer.install
```

La commande installe aussi les dépendances de développement, dont PHPStan. Vérifiez
ensuite avec `make stan`. Si ce dernier signale que son binaire est absent, cette
réinstallation répare le volume applicatif sans installer Composer ni ses dépendances
sur l'hôte.

L'aide est organisée par besoin afin de conserver un écran d'accueil court :

| Commande | Contenu |
| --- | --- |
| `make help.tests` | Tests ciblés, couverture et rapports. |
| `make help.maintenance` | Migrations, cache, dépendances et opérations occasionnelles. |
| `make help.docker` | Docker Compose et réseau. |
| `make help.all` | Catalogue exhaustif, y compris les noms historiques. |
| `make tree.check` | Vérifie sans modification les arbres `departments` et `menus`. |
| `make tree.check.departments` / `make tree.check.menus` | Vérifie un arbre précis. |
| `make tree.check.config` | Vérifie la configuration des alertes TreeBehavior, sans accéder aux données. |
| `make integrity.audit` | Exécute l’audit global d’intégrité en lecture seule (références, workflow, arbres, commentaires et vues). |
| `make tree.alert.test` | Envoie un courriel marqué TEST, sans contrôler ni modifier les arbres. |

## Tests

Les tests utilisant la base de données doivent impérativement viser MySQL `daetf2_test`. Chaque cible concernée applique ce garde-fou avant son exécution.

| Commande | Portée |
| --- | --- |
| `make test.unit` | Entités, politiques et services sans accès MySQL. |
| `make test.quick` | Alias lisible de `make test.unit`. |
| `make test.javascript` | Lance les tests JavaScript avec le runner natif de Node.js. |
| `make test.integration` | Tests ORM et fixtures MySQL. |
| `make test.api` | Tests HTTP des API et contrôleurs web. |
| `make test.workflow` | Workflow de validation et vues SQL. |
| `make test.all` | Suite PHPUnit complète avec le détail TestDox. |
| `make test.all.report` | Suite complète et rapport texte temporaire ouvert dans `$EDITOR`. |
| `make test.coverage` | Suite complète avec PCOV, rapports Clover et HTML. |
| `make test.coverage.clean` | Supprime les rapports de couverture temporaires. |
| `make test.style` | Vérifie le style des fichiers de test. |
| `make test.e2e` | Lance Chromium et MySQL 8.4 dans une pile jetable isolée. |

### Tests end-to-end

Créez le fichier local ignoré puis lancez la cible :

```sh
cp .env.e2e.example .env.e2e.local
make test.e2e
```

La cible refuse toute base autre que le service `mysql` et le schéma
`daetf2_e2e`, applique les migrations, crée les comptes et références
synthétiques, lance Playwright puis retire les conteneurs, le réseau et les
volumes de cette seule pile. La configuration CakePHP locale, ignorée dans
l'application, est remplacée dans le conteneur par une configuration E2E
contrôlée. Le rapport HTML reste dans
`app/playwright-report/`; les vidéos de chaque exécution ainsi que les traces et
captures d'échec restent dans `app/test-results/`. Ces dossiers sont ignorés
par Git. Mailpit E2E est disponible sur `http://localhost:18025` par défaut ;
le serveur de développement conserve ses ports habituels. Les scénarios
couvrent le circuit Pôle → RRH à deux étapes et un circuit distinct à quatre
étapes, avec vérification des courriels de validation, du refus terminal à la
quatrième étape et de la remise à zéro après la deuxième. La remise à zéro
supprime le cycle sans envoyer de courriel d’annulation.

### Couverture de code

`make test.coverage` active PCOV uniquement pour la durée de la mesure. Il produit :

- `clover.xml`, pour l'intégration continue et les outils d'analyse ;
- `html/index.html`, ouvert automatiquement avec `$BROWSER` ou `xdg-open`.

Les rapports sont copiés dans un répertoire `/tmp/daetf2-coverage.*` sur l'hôte. Les rapports âgés de plus de 24 heures sont supprimés au lancement suivant ; `make test.coverage.clean` les efface tous immédiatement.

Les commandes courantes désactivent Xdebug et PCOV afin de préserver leurs performances. Xdebug est réservé au débogage interactif.

### Validation avant partage

Avant de partager une branche ou de demander sa fusion, exécuter localement :

```sh
make test.all
make test.javascript
make test.style
make cs.check
make stan
```

Ces commandes s’exécutent dans Docker et les tests de base de données ciblent
exclusivement MySQL `daetf2_test`. Pour une évolution transversale ou une
livraison importante, exécuter aussi `make test.coverage` afin de consulter les
rapports Clover et HTML temporaires générés sous `/tmp`.

## Git et réutilisation

L’infrastructure et l’application ont chacune leurs branches, leurs commits et
leur historique. La documentation des décisions d’infrastructure se trouve
dans [l’index des ADR racine](docs/adr/README.md) ; les décisions applicatives
restent dans `app/docs/adr/`, conformément à l’ADR applicatif 0021.

Avant de modifier l’un des dépôts, consulter son `AGENTS.md`, vérifier l’état
Git et créer, après accord explicite, une branche dédiée. Les modifications
préexistantes doivent être préservées ; un worktree distinct permet de les
laisser en place. Si le checkout est sur `main` et contient des modifications,
prévenir l’opérateur et attendre sa décision avant toute opération qui modifie
le dépôt. Chaque commit doit être atomique et validé explicitement par
l’opérateur humain avant son exécution.

Ne versionnez jamais `.env`, les certificats privés, les rapports de couverture
ou les dépendances générées.

## Sécurité et exploitation

- Ne dirigez jamais `DATABASE_TEST_URL` vers une base non dédiée aux tests : PHPUnit peut reconstruire son schéma.
- Remplacez les secrets fictifs avant tout démarrage hors poste local.
- Limitez l'exposition des ports à l'environnement de développement.
- Renouvelez les clés CakePHP et identifiants de bases lors de la création d'un nouvel environnement.
- Reconstruisez l'image (`make init` ou `docker compose build`) après toute modification de `.dockerfile/Dockerfile`.
