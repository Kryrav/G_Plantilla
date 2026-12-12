# Seeder de usuarios y personal local

`PersonalExistenteSeeder` contiene una instantánea de las fichas personales, empleados, cuentas internas, roles y sucursales de la base local usada como referencia. No se invoca automáticamente desde `DatabaseSeeder`.

El archivo contiene datos personales identificables. Mantén el acceso al repositorio restringido y anonimiza esos registros antes de compartir o publicar el código.

## Ejecución

Ejecuta los comandos desde [APP](../../APP).

1. Aplica las migraciones y ejecuta `php artisan db:seed --class=DatabaseSeeder` para preparar institución, roles y sucursales.
2. Define `PERSONAL_SEED_PASSWORD` temporalmente en el entorno con una contraseña de al menos 16 caracteres.
3. Ejecuta `php artisan db:seed --class=PersonalExistenteSeeder`.
4. Inicia sesión con la contraseña temporal y cambia la contraseña de cada cuenta. El seeder marca todas las cuentas para cambio obligatorio.
5. Retira la variable temporal del entorno.

En PowerShell, define la variable solo para la sesión actual con `$env:PERSONAL_SEED_PASSWORD = 'una-frase-temporal-de-al-menos-16-caracteres'`.

El seeder es transaccional e idempotente para las fichas y relaciones. Si se ejecuta de nuevo, vuelve a asignar la contraseña temporal a las cuentas incluidas y reemplaza sus sucursales asignadas por las de esta instantánea. No carga fotos, contraseñas existentes, tokens de sesión ni secretos de autenticación de dos factores.
