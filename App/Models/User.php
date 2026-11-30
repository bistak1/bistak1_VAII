<?php

namespace App\Models;

use Framework\Core\IIdentity;
use Framework\Core\Model;

/**
 * Class User
 * Represents an application user and serves as the authenticated identity.
 *
 * @package App\Models
 */
class User extends Model implements IIdentity
{
    protected static ?string $tableName = 'users';
    protected static ?string $primaryKey = 'id';

    /** @var string[]|null */
    protected static ?array $fillable = [
        'name',
        'email',
    ];

    protected ?int $id = null;
    protected string $name = '';
    protected string $email = '';
    protected string $password = '';
    protected string $role = 'user';

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): void
    {
        $this->name = $name;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getPassword(): string
    {
        return $this->password;
    }

    public function setPassword(string $passwordHash): void
    {
        $this->password = $passwordHash;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function setRole(string $role): void
    {
        $this->role = $role;
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }
}
