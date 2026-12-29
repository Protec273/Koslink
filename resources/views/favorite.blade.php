@if(!auth()->check()||auth()->user()->role==='student')
    @guest<a href="/masuk?kos={{$property->id}}" aria-label="Masuk untuk menyimpan {{$property->name}}" class="save"><x-icon name="heart" size="19"/></a>
    @else
        <form action="/favorit/{{$property->id}}" method="post" data-favorite>@csrf
            <button class="save" aria-label="Favorit {{$property->name}}" aria-pressed="{{ in_array($property->id,$saved)?'true':'false' }}"><x-icon name="heart" size="19"/></button>
        </form>
    @endguest
@endif
