# Usuarios de prueba

Usuarios que hay ahora en Postgres. `Test User` lo crea `database/seeders/DatabaseSeeder.php`. El resto ya estaba en la base de datos.

Donde pone `password`, el hash coincide con la contraseña por defecto de `database/factories/UserFactory.php`. En las otras dos solo está el hash: la contraseña en claro no se puede recuperar.

| Nombre | Correo | Contraseña |
| --- | --- | --- |
| Ada Lovelace | ada.ui@example.com | password |
| Carol | carol.ui@example.com | password |
| Dani | daniel17ochoa@gmail.com | desconocida |
| Aiara | aiara@aiara.com | desconocida |
| Boste | bostezapijas@gmail.com | password |
| Owner Test | owner.mismatch@example.com | password |
| Otra Persona | other.mail@example.com | password |
| Ada Perfil | ada.perfil@example.com | password |
| Test User | test@example.com | password |
