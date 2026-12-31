<?php
declare(strict_types=1);

abstract class Controller
{
    protected function render(string $view, array $data = [], bool $admin = false): void
    {
        // Keep event forms compatible with older local helper copies. The main
        // helper is loaded by index.php; this guarded fallback prevents a fatal
        // error if a developer has an older app/helpers.php in their htdocs.
        if (!function_exists('evInputDt')) {
            function evInputDt(?string $value): string
            {
                if ($value === null || trim($value) === '') {
                    return '';
                }
                try {
                    return (new DateTimeImmutable($value))->format('Y-m-d\\TH:i');
                } catch (Throwable) {
                    return '';
                }
            }
        }

        extract($data, EXTR_SKIP);
        $title = $data['title'] ?? 'CityUp';
        $currentPage = $data['currentPage'] ?? 'home';
        $flashes = takeFlashes();

        ob_start();
        require __DIR__ . '/../Views/pages/' . $view . '.php';
        $content = ob_get_clean();

        require __DIR__ . '/../Views/' . ($admin ? 'layout.php' : 'front_layout.php');
    }

    protected function notFound(string $what): never
    {
        abort(404, $what . ' not found.');
    }
}
