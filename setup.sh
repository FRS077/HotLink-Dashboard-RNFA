#!/bin/bash
#######################
# RoLinkX Dashboard v3.64
# Setup script for minimum dashboard requirements
# Modifications : Copyright (C) 2026 - 2027 FRS077 Romuald — groupe RNFA — rnfa.fr — contact.amc62@orange.fr

wlanCfgFile="/etc/wpa_supplicant/wpa_supplicant.conf"

# Buster defaults
nmService=network-manager
phpVersion=7.3

if grep "bullseye" /etc/os-release >/dev/null;then
	nmService=NetworkManager
	phpVersion=7.4
fi

if grep "jammy" /etc/os-release >/dev/null;then
        nmService=NetworkManager
        phpVersion=8.1
fi

if grep "bookworm" /etc/os-release >/dev/null; then
        printf 'Armbian Bookworm is NOT (yet) supported. Aborting...\n'
        exit 1
fi

# Check if we should modify network
if systemctl is-enabled $nmService | grep enabled >/dev/null; then
	printf 'Network Manager is enabled. We must disable it\n'
	# Setup eth0
	if cat /etc/network/interfaces | grep 'allow-hotplug eth0' >/dev/null;then
		printf 'LAN interface already configured\n';
	else
		printf '\nallow-hotplug eth0\niface eth0 inet dhcp\n' | tee -a /etc/network/interfaces >/dev/null
	fi
	# Setup wlan0
	if cat /etc/network/interfaces | grep 'allow-hotplug wlan0' >/dev/null;then
		printf 'WLAN interface already configured\n';
	else
		printf '\nallow-hotplug wlan0\niface wlan0 inet dhcp\nwpa-conf /etc/wpa_supplicant/wpa_supplicant.conf\niface default inet dhcp\n' | tee -a /etc/network/interfaces >/dev/null
	fi
	# It's now safe to disable & mask NM
	systemctl stop $nmService
	systemctl disable $nmService
	systemctl mask $nmService
fi

# Fix possible DNS issues
if grep '8.8.8.8' /etc/resolvconf/resolv.conf.d/head >/dev/null; then
	printf 'DNS tweak is present, moving on...\n';
else
	printf 'Tweaking DNS\n';
	/usr/bin/expect<<EOF
spawn dpkg-reconfigure -f readline resolvconf
expect "updates?" { send "Yes\r" }
expect "dynamic files?" { send "Yes\r" }
EOF
	printf 'nameserver 8.8.8.8\nnameserver 8.8.4.4\n' | tee -a /etc/resolvconf/resolv.conf.d/head >/dev/null
	resolvconf --enable-updates
	resolvconf -u
fi

# Setup wpa_supplicant
if [ ! -f "$wlanCfgFile" ]; then
	printf "wpa_supplicant.conf was not found so we'll create one with defaults\n";
	printf 'ctrl_interface=DIR=/var/run/wpa_supplicant GROUP=netdev\nupdate_config=1\nap_scan=1\nfast_reauth=1\ncountry=GB' | tee -a $wlanCfgFile >/dev/null
	wpa_supplicant -B -c $wlanCfgFile -i wlan0 >/dev/null
fi

# Check and install lighttpd & PHP
if netstat -tnlp | grep "lighttpd" >/dev/null; then
	printf 'lighttpd is present, moving on...\n'
else
	printf 'lighttpd is NOT present, installing it now\n'
	apt-get update
	apt-get install lighttpd php$phpVersion-fpm php-cgi -y
	lighttpd-enable-mod fastcgi-php >/dev/null
	service lighttpd force-reload
fi

# Check and install qperf
if command -v qperf >/dev/null; then
	printf 'qperf is present, moving on...\n'
else
	printf 'qperf is NOT present, installing it now\n'
	apt-get install qperf -y
fi

if [ -d "/var/www/html" ]; then
	printf "Copying files...\n"
	cp -r . /var/www/html/rolink
	printf "Setting up permissions\n"
	chown -R www-data /var/www/html/rolink
	# Droits sudo du Dashboard (www-data) : écrits ici, vérifiés par visudo avant installation
	printf "Giving access to certain commands\n"
	sudoTmp=$(mktemp)
	cat > "$sudoTmp" <<'SUDOERS'
