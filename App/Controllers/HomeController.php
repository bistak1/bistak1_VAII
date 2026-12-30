<?php

namespace App\Controllers;

use App\Models\Car;
use App\Models\Category;
use Exception;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class HomeController
 * Handles actions related to the home page and vehicle catalog CRUD operations.
 *
 * @package App\Controllers
 */
class HomeController extends BaseController
{
    private const ALLOWED_TRANSMISSIONS = ['Automat', 'Manuál'];

    /**
     * Authorizes controller actions.
     * Public pages (index, catalog) are open to everyone; CRUD actions require admin role.
     *
     * @param Request $request The incoming request.
     * @param string $action The action name to authorize.
     * @return bool
     */
    public function authorize(Request $request, string $action): bool
    {
        if (in_array($action, ['index', 'catalog', 'filter'], true)) {
            return true;
        }

        return $this->user->isLoggedIn() && $this->user->isAdmin();
    }

    /**
     * Displays the default home page.
     *
     * @param Request $request The incoming request.
     * @return Response The response object containing the rendered HTML.
     */
    public function index(Request $request): Response
    {
        return $this->html();
    }

    /**
     * Displays the catalog page with all cars and categories loaded from the database (Read).
     *
     * @param Request $request The incoming request.
     * @return Response The response object containing the rendered HTML.
     * @throws Exception If the database query fails.
     */
    public function catalog(Request $request): Response
    {
        $cars = Car::getAll(orderBy: 'id DESC');
        $categories = Category::getAll(orderBy: 'name ASC');
        return $this->html(compact('cars', 'categories'));
    }

    /**
     * Filters and sorts catalog vehicles asynchronously via AJAX (JSON response).
     *
     * @param Request $request The incoming GET request with filter criteria.
     * @return Response JSON response containing matching cars and counts.
     * @throws Exception If the database query fails.
     */
    public function filter(Request $request): Response
    {
        $query = trim((string)$request->get('query'));
        $categoryId = (int)$request->get('category');
        $transmission = trim((string)$request->get('transmission'));
        $maxPriceRaw = trim((string)$request->get('maxPrice'));
        $minSeats = (int)$request->get('minSeats');
        $sortBy = trim((string)$request->get('sort'));

        $conditions = [];
        $params = [];

        if ($query !== '') {
            $conditions[] = '(title LIKE ? OR feature LIKE ?)';
            $likeValue = '%' . $query . '%';
            $params[] = $likeValue;
            $params[] = $likeValue;
        }

        if ($categoryId > 0) {
            $conditions[] = 'category_id = ?';
            $params[] = $categoryId;
        }

        if (in_array($transmission, self::ALLOWED_TRANSMISSIONS, true)) {
            $conditions[] = 'transmission = ?';
            $params[] = $transmission;
        }

        if ($maxPriceRaw !== '' && is_numeric($maxPriceRaw) && (float)$maxPriceRaw >= 0) {
            $conditions[] = 'price <= ?';
            $params[] = (float)$maxPriceRaw;
        }

        if ($minSeats > 0) {
            $conditions[] = 'seats >= ?';
            $params[] = $minSeats;
        }

        $orderBy = match ($sortBy) {
            'price-asc' => 'price ASC',
            'price-desc' => 'price DESC',
            'mileage-asc' => 'mileage ASC',
            'title-asc' => 'title ASC',
            default => 'id DESC',
        };

        $whereClause = !empty($conditions) ? implode(' AND ', $conditions) : null;
        $cars = Car::getAll($whereClause, $params, $orderBy);
        $totalCount = Car::getCount();

        $isLoggedIn = $this->user->isLoggedIn();
        $isAdmin = $isLoggedIn && $this->user->isAdmin();

        $items = [];
        foreach ($cars as $car) {
            $category = $car->getCategory();
            $items[] = [
                'id' => $car->getId(),
                'title' => $car->getTitle(),
                'category' => $category !== null ? $category->getName() : 'Osobné auto',
                'price' => $car->getPrice(),
                'mileage' => $car->getMileage(),
                'transmission' => $car->getTransmission(),
                'seats' => $car->getSeats(),
                'feature' => $car->getFeature(),
                'image' => $car->getImage(),
                'reserveUrl' => $isLoggedIn
                    ? $this->url('reservation.create', ['car' => $car->getId()])
                    : $this->url('auth.login'),
                'editUrl' => $isAdmin ? $this->url('home.edit', ['id' => $car->getId()]) : null,
                'deleteUrl' => $isAdmin ? $this->url('home.delete', ['id' => $car->getId()]) : null,
            ];
        }

        return $this->json([
            'ok' => true,
            'total' => $totalCount,
            'count' => count($items),
            'isLoggedIn' => $isLoggedIn,
            'isAdmin' => $isAdmin,
            'cars' => $items,
        ]);
    }

    /**
     * Displays the form for adding a new car (Create).
     *
     * @param Request $request The incoming request.
     * @return Response The response object containing the form view.
     * @throws Exception If loading categories fails.
     */
    public function create(Request $request): Response
    {
        $car = new Car();
        $categories = Category::getAll(orderBy: 'name ASC');
        $errors = [];
        return $this->html(compact('car', 'categories', 'errors'), 'form');
    }

