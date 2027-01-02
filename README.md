# Lilac Panel

Web panel for the detections of the [Lilac](https://github.com/Ferks-FK/sm-plugin-lilac) anti-cheat.
Every game server sends what it detects, and the panel keeps it in one place.

Work in progress. Ready so far: a dashboard, the detections with filters (all or by server), the history of each player with the conclusion of the administrators, login with email and password or with Steam, users, settings where each administrator chooses the detections to see and the owner sets the link to the demos, how the Discord messages of the plugin look and how long to keep the data, login in two steps, game servers with a token each, and the API that receives the detections.

## Requirements

- PHP 8.3 or newer and Composer
- SQLite, MySQL or MariaDB

## Install

Download the panel, point your web server at its `public` folder and run:

```
composer install
```

Then open the panel in the browser. The installer tests the database, creates the tables and the account of the owner, and turns itself off.
**Do it right away: until then, anyone who opens the page can install it.**

To update, download the new version and run `composer install` again.

Add the other administrators in **Users**. All of them can do everything, except change or delete the owner, and change the settings of the whole panel.

## Connect a game server

Add it in **Servers** and copy the two lines with the address and the token to the Lilac config of that server.
The token is shown only once. If it leaks, make a new one and the old one stops working.

## Tests

```
php artisan test
```
