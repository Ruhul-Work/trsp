@extends('backend.layouts.master')
@section('meta')
    <title>Home Banner-2 - {{ get_option('title') }}</title>
@endsection

@section('content')
    <div id="app">
        <div class="page-header">
            <div class="add-item d-flex">
                <div class="page-title">
                    <h4>Home Banner-2</h4>
                    <h6>Manage your Home Banner</h6>
                </div>
            </div>

            <div class="page-btn">
                <a href="javascript:void(0)" class="btn btn-primary me-2" data-bs-toggle="modal" data-bs-target="#statusModal">
                    <i data-feather="plus-circle"></i>Add New
                </a>
            </div>
        </div>
        <!-- Modal -->
        <div class="modal fade" id="statusModal" tabindex="-1" aria-labelledby="exampleModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">Home Banner-2</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <form @submit.prevent="submitForm" enctype="multipart/form-data">
                            <div class="card">
                                <div class="card-body add-product pb-0">
                                    <div class="accordion-card-one accordion" id="accordionExample">
                                        <div class="accordion-item">
                                            <div class="accordion-header" id="headingOne">
                                                <div class="accordion-button" data-bs-toggle="collapse"
                                                    data-bs-target="#collapseOne" aria-controls="collapseOne">
                                                    <div class="addproduct-icon">
                                                        <h5><i data-feather="info" class="add-info"></i><span>Basic
                                                                Information</span></h5>
                                                        <a href="javascript:void(0);"><i data-feather="chevron-down"
                                                                class="chevron-down-add"></i></a>
                                                    </div>
                                                </div>
                                            </div>
                                            <div id="collapseOne" class="accordion-collapse collapse show"
                                                aria-labelledby="headingOne" data-bs-parent="#accordionExample">

                                                <div class="accordion-body">
                                                    <div class="row">
                                                        <!-- Name Field -->
                                                        <div class="col-lg-12 col-sm-12 col-12">
                                                            <div class="mb-3 add-product required">
                                                                <label class="form-label">Name</label>
                                                                <input type="text" class="form-control"
                                                                    v-model="formData.name" placeholder="Enter text here">
                                                            </div>
                                                        </div>
                                                        <div class="col-lg-12 col-sm-12 col-12">
                                                            <div class="mb-3 add-product required">
                                                                <label class="form-label mt-3">Expires At</label>
                                                                <input type="datetime-local" class="form-control"
                                                                    v-model="formData.expiresAt">
                                                            </div>
                                                        </div>

                                                        <!-- Type Field -->
                                                        <div class="col-lg-12 col-sm-12 col-12 required">
                                                            <label class="form-label">Type</label>
                                                            <select class="form-select" v-model="formData.em_type"
                                                                width="100%">
                                                                <option value="video">Video</option>
                                                                <option value="image">Image</option>
                                                            </select>
                                                        </div>

                                                        <!-- Conditionally Show Fields Based on Type -->
                                                        <div class="col-lg-12 col-sm-12 col-12 required">
                                                            <!-- Link Field -->
                                                            <label class="form-label">Link</label>
                                                            <input type="text" class="form-control"
                                                                v-model="formData.link" placeholder="Enter link here">
                                                            <!-- Expires At Field -->
                                                        </div>

                                                        <div v-if="formData.em_type === 'image'"
                                                            class="col-lg-12 col-sm-12 col-12">
                                                            <!-- Icon Image Field -->
                                                            <div class="mb-3 add-product required">
                                                                <label class="form-label">Icon Image</label>
                                                                <div class="form-group" id="icon">
                                                                    <input type="file" id="image" name="image"
                                                                        class="form-control" ref="image"
                                                                        @change="previewImage">
                                                                </div>
                                                            </div>
                                                            <div>
                                                                <img :src="imageUrl" v-if="imageUrl"
                                                                    style="max-width: 200px; max-height: 200px;">
                                                            </div>
                                                        </div>

                                                        <!-- Status Field -->
                                                        <div class="col-lg-12 col-sm-12 col-12 required">
                                                            <label class="form-label">Status</label>
                                                            <select class="form-select" v-model="formData.status"
                                                                width="100%">
                                                                <option value="1">Active</option>
                                                                <option value="0">Inactive</option>
                                                            </select>
                                                        </div>
                                                    </div>
                                                </div>

                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="col-lg-12">
                                <div class="btn-addproduct mb-4">
                                    <button type="submit" class="btn btn-submit">Save</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <!-- Update Modal -->
        <div class="modal fade" id="statusUpdateModal" tabindex="-1" aria-labelledby="exampleModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">Home Banner</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body" id="updateOrderstatus">


                        <form @submit.prevent="updateForm" enctype="multipart/form-data">
                            <div class="card">
                                <div class="card-body add-product pb-0">
                                    <div class="accordion-card-one accordion" id="accordionExample">
                                        <div class="accordion-item">
                                            <div class="accordion-header" id="headingOne">
                                                <div class="accordion-button" data-bs-toggle="collapse"
                                                    data-bs-target="#collapseOne" aria-controls="collapseOne">
                                                    <div class="addproduct-icon">
                                                        <h5>
                                                            <i data-feather="info" class="add-info"></i>
                                                            <span>Basic Information</span>
                                                        </h5>
                                                        <a href="javascript:void(0);">
                                                            <i data-feather="chevron-down" class="chevron-down-add"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                            <div id="collapseOne" class="accordion-collapse collapse show"
                                                aria-labelledby="headingOne" data-bs-parent="#accordionExample">
                                                <div class="accordion-body">
                                                    <div class="row">
                                                        <!-- Hidden ID -->
                                                        <input type="hidden" v-model="formData.id">

                                                        <!-- Name Field -->
                                                        <div class="col-lg-12 col-sm-12 col-12">
                                                            <div class="mb-3 add-product required">
                                                                <label class="form-label">Name</label>
                                                                <input type="text" class="form-control"
                                                                    v-model="formData.name" placeholder="Enter text here">
                                                            </div>
                                                        </div>

                                                        <!-- Link Field -->
                                                        <div class="col-lg-12 col-sm-12 col-12 required">
                                                            <label class="form-label">Link</label>
                                                            <input type="text" class="form-control"
                                                                v-model="formData.link" placeholder="Enter link here">
                                                        </div>

                                                        <!-- Type Field -->
                                                        <div class="col-lg-12 col-sm-12 col-12 required">
                                                            <label class="form-label">Type</label>
                                                            <select class="form-select" v-model="formData.em_type"
                                                                width="100%">
                                                                <option value="video">Video</option>
                                                                <option value="image">Image</option>
                                                            </select>
                                                        </div>

                                                        <!-- Expires At Field -->
                                                        <div class="col-lg-12 col-sm-12 col-12 required">
                                                            <label class="form-label">Expires At</label>
                                                            <input type="datetime-local" class="form-control"
                                                                v-model="formData.expiresAt">
                                                        </div>

                                                        <!-- Status Field -->
                                                        <div class="col-lg-12 col-sm-12 col-12 required">
                                                            <label class="form-label">Status</label>
                                                            <select class="form-select" v-model="formData.status"
                                                                width="100%">
                                                                <option value="1">Active</option>
                                                                <option value="0">Inactive</option>
                                                            </select>
                                                        </div>

                                                        <!-- Icon Image -->
                                                        <div class="col-lg-12 col-sm-6 col-12"
                                                            v-if="formData.em_type === 'image'">
                                                            <div class="mb-3 add-product">
                                                                <label class="form-label">Icon Image</label>
                                                                <div class="form-group" id="icon">
                                                                    <img :src="getImageUrl(formData.image || imageUrl)"
                                                                        alt="Icon Image" class="img-thumbnail mb-2"
                                                                        width="100">
                                                                    <input type="file" id="image" name="image"
                                                                        class="form-control" ref="image"
                                                                        @change="handleImageChange">
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-12">
                                <div class="btn-addproduct mb-4">
                                    <button type="submit" class="btn btn-submit">Update</button>
                                </div>
                            </div>
                        </form>


                    </div>
                </div>
            </div>
        </div>
        <div class="row">



            <div class="col-md-3 mb-4" v-for="(item, index) in paginatedData" :key="index">
                <div class="card shadow-lg border-0 rounded-4">
                    <div class="card-header  text-white rounded-top-4">
                        <h5 class="mb-0 text-center">Banner @{{ index + 1 }}</h5>
                    </div>
                    <div class="card-body p-3">
                        <!-- Conditionally Render Video or Image -->
                        <div v-if="item.em_type === 'video'"
                            class="d-flex justify-content-center align-items-center mb-3">
                            <a :href="item.link" target="_blank" class="btn btn-primary btn-sm w-100">
                                <i class="fa fa-play-circle me-2"></i> Watch Video
                            </a>
                        </div>
                        <div v-else-if="item.em_type === 'image'">
                            <img :src="getImageUrl(item.image)" class="card-img-top rounded-3" alt="Image"
                                style="width: 100%; height: auto; object-fit: cover;">
                        </div>

                        <div class="mt-3">
                            <h6 class="card-title text-center text-dark fw-bold">@{{ item.name }}</h6>
                            <p class="text-muted text-center small">Expires At: @{{ item.expiresAt }}</p>

                            <p class="text-center mt-2">
                                <span v-if="item.status == 1" class="badge bg-success px-3 py-2">Active</span>
                                <span v-else class="badge bg-danger px-3 py-2">Inactive</span>
                            </p>

                            <div class="d-flex justify-content-between mt-3">
                                <button class="btn btn-info btn-sm w-45 text-white" @click="showData(item.id)"
                                    data-bs-toggle="modal" data-bs-target="#statusUpdateModal">
                                    <i class="fa fa-edit me-2"></i>Edit
                                </button>
                                <button class="btn btn-danger btn-sm w-45" @click="confirmDelete(item.id)">
                                    <i class="fa fa-trash me-2"></i>Delete
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>
        <!-- Image View Modal -->
        <div class="modal fade" id="imageViewModal" tabindex="-1" aria-labelledby="exampleModalLabel"
            aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="exampleModalLabel">Image Preview</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <img src="" id="modalImage" class="img-fluid" alt="Image Preview">
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('script')
    {{-- vue js cdn --}}
    <script src="{{ asset('theme/admin/assets/vue/vue.js') }}" type="text/javascript"></script>
    <script src="{{ asset('theme/admin/assets/vue/axios.min.js') }}" type="text/javascript"></script>
    {{-- this page vue scripts --}}
    @include('backend.modules.homebanner.homebanner_vue_script')
@endsection
