<?php

namespace App\Models;

use CodeIgniter\Model;

class UserModel extends Model
{
    protected $table            = 'users';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'name',
        'email',
        'password',
        'role',
        'status'
    ];

    // Dates
    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    // Validation
    protected $validationRules = [
        'name'     => 'required|min_length[3]|max_length[100]',
        'email'    => 'required|valid_email|is_unique[users.email,id,{id}]',
        'password' => 'required|min_length[6]',
        'role'     => 'permit_empty|in_list[admin,client]',
        'status'   => 'permit_empty|in_list[0,1]'
    ];

    protected $validationMessages = [
        'name' => [
            'required' => 'El nombre es requerido',
            'min_length' => 'El nombre debe tener al menos 3 caracteres'
        ],
        'email' => [
            'required' => 'El correo electrónico es requerido',
            'valid_email' => 'El correo electrónico no es válido',
            'is_unique' => 'Este correo electrónico ya está registrado'
        ],
        'password' => [
            'required' => 'La contraseña es requerida',
            'min_length' => 'La contraseña debe tener al menos 6 caracteres'
        ]
    ];

    /**
     * Find user by email
     */
    public function findByEmail(string $email)
    {
        return $this->where('email', $email)->first();
    }

    /**
     * Check if email exists
     */
    public function emailExists(string $email, ?int $excludeId = null): bool
    {
        if ($excludeId) {
            return $this->where('email', $email)
                       ->where('id !=', $excludeId)
                       ->countAllResults() > 0;
        }
        
        return $this->where('email', $email)->countAllResults() > 0;
    }

    /**
     * Hash password before save
     */
    public function hashPassword(string $password): string
    {
        return password_hash($password, PASSWORD_BCRYPT);
    }

    /**
     * Verify password
     */
    public function verifyPassword(string $password, string $hash): bool
    {
        return password_verify($password, $hash);
    }

    /**
     * Get user with role info
     */
    public function getUserWithRole(int $id)
    {
        return $this->select('id, name, email, role, status, created_at')
                    ->find($id);
    }
}
