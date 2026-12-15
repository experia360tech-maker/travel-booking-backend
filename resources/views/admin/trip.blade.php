<dialog id="{{ isset($trip)?'trip'.$trip->id:'create' }}">
    <form method="dialog"><button aria-label="Close">×</button></form>
    <h2>{{ isset($trip) ? ucfirst($trip->origin).' → '.ucfirst($trip->destination) : 'Add trip' }}</h2>
    <form method="post" action="/admin/trips{{ isset($trip)?'/'.$trip->id:'' }}" class="action">
        @csrf
        @isset($trip)
            @method('PATCH')
            <input type="hidden" name="previous" value="{{ $trip->available }}">
            <input type="hidden" name="previous_fare" value="{{ $trip->fare_paise }}">
            <small>Trip #{{ $trip->id }} · {{ $ist($trip->departure_utc) }} IST. Existing bookings keep their original price.</small>
        @else
            <label>Mode<select name="mode">
                @foreach($modes as $key=>$label)
                    <option value="{{ $key }}" @selected(old('mode',request('mode'))===$key)>{{ $label }}</option>
                @endforeach
            </select></label>
            <label>From<input name="origin" required maxlength="64" value="{{ old('origin') }}"></label>
            <label>To<input name="destination" required maxlength="64" value="{{ old('destination') }}"></label>
            <label>Departure<input type="datetime-local" name="departure" required value="{{ old('departure') }}"></label>
            <small>Use IST except for Dubai and Singapore, which use local time.</small>
            <label>Duration (minutes)<input type="number" min="1" max="10080" name="minutes" required value="{{ old('minutes') }}"></label>
        @endisset
        <label>Fare per seat (₹)<input name="fare" type="number" step=".01" min=".01" required value="{{ isset($trip)?$trip->fare_paise/100:old('fare') }}"></label>
        <label>Seats left<input name="available" type="number" min="0" max="10000" required value="{{ $trip->available ?? old('available') }}"></label>
        <button>{{ isset($trip)?'Save changes':'Publish trip' }}</button>
    </form>
    @isset($trip)
        <form class="action" method="post" action="/admin/trips/{{ $trip->id }}" onsubmit="return confirm('Remove this trip permanently?')">
            @csrf @method('DELETE')
            <button class="danger">Remove unused trip</button>
        </form>
    @endisset
</dialog>
@if(!isset($trip) && old('departure'))
<script>document.getElementById('create').showModal()</script>
@endif
