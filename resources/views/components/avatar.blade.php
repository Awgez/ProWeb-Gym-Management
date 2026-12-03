@props(['user', 'size' => 32])

@if($user->profile_photo_url)
    <img src="{{ $user->profile_photo_url }}" alt=""
         {{ $attributes->merge(['class' => 'avatar']) }}
         style="width:{{ $size }}px;height:{{ $size }}px;">
@else
    <span {{ $attributes->merge(['class' => 'avatar']) }}
          style="width:{{ $size }}px;height:{{ $size }}px;font-size:{{ round($size * .38) }}px;">{{ $user->initials }}</span>
@endif
