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
 * Handles actions related to the home page, vehicle catalog CRUD, AJAX filtering, and image uploads.
 *
 * @package App\Controllers
 */
class HomeController extends BaseController
{
    private const ALLOWED_TRANSMISSIONS = ['Automat', 'Manuál'];
    private const UPLOAD_RELATIVE_DIR = 'uploads/cars';
    private const MAX_IMAGE_SIZE = 5 * 1024 * 1024;
    private const ALLOWED_IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    /**
     * Authorizes controller actions.
     * Public pages (index, catalog, filter) are open to everyone; CRUD actions require admin role.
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
     * Displays the default home page with featured cars and catalog statistics.
     *
     * @param Request $request The incoming request.
     * @return Response The response object containing the rendered HTML.
     * @throws Exception If loading data from the database fails.
     */
    public function index(Request $request): Response
    {
        $allCars = Car::getAll(orderBy: 'id DESC');
        $featuredCars = array_slice($allCars, 0, 3);
        $carsCount = count($allCars);
        $categoriesCount = count(Category::getAll());

        return $this->html(compact('featuredCars', 'carsCount', 'categoriesCount'));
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
     * Validates and saves a new or edited car, including image upload and cleanup.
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
        $isEdit = $id > 0;
        if ($isEdit) {
            $car = Car::getOne($id);
            if ($car === null) {
                return $this->redirect($this->url('home.catalog'));
            }
        } else {
            $car = new Car();
        }

        $oldImage = $car->getImage();
        $uploadedFile = $this->getUploadedImageFile();
        $errors = $this->validateAndFillCar($car, $request, $isEdit, $uploadedFile);

        if (!empty($errors)) {
            $categories = Category::getAll(orderBy: 'name ASC');
            return $this->html(compact('car', 'categories', 'errors'), 'form');
        }

        if ($uploadedFile !== null) {
            $storedPath = $this->storeUploadedImage($uploadedFile);
            if ($storedPath === null) {
                $errors[] = 'Nepodarilo sa uložiť nahratý obrázok na server.';
                $categories = Category::getAll(orderBy: 'name ASC');
                return $this->html(compact('car', 'categories', 'errors'), 'form');
            }
            $car->setImage($storedPath);
        }

        $car->save();

        if ($oldImage !== '' && $oldImage !== $car->getImage()) {
            $this->deleteLocalImage($oldImage);
        }

        return $this->redirect($this->url('home.catalog'));
    }

    /**
     * Deletes a selected car and its locally uploaded image file (Delete).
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
            $imagePath = $car->getImage();
            $car->delete();
            $this->deleteLocalImage($imagePath);
        }

        return $this->redirect($this->url('home.catalog'));
    }

    /**
     * Validates submitted vehicle form data and populates the Car model.
     *
     * @param Car $car Target Car entity.
     * @param Request $request Incoming POST request.
     * @param bool $isEdit True when editing an existing vehicle.
     * @param array<string, mixed>|null $uploadedFile Uploaded file metadata from $_FILES.
     * @return string[] List of validation error messages.
     * @throws Exception If database lookup fails.
     */
    private function validateAndFillCar(
        Car $car,
        Request $request,
        bool $isEdit,
        ?array $uploadedFile
    ): array {
        $errors = [];

        $title = trim((string)$request->value('title'));
        $categoryRaw = trim((string)$request->value('category_id'));
        $priceRaw = str_replace(',', '.', trim((string)$request->value('price')));
        $mileageRaw = trim((string)$request->value('mileage'));
        $transmission = trim((string)$request->value('transmission'));
        $seatsRaw = trim((string)$request->value('seats'));
        $feature = trim((string)$request->value('feature'));
        $imageUrl = trim((string)$request->value('image'));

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

        if ($uploadedFile !== null) {
            $uploadError = $this->validateUploadedImage($uploadedFile);
            if ($uploadError !== null) {
                $errors[] = $uploadError;
            }
        } elseif ($imageUrl !== '') {
            $scheme = strtolower((string)parse_url($imageUrl, PHP_URL_SCHEME));
            if (
                mb_strlen($imageUrl) > 500
                || filter_var($imageUrl, FILTER_VALIDATE_URL) === false
                || !in_array($scheme, ['http', 'https'], true)
            ) {
                $errors[] = 'Zadajte platnú URL adresu obrázka (http:// alebo https://).';
            }
            $car->setImage($imageUrl);
        } elseif (!$isEdit || $car->getImage() === '') {
            $errors[] = 'Nahrajte obrázok vozidla alebo zadajte platnú URL adresu obrázka.';
        }

        return $errors;
    }

