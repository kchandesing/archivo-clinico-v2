
# Qué hacer cuando lo descargues en otro equipo:
Cuando clones el proyecto en otra computadora, solo tendrás que ejecutar estos tres comandos en la carpeta descargada para dejarlo operativo:

<code>
composer install
cp .env.example .env
php artisan key:generate
</code>