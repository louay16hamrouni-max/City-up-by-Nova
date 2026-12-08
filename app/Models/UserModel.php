<?php
declare(strict_types=1);

class UserModel
{
    private int $id = 0;
    private string $username = '';
    private string $email = '';
    private string $password = '';
    private string $role = 'user';
    private string $status = 'active';
    private string $lastLoginAt = '';
    private string $createdAt = '';

    public function getId(): int { return $this->id; }
    public function getUsername(): string { return $this->username; }
    public function getEmail(): string { return $this->email; }
    public function getPassword(): string { return $this->password; }
    public function getRole(): string { return $this->role; }
    public function getStatus(): string { return $this->status; }
    public function getLastLoginAt(): string { return $this->lastLoginAt; }
    public function getCreatedAt(): string { return $this->createdAt; }

    public function setId(int $v): void { $this->id = $v; }
    public function setUsername(string $v): void { $this->username = $v; }
    public function setEmail(string $v): void { $this->email = $v; }
    public function setPassword(string $v): void { $this->password = $v; }
    public function setRole(string $v): void { $this->role = $v; }
    public function setStatus(string $v): void { $this->status = $v; }
    public function setLastLoginAt(string $v): void { $this->lastLoginAt = $v; }
    public function setCreatedAt(string $v): void { $this->createdAt = $v; }

    public function isBlocked(): bool { return $this->status === 'blocked'; }
    public function isAdmin(): bool { return $this->role === 'admin'; }

    public static function fromArray(array $row): self
    {
        $u = new self();
        $u->setId((int) ($row['id'] ?? 0));
        $u->setUsername((string) ($row['username'] ?? ''));
        $u->setEmail((string) ($row['email'] ?? ''));
        $u->setPassword((string) ($row['password'] ?? ''));
        $u->setRole((string) ($row['role'] ?? 'user'));
        $u->setStatus((string) ($row['status'] ?? 'active'));
        $u->setLastLoginAt((string) ($row['last_login_at'] ?? ''));
        $u->setCreatedAt((string) ($row['created_at'] ?? ''));
        return $u;
    }
}
