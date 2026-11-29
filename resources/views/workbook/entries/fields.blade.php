{{--
    The Workbook entry form fields, shared by adding and editing. Pass:
      $consultants  approved Users, ordered by name
      $vendors      Vendors, ordered by name
      $entry        the WorkbookEntry being edited, or null when adding
--}}
@php($entry ??= null)
@foreach([['consultant_id', 'Consultant', $consultants], ['vendor_id', 'Vendor', $vendors]] as [$name, $label, $options])
    <div>
        <label for="{{ $name }}" class="block text-[13.5px] font-medium text-foreground">{{ $label }}</label>
        <select id="{{ $name }}" name="{{ $name }}"
                @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror
                class="mt-1.5 block h-10 w-full rounded-lg border border-border bg-surface px-3 text-[14.5px] text-foreground outline-none focus-visible:border-sage focus-visible:ring-2 focus-visible:ring-sage/30">
            <option value="">Choose a {{ $label }}</option>
            @foreach($options as $option)
                <option value="{{ $option->id }}" @selected((string) old($name, $entry?->{$name}) === (string) $option->id)>{{ $option->name }}</option>
            @endforeach
        </select>
        @error($name)
            <p id="{{ $name }}-error" class="mt-1.5 text-[13px] text-red-700">{{ $message }}</p>
        @enderror
    </div>
@endforeach
<div class="grid gap-5 sm:grid-cols-2">
    <x-auth-field name="start_date" label="Start date" type="date" :value="$entry?->start_date->toDateString()"/>
    <x-auth-field name="end_date" label="End date" type="date" :value="$entry?->end_date->toDateString()"/>
</div>
<x-auth-field name="vendor_amount" label="Vendor amount (USD)" inputmode="decimal" placeholder="1234.56"
              :value="$entry ? \App\Support\Money::format($entry->vendor_amount_cents) : null"/>
