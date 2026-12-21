---
applyTo: "**/*.php"
description: "Use when editing PHP pages, widgets, scripts, or server-side logic in this monolithic gift-list web app."
---

# PHP project conventions

## Architecture

This project is a server-rendered PHP monolith. Most work occurs in page files under `pages/`, shared UI in `widgets/`, and central bootstrapping in `scripts/verif/index.php`.

## Required patterns

- Include `scripts/session/index.php` from the correct relative path before the verification bootstrap when the page uses the session; do not add a direct `session_start()` that bypasses its configuration.
- Include the verification bootstrap from the correct relative path: `include('../../scripts/verif/index.php');` or equivalent.
- Use the existing `$bdd` PDO instance from `scripts/verif/index.php`.
- Prefer prepared statements and positional placeholders, for example: `$bdd->prepare($sql); $response->execute(array($p1, $p2));`.
- Follow existing cursor-closing patterns when the code already uses `$response->closeCursor()`.

## App-specific logic

- Treat `$_SESSION['id_compte']` as the authenticated user id.
- Preserve soft-delete checks with `AND deleted_to IS NULL` unless a feature explicitly changes deletion semantics.
- Respect the authorization rules stored in `lic_autorisation` (`id_compte`, `id_liste`, `type`).
- Preserve app-specific behavior such as public/limited/private list access and owner/moderator roles.
- Follow the existing URL conventions in the affected file; do not normalize URLs across the site without a request.

## Editing guidance

- For phase 3, extract focused responsibilities into PSR-4 modules when covered by characterization tests; keep existing routes and avoid framework-wide rewrites.
- Match the surrounding code style instead of creating new abstractions.
- For list and idea pages, verify both the DB query and the permission logic before changing behavior.
- If a route, link, or authorization rule changes, update the related screens in the same patch.
