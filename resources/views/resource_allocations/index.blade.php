@extends('layouts.layout')
@section('content')
{{-- (2026-11-16) modern shell (partials.mz-skin); form and scripts unchanged --}}
@include('partials.mz-style')
@include('partials.mz-skin')
<div class="main-panel mz-panel">
  <div class="content-wrapper">
    <div class="mz mz-skin">
      <div class="mz-hero"><div><h1>Resource allocations</h1></div><div class="mz-right"></div></div>
      <div class="mz-card skin-body">
            

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <ul class="nav nav-tabs" role="tablist">
                <li class="nav-item"><a class="nav-link active" data-toggle="tab" href="#projectTab">Project</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#campTab">Camp</a></li>
                <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#busTab">Bus</a></li>
            <li class="nav-item"><a class="nav-link" data-toggle="tab" href="#creditTab">Credit</a></li>
            </ul>

            <div class="tab-content mt-4">
                <!-- Project Tab -->
                <div id="projectTab" class="tab-pane active">
                    <form method="POST" action="{{ route('resource-allocations.project.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>Resource</label>
                            <select name="resource_id" class="form-control">
                                @foreach($resources as $res)
                                <option value="{{ $res->id }}">{{ $res->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Project</label>
                            <select name="project_id" class="form-control">
                                @foreach($projects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>From Date</label>
                            <input type="date" name="assigned_from_date" class="form-control">
                        </div>
                        <button class="btn btn-primary">Assign</button>
                    </form>

                    <table class="table mt-3 table-bordered">
                        <thead>
                            <tr><th>#</th><th>Resource</th><th>Project</th><th>From</th></tr>
                        </thead>
                        <tbody>
                            @foreach($projectAllocations as $index => $alloc)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $alloc->resource->name ?? 'N/A' }}</td>
                                <td>{{ $alloc->project->name ?? 'N/A' }}</td>
                                <td>{{ $alloc->assigned_from_date }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Camp Tab -->
                <div id="campTab" class="tab-pane fade">
                    <form method="POST" action="{{ route('resource-allocations.camp.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>Resource</label>
                            <select name="resource_id" class="form-control">
                                @foreach($resources as $res)
                                <option value="{{ $res->id }}">{{ $res->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Camp</label>
                            <select name="camp_id" class="form-control">
                                @foreach($camps as $camp)
                                <option value="{{ $camp->id }}">{{ $camp->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Room</label>
                            <select name="room_id" class="form-control">
                                <option value="">-- Optional --</option>
                                @foreach($rooms as $room)
                                <option value="{{ $room->id }}">{{ $room->room_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>From Date</label>
                            <input type="date" name="assigned_from_date" class="form-control">
                        </div>
                        <button class="btn btn-primary">Assign</button>
                    </form>

                    <table class="table mt-3 table-bordered">
                        <thead>
                            <tr><th>#</th><th>Resource</th><th>Camp</th><th>Room</th><th>From</th></tr>
                        </thead>
                        <tbody>
                            @foreach($campAllocations as $index => $alloc)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $alloc->resource->name ?? 'N/A' }}</td>
                                <td>{{ $alloc->camp->name ?? 'N/A' }}</td>
                                <td>{{ $alloc->room->room_number ?? '-' }}</td>
                                <td>{{ $alloc->assigned_from_date }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <!-- Bus Tab -->
                <div id="busTab" class="tab-pane fade">
                    <form method="POST" action="{{ route('resource-allocations.bus.store') }}">
                        @csrf
                        <div class="form-group">
                            <label>Resource</label>
                            <select name="resource_id" class="form-control">
                                @foreach($resources as $res)
                                <option value="{{ $res->id }}">{{ $res->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Bus</label>
                            <select name="bus_id" class="form-control">
                                @foreach($buses as $bus)
                                <option value="{{ $bus->id }}">{{ $bus->bus_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Project</label>
                            <select name="project_id" class="form-control">
                                @foreach($projects as $proj)
                                <option value="{{ $proj->id }}">{{ $proj->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Allocation Date</label>
                            <input type="date" name="allocation_date" class="form-control">
                        </div>
                        <button class="btn btn-primary">Assign</button>
                    </form>

                    <table class="table mt-3 table-bordered">
                        <thead>
                            <tr><th>#</th><th>Resource</th><th>Bus</th><th>Project</th><th>Date</th></tr>
                        </thead>
                        <tbody>
                            @foreach($busAllocations as $index => $alloc)
                            <tr>
                                <td>{{ $index + 1 }}</td>
                                <td>{{ $alloc->resource->name ?? 'N/A' }}</td>
                                <td>{{ $alloc->bus->bus_number ?? 'N/A' }}</td>
                                <td>{{ $alloc->project->name ?? 'N/A' }}</td>
                                <td>{{ $alloc->allocation_date }}</td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                   <!-- Credit Tab -->
                <div id="creditTab" class="tab-pane fade">
                    <h5>Project Credit</h5>
                    <form action="{{ route('credit.store') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label>Project</label>
                            <select name="project_id" class="form-control">
                                @foreach($projects as $p)
                                <option value="{{ $p->id }}">{{ $p->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group"><label>Credit Amount</label><input type="number" name="credit_amount" class="form-control" required></div>
                        <div class="form-group"><label>Due Date</label><input type="date" name="due_date" class="form-control" required></div>
                        <button class="btn btn-primary">Add Credit</button>
                    </form>

                    <hr>

                    <h5>Create Credit Case</h5>
                    <form action="{{ route('credit-case.store') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label>Project Credit</label>
                            <select name="project_credit_id" class="form-control">
                                @foreach($projectCredits as $c)
                                <option value="{{ $c->id }}">#{{ $c->id }} - {{ $c->project->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group"><label>Case Number</label><input name="case_number" class="form-control"></div>
                        <div class="form-group"><label>Description</label><textarea name="description" class="form-control"></textarea></div>
                        <button class="btn btn-info">Create Case</button>
                    </form>

                    <hr>

                    <h5>Assign Case</h5>
                    <form action="{{ route('case-assignment.store') }}" method="POST">
                        @csrf
                        <div class="form-group">
                            <label>Credit Case</label>
                            <select name="credit_case_id" class="form-control">
                                @foreach($creditCases as $c)
                                <option value="{{ $c->id }}">#{{ $c->case_number }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Assignment Type</label>
                            <select name="assignment_type" class="form-control" onchange="toggleAssignment(this.value)">
                                <option value="Internal">Internal</option>
                                <option value="External">External</option>
                                <option value="Lawyer">Lawyer</option>
                            </select>
                        </div>
                        <div class="form-group" id="internalUser">
                            <label>Assign to User</label>
                            <select name="assigned_to_user_id" class="form-control">
                                @foreach($users as $u)
                                <option value="{{ $u->id }}">{{ $u->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group d-none" id="externalContact">
                            <label>Assign to External</label>
                            <select name="assigned_to_external_id" class="form-control">
                                @foreach($externalContacts as $e)
                                <option value="{{ $e->id }}">{{ $e->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="form-group"><label>Assigned On</label><input type="date" name="assigned_on" class="form-control"></div>
                        <div class="form-group"><label>Remarks</label><textarea name="remarks" class="form-control"></textarea></div>
                        <button class="btn btn-success">Assign</button>
                    </form>
                </div>

            </div>

        </div>
    </div>
</div>
</div>
@endsection
@section('script')
<script>
function toggleAssignment(type) {
    document.getElementById('internalUser').classList.toggle('d-none', type !== 'Internal');
    document.getElementById('externalContact').classList.toggle('d-none', type === 'Internal');
}
</script>
@endsection