<?php

namespace App\Http\Controllers;

use App\Models\PaymentAccount;
use Illuminate\Http\Request;

class PaymentAccountController extends Controller
{
    public function store(Request $request)
    {
        PaymentAccount::create($this->validatedData($request));

        return back()->with('success', 'Rekening pembayaran berhasil ditambahkan');
    }

    public function update(Request $request, PaymentAccount $paymentAccount)
    {
        $paymentAccount->update($this->validatedData($request));

        return back()->with('success', 'Rekening pembayaran berhasil diperbarui');
    }

    public function destroy(PaymentAccount $paymentAccount)
    {
        $paymentAccount->delete();

        return back()->with('success', 'Rekening pembayaran berhasil dihapus');
    }

    private function validatedData(Request $request): array
    {
        return $request->validate([
            'label' => 'required|string|max:255',
            'payment_destination' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'account_number' => 'required|string|max:255',
            'is_active' => 'nullable|boolean',
        ]) + ['is_active' => false];
    }
}
