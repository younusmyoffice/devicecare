@props(['text'])
@foreach (preg_split('~(https?://[^\s<>"\x27]+|(?<!\S)/(?!/)[a-zA-Z0-9_/?=&%-]+)~u', $text, -1, PREG_SPLIT_DELIM_CAPTURE) as $index => $part)@if ($index % 2 === 1)<a class="underline" href="{{ $part }}" target="_blank" rel="noopener noreferrer">{{ $part }}</a>@else{{ $part }}@endif@endforeach
