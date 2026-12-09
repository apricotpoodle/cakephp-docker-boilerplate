# ADR 0002 — Isoler les piles Compose et les tests end-to-end

**Date :** 9 décembre 2026  
**Statut :** Proposé

## Contexte

Le dépôt racine fournit une pile Docker Compose de développement dont le nom
était fixe. Plusieurs checkouts de l’application pouvaient donc partager les
mêmes conteneurs. Les tests end-to-end ont en outre besoin d’une application,
d’une base MySQL et d’un serveur de courriel dédiés, sans toucher aux services
locaux.

## Décision proposée

1. Rendre le nom du projet Compose racine configurable par
   `COMPOSE_PROJECT_NAME`.
2. Donner à la pile E2E un nom dérivé avec le suffixe `-e2e` et un fichier
   Compose autonome, lancé avec son propre fichier d’environnement.
3. Exécuter les migrations uniquement sur la base `daetf2_e2e` du service
   interne MySQL 8.4. Refuser toute autre combinaison hôte/base avant le
   démarrage de la pile.
4. Remplacer la configuration locale CakePHP ignorée par une configuration
   E2E versionnée qui cible uniquement le service MySQL isolé et Mailpit E2E.
5. Retirer les conteneurs, le réseau et les volumes du seul projet E2E après
   chaque exécution ; garder les rapports et artefacts Playwright dans le dépôt
   applicatif, sous des chemins ignorés par Git.
6. Fournir un exemple d’override versionné sans le charger automatiquement.

## Justification

Le nom configurable évite le partage involontaire de ressources entre
checkouts. Un projet Compose distinct, une base dédiée et un garde-fou
exécuté avant les migrations limitent les effets de bord aux données
synthétiques E2E. Les fichiers d’environnement restent séparés des modèles
versionnés.

## Conséquences

### Positives

* Les piles de développement et E2E possèdent des noms, réseaux et volumes
  indépendants.
* Les exécutions repartent d’un état MySQL vierge et ne contactent pas les
  bases de développement ou `daetf2_test`.
* Les rapports, vidéos, traces et captures Playwright sont conservés après le
  nettoyage sans être versionnés.

### Négatives

* Les premiers lancements téléchargent les images MySQL et Playwright.
* Chaque checkout doit choisir son propre `COMPOSE_PROJECT_NAME` dans `.env`.
