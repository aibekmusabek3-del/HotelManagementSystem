#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
[ ! -e .env ] || { echo '.env already exists; not overwriting'; exit 1; }
key=$(openssl rand -base64 32)
pass=$(openssl rand -hex 24)
root=$(openssl rand -hex 24)
demo=$(openssl rand -hex 12)
webhook=$(openssl rand -hex 32)
(umask 077; sed -e "s|^APP_KEY=$|APP_KEY=base64:$key|" -e "s/^DB_PASSWORD=$/DB_PASSWORD=$pass/" -e "s/^DB_ROOT_PASSWORD=$/DB_ROOT_PASSWORD=$root/" -e "s/^DEMO_PASSWORD=$/DEMO_PASSWORD=$demo/" -e "s/^PAYMENT_WEBHOOK_SECRET=$/PAYMENT_WEBHOOK_SECRET=$webhook/" .env.example > .env)
echo 'Created .env; demo password is in DEMO_PASSWORD.'
