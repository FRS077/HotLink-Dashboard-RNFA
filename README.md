# HotLink Dashboard RNFA

Tableau de bord web des **HotLinks du réseau RNFA** ([rnfa.fr](https://rnfa.fr)) : hotspots radioamateur
SVXLink sur Orange Pi Zero avec module SA818 / SA868.

Création de **FRS077 Romuald** pour les hotspots HotLink du groupe RNFA.

| Statut — thème Titane (sombre) | Statut — thème Jour (clair) |
|:---:|:---:|
| ![Page Statut, thème sombre](doc/captures/statut-titane.jpg) | ![Page Statut, thème clair](doc/captures/statut-jour.jpg) |
| **Écran de station** | **Historique du trafic** |
| ![Écran de station](doc/captures/ecran-de-station.jpg) | ![Historique du trafic](doc/captures/historique-jour.jpg) |

---

## Sommaire

1. [Fonctionnalités](#fonctionnalités)
2. [Matériel et logiciels](#matériel-et-logiciels)
3. [Installation](#installation)
4. [Mettre à jour](#mettre-à-jour)
5. [Sauvegarde et restauration](#sauvegarde-et-restauration)
6. [Dépannage](#dépannage)
7. [Publier une nouvelle version (mainteneurs)](#publier-une-nouvelle-version-mainteneurs)
8. [Remarques](#remarques)
9. [Contact, crédits et licence](#contact-crédits-et-licence)

---

## Fonctionnalités

**Station**
- **Statut** en tuiles façon instruments : nom d'hôte, temps en ligne, CPU et température (avec courbe des 10 dernières minutes), Wi-Fi, IP externe, GPIO, SA818, SVXLink, réflecteur, indicatif, GPS, noyau, espace libre, système de fichiers, version.
- **Dernier trafic** en direct : indicatif en émission sur afficheur LCD, chrono, S-mètre animé pendant l'émission *(décoratif : SVXLink ne fournit pas le niveau de signal)*.
- **Historique du trafic** : derniers passages (heure, indicatif, TG, durée) et **temps d'émission du jour**, lus dans le journal SVXLink.
- **Écran de station** plein écran pour tablette ou écran du shack (menu *Écran de station*).
- **Envoi DTMF** : TG du serveur (59, 62, 99, 100, 101, 102), perroquet, météo, IP, température, ventilateur, redémarrage…
- **Horloge** temps réel : heure du HotLink (fuseau réglé dans Config) et heure UTC, dans la barre latérale ou en bandeau.

**Configuration**
- Wi-Fi (scan, réseaux, WPS), SVXLink avec profils, programmation SA818 / SA868 (mémoires, bandes UHF / VHF), APRS, infos du node.
- Contrôle audio (alsamixer), fuseau horaire, mot de passe du Dashboard, éléments affichés sur la page Statut.
- **Sauvegarde / restauration** de toute la configuration en un fichier.
- **Mise à jour** du Dashboard en un clic, et **mise à jour automatique** chaque nuit (interrupteur dans Config).
- **Version automatique** (`2.0`, `2.0.1`, `2.0.2`… avec la date) affichée en bas des pages ; **nouvelle version** signalée par un point discret sur *Mise à jour* et un lien en bas de page (vérification sur GitHub, au plus une fois par heure).
- **Profils SVXLink avec code DTMF** : chaque profil reçoit un code `9…#` (automatique ou choisi à la création ;
  93, 939, 97 et 98 sont réservés). Cliquer sur le profil dans la page DTMF fait passer le HotLink sur
  ce réflecteur.
- **Position** (menu 07) : interrupteur `LOCATION_INFO` (envoi de la position du HotLink au réseau APRS
  et à la carte EchoLink) et réglage de la section `[LocationInfo]` de `rolink.conf`, avec explications en
  mode débutant et convertisseur de coordonnées GPS. Seules ces lignes sont modifiées
  (copie de sécurité au premier enregistrement : `rolink.conf.avant-position`).
- **Sons HotLink** : à la connexion au réflecteur et à la perte du réseau, le HotLink joue
  `connexion.wav` et `perte-reseau.wav`, s'ils ont été placés dans
  `/opt/rolink/share/sounds/fr_FR/Core/`. Seules les lignes de notes de `ReflectorLogic.tcl`
  sont remplacées (sauvegarde : `ReflectorLogic.tcl.avant-sons`) ; sans les WAV, les notes
  d'origine de RoLink jouent.
- **Page DTMF** : clavier à l'écran (ou celui de l'ordinateur), changement de TG en un clic, fonctions du HotLink (perroquet, météo, IP, température…) et journal des envois.
- **TG affiché** à côté de l'indicatif dans « Dernier trafic ».
- **Léger pour l'Orange Pi** : flux en direct sans processus qui s'accumulent, journal lu sans être chargé en entier, pas d'attente quand Internet est coupé.
- **Alerte** en haut des pages si SVXLink est arrêté, si le réflecteur est déconnecté ou en cas de problème GPIO.
- **Mot de passe** facultatif, enregistré **chiffré** ; toutes les pages et actions du Dashboard sont alors protégées.

**Interface**
- Design « transceiver » : thème **Titane** (sombre) et **Jour** (clair), bouton ☀ / ☾. Le choix est mémorisé par navigateur.
- Entièrement en français, utilisable sur téléphone.
- Polices installées localement : fonctionne sans accès à Internet.
- Journaux, terminal web, aide intégrée.

---

## Matériel et logiciels

- **Orange Pi Zero** (LTS 256 / 512 Mo)
- Module radio **SA818 / SA868** (version UHF ou VHF)
- **Armbian** Buster / Bullseye (noyau 5.10)
- Le **système SVXLink du HotLink** (paquet SVXLink précompilé pour Orange Pi) installé
- **lighttpd** et **PHP** (php-cgi), avec `git`, `rsync` et `curl`

---

## Installation

### HotLink RNFA déjà préparé

Les HotLinks fournis par le RNFA ont déjà le Dashboard. Ouvrez simplement dans un navigateur :

```
http://<adresse-IP-du-HotLink>/
```

ou `http://hotlink/` si le nom d'hôte est connu de votre réseau.

### Sur un HotLink existant

1. Installez le système SVXLink si ce n'est pas déjà fait :
   ```
   bash <(curl -s https://rolink.network/install.sh)
   ```
2. Vérifiez que lighttpd et PHP sont présents ; sinon :
   ```
   sudo apt-get update
   sudo apt-get install -y lighttpd php-cgi git rsync curl
   sudo lighttpd-enable-mod fastcgi-php
   sudo service lighttpd force-reload
   ```
3. Installez le Dashboard (une seule commande, en root) :
   ```
   curl -fsSL https://raw.githubusercontent.com/FRS077/HotLink-Dashboard-RNFA/main/assets/update-dash.sh | sudo bash
   ```
   Cette commande :
   - télécharge le Dashboard depuis ce dépôt et l'installe dans `/var/www/html` ;
   - installe le script de mise à jour `/usr/local/bin/update-dash.sh` ;
   - installe le script de mise à jour automatique `/opt/rolink/scripts/hotlink-autoupdate` ;
   - ajoute les droits `sudo` nécessaires au Dashboard (`/etc/sudoers.d/69_rolink`) s'ils sont absents ;
   - passe le système en écriture le temps de l'opération puis le remet en lecture seule.
4. Ouvrez `http://<adresse-IP-du-HotLink>/`.

> `setup.sh` est l'ancien script d'installation : il installe le Dashboard dans
> `/var/www/html/rolink` et configure le réseau. Pour un HotLink RNFA, utilisez la commande ci-dessus.

Sur une installation neuve, il peut falloir redémarrer :
après l'installation du système SVXLink, après la désactivation de Network Manager, et après l'enregistrement
du premier réseau Wi-Fi.

---

## Mettre à jour

> 📄 **Guide imprimable** pas à pas, pour passer une ancienne version à la nouvelle ou en cas de problème avec
> la mise à jour automatique : [doc/HotLink-Mise-a-jour-manuelle.pdf](doc/HotLink-Mise-a-jour-manuelle.pdf)

Chaque mise à jour récupère la dernière version publiée sur ce dépôt (branche `main`).
Vos réglages sont **conservés** : dossier `profiles/` (profils SVXLink, programmation SA818) et `config.php`
(réglages du Dashboard). L'ancienne version est gardée dans `/var/www/html.old`.

### 1. Depuis le Dashboard (le plus simple)

Menu **Mise à jour** → **Lancer la mise à jour** → confirmez.
Ne coupez pas l'alimentation pendant l'opération. La page indique le résultat et revient au statut.

### 2. Automatiquement chaque nuit

Menu **Mise à jour** → **Mise à jour automatique** → activez l'interrupteur. Le HotLink se met à jour tous les jours à 3 h 00
(heure du HotLink). L'interrupteur gère lui-même les lignes de la crontab de root.

Si l'interrupteur indique **« Non disponible sur ce HotLink »**, faites une fois l'étape 4 ci-dessous.

### 3. Manuellement en SSH

Connectez-vous au HotLink en SSH (PuTTY, terminal…), puis :

```
sudo /usr/local/bin/update-dash.sh
```

Le script passe lui-même le système en écriture puis le remet en lecture seule.

Avec un **ancien** `update-dash.sh` (HotLink pas encore passé par l'étape 4), le système doit être mis
en écriture à la main :

```
sudo mount -o remount,rw /
sudo /usr/local/bin/update-dash.sh
sudo mount -o remount,ro /
```

### 4. Première fois sur un HotLink plus ancien

Les HotLinks installés avant cette version ont un ancien script de mise à jour. Ils reçoivent bien la nouvelle
version du Dashboard, mais pour profiter de la **mise à jour automatique** et des futures améliorations du
script, lancez **une seule fois**, en root :

```
curl -fsSL https://raw.githubusercontent.com/FRS077/HotLink-Dashboard-RNFA/main/assets/update-dash.sh | sudo bash
```

Cette commande met aussi le Dashboard à jour. Ensuite, le script de mise à jour se met à jour tout seul à chaque
mise à jour. La même commande est affichée dans **Mise à jour → Mise à jour automatique**, avec un bouton *Copier*.

> Les très anciennes versions (avant octobre 2025) se mettent à jour depuis un autre dépôt :
> utilisez aussi cette commande une fois.

### 5. Méthode de secours (sans le script)

Si le script de mise à jour est absent ou cassé :

```
sudo mount -o remount,rw /
sudo cp -a /var/www/html /var/www/html.old
git clone https://github.com/FRS077/HotLink-Dashboard-RNFA.git /tmp/HotLink-Dashboard-RNFA
sudo rsync -a --exclude='profiles/***' --exclude='config.php' --exclude='.git/' --delete /tmp/HotLink-Dashboard-RNFA/ /var/www/html/
sudo chown -R www-data /var/www/html
sudo mount -o remount,ro /
```

Si le dossier `/tmp/HotLink-Dashboard-RNFA` existe déjà, supprimez-le d'abord : `sudo rm -rf /tmp/HotLink-Dashboard-RNFA`.

### 6. Revenir à la version précédente

La version d'avant la dernière mise à jour est dans `/var/www/html.old` :

```
sudo mount -o remount,rw /
sudo rsync -a --delete /var/www/html.old/ /var/www/html/
sudo mount -o remount,ro /
```

### Après une mise à jour

Rechargez la page en vidant le cache du navigateur : **Ctrl + F5** (ou **Cmd + Maj + R** sur Mac).
La version installée est affichée en bas de chaque page et dans le menu **Mise à jour**.

---

## Sauvegarde et restauration

**Config → Sauvegarde de la configuration**

- **Télécharger la sauvegarde** : un fichier `hotlink-<nom>-<date>.tar.gz` contenant la configuration SVXLink et
  les profils, les infos du node, le réglage et les mémoires SA818, et les réglages du Dashboard.
- **Restaurer** : choisissez un fichier de sauvegarde. La configuration actuelle est d'abord mise de côté
  (`profiles/.avant-restauration.tar.gz`), puis HotLink redémarre.

Le mot de passe du Dashboard et le Wi-Fi ne sont **pas** inclus.
La sauvegarde contient la **clé d'authentification du réflecteur** : ne la partagez pas.

Conseil : faites une sauvegarde avant chaque mise à jour importante.

---

## Dépannage

**La mise à jour échoue**
- Vérifiez que le HotLink a accès à Internet (la page **Statut** affiche l'IP externe).
- Lancez la mise à jour en SSH (étape 3) pour voir les messages complets.
- Journal de la mise à jour automatique : `cat /var/log/update-dash.log`

**`getcwd: cannot access parent directories` ou `rsync error … (code 3)`**
Le terminal se trouve dans un dossier du site qui a été remplacé par une mise à jour. Tapez `cd /` puis relancez la commande.

**L'interrupteur « Mise à jour automatique » affiche une erreur de crontab**
La crontab de root contient une ligne invalide, et cron refuse alors toute modification. Vérifiez-la avec
`sudo crontab -l` et corrigez-la avec `sudo crontab -e`. Chaque ligne active doit commencer par les 5 champs
de l'horaire (exemple : `0 3 * * * …`).

**L'historique du trafic est vide**
Il est lu dans `/tmp/svxlink.log`, effacé à chaque redémarrage. Vérifiez la présence de passages avec :
`grep -i talker /tmp/svxlink.log | tail -5`

**Mot de passe du Dashboard oublié**
Le mot de passe est enregistré chiffré dans `/var/www/html/profiles/hl-auth.php`. Pour le supprimer, en SSH :
```
sudo mount -o remount,rw /
sudo rm /var/www/html/profiles/hl-auth.php
sudo mount -o remount,ro /
```
Le Dashboard est alors accessible sans mot de passe : définissez-en un nouveau dans **Config**.

**La date ou l'heure affichée est fausse**
L'horloge du Dashboard suit celle du HotLink. Vérifiez avec `date` et réglez le fuseau dans **Config → Fuseau horaire**.

**Le Dashboard s'affiche avec l'ancien style après une mise à jour**
Videz le cache du navigateur (**Ctrl + F5**).

---

## Publier une nouvelle version (mainteneurs)

Tous les HotLinks se mettent à jour depuis la branche **`main`** de ce dépôt. Pour publier :

1. **Numéro de version : automatique.** Le fichier `version` contient la version de base (`2.0`).
   Chaque publication ajoute 1 : `2.0`, puis `2.0.1`, `2.0.2`… (date de la publication affichée à côté).
   Pour passer à une nouvelle série, écrivez par exemple `2.1` dans `version` : la numérotation repart à `2.1`.
   **Noms des réflecteurs** (tuile *Réflecteur* du Statut) : le nom du **profil SVXLink** créé sur le HotLink pour
   cette adresse ; à défaut, la liste commune `assets/reflecteurs.txt` (une ligne `adresse | nom`, ex. `rnfa.fr | RNFA`) ;
   à défaut, l'adresse du réflecteur.
2. Publiez :
   ```
   git add -A
   git commit -m "Description des changements"
   git push origin main
   ```
3. Testez sur votre HotLink (menu **Mise à jour**) avant d'annoncer la version au groupe.

`git add -A` est nécessaire pour que les fichiers supprimés le soient aussi sur les HotLinks
(la mise à jour utilise `rsync --delete`).

Fichiers propres au HotLink, jamais publiés : le dossier `profiles/` (profils avec les mots de passe des réflecteurs,
programmation SA818, mot de passe chiffré du Dashboard) : seul `profiles/LISEZMOI.txt` est publié, le reste est exclu
par le fichier `.gitignore` à la racine du dépôt. Le dossier est aussi recréé automatiquement s'il manque. `config.php` est publié avec les réglages par défaut mais n'est
jamais écrasé par les mises à jour.

---

## Remarques

1. **SA818 en firmware V5.x** (vérifiable avec la commande `AT+VERSION`) : le port série ne fonctionne qu'après
   un démarrage à froid. Éteignez, débranchez l'alimentation de l'Orange Pi quelques secondes, rebranchez, puis
   programmez le module.
2. **Système de fichiers en lecture seule** : bouton *Passer le système en lecture seule* dans **Config**, ou
   option 5 du script d'installation du système SVXLink. La tuile *Système des fichiers* de la page Statut permet de basculer
   entre lecture seule et lecture / écriture.
3. **Wi-Fi** : uniquement en 2,4 GHz.

---

## Contact, crédits et licence

**Réseau RNFA** — [rnfa.fr](https://rnfa.fr) — contact.amc62@orange.fr
Création : **FRS077 Romuald** — Copyright (C) 2026 - 2027 — pour les hotspots HotLink du groupe RNFA

**Crédits**
- Code de départ : logiciel libre de Razvan Marin **YO6NAM** ([projet](https://github.com/yo6nam/RoLinkX-Dashboard)) — mention obligatoire de la licence GPL
- [RaspAP](https://github.com/RaspAP/raspap-webgui) — gestion Wi-Fi
- Rémy Sanchez — `php_serial.class.php`
- [Start Bootstrap — Simple Sidebar](https://startbootstrap.com/template/simple-sidebar) (MIT)
- Polices [Chakra Petch](https://fonts.google.com/specimen/Chakra+Petch), [Share Tech Mono](https://fonts.google.com/specimen/Share+Tech+Mono)
  et [DSEG](https://github.com/keshikan/DSEG) (SIL Open Font License, voir `assets/fonts/LICENSES-hotlink.txt`)

**Licence** : GNU General Public License. Les fichiers du projet sont sous GPL version 2 ou toute version
ultérieure ; le projet est distribué sous GPL version 3 (texte complet dans le fichier [LICENSE](LICENSE)).
Ce programme est distribué sans aucune garantie.

73 de l'équipe RNFA !
