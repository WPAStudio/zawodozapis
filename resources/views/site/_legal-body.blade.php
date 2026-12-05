@foreach(preg_split("/\R{2,}/", trim($body)) as $paragraph)
    <p>{!! nl2br(e($paragraph)) !!}</p>
@endforeach
