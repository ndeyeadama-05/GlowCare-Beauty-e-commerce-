# Configuration Bictorys

1. Copier `config/.env.example` vers `.env` (à la racine du projet) et remplir :
   - `BICTORYS_API_KEY`, `BICTORYS_SECRET_KEY`, `BICTORYS_MERCHANT_ID`
   - `BICTORYS_WEBHOOK_SECRET`
   - `SITE_URL` (ex: `http://localhost/glowcare-beauty` en local)

2. Adapter `includes/bictorys.php` si l'endpoint ou le format exact de l'API
   Bictorys diffère de la structure générique utilisée ici (`/v1/charges`,
   champs `redirect_url`/`checkout_url`, header `Authorization`). Se référer
   à la documentation officielle Bictorys pour le nom exact des champs et
   header de signature webhook (`verifierSignatureWebhookBictorys()` suppose
   un HMAC SHA256 du corps brut — à ajuster si Bictorys utilise un format
   différent).

3. Le webhook (`webhooks/bictorys.php`) est la SEULE source de vérité pour
   marquer une commande comme "Payée". Les pages `checkout-succes.php` /
   `checkout-erreur.php` affichent un statut "en cours de confirmation"
   tant que le webhook n'a pas encore mis à jour la base.

4. Aucune clé n'est présente dans le code : tout passe par `.env`
   (jamais committé) via `config/env.php`.
