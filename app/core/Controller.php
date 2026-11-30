<?php // app/core/Controller.php

require_once BASE_PATH . '/vendor/autoload.php';

class Controller{
    /**
     * Exige POST + CSRF para acciones que mutan estado.
     * Usar en los metodos que antes eran GET (delete/activar/toggle/anular).
     */
    protected function requirePostCsrf(string $redirect): void
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !Csrf::validate($_POST['csrf_token'] ?? '')) {
            $_SESSION['error'] = 'Solicitud inválida.';
            header('Location: ' . $redirect);
            exit;
        }
    }

    protected function view(string $view, array $data = []):void{
        extract($data);
        require BASE_PATH . "/app/views/layout/header.php";
        require BASE_PATH . "/app/views/{$view}.php";
        require BASE_PATH . "/app/views/layout/footer.php";
    }

    protected function adminView(string $view, array $data = []):void{
        extract($data);
        require BASE_PATH . "/app/views/layout/admin_header.php";
        require BASE_PATH . "/app/views/{$view}.php";
        require BASE_PATH . "/app/views/layout/admin_footer.php";
    }

    protected function login2(string $view, array $data = []):void{
        extract($data);
        require BASE_PATH . "/app/views/layout/headerlogin.php";
        require BASE_PATH . "/app/views/{$view}.php";
        require BASE_PATH . "/app/views/layout/footer.php";
    }

    protected function modal(string $view, array $data = []):void{
         extract($data);
        require BASE_PATH . "/app/views/{$view}.php";
    }
}