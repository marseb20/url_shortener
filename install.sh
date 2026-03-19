#!/bin/bash

echo "===> Iniciando instalación del proyecto..."

DB_USER="root"
DB_NAME="url_shortener"

echo "===> Verificando existencia del directorio database..."
if [ ! -d "database" ]; then
    echo "ERROR: No existe el directorio database/"
    exit 1
fi

if [ ! -f "database/schema.sql" ]; then
    echo "ERROR: No existe database/schema.sql"
    exit 1
fi

echo "===> Creando estructura de base de datos..."
mysql -u "$DB_USER" < database/schema.sql

if [ $? -ne 0 ]; then
    echo "ERROR: Falló la importación de schema.sql"
    exit 1
fi

if [ -f "database/seed.sql" ]; then
    echo "===> Importando datos semilla..."
    mysql -u "$DB_USER" < database/seed.sql

    if [ $? -ne 0 ]; then
        echo "ERROR: Falló la importación de seed.sql"
        exit 1
    fi
fi

echo "===> Instalación completada correctamente."
echo "===> Base de datos '$DB_NAME' lista."