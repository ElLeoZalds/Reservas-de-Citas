<?php

namespace App\Controllers;

use App\Models\UserModel;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class AuthController extends BaseController
{
    protected $userModel;
    
    public function __construct()
    {
        $this->userModel = new UserModel();
    }

    /**
     * Register a new user
     */
    public function register()
    {
        // Validar datos de entrada
        $rules = [
            'name' => [
                'label'  => 'Nombre',
                'rules'  => 'required|min_length[3]|max_length[100]',
                'errors' => [
                    'required' => 'El nombre es requerido',
                    'min_length' => 'El nombre debe tener al menos 3 caracteres'
                ]
            ],
            'email' => [
                'label'  => 'Correo electrónico',
                'rules'  => 'required|valid_email|is_unique[users.email]',
                'errors' => [
                    'required' => 'El correo electrónico es requerido',
                    'valid_email' => 'El correo electrónico no es válido',
                    'is_unique' => 'Este correo electrónico ya está registrado'
                ]
            ],
            'password' => [
                'label'  => 'Contraseña',
                'rules'  => 'required|min_length[6]',
                'errors' => [
                    'required' => 'La contraseña es requerida',
                    'min_length' => 'La contraseña debe tener al menos 6 caracteres'
                ]
            ]
        ];

        if (!$this->validate($rules)) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $this->validator->getErrors()
                ]);
        }

        // Preparar datos para guardar
        $data = [
            'name' => $this->request->getPost('name'),
            'email' => $this->request->getPost('email'),
            'password' => $this->userModel->hashPassword($this->request->getPost('password')),
            'role' => 'client', // Por defecto todos son clientes
            'status' => 1
        ];

        // Guardar usuario
        if (!$this->userModel->insert($data)) {
            return $this->response
                ->setStatusCode(500)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error al registrar el usuario',
                    'errors' => $this->userModel->errors()
                ]);
        }

        // Obtener ID del usuario creado
        $userId = $this->userModel->getInsertID();

        return $this->response
            ->setStatusCode(201)
            ->setJSON([
                'success' => true,
                'message' => 'Usuario registrado exitosamente',
                'data' => [
                    'id' => $userId,
                    'name' => $data['name'],
                    'email' => $data['email'],
                    'role' => $data['role']
                ]
            ]);
    }

    /**
     * Login user
     */
    public function login()
    {
        // Validar datos de entrada
        $rules = [
            'email' => [
                'label'  => 'Correo electrónico',
                'rules'  => 'required|valid_email',
                'errors' => [
                    'required' => 'El correo electrónico es requerido',
                    'valid_email' => 'El correo electrónico no es válido'
                ]
            ],
            'password' => [
                'label'  => 'Contraseña',
                'rules'  => 'required',
                'errors' => [
                    'required' => 'La contraseña es requerida'
                ]
            ]
        ];

        if (!$this->validate($rules)) {
            return $this->response
                ->setStatusCode(400)
                ->setJSON([
                    'success' => false,
                    'message' => 'Error de validación',
                    'errors' => $this->validator->getErrors()
                ]);
        }

        $email = $this->request->getPost('email');
        $password = $this->request->getPost('password');

        // Buscar usuario por email
        $user = $this->userModel->findByEmail($email);

        if (!$user) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Credenciales inválidas'
                ]);
        }

        // Verificar estado del usuario
        if ($user['status'] != 1) {
            return $this->response
                ->setStatusCode(403)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario inactivo. Contacte al administrador.'
                ]);
        }

        // Verificar contraseña
        if (!$this->userModel->verifyPassword($password, $user['password'])) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Credenciales inválidas'
                ]);
        }

        // Generar token JWT
        $secretKey = env('jwt.secret', 'your-super-secret-jwt-key-change-this-in-production-2024');
        $issuedAt = time();
        $expirationTime = $issuedAt + (int)env('jwt.expire', 3600); // Token expira en 1 hora
        
        $payload = [
            'iss' => env('jwt.issuer', 'reservas-system'),
            'aud' => env('jwt.audience', 'reservas-app'),
            'iat' => $issuedAt,
            'exp' => $expirationTime,
            'sub' => $user['id'],
            'email' => $user['email'],
            'role' => $user['role'],
            'name' => $user['name']
        ];

        $token = JWT::encode($payload, $secretKey, 'HS256');

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'message' => 'Login exitoso',
                'data' => [
                    'token' => $token,
                    'user' => [
                        'id' => $user['id'],
                        'name' => $user['name'],
                        'email' => $user['email'],
                        'role' => $user['role']
                    ],
                    'expires_in' => $expirationTime - $issuedAt
                ]
            ]);
    }

    /**
     * Logout user
     */
    public function logout()
    {
        // En una implementación más avanzada, podríamos invalidar el token
        // agregándolo a una lista negra. Por ahora, simplemente respondemos.
        
        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'message' => 'Logout exitoso'
            ]);
    }

    /**
     * Get current user info
     */
    public function me()
    {
        // El usuario viene del JwtFilter
        $user = $this->request->user ?? null;
        
        if (!$user) {
            return $this->response
                ->setStatusCode(401)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no autenticado'
                ]);
        }

        // Obtener información completa del usuario
        $userData = $this->userModel->getUserWithRole($user['id']);

        if (!$userData) {
            return $this->response
                ->setStatusCode(404)
                ->setJSON([
                    'success' => false,
                    'message' => 'Usuario no encontrado'
                ]);
        }

        return $this->response
            ->setStatusCode(200)
            ->setJSON([
                'success' => true,
                'data' => $userData
            ]);
    }
}
