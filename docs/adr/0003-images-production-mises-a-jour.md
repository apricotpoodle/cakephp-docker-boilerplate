# ADR 0003 — Images de production et mises à jour contrôlées

**Date :** 11 décembre 2026  
**Statut :** Proposé

## Contexte

Le Compose racine et son Dockerfile servent au développement. Ils incluent
Xdebug, PCOV, des volumes de code montés depuis l’hôte et Mailpit. La production
nécessite une image applicative autonome, des références d’images vérifiables
et une commande explicite de rafraîchissement en cas de correctif de sécurité.

## Décision proposée

- Garder les opérations Make dans le dépôt racine, y compris les audits et
  vérifications qui portent sur les dépendances du dépôt `app/`.
- Construire une image de production distincte, sans Xdebug, PCOV, Mailpit ni
  code monté depuis l’hôte.
- Exiger un tag précis et un digest SHA-256 pour les bases PHP et Composer.
  Les valeurs validées sont fournies dans `.env.production` sur le serveur.
- Fournir `make prod.images.validate` pour vérifier la configuration et
  `make prod.images.update` pour reconstruire sans cache et recréer le seul
  service applicatif à partir des deux checkouts propres présents sur le serveur.
- Mettre à jour les références et valider le nouveau correctif avant d’exécuter
  la cible de production. Le build rafraîchit aussi les paquets Debian depuis
  les dépôts configurés.
- Garder la base de données et le relais SMTP hors de la pile de production.

## Conséquences

La mise à jour de production est explicite et traçable par les commits des deux
checkouts et les références d’images verrouillées. La commande redémarre le
service applicatif ; elle doit être exécutée sur le serveur après validation
et pendant une fenêtre de maintenance appropriée.
