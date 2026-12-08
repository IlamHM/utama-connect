@extends('layouts.app')

@section('content')
<div class="container">
  <div class="row">
    <div class="col-dm-4 mb-2">
      <!-- Button trigger modal -->
      <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#staticBackdrop">
        Add New Users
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
          <th scope="col">Email</th>
          <th scope="col">Fullname</th>
          <th scope="col">Roles</th>
          <th scope="col">Status</th>
          <th scope="col">Action</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <th scope="row">1</th>
          <td>@mdo</td>
          <td>Mark Otto</td>
          <td>Admin</td>
          <td>Online</td>
          <td colspan="3">
            <button class="btn btn-primary">View</button>
            <button class="btn btn-warning text-white">Edit</button>
            <button class="btn btn-danger text-white">Delete</button>
          </td>
        </tr>
        <tr>
          <th scope="row">2</th>
          <td>@fat</td>
          <td>Jacob Thornton</td>
          <td>Mahasiswa</td>
          <td>Online for 1 hour</td>
          <td colspan="3">
            <button class="btn btn-primary">View</button>
            <button class="btn btn-warning text-white">Edit</button>
            <button class="btn btn-danger text-white">Delete</button>
          </td>
        </tr>
        <tr>
          <th scope="row">3</th>
          <td>@twitter</td>
          <td>Larry the Bird</td>
          <td>Dosen</td>
          <td>Online 3 Hours ago</td>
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