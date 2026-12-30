<?php

namespace App\Controllers;

use App\Models\Category;
use Exception;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class CategoryController
 * Handles CRUD operations for vehicle categories (admin only).
 *
 * @package App\Controllers
 */
class CategoryController extends BaseController
{
    /**
     * Authorizes actions in this controller.
     * Only logged-in administrators are allowed to manage categories.
     *
     * @param Request $request The incoming request.
     * @param string $action The action name to authorize.
     * @return bool
     */
    public function authorize(Request $request, string $action): bool
    {
        return $this->user->isLoggedIn() && $this->user->isAdmin();
    }

    /**
     * Displays the list of all vehicle categories (Read).
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function index(Request $request): Response
    {
        $categories = Category::getAll(orderBy: 'name ASC');
        return $this->html(compact('categories'));
    }

    /**
     * Displays the form for adding a new category (Create).
     *
     * @param Request $request The incoming request.
     * @return Response
     */
    public function create(Request $request): Response
    {
        $category = new Category();
        $errors = [];
        return $this->html(compact('category', 'errors'), 'form');
    }

    /**
     * Displays the form for editing an existing category (Update).
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function edit(Request $request): Response
    {
        $id = (int)$request->value('id');
        $category = Category::getOne($id);

        if ($category === null) {
            return $this->redirect($this->url('category.index'));
        }

        $errors = [];
        return $this->html(compact('category', 'errors'), 'form');
    }

    /**
     * Validates and saves a new or edited category to the database.
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            return $this->redirect($this->url('category.index'));
        }

        $id = (int)$request->value('id');
        if ($id > 0) {
            $category = Category::getOne($id);
            if ($category === null) {
                return $this->redirect($this->url('category.index'));
            }
        } else {
            $category = new Category();
        }

        $name = trim((string)$request->value('name'));
        $description = trim((string)$request->value('description'));
        $errors = [];

        if (mb_strlen($name) < 2) {
            $errors[] = 'Názov kategórie musí mať aspoň 2 znaky.';
        } elseif (mb_strlen($name) > 100) {
            $errors[] = 'Názov kategórie môže mať najviac 100 znakov.';
        } else {
            $existing = $id > 0
                ? Category::getAll('name = ? AND id != ?', [$name, $id])
                : Category::getAll('name = ?', [$name]);
            if (!empty($existing)) {
                $errors[] = 'Kategória s týmto názvom už existuje.';
            }
        }

        if (mb_strlen($description) > 255) {
            $errors[] = 'Popis kategórie môže mať najviac 255 znakov.';
        }

        $category->setName($name);
        $category->setDescription($description !== '' ? $description : null);

        if (!empty($errors)) {
            return $this->html(compact('category', 'errors'), 'form');
        }

        $category->save();
        return $this->redirect($this->url('category.index'));
    }

    /**
     * Deletes a category from the database (Delete).
     * Assigned cars will have category_id set to NULL via ON DELETE SET NULL.
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function delete(Request $request): Response
    {
        $id = (int)$request->value('id');
        $category = Category::getOne($id);

        if ($category !== null) {
            $category->delete();
        }

        return $this->redirect($this->url('category.index'));
    }
}
