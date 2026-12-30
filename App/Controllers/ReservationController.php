<?php

namespace App\Controllers;

use App\Models\Car;
use App\Models\Reservation;
use DateTimeImmutable;
use Exception;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;
use JsonException;

/**
 * Class ReservationController
 * Handles CRUD operations for vehicle reservations with role, ownership, and input validation.
 *
 * @package App\Controllers
 */
class ReservationController extends BaseController
{
    public const ALLOWED_STATUSES = [
        'Potvrdená',
        'Čaká na schválenie',
        'Ukončená',
        'Zrušená',
    ];

    /**
     * Authorizes controller actions based on login state, role, and record ownership.
     *
     * @param Request $request The incoming request.
     * @param string $action The action name to authorize.
     * @return bool
     * @throws Exception
     */
    public function authorize(Request $request, string $action): bool
    {
        if (!$this->user->isLoggedIn()) {
            return false;
        }

        if ($this->user->isAdmin()) {
            return true;
        }

        if ($action === 'updateStatus') {
            return false;
        }

        if (in_array($action, ['index', 'create'], true)) {
            return true;
        }

        $id = (int)$request->value('id');
        if ($action === 'save' && $id === 0) {
            return true;
        }

        $reservation = Reservation::getOne($id);
        return $reservation !== null && $reservation->getUserId() === $this->user->getId();
    }

    /**
     * Displays reservations (all for admin, only own for regular users).
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function index(Request $request): Response
    {
        if ($this->user->isAdmin()) {
            $reservations = Reservation::getAll(orderBy: 'id DESC');
        } else {
            $reservations = Reservation::getAll('user_id = ?', [$this->user->getId()], 'id DESC');
        }

        return $this->html(compact('reservations'));
    }

    /**
     * Displays the form for creating a new reservation (Create).
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function create(Request $request): Response
    {
        $cars = Car::getAll(orderBy: 'title ASC');
        $reservation = new Reservation();
        $reservation->setCustomer($this->user->getName() ?? '');
        $reservation->setEmail($this->user->getEmail() ?? '');

        $preselectedCar = (int)$request->value('car');
        if ($preselectedCar > 0) {
            $reservation->setCarId($preselectedCar);
        } elseif (!empty($cars) && $cars[0]->getId() !== null) {
            $reservation->setCarId($cars[0]->getId());
        }

        $errors = [];
        return $this->html(compact('reservation', 'cars', 'errors'), 'form');
    }

    /**
     * Displays the form for editing an existing reservation (Update).
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function edit(Request $request): Response
    {
        $id = (int)$request->value('id');
        $reservation = Reservation::getOne($id);

        if ($reservation === null) {
            return $this->redirect($this->url('reservation.index'));
        }

        $cars = Car::getAll(orderBy: 'title ASC');
        $errors = [];
        return $this->html(compact('reservation', 'cars', 'errors'), 'form');
    }

    /**
     * Validates and saves a new or edited reservation to the database.
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function save(Request $request): Response
    {
        if (!$request->isPost()) {
            return $this->redirect($this->url('reservation.index'));
        }

        $id = (int)$request->value('id');
        if ($id > 0) {
            $reservation = Reservation::getOne($id);
            if ($reservation === null) {
                return $this->redirect($this->url('reservation.index'));
            }
        } else {
            $reservation = new Reservation();
        }

        $errors = $this->validateAndFillReservation($reservation, $request, $id > 0);

        if (!empty($errors)) {
            $cars = Car::getAll(orderBy: 'title ASC');
            return $this->html(compact('reservation', 'cars', 'errors'), 'form');
        }

        if ($id === 0) {
            $reservation->setUserId($this->user->getId());
        }

        $reservation->save();
        return $this->redirect($this->url('reservation.index'));
    }

    /**
     * Deletes a reservation from the database (Delete).
     *
     * @param Request $request The incoming request.
     * @return Response
     * @throws Exception
     */
    public function delete(Request $request): Response
    {
        $id = (int)$request->value('id');
        $reservation = Reservation::getOne($id);

        if ($reservation !== null) {
            $reservation->delete();
        }

        return $this->redirect($this->url('reservation.index'));
    }