www-data ALL=(ALL) NOPASSWD:/usr/local/bin/update-dash.sh
www-data ALL=(ALL) NOPASSWD:/usr/local/bin/hotlink-fixperms
www-data ALL=(ALL) NOPASSWD:/bin/cat /etc/wpa_supplicant/wpa_supplicant.conf
www-data ALL=(ALL) NOPASSWD:/bin/systemctl * direwolf.service
www-data ALL=(ALL) NOPASSWD:/bin/systemctl * rolink.service
www-data ALL=(ALL) NOPASSWD:/bin/systemctl restart rsyslog.service
www-data ALL=(ALL) NOPASSWD:/bin/systemctl start armbian-resize-filesystem.service
www-data ALL=(ALL) NOPASSWD:/bin/systemctl start fstrim.service
www-data ALL=(ALL) NOPASSWD:/opt/rolink/scripts/*
www-data ALL=(ALL) NOPASSWD:/sbin/ip link set wlan[0-9] *
www-data ALL=(ALL) NOPASSWD:/sbin/wpa_cli -i wlan[0-9] *
www-data ALL=(ALL) NOPASSWD:/usr/bin/amixer
www-data ALL=(ALL) NOPASSWD:/usr/bin/chmod guo+rw /dev/ttyS[1-4]
www-data ALL=(ALL) NOPASSWD:/usr/bin/chmod guo+rw /sys/class/gpio/gpio[0-99]/value
www-data ALL=(ALL) NOPASSWD:/usr/bin/chmod guo+rw /tmp/dtmf
www-data ALL=(ALL) NOPASSWD:/usr/bin/cp /tmp/ModuleEchoLink.conf.tmp /opt/rolink/conf/svxlink.d/ModuleEchoLink.conf
www-data ALL=(ALL) NOPASSWD:/usr/bin/cp /tmp/direwolf.conf.tmp /etc/direwolf.conf
www-data ALL=(ALL) NOPASSWD:/usr/bin/cp /tmp/rolink.* /opt/rolink/conf/rolink.*
www-data ALL=(ALL) NOPASSWD:/usr/bin/cp /tmp/wpa_supplicant.tmp /etc/wpa_supplicant/wpa_supplicant.conf
www-data ALL=(ALL) NOPASSWD:/usr/bin/cut
www-data ALL=(ALL) NOPASSWD:/usr/bin/echo [0-9] > /sys/class/gpio/gpio[0-99]/value
www-data ALL=(ALL) NOPASSWD:/usr/bin/hostnamectl
www-data ALL=(ALL) NOPASSWD:/usr/bin/mount
www-data ALL=(ALL) NOPASSWD:/usr/bin/qperf
www-data ALL=(ALL) NOPASSWD:/usr/bin/sed -i * /etc/hosts
www-data ALL=(ALL) NOPASSWD:/usr/bin/tail * /tmp/*
www-data ALL=(ALL) NOPASSWD:/usr/bin/tail * /var/log/*
www-data ALL=(ALL) NOPASSWD:/usr/bin/timedatectl set-timezone *
www-data ALL=(ALL) NOPASSWD:/usr/bin/tr
www-data ALL=(ALL) NOPASSWD:/usr/bin/wc
www-data ALL=(ALL) NOPASSWD:/usr/sbin/alsactl
www-data ALL=(ALL) NOPASSWD:/usr/sbin/halt
www-data ALL=(ALL) NOPASSWD:/usr/sbin/ifdown
www-data ALL=(ALL) NOPASSWD:/usr/sbin/ifup
www-data ALL=(ALL) NOPASSWD:/usr/sbin/reboot
SUDOERS
	if visudo -cf "$sudoTmp" >/dev/null; then
		install -o root -g root -m 440 "$sudoTmp" /etc/sudoers.d/69_rolink
	else
		printf "ERROR: sudoers rules are invalid, /etc/sudoers.d/69_rolink not changed\n"
	fi
	rm -f "$sudoTmp"
	rm -f /var/www/html/rolink/setup.sh /var/www/html/rolink/README.md
	[ -f /var/www/html/rolink/profiles/.gitignore ] && rm -f /var/www/html/rolink/profiles/.gitignore
	if [ -f /var/www/html/rolink/assets/hotlink-autoupdate ] && [ -d /opt/rolink/scripts ]; then
		printf "Installing auto-update toggle script\n"
		install -o root -g root -m 755 /var/www/html/rolink/assets/hotlink-autoupdate /opt/rolink/scripts/hotlink-autoupdate
	fi
	if [ -f /var/www/html/rolink/assets/hotlink-fixperms ]; then
		install -o root -g root -m 755 /var/www/html/rolink/assets/hotlink-fixperms /usr/local/bin/hotlink-fixperms
		printf '@reboot root sleep 30 && /usr/local/bin/hotlink-fixperms --check\n*/2 * * * * root /usr/local/bin/hotlink-fixperms --check\n' > /etc/cron.d/hotlink-fixperms
		chmod 644 /etc/cron.d/hotlink-fixperms
	fi
fi
printf "Done! You should access the dashboard using\nhttp://$(hostname)/rolink or http://$(hostname -I|xargs)/rolink\n"
