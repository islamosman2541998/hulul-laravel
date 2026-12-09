@foreach (Content::services() as $s)<option value="{{ $s->slug }}">{{ $s->name }}</option>@endforeach<option value="other">{{ $T['form']['other'] }}</option>
