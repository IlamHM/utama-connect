@extends('layouts.app')

@section('content')
<div class="container">

    <table class="table table-hover">
        <thead >
          <tr class="table-primary">
            <th scope="col">No</th>
            <th scope="col">Followers</th>
            <th scope="col">Following</th>
            <th scope="col">status</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <th scope="row">1</th>
            <td>Mark</td>
            <td>Otto</td>
            <td>Unfollowed</td>
          </tr>
          <tr>
            <th scope="row">2</th>
            <td>Jacob</td>
            <td>Thornton</td>
            <td>Followed</td>
          </tr>
          <tr>
            <th scope="row">3</th>
            <td>Larry</td>
            <td>Bird</td>
            <td>unfollowed</td>
          </tr>
        </tbody>
    </table>
</div>
@endsection