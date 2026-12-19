@extends('frontend.layouts.master')

@section('meta')
    <title>সকল অফার | {{ get_option('title') }}</title>
    <meta property="og:title" content="{{get_option('title')}}">
    <meta property="og:description" content="{{ strip_tags( get_option('description')) }}">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ asset(get_option('meta_image')) }}">
    <meta property="og:site_name" content="{{ get_option('company_name') }}">
@endsection

@section('content')
    <!-- Start breadcrumb section -->
    <section class="breadcrumb__section breadcrumb__bg">
        <div class="container">
            <div class="row row-cols-1">
                <div class="col">
                    <div class="breadcrumb__content text-center">
                        <h1 class="breadcrumb__content--title mb-25">অফার সমূহ</h1>
                        <ul class="breadcrumb__content--menu d-flex justify-content-center">
                            <li class="breadcrumb__content--menu__items">
                                <a class="text-dark" href="{{ route('home') }}">হোম</a>
                            </li>
                            <li class="breadcrumb__content--menu__items">
                                <span class="">অফার সমূহ</span>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Start special offer section -->
    <div style="min-height: 40vh; margin-top: 30px; margin-bottom: 30px;">
        <section id="special-offer-section" class="special-offer-section fetch_section">
            <div class="loader" style="display: none;"></div>
        </section>
    </div>
    <!-- End special offer section -->
@endsection

@section('scripts')
<script>
    $(document).ready(function() {
        var sectionId = 'special-offer-section';
        showLoader(sectionId);
        
        $.ajax({
            url: "{{ route('getSectionContent') }}",
            type: 'GET',
            data: { section: sectionId },
            success: function(response) {
                if (response.content.trim() === '') {
                    $('#' + sectionId).html('<div class="text-center py-5"><p>বর্তমানে কোনো অফার নেই।</p></div>');
                } else {
                    $('#' + sectionId).html(response.content);
                    if (typeof observeLazyLoadImages === 'function') {
                        observeLazyLoadImages();
                    }
                }
                hideLoader(sectionId);
            },
            error: function() {
                $('#' + sectionId).html('<div class="text-center py-5"><p>তথ্য লোড করতে সমস্যা হয়েছে। আবার চেষ্টা করুন।</p></div>');
                hideLoader(sectionId);
            }
        });
    });
</script>
@endsection
