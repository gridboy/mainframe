# Mainframe : questionnaire d'évaluation en ligne

Application PHP qui fait passer aux stagiaires le questionnaire d'évaluation de la formation écoconception mainframe. Le formateur ouvre une session, les stagiaires répondent, puis il consulte les scores et les exporte en Excel.

En production : https://mainframe.isit-europe.org/ (OVH mutualisé, cluster128).

## Contenu

| Fichier | Rôle |
|---|---|
| `mainframe/index.php` | Page des stagiaires : identification, questionnaire, score et corrigé. |
| `mainframe/questions.php` | Questions, réponses et barème. |
| `mainframe/admingg.php` | Administration : sessions, résultats, statistiques. |
| `mainframe/xlsx.php` | Export Excel des résultats. |
| `mainframe/lib.php` | Base SQLite, session PHP, jeton CSRF. |
| `mainframe/config.php` | Réglages : chemin de la base, titre, durée, seuils. |
| `mainframe-data/` | Dossier de la base `quiz.sqlite`, hors du dossier publié. |

## Prérequis

- PHP 8.1 ou plus, avec l'extension `pdo_sqlite`.
- Apache avec `mod_rewrite` (les `.htaccess` forcent HTTPS et bloquent l'accès à la base). Sous nginx, placez la base hors de la racine web.

## Réinstaller

1. Copiez `mainframe/` à la racine du site et `mainframe-data/` à côté, hors de la racine web :
   ```bash
   rsync -a mainframe/ serveur:mainframe/
   ssh serveur 'mkdir -p mainframe-data && chmod 700 mainframe-data'
   ```
2. Vérifiez `DB_PATH` dans `mainframe/config.php`. Par défaut, la base se trouve dans `../mainframe-data/quiz.sqlite`.
3. Ouvrez le site : l'application crée la base et ses tables au premier appel.
4. Pour restaurer des résultats, copiez une sauvegarde de `quiz.sqlite` dans `mainframe-data/`.

## Sauvegarder les résultats

Le dépôt ne contient pas la base, qui porte des données personnelles. Sauvegardez-la depuis le serveur :

```bash
scp serveur:mainframe-data/quiz.sqlite "quiz-$(date +%F).sqlite"
```

## Sécurité

`admingg.php` n'a pas de mot de passe : seule son adresse la protège. Ne la diffusez pas.