    /**
     * Updates reservation status asynchronously via AJAX (admin only).
     *
     * @param Request $request The incoming JSON POST request.
     * @return Response JSON response with updated status or error message.
     * @throws Exception If database update fails.
     */
    public function updateStatus(Request $request): Response
    {
        if (!$request->isPost()) {
            return $this->json(['error' => 'Povolená je len metóda POST.'])
                ->setStatusCode(405);
        }

        try {
            $payload = $request->json();
        } catch (JsonException) {
            return $this->json(['error' => 'Neplatný JSON formát požiadavky.'])
                ->setStatusCode(400);
        }

        if (!is_object($payload)) {
            return $this->json(['error' => 'Neplatné telo požiadavky.'])
                ->setStatusCode(400);
        }

        $id = isset($payload->id) ? (int)$payload->id : 0;
        $status = isset($payload->status) ? trim((string)$payload->status) : '';

        if ($id < 1) {
            return $this->json(['error' => 'Neplatné ID rezervácie.'])
                ->setStatusCode(400);
        }

        $reservation = Reservation::getOne($id);
        if ($reservation === null) {
            return $this->json(['error' => 'Rezervácia nebola nájdená.'])
                ->setStatusCode(404);
        }

        if (!in_array($status, self::ALLOWED_STATUSES, true)) {
            return $this->json(['error' => 'Neplatný stav rezervácie.'])
                ->setStatusCode(422);
        }

        $reservation->setStatus($status);
        $reservation->save();

        return $this->json([
            'ok' => true,
            'id' => $reservation->getId(),
            'status' => $reservation->getStatus(),
        ]);
    }

    /**
     * Validates submitted reservation data and populates the Reservation model.
     *
     * @param Reservation $reservation Target Reservation entity.
     * @param Request $request Incoming POST request.
     * @param bool $isEdit True when editing an existing reservation.
     * @return string[] List of validation error messages.
     * @throws Exception If database lookup fails.
     */
    private function validateAndFillReservation(
        Reservation $reservation,
        Request $request,
        bool $isEdit
    ): array {
        $errors = [];

        $carRaw = trim((string)$request->value('car'));
        $customer = trim((string)$request->value('customer'));
        $email = trim((string)$request->value('email'));
        $phone = trim((string)$request->value('phone'));
        $date = trim((string)$request->value('date'));
        $daysRaw = trim((string)$request->value('days'));

        $carId = filter_var($carRaw, FILTER_VALIDATE_INT);
        if ($carId === false || $carId < 1 || Car::getOne($carId) === null) {
            $errors[] = 'Vyberte platné vozidlo z ponuky.';
        } else {
            $reservation->setCarId($carId);
        }

        if (mb_strlen($customer) < 3 || mb_strlen($customer) > 100) {
            $errors[] = 'Meno a priezvisko musí mať 3 až 100 znakov.';
        }
        $reservation->setCustomer($customer);

        if (mb_strlen($email) > 100 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'Zadajte platnú e-mailovú adresu.';
        }
        $reservation->setEmail($email);

        $digitsOnly = preg_replace('/\D/', '', $phone) ?? '';
        if (
            mb_strlen($phone) > 50
            || strlen($digitsOnly) < 9
            || preg_match('/^\+?[0-9\s-]+$/', $phone) !== 1
        ) {
            $errors[] = 'Telefónne číslo musí obsahovať aspoň 9 číslic a iba platné znaky.';
        }
        $reservation->setPhone($phone);

        $parsedDate = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        $isValidDate = $parsedDate !== false && $parsedDate->format('Y-m-d') === $date;
        if (!$isValidDate) {
            $errors[] = 'Zadajte platný dátum vyzdvihnutia.';
        } elseif (!$isEdit && $date < date('Y-m-d')) {
            $errors[] = 'Novú rezerváciu nie je možné vytvoriť s dátumom v minulosti.';
        }
        $reservation->setDate($date);

        $days = filter_var($daysRaw, FILTER_VALIDATE_INT);
        if ($days === false || $days < 1 || $days > 365) {
            $errors[] = 'Počet dní prenájmu musí byť celé číslo v rozsahu 1 až 365.';
        } else {
            $reservation->setDays($days);
        }

        if ($this->user->isAdmin()) {
            $status = trim((string)$request->value('status'));
            if (!in_array($status, self::ALLOWED_STATUSES, true)) {
                $errors[] = 'Vyberte platný stav rezervácie.';
            } else {
                $reservation->setStatus($status);
            }
        } else {
            $reservation->setStatus('Čaká na schválenie');
        }

        return $errors;
    }
}
