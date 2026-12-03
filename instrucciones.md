
# Qué hacer cuando lo descargues en otro equipo:
Cuando clones el proyecto en otra computadora, solo tendrás que ejecutar estos tres comandos en la carpeta descargada para dejarlo operativo:
Abra su terminal (PowerShell o Símbolo del sistema) como administrador y navegue hasta el directorio de su proyecto:

<code>
composer install
cp .env.example .env
php artisan key:generate
npm install
npm run build
</code>