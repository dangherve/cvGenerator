# CV Builder — PHP + XeLaTeX (Web et CLI)

Le générateur charge les données historiques de CV migrées en JSON et **versionnées directement dans ce dépôt**, en français et en anglais. Il conserve un **CV standard** ainsi que des profils spécialisés, avec une interface Web et une interface en ligne de commande qui utilisent **le même moteur PHP**.

## Fonctionnalités

- CV standard (`standard`) non modifié par les variantes de candidature.
- Profils `standard`, `devops`, `embedded`, `avionics`, `pilot`, `uav` ; langues français et anglais.
- Modification du titre et du résumé ; sections et expériences définies par les profils JSON.
- Variantes sauvegardées dans `var/variants/`, rechargeables dans le Web ou depuis la CLI.
- PDF XeLaTeX, source `.tex` et JSON ; sans aperçu HTML ni éditeur de sections.
- Installation sur Apache, Nginx + PHP-FPM, hébergement mutualisé ou serveur PHP de développement. **Aucune règle de réécriture d'URL n'est nécessaire** ; l'application fonctionne aussi dans `/cv/`.
- Aucune authentification applicative ; protection de l’accès à configurer sur le serveur Web.

## Source des données et configuration locale

Les fichiers **`data/catalog/fr.json`**, **`data/catalog/en.json`** et les six fichiers **`config/profiles/*.json`** contiennent les expériences, formations, compétences et projets originaux restaurés. Ils sont **suivis par Git**, et le portfolio lit ces mêmes catalogues pour afficher une version abrégée. Les sous-dossiers `example/` restent uniquement pour les tests et démonstrations, sans être utilisés quand les catalogues réels sont présents.

Créer séparément `config/local.php` à partir de `config/local.example.php` pour renseigner l'identité et les coordonnées actuellement valides, ainsi que les clés des fournisseurs IA. **Ce fichier local reste ignoré par Git.** La migration ne recopiera pas automatiquement des coordonnées historiques susceptibles d'être obsolètes. Les fichiers PHP sources historiques de `legacy/` ne sont plus requis pour utiliser les JSON restaurés.

## Prérequis serveur

- Serveur HTTP prenant en charge PHP **8.1+** (Apache, Nginx/PHP-FPM, LiteSpeed, etc.).
- Extensions PHP JSON, session, `iconv` ou `mbstring`.
- **XeLaTeX** et les paquets TeX requis par `kyvernitis-resume.cls` (`fontspec`, `plex-sans`, `fontawesome5`, `geometry`, `tabularx`, `parskip`, `changepage`, `scalerel`, `tasks`, `pgffor`, `enumitem`, `etoolbox`). `latexmk` **n'est pas nécessaire**.
- La fonction PHP **`proc_open` doit être autorisée**, afin que PHP puisse lancer XeLaTeX avec les droits de l'utilisateur du serveur Web. Si un hébergeur désactive `proc_open`, il ne pourra pas compiler les PDF, même avec XeLaTeX installé.
- Pour **générer un PDF**, PHP écrit uniquement dans un sous-dossier temporaire privé (permissions `0700`) de `sys_get_temp_dir()` — généralement `/tmp`. Le dossier est supprimé après compilation, même en cas d'échec. Aucun droit d'écriture sur `var/generated` n'est nécessaire.
- Pour **sauvegarder des variantes et des candidatures**, le compte PHP doit toujours pouvoir écrire respectivement dans `var/variants` et `var/applications` (en dehors de l'espace Web public). Ce sont des données persistantes, pas des fichiers temporaires.
- Pour Internet, **HTTPS** est vivement recommandé : les CV circulent entre le navigateur et le serveur.

## Accès Web

Aucune authentification administrateur n'est gérée par l'application. Si l'interface est
exposée sur Internet, protège-la au niveau d'Apache/Nginx (authentification HTTP,
VPN ou restriction d'adresse IP). **Attention : sans cette protection, toute personne
ayant accès à l'URL peut générer des CV et sauvegarder des variantes.**

La session PHP reste utilisée pour les jetons CSRF, mais aucun mot de passe
applicatif n'est nécessaire. Les sections et expériences sont définies dans
`config/profiles/*.json` et `data/catalog/*.json`, pas dans l'interface Web.

## Installation A — serveur avec accès au DocumentRoot (recommandé)

Déposer le projet dans un répertoire privé, par exemple `/srv/cv_builder`, puis configurer le site Web pour que le document root pointe vers **`/srv/cv_builder/public`**. Tu ne dois **pas** pointer la racine du serveur Web vers `/srv/cv_builder` : les JSON contiennent ton CV et doivent rester inaccessibles en direct.

Exemple Apache (virtual host simplifié) :

```apache
<VirtualHost *:80>
    ServerName cv.example.com
    DocumentRoot /srv/cv_builder/public
    <Directory /srv/cv_builder/public>
        Require all granted
        AllowOverride None
    </Directory>
</VirtualHost>
```

Exemple Nginx + PHP-FPM (adapter le socket PHP et ajouter TLS/HTTPS) :

```nginx
server {
    listen 80;
    server_name cv.example.com;
    root /srv/cv_builder/public;
    index index.php;
    location / { try_files $uri $uri/ =404; }
    location ~ \.php$ {
        try_files $uri =404;
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
}
```

Les requêtes sont simplement `index.php`, `api.php`, `app.js` et `style.css`. Aucune règle `mod_rewrite`, `.htaccess`, `try_files /index.php` ou framework n'est nécessaire. L'application répond à la racine de ton domaine.

## Installation B — hébergement mutualisé (`public_html`) et sous-dossier

Quand ton hébergeur ne permet pas de modifier le document root, sépare le projet et les fichiers publics :

```text
/home/compte/
├── cv_builder/                   # PRIVÉ : moteur, données, variantes, config
│   ├── src/
│   ├── data/
│   ├── config/
│   │   └── local.php             # Configuration locale facultative
│   ├── var/
│   ├── legacy/
│   └── bin/
└── public_html/
    └── cv/                       # PUBLIC : https://domaine.tld/cv/
        ├── index.php
        ├── api.php
        ├── _bootstrap.php
        ├── app.js
        ├── style.css
        └── site-config.php
```

Si tu as accès au terminal de l'hébergement, une commande copie les cinq fichiers publics et crée `site-config.php` avec le chemin privé :

```bash
cd /home/compte/cv_builder
php bin/publish-web.php --webroot=/home/compte/public_html/cv
```

Sans terminal : dépose le dossier du projet **en dehors de `public_html`** par FTP/SFTP, puis copie le contenu Web (`index.php`, `api.php`, `_bootstrap.php`, `app.js`, `style.css`) dans `public_html/cv`. Copie également `public/site-config.example.php` dans `public_html/cv/site-config.php` et remplace `root` par le **chemin absolu** de ton projet privé :

```php
<?php
return ['root' => '/home/compte/cv_builder'];
```

Cette séparation garantit que `data/`, `var/`, `legacy/` et `config/local.php` ne sont pas directement servis par HTTP. Le JavaScript et les ressources CSS utilisent le chemin du sous-dossier automatiquement.

Les mêmes fichiers publics fonctionnent sous `/` ou `/cv/`, avec Apache ou Nginx. **Important :** ton hébergeur doit autoriser PHP à lire le dossier privé et à écrire dans `var/`. Si `open_basedir` est activé, ajoute ce dossier aux chemins permis.

## Interface Web locale pour développement

Toujours disponible sans Apache/Nginx :

```bash
php -S 127.0.0.1:8080 -t public
```

Ouvre `http://127.0.0.1:8080`. Aucun mot de passe applicatif n’est requis.

## Interface en ligne de commande

```bash
php bin/cv.php --list
php bin/cv.php --profile=standard --lang=fr --region=qc --format=pdf --output=cv_standard.pdf
php bin/cv.php --profile=avionics --lang=en --template=compact --format=pdf --output=cv_avionics.pdf
php bin/cv.php --profile=embedded --format=tex --output=cv_embedded.tex
php bin/cv.php --variant=v_YYYYMMDD_HHMMSS_abcdef --format=pdf --output=candidature.pdf
```

L'accès à la CLI ne nécessite ni mot de passe Web ni serveur HTTP.

## Organisation des fichiers

```text
bin/cv.php               Générateur CLI
bin/publish-web.php      Copie des fichiers Web dans un document root séparé
public/index.php         Interface simplifiée de génération
public/api.php           API (export, sauvegarde avec jeton CSRF)
public/_bootstrap.php    Recherche du répertoire privé
public/app.js            Interface et requêtes API relatives au sous-dossier
src/Builder.php          Construction des profils et variantes
src/Repository.php       Chargement des données et sauvegarde des variantes
src/PdfCompiler.php      Compilation XeLaTeX (proc_open, sans shell-escape)
config/profiles/         Profils standard et spécialisés, français/anglais
data/catalog/            Catalogue des expériences et compétences
config/local.example.php Exemple de config privée
var/variants/            Variantes sauvegardées
/tmp/cv-*/              Dossiers 0700 de compilation XeLaTeX, nettoyés automatiquement
legacy/                  Classe LaTeX et fonctions de migration (sans CV personnels)
```

Les fichiers JSON sont la source de données de la nouvelle application. Changer de profil dans l'éditeur réinitialise les personnalisations non sauvegardées : sauvegarde donc une variante avant de changer de profil.

## Tests

```bash
php tests/smoke.php
php tests/pdf_temp_test.php
python3 tests/web_hosting_test.py   # Test de bout en bout : accès sans login PHP, CSRF, API, PDF, variante et /cv/
```

`web_hosting_test.py` utilise un serveur PHP de test local et crée une variante de test. Il nécessite Python 3 pour la simulation d'hébergement et XeLaTeX pour le test PDF. La génération CLI peut aussi être testée séparément. Si XeLaTeX est indisponible, `CV_TEST_SKIP_PDF=1 python3 tests/web_hosting_test.py` vérifie les autres opérations sans valider le PDF.

## Limites

- Les données `readFlightHour.php` étaient absentes de l'archive originale. `legacy/readFlightHour.php` est un placeholder ; **aucune heure de vol n'a été inventée**.
- Le site n'a pas de gestion de comptes multiples et ne remplace pas un système d'identité pour un service public multi-utilisateur.
- Certains hébergements mutualisés désactivent `proc_open`. Ils sont incompatibles avec la génération PDF sur le serveur, même s'ils savent exécuter des scripts PHP.


## Personnalisation IA selon une offre d'emploi

Dans l'interface Web, colle l'offre, choisis **Ollama**, **Gemini**, **Groq**, **Mistral** ou **OpenRouter**, puis clique
**Proposer un CV adapté**. Le service retourne une proposition structurée
(titre, résumé, ordre/sélection des sections et expériences, reformulations).
La proposition est affichée pour vérification et **n'est appliquée qu'après
acceptation explicite**. Le PDF et les variantes utilisent ensuite le CV accepté.
Les catalogues et profils d'origine ne sont jamais réécrits.

- Prérequis : extension PHP **cURL**, PHP 8.1+, accès réseau du processus PHP
  au fournisseur choisi. Les requêtes peuvent durer jusqu'à 100 secondes.
- Ollama : installer Ollama localement et télécharger le modèle, par exemple
  `ollama pull llama3.1`. Par défaut : `http://127.0.0.1:11434`.
  Pour éviter les SSRF, seules les adresses locales prédéfinies sont autorisées.
- Gemini : variable serveur **GEMINI_API_KEY**, modèle par défaut `gemini-2.5-flash`.
- Groq : **GROQ_API_KEY**, modèle par défaut `llama-3.3-70b-versatile`.
- Mistral : **MISTRAL_API_KEY**, modèle par défaut `mistral-small-latest`.
- OpenRouter : **OPENROUTER_API_KEY**, modèle par défaut `openrouter/auto`.
- Chaque service nécessite un compte et une clé API distincts. Les modèles
  disponibles, limites gratuites et tarifs dépendent du fournisseur et peuvent évoluer.
- Copier `config/local.example.php` vers `config/local.php` pour choisir les
  modèles. Ce fichier est exclu de Git. Ne jamais exposer la clé au navigateur.
- L'offre et le contenu du CV sont transmis au fournisseur choisi. Avec Gemini, Groq, Mistral ou OpenRouter,
  les données quittent le serveur ; avec Ollama local, elles restent sur la machine.
- **Ne pas exposer publiquement une API distante potentiellement facturable sans contrôle d'accès
  au niveau Apache/Nginx.** La limite de 30 secondes par session est seulement
  une protection minimale et ne remplace pas une authentification, un quota ou
  une limitation par IP au niveau du serveur.
- Les instructions réduisent les inventions, mais **aucune IA ne garantit
  l'exactitude des reformulations**. Relire chaque proposition avant acceptation.
- Tests : `php tests/smoke.php` et `php tests/ai_tailor_test.php`.
  Les appels réels aux cinq fournisseurs nécessitent un serveur et des clés configurés.

## Historique privé des candidatures (première étape)

La génération standard reste publique. L'historique personnel demande une connexion
avec un mot de passe défini **sur le serveur**, dans `config/local.php` (jamais dans Git).
Copier les paramètres `applications` de `config/local.example.php` dans le fichier
privé existant sans écraser les autres paramètres. Créer un hachage avec :

```bash
php -r 'echo password_hash("CHANGE_ME", PASSWORD_DEFAULT), PHP_EOL;'
```

Renseigner ce résultat dans `applications.auth.password_hash`. L'authentification
de cette première version correspond à **un seul compte personnel**. Utiliser HTTPS.
L'application conserve les JSON de révision et PDF sous `var/applications/documents/`,
hors du répertoire web, et ignore les fichiers privés dans Git. Prévoir des sauvegardes
de **ce répertoire complet**, en plus des bases de données.

Trois backends peuvent être activés indépendamment : `json`, `sqlite` et
`mariadb`. `applications.primary` désigne le backend faisant autorité. Les autres
reçoivent une copie après chaque écriture. Si une copie échoue, l'API indique
`pendingCopies` ; **aucun rattrapage automatique n'est encore disponible**.
Ne pas basculer le principal vers un backend secondaire avant une migration vérifiée.
Le stockage MariaDB utilise PDO MySQL et suppose une base déjà créée avec les droits
de création de table ; SQLite nécessite PDO SQLite. Les PDF restent des fichiers
privés locaux, même avec MariaDB comme principal.

Les candidatures sont enregistrées avec identifiant stable, révision, état du CV,
offre, entreprise, poste et statut. Une modification avec une ancienne révision est
refusée plutôt qu'écrasée. La suppression est logique (tombstone) et les anciennes
révisions JSON/PDF restent dans les archives privées. Cette étape **ne fournit pas**
encore de synchronisation hors ligne, de fusion de conflits, de reprise des copies,
de migration automatique entre backends ou de restauration via l'interface.

Test de stockage (PHP CLI et PDO SQLite nécessaires) :

```bash
php -d zend.assertions=1 -d assert.exception=1 tests/applications_test.php
```

## Catalogues historiques versionnés — source unique

Les données professionnelles originales de `site.zip` (84 entrées FR et 84 EN) ainsi que les six profils sont désormais **commitées dans ce dépôt** sur `chatgpt` :

- `data/catalog/fr.json` et `data/catalog/en.json` : expériences, dates, descriptions, compétences, diplômes et projets.
- `config/profiles/{standard,devops,embedded,avionics,pilot,uav}.json` : présentation/ordre des rubriques selon la spécialisation.

**Modifier l'information à un seul endroit :** les deux catalogues JSON de ce dépôt. Le générateur produit les CV complets, et le portfolio `dangherve/website` lit ces mêmes fichiers pour afficher une version abrégée des expériences, tags et projets correspondants. Ne pas dupliquer les entrées historiques dans `website/data/fr.php` et `website/data/en.php`.

Les modifications faites directement sur les JSON peuvent être commitées et déployées normalement. La page d'administration `website/admin/cv-catalog.php` édite aussi ces fichiers sur le serveur, mais ses modifications restent locales jusqu'à leur commit/synchronisation Git. Les variantes de candidature et leurs réécritures IA restent séparées des données source.

Vérification des références du catalogue :

```bash
php bin/check-catalog.php
php tests/smoke.php
```

Le fichier `config/local.php` n'est **pas** commité : il contient l'identité, les coordonnées éventuelles et les secrets/jetons de fournisseurs IA. Les coordonnées historiques, potentiellement périmées, n'ont pas été récupérées automatiquement. Les catalogues/profils versionnés ne contiennent pas d'adresses e-mail ni de clés d'API.

Les heures de vol du site web continuent de provenir du fichier ODS existant et ne sont pas copiées dans ce catalogue.

## Projection website depuis la source JSON unique

Les métadonnées `website.experienceGroup`, `website.skillGroups` et `website.projectId` dans les catalogues FR/EN déterminent quelles fiches apparaissent sur le portfolio. Les faits (titre, dates, employeur, descriptions, réalisations, mots-clés) restent dans ces mêmes fiches JSON. Le site ne maintient plus de deuxième historique professionnel dans ses fichiers PHP. Les projets sans correspondance CV, les médias et les textes de présentation restent propres au site.
