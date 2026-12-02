# app-web-coteaux

![PHP](https://img.shields.io/badge/PHP-8.5-777BB4?logo=php&logoColor=white)
![Symfony](https://img.shields.io/badge/Symfony-8.1-000000?logo=symfony&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-16-4169E1?logo=postgresql&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-FrankenPHP-2496ED?logo=docker&logoColor=white)
![Fomantic-UI](https://img.shields.io/badge/Fomantic--UI-2.9-35BDB2)


Click & collect du **Panier des Coteaux**, un collectif de huit producteurs locaux. Les clients commandent en ligne et choisissent un point et un créneau de retrait, les producteurs préparent leurs lignes de commande et la coordinatrice organise les retraits.

## **Stack**

| Élément | Choix |
|---|---|
| Framework | Symfony 8.1 (PHP 8.5) |
| Serveur | FrankenPHP, via [symfony-docker](https://github.com/dunglas/symfony-docker) |
| Base de données | PostgreSQL 16, Doctrine ORM et migrations |
| Front | Twig, [Fomantic-UI](https://fomantic-ui.com) en copie locale, AssetMapper et Stimulus (pas de Node) |
| E-mails | Mailpit en développement |
| Tests | PHPUnit |

## **Install**
```bash
git clone git@github.com:Hakazoki/app-web-coteaux.git
cd app-web-coteaux
docker compose build --pull
docker compose up --wait
```

> Sous Windows, on recommande de cloner le projet dans un WSL avec l'intégration docker active plutôt que sur windows, autrement windows ralentit très fortement le chargement des pages.

## **Base de données**

Création du schéma puis chargement du jeu de démonstration :
```bash
docker compose exec php bin/console doctrine:migrations:migrate
docker compose exec php bin/console doctrine:fixtures:load
```

## **Comptes de test**

| Rôle | E-mail | Mot de passe |
|---|---|---|
| Coordinatrice | `coord@example.test` | `coord123` |
| Producteur (fromager) | `producter@example.test` | `producter123` |
| Client | `client@example.test` | `client123` |

Chaque producteur a son compte, avec le même mot de passe `producter123` : `wine@`, `chicken@`, `juice@`, `honey@`, `bread@`, `vegetable@` et `herb@example.test`. Les autres clients ont des adresses générées et le mot de passe `password123`.

## **Commandes pratiques**

| Action | Commande |
|---|---|
| Lancer les tests | `docker compose exec php bin/phpunit` |
| Lister les routes | `docker compose exec php bin/console debug:router` |
| Suivre les logs | `docker compose logs -f php` |
| Arrêter les conteneurs | `docker compose down` |

## **Tests**

Les tests d'intégration utilisent une base séparée, `app_test`. À créer une fois, puis après chaque nouvelle migration :
```bash
docker compose exec php bin/console --env=test doctrine:database:create --if-not-exists
docker compose exec php bin/console --env=test doctrine:migrations:migrate
```

Chaque test annule sa transaction à la fin, la base de test reste vide et réutilisable.
```bash
docker compose exec php bin/phpunit --testdox
```

## **Rôles**

| Rôle | Ce qu'il fait |
|---|---|
| Client (`ROLE_USER`) | Consulte les produits, compose son panier, choisit un point et un créneau de retrait, suit ses commandes |
| Producteur (`ROLE_PRODUCTER`) | Gère ses produits et ses stocks, voit uniquement ses lignes de commande et les marque comme préparées, exporte sa liste de préparation en CSV |
| Coordinatrice (`ROLE_COORDINATOR`) | Gère les points de retrait et les créneaux, suit toutes les commandes, enregistre les retraits |


## **Ports**

| Service | Port par défaut | Variable |
|---|---|---|
| Application | 80 / 443 → https://localhost | `HTTP_PORT`, `HTTPS_PORT`, `HTTP3_PORT` |
| PostgreSQL (client SQL)  | 5433, accessible via un client | `DATABASE_PORT` |
| Mailpit | 8025 → http://localhost:8025 | `MAILPIT_PORT` |

Si un port est déjà utilisé :

- Préfixez la commande avec les variables souhaités :
  `HTTP_PORT=8000 HTTPS_PORT=4443 HTTP3_PORT=4443 DATABASE_PORT=5434 docker compose up --wait`

> `HTTPS_PORT` et `HTTP3_PORT` doivent avoir la même valeur.

## **Crédits images**

Les photos d'illustration viennent d'[Unsplash](https://unsplash.com) (licence Unsplash : utilisation libre).

| Image | Source |
|---|---|
| `assets/images/banniere.jpg` | [Personne en sweat à capuche gris tenant une boîte rouge et blanche](https://unsplash.com/fr/photos/personne-en-sweat-a-capuche-gris-tenant-une-boite-rouge-et-blanche-fqXWl0vD5JU), par Tim Mossholder |
| `assets/images/producteurs/didier.jpg` | [Une serre avec un chemin de terre entre les rangées de plantes](https://unsplash.com/fr/photos/une-serre-avec-un-chemin-de-terre-entre-les-rangees-de-plantes-OZyfbklpVwM), par Brands&People |
| `assets/images/producteurs/maya.jpg` | [Ruches en bois colorées dans le verger](https://unsplash.com/fr/photos/ruches-en-bois-colorees-dans-le-verger-UIYYenDLW5U), par Aleksandra Sapozhnikova |
| `assets/images/producteurs/kadoc.jpg` | [Troupeau de poulets sur un champ d'herbe verte](https://unsplash.com/fr/photos/troupeau-de-poulets-sur-un-champ-dherbe-verte-pendant-la-journee-J6EpY43_1jg), par Dani Millington |
| `assets/images/producteurs/steve.jpg` | [Rangées de pommiers lourds de fruits mûrs](https://unsplash.com/fr/photos/rangees-de-pommiers-lourds-de-fruits-murs-9kfN3-4BaL4), par Hasti Jahanara |
| `assets/images/producteurs/panoramix.jpg` | [Un jardin luxuriant avec un sentier sinueux et des haies soignées](https://unsplash.com/fr/photos/un-jardin-luxuriant-avec-un-sentier-sinueux-et-des-haies-soignees-9zxXi2j-OgU), par Jason Dodd |
| `assets/images/producteurs/romain.jpg` | [Rangées d'arbres dans un champ](https://unsplash.com/fr/photos/rangees-darbres-dans-un-champ-V1-eP3IQ8cI), par Matthew Mclaughlin |
| `assets/images/producteurs/laura.jpg` | [Mur de briques brunes avec feu](https://unsplash.com/fr/photos/mur-de-briques-brunes-avec-feu-c8bNzKI1PfU), par Wendell Shinn |
| `assets/images/producteurs/rodolphe.jpg` | [Étal de fromages au marché en plein air](https://unsplash.com/fr/photos/etal-de-fromages-au-marche-en-plein-air-WmDKTlmk5U8), par Jem S |

## Modèle du chatbot

Le chatbot utilise [Qwen2.5 3B Instruct](https://huggingface.co/Qwen/Qwen2.5-3B-Instruct-GGUF) (2,1 Go), servi par llama.cpp. Le modèle n'est pas dans le dépôt, il faut le télécharger ici :
https://huggingface.co/Qwen/Qwen2.5-3B-Instruct-GGUF/resolve/main/qwen2.5-3b-instruct-q4_k_m.gguf

Le mettre dans le dossier `models` à la racine du projet, sans le renommer. Le dossier est créé par Docker et appartient à `root` : le plus simple est de télécharger depuis le conteneur PHP.
```bash
docker compose exec php curl -L -o /app/models/qwen2.5-3b-instruct-q4_k_m.gguf https://huggingface.co/Qwen/Qwen2.5-3B-Instruct-GGUF/resolve/main/qwen2.5-3b-instruct-q4_k_m.gguf
```

Puis lancer le modèle :
```bash
docker compose up -d llm
```

Le chatbot répond à partir des vraies données du site : le stock lié à la question, les points de retrait, les prochains créneaux libres et le paiement sur place. Après une modification de son code, vider le cache puis `docker compose restart php` (FrankenPHP garde le code en mémoire).