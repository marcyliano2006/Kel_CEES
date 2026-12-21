<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    /**
     * Menampilkan form login
     */
    public function showLogin()
    {
        if (session('user_id')) {
            return redirect()->route('dashboard');
        }
        return view('login');
    }

    /**
     * Memproses autentikasi login pengguna (mendukung password hash & plain text lama)
     */
    public function processLogin(Request $request)
    {
        $request->validate([
            'email' => 'required',
            'password' => 'required',
        ]);

        $field = filter_var($request->email, FILTER_VALIDATE_EMAIL) ? 'email' : 'npm';
        $user = User::findByEmail($request->email, $field);

        $passwordValid = false;
        if ($user) {
            // Mendukung password yang sudah di-hash maupun password lama plain text
            $passwordValid = Hash::check($request->password, $user->password)
                || $request->password === $user->password;
        }

        if ($user && $passwordValid) {
            session([
                'user_id' => $user->id,
                'user_name' => $user->name,
            ]);

            return redirect()->route('dashboard');
        }

        return back()->with('error', 'Alamat Email/NPM atau kata sandi salah!');
    }

    /**
     * Menampilkan form registrasi akun
     */
    public function showRegister()
    {
        if (session('user_id')) {
            return redirect()->route('dashboard');
        }
        return view('register');
    }

    /**
     * Memproses data registrasi & menyimpan ke database (CREATE)
     */
    public function processRegister(Request $request)
    {
        $request->validate([
            'name' => 'required',
            'npm' => 'required|unique:users,npm',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:6|confirmed',
        ]);

        $user = new User();
        $user->name = $request->name;
        $user->npm = $request->npm;
        $user->email = $request->email;
        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('login')->with('success', 'Registrasi berhasil! Silakan masuk dengan akun kalian.');
    }

    /**
     * Halaman Dashboard
     */
    public function dashboard(Request $request)
    {
        $user = $this->sessionUser($request);
        if (! $user) {
            return redirect()->route('login')->with('error', 'Akses ditolak! Silakan login terlebih dahulu.');
        }

        return view('dashboard', compact('user'));
    }

    /**
     * Menampilkan form edit profil
     */
    public function editProfile(Request $request)
    {
        $user = $this->sessionUser($request);
        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        return view('edit-profile', compact('user'));
    }

    /**
     * Memvalidasi dan menyimpan perubahan profil (UPDATE)
     */
    public function updateProfile(Request $request)
    {
        $user = $this->sessionUser($request);
        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'npm' => ['required', 'string', 'max:255', 'unique:users,npm,' . $user->id],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,' . $user->id],
        ], [
            'npm.unique' => 'NPM / NIM sudah dipakai akun lain.',
            'email.unique' => 'Alamat email sudah dipakai akun lain.',
        ], [
            'name' => 'nama lengkap',
            'npm' => 'NPM / NIM',
            'email' => 'alamat email',
        ]);

        $user->name = $data['name'];
        $user->npm = $data['npm'];
        $user->email = $data['email'];
        $user->save();

        $request->session()->put('user_name', $user->name);

        return redirect()->route('dashboard')->with('success', 'Profil berhasil diperbarui.');
    }

    /**
     * Menampilkan form ganti password
     */
    public function editPassword(Request $request)
    {
        $user = $this->sessionUser($request);
        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        return view('edit-password', compact('user'));
    }

    /**
     * Memeriksa password lama & konfirmasi lalu menyimpan password baru sebagai hash
     */
    public function updatePassword(Request $request)
    {
        $user = $this->sessionUser($request);
        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $request->validate([
            'current_password' => ['required'],
            'password' => ['required', 'string', 'min:6', 'confirmed'],
        ], [
            'current_password.required' => 'Password lama wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 6 karakter.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $currentMatches = Hash::check($request->current_password, $user->password)
            || $request->current_password === $user->password;

        if (! $currentMatches) {
            return back()->withErrors([
                'current_password' => 'Password lama tidak sesuai.',
            ])->withInput();
        }

        $user->password = Hash::make($request->password);
        $user->save();

        return redirect()->route('dashboard')->with('success', 'Password berhasil diperbarui.');
    }

    /**
     * Menghapus akun yang sedang aktif (DELETE)
     */
    public function destroyAccount(Request $request)
    {
        $user = $this->sessionUser($request);
        if (! $user) {
            return redirect()->route('login')->with('error', 'Silakan login terlebih dahulu.');
        }

        $user->delete();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('success', 'Akun berhasil dihapus.');
    }

    /**
     * Memproses logout
     */
    public function logout(Request $request)
    {
        $request->session()->flush();

        return redirect()->route('login')->with('success', 'Anda telah berhasil keluar (logout).');
    }

    /**
     * Mengambil model User aktif berdasarkan session
     */
    private function sessionUser(Request $request): ?User
    {
        $userId = $request->session()->get('user_id');
        if (! $userId) {
            return null;
        }

        $user = User::find($userId);
        if (! $user) {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return $user;
    }
}