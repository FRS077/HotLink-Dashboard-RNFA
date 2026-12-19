#!/bin/bash
#
#   HotLink Dashboard — mise à jour du Dashboard depuis GitHub
#   Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr
#
#   S'installe dans /usr/local/bin/update-dash.sh (lancé en root par le bouton
#   « Mise à jour » du Dashboard et par la mise à jour automatique de la nuit).
#
#   À chaque mise à jour, il :
#     1. sauvegarde /var/www/html dans /var/www/html.old
#     2. récupère la dernière version de GitHub (FRS077/HotLink-Dashboard-RNFA, branche main)
#     3. copie le site (en gardant profiles/ et config.php, sans le dossier .git)
#     4. installe /opt/rolink/scripts/hotlink-autoupdate (interrupteur de Config)
#     5. se remplace lui-même par la version du dépôt
#
#   Première installation sur un HotLink (une seule fois, en root) :
#     curl -fsSL https://raw.githubusercontent.com/FRS077/HotLink-Dashboard-RNFA/main/assets/update-dash.sh | sudo bash
#
#   This program is free software; you can redistribute it and/or modify
#   it under the terms of the GNU General Public License as published by
#   the Free Software Foundation; either version 2 of the License, or
#   (at your option) any later version.
#
#   This program is distributed in the hope that it will be useful,
#   but WITHOUT ANY WARRANTY; without even the implied warranty of
#   MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
#   GNU General Public License for more details.
#
#   You should have received a copy of the GNU General Public License
#   along with this program; if not, write to the Free Software
#   Foundation, Inc., 675 Mass Ave, Cambridge, MA 02139, USA.

REPO_URL="https://github.com/FRS077/HotLink-Dashboard-RNFA.git"
TMP_DIR="/tmp/HotLink-Dashboard-RNFA"
WEB_DIR="/var/www/html"

if [ "$(id -u)" -ne 0 ]; then
    echo "Erreur : à lancer en root (sudo)"
    exit 1
fi

# Toujours travailler depuis / : le terminal peut se trouver dans un dossier du site
# qui va être remplacé (ex. /var/www/html/includes), ce qui ferait échouer rsync.
cd / || exit 1

# Système en lecture-écriture le temps de l'opération (remis comme avant à la fin)
WAS_RO=0
if findmnt -no OPTIONS / | tr ',' '\n' | grep -qx 'ro'; then
    WAS_RO=1
    mount -o remount,rw / || { echo "Erreur : impossible de passer le système en écriture"; exit 1; }
fi
finish() {
    sync
    [ "$WAS_RO" = 1 ] && mount -o remount,ro / 2>/dev/null
}
trap finish EXIT

# Première installation : le dossier du site peut ne pas exister
mkdir -p "$WEB_DIR"

# Mise en écriture et lecture du dossier du site
echo "Mise en écriture et lecture du dossier $WEB_DIR ..."
chmod -R u+rw "$WEB_DIR"

# Sauvegarde du dossier html (s'il contient déjà quelque chose)
if [ -n "$(ls -A "$WEB_DIR" 2>/dev/null)" ]; then
    echo "Sauvegarde du dossier $WEB_DIR vers $WEB_DIR.old..."
    if [ -d "$WEB_DIR.old" ]; then
        echo "Suppression de l'ancienne sauvegarde $WEB_DIR.old"
        rm -rf "$WEB_DIR.old"
    fi
    if ! cp -a "$WEB_DIR" "$WEB_DIR.old"; then
        echo "Erreur : sauvegarde échouée"
        exit 1
    fi
fi

# Clonage ou mise à jour du dépôt GitHub officiel dans /tmp
if [ -d "$TMP_DIR/.git" ]; then
    echo "Mise à jour du dépôt local temporaire..."
    (cd "$TMP_DIR" && git fetch origin && git reset --hard origin/main)
else
    echo "Clonage du dépôt GitHub dans $TMP_DIR..."
    rm -rf "$TMP_DIR"
    git clone "$REPO_URL" "$TMP_DIR"
fi
if [ $? -ne 0 ] || [ ! -f "$TMP_DIR/index.php" ]; then
    echo "Erreur : clonage ou mise à jour git échoué"
    exit 1
fi

# Mise à jour du site (profiles/ et config.php conservés, .git non copié)
echo "Mise à jour en cours..."
if ! rsync -a --exclude='profiles/***' --exclude='config.php' --exclude='.git/' --exclude='.hl-commit' --exclude='.hl-version' --delete "$TMP_DIR/" "$WEB_DIR/"; then
    echo "Erreur : copie des fichiers échouée"
    exit 1
fi
# config.php absent (ancienne installation) : on reprend les réglages par défaut
if [ ! -f "$WEB_DIR/config.php" ] && [ -f "$TMP_DIR/config.php" ]; then
    cp "$TMP_DIR/config.php" "$WEB_DIR/config.php" && echo "config.php par défaut installé."
