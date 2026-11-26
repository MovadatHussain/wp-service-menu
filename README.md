# Service Menu for WordPress

A restaurant editor can change a dish or move it between courses without editing the menu page. Dishes and courses use the built-in WordPress editor. The menu inherits the site's typography.

## Try it

1. Copy this folder to `wp-content/plugins/wp-service-menu` and activate **Service Menu** under Plugins.
2. Under **Menu dishes → Courses**, add Desserts with the slug `desserts`.
3. Publish a dish titled Lemon tart, assign Desserts, and enter a short description in the excerpt. Use the Order field to set its position within the course.
4. Add a Shortcode block containing `[service_menu]` to a page. Use `[service_menu course="desserts"]` for a desserts-only page.

## Acceptance checks

- Publish Lemon tart and keep a second dish as a draft. Only Lemon tart should appear.
- Give a published dish a password. It should disappear from the menu.
- Remove all courses from a published dish. It should appear under Other dishes on the full menu.
- Filter by an unknown course. The page should display “No dishes available.”

The plugin queries published dishes at page render time and escapes dish names, course names and descriptions as text. It is designed for a small restaurant catalogue.

## Read the menu from another application

Request `GET /wp-json/service-menu/v1/dishes?page=1`. Each page contains up to 20 published, unprotected dishes. Each object has an integer id, a name and a description. Read the X-WP-TotalPages response header before requesting the next page. An empty menu returns an empty array.

On a fresh test site run `wp eval-file wp-content/plugins/wp-service-menu/checks/smoke.php` with this plugin active. The check creates three temporary dishes, verifies their visibility through the REST endpoint, then removes the fixtures.
