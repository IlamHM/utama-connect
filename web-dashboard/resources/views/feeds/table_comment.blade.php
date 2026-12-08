@extends('layouts.app')

@section('content')
<div class="container">
    <table class="table table-hover">
        <thead>
          <tr class="table-primary">
            <th scope="col">No</th>
            <th scope="col">Content</th>
            <th scope="col">Comment By</th>
            <th scope="col">Comment</th>
          </tr>
        </thead>
        <tbody>
          @forelse ($comments as $item)
          <tr>
            <th scope="row">{{$loop->iteration}}</th>
            <td>
              @foreach ($content as $contents)
                  @if ($item->content_id == $contents->id)
                      {{$contents->title}}
                  @endif
              @endforeach
            </td>
            <td>
              @foreach ($user as $users)
                  @if ($item->user_id == $users->id)
                      {{$users->name}}
                  @endif
              @endforeach
            </td>
            <td>{{$item->comment}}</td>
          </tr>
          @empty
              <span>There is no data yet</span>
          @endforelse
        </tbody>
    </table>
</div>
@endsection