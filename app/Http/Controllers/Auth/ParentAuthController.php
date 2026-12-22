<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\MdmServiceInterface;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Mdm\Exceptions\MdmApiException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ParentAuthController extends Controller
{
    public function showLogin(): Response
    {
        return Inertia::render('Auth/Login');
    }

    public function login(Request $request, MdmServiceInterface $mdmService): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', $credentials['email'])->first();

        if (
            $user
            && $user->auth_provider === User::PROVIDER_LOCAL
            && $user->password
            && Hash::check($credentials['password'], $user->password)
        ) {
            Auth::login($user, $request->boolean('remember'));
            $request->session()->regenerate();

            if ($user->isAdmin()) {
                return redirect()->intended(route('admin.registrations.index'));
            }

            return redirect()->intended(route('parent.dashboard'));
        }

        // Cek apakah akun merupakan staf / guru / admin di MDM
        $ssoAdmin = $mdmService->authenticateAdminSso($credentials['email'], $credentials['password']);
        if ($ssoAdmin !== null) {
            $adminUser = User::updateOrCreate(
                ['email' => $ssoAdmin['email']],
                [
                    'mdm_user_id' => $ssoAdmin['mdm_user_id'],
                    'name' => $ssoAdmin['name'],
                    'phone' => $ssoAdmin['phone'] ?? null,
                    'role' => User::ROLE_ADMIN_PPDB,
                    'auth_provider' => User::PROVIDER_MDM_SSO,
                ]
            );

            Auth::login($adminUser, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('admin.registrations.index'));
        }

        // Cek autentikasi orang tua yang terdaftar di MDM (email / username)
        $mdmParent = $mdmService->authenticateParent($credentials['email'], $credentials['password']);
        if ($mdmParent !== null) {
            $parentUser = User::updateOrCreate(
                ['email' => $mdmParent['email']],
                [
                    'mdm_user_id' => $mdmParent['mdm_user_id'],
                    'mdm_orang_tua_id' => $mdmParent['mdm_orang_tua_id'] ?? null,
                    'name' => $mdmParent['name'],
                    'phone' => $mdmParent['phone'] ?? '080000000000',
                    'role' => User::ROLE_PARENT,
                    'auth_provider' => User::PROVIDER_MDM_SSO,
                    'parent_profile' => $mdmParent['parent_profile'] ?? null,
                ]
            );

            Auth::login($parentUser, $request->boolean('remember'));
            $request->session()->regenerate();

            return redirect()->intended(route('parent.dashboard'));
        }

        throw ValidationException::withMessages([
            'email' => 'Email/username atau kata sandi tidak sesuai.',
        ]);
    }

    public function showRegister(): Response
    {
        return Inertia::render('Auth/Register');
    }

    public function register(Request $request, MdmServiceInterface $mdmService): RedirectResponse
    {
        if (! $request->filled('telepon') && $request->filled('phone')) {
            $request->merge(['telepon' => $request->input('phone')]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email', 'max:100', 'unique:users,email'],
            'username' => ['nullable', 'string', 'max:50'],
            'telepon' => ['required', 'string', 'regex:/^(\+62|62|0)[0-9]{8,15}$/'],
            'alamat' => ['required', 'string', 'max:500'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],

            'no_kk' => ['nullable', 'string', 'max:30'],
            'nik_ayah' => ['nullable', 'string', 'max:30'],
            'nama_ayah' => ['required', 'string', 'max:100'],
            'pendidikan_ayah' => ['required', 'string', 'max:50'],
            'pekerjaan_ayah' => ['required', 'string', 'max:100'],
            'penghasilan_ayah' => ['required', 'string', 'max:50'],
            'telepon_ayah' => ['required', 'string', 'max:30'],
            'nik_ibu' => ['nullable', 'string', 'max:30'],
            'nama_ibu' => ['required', 'string', 'max:100'],
            'pendidikan_ibu' => ['required', 'string', 'max:50'],
            'pekerjaan_ibu' => ['required', 'string', 'max:100'],
            'penghasilan_ibu' => ['required', 'string', 'max:50'],
            'telepon_ibu' => ['required', 'string', 'max:30'],
            'nama_wali' => ['nullable', 'string', 'max:100'],
            'nik_wali' => ['nullable', 'string', 'max:30'],
            'hubungan_wali' => ['nullable', 'string', 'max:50'],
        ], [
            'telepon.regex' => 'Format nomor telepon/WhatsApp harus diawali 0, 62, atau +62 diikuti 8–15 digit angka.',
        ]);

        $mdmPayload = [
            'no_kk' => $data['no_kk'] ?? null,
            'nik_ayah' => $data['nik_ayah'] ?? null,
            'nama_ayah' => $data['nama_ayah'],
            'pekerjaan_ayah' => $data['pekerjaan_ayah'],
            'penghasilan_ayah' => $data['penghasilan_ayah'],
            'nik_ibu' => $data['nik_ibu'] ?? null,
            'nama_ibu' => $data['nama_ibu'],
            'pekerjaan_ibu' => $data['pekerjaan_ibu'],
            'penghasilan_ibu' => $data['penghasilan_ibu'],
            'nama_wali' => $data['nama_wali'] ?? null,
            'nik_wali' => $data['nik_wali'] ?? null,
            'hubungan_wali' => $data['hubungan_wali'] ?? null,
            'telepon' => $data['telepon'],
            'email' => $data['email'],
            'username' => $data['username'] ?? null,
            'password' => $data['password'],
            'alamat' => $data['alamat'],
        ];

        try {
            $mdmResult = $mdmService->registerParent($mdmPayload);
        } catch (MdmApiException $e) {
            if ($e->status === 422 && $e->errors !== []) {
                throw ValidationException::withMessages($e->errors);
            }

            throw ValidationException::withMessages([
                'email' => 'Gagal mendaftarkan akun orang tua: '.$e->getMessage(),
            ]);
        }

        $parentProfile = [
            'father_name' => $data['nama_ayah'],
            'father_education' => $data['pendidikan_ayah'],
            'father_occupation' => $data['pekerjaan_ayah'],
            'father_income' => $data['penghasilan_ayah'],
            'father_phone' => $data['telepon_ayah'],
            'mother_name' => $data['nama_ibu'],
            'mother_education' => $data['pendidikan_ibu'],
            'mother_occupation' => $data['pekerjaan_ibu'],
            'mother_income' => $data['penghasilan_ibu'],
            'mother_phone' => $data['telepon_ibu'],
        ];

        $user = User::create([
            'mdm_user_id' => $mdmResult['mdm_user_id'] ?? null,
            'mdm_orang_tua_id' => $mdmResult['mdm_orang_tua_id'],
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['telepon'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_PARENT,
            'auth_provider' => User::PROVIDER_MDM_SSO,
            'parent_profile' => $parentProfile,
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('parent.dashboard')
            ->with('success', 'Akun orang tua berhasil dibuat. Silakan daftarkan calon siswa.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