fi
# ancien dossier .git copié par les versions précédentes : inutile sur le HotLink
rm -rf "$WEB_DIR/.git"
# commit installé (le Dashboard le compare à GitHub pour signaler une nouvelle version)
git -C "$TMP_DIR" rev-parse HEAD > "$WEB_DIR/.hl-commit" 2>/dev/null || rm -f "$WEB_DIR/.hl-commit"
# Numéro de version automatique :
#   fichier "version" du dépôt = version de base (ex. 2.0)
#   + nombre de publications depuis la dernière modification de ce fichier
#   => 2.0, puis 2.0.1, 2.0.2… ; écrire 2.1 dans "version" repart à 2.1
VBASE=$(tr -d ' \r\n' < "$TMP_DIR/version" 2>/dev/null)
case "$VBASE" in [0-9]*.[0-9]*) ;; *) VBASE="2.0" ;; esac
VREF=$(git -C "$TMP_DIR" log -1 --format=%H -- version 2>/dev/null)
VN=0
[ -n "$VREF" ] && VN=$(git -C "$TMP_DIR" rev-list --count "$VREF..HEAD" 2>/dev/null || echo 0)
# "version" peut contenir 2.0 (=> 2.0, 2.0.1…) ou 2.0.4 (=> 2.0.4, 2.0.5…) : le 3e nombre est le point de départ
VMM=$(echo "$VBASE" | cut -d. -f1-2)
VZ=$(echo "$VBASE" | cut -d. -f3 | tr -cd '0-9')
VP=$(( ${VZ:-0} + ${VN:-0} ))
VNUM="$VMM"
[ "$VP" -gt 0 ] && VNUM="$VMM.$VP"
VDATE=$(git -C "$TMP_DIR" log -1 --format=%cd --date=format:'%d/%m/%Y' 2>/dev/null)
VSHA=$(git -C "$TMP_DIR" log -1 --format=%h 2>/dev/null)
echo "$VNUM|$VDATE|$VSHA" > "$WEB_DIR/.hl-version"
echo "Version installée : $VNUM du $VDATE"
# dossier des profils (absent du dépôt GitHub) : créé s'il manque
mkdir -p "$WEB_DIR/profiles"
chown -R www-data:www-data "$WEB_DIR"

# Script de l'interrupteur « Mise à jour automatique » (Config)
if [ -f "$TMP_DIR/assets/hotlink-autoupdate" ] && [ -d /opt/rolink/scripts ]; then
    install -o root -g root -m 755 "$TMP_DIR/assets/hotlink-autoupdate" /opt/rolink/scripts/hotlink-autoupdate \
        && echo "Script de mise à jour automatique installé."
fi

# Script de remise des droits (Config / mot de passe, si des fichiers ont été copiés en root)
if [ -f "$TMP_DIR/assets/hotlink-fixperms" ]; then
    install -o root -g root -m 755 "$TMP_DIR/assets/hotlink-fixperms" /usr/local/bin/hotlink-fixperms \
        && echo "Script de remise des droits installé."
fi
# Vérification automatique des droits : au démarrage puis toutes les 2 minutes (rien n'est fait si tout est bon)
if [ -x /usr/local/bin/hotlink-fixperms ] && [ -d /etc/cron.d ]; then
    cat > /etc/cron.d/hotlink-fixperms <<'CRON'
# HotLink Dashboard : remet /var/www/html à www-data si des fichiers ont été copiés en root
SHELL=/bin/sh
PATH=/usr/local/sbin:/usr/local/bin:/usr/sbin:/usr/bin:/sbin:/bin
@reboot root sleep 30 && /usr/local/bin/hotlink-fixperms --check
*/2 * * * * root /usr/local/bin/hotlink-fixperms --check
CRON
    chmod 644 /etc/cron.d/hotlink-fixperms
    echo "Vérification automatique des droits installée."
fi
if ! grep -rqs 'NOPASSWD:/usr/local/bin/hotlink-fixperms' /etc/sudoers /etc/sudoers.d/; then
    tmp=$(mktemp)
    echo 'www-data ALL=(ALL) NOPASSWD:/usr/local/bin/hotlink-fixperms' > "$tmp"
    if visudo -cf "$tmp" >/dev/null; then
        install -o root -g root -m 440 "$tmp" /etc/sudoers.d/71_hotlink_fixperms
        echo "Droit sudo de remise des droits ajouté."
    fi
    rm -f "$tmp"
fi

# Fichiers SVXLink de RoLink : le Dashboard n'y touche plus, sauf les 2 sons ci-dessous.
# Si une ancienne version du Dashboard les avait modifiés, on remet les originaux sauvegardés.
for TCL in /opt/rolink/share/events.d/local/Logic.tcl /opt/rolink/share/events.d/local/ReflectorLogic.tcl; do
    if [ -f "$TCL" ] && grep -qE 'HOTLINK-(PROFILS|FIX-REFLECTEUR|MELODIES)' "$TCL" && [ -f "$TCL.avant-hotlink" ]; then
        cp "$TCL.avant-hotlink" "$TCL"
        echo "Fichier d'origine RoLink remis : $TCL"
        HL_RESTART=1
    fi