    /**
     * Returns uploaded file array if a file was submitted, or null when left empty.
     *
     * @return array<string, mixed>|null
     */
    private function getUploadedImageFile(): ?array
    {
        if (!isset($_FILES['image_file']) || !is_array($_FILES['image_file'])) {
            return null;
        }

        $errorCode = (int)($_FILES['image_file']['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        return $_FILES['image_file'];
    }

    /**
     * Validates an uploaded image file (upload status, size, and real MIME type).
     *
     * @param array<string, mixed> $file File entry from $_FILES.
     * @return string|null Error message or null if valid.
     */
    private function validateUploadedImage(array $file): ?string
    {
        $errorCode = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
            return 'Obrázok je príliš veľký (maximálna povolená veľkosť je 5 MB).';
        }
        if ($errorCode !== UPLOAD_ERR_OK) {
            return 'Nahrávanie obrázka zlyhalo. Skúste to znova.';
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > self::MAX_IMAGE_SIZE) {
            return 'Obrázok musí mať veľkosť najviac 5 MB.';
        }

        $tmpName = (string)($file['tmp_name'] ?? '');
        if ($tmpName === '' || !is_uploaded_file($tmpName)) {
            return 'Neplatný nahratý súbor.';
        }

        $imageInfo = @getimagesize($tmpName);
        $mime = is_array($imageInfo) ? (string)($imageInfo['mime'] ?? '') : '';
        if (!isset(self::ALLOWED_IMAGE_MIMES[$mime])) {
            return 'Povolené sú iba obrázky vo formáte JPG, PNG alebo WebP.';
        }

        return null;
    }

    /**
     * Moves a validated uploaded image to public/uploads/cars with a random filename.
     *
     * @param array<string, mixed> $file Validated file entry from $_FILES.
     * @return string|null Relative public path (uploads/cars/...) or null on failure.
     * @throws Exception If random_bytes fails.
     */
    private function storeUploadedImage(array $file): ?string
    {
        $tmpName = (string)($file['tmp_name'] ?? '');
        $imageInfo = @getimagesize($tmpName);
        $mime = is_array($imageInfo) ? (string)($imageInfo['mime'] ?? '') : '';

        if (!isset(self::ALLOWED_IMAGE_MIMES[$mime])) {
            return null;
        }

        $uploadDir = $this->getUploadAbsoluteDir();
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0775, true) && !is_dir($uploadDir)) {
            return null;
        }

        $extension = self::ALLOWED_IMAGE_MIMES[$mime];
        $filename = 'car_' . bin2hex(random_bytes(12)) . '.' . $extension;
        $destination = $uploadDir . '/' . $filename;

        if (!move_uploaded_file($tmpName, $destination)) {
            return null;
        }

        return self::UPLOAD_RELATIVE_DIR . '/' . $filename;
    }

    /**
     * Safely deletes a previously uploaded local car image from public/uploads/cars.
     *
     * @param string $relativePath Stored image path from Car::getImage().
     */
    private function deleteLocalImage(string $relativePath): void
    {
        $prefix = self::UPLOAD_RELATIVE_DIR . '/';
        if (!str_starts_with($relativePath, $prefix) || str_contains($relativePath, '..')) {
            return;
        }

        $uploadDirReal = realpath($this->getUploadAbsoluteDir());
        $fileReal = realpath(dirname(__DIR__, 2) . '/public/' . $relativePath);

        if (
            $uploadDirReal !== false
            && $fileReal !== false
            && str_starts_with($fileReal, $uploadDirReal . DIRECTORY_SEPARATOR)
            && is_file($fileReal)
        ) {
            @unlink($fileReal);
        }
    }

    /**
     * Returns the absolute filesystem path to the vehicle uploads directory.
     *
     * @return string
     */
    private function getUploadAbsoluteDir(): string
    {
        return dirname(__DIR__, 2) . '/public/' . self::UPLOAD_RELATIVE_DIR;
    }
}
