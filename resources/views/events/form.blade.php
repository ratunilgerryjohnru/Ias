@php($editing = isset($event))
<form method="POST" action="{{ $editing ? route('events.update', $event) : route('events.store') }}">
@csrf @if($editing) @method('PUT') @endif
<label>Title</label><input name="title" value="{{ old('title', $event->title ?? '') }}" required maxlength="120">
<label>Description</label><textarea name="description" required maxlength="3000">{{ old('description', $event->description ?? '') }}</textarea>
<label>Location</label><input name="location" value="{{ old('location', $event->location ?? '') }}" required maxlength="255">
<label>Starts at</label><input type="datetime-local" name="starts_at" value="{{ old('starts_at', $editing ? $event->starts_at->format('Y-m-d\TH:i') : '') }}" required>
<label>Ends at</label><input type="datetime-local" name="ends_at" value="{{ old('ends_at', $editing ? $event->ends_at->format('Y-m-d\TH:i') : '') }}" required>
<label>Capacity</label><input type="number" name="capacity" min="1" max="10000" value="{{ old('capacity', $event->capacity ?? 50) }}" required>
<label><input type="checkbox" name="is_active" value="1" {{ old('is_active', $event->is_active ?? true) ? 'checked' : '' }} style="width:auto"> Active registration</label>
<button type="submit" style="margin-top:16px">{{ $editing ? 'Save Changes' : 'Create Event' }}</button>
</form>
