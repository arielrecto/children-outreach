# Children Outreach

Student profiles with QR IDs, outreach attendance, points, and a bazaar to spend them at.
Laravel, Inertia and Vue.

## Set up

```sh
composer setup                # install, migrate and build
php artisan db:seed           # roles, plus demo logins on a local machine only
php artisan app:create-admin  # a real admin account
composer dev                  # run it
```

Local demo logins: `admin@example.com`, `teacher@example.com` and `merchant@example.com`, password `password`.

Phones only allow the camera on `https://` addresses (or `localhost`), so teachers and merchants need the app on an HTTPS address.

### Updating

```sh
composer install && npm install && npm run build
php artisan migrate
php artisan db:seed  # adds new permissions and roles; keeps your role changes
```

## How it is organised

Each feature is a module. The server side is in `app/Modules/<Name>` and its pages are in `resources/js/modules/<name>`.

| Module    | What it holds                                            |
| --------- | -------------------------------------------------------- |
| Access    | Users, roles and the list of permissions                 |
| Students  | Profiles, Excel/CSV import, QR codes, printable ID cards |
| Events    | Outreaches and bazaars, and the planning calendar        |
| Scanning  | The scanner, attendance, and every rule about points     |
| Booths    | Bazaar booths, their merchants, prices and prizes        |
| Dashboard | The home page, built from the other modules              |

Login and account settings are the Laravel starter kit's own code, in the usual places.

### Add a module

1. Create `app/Modules/<Name>/<Name>ServiceProvider.php` extending `ModuleServiceProvider`, and list it in `bootstrap/providers.php`.
2. Add `routes.php` and `Database/Migrations` beside it if needed. Both load automatically, and routes already require a login.
3. Put pages in `resources/js/modules/<name>/pages` and render them as `Inertia::render('<name>/pages/Index')`.
4. Add new permissions to `Access/Enums/PermissionName.php` and `resources/js/types/auth.ts`, then run `php artisan db:seed`.

## Rules worth knowing

- Points count only in the calendar year they were earned, in `APP_TIMEZONE`. Nothing is deleted: the ledger keeps past years.
- Point rules live in `Scanning/Services/ScanService.php`. The point buttons, scan limit and ID prefix are in `config/outreach.php`.
- At a bazaar, Food and Items booths take points and Game booths give them. Merchants only reach the booths an admin assigns to them.
- Teachers can add and import students, and plan events from today on. Editing students, and changing events that have started, is for admins.
- Student import takes `.xlsx` and `.csv`, up to 1000 students and 5 MB. PHP's own upload limits (`upload_max_filesize`, `post_max_size`) also apply and are often 2 MB.
- Scanning works from an event's date until an admin closes it.
