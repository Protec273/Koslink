<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AccountController extends Controller
{
    public function form(Request $r)
    {
        if ($r->integer('kos') > 0) {
            $r->session()->put('url.intended', url('/kos/'.$r->integer('kos')));
        }

        return view('auth', ['register' => false]);
    }

    public function login(Request $r)
    {
        $credentials = $r->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials)) {
            return back()->withInput($r->only('email'))->withErrors(['email' => 'Email atau kata sandi salah.']);
        }
        $r->session()->regenerate();
        if (! $r->user()->active) {
            return $this->logout($r)->withErrors(['email' => 'Akun belum aktif. Pendaftaran pemilik perlu persetujuan admin.']);
        }
        if ($r->user()->role !== 'student') {
            $r->session()->forget('url.intended');

            return redirect('/dashboard');
        }

        return redirect()->intended('/');
    }

    public function logout(Request $r)
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return redirect('/masuk');
    }

    private function fields(Request $r, ?User $user = null): array
    {
        $data = $r->validate([
            'name' => 'required|string|max:80',
            'email' => ['required', 'email', 'max:150', Rule::unique('users')->ignore($user?->id)],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{9,16}$/'],
            'password' => [($user ? 'nullable' : 'required'), 'string', 'min:8', 'max:72', 'confirmed'],
        ]);
        if (empty($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }

    public function register(Request $r)
    {
        $r->validate(['role' => 'required|in:student,owner']);
        $user = User::create($this->fields($r) + ['role' => $r->role, 'active' => $r->role === 'student']);
        if (! $user->active) {
            foreach (User::whereRole('admin')->get() as $admin) {
                $admin->inform($user->name.' mendaftar sebagai pemilik kos.', '/admin/pengguna');
            }

            return redirect('/masuk')->with('success', 'Pendaftaran berhasil. Tunggu aktivasi akun pemilik oleh admin sebelum masuk.');
        }
        Auth::login($user);
        $r->session()->regenerate();

        return redirect()->intended('/');
    }

    public function profile(Request $r)
    {
        $user = $r->user();
        if ($r->isMethod('post')) {
            if ($r->filled('password') || $r->email !== $user->email) {
                $r->validate(['current_password' => 'required|current_password']);
            }
            $user->update($this->fields($r, $user));

            return back()->with('success', 'Profil diperbarui.');
        }

        return view('account', compact('user'));
    }

    public function alerts(Request $r)
    {
        $alerts = $r->user()->alerts()->latest('id')->paginate(20);
        $r->user()->alerts()->whereIn('id', $alerts->modelKeys())->whereNull('read_at')->update(['read_at' => now()]);

        return view('alerts', compact('alerts'));
    }

    public function users(Request $r)
    {
        $users = User::orderBy('active')->latest('id')->paginate(20);

        return view('manage.users', compact('users'));
    }

    public function edit(Request $r, ?User $user = null)
    {
        $user ??= new User(['role' => 'student', 'active' => true]);
        if ($r->isMethod('get')) {
            return view('account', ['user' => $user, 'adminEdit' => true]);
        }
        $r->validate(['role' => ['required', Rule::in(array_keys(User::ROLES))]]);
        $active = $r->boolean('active');
        if ($user->is($r->user()) && (! $active || $r->role !== 'admin')) {
            return back()->withErrors('Anda tidak bisa menonaktifkan atau mengubah peran admin sendiri.');
        }
        if ($user->exists && $user->role !== $r->role && ($user->properties()->exists() || $user->bookings()->exists())) {
            return back()->withErrors('Pengguna dengan kos atau transaksi tidak bisa berganti peran.');
        }
        $activated = $user->exists && ! $user->active && $active;
        $user->fill($this->fields($r, $user->exists ? $user : null) + ['active' => $active, 'role' => $r->role])->save();
        if ($activated) {
            $user->inform('Akun Anda telah diaktifkan oleh admin.', '/dashboard');
        }

        return redirect('/admin/pengguna')->with('success', 'Data pengguna disimpan.');
    }

    public function delete(Request $r, User $user)
    {
        if ($user->is($r->user()) || $user->properties()->exists() || $user->bookings()->exists()) {
            return back()->withErrors('Akun sendiri dan akun yang memiliki kos atau transaksi tidak dapat dihapus.');
        }
        $user->delete();

        return back()->with('success','Pengguna dihapus.');
    }
}
