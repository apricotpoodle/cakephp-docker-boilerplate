#!/bin/sh
set -eu

database_host=${1:-}
database_name=${2:-}

if [ "$database_host" != "mysql" ] || [ "$database_name" != "daetf2_e2e" ]; then
    printf '%s\n' 'Refus : les tests E2E exigent le service mysql et la base daetf2_e2e.' >&2
    exit 1
fi
