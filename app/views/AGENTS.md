# AGENTS — Views (`app/views`)

Read root [AGENTS.md](../../AGENTS.md) first. Security: [SECURITY.md](../../SECURITY.md).

## Purpose

HTML templates only, written in **PHP** and rendered by Flight's native
`flight\template\View` (configured in `app/config/bootstrap.php`).
No Twig, no second template engine.

## Nuances

1. Root path is `app/views/`; `render('catalogue/index')` resolves to
   `app/views/catalogue/index.php` (`.php` is optional in the name).
   `flight.views.restrict_to_path = true` blocks traversal outside that root.
2. Full pages render their body into the layout:

   ```php
   ob_start();
   ?>
   <h1>…</h1>
   <?php
   $content = (string) ob_get_clean();
   require __DIR__ . '/../layout.php';
   ```

   The two legacy module trees under `app/views/{Feature}/Views/` do the same
   with `app/views/Shared/Views/layout.php`.
3. Shared view variables come from `app/config/services.php`:
   `$csp_nonce`, `$base_url`, `$logout_csrf_token`, `$user_role`.
   Page-specific data is passed by the controller's `$app->render()` call.
4. **Escape everything**: `htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8')`.
   No raw output of request data. Never trust a value coming from a form.
5. No DB calls, no `$_ENV`, no `Flight::` facade in templates. Controllers pass
   the data.
6. Attach `nonce="<?= $escape($csp_nonce) ?>"` on any inline `<style>`/`<script>`.
7. Put reusable CSS/JS under `public/` and link with `<?= $escape($base_url) ?>`.

## Do not

- Add `.twig` files or a Twig render map.
- Use `|raw`-equivalent unescaped echoes of user input.
- Include files outside `app/views/`.
