// =======================================================================
// Address Autocomplete Feature
// Using OpenStreetMap Nominatim API (https://nominatim.openstreetmap.org)
// =======================================================================

let autocompleteTimeout; // Debounce timer
const addressInput = document.getElementById('address');
const cityInput = document.getElementById('city');
const stateSelect = document.getElementById('state');
const postcodeInput = document.getElementById('postcode');
const addressVerified = null; // Removed
const addressHint = null; // Removed
const addressForm = document.getElementById('addressForm');
// Check if elements exist to avoid errors
if (addressForm) {
    const isEditMode = document.getElementById('edit_mode').value === '1'; // Is edit mode

    // Create autocomplete results container
    const resultsDiv = document.createElement('div');
    resultsDiv.className = 'address-autocomplete-results';
    addressInput.parentElement.appendChild(resultsDiv);
    addressInput.parentElement.style.position = 'relative';



    // ================================================
    // Form submission validation
    // Only enforce validation in add new address mode
    // ================================================


    // ===================================================
    // Listen for input
    // Reset verification status on user input in add mode
    // ===================================================
    addressInput.addEventListener('input', function () {
        clearTimeout(autocompleteTimeout);
        const query = this.value.trim();

        // Only reset verification flag in add mode
        /* Removed verification logic */

        // Do not search if less than 3 characters
        if (query.length < 3) {
            resultsDiv.style.display = 'none';
            resultsDiv.innerHTML = '';
            return;
        }

        // Debounce: Call API after 500ms delay
        autocompleteTimeout = setTimeout(() => {
            searchAddress(query);
        }, 500);
    });

    // Click outside to close
    document.addEventListener('click', function (e) {
        if (!addressInput.parentElement.contains(e.target)) {
            resultsDiv.style.display = 'none';
        }
    });

    // =================================
    // Search Address Function
    // Using OpenStreetMap Nominatim API 
    // =================================
    function searchAddress(query) {
        // Nominatim API URL Configuration:
        const url = `https://nominatim.openstreetmap.org/search?` +
            `format=json&q=${encodeURIComponent(query)}&` +
            `countrycodes=my&addressdetails=1&limit=5&accept-language=en`;

        fetch(url, {
            headers: {
                'User-Agent': 'HomeZ Shopping App' // Nominatim API requirement
            }
        })
            .then(response => response.json())
            .then(data => {
                if (data && data.length > 0) {
                    displayResults(data);
                } else {
                    // Show "No results" message
                    resultsDiv.innerHTML = '<div class="autocomplete-item" style="color: #999; cursor: default;">No matching addresses found. Try different keywords or use "Get Current Location"</div>';
                    resultsDiv.style.display = 'block';
                    // if (!isEditMode) addressVerified.value = '0'; // Removed
                }
            })
            .catch(error => {
                console.error('Address search error:', error);
                resultsDiv.style.display = 'none';
            });
    }

    // ================================
    // Display result dropdown list
    // Create clickable dropdown items
    // ================================
    function displayResults(results) {
        resultsDiv.innerHTML = '';

        results.forEach(result => {
            const item = document.createElement('div');
            item.className = 'autocomplete-item';
            item.textContent = result.display_name;

            item.addEventListener('click', function () {
                selectAddress(result);
            });

            resultsDiv.appendChild(item);
        });

        resultsDiv.style.display = 'block';
    }

    // =======================
    // Select Address Function
    // =======================
    function selectAddress(place) {
        const addr = place.address;

        // Assemble address fields (Street Number + Road Name + Area)
        let addressParts = [];
        if (addr.house_number) addressParts.push(addr.house_number);
        if (addr.road) addressParts.push(addr.road);
        if (addr.neighbourhood) addressParts.push(addr.neighbourhood);
        if (addr.suburb) addressParts.push(addr.suburb);


        // If structured address parts exist, use them; otherwise show fuller display_name
        if (addressParts.length > 0) {
            addressInput.value = addressParts.join(', ');
        } else {
            // Take first 3 parts as address (usually street, area, city)
            const parts = place.display_name.split(',').slice(0, 3);
            addressInput.value = parts.join(',').trim();
        }

        // Fill city
        cityInput.value = addr.city || addr.town || addr.village || addr.municipality || addr.county || '';
        cityInput.removeAttribute('readonly'); // Remove readonly to allow submission

        // Fill postcode
        postcodeInput.value = addr.postcode || '';
        postcodeInput.removeAttribute('readonly'); // Remove readonly to allow submission

        // ===============================================
        // Smart State Mapping
        // Map English/Malay state names to standard format
        // ===============================================
        let detectedState = addr.state || '';
        const stateMapping = {
            "Penang": "Pulau Pinang",
            "Pulau Pinang": "Pulau Pinang",
            "Malacca": "Melaka",
            "Melaka": "Melaka",
            "Johor": "Johor",
            "Kedah": "Kedah",
            "Kelantan": "Kelantan",
            "Negeri Sembilan": "Negeri Sembilan",
            "Pahang": "Pahang",
            "Perak": "Perak",
            "Perlis": "Perlis",
            "Sabah": "Sabah",
            "Sarawak": "Sarawak",
            "Selangor": "Selangor",
            "Terengganu": "Terengganu",
            "Federal Territory of Kuala Lumpur": "W.P. Kuala Lumpur",
            "Wilayah Persekutuan Kuala Lumpur": "W.P. Kuala Lumpur",
            "Kuala Lumpur": "W.P. Kuala Lumpur",
            "Federal Territory of Putrajaya": "W.P. Putrajaya",
            "Wilayah Persekutuan Putrajaya": "W.P. Putrajaya",
            "Putrajaya": "W.P. Putrajaya",
            "Federal Territory of Labuan": "W.P. Labuan",
            "Wilayah Persekutuan Labuan": "W.P. Labuan",
            "Labuan": "W.P. Labuan"
        };

        const mappedState = stateMapping[detectedState] || detectedState;

        // Select matching state in dropdown list
        for (let i = 0; i < stateSelect.options.length; i++) {
            if (stateSelect.options[i].value === mappedState ||
                (mappedState && stateSelect.options[i].value.includes(mappedState))) {
                stateSelect.selectedIndex = i;
                break;
            }
        }

        // ✅ Mark as verified (Allow form submission)
        // addressVerified.value = '1';
        // addressHint.style.display = 'none';

        // Hide results list
        resultsDiv.style.display = 'none';
    }
}

