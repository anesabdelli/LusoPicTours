<?php
namespace App\Model;

class UsersFilterData
{
    public ?string $keywords = null;
    public ?string $location = null;
    public ?string $email = null;
    public ?string $name = null;
    public ?bool $isVerified = null;
    public ?string $role = null;
    public ?string $sortBy = null;
}
