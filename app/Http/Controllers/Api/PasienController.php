<?php

namespace App\Http\Controllers\Api;

use App\Models\JadwalKontrol;
use App\Models\MetodeKb;
use App\Models\Peserta;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** API aplikasi Android. Semua data selalu diambil dari akun yang login, bukan dari ID kiriman klien. */
class PasienController
{
    public function login(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email'], 'password' => ['required', 'string']]);
        $user = User::where('email', $data['email'])->first();

        if (! $user || ! Hash::check($data['password'], $user->password) || ! $user->isPasien() || ! $user->is_active) {
            return response()->json(['message' => 'Email atau kata sandi salah.'], 401);
        }

        $user->tokens()->delete(); // satu perangkat aktif per akun

        return response()->json([
            'token' => $user->createToken('android', ['*'], now()->addDays(30))->plainTextToken,
            'nama' => $user->name,
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Berhasil keluar.']);
    }

    public function jadwal(Request $request)
    {
        $data = $this->peserta($request)->jadwalKontrol()
            ->whereHas('kunjunganAsal')
            ->where('status', JadwalKontrol::STATUS_MENUNGGU)
            ->with('kunjunganAsal.metode')
            ->get()
            ->map(fn ($j) => [
                'judul' => 'Kontrol ulang '.$j->tanggal_jadwal->format('d-m-Y'),
                'isi' => 'Metode: '.($j->kunjunganAsal->metode?->nama ?? '-')
                    .($j->tanggal_jadwal->lt(today()) ? ' (sudah lewat jadwal)' : ''),
            ]);

        return response()->json(['data' => $data->values()]);
    }

    public function riwayat(Request $request)
    {
        $data = $this->peserta($request)->kunjungan()->with('metode')->get()->reverse()
            ->map(fn ($k) => [
                'judul' => $k->tanggal_kunjungan->format('d-m-Y').' - '.($k->metode?->nama ?? '-'),
                'isi' => 'Berat badan: '.($k->bb ?? '-').' kg, tensi: '.($k->tekanan_darah ?? '-')
                    ."\nTanggal kembali: ".($k->tanggal_kembali?->format('d-m-Y') ?? '-'),
            ]);

        return response()->json(['data' => $data->values()]);
    }

    public function metode(Request $request)
    {
        $this->peserta($request);

        $data = MetodeKb::orderBy('nama')->get()->map(fn ($m) => [
            'judul' => $m->nama.' ('.$m->kategori.')',
            'isi' => ($m->deskripsi ?: 'Tanyakan penjelasan kepada bidan.')
                .($m->efek_samping ? "\nEfek samping: ".$m->efek_samping : ''),
        ]);

        return response()->json(['data' => $data]);
    }

    private function peserta(Request $request): Peserta
    {
        $user = $request->user();
        abort_unless($user->isPasien() && $user->is_active, 403, 'Khusus akun peserta.');

        return $user->peserta ?? abort(404, 'Akun belum dihubungkan dengan data peserta. Hubungi bidan.');
    }
}
