@php($editing = isset($event))
<form method="POST" action="{{ $editing ? route('events.update', $event) : route('events.store') }}">
@csrf @if($editing) @method('PUT') @endif
<label>Title</label><input name="title" value="{{ old('title', $event->title ?? '') }}" required maxlength="120">
<label>Description</label><textarea name="description" required maxlength="3000">{{ old('description', $event->description ?? '') }}</textarea>
<label>Location</label><input name="location" value="{{ old('location', $event->location ?? '') }}" required maxlength="255">
<label for="hosted_by">Hosted by</label><input id="hosted_by" name="hosted_by" value="{{ old('hosted_by', $event->hosted_by ?? auth()->user()->name) }}" required maxlength="120">
<fieldset class="datetime-range">
    <legend>Event date and time</legend>
    <div class="datetime-range-field">
        <label for="starts_at">Starts at</label>
        <input id="starts_at" type="datetime-local" name="starts_at" value="{{ old('starts_at', $editing ? $event->starts_at->format('Y-m-d\TH:i') : '') }}" required step="60">
    </div>
    <span class="datetime-range-connector" aria-hidden="true">to</span>
    <div class="datetime-range-field">
        <label for="ends_at">Ends at</label>
        <input id="ends_at" type="datetime-local" name="ends_at" value="{{ old('ends_at', $editing ? $event->ends_at->format('Y-m-d\TH:i') : '') }}" required step="60">
    </div>
</fieldset>
<label>Capacity</label><input type="number" name="capacity" min="1" max="10000" value="{{ old('capacity', $event->capacity ?? 50) }}" required>
<label class="checkbox-field"><input type="checkbox" name="is_active" value="1" {{ old('is_active', $event->is_active ?? true) ? 'checked' : '' }}> Active registration</label>
<button type="submit" style="margin-top:16px">{{ $editing ? 'Save Changes' : 'Create Event' }}</button>
</form>