done
# Anciennes surveillances / scripts SVXLink du Dashboard : retirés
rm -f /etc/cron.d/hotlink-netwatch /usr/local/bin/hotlink-netwatch /usr/local/bin/hotlink-profile /tmp/hotlink-net.state

# Sons HotLink (connexion / perte de réseau) : si connexion.wav et perte-reseau.wav sont présents
# dans fr_FR/Core (mis à la main), ils sont joués à la place des notes RoLink.
# Seules les lignes "playTone" de proc connected / disconnected sont touchées ;
# si les WAV manquent, les notes d'origine jouent. Sauvegarde : ReflectorLogic.tcl.avant-sons
SONS_DIR=/opt/rolink/share/sounds/fr_FR/Core
REFL_TCL=/opt/rolink/share/events.d/local/ReflectorLogic.tcl
if [ -f "$REFL_TCL" ] && [ -f "$SONS_DIR/connexion.wav" ] && [ -f "$SONS_DIR/perte-reseau.wav" ] && ! grep -q 'HOTLINK-SONS' "$REFL_TCL"; then
    [ -f "$REFL_TCL.avant-sons" ] || cp "$REFL_TCL" "$REFL_TCL.avant-sons"
    awk -v D="$SONS_DIR" '
      /^proc connected \{\} \{/    { p="connexion" }
      /^proc disconnected \{\} \{/ { p="perte-reseau" }
      /^\}/ { p="" }
      p!="" && /^[ \t]*playTone / {
          match($0,/^[ \t]*/); ind=substr($0,1,RLENGTH); cmd=substr($0,RLENGTH+1)
          w=D "/" p ".wav"
          if (!(p in done)) { print ind "if {[file exists " w "]} { playFile " w " } ;# HOTLINK-SONS"; done[p]=1 }
          print ind "if {![file exists " w "]} { " cmd " } ;# HOTLINK-SONS"
          next
      }
      { print }' "$REFL_TCL" > /tmp/ReflectorLogic.tcl.new
    if [ "$(grep -c 'playFile' /tmp/ReflectorLogic.tcl.new)" -ge 2 ]; then
        cp /tmp/ReflectorLogic.tcl.new "$REFL_TCL"
        echo "Sons HotLink installés (connexion / perte de réseau)."
        HL_RESTART=1
    else
        echo "Sons HotLink : fichier RoLink inattendu, rien modifié."
    fi
    rm -f /tmp/ReflectorLogic.tcl.new
fi
[ "${HL_RESTART:-0}" = 1 ] && { systemctl restart rolink.service 2>/dev/null || true; }

# Droits sudo du Dashboard (première installation) : repris de setup.sh, vérifiés par visudo
if [ ! -f /etc/sudoers.d/69_rolink ] && [ -f "$TMP_DIR/setup.sh" ]; then
    tmp=$(mktemp)
    awk "/<<'SUDOERS'/{f=1;next}/^SUDOERS/{f=0}f" "$TMP_DIR/setup.sh" > "$tmp"
    if [ -s "$tmp" ] && visudo -cf "$tmp" >/dev/null; then
        install -o root -g root -m 440 "$tmp" /etc/sudoers.d/69_rolink
        echo "Droits sudo du Dashboard installés."
    fi
    rm -f "$tmp"
fi

# Droit sudo de www-data pour ce script (bouton « Mise à jour » du Dashboard)
if ! grep -rqs 'NOPASSWD:/usr/local/bin/update-dash.sh' /etc/sudoers /etc/sudoers.d/; then
    tmp=$(mktemp)
    echo 'www-data ALL=(ALL) NOPASSWD:/usr/local/bin/update-dash.sh' > "$tmp"
    if visudo -cf "$tmp" >/dev/null; then
        install -o root -g root -m 440 "$tmp" /etc/sudoers.d/70_hotlink_update
        echo "Droit sudo de mise à jour ajouté."
    fi
    rm -f "$tmp"
fi

# Version distante
YELLOW='\033[1;33m'
NC='\033[0m'
if [ -f "$TMP_DIR/version" ]; then
    echo -e "Version distante : ${YELLOW}$(cat "$TMP_DIR/version")${NC}"
fi

# Ce script se remplace par la version du dépôt (nouveau fichier : celui en cours n'est pas touché)
if [ -f "$TMP_DIR/assets/update-dash.sh" ] && bash -n "$TMP_DIR/assets/update-dash.sh"; then
    install -o root -g root -m 755 "$TMP_DIR/assets/update-dash.sh" /usr/local/bin/update-dash.sh.new \
        && mv -f /usr/local/bin/update-dash.sh.new /usr/local/bin/update-dash.sh
fi

echo "Mise à jour terminée avec succès."
exit 0
