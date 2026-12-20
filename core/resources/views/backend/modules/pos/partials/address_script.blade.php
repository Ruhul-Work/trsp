{{--
    POS address chain (Country -> Division -> District/City -> Upazila), shared by create_order and edit_order.
    Include it inside a page <script> tag. The page must have #country_id, #division_id, #city_id and
    #upazila_id, a .refresh button, and pass $divisionCountryIds from its controller.
    The page fills the starting values itself: empty lists on create, FillAddress(order address) on edit.
--}}
        // Address chain: Country -> Division -> District/City -> Upazila.
        // Division is used only for countries whose districts have one (Bangladesh); others list districts by country.
        const divisionCountryIds = @json($divisionCountryIds).map(String);

        function FillPlaceSelect($select, items, placeholder, selectedId) {
            $select.empty().append($('<option>', { value: '', text: placeholder }));
            $.each(items, function(index, item) {
                $select.append($('<option>', {
                    value: item.id,
                    text: item.name,
                    'data-division': item.division_id || ''
                }));
            });
            // "change.select2" refreshes the select2 display without running the chain handlers below.
            $select.val(selectedId ? String(selectedId) : '').trigger('change.select2');
        }

        function ToggleDivision() {
            const usesDivision = divisionCountryIds.includes(String($('#country_id').val()));
            $('#division_id').prop('disabled', !usesDivision);
            if (!usesDivision) {
                $('#division_id').val('');
            }
        }

        function GetCities(selectedCityId) {
            var countryId = $('#country_id').val();
            FillPlaceSelect($('#upazila_id'), [], 'Select Upazila');
            if (!countryId) {
                FillPlaceSelect($('#city_id'), [], 'Select District');
                return $.Deferred().resolve().promise();
            }
            return $.post('{{ route('places.cities') }}', {
                _token: '{{ csrf_token() }}',
                country_id: countryId
            }).done(function(data) {
                FillPlaceSelect($('#city_id'), data, 'Select District', selectedCityId);
            }).fail(function(xhr, status, error) {
                console.error('Error fetching cities:', error);
            });
        }

        function GetDistricts(selectedCityId) {
            var divisionId = $('#division_id').val();
            if (!divisionId) {
                return GetCities(selectedCityId);
            }
            FillPlaceSelect($('#upazila_id'), [], 'Select Upazila');
            return $.post('{{ route('places.districts_by_division') }}', {
                _token: '{{ csrf_token() }}',
                division_id: divisionId
            }).done(function(data) {
                FillPlaceSelect($('#city_id'), data, 'Select District', selectedCityId);
            }).fail(function(xhr, status, error) {
                console.error('Error fetching districts:', error);
            });
        }

        function GetUpazilas(selectedUpazilaId) {
            var cityId = $('#city_id').val();
            if (!cityId) {
                FillPlaceSelect($('#upazila_id'), [], 'Select Upazila');
                return $.Deferred().resolve().promise();
            }
            // A district picked without a division selects its division too.
            var cityDivisionId = $('#city_id option:selected').data('division');
            if (cityDivisionId && !$('#division_id').prop('disabled') && !$('#division_id').val()) {
                $('#division_id').val(String(cityDivisionId));
            }
            return $.post('{{ route('places.upazilas') }}', {
                _token: '{{ csrf_token() }}',
                city_id: cityId
            }).done(function(data) {
                FillPlaceSelect($('#upazila_id'), data, 'Select Upazila', selectedUpazilaId);
            }).fail(function(xhr, status, error) {
                console.error('Error fetching upazilas:', error);
            });
        }

        // Fills the chain from saved values: a selected customer's last address or the order being edited.
        function FillAddress(address) {
            $('#country_id').val(address.country_id ? String(address.country_id) : '');
            ToggleDivision();
            if (!$('#division_id').prop('disabled')) {
                $('#division_id').val(address.division_id ? String(address.division_id) : '');
            }
            GetDistricts(address.city_id).then(function() {
                return GetUpazilas(address.upazila_id);
            });
        }

        $('#country_id').on('change', function() {
            $('#division_id').val('');
            ToggleDivision();
            GetCities();
        });

        $('#division_id').on('change', function() {
            GetDistricts();
        });

        $('#city_id').on('change', function() {
            GetUpazilas();
        });

        $('.refresh').on('click', function(e) {
            var cityId = $('#city_id').val();
            var upazilaId = $('#upazila_id').val();
            GetDistricts(cityId).then(function() {
                return GetUpazilas(upazilaId);
            });
        });
