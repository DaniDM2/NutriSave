# Usuarios de prueba

Los crea `database/seeders/DatabaseSeeder.php` (`php artisan db:seed`). Se puede re-ejecutar sin chocar: usuarios y perfiles con `firstOrCreate`; hogares solo si el titular aún no está en `household_members`.

Contraseña de todos: `password`.

No siembra invitaciones, preferencias ni dietas. Ada Lovelace sí tiene un snapshot caducado (peso de hace 21 días; cadencia 14 → no vigente).

## Usuarios

| Nombre | Correo | Contraseña | Perfil | Hogar | Peso |
| --- | --- | --- | --- | --- | --- |
| Ada Lovelace | ada.ui@example.com | password | sí | Casa Ada (titular) | caducado (65 kg, hace 21 días) |
| Carol | carol.ui@example.com | password | sí | Casa Ada (miembro) | — |
| Boste | bostezapijas@gmail.com | password | sí | — | — |
| Owner Test | owner.mismatch@example.com | password | sí | — | — |
| Otra Persona | other.mail@example.com | password | sí | — | — |
| Ada Perfil | ada.perfil@example.com | password | sí | — | — |
| Test User | test@example.com | password | sí | — | — |
| Aiara | aiara@aiara.com | password | sí | Casa Aiara (titular sola) | — |

## Hogares

Orden de alta = cola de titularidad.

| Hogar | Titular | Miembros |
| --- | --- | --- |
| Casa Ada | Ada Lovelace | Carol |
| Casa Aiara | Aiara | (solo) |

## Perfiles

Los 8 usuarios tienen el mismo demo fijo (salvo `sex`):

- `sex`: `female` (Ada Lovelace, Carol, Ada Perfil, Aiara) / `male` (Boste, Owner Test, Otra Persona, Test User)
- `birth_date`: `1990-05-15`
- `height_cm`: `170`
- `activity_level`: `moderate`
- `sports`: `[]`
- `goal`: `maintain`
- `cadence`: `14`
