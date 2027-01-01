# Lilac Panel

Web panel for the detections of the [Lilac](https://github.com/Ferks-FK/sm-plugin-lilac) anti-cheat.
Every game server sends what it detects, and the panel keeps it in one place.

Work in progress. Ready so far: a dashboard, the detections with filters (all or by server), login with email and password or with Steam, users, settings where each administrator chooses the detections to see, game servers with a token each, and the API that receives the detections.

## Requirements

- PHP 8.3 or newer and Composer
- Node 22 or newer, to build the pages
- SQLite, MySQL or MariaDB

## Install

```
composer install
npm install
npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate
```

On a public server, set `APP_ENV=production`, `APP_DEBUG=false` and `APP_URL` in `.env`, and use HTTPS.

**Open it right after installing: the first account, made there or by logging in with Steam, becomes the owner.**
Add the other administrators in **Users**. For now all of them can do everything, except delete the owner.

### Security

- In production the panel only answers at the address of `APP_URL`. With another address in the browser, it shows an error.
- Wrong passwords: 5 tries a minute and 20 an hour for each address, 50 an hour for each account. The login with Steam keeps working.
- Update it often: `composer audit` and `npm audit` tell if a library has a known hole.

## Run on your PC

```
php artisan serve
```

Then open http://127.0.0.1:8000.

## Connect a game server

Add it in **Servers** and copy the two lines with the address and the token to the Lilac config of that server.
The token is shown only once. If it leaks, make a new one and the old one stops working.

## Tests

```
php artisan test
```
