@if (isset($otherEditionProducts) && $otherEditionProducts->isNotEmpty())
    <div class="mt-3">
        <h5 class="h6 mb-2">অন্যান্য সংস্করণ</h5>
        <div class="d-flex flex-wrap gap-2">
            @foreach ($otherEditionProducts as $editionProduct)
                <a href="{{ route('product.details', $editionProduct->slug ?: $editionProduct->id) }}" class="btn btn-outline-primary btn-sm">
                    {{ $editionProduct->editionRelation->name ?? ($editionProduct->edition ?: $editionProduct->bangla_name) }}
                    @if ($editionProduct->product_code)
                        <small class="d-block">{{ $editionProduct->product_code }}</small>
                    @endif
                </a>
            @endforeach
        </div>
    </div>
@endif
