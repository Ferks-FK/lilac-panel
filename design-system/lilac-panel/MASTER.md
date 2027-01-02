# Lilac Panel: design rules

Read this before changing a page. Written with the help of the
[UI/UX Pro Max](https://github.com/nextlevelbuilder/ui-ux-pro-max-skill) skill: its rules for
density, accessibility and responsive layout apply, but not its ready-made palettes and fonts.
This file wins when they disagree.

## What it is

A management system for admins of game servers, often used at night, to decide if a ban is fair.
It must look and work like one: what matters is to find a player fast and read the evidence right.
It is not a website with a brand to show.

## Layout

- Menu on the left from 1024px, on top below that. The account menu (language, log out) is at its end.
- Every page starts with a bar: the title on the left, its main button on the right.
- Lists are tables inside one bordered panel. On a phone only the columns that matter stay, the rest goes under the name.
- Actions of a row go in its "..." menu (`AppMenu.vue`).
- Every form field is an `AppField.vue`: label above, help or error below.
- Forms and questions open in a window (`AppModal.vue`, `ConfirmDialog.vue`). What is shown only once uses `locked`.
- The login is a small box in the middle of the screen, without images.

## Look

- **Color:** gray with a little green. Lilac is for the main button, the current page and the focus.
  Green and red only for states, always with the word. Use the variables of `app.css`, never a loose color.
- **Type:** Sofia Sans, without its Cyrillic: that one is Bulgarian, and there папа looks like nana. The system draws the other alphabets. Titles are bold, not big.
  Consolas only for config lines, SteamIDs and ticks.
- **Shape:** fields, buttons and menus have 6px corners, panels and windows 8px. One line around a panel, no box inside a box.
  Only menus have a shadow, because they float.
- **Mark:** the lilac flower is small, next to the name in the menu.

## Do

- Text at 16px, 14px for help, table titles and code. Numbers in columns with `tabular-nums`.
- One main button per page.
- Say what happened and what to do next, in the words of a server admin.
- Ask before what can not be undone, with a button that names the action.
- Test at 375px and 1440px, light and dark, Portuguese and English, with long, Cyrillic and Chinese names.

## Don't

- Gradients, glass, glow, giant titles, decorative images and icons, emojis.
- Rows of big numbers with an icon on top, small uppercase labels above titles.
- Animation that does not explain something.
- Invented numbers or states: if the plugin did not send it, the page says it does not know.

## Dashboard

The summary numbers are one panel split by lines, without icons. Each one is of the last 24 hours,
and the line below only says so, it never repeats a number. Under it, what happened on the left, what needs
a decision and the servers on the right. It only shows what the plugin sent.

## Detections

- One table for all servers and for one server. The filters are in the bar above it and stay in the address, so a list can be sent to another admin.
- The row has only what helps to choose. A click opens a window with everything that the plugin sent, also codes that the panel does not know yet.
- On a phone: player with the cheat below, result with the time below.
- **Player:** the same table with only this player, in all servers. The conclusion of the administrators, the IPs and the other accounts with them stay at its side, above it on a phone.
- **Types of detection:** the only place that explains the cheats and the signs, what was measured and what else can cause it. Windows and tables only have the "?" (`HelpLink.vue`) that opens it in a new tab.

## Settings

- One block for each subject: its name and what it changes on the left, the panel with the fields on the right, one button to save.
- Only for this account on top, for the whole panel below and only for the owner. Its button gets the color when there is something to save.
- What changes something outside the panel, like the Discord message, shows an example next to its fields.
- What is hidden is never deleted, and the page where it is missing says so (`HiddenNote.vue`).
- On a phone the link is in the account menu, the menu on top has no room for more.
- **My account** uses the same blocks. What is shown once (reserve codes) opens in a `locked` window.

## Installer

- The same small box as the login, one subject for each step, and the button says what it does.
- Nothing is saved before the last step. An error says what is wrong in the words of who owns the server, next to the fields.
