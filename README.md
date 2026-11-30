# app-web-coteaux


## **Install**
```bash
git clone git@github.com:Hakazoki/app-web-coteaux.git
cd app-web-coteaux
docker compose build --pull
docker compose up --wait
```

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
