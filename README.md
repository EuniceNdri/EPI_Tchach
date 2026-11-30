# 📘 Documentation du Projet – Forum de l'École

> **Architecture MVC + Organisation Git/GitHub**

---

## 📑 Table des matières

1. [Présentation de l'Architecture MVC](#1--présentation-de-larchitecture-mvc)
2. [Structure des dossiers](#2--structure-des-dossiers)
3. [Organisation Git & GitHub](#3--organisation-git--github)
4. [Règles d'équipe](#4--règles-déquipe)
5. [Résumé rapide des commandes](#5--résumé-rapide-des-commandes)
6. [Base de données et migrations](#6--base-de-données-et-migrations)
7. [Tester sur un téléphone ou un autre PC](#7--tester-sur-un-téléphone-ou-un-autre-pc-même-wi-fi)
8. [Pièces jointes](#8--pièces-jointes)
9. [Recherche](#9--recherche)

---

## 1. 🏗️ Présentation de l'Architecture MVC

Ce projet suit le pattern **MVC** (Modèle – Vue – Contrôleur).
L'objectif est de séparer clairement les responsabilités pour rendre le code plus propre, maintenable et évolutif.

### Schéma du fonctionnement

```
Navigateur
    ↓
public/index.php          ← Point d'entrée unique (Front Controller)
    ↓
Controller                ← Traite la demande de l'utilisateur
    ↓
Model                     ← Communique avec la base de données
    ↓
View                      ← Génère le HTML à afficher
    ↓
Navigateur (réponse)
```

---

## 2. 📁 Structure des dossiers

```
EPI_Tchach/
│
├── config/                       → Configuration de l'application
│   └── database.php              → Connexion à la base de données (PDO)
│
├── app/
│   ├── Bootstrap.php             → Session, configuration et helpers communs
│   ├── Controllers/              → Contrôleurs HTTP
│   ├── Models/                   → Accès aux données
│   ├── Services/                 → Logique métier réutilisable
│   ├── Middleware/               → Contrôles d'accès
│   └── Helpers/                  → Fonctions utilitaires
├── routes/
│   └── web.php                   → Déclaration centralisée des routes
├── resources/views/              → Affichage et composants réutilisables
│   ├── desktop/                 → Pages du frontend ordinateur
│   │   ├── admin/               → Administration
│   │   ├── auth/                → Connexion, inscription et récupération
│   │   ├── partials/            → Composants communs aux pages desktop
│   │   └── profile/             → Profil utilisateur
│   └── smartphone/              → Pages indépendantes du frontend smartphone
│       ├── auth/                → Connexion, inscription et récupération mobile
│       └── partials/            → Composants du frontend smartphone
│
├── public/                       → Seul dossier accessible depuis le navigateur
│   ├── index.php                → Point d'entrée de toute l'application
│   ├── .htaccess                → Réécriture d'URL (tout passe par index.php)
│   └── assets/
│       ├── css/
│       │   ├── desktop/         → Styles ordinateur
│       │   └── smartphone/      → Styles smartphone (dont auth-base.css)
│       ├── js/
│       │   ├── desktop/         → Scripts ordinateur
│       │   └── smartphone/      → Scripts smartphone (dont auth.js)
│       └── images/
│   └── uploads/                  → Fichiers utilisateurs
│
├── storage/                      → Logs et cache non publics
│
├── .htaccess                     → Redirige vers public/
├── .gitignore
└── README.md
```

### Rôle précis de chaque dossier

| Dossier | Rôle principal | Qui y touche le plus ? |
|---------|---------------|----------------------|
| `config/` | Paramètres de l'application (BDD, constantes...) | Tout le monde (avec précaution) |
| `app/Controllers/` | Reçoit la demande et appelle les services/modèles | Développeurs backend |
| `app/Models/` | Contient l'accès aux données | Développeurs backend |
| `app/Services/` | Centralise la logique métier réutilisable | Développeurs backend |
| `resources/views/` | Contient le HTML + petits bouts de PHP d'affichage | Développeurs frontend |
| `routes/web.php` | Déclare les routes applicatives | Développeurs backend |

### Organisation frontend

Les assets frontend sont organisés par portée :

- `public/assets/css/theme.css` et `feedback.css` sont globaux.
- `public/assets/css/desktop/` contient les styles par domaine.
- `public/assets/css/smartphone/` contient les styles mobiles.
- `public/assets/js/desktop/` et `public/assets/js/smartphone/` suivent la même séparation.
- `resources/views/partials/frontend-assets.php` charge les assets globaux puis ceux déclarés par la page.
- `resources/views/components/` est réservé aux fragments HTML réutilisables.

Les interactions de messagerie et de notifications sont chargées depuis
`public/assets/js/desktop/messages.js` et
`public/assets/js/desktop/notifications.js`, plutôt que d’être maintenues dans
les vues.

### Services et API JSON

Les services orchestrent les règles qui utilisent plusieurs modèles :

- `NotificationService` : compte et mise à jour des notifications ;
- `MentionService` : recherche, validation et enregistrement des mentions ;
- `PublicationService` : coordination des tags, mentions et notifications ;
- `RoleService` : vérification des accès liés aux rôles.

Les premiers endpoints JSON sont déclarés dans `routes/web.php` :

| Endpoint | Méthode | Contrôleur |
|---|---|---|
| `/api/notifications/unread-count` | GET | `NotificationApiController` |
| `/api/reactions` | POST | `ReactionApiController` |
| `/api/mentions/search` | GET | `MentionApiController` |

Les endpoints exigent une session authentifiée. L’API des réactions réutilise
les contrôles d’accès du contrôleur HTML existant afin de conserver le même
comportement et les mêmes permissions.

### Routage et middlewares

`index.php` charge le bootstrap, récupère la route puis délègue son exécution à
`app/Routing/Router.php`. Les routes existantes restent déclarées sous forme de
tableau dans `routes/web.php` afin de préserver les URLs historiques.

Les routes applicatives sont protégées par `auth` par défaut. Les routes de
connexion utilisent `guest`, les routes `/admin/*` utilisent `admin`, et les
tableaux de bord de délégué utilisent `role:delegue_de_classe`. Les contrôleurs
conservent leurs vérifications métier détaillées lorsqu'une permission dépend
de la zone, de la catégorie ou de la ressource ciblée.
| `public/` | Fichiers publics (CSS, JS, images, `index.php`) | Tout le monde |
| `public/index.php` | Routeur principal de l'application | Développeurs backend |

---

## 3. 🔀 Organisation Git & GitHub

### 3.1 Stratégie de branches

Nous utilisons une stratégie simple et claire adaptée à un projet scolaire en équipe.

| Branche | Utilité | Qui y pousse ? |
|---------|---------|---------------|
| `main` | Version stable (celle qui fonctionne) | Seulement après validation |
| `develop` | Branche de développement principale | Tout le monde (via Merge Request) |
| `prenom/...` | Branches de travail individuelles | Chaque membre |

### 3.2 Convention de nommage des branches (⚠️ OBLIGATOIRE)

**Format strict :**

```
prenom/type/nom-de-la-fonctionnalite
```

**Types autorisés :**

| Type | Description |
|------|-------------|
| `feature/` | Nouvelle fonctionnalité |
| `fix/` | Correction de bug |
| `refactor/` | Amélioration du code sans changer le comportement |
| `style/` | CSS / design uniquement |
| `docs/` | Documentation |
| `chore/` | Configuration, fichiers divers |

**Exemples concrets :**

| Membre | Exemple de branche |
|--------|-------------------|
| Momo | `momo/feature/authentification` |
| Momo | `momo/feature/systeme-reactions` |
| Sarah | `sarah/feature/zones-categories` |
| Jean | `jean/fix/upload-fichier` |
| Sarah | `sarah/style/page-connexion` |
| Shadow | `shadow/feature/authentification` |
| Momo | `momo/docs/mise-a-jour-readme` |

> **⚠️ Important :** Toujours mettre son prénom en minuscule au début de la branche.

### 3.3 Workflow de travail recommandé

```bash
# 1. Se mettre à jour avant de commencer
git checkout develop
git pull origin develop

# 2. Créer sa branche de travail
git checkout -b prenom/feature/nom-fonctionnalite

# 3. Travailler sur les fichiers...

# 4. Voir ce qui a été modifié
git status

# 5. Ajouter les fichiers
git add .

# 6. Faire un commit clair
git commit -m "feat: ajout de l'authentification avec email institutionnel"

# 7. Envoyer sa branche sur GitHub
git push -u origin prenom/feature/nom-fonctionnalite
```

Ensuite, on crée une **Pull Request** (ou Merge Request) vers la branche `develop`.

### 3.4 Convention des messages de commit

Nous utilisons le format **Conventional Commits** :

| Préfixe | Signification | Exemple |
|---------|--------------|---------|
| `feat:` | Nouvelle fonctionnalité | `feat: ajout du système de réactions` |
| `fix:` | Correction de bug | `fix: correction de la validation email` |
| `docs:` | Documentation | `docs: mise à jour du README` |
| `style:` | CSS / mise en page | `style: amélioration du header mobile` |
| `refactor:` | Amélioration du code | `refactor: simplification du modèle User` |
| `chore:` | Tâches diverses | `chore: ajout du fichier .gitignore` |

> **💡 Bonne pratique :** Tu peux aussi indiquer ton prénom dans le commit :
> ```bash
> git commit -m "feat(shadow): ajout de l'authentification"
> ```

### 3.5 Fichier `.gitignore` recommandé

Créer un fichier `.gitignore` à la racine avec au minimum :

```gitignore
# Fichiers système
.DS_Store
Thumbs.db

# IDE
.vscode/
.idea/
*.sublime-project
*.sublime-workspace

# Dépendances
/vendor/
node_modules/

# Fichiers d'environnement
.env
.env.local

# Logs
*.log

# Fichiers uploadés (si stockés localement)
/public/uploads/
```

---

## 4. ✅ Règles d'équipe (à respecter)

- ❌ **Ne jamais** travailler directement sur `main` ou `develop`.
- ✅ **Toujours** créer une branche avec son prénom.
- ✅ Faire des **commits réguliers** et clairs.
- 🔄 Avant de commencer une nouvelle tâche, toujours faire un `git pull` sur `develop`.
- 📬 Une fois la fonctionnalité terminée → créer une **Pull Request** vers `develop`.
- 👀 Ne pas merger soi-même sa Pull Request (demander une **relecture** si possible).

---

## 5. ⌨️ Résumé rapide des commandes

```bash
git status
git checkout develop
git pull origin develop
git checkout -b prenom/feature/nom-fonctionnalite
git add .
git commit -m "feat: description claire"
git push -u origin prenom/feature/nom-fonctionnalite
```

## 6. Base de données et migrations

Pour mettre à jour une base existante, exécuter les migrations dans l'ordre :

```bash
mysql -u nom_utilisateur -p nom_base < database/migrations/20261102_add_filieres.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261102_add_forum_features.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261105_add_salon_interactions.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261107_add_landing_management.sql
mysql -u nom_utilisateur -p nom_base < migrations/20261108_social_friends_messages.sql
mysql -u nom_utilisateur -p nom_base < migrations/20261108_private_message_deletions.sql
mysql -u nom_utilisateur -p nom_base < migrations/20261108_private_message_attachments.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261108_add_publication_tags_mentions.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261108_add_attachment_media_metadata.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261109_align_school_roles.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261110_enforce_delegation_assignments.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261121_add_binomages.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261121_add_stories.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261128_restore_zone_administrator_role.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261128_zone_administrators.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261129_zone_join_requests_and_links.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261129_add_password_reset_codes.sql
mysql -u nom_utilisateur -p nom_base < database/migrations/20261130_add_zone_publication_pins.sql
```

La migration `20261128_restore_zone_administrator_role.sql` rétablit temporairement `admin_zone` dans l'énumération historique. La migration `20261128_zone_administrators.sql` déplace ensuite les administrateurs locaux dans une table dédiée, garantit l’appartenance des créateurs à leur zone et convertit les anciens rôles `admin_zone` en rôles `membre`. Les rôles institutionnels restent indépendants des droits d’administration locale.

La migration `20261129_zone_join_requests_and_links.sql` ajoute les demandes d’accès aux zones privées et les liens de partage. Les membres peuvent inviter par nom, courriel ou matricule ; une invitation en zone publique ajoute directement la personne, tandis qu’une demande en zone privée doit être approuvée par un administrateur de cette zone.

La migration `20261129_add_password_reset_codes.sql` active la vérification des codes de récupération avant la réinitialisation d’un mot de passe. Les codes à 6 chiffres expirent après 10 minutes, sont limités à 5 essais et ne peuvent être renvoyés qu’une fois par minute. Le serveur doit disposer d’un transport compatible avec `mail()` ; définir `MAIL_FROM` dans l’environnement avec une adresse d’expédition valide est recommandé.

La migration `20261130_add_zone_publication_pins.sql` ajoute l’épinglage local des publications dans la gestion des zones, sans modifier leur statut de résolution ou de fermeture.

Sauvegardez la base avant toute migration. La première migration crée `filieres`, ajoute `utilisateurs.filiere_id` et relie les inscriptions étudiantes existantes sans supprimer la colonne historique `filiere`. Les migrations suivantes ajoutent les fonctionnalités du forum, les interactions des salons, les réglages administrables de la landing, les tables d’amitié et de messagerie privée, les suppressions et pièces jointes des messages, les tags et mentions, la classification image/document et l'ordre des pièces jointes, puis alignent les rôles de compte et les responsabilités par zone. La migration des rôles convertit les anciens comptes `moderateur` et `delegue_general` en comptes étudiants. La migration `20261110_enforce_delegation_assignments.sql` applique ensuite les règles d’attribution : un seul Délégué Général, un seul Délégué de classe par filière, un Délégué de classe étudiant rattaché à sa propre filière et automatiquement membre de la zone Délégation. Si plusieurs Délégués Généraux existent lors de cette migration, le compte ayant l’identifiant le plus élevé est conservé. La migration `20261121_add_binomages.sql` ajoute `utilisateurs.annee` (nullable pour préserver les comptes existants) et la table `binomages`. La migration `20261121_add_stories.sql` ajoute les stories éphémères et leurs vues. L'application doit imposer l'année d'étude à la création des nouveaux comptes étudiants et vérifier la filière et les années avant une demande. Ne pas utiliser `database.sql` pour mettre à jour une base existante : ce script initialise une base et commence par la supprimer.

Les responsabilités ne sont modifiables que depuis l’administration. Les rôles de compte restent Étudiant, Professeur et Administrateur; Délégué Général et Délégué de classe sont des responsabilités d’élèves dans `appartenance_zones`. Le Délégué Général voit l’activité globale sans pouvoir modérer. Un Délégué de classe ne peut modérer que les signalements de sa filière.

---

## 7. Tester sur un téléphone ou un autre PC (même Wi-Fi)

Depuis la racine du projet, démarrez le serveur de développement :

```bash
./dev-server.sh
```

Le terminal affiche une adresse locale, par exemple `http://192.168.1.20:8000`. Ouvrez cette adresse sur le téléphone ou l'autre ordinateur, connecté au même réseau Wi-Fi. Le site choisit automatiquement son affichage mobile ou ordinateur selon l'appareil. Après avoir modifié les fichiers du projet, actualisez la page pour voir les changements.

Il faut PHP en ligne de commande. Pour utiliser un autre port, lancez par exemple `PORT=8080 ./dev-server.sh`. Si l'adresse ne répond pas, vérifiez que les appareils sont sur le même Wi-Fi et que le pare-feu du PC autorise ce port.

Ce serveur est destiné aux essais sur un réseau de confiance uniquement ; ne l'utilisez pas pour héberger le site en production.

## 8. 📎 Pièces jointes

Les publications et commentaires peuvent recevoir jusqu'à cinq fichiers par envoi,
avec une taille maximale de 10 Mo par fichier. Les formats autorisés sont les PDF,
documents Office, fichiers texte, archives ZIP et images courantes.

Chaque fichier est contrôlé côté serveur (erreur d'upload, extension, type MIME réel
et taille), renommé avec un identifiant aléatoire, puis enregistré dans
`../epi-tchach-storage/attachments/`, hors du dépôt et du dossier public. Cette
destination peut être remplacée avec la variable d'environnement
`EPI_PRIVATE_STORAGE`. La table `pieces_jointes` conserve le nom original, le type,
la taille, la classification image/document, l'ordre d'affichage et le lien vers
la publication ou le commentaire concerné. Les photos de profil restent gérées
par `utilisateurs.avatar_url` et sont recadrées/redimensionnées en 400 × 400 pixels.
Le traitement des photos de profil nécessite l'extension PHP GD.

Les nouvelles pièces jointes ne sont pas servies directement : le téléchargement
passe par la route contrôlée `attachment/download/{id}`. Les anciennes pièces
jointes encore présentes dans `public/uploads/` sont bloquées en accès direct sous
Apache et restent téléchargeables après contrôle d'accès. Configurez le serveur de
production pour que le dossier de stockage privé ne soit pas exposé comme racine web.
Dans le Salon, la rubrique « Documents partagés » classe les pièces jointes
selon leur salon/catégorie et permet d'ouvrir les PDF en aperçu ou de les télécharger.

Les discussions ouvrent un panneau latéral pour lire et écrire des commentaires;
les commentaires peuvent être aimés et le plus aimé devient automatiquement la
solution. Les annonces acceptent uniquement les likes. Les publications de type
question sont des sondages avec 2 à 10 choix et un vote par membre, modifiable.

## 9. 🔎 Recherche

Depuis le Salon Général, la recherche permet de retrouver les publications par
titre, contenu, auteur, catégorie, tag ou nom de pièce jointe. Les résultats sont
chargés côté serveur avec des requêtes préparées et sont limités à dix résultats
par page.

Les fichiers associés apparaissent dans les résultats avec leur nom et un lien de
téléchargement contrôlé. Une recherche vide réaffiche le flux habituel et un
message explicite est affiché lorsqu'aucun résultat ne correspond à la recherche.

> 📅 *Document mis à jour – Octobre 2026*
> 📚 *Projet Forum de Discussion et d'Entraide – École*