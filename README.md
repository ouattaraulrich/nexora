# Nexora

Plateforme de mise en relation entre clients et prestataires de services en Côte d'Ivoire.
PHP 8.2 sans framework, MySQL 8, Bootstrap 5.

**Site en ligne :** https://nexora-ci.onrender.com (hébergé sur Render, plan gratuit : le premier chargement peut prendre une minute)

## Lancer le projet en local

Avec Docker (recommandé) :

```bash
docker compose up -d --build
```

- Application : http://localhost:8080
- MySQL : `localhost:3307`, utilisateur `root`, mot de passe `root`, base `service_db`
- Compte administrateur de départ : `Admin@gmail.com` / `admin1234` (à changer après la première connexion)

Au démarrage, le conteneur lance `database/migrate.php`.

## Base de données

- `database/database.sql` : schéma complet et données de départ, pour une installation neuve.
- `database/migrate.php` : met une base existante en accord avec le code. Il ajoute les colonnes et tables manquantes sans rien supprimer, et peut être relancé sans risque :

  ```bash
  php database/migrate.php
  ```

## Cycle d'une commande

| Statut | Signification | Qui agit |
|---|---|---|
| 0 en attente | Commande créée depuis le catalogue (prix figé) | Le client paie en séquestre ; le prestataire peut refuser |
| 1 en cours | Le prestataire a accepté une commande payée | Le prestataire termine la mission |
| 2 terminée | Le montant bloqué est versé au prestataire | Le client peut laisser un avis (1 à 5) |
| 3 annulée | Annulée par le client ou refusée par le prestataire | Remboursement automatique si elle était payée |

Chaque mouvement d'argent est enregistré dans la table `Transaction`.

## Variables d'environnement

Voir `.env.example`. Les principales :

- `APP_ENV` : `production` coupe l'affichage des erreurs.
- `APP_URL` : URL de base, sans `/` final.
- `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS` : connexion à la base.
- `OPENAI_API_KEY` : clé de l'API OpenAI pour le chatbot NexoBot.
- `WALLET_DEMO_RECHARGE` : `1` (valeur par défaut) autorise la recharge sans vrai paiement, en mode démo.
- `DEMO_DATA` : `1` ajoute des prestations d'exemple au catalogue à chaque démarrage. Pour les enlever, mettre `0` puis lancer `php database/demo.php --retirer`.

## Déploiement

Chaque push sur `main` déclenche `.github/workflows/deploy.yml`, qui vérifie la syntaxe PHP puis déploie sur Railway.
