
<table>
@foreach($payments as $payment)
<tr>
    <td>{{ $payment->payment_stage }}</td>
    <td>{{ $payment->payment_method }}</td>
    <td>{{ $payment->payment_date }}</td>
    <td>Rp {{ number_format($payment->amount) }}</td>
    <td>
        <form method="POST" action="{{ route('projects.payments.destroy', [$project->id, $payment->id]) }}">
            @csrf @method('DELETE')
            <button class="text-red-500">Hapus</button>
        </form>
    </td>
</tr>
@endforeach
</table>