// ========================================

function getCurrentLocation() {
    const btn = event.target.closest('.btn-get-location');
    const addressInput = document.getElementById('address');
    const cityInput = document.getElementById('city');
    const stateSelect = document.getElementById('state');
    const postcodeInput = document.getElementById('postcode');
    // const addressVerified = document.getElementById('address_verified');
    // const addressHint = document.getElementById('address-hint');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting location...';

    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(function (position) {
            const lat = position.coords.latitude;
            const lon = position.coords.longitude;
            const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}&accept-language=en&addressdetails=1`;

            fetch(url)
                .then(response => response.json())
                .then(data => {
                    if (data && data.address) {
                        const addr = data.address;

                        // 1. Fill Address
                        let addressParts = [];
                        if (addr.house_number) addressParts.push(addr.house_number);
                        if (addr.road) addressParts.push(addr.road);
                        if (addr.residential) addressParts.push(addr.residential);
                        if (addr.suburb) addressParts.push(addr.suburb);
                        if (addr.neighbourhood) addressParts.push(addr.neighbourhood);

                        addressInput.value = addressParts.length > 0 ? addressParts.join(', ') : data.display_name.split(', ').slice(0, -2).join(', ');

                        // 2. Fill City
                        cityInput.value = addr.city || addr.town || addr.village || addr.municipality || addr.district || '';
                        cityInput.removeAttribute('readonly'); // Remove readonly for submission

                        // 3. Fill Postcode
                        postcodeInput.value = addr.postcode || '';
                        postcodeInput.removeAttribute('readonly'); // Remove readonly for submission

                        // 4. Smart State Matching (Handles Malay & English)
                        let detectedState = addr.state || addr.region || '';
                        const stateMapping = {
                            "Penang": "Pulau Pinang", "Pulau Pinang": "Pulau Pinang",
                            "Malacca": "Melaka", "Melaka": "Melaka",
                            "Johor": "Johor", "Kedah": "Kedah", "Kelantan": "Kelantan",
                            "Negeri Sembilan": "Negeri Sembilan", "Pahang": "Pahang",
                            "Perak": "Perak", "Perlis": "Perlis", "Sabah": "Sabah",
                            "Sarawak": "Sarawak", "Selangor": "Selangor", "Terengganu": "Terengganu",
                            // Handle Federal Territories
                            "Federal Territory of Kuala Lumpur": "W.P. Kuala Lumpur",
                            "Wilayah Persekutuan Kuala Lumpur": "W.P. Kuala Lumpur",
                            "Kuala Lumpur": "W.P. Kuala Lumpur",
                            "Federal Territory of Putrajaya": "W.P. Putrajaya",
                            "Wilayah Persekutuan Putrajaya": "W.P. Putrajaya",
                            "Putrajaya": "W.P. Putrajaya",
                            "Federal Territory of Labuan": "W.P. Labuan",
                            "Wilayah Persekutuan Labuan": "W.P. Labuan",
                            "Labuan": "W.P. Labuan"
                        };

                        // Try exact map
                        if (stateMapping[detectedState]) {
                            detectedState = stateMapping[detectedState];
                        }

                        // Select in dropdown
                        let optionFound = false;
                        for (let i = 0; i < stateSelect.options.length; i++) {
                            if (stateSelect.options[i].value === detectedState) {
                                stateSelect.selectedIndex = i;
                                optionFound = true;
                                break;
                            }
                        }

                        // Fallback fuzzy search (e.g. "Selangor Darul Ehsan" -> "Selangor")
                        if (!optionFound && detectedState) {
                            for (let i = 0; i < stateSelect.options.length; i++) {
                                if (stateSelect.options[i].value && detectedState.includes(stateSelect.options[i].value)) {
                                    stateSelect.selectedIndex = i;
                                    break;
                                }
                            }
                        }

                        // Mark as verified since GPS location is trusted
                        // addressVerified.value = '1';
                        // addressHint.style.display = 'none';

                        alert('Location retrieved successfully!');
                    } else {
                        alert('Unable to get address details.');
                    }
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fas fa-crosshairs"></i> Get Current Location';
                });
        });
    } else {
        alert('Geolocation not supported');
    }
}
