<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Base class of every controller. Controllers stay thin: read the request,
 * call a service or model, then render a view or redirect.
 */
abstract class Controller
{
    protected function render(string $view, array $data = []): void
    {
        View::render($view, $data);
    }

    /** Redirect with an optional flash message. */
    protected function redirect(string $path, ?string $type = null, ?string $message = null): never
    {
        if ($type !== null && $message !== null) {
            Session::message($type, $message);
        }
        redirect($path);
    }

    /**
     * Back to the form: keeps the typed values (never passwords) and the
     * field errors for the next page, plus an optional message.
     * $to: the form's path; without it, the page the user came from.
     */
    protected function back(array $errors = [], ?string $message = null, ?string $to = null): never
    {
        $old = $_POST;
        foreach (array_keys($old) as $key) {
            if ($key === '_csrf' || str_contains((string) $key, 'password')) {
                unset($old[$key]);
            }
        }
        Session::flash('old', $old);
        Session::flash('errors', $errors);
        if ($message !== null) {
            Session::message('danger', $message);
        } elseif ($errors !== []) {
            Session::message('danger', 'Please fix the highlighted fields.');
        }
        redirect($to ?? Request::backPath());
    }

    protected function json(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
}
