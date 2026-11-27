# Croxy Browser — Dark

Interface de navigation proxy auto-hébergée, avec un backend PHP limité à une liste de domaines autorisés.

## Déploiement

- **GitHub Pages** héberge les fichiers statiques (index.html, style.css, app.js).
- **PHP 8.1+**, cURL et DOM sont nécessaires pour exécuter `api/proxy.php`.
- Héberge le dossier `api/` sur un serveur HTTPS compatible PHP.
- Modifie `api/config.php` pour ajouter uniquement les domaines autorisés.
- Modifie `API_BASE` dans `app.js` pour indiquer l'URL publique de ton dossier API.
- Dans GitHub : Settings → Pages → Deploy from a branch → main → /(root).

## Limites du prototype

Ce n'est pas un clone complet de CroxyProxy : seuls les documents HTML des domaines explicitement autorisés sont traités. Scripts, formulaires, iframes, ressources distantes et redirections sont désactivés. Les sites modernes dépendant de JavaScript ne fonctionneront donc pas correctement.

Ne déploie pas ce backend comme proxy public ouvert. Ajoute une authentification, des limites de débit et une surveillance contre les abus avant tout usage multi-utilisateur. N'entre aucun mot de passe ou donnée sensible.

GitHub Pages ne peut pas exécuter PHP.
