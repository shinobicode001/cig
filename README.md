# cig
# 🏛️ Système de Gestion d'État Civil

Application web développée en PHP et MySQL permettant la gestion complète et centralisée des actes et registres d'état civil (naissances, décès, certificats, extraits, déclarants, officiers, bureaux, découpage administratif et établissements de santé), sécurisée par une authentification à deux facteurs (2FA).

---

## ✨ Fonctionnalités principales

### 🔐 Sécurité & Authentification
* **Authentification à deux facteurs (2FA)** compatible avec **Google Authenticator** (standard TOTP / RFC 6238).
* **Contrôle d'accès et protection :** gestion fine des droits par profil (`administrateur` / `agent`) et sécurisation des pages.
* **Journalisation et alertes :** suivi des connexions et gestion des alertes système.

### 📋 Gestion des actes d'état civil
* **Naissances :** enregistrement des nouveau-nés, gestion des certificats et délivrance des extraits de naissance.
* **Décès :** déclaration des décès, gestion des certificats et délivrance des attestations de décès.
* **Déclarants & Registres :** suivi des déclarants et gestion des registres par bureau d'état civil.

### 🏢 Administration & Référentiels
* **Découpage territorial :** gestion des régions, départements et communes.
* **Structures & Personnel :** gestion des bureaux d'état civil, des établissements de santé, des officiers d'état civil et de leurs comptes utilisateurs.
* **Tableau de bord :** vue synthétique et statistiques dynamiques selon le rôle de l'utilisateur connecté.

---

## 🛠️ Technologies utilisées

* **Backend :** PHP 8.x (MySQLi avec requêtes préparées)
* **Base de données :** MySQL / MariaDB
* **Frontend :** HTML5, CSS3 (`style.css`, `tableau_bord.css`)
* **Serveur local :** XAMPP (Windows) / LAMPP (Linux)
* **Sécurité :** Hachage sécurisé des mots de passe, sessions PHP, TOTP (Google Authenticator)

---

## ⚙️ Installation et configuration en local

### 1. Prérequis
* PHP 8.0 ou supérieur
* MySQL ou MariaDB
* Serveur Apache (XAMPP ou LAMPP)

### 2. Déploiement des fichiers
1. Placer le dossier `gestion_etat_civil` dans le répertoire web du serveur :
   * **Linux (LAMPP) :** `/opt/lampp/htdocs/gestion_etat_civil`
   * **Windows (XAMPP) :** `C:\xampp\htdocs\gestion_etat_civil`
2. Sur Linux, vérifier les droits d'accès aux fichiers :
   ```bash
   sudo chmod -R 755 /opt/lampp/htdocs/gestion_etat_civil
   ```

### 3. Base de données
1. Ouvrir **phpMyAdmin** (`http://localhost/phpmyadmin`).
2. Créer une base de données nommée `gestion_etat_civil` (interclassement `utf8mb4_general_ci`).
3. Importer le fichier `.sql` de la base de données.
4. *(Note Linux)* Veiller à ce que la casse des noms de tables dans la base (en minuscules) corresponde aux requêtes SQL du code PHP.

### 4. Configuration de la connexion
Vérifier les paramètres de connexion dans `connexion.php` :
```php
$host = "localhost";
$user = "root";
$password = "";
$database = "gestion_etat_civil";
```

---

## 📱 Première connexion et configuration Google Authenticator

1. Ouvrir l'application dans le navigateur : `http://localhost/gestion_etat_civil/`
2. Saisir son nom d'utilisateur et son mot de passe sur `login.php`.
3. Lors de la **première connexion**, un **QR Code** et une **clé secrète** s'affichent sur `verification_2fa.php` :
   * Ouvrir l'application **Google Authenticator** sur mobile.
   * Scanner le QR Code (ou saisir manuellement la clé affichée).
   * Entrer le code à 6 chiffres généré pour accéder au tableau de bord.

*(Pour réinitialiser la 2FA d'un ou de tous les comptes, remettre la colonne `secret_2fa` à `NULL` dans la table `utilisateur`.)*

---

## 📁 Structure du projet

```text
gestion_etat_civil/
├── index.php                       # Point d'entrée de l'application
├── login.php                       # Page d'authentification
├── verification_2fa.php            # Vérification 2FA (Google Authenticator)
├── totp.php                        # Algorithme TOTP (génération et validation de codes)
├── deconnexion.php                 # Fermeture de session
├── connexion.php                   # Connexion à la base de données MySQL
├── droits.php                      # Gestion des permissions et du bureau actif
├── protection.php                  # Sécurisation des accès aux pages
├── tableau_bord.php                # Tableau de bord principal et statistiques
├── alertes.php                     # Gestion des alertes
├── enregistrement_nouveau_ne.php   # Enregistrement des naissances
├── certificats_naissance.php       # Gestion des certificats de naissance
├── extrait_naissance.php           # Délivrance des extraits de naissance
├── deces.php                       # Enregistrement des décès
├── certificats_deces.php           # Gestion des certificats de décès
├── attestation_deces.php           # Délivrance des attestations de décès
├── declarants.php                  # Gestion des déclarants
├── registres.php                   # Gestion des registres d'état civil
├── bureaux.php                     # Gestion des bureaux d'état civil
├── etablissements.php              # Gestion des établissements de santé
├── officiers.php                   # Gestion des officiers d'état civil
├── comptes_officiers.php           # Gestion des comptes utilisateurs / agents
├── regions.php                     # Gestion des régions
├── departements.php                # Gestion des départements
├── communes.php                    # Gestion des communes
├── style.css                       # Feuille de style globale
└── tableau_bord.css                # Feuille de style du tableau de bord
```

---

## 👨‍💻 Auteur

GROUPE 29– Conception et développement
