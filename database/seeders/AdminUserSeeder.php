<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Usuario;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_INITIAL_EMAIL');
        $password = env('ADMIN_INITIAL_PASSWORD');

        if (! is_string($email) || ! filter_var($email, FILTER_VALIDATE_EMAIL)
            || ! is_string($password) || strlen($password) < 16) {
            throw new RuntimeException(
                'Defina ADMIN_INITIAL_EMAIL e ADMIN_INITIAL_PASSWORD (com pelo menos 16 caracteres) antes de executar os seeders.'
            );
        }

        Usuario::firstOrCreate(['email' => $email], [
            'nome_completo' => env('ADMIN_INITIAL_NAME', 'Administrador'),
            'username' => env('ADMIN_INITIAL_USERNAME', 'admin'),
            'data_nascimento' => null,
            'cpf' => null,
            'rg' => null,
            'rco_siape' => null,
            'telefone' => null,
            'formacao' => 'Técnico em Desenvolvimento de Sistemas',
            'area_formacao' => 'Tecnologia da Informação',
            'data_registro' => Carbon::now(),
            'status_aprovacao' => 'ativo',
            'tipo_usuario' => 'administrador',
            'id_escola' => null,
            'password' => Hash::make($password),
        ]);
    }
}