    /**
     * Displays the form for editing an existing car (Update).
     *
     * @param Request $request The incoming request.
     * @return Response The response object containing the form view or redirect.
     * @throws Exception If the database query fails.
     */
    public function edit(Request $request): Response
    {
        $id = (int)$request->value('id');
        $car = Car::getOne($id);

        if ($car === null) {
            return $this->redirect($this->url('home.catalog'));
        }

        $categories = Category::getAll(orderBy: 'name ASC');
        $errors = [];
        return $this->html(compact('car', 'categories', 'errors'), 'form');
    }

    /**
     * Validates and saves a new or edited car to the database.
     *
     * @param Request $request The incoming request.
     * @return Response Redirects to the catalog page or re-renders form with errors.
     * @throws Exception If saving fails.
     */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            return $this->redirect($this->url('home.catalog'));
        }

        $id = (int)$request->value('id');
        if ($id > 0) {
            $car = Car::getOne($id);
            if ($car === null) {
                return $this->redirect($this->url('home.catalog'));
            }
        } else {
            $car = new Car();
        }

        $errors = $this->validateAndFillCar($car, $request);

        if (!empty($errors)) {
            $categories = Category::getAll(orderBy: 'name ASC');
            return $this->html(compact('car', 'categories', 'errors'), 'form');
        }

        $car->save();
        return $this->redirect($this->url('home.catalog'));
    }

    /**
     * Deletes a selected car from the database (Delete).
     *
     * @param Request $request The incoming request.
     * @return Response Redirects to the catalog page.
     * @throws Exception If deletion fails.
     */
    public function delete(Request $request): Response
    {
        $id = (int)$request->value('id');
        $car = Car::getOne($id);

        if ($car !== null) {
            $car->delete();
        }

        return $this->redirect($this->url('home.catalog'));
    }

    /**
     * Validates submitted vehicle form data and populates the Car model.
     *
     * @param Car $car Target Car entity.
     * @param Request $request Incoming POST request.
     * @return string[] List of validation error messages.
     * @throws Exception If database lookup fails.
     */
    private function validateAndFillCar(Car $car, Request $request): array
    {
        $errors = [];

        $title = trim((string)$request->value('title'));
        $categoryRaw = trim((string)$request->value('category_id'));
        $priceRaw = str_replace(',', '.', trim((string)$request->value('price')));
        $mileageRaw = trim((string)$request->value('mileage'));
        $transmission = trim((string)$request->value('transmission'));
        $seatsRaw = trim((string)$request->value('seats'));
        $feature = trim((string)$request->value('feature'));
        $image = trim((string)$request->value('image'));

        if (mb_strlen($title) < 2 || mb_strlen($title) > 100) {
            $errors[] = 'Názov vozidla musí mať 2 až 100 znakov.';
        }
        $car->setTitle($title);

        $categoryId = filter_var($categoryRaw, FILTER_VALIDATE_INT);
        if ($categoryId === false || $categoryId < 1 || Category::getOne($categoryId) === null) {
            $errors[] = 'Vyberte platnú kategóriu vozidla.';
        } else {
            $car->setCategoryId($categoryId);
        }

        if (!is_numeric($priceRaw) || (float)$priceRaw < 1 || (float)$priceRaw > 10000) {
            $errors[] = 'Cena za deň musí byť číslo v rozsahu 1 € až 10 000 €.';
        } else {
            $car->setPrice(round((float)$priceRaw, 2));
        }

        $mileage = filter_var($mileageRaw, FILTER_VALIDATE_INT);
        if ($mileage === false || $mileage < 0 || $mileage > 1000000) {
            $errors[] = 'Nájazd musí byť celé číslo v rozsahu 0 až 1 000 000 km.';
        } else {
            $car->setMileage($mileage);
        }

        if (!in_array($transmission, self::ALLOWED_TRANSMISSIONS, true)) {
            $errors[] = 'Vyberte platný typ prevodovky (Automat alebo Manuál).';
        } else {
            $car->setTransmission($transmission);
        }

        $seats = filter_var($seatsRaw, FILTER_VALIDATE_INT);
        if ($seats === false || $seats < 1 || $seats > 9) {
            $errors[] = 'Počet miest musí byť celé číslo od 1 do 9.';
        } else {
            $car->setSeats($seats);
        }

        if (mb_strlen($feature) < 2 || mb_strlen($feature) > 100) {
            $errors[] = 'Špecifikácia / výbava musí mať 2 až 100 znakov.';
        }
        $car->setFeature($feature);

        $scheme = strtolower((string)parse_url($image, PHP_URL_SCHEME));
        if (
            mb_strlen($image) > 500
            || filter_var($image, FILTER_VALIDATE_URL) === false
            || !in_array($scheme, ['http', 'https'], true)
        ) {
            $errors[] = 'Zadajte platnú URL adresu obrázka (http:// alebo https://).';
        }
        $car->setImage($image);

        return $errors;
    }
}
