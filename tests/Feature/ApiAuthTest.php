<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ApiAuthTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::dropIfExists('students');
        Schema::dropIfExists('users');
        Schema::dropIfExists('personal_access_tokens');

        Schema::create('users', function (Blueprint $table): void {
            $table->increments('id_user');
            $table->string('full_name')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('phone')->nullable();
            $table->string('role');
            $table->string('account_status')->default('ACTIVE');
            $table->timestamp('deleted_at')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('students', function (Blueprint $table): void {
            $table->increments('id_student');
            $table->unsignedInteger('id_user')->unique();
            $table->string('student_number')->nullable();
            $table->string('name')->nullable();
            $table->string('phone')->nullable();
            $table->text('bio')->nullable();
            $table->timestamps();
        });

        Schema::create('admins', function (Blueprint $table): void {
            $table->increments('id_admin');
            $table->unsignedInteger('id_user')->unique();
            $table->timestamps();
        });

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function test_student_can_login_and_read_profile(): void
    {
        $userId = DB::table('users')->insertGetId([
            'full_name' => 'Mahasiswa Test',
            'email' => 'mahasiswa@student.polinela.ac.id',
            'password' => Hash::make('Password1!'),
            'role' => 'STUDENT',
            'account_status' => 'ACTIVE',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');
        DB::table('students')->insert(['id_user' => $userId, 'student_number' => '12345678', 'name' => 'Mahasiswa Test', 'created_at' => now(), 'updated_at' => now()]);

        $login = $this->postJson('/api/v1/auth/login', [
            'email' => 'mahasiswa@student.polinela.ac.id',
            'password' => 'Password1!',
            'device_name' => 'test-device',
        ]);

        $login->assertOk()->assertJsonPath('success', true)->assertJsonStructure(['data' => ['token', 'token_type', 'profile']]);

        $token = $login->json('data.token');
        $this->withToken($token)->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.role', 'STUDENT');
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->withToken('invalid-token')->getJson('/api/v1/auth/me')->assertUnauthorized();
    }

    public function test_student_cannot_access_admin_area(): void
    {
        $user = User::query()->create([
            'full_name' => 'Mahasiswa Test',
            'email' => 'student2@polinela.ac.id',
            'password' => 'Password1!',
            'role' => 'STUDENT',
        ]);
        DB::table('students')->insert(['id_user' => $user->id_user, 'student_number' => '87654321', 'name' => 'Mahasiswa Test', 'created_at' => now(), 'updated_at' => now()]);

        Sanctum::actingAs($user);
        $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
    }
}
