<?php

namespace App\Controllers;

use App\Models\Car;
use App\Models\Reservation;
use Exception;
use Framework\Core\BaseController;
use Framework\Http\Request;
use Framework\Http\Responses\Response;

/**
 * Class ReservationController
 * Handles CRUD operations for vehicle reservations with role and ownership authorization.
 *
 * @package App\Controllers
 */
class ReservationController extends BaseController
{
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

        return $this->html(compact('reservation', 'cars'), 'form');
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
        return $this->html(compact('reservation', 'cars'), 'form');
    }

    /**
     * Saves a new or edited reservation to the database.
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
        $reservation = ($id > 0 ? Reservation::getOne($id) : null) ?? new Reservation();

        $reservation->setFromRequest($request);

        if ($id === 0) {
            $reservation->setUserId($this->user->getId());
        }
        if (!$this->user->isAdmin()) {
            $reservation->setStatus('Čaká na schválenie');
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
}
