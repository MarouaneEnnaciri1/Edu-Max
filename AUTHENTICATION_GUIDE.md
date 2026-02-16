# 📚 Guide d'Installation - Système de Connexion EduMax

## ✅ Étapes de configuration

### 1️⃣ Créer les tables de la base de données

Accédez à cette URL pour créer automatiquement les tables :
```
http://localhost/EduMax/setup.php
```

Cette action créera deux tables :
- **utilisateurs** : pour stocker les informations des étudiants et professeurs
- **inscription** : pour les demandes de contact

### 2️⃣ Accéder à la page de connexion

Les utilisateurs peuvent accéder à la page de connexion de plusieurs façons :

#### Option A : Via le bouton "Commencer" dans index.php
- Cliquez sur le bouton "Commencer" dans la navbar
- Sélectionnez l'option correspondante (Connexion Étudiant, Inscription, etc.)

#### Option B : Lien direct
- **Étudiants** : `http://localhost/EduMax/login.php?type=etudiant`
- **Professeurs** : `http://localhost/EduMax/login.php?type=professeur`

### 3️⃣ Types d'utilisateurs

#### 👨‍🎓 Étudiant
- Accès au dashboard d'apprenant
- Suivi des cours
- Accès aux devoirs et ressources
- Dashboard : `dashboard-etudiant.php`

#### 👨‍🏫 Professeur
- Accès au dashboard pédagogue
- Création et gestion de cours
- Gestion des étudiants
- Évaluation des devoirs
- Dashboard : `dashboard-prof.php`

## 📁 Fichiers créés

### Pages principales
- **login.php** - Page de connexion/inscription pour étudiants et professeurs
- **setup.php** - Configuration de la base de données
- **dashboard-etudiant.php** - Tableau de bord pour les étudiants
- **dashboard-prof.php** - Tableau de bord pour les professeurs

### Modifications
- **index.php** - Ajout d'un menu déroulant avec options de connexion/inscription

## 🔐 Sécurité

- ✅ Mots de passe hashés avec `password_hash()` (algorithme par défaut PHP)
- ✅ Vérification des mots de passe avec `password_verify()`
- ✅ Gestion des sessions sécurisée
- ✅ Validation des emails (contrôle d'unicité)
- ✅ Protection contre les injections SQL (requêtes préparées)

## 🎯 Fonctionnalités

### Connexion
- Authentification par email et mot de passe
- Vérification du type d'utilisateur (Étudiant/Professeur)
- Redirection automatique vers le dashboard approprié

### Inscription
- Création de nouveaux comptes
- Validation des mots de passe (minimum 6 caractères)
- Vérification de la confirmation du mot de passe
- Contrôle de l'unicité de l'email

### Sessions
- Stockage des informations utilisateur en session
- Déconnexion sécurisée
- Protection des pages (vérification de session)

## 🔗 URLs importantes

| Page | URL | Accès |
|------|-----|-------|
| Accueil | `/index.php` | Public |
| Connexion Étudiant | `/login.php?type=etudiant` | Public |
| Connexion Professeur | `/login.php?type=professeur` | Public |
| Dashboard Étudiant | `/dashboard-etudiant.php` | Réservé aux étudiants |
| Dashboard Professeur | `/dashboard-prof.php` | Réservé aux professeurs |
| Configuration | `/setup.php` | Admin (à exécuter une fois) |

## 💡 Prochaines étapes

1. Exécutez `setup.php` pour créer les tables
2. Testez l'inscription/connexion via `login.php`
3. Vérifiez les redirections automatiques vers les dashboards
4. Personnalisez les dashboards selon vos besoins

## 🐛 Dépannage

### Erreur : "Table doesn't exist"
→ Exécutez `setup.php` pour créer les tables

### Erreur : "Email ou mot de passe incorrect"
→ Vérifiez que le compte existe et utilisez les bonnes identifiants

### La déconnexion ne fonctionne pas
→ Vérifiez que les sessions PHP sont activées dans `php.ini`

---

**Développé avec ❤️ pour EduMax**
