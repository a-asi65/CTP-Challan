<?php
// app/Core/View.php

namespace App\Core;

class View
{
    public static function render(string $viewPath, array $data = [], ?string $layout = 'layouts/main'): void
    {
        // Add global helper data
        $data['currentUser'] = Auth::user();
        $data['flashSuccess'] = Session::getFlash('success');
        $data['flashError'] = Session::getFlash('error');
        $data['flashInfo'] = Session::getFlash('info');
        $data['csrfToken'] = Csrf::token();
        $data['csrfField'] = Csrf::field();
        $data['appConfig'] = require __DIR__ . '/../../config/app.php';

        extract($data);

        $viewFile = __DIR__ . '/../Views/' . $viewPath . '.php';
        if (!file_exists($viewFile)) {
            die("View file not found: {$viewPath}");
        }

        ob_start();
        require $viewFile;
        $content = ob_get_clean();

        if ($layout) {
            $layoutFile = __DIR__ . '/../Views/' . $layout . '.php';
            if (!file_exists($layoutFile)) {
                die("Layout file not found: {$layout}");
            }
            require $layoutFile;
        } else {
            echo $content;
        }
    }
}
