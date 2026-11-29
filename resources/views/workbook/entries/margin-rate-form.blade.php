{{-- Change one Workbook entry's Margin rate. Needs $entry. Platform Admin only. --}}
<div class="max-w-xl rounded-2xl border border-border bg-surface p-6 sm:p-8">
    <h2 class="font-sans text-[18px] font-semibold text-foreground">Margin rate</h2>
    <p class="mt-2 text-[14px] text-muted-foreground">Changing it recalculates this entry's Margin and Consultant payout. Other entries and the default rate stay as they are.</p>
    <form method="POST" action="{{ route('workbook.entries.margin-rate', $entry) }}" class="mt-6 space-y-5">
        @csrf
        @method('PUT')
        <x-auth-field name="margin_rate" label="Margin rate (%)" inputmode="decimal" :value="\App\Support\MarginRate::display($entry->margin_rate)"/>
        <x-button type="submit">Save rate</x-button>
    </form>
</div>
