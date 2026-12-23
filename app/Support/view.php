<?php
// Templates live in views/. A controller works out the data, then shows one template with it.

/** Show views/$template.php with $data as its variables. */
function view(string $template, array $data = []): void
{
    (static function (string $__file, array $__data): void {
        extract($__data, EXTR_SKIP);
        require $__file;
    })(APP_ROOT . '/views/' . $template . '.php', $data);
}
