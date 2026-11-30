<?php

namespace App\Controllers;

use App\Configuration;
use App\Models\User;
use Exception;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class AuthController
 * Handles user login, registration, and logout actions.
 *
 * @package App\Controllers
 */
class AuthController extends BaseController
{
    /**
     * Redirects to the login page.
     *
     * @param Request $request
     * @return Response
     */
    public function index(Request $request): Response
    {
        return $this->redirect(Configuration::LOGIN_URL);
    }

    /**
     * Authenticates a user and processes the login form.
     *
     * @param Request $request
     * @return Response
     * @throws Exception
     */
    public function login(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('home.catalog'));
        }

        $message = null;
        $email = '';

        if ($request->isPost()) {
            $email = trim((string)$request->value('email'));
            $password = (string)$request->value('password');

            if ($this->app->getAuthenticator()->login($email, $password)) {
                return $this->redirect($this->url('home.catalog'));
            }

            $message = 'Nesprávny e-mail alebo heslo.';
        }

        return $this->html(compact('message', 'email'));
    }

    /**
     * Registers a new customer account and logs the user in.
     *
     * @param Request $request
     * @return Response
     * @throws Exception
     */
    public function register(Request $request): Response
    {
        if ($this->user->isLoggedIn()) {
            return $this->redirect($this->url('home.catalog'));
        }

        $errors = [];
        $name = '';
        $email = '';

        if ($request->isPost()) {
            $name = trim((string)$request->value('name'));
            $email = trim((string)$request->value('email'));
            $password = (string)$request->value('password');
            $passwordConfirm = (string)$request->value('password_confirm');

            if (mb_strlen($name) < 3) {
                $errors[] = 'Meno a priezvisko musí mať aspoň 3 znaky.';
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Zadajte platnú e-mailovú adresu.';
            } elseif (!empty(User::getAll('email = ?', [$email]))) {
                $errors[] = 'Účet s týmto e-mailom už existuje.';
            }
            if (strlen($password) < 6) {
                $errors[] = 'Heslo musí mať aspoň 6 znakov.';
            } elseif ($password !== $passwordConfirm) {
                $errors[] = 'Zadané heslá sa nezhodujú.';
            }

            if (empty($errors)) {
                $user = new User();
                $user->setName($name);
                $user->setEmail($email);
                $user->setPassword(password_hash($password, PASSWORD_DEFAULT));
                $user->setRole('user');
                $user->save();

                $this->app->getAuthenticator()->login($email, $password);
                return $this->redirect($this->url('home.catalog'));
            }
        }

        return $this->html(compact('errors', 'name', 'email'));
    }

    /**
     * Logs out the current user and terminates the session.
     *
     * @param Request $request
     * @return Response
     */
    public function logout(Request $request): Response
    {
        $this->app->getAuthenticator()->logout();
        return $this->html();
    }
}
