# Images, mises à jour et sécurité

## Environnements

Le Compose par défaut reste réservé au développement. Il suit les tags de
travail locaux et peut contenir Xdebug, PCOV et Mailpit. La production utilise
`docker-compose.production.yml` et `.dockerfile/Dockerfile.production` ; elle
n’inclut ni Mailpit ni une base MySQL locale. La base et le relais SMTP sont
configurés dans le fichier `.env` du serveur.

Toutes les cibles Make, y compris celles qui auditent `app/composer.lock` ou
`app/package-lock.json`, sont lancées depuis la racine du dépôt d’infrastructure.
Le dépôt applicatif ne possède pas de Makefile.

## Préparer les références de production

1. Copier `.env.production.example` en `.env.production` sur le serveur.
2. Renseigner `PROD_APP_IMAGE` avec un tag de livraison unique.
3. Renseigner les images PHP 8.3 Apache Bookworm et Composer avec un tag précis
   et leur digest SHA-256. Ne pas utiliser `latest` ni un tag flottant.
4. Créer le `.env` applicatif du serveur à partir du modèle d’environnement
   approuvé. Il doit définir les secrets, `APP_FULL_BASE_URL`, `DATABASE_URL`
   vers la base dédiée à la préproduction/production et les paramètres du
   relais SMTP autorisé. Ne jamais versionner ce fichier.
5. Vérifier que les deux dépôts sont sur les commits de livraison attendus et
   que leurs arbres de travail sont propres.

La référence PHP doit être le dernier correctif 8.3 supporté et validé par les
tests. Le tag précis et le digest sont consignés dans le compte rendu de
livraison. Lors d’une alerte, actualiser les références PHP/Composer concernées
après vérification de l’avis de sécurité, puis valider la nouvelle construction.

## Commandes Make

Depuis la racine du dépôt d’infrastructure :

- `make images.dev.refresh` récupère les images locales et reconstruit sans
  cache la pile de développement.
- `make images.e2e.refresh` récupère MySQL/Mailpit E2E et reconstruit les images
  applicative et Playwright de test. `.env.e2e.local` doit exister.
- `make security.audit` lance les audits Composer et npm sur les fichiers de
  verrouillage de `app/`.
- `make prod.images.validate` vérifie les fichiers requis, les digests et la
  syntaxe de la configuration de production sans démarrer de service.
- `make prod.images.update` refuse les arbres Git modifiés, reconstruit l’image
  sans cache avec les références fixées, puis recrée le service `daeia`.

`make prod.images.update` redémarre l’application et réutilise le code présent
au commit courant de `app/`. Exécuter cette cible sur le serveur, depuis les
checkouts propres des versions validées, durant une fenêtre de maintenance.
Elle ne met pas à jour le tag PHP ou Composer à votre place : il faut modifier
les références vérifiées dans `.env.production` avant de la lancer.
