@props(['date'])

<time datetime="{{ $date->toIso8601String() }}">{{ $date->copy()->timezone('Asia/Jakarta')->format('d/m/Y H:i') }} WIB</time>
