<div class="page-wrapper-new p-0">
    <div class="content">
        <div class="modal-header border-0 custom-modal-header">
            <div class="page-title">
                <h4>Extra Permissions ({{$user->role->name}})</h4>
            </div>
            <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <form action="{{route('user.permission.update.ajax',$user->id)}}" id="bintelForm" enctype="multipart/form-data" method="post">
            <div class="modal-body custom-modal-body">

                @csrf
                <p class="text-muted">Role permissions apply automatically. Select additional user permissions below. Selected extras remain even if the role changes.</p>

                <div class="modal-content" style="max-height: 50vh;overflow-y:scroll;border:none;overflow-x: hidden;">
                    <div class="row justify-content-center">

                        <div class="col-lg-12 pe-0">
                            <div class="table-responsive">
                                <table class="table  datanew">
                                    <thead>
                                        <tr>
                                            <th class="no-sort" style="width:50px">

                                            </th>
                                            <th>Module</th>
                                            <th style="width:50%">Group Permissions</th>
                                        </tr>
                                    </thead>
                                    <tbody>

                                        @php
                                            $old = [];
                                            $oldPermissions = implode(',', $user->extraPermissionIds());
                                            $inherited = $user->rolePermissionIds();

                                            if (!empty($oldPermissions)) {
                                                $old = explode(',', $oldPermissions);
                                            }

                                        @endphp


                                        @foreach ($permissions as $module => $modulePermissions)
                                            @php
                                                $flag = '';
                                            @endphp
                                            @foreach ($modulePermissions as $permission)
                                                @if (in_array($permission->id, $old))
                                                    @php
                                                        $flag = 'checked';
                                                    @endphp
                                                @endif
                                            @endforeach
                                            <tr>
                                                <td>
                                                    {{-- <label class="checkboxs">
                                                        <input type="checkbox" {{ $flag }}>
                                                        <span class="checkmarks ckall"></span>
                                                    </label> --}}
                                                </td>
                                                <td><strong>{{ $module }}</strong></td>
                                                <td class="d-flex">
                                                    @foreach ($modulePermissions as $permission)
                                                        <label class="checkboxs mx-2">
                                                            {{ $permission->name }}
                                                            @if (in_array((int) $permission->id, $inherited, true))
                                                                <small class="text-info">(from role)</small>
                                                            @endif
                                                            <input type="checkbox" class="custom-check"
                                                                name="permissions[]" value="{{ $permission->id }}"
                                                                @if (in_array($permission->id, $old)) checked @endif>
                                                            <span class="checkmarks"></span>
                                                        </label>
                                                    @endforeach
                                                </td>
                                            </tr>
                                        @endforeach

                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>




                <div class="modal-footer-btn">
                    <button type="button" class="btn btn-cancel me-2" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-submit">Update</button>
                </div>

            </div>

        </form>
    </div>
</div>
