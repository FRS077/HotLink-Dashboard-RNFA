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
4. [Passer d'une ancienne version RoLink / HotLink](#passer-dune-ancienne-version-rolink--hotlink)
5. [Mettre à jour](#mettre-à-jour)
6. [Sauvegarde et restauration](#sauvegarde-et-restauration)
7. [Sons et Roger Beep](#sons-et-roger-beep)
8. [Dépannage](#dépannage)
9. [Publier une nouvelle version (mainteneurs)](#publier-une-nouvelle-version-mainteneurs)
10. [Remarques](#remarques)
11. [Contact, crédits et licence](#contact-crédits-et-licence)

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
- Wi-Fi (scan, réseaux, WPS), SVXLink avec profils, programmation SA818 / SA868 (mémoires, bandes UHF / VHF), APRS, position, infos du node.
- **Page SVXLink** en **mode expert** par défaut (aides masquées) ; un interrupteur passe en **mode débutant** pour afficher
  une explication sous chaque réglage. L'enregistrement ne modifie que les réglages de la page : le réflecteur (`HOSTS=`),
  le limiteur d'émission et l'indicatif APRS sont conservés tels quels.
- Contrôle audio (alsamixer), fuseau horaire, mot de passe du Dashboard, éléments affichés sur la page Statut.
- **Sauvegarde / restauration** de toute la configuration en un fichier.
- **Mise à jour** du Dashboard en un clic, et **mise à jour automatique** chaque nuit (interrupteur dans la page *Mise à jour*).
- **Version automatique** (`2.0`, `2.0.1`, `2.0.2`… avec la date) affichée en bas des pages ; **nouvelle version** signalée par un point discret sur *Mise à jour* et un lien en bas de page (vérification sur GitHub toutes les 5 minutes, immédiate à l'ouverture de la page *Mise à jour*).
- **Profils SVXLink avec code DTMF** : chaque profil reçoit un code `9…#` (automatique ou choisi à la création ;
  93, 939, 97 et 98 sont réservés). Cliquer sur le profil dans la page DTMF fait passer le HotLink sur
  ce réflecteur.
- **Position** (menu 07) : interrupteur `LOCATION_INFO` (envoi de la position du HotLink au réseau APRS
  et à la carte EchoLink) et réglage de la section `[LocationInfo]` de `rolink.conf`, avec explications en
  mode débutant et convertisseur de coordonnées GPS. Seules ces lignes sont modifiées
  (copie de sécurité au premier enregistrement : `rolink.conf.avant-position`).
- **Sons HotLink** : mélodies de connexion et de perte de réseau en fichiers WAV, Roger Beep réglable
  (voir [Sons et Roger Beep](#sons-et-roger-beep)).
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

## Passer d'une ancienne version RoLink / HotLink

Pour un HotLink qui utilise encore l'**ancien Dashboard RoLink / RoLinkX** (YO6NAM) ou une **ancienne version du
HotLink Dashboard**. Toutes les commandes se tapent en SSH (PuTTY, terminal…) sur le HotLink.

**1. Garder une copie de la configuration actuelle**
```
sudo mount -o remount,rw /
sudo cp /opt/rolink/conf/rolink.conf /opt/rolink/conf/rolink.conf.avant-migration
sudo mount -o remount,ro /
```

**2. Vérifier l'accès à Internet**
```
ping -c 3 github.com
```

**3. Installer le HotLink Dashboard RNFA (une seule fois)**
```
curl -fsSL https://raw.githubusercontent.com/FRS077/HotLink-Dashboard-RNFA/main/assets/update-dash.sh | sudo bash
```
Si `curl` n'est pas installé :
```
wget -qO- https://raw.githubusercontent.com/FRS077/HotLink-Dashboard-RNFA/main/assets/update-dash.sh | sudo bash
```
Le script installe le Dashboard dans `/var/www/html` (l'ancien est gardé dans `/var/www/html.old`), remplace l'ancien
script de mise à jour, ajoute la mise à jour automatique et la réparation automatique des droits, puis remet le
système en lecture seule. La configuration SVXLink (`rolink.conf`) n'est pas modifiée.
Ensuite, le bouton **Mise à jour** du Dashboard suffit pour toutes les versions suivantes.

**4. Vérifier la version installée**
```
cat /var/www/html/.hl-version
```
Ouvrez `http://<adresse-IP-du-HotLink>/` et videz le cache du navigateur (**Ctrl + F5**).

**5. Vérifier le réflecteur**
Le réflecteur du réseau est **`rnfa.fr`** (port `5300`), qui remplace l'ancien `f62dmr.fr`.
```
grep -n "^HOSTS\|^HOST=\|HOST_PORT\|^CALLSIGN\|LIMITER_THRESH" /opt/rolink/conf/rolink.conf
```
Pour passer sur `rnfa.fr` (ou plus simplement : champ **Réflecteur** de la page SVXLink, puis **Sauvegarder**) :
```
sudo mount -o remount,rw /
sudo sed -i 's/^HOSTS=.*/HOSTS=rnfa.fr/' /opt/rolink/conf/rolink.conf
sudo systemctl restart rolink.service
sudo mount -o remount,ro /
```
Si une ancienne version de la page SVXLink a déjà enregistré la configuration, remettez aussi les valeurs d'origine
du limiteur d'émission et de l'indicatif APRS (voir [Dépannage](#dépannage)) :
```
sudo mount -o remount,rw /
F=/opt/rolink/conf/rolink.conf
sudo sed -i '/^\[TxLocal\]/,/^\[/ s/^LIMITER_THRESH=.*/LIMITER_THRESH=-6/' $F
sudo sed -i '/^\[LocationInfo\]/,/^\[/ s/^CALLSIGN=.*/CALLSIGN=EL-VOTRE-INDICATIF/' $F
sudo systemctl restart rolink.service
sudo mount -o remount,ro /
```

**6. Roger Beep et délai conseillé**
Les anciens fichiers ont souvent `RGR_SOUND_DELAY=1` : le bip est alors coupé une fois sur deux.
```
sudo mount -o remount,rw /
sudo sed -i 's/^RGR_SOUND_DELAY=.*/RGR_SOUND_DELAY=500/' /opt/rolink/conf/rolink.conf
sudo systemctl restart rolink.service
sudo mount -o remount,ro /
```

**7. Sons HotLink (facultatif)**
Copiez `connexion.wav` et `perte-reseau.wav` dans `/opt/rolink/share/sounds/fr_FR/Core/` (FileZilla, après
`sudo mount -o remount,rw /`), puis lancez une mise à jour depuis le Dashboard ou :
```
sudo /usr/local/bin/update-dash.sh
```
Si la mélodie de perte de réseau ne joue pas, appliquez la réparation décrite dans [Dépannage](#dépannage)
(`prev_announce_connection_time`).

**8. En cas de problème : revenir à l'ancien Dashboard et à l'ancienne configuration**
```
sudo mount -o remount,rw /
sudo rsync -a --delete /var/www/html.old/ /var/www/html/
sudo cp /opt/rolink/conf/rolink.conf.avant-migration /opt/rolink/conf/rolink.conf
sudo systemctl restart rolink.service
sudo mount -o remount,ro /
```

> L'ancien script `setup.sh` installe le Dashboard dans `/var/www/html/rolink` : sur un HotLink RNFA, utilisez
> uniquement la commande de l'étape 3.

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

## Sons et Roger Beep

Les sons du HotLink sont joués par SVXLink, d'après les fichiers de RoLink
`/opt/rolink/share/events.d/local/Logic.tcl` et `ReflectorLogic.tcl`. Avant chaque modification, une copie est gardée
à côté du fichier (`.avant-sons`, `.avant-vars`…) ; la mise à jour du Dashboard ne touche pas à ces fichiers,
sauf pour activer les mélodies WAV ci-dessous.

**Mélodies de connexion et de perte de réseau**
- Placez `connexion.wav` et `perte-reseau.wav` dans `/opt/rolink/share/sounds/fr_FR/Core/`
  (WAV mono, 16 bits, 16 000 Hz, 1 à 3 secondes), puis lancez une mise à jour : elles remplacent les notes d'origine.
- Sans ces fichiers, les notes d'origine de RoLink jouent.
- La mélodie de perte de réseau se répète à chaque tentative de reconnexion (environ toutes les 20 s).

**Roger Beep** (bip à la fin de votre passage)
- **Oui / Non** : page SVXLink, réglage *Roger Beep* (`RGR_SOUND_ALWAYS` dans `rolink.conf`).
- **Délai** avant le bip : `RGR_SOUND_DELAY` (en ms) dans `rolink.conf`. Avec une valeur trop courte (1 ms), le talkie
  n'est pas encore repassé en réception : le bip est coupé ou absent une fois sur deux. **500** convient à la plupart
  des talkies ; `-1` coupe le bip.
- Les notes du bip se trouvent dans `proc send_rgr_sound` de `Logic.tcl` (`playTone fréquence volume durée`).
- **Bip de fin de parole du réflecteur** : 3 notes montantes (440, 659, 880) jouées par `ReflectorLogic.tcl` à chaque
  « Talker stop », y compris après votre propre passage. Il est indépendant du réglage Roger Beep.
- **Protection anti-kerchunk de RoLink** : `Logic.tcl` compte les passages de moins de 3 secondes
  (`/dev/shm/svx`) et ne remet le compteur à zéro que lorsque le HotLink passe en émission. Le Roger Beep déclenche
  justement cette émission après chaque passage. Avec Roger Beep sur **Non**, si l'émission du HotLink se bloque,
  vérifiez le compteur avec `cat /dev/shm/svx` et repassez sur **Oui**.

**Retrouver un état qui fonctionne**

Après avoir validé vos réglages, gardez-en une copie :
```
sudo mount -o remount,rw /
L=/opt/rolink/share/events.d/local
sudo cp $L/ReflectorLogic.tcl $L/ReflectorLogic.tcl.valide
sudo cp $L/Logic.tcl $L/Logic.tcl.valide
sudo cp /opt/rolink/conf/rolink.conf /opt/rolink/conf/rolink.conf.valide
sudo mount -o remount,ro /
```
Pour y revenir :
```
sudo mount -o remount,rw /
L=/opt/rolink/share/events.d/local
sudo cp $L/ReflectorLogic.tcl.valide $L/ReflectorLogic.tcl
sudo cp $L/Logic.tcl.valide $L/Logic.tcl
sudo cp /opt/rolink/conf/rolink.conf.valide /opt/rolink/conf/rolink.conf
sudo systemctl restart rolink.service
sudo mount -o remount,ro /
```

---

## Dépannage

Pour suivre ce que fait SVXLink en direct pendant un essai : `tail -n 0 -f /tmp/svxlink.log` (**Ctrl + C** pour arrêter).

**Le HotLink ne se connecte pas au réflecteur**
- `Connection refused` : le serveur ne répond pas à cette adresse. Vérifiez le réflecteur dans la page SVXLink
  (le réflecteur du réseau est `rnfa.fr`, port `5300`).
- `Access denied` : le réflecteur refuse l'indicatif ou la clé. Juste après un enregistrement (SVXLink redémarre),
  c'est souvent passager : **attendez 1 à 2 minutes** avant de tester. Si cela dure, vérifiez l'indicatif et le mot
  de passe ; deux HotLinks connectés avec le même identifiant se gênent.
- Contrôle : `grep -E "Access denied|Authentication OK|Connection established" /tmp/svxlink.log | tail -5`

**Le réflecteur a changé tout seul après un enregistrement (versions 2.0.15 et antérieures)**
Les anciennes versions de la page SVXLink ne lisaient pas la ligne `HOSTS=` : le champ restait vide et
l'enregistrement mettait `rnfa.fr`, remettait le limiteur d'émission à 0 et recopiait l'indicatif de balise dans
`[LocationInfo]`. Après la mise à jour, vérifiez :
`grep -n "^HOSTS\|LIMITER_THRESH\|^CALLSIGN" /opt/rolink/conf/rolink.conf`
(valeurs d'origine : `LIMITER_THRESH=0` en réception, `-6` en émission ; `CALLSIGN=EL-…` dans `[LocationInfo]`).

**Passage haché : le HotLink perd le signal pendant qu'on parle**
Dans le journal, plusieurs `The squelch is OPEN` / `CLOSED` pendant un seul passage. Le squelch se referme à la
moindre micro-coupure quand `SQL_HANGTIME` est court (100 ms). Valeurs de la configuration d'origine RoLinkX :
```
sudo mount -o remount,rw /
sudo cp /opt/rolink/conf/rolink.conf /opt/rolink/conf/rolink.conf.avant-sql
sudo sed -i -e 's/^SQL_HANGTIME=.*/SQL_HANGTIME=250/' -e 's/^SQL_TAIL_ELIM=.*/SQL_TAIL_ELIM=250/' /opt/rolink/conf/rolink.conf
sudo systemctl restart rolink.service
sudo mount -o remount,ro /
```

**`Distortion detected! Please lower the input volume!`**
Le son reçu du talkie est trop fort : les autres stations vous entendent saturé. Baissez **ADC Gain** et/ou
**Mic1 Boost** dans **Config → Contrôle audio** (effet immédiat). `PEAK_METER=0` dans `rolink.conf` masque
seulement ces messages, sans changer le son.

**Le début du Roger Beep ou des messages est coupé**
L'émetteur n'a pas le temps de démarrer : `TX_DELAY` (valeur d'origine **875** ms, champ *TX Delay* de la page SVXLink).

**La mélodie de perte de réseau ne joue pas quand le HotLink n'a jamais pu se connecter**
Le journal affiche `can't read "prev_announce_connection_time": no such variable` (défaut du fichier RoLink).
Réparation (2 lignes ajoutées, copie `ReflectorLogic.tcl.avant-vars`) :
```
F=/opt/rolink/share/events.d/local/ReflectorLogic.tcl
sudo mount -o remount,rw /
[ -f $F.avant-vars ] || sudo cp $F $F.avant-vars
grep -q 'HOTLINK-VARS' $F || sudo sed -i '/^proc disconnected {} {/a\  if {![info exists ::ReflectorLogic::prev_announce_connection_time]} { set ::ReflectorLogic::prev_announce_connection_time 0 } ;# HOTLINK-VARS\n  if {![info exists ::ReflectorLogic::announce_connection_status]} { set ::ReflectorLogic::announce_connection_status 1 } ;# HOTLINK-VARS' $F
sudo systemctl restart rolink.service
sudo mount -o remount,ro /
```

**Le HotLink émet une seconde, 30 s après un passage**
C'est normal : le TG est libéré (`Selecting TG #0`, réglage `TG_SELECT_TIMEOUT=30`) et le HotLink le signale par un bip.

**« Mise à jour disponible » n'apparaît pas tout de suite**
La vérification se fait toutes les 5 minutes ; ouvrez la page **Mise à jour** pour vérifier immédiatement.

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
4. **Configuration SVXLink par défaut** : le bouton *Restore defaults* de la page SVXLink copie le modèle
   `assets/rolink.conf` (réflecteur `rnfa.fr`, Roger Beep activé avec un délai de 500 ms, réglages d'origine du HotLink).
   Les réglages personnels (indicatif, clé, position…) sont alors à refaire.
5. **Configuration d'origine RoLinkX** (YO6NAM) : valeurs de squelch `SQL_START_DELAY=350`, `SQL_DELAY=500`,
   `SQL_HANGTIME=250`, `SQL_TAIL_ELIM=250`, `MUTE_RX_ON_TX=1`, `MUTE_TX_ON_RX=1` ; le modèle HotLink utilise des
   valeurs plus courtes (100 / 100 / 100 / 50, 0, 0) pour une réponse plus rapide.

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
