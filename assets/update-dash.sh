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

# Changement de profil par code DTMF tapé sur la radio (profils du Dashboard, codes 9…#)
if [ -f "$TMP_DIR/assets/hotlink-profile" ]; then
    install -o root -g root -m 755 "$TMP_DIR/assets/hotlink-profile" /usr/local/bin/hotlink-profile \
        && echo "Script des profils DTMF installé."
fi
# Ancienne surveillance Internet : remplacée par les mélodies du réflecteur (voir plus bas)
rm -f /etc/cron.d/hotlink-netwatch /usr/local/bin/hotlink-netwatch /tmp/hotlink-net.state

LOGIC_TCL=/opt/rolink/share/events.d/local/Logic.tcl
# Règle ajoutée au début de dtmf_cmd_received
# (version 6 : profils par code DTMF + mélodie de perte / retour d'Internet jouée pour hotlink-netwatch)
# playTone fréquence(Hz) volume durée(ms)
HL_TCL_BLOCK='  # HOTLINK-PROFILS v6 : profils par code DTMF et mélodie Internet (HotLink Dashboard RNFA, FRS077)
  if {$cmd == "99990"} {
    playSilence 300
    playTone 784 300 180
    playTone 659 300 180
    playTone 523 300 180
    playSilence 80
    playTone 392 300 450
    playSilence 200
    return 1
  }
  if {$cmd == "99991"} {
    playSilence 300
    playTone 523 300 130
    playTone 659 300 130
    playTone 784 300 130
    playSilence 60
    playTone 1047 300 350
    playSilence 200
    return 1
  }
  if {[file executable /usr/local/bin/hotlink-profile] && ![catch {exec /usr/local/bin/hotlink-profile --info $cmd} hlInfo]} {
    set hlParts [split $hlInfo "|"]
    puts "DTMF $cmd# : changement de profil HotLink ($hlInfo)"
    playSilence 300
    playMsg "Core" "activating"
    playSilence 200
    foreach hlC [split [lindex $hlParts 0] ""] {
      if {[string is digit $hlC]} { playNumber $hlC } else { spellWord $hlC }
    }
    catch {exec /usr/local/bin/hotlink-profile --apply $cmd &}
    return 1
  }
  # HOTLINK-PROFILS fin'
