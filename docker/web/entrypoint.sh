#!/bin/sh
set -e

SSL_DIR=/etc/nginx/ssl
mkdir -p "$SSL_DIR"

# Buat sertifikat self-signed otomatis bila belum ada
if [ ! -f "$SSL_DIR/sikp.crt" ] || [ ! -f "$SSL_DIR/sikp.key" ]; then
    SSL_IP="${SIKP_TAILSCALE_IP:-127.0.0.1}"
    SSL_LAN_IP="${SIKP_LAN_IP:-192.168.1.10}"
    openssl req -x509 -nodes -days 825 -newkey rsa:2048 \
        -keyout "$SSL_DIR/sikp.key" \
        -out "$SSL_DIR/sikp.crt" \
        -subj "/CN=SIKP Polres Malang/O=SI TIK Polres Malang/C=ID" \
        -addext "subjectAltName=IP:${SSL_IP},IP:${SSL_LAN_IP},IP:127.0.0.1,DNS:localhost"
fi

exec "$@"
