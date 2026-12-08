@extends('layouts.app')

@section('content')
<div class="container">
  <div class="row">
    <div class="col-dm-4 mb-2">
      <!-- Button trigger modal -->
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
        Add New Comment
      </button>
        <!-- Modal -->
        <div class="modal fade" id="staticBackdrop" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="staticBackdropLabel" aria-hidden="true">
          <div class="modal-dialog">
            <div class="modal-content">
              <div class="modal-header">
                <h5 class="modal-title" id="staticBackdropLabel">Modal title</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body">
                ...
              </div>
              <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary">Understood</button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  <table class="table table-hover">
      <thead >
        <tr class="table-primary">
          <th scope="col">No</th>
          <th scope="col">ContentID</th>
          <th scope="col">Title</th>
          <th scope="col">Comment By</th>
          <th scope="col">comment</th>
          <th scope="col">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <th scope="row">1</th>
          <td>2</td>
          <td>How to use laravel?</td>
          <td>Jhon Doe</td>
          <td>u can read it on laravel documentation</td>
          <td colspan="3">
            <button class="btn btn-primary">View</button>
            <button class="btn btn-warning text-white">Edit</button>
            <button class="btn btn-danger text-white">Delete</button>
          </td>
        </tr>
        <tr>
          <th scope="row">2</th>
          <td>7</td>
          <td>Yang paham algoritma tolong bantu!</td>
          <td>Jane Doe</td>
          <td><p>if A = B (condition) <br> output "success"</p></td>
          <td colspan="3">
            <button class="btn btn-primary">View</button>
            <button class="btn btn-warning text-white">Edit</button>
            <button class="btn btn-danger text-white">Delete</button>
          </td>
        </tr>
      </tbody>
  </table>
</div>
@endsection