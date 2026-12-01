<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Isolasi hak akses ketat (RBAC) berbasis Auth::user():
 * - Admin HANYA boleh mengakses /admin/* (dilarang ke /buyer/* & /seller/*).
 * - Buyer & Seller DILARANG KERAS mengakses /admin/* (403 Forbidden).
 * - Seller terverifikasi (seller_verification_status === 'approved') boleh mengakses
 *   area seller (/seller/*) sekaligus berbelanja di area buyer.
 * - Buyer biasa hanya boleh mengakses area buyer (termasuk /buyer/upgrade-seller).
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->guest(route('login'))
                ->with('toast', ['msg' => 'Silakan masuk terlebih dahulu.', 'ok' => false]);
        }

        // 1. Admin terisolasi penuh di /admin/*
        if ($user->role === 'admin') {
            if (in_array('admin', $roles, true)) {
                return $next($request);
            }

            return redirect()->route('admin.dashboard')
                ->with('toast', ['msg' => 'Akun Admin hanya dapat mengakses panel Admin.', 'ok' => false]);
        }

        // 2. Non-admin dilarang keras mengakses /admin/*
        if (in_array('admin', $roles, true)) {
            abort(403, 'Akses ditolak. Halaman ini khusus untuk Admin Kampus.');
        }

        // 3. Area Seller hanya untuk penjual terverifikasi (approved)
        if (in_array('seller', $roles, true) && $user->isApprovedSeller()) {
            return $next($request);
        }

        // 4. Area Buyer boleh diakses oleh buyer maupun seller terverifikasi
        if (in_array('buyer', $roles, true) && ($user->role === 'buyer' || $user->isApprovedSeller())) {
            return $next($request);
        }

        return redirect()->route(self::homeRoute($user->role))
            ->with('toast', ['msg' => 'Kamu tidak memiliki izin untuk mengakses halaman tersebut.', 'ok' => false]);
    }

    public static function homeRoute(?string $role): string
    {
        return match ($role) {
            'seller' => 'seller.dashboard',
            'admin' => 'admin.dashboard',
            'buyer' => 'buyer.home',
            default => 'landing',
        };
    }
}
