<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\Response;

class EnsurePolarRoleModuleAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $route = $request->route();
        $routeName = is_object($route) ? $route->getName() : null;
        $moduleKey = $this->moduleKey($routeName, is_object($route) ? $route->parameter('section') : null);

        if (!$moduleKey || !Schema::hasTable('polar_role_module_access')) {
            return $next($request);
        }

        $user = Auth::user();
        $role = strtoupper((string) ($user?->role ?? ''));
        if ($role === '') {
            $role = $this->resolveLocalDemoRole($routeName);
        }

        // The administrator area is protected separately and remains the recovery path
        // for restoring portal permissions.
        if ($role === '' || $role === 'ADMIN') {
            return $next($request);
        }

        $permission = DB::table('polar_role_module_access')
            ->where('role_key', $role)
            ->where('module_key', $moduleKey)
            ->value('is_enabled');

        if ($permission === null || (bool) $permission) {
            return $next($request);
        }

        abort(403, 'Akses ke menu ini sedang dinonaktifkan oleh Administrator POLAR. Hubungi Admin jika Anda memerlukan akses.');
    }

    private function moduleKey(?string $routeName, mixed $section): ?string
    {
        if (!$routeName) return null;

        if (str_starts_with($routeName, 'student.')) {
            return match (true) {
                $routeName === 'student.dashboard' => 'student.dashboard',
                str_starts_with($routeName, 'student.freelance') => 'student.freelance',
                in_array($routeName, ['student.jobs', 'student.job-detail', 'student.job-offers'], true) => 'student.jobs',
                in_array($routeName, ['student.projects', 'student.project-history', 'student.project-detail'], true) => 'student.projects',
                in_array($routeName, [
                    'student.portfolio.public',
                    'student.portfolio.collection',
                    'student.portfolio.thumbnail',
                    'student.portfolio.media',
                    'student.portfolio.report',
                ], true) => null, // Public assets are protected by the portfolio controller's PUBLISHED/owner checks.
                str_starts_with($routeName, 'student.portfolio.') => 'student.portfolio',
                $routeName === 'student.messages' => 'student.messages',
                $routeName === 'student.notifications' => 'student.notifications',
                $routeName === 'student.account' => 'student.account',
                default => null,
            };
        }

        if (str_starts_with($routeName, 'company.')) {
            if ($routeName === 'company.dashboard') return 'company.dashboard';
            if (str_starts_with($routeName, 'company.freelance')) return 'company.freelance';
            if (str_starts_with($routeName, 'company.jobs.') || str_starts_with($routeName, 'company.applicants.')) return 'company.jobs';
            if (str_starts_with($routeName, 'company.talents.')) return 'company.talent';
            if ($routeName === 'company.messages') return 'company.messages';
            if ($routeName === 'company.module') {
                return match ((string) $section) {
                    'lowongan' => 'company.jobs',
                    'talenta' => 'company.talent',
                    'pesan' => 'company.messages',
                    'notifikasi' => 'company.notifications',
                    'profil' => 'company.profile',
                    'bantuan' => 'company.support',
                    default => null,
                };
            }
            return null;
        }

        if (str_starts_with($routeName, 'client.')) {
            return match ($routeName) {
                'client.dashboard' => 'client.dashboard',
                'client.freelance', 'client.freelance.checkout' => 'client.freelance',
                'client.orders', 'client.payments.checkout' => 'client.orders',
                'client.messages' => 'client.messages',
                'client.notifications' => 'client.notifications',
                'client.account' => 'client.account',
                'client.support' => 'client.support',
                default => null,
            };
        }

        return null;
    }

    private function resolveLocalDemoRole(?string $routeName): string
    {
        if (!app()->environment('local') || !$routeName) return '';

        $demo = match (true) {
            str_starts_with($routeName, 'student.') => [config('polar.demo_student_email', 'demo.student@polar.test'), 'STUDENT'],
            str_starts_with($routeName, 'company.') => [config('polar.demo_company_email', 'demo.company.telkom@polar.test'), 'COMPANY'],
            str_starts_with($routeName, 'client.') => [config('polar.demo_client_email', 'demo.project.pahawang@polar.test'), 'CLIENT'],
            default => null,
        };

        if (!$demo || !Schema::hasTable('users')) return '';

        $role = DB::table('users')->where('email', $demo[0])->value('role');
        return strtoupper((string) ($role ?: $demo[1]));
    }
}
