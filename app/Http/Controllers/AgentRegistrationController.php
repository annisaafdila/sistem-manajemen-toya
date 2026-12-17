<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\AgentRegistration;
use App\Models\Order;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AgentRegistrationController extends Controller
{
    /**
     * Menampilkan formulir pendaftaran Agen TOYA.
     */
    public function create(): View
    {
        return view('agent-register', [
            'serviceAreas' => Order::serviceAreas(),
            'businessTypes' => AgentRegistration::BUSINESS_TYPES,
        ]);
    }

    /**
     * Memvalidasi, menyimpan pendaftaran Agen TOYA ke database Admin, lalu mengarahkan ke halaman konfirmasi WhatsApp.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'applicant_name' => ['required', 'string', 'max:120'],
            'business_name' => ['required', 'string', 'max:140'],
            'business_type' => ['required', Rule::in(array_keys(AgentRegistration::BUSINESS_TYPES))],
            'phone' => ['required', 'string', 'min:9', 'max:25'],
            'service_area' => ['required', 'string', 'max:100'],
            'address' => ['required', 'string', 'max:500'],
            'weekly_estimate' => ['required', 'integer', 'min:1', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'applicant_name.required' => 'Nama penanggung jawab wajib diisi.',
            'business_name.required' => 'Nama kantor, kos, atau warung wajib diisi.',
            'business_type.required' => 'Kategori tempat wajib dipilih.',
            'phone.required' => 'Nomor WhatsApp wajib diisi.',
            'service_area.required' => 'Wilayah / desa pengantaran wajib dipilih.',
            'address.required' => 'Alamat lengkap wajib diisi.',
            'weekly_estimate.required' => 'Perkiraan kebutuhan galon per minggu wajib diisi.',
            'weekly_estimate.min' => 'Minimal perkiraan kebutuhan 1 galon per minggu.',
        ]);

        $normalizedPhone = Order::normalizePhone((string) $data['phone']);
        if (! str_starts_with($normalizedPhone, '628') || strlen($normalizedPhone) < 10) {
            return back()
                ->withInput()
                ->withErrors(['phone' => 'Nomor WhatsApp tidak valid. Gunakan nomor aktif Indonesia (contoh: 081234567890).']);
        }

        do {
            $code = 'AGN-'.now()->format('Ymd').'-'.Str::upper(Str::random(4));
        } while (AgentRegistration::where('registration_code', $code)->exists());

        $registration = AgentRegistration::create([
            'registration_code' => $code,
            'applicant_name' => trim((string) $data['applicant_name']),
            'business_name' => trim((string) $data['business_name']),
            'business_type' => (string) $data['business_type'],
            'phone' => $normalizedPhone,
            'service_area' => trim((string) $data['service_area']),
            'address' => trim((string) $data['address']),
            'weekly_estimate' => (int) $data['weekly_estimate'],
            'notes' => filled($data['notes'] ?? null) ? trim((string) $data['notes']) : null,
            'status' => 'menunggu_verifikasi',
        ]);

        ActivityLog::record(
            'agen',
            'Pendaftaran Agen TOYA',
            "Pendaftar baru {$registration->business_name} ({$registration->applicant_name}) mendaftar sebagai Agen TOYA ({$registration->weekly_estimate} galon/minggu).",
            $registration->registration_code
        );

        return redirect()->route('agent.success', ['registrationCode' => $registration->registration_code]);
    }

    /**
     * Menampilkan ringkasan pendaftaran Agen TOYA dan tombol kirim ke WhatsApp Admin.
     */
    public function success(string $registrationCode): View
    {
        $registration = AgentRegistration::where('registration_code', $registrationCode)->firstOrFail();

        return view('agent-success', [
            'registration' => $registration,
            'whatsappUrl' => $registration->whatsappUrl(),
            'whatsappMessage' => $registration->whatsappMessage(),
        ]);
    }
}