if [ -x /usr/local/bin/hotlink-profile ] && [ -f "$LOGIC_TCL" ] && ! grep -q 'HOTLINK-PROFILS v6' "$LOGIC_TCL" \
   && grep -q '^proc dtmf_cmd_received {cmd} {' "$LOGIC_TCL"; then
    [ -f "$LOGIC_TCL.avant-hotlink" ] || cp -p "$LOGIC_TCL" "$LOGIC_TCL.avant-hotlink"
    tmp=$(mktemp)
    # retire l'ancienne règle (versions précédentes) puis ajoute la nouvelle
    HL_TCL_BLOCK="$HL_TCL_BLOCK" awk '
        # v1 : se termine par la ligne « }» ; v2 et suivantes : par « # HOTLINK-PROFILS fin »
        !skip && /# HOTLINK-PROFILS/ && !/ fin$/ { skip = 1; mode = ($0 ~ / v[0-9]+ :/) ? "fin" : "brace"; next }
        skip && mode == "fin" { if ($0 ~ /# HOTLINK-PROFILS fin$/) skip = 0; next }
        skip && mode == "brace" { if ($0 ~ /^  }$/) skip = 0; next }
        { print }
        /^proc dtmf_cmd_received \{cmd\} \{/ && !done { print ENVIRON["HL_TCL_BLOCK"]; done = 1 }
    ' "$LOGIC_TCL" > "$tmp"
    if [ "$(grep -c 'HOTLINK-PROFILS' "$tmp")" = 2 ] && grep -q 'HOTLINK-PROFILS v6' "$tmp"; then
        cat "$tmp" > "$LOGIC_TCL"
        echo "Codes DTMF des profils et mélodie Internet activés (original : $LOGIC_TCL.avant-hotlink)."
        systemctl restart rolink.service 2>/dev/null || true
    fi
    rm -f "$tmp"
fi

# Mélodie RoLink de perte de liaison : la règle « disconnected » de local/ReflectorLogic.tcl plante
# (« can't read prev_announce_connection_time ») si le HotLink n'a pas encore été connecté depuis
# son démarrage. On crée les deux variables manquantes avant leur lecture : rien d'autre ne change.
REFL_TCL=/opt/rolink/share/events.d/local/ReflectorLogic.tcl
if [ -f "$REFL_TCL" ] && ! grep -q 'HOTLINK-FIX-REFLECTEUR' "$REFL_TCL" \
   && grep -q '^proc disconnected {} {' "$REFL_TCL" && grep -q 'prev_announce_connection_time' "$REFL_TCL"; then
    [ -f "$REFL_TCL.avant-hotlink" ] || cp -p "$REFL_TCL" "$REFL_TCL.avant-hotlink"
    tmp=$(mktemp)
    awk '
        { print }
        /^proc disconnected \{\} \{/ && !done {
            print "  # HOTLINK-FIX-REFLECTEUR : variables créées si la liaison n'\''a pas encore été établie"
            print "  if {![info exists ::ReflectorLogic::prev_announce_connection_time]} { set ::ReflectorLogic::prev_announce_connection_time 0 }"
            print "  if {![info exists ::ReflectorLogic::announce_connection_status]} { set ::ReflectorLogic::announce_connection_status 1 }"
            done = 1
        }
    ' "$REFL_TCL" > "$tmp"
    if [ "$(grep -c 'HOTLINK-FIX-REFLECTEUR' "$tmp")" = 1 ]; then
        cat "$tmp" > "$REFL_TCL"
        echo "Mélodie de perte de liaison au réflecteur réparée (original : $REFL_TCL.avant-hotlink)."
        systemctl restart rolink.service 2>/dev/null || true
    fi
    rm -f "$tmp"
fi

# Mélodies HotLink à la place des annonces du réflecteur (local/ReflectorLogic.tcl) :
#   connexion établie  -> mélodie montante do-mi-sol-do (une fois), sans « réflecteur connecté »
#   tentative ratée    -> mélodie descendante sol-mi-do-sol, au rythme d'origine, sans voix
if [ -f "$REFL_TCL" ] && grep -q 'HOTLINK-FIX-REFLECTEUR' "$REFL_TCL" && ! grep -q 'HOTLINK-MELODIES' "$REFL_TCL" \
   && grep -q '^proc reflector_connection_status_update {is_established} {' "$REFL_TCL"; then
    # procédure qui note l'heure de la connexion (autre que « disconnected ») : rendue silencieuse
    CONN_PROC=$(awk '
        /^proc [A-Za-z_]+ / { name = $2 }
        /set prev_announce_connection_time \$now/ && name != "disconnected" { print name; exit }
    ' "$REFL_TCL")
    tmp=$(mktemp)
    CONN_PROC="$CONN_PROC" awk '
        { print }
        /^proc reflector_connection_status_update \{is_established\} \{/ && !a {
            print "  # HOTLINK-MELODIES : mélodie seule à la connexion (pas d'\''annonce vocale)"
            print "  variable reflector_connection_established"
            print "  if {![info exists reflector_connection_established]} { set reflector_connection_established 0 }"
            print "  if {$is_established != $reflector_connection_established} {"
            print "    set reflector_connection_established $is_established"
            print "    if {$is_established} {"
            print "      playSilence 300"
            print "      playTone 523 300 130"
            print "      playTone 659 300 130"
            print "      playTone 784 300 130"
            print "      playSilence 60"
            print "      playTone 1047 300 350"
            print "      playSilence 200"
            print "    }"
            print "  }"
            print "  return"
            a = 1
        }
        /HOTLINK-FIX-REFLECTEUR/ { infix = 1 }
        infix && /announce_connection_status 1 \}/ && !b {
            print "  # HOTLINK-MELODIES : mélodie seule à chaque tentative ratée (rythme d'\''origine)"
            print "  variable prev_announce_connection_time"
            print "  variable announce_connection_status"
            print "  set hlNow [clock seconds]"
            print "  if {($hlNow - $prev_announce_connection_time > $announce_connection_status) && $announce_connection_status} {"
            print "    set prev_announce_connection_time $hlNow"
            print "    playSilence 300"
            print "    playTone 784 300 180"
            print "    playTone 659 300 180"
            print "    playTone 523 300 180"
            print "    playSilence 80"
            print "    playTone 392 300 450"
            print "    playSilence 200"
            print "  }"
            print "  return"
            b = 1; infix = 0
        }
        ENVIRON["CONN_PROC"] != "" && $0 ~ "^proc " ENVIRON["CONN_PROC"] " " && !c {
            print "  # HOTLINK-MELODIES : son de connexion joué par reflector_connection_status_update"
            print "  set ::ReflectorLogic::prev_announce_connection_time [clock seconds]"
            print "  return"
            c = 1
        }
    ' "$REFL_TCL" > "$tmp"
    if [ "$(grep -c 'HOTLINK-MELODIES' "$tmp")" -ge 2 ]; then
        cat "$tmp" > "$REFL_TCL"
        echo "Mélodies HotLink installées pour le réflecteur (connexion / perte de liaison)."
        systemctl restart rolink.service 2>/dev/null || true
    fi
    rm -f "$tmp"
fi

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
