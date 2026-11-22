// ===============================
// USER PROFILE & SETUP JAVASCRIPT
// ===============================

// =============================
// PROFILE PAGE - PASSWORD MODAL
// =============================
function openPasswordModal() {
    const modal = document.getElementById('passwordModal');
    if (modal) {
        modal.style.cssText = 'display: flex !important; position: fixed; z-index: 999999; left: 0; top: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.4); align-items: center; justify-content: center;';
        document.body.style.overflow = 'hidden';

        // Ensure modal content has explicit white background and rounded corners
        try {
            const content = modal.querySelector('.password-modal-content');
            if (content) {
                content.style.cssText = 'background-color: #ffffff; border-radius: 12px; width: 90%; max-width: 400px; box-shadow: 0 6px 24px rgba(0,0,0,0.12); position: relative; overflow: hidden;';
            }
        } catch (err) {
            console.warn('Could not apply inline styles to password modal content', err);
        }
    }
}

function closePasswordModal() {
    const modal = document.getElementById('passwordModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        // Remove inline styles from content to allow CSS to control it later
        try {
            const content = modal.querySelector('.password-modal-content');
            if (content) content.style.cssText = '';
        } catch (err) {
            console.warn('Could not clear inline styles from password modal content', err);
        }
        // Clear form if it exists
        const form = document.getElementById('passwordForm');
        if (form) form.reset();
    }
}

// ===================================
// PROFILE PAGE - EMAIL MODAL
// ===================================

function openEmailModal() {
    const modal = document.getElementById('emailModal');
    if (modal) {
        modal.style.cssText = 'display: flex !important; position: fixed; z-index: 999999; left: 0; top: 0; width: 100vw; height: 100vh; background-color: rgba(0,0,0,0.4); align-items: center; justify-content: center;';
        document.body.style.overflow = 'hidden';
    }
}

function closeEmailModal() {
    const modal = document.getElementById('emailModal');
    if (modal) {
        modal.style.display = 'none';
        document.body.style.overflow = 'auto';
        // Clear form if it exists
        const form = document.getElementById('emailForm');
        if (form) form.reset();
    }
}

// ===================================
// PROFILE PAGE - PASSWORD VISIBILITY
// ===================================

function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// ===================================
// PROFILE PAGE - WEBCAM MODAL
// ===================================

function openWebcamModal() {
    // This function is referenced in profile.php but modal doesn't exist
    // You'll need to implement webcam functionality or remove this button
    alert('Webcam functionality not yet implemented');
}

// ===================================
// PROFILE PAGE - GEOLOCATION
// ===================================

function initGeolocation() {
    const getLocationBtn = document.getElementById('getLocationBtn');
    
    if (!getLocationBtn) return; // Button doesn't exist on this page
    
    getLocationBtn.addEventListener('click', function() {
        const btn = this;
        const addressInput = document.getElementById('address');
        
        if (!navigator.geolocation) {
            alert('Geolocation is not supported by your browser');
            return;
        }
        
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Locating...';
        btn.disabled = true;
        
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lon = position.coords.longitude;
                
                // Fill hidden fields (even if not saved to DB, useful for client-side logic)
                const latInput = document.getElementById('latitude');
                const lonInput = document.getElementById('longitude');
                if (latInput) latInput.value = lat;
                if (lonInput) lonInput.value = lon;
                
                // Reverse Geocoding with English language
                fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}&accept-language=en`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.display_name) {
                            addressInput.value = data.display_name;
                        } else {
                            addressInput.value = `Lat: ${lat}, Long: ${lon}`;
                        }
                        btn.innerHTML = '<i class="fas fa-check"></i> Found';
                        setTimeout(() => { 
                            btn.innerHTML = '<i class="fas fa-map-marker-alt"></i> Get Current Location'; 
                            btn.disabled = false; 
                        }, 2000);
                    })
                    .catch(err => {
                        console.error(err);
                        addressInput.value = `Lat: ${lat}, Long: ${lon}`;
                        btn.innerHTML = '<i class="fas fa-map-marker-alt"></i> Get Current Location';
                        btn.disabled = false;
                    });
            },
            function(error) {
                alert('Unable to retrieve location. Please type manually.');
                btn.innerHTML = '<i class="fas fa-map-marker-alt"></i> Get Current Location';
                btn.disabled = false;
            }
        );
    });
}

// ===================================
// PROFILE PAGE - MODAL EVENT LISTENERS
// ===================================

function initModalEventListeners() {
    // Close password modal when clicking outside
    document.addEventListener('click', function(e) {
        const passwordModal = document.getElementById('passwordModal');
        if (e.target === passwordModal) {
            closePasswordModal();
        }
        
        const emailModal = document.getElementById('emailModal');
        if (e.target === emailModal) {
            closeEmailModal();
        }
    });
}

// ===================================
// PROFILE PAGE - AUTO-OPEN MODALS
// ===================================

function checkAndOpenModals() {
    // Check if password modal should be opened (based on data attributes)
    const passwordModal = document.getElementById('passwordModal');
    if (passwordModal && passwordModal.dataset.autoOpen === 'true') {
        openPasswordModal();
        
        // Auto-close after 3 seconds if success
        if (passwordModal.dataset.autoClose === 'true') {
            setTimeout(closePasswordModal, 3000);
        }
    }
    
    // Check if email modal should be opened (based on data attributes)
    const emailModal = document.getElementById('emailModal');
    if (emailModal && emailModal.dataset.autoOpen === 'true') {
        openEmailModal();
        
        // Auto-close after 3 seconds if success
        if (emailModal.dataset.autoClose === 'true') {
            setTimeout(closeEmailModal, 3000);
        }
    }
}

// ==========================================
// PROFILE SETUP PAGE - ADDRESS AUTOCOMPLETE
// ==========================================

// Global variables for setup page
let autocompleteTimeout;
let addressInput;
let cityInput;
let stateSelect;
let postcodeInput;
let addressVerified;
let addressHint;
let profileForm;
let resultsDiv;

// ===================================
// SETUP PAGE - FORM VALIDATION
// ===================================

function initFormValidation() {
    profileForm = document.getElementById('profileSetupForm');
    if (!profileForm) return;
    
    profileForm.addEventListener('submit', function(e) {
        const addressValue = addressInput.value.trim();
        
        // If address is filled but not verified, block submission
        if (addressValue && addressVerified.value !== '1') {
            e.preventDefault();
            addressHint.style.display = 'block';
            addressInput.focus();
            alert('⚠️ Please select an address from the dropdown list or use "Get Current Location" button.');
            return false;
        }
        // If address is empty, allow submission (it's optional)
    });
}

// ===================================
// SETUP PAGE - ADDRESS AUTOCOMPLETE
// ===================================

function initAddressAutocomplete() {
    if (!addressInput) return;
    
    // Listen for input - reset verification when user types
    addressInput.addEventListener('input', function() {
        clearTimeout(autocompleteTimeout);
        const query = this.value.trim();
        
        // Reset verification when user modifies address
        addressVerified.value = '0';
        addressHint.style.display = 'none';
        
        if (query.length < 3) {
            resultsDiv.style.display = 'none';
            resultsDiv.innerHTML = '';
            return;
        }
        
        // Debounce API calls
        autocompleteTimeout = setTimeout(() => {
            searchAddress(query);
        }, 500);
    });
}

function searchAddress(query) {
    const url = `https://nominatim.openstreetmap.org/search?` + 
                `format=json&q=${encodeURIComponent(query)}&` +
                `countrycodes=my&addressdetails=1&limit=5&accept-language=en`;
    
    fetch(url, {
        headers: {
            'User-Agent': 'HomeZ Shopping App'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data && data.length > 0) {
            displayResults(data);
        } else {
            resultsDiv.innerHTML = '<div class="autocomplete-item" style="color: #999; cursor: default;">No matching addresses found</div>';
            resultsDiv.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Address search error:', error);
        resultsDiv.style.display = 'none';
    });
}

function displayResults(results) {
    resultsDiv.innerHTML = '';
    
    results.forEach(result => {
        const item = document.createElement('div');
        item.className = 'autocomplete-item';
        item.textContent = result.display_name;
        
        item.addEventListener('click', function() {
            selectAddress(result);
        });
        
        resultsDiv.appendChild(item);
    });
    
    resultsDiv.style.display = 'block';
}

function selectAddress(place) {
    const addr = place.address;
    
    // Fill address field
    let addressParts = [];
    if (addr.house_number) addressParts.push(addr.house_number);
    if (addr.road) addressParts.push(addr.road);
    if (addr.neighbourhood) addressParts.push(addr.neighbourhood);
    if (addr.suburb) addressParts.push(addr.suburb);
    
    // If structured address parts exist, use them; otherwise show more complete display_name
    if (addressParts.length > 0) {
        addressInput.value = addressParts.join(', ');
    } else {
        // Take first 3 parts as address (usually street, area, city)
        const parts = place.display_name.split(',').slice(0, 3);
        addressInput.value = parts.join(',').trim();
    }
    
    // Fill city
    cityInput.value = addr.city || addr.town || addr.village || addr.municipality || addr.county || '';
    
    // Fill postcode
    postcodeInput.value = addr.postcode || '';
    
    // Map and select state
    let detectedState = addr.state || '';
    const stateMapping = {
        "Penang": "Pulau Pinang", "Pulau Pinang": "Pulau Pinang",
        "Malacca": "Melaka", "Melaka": "Melaka",
        "Johor": "Johor", "Kedah": "Kedah", "Kelantan": "Kelantan",
        "Negeri Sembilan": "Negeri Sembilan", "Pahang": "Pahang",
        "Perak": "Perak", "Perlis": "Perlis", "Sabah": "Sabah",
        "Sarawak": "Sarawak", "Selangor": "Selangor", "Terengganu": "Terengganu",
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
    
    // Select in dropdown and update hidden field
    for (let i = 0; i < stateSelect.options.length; i++) {
        if (stateSelect.options[i].value === mappedState || 
            (mappedState && stateSelect.options[i].value.includes(mappedState))) {
            stateSelect.selectedIndex = i;
            // Update hidden input for form submission
            const stateHidden = document.getElementById('state_hidden');
            if (stateHidden) {
                stateHidden.value = stateSelect.options[i].value;
            }
            break;
        }
    }
    
    // Mark as verified (allow form submission)
    addressVerified.value = '1';
    addressHint.style.display = 'none';
    
    // Hide results
    resultsDiv.style.display = 'none';
}

// ===================================
// SETUP PAGE - CLICK OUTSIDE
// ===================================

function initClickOutside() {
    document.addEventListener('click', function(e) {
        if (addressInput && !addressInput.parentElement.contains(e.target)) {
            if (resultsDiv) {
                resultsDiv.style.display = 'none';
            }
        }
    });
}

// ===================================
// SETUP PAGE - BIRTHDATE DEFAULT
// ===================================

function initBirthdateDefault() {
    const birthdateInput = document.getElementById('birthdate');
    if (birthdateInput) {
        birthdateInput.addEventListener('focus', function() {
            if (!this.value) {
                const today = new Date();
                const defaultYear = today.getFullYear() - 18;
                this.value = `${defaultYear}-01-01`;
            }
        });
    }
}

// ===================================
// SETUP PAGE - GET CURRENT LOCATION
// ===================================

function getCurrentLocation() {
    const btn = event.target.closest('.btn-get-location');
    const addressInput = document.getElementById('address');
    const cityInput = document.getElementById('city');
    const stateSelect = document.getElementById('state');
    const postcodeInput = document.getElementById('postcode');
    const addressVerified = document.getElementById('address_verified');
    const addressHint = document.getElementById('address-hint');
    
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Getting location...';
    
    if (navigator.geolocation) {
        navigator.geolocation.getCurrentPosition(
            function(position) {
                const lat = position.coords.latitude;
                const lon = position.coords.longitude;
                
                // Use Nominatim API
                const url = `https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}&accept-language=en&addressdetails=1`;
                
                fetch(url)
                    .then(response => response.json())
                    .then(data => {
                        if (data && data.address) {
                            const addr = data.address;
                            
                            // 1. Fill Address Parts
                            let addressParts = [];
                            if (addr.house_number) addressParts.push(addr.house_number);
                            if (addr.road) addressParts.push(addr.road);
                            if (addr.suburb) addressParts.push(addr.suburb);
                            if (addr.neighbourhood) addressParts.push(addr.neighbourhood);
                            
                            if (addressParts.length > 0) {
                                addressInput.value = addressParts.join(', ');
                            } else {
                                const parts = data.display_name.split(', ');
                                addressInput.value = parts.slice(0, -1).join(', ');
                            }
                            
                            // 2. Fill City
                            cityInput.value = addr.city || addr.town || addr.village || addr.municipality || addr.county || '';
                            
                            // 3. Fill Postcode
                            postcodeInput.value = addr.postcode || '';
                            
                            // 4. Smart State Matching
                            let detectedState = addr.state || addr.region || '';
                            
                            // Map common variations to our standard list
                            const stateMapping = {
                                "Penang": "Pulau Pinang",
                                "Malacca": "Melaka",
                                "Federal Territory of Kuala Lumpur": "W.P. Kuala Lumpur",
                                "Kuala Lumpur": "W.P. Kuala Lumpur",
                                "Federal Territory of Putrajaya": "W.P. Putrajaya",
                                "Putrajaya": "W.P. Putrajaya",
                                "Federal Territory of Labuan": "W.P. Labuan",
                                "Labuan": "W.P. Labuan"
                            };

                            if (stateMapping[detectedState]) {
                                detectedState = stateMapping[detectedState];
                            }
                            
                            // Loop through dropdown options to find a match
                            let optionFound = false;
                            for (let i = 0; i < stateSelect.options.length; i++) {
                                if (stateSelect.options[i].value === detectedState) {
                                    stateSelect.selectedIndex = i;
                                    const stateHidden = document.getElementById('state_hidden');
                                    if (stateHidden) {
                                        stateHidden.value = stateSelect.options[i].value;
                                    }
                                    optionFound = true;
                                    break;
                                }
                            }
                            
                            // Fuzzy search if exact match fails
                            if (!optionFound && detectedState) {
                                for (let i = 0; i < stateSelect.options.length; i++) {
                                    if (stateSelect.options[i].value.includes(detectedState) || detectedState.includes(stateSelect.options[i].value)) {
                                        stateSelect.selectedIndex = i;
                                        const stateHidden = document.getElementById('state_hidden');
                                        if (stateHidden) {
                                            stateHidden.value = stateSelect.options[i].value;
                                        }
                                        break;
                                    }
                                }
                            }
                            
                            // Mark as verified since GPS location is trusted
                            addressVerified.value = '1';
                            addressHint.style.display = 'none';
                            
                            alert('Location retrieved successfully!');
                        } else {
                            alert('Unable to get address details. Please enter manually.');
                        }
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-crosshairs"></i> Get Current Location';
                    })
                    .catch(error => {
                        console.error('Fetch error:', error);
                        alert('Error getting address details.');
                        btn.disabled = false;
                        btn.innerHTML = '<i class="fas fa-crosshairs"></i> Get Current Location';
                    });
            },
            function(error) {
                alert('Unable to get location. Please enter manually.');
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-crosshairs"></i> Get Current Location';
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    } else {
        alert('Geolocation is not supported by this browser.');
        btn.disabled = false;
        btn.innerHTML = '<i class="fas fa-crosshairs"></i> Get Current Location';
    }
}

// ===================================
// SETUP PAGE - INITIALIZE
// ===================================

function initSetupPage() {
    // Get DOM elements for setup page
    addressInput = document.getElementById('address');
    cityInput = document.getElementById('city');
    stateSelect = document.getElementById('state');
    postcodeInput = document.getElementById('postcode');
    addressVerified = document.getElementById('address_verified');
    addressHint = document.getElementById('address-hint');
    profileForm = document.getElementById('profileSetupForm');

    // Create autocomplete results container
    if (addressInput) {
        resultsDiv = document.createElement('div');
        resultsDiv.className = 'address-autocomplete-results';
        addressInput.parentElement.appendChild(resultsDiv);
        
        // Setup event listeners
        initAddressAutocomplete();
        initFormValidation();
        initClickOutside();
    }
    
    // Setup birthdate default value
    initBirthdateDefault();
}

// ==========================================
// MEMBER REGISTRATION PAGE
// ==========================================

// ===================================
// DRAG AND DROP PHOTO UPLOAD
// ===================================

function initDragAndDrop() {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const imagePreview = document.getElementById('imagePreview');
    
    if (!dropZone || !fileInput || !imagePreview) return;
    
    // Prevent default drag behaviors
    ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, preventDefaults, false);
        document.body.addEventListener(eventName, preventDefaults, false);
    });

    function preventDefaults(e) {
        e.preventDefault();
        e.stopPropagation();
    }

    // Highlight drop zone
    ['dragenter', 'dragover'].forEach(eventName => {
        dropZone.addEventListener(eventName, highlight, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropZone.addEventListener(eventName, unhighlight, false);
    });

    function highlight(e) {
        dropZone.classList.add('dragover');
    }

    function unhighlight(e) {
        dropZone.classList.remove('dragover');
    }

    // Handle dropped files
    dropZone.addEventListener('drop', handleDrop, false);

    function handleDrop(e) {
        const dt = e.dataTransfer;
        const files = dt.files;
        if (files.length > 0) {
            fileInput.files = files;
        }
        handleFiles(files);
    }

    // Handle selected files
    fileInput.addEventListener('change', function() {
        handleFiles(this.files);
    });

    function handleFiles(files) {
        if (files.length > 0) {
            const file = files[0];
            
            // Validate file type
            if (!file.type.match('image.*')) {
                alert('Please select an image file!');
                return;
            }
            
            // Validate file size (2MB)
            if (file.size > 2 * 1024 * 1024) {
                alert('File size must be less than 2MB!');
                return;
            }
            
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                imagePreview.style.display = 'block';
                
                const dropText = dropZone.querySelector('.drop-text');
                const dropIcon = dropZone.querySelector('i');
                
                if (dropText) dropText.style.display = 'none';
                if (dropIcon) dropIcon.style.display = 'none';
                
                dropZone.classList.add('has-image');
            }
        }
    }
}

function removeImage() {
    const dropZone = document.getElementById('dropZone');
    const fileInput = document.getElementById('fileInput');
    const imagePreview = document.getElementById('imagePreview');
    
    if (!imagePreview) return;
    
    imagePreview.src = '';
    imagePreview.style.display = 'none';
    
    const dropText = dropZone.querySelector('.drop-text');
    const dropIcon = dropZone.querySelector('i');
    
    if (dropText) dropText.style.display = 'block';
    if (dropIcon) dropIcon.style.display = 'block';
    
    dropZone.classList.remove('has-image');
    fileInput.value = '';
}

// ===================================
// REGISTRATION - ADDRESS AUTOCOMPLETE
// ===================================

function initRegistrationAddressAutocomplete() {
    const addressInput = document.getElementById('address');
    const suggestionsDiv = document.getElementById('address-suggestions');
    
    if (!addressInput || !suggestionsDiv) return;
    
    let autocompleteTimeout;
    
    // Listen for address input
    addressInput.addEventListener('input', function() {
        clearTimeout(autocompleteTimeout);
        const query = this.value.trim();
        
        if (query.length < 3) {
            suggestionsDiv.style.display = 'none';
            suggestionsDiv.innerHTML = '';
            return;
        }
        
        // Debounce: wait 500ms after user stops typing
        autocompleteTimeout = setTimeout(() => {
            searchAddressForRegistration(query, suggestionsDiv);
        }, 500);
    });
    
    // Click outside to close
    document.addEventListener('click', function(e) {
        if (!addressInput.parentElement.contains(e.target)) {
            suggestionsDiv.style.display = 'none';
        }
    });
}

function searchAddressForRegistration(query, suggestionsDiv) {
    const url = `https://nominatim.openstreetmap.org/search?` + 
                `format=json&q=${encodeURIComponent(query)}&` +
                `countrycodes=my&addressdetails=1&limit=5&accept-language=en`;
    
    fetch(url, {
        headers: {
            'User-Agent': 'HomeZ Member Registration'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data && data.length > 0) {
            displayRegistrationAddressSuggestions(data, suggestionsDiv);
        } else {
            suggestionsDiv.innerHTML = '<div class="address-suggestion-item" style="color: #999; cursor: default;">No matching addresses found</div>';
            suggestionsDiv.style.display = 'block';
        }
    })
    .catch(error => {
        console.error('Address search error:', error);
        suggestionsDiv.style.display = 'none';
    });
}

function displayRegistrationAddressSuggestions(results, suggestionsDiv) {
    suggestionsDiv.innerHTML = '';
    
    results.forEach(result => {
        const item = document.createElement('div');
        item.className = 'address-suggestion-item';
        
        const parts = result.display_name.split(',');
        const mainText = parts.slice(0, 2).join(',').trim();
        const secondaryText = parts.slice(2).join(',').trim();
        
        item.innerHTML = `
            <div class="main-text">${mainText}</div>
            ${secondaryText ? `<div class="secondary-text">${secondaryText}</div>` : ''}
        `;
        
        item.addEventListener('click', function() {
            selectAddressFromAutocomplete(result);
        });
        
        suggestionsDiv.appendChild(item);
    });
    
    suggestionsDiv.style.display = 'block';
}

function selectAddressFromAutocomplete(place) {
    const addressInput = document.getElementById('address');
    const cityInput = document.getElementById('city');
    const stateSelect = document.getElementById('state');
    const postcodeInput = document.getElementById('postcode');
    const postcodeHint = document.getElementById('postcode-hint');
    const suggestionsDiv = document.getElementById('address-suggestions');
    
    const addr = place.address;
    
    // Fill address
    let addressParts = [];
    if (addr.house_number) addressParts.push(addr.house_number);
    if (addr.road) addressParts.push(addr.road);
    if (addr.neighbourhood) addressParts.push(addr.neighbourhood);
    if (addr.suburb) addressParts.push(addr.suburb);
    
    if (addressParts.length > 0) {
        addressInput.value = addressParts.join(', ');
    } else {
        const parts = place.display_name.split(',').slice(0, 3);
        addressInput.value = parts.join(',').trim();
    }
    
    // Fill city
    cityInput.value = addr.city || addr.town || addr.village || addr.municipality || addr.county || '';
    
    // Fill postcode with hint if not available
    if (addr.postcode) {
        postcodeInput.value = addr.postcode;
        if (postcodeHint) postcodeHint.style.display = 'none';
        postcodeInput.style.borderColor = '';
    } else {
        postcodeInput.value = '';
        if (postcodeHint) postcodeHint.style.display = 'block';
        postcodeInput.style.borderColor = '#ffc107'; // Highlight in yellow
        postcodeInput.focus(); // Focus on postcode field for user to fill
    }
    
    // Fill state with mapping
    let detectedState = addr.state || addr.region || '';
    const stateMapping = {
        "Penang": "Pulau Pinang",
        "Malacca": "Melaka",
        "Federal Territory of Kuala Lumpur": "W.P. Kuala Lumpur",
        "Kuala Lumpur": "W.P. Kuala Lumpur",
        "Federal Territory of Putrajaya": "W.P. Putrajaya",
        "Putrajaya": "W.P. Putrajaya",
        "Federal Territory of Labuan": "W.P. Labuan",
        "Labuan": "W.P. Labuan"
    };

    if (stateMapping[detectedState]) {
        detectedState = stateMapping[detectedState];
    }
    
    let optionFound = false;
    for (let i = 0; i < stateSelect.options.length; i++) {
        if (stateSelect.options[i].value === detectedState) {
            stateSelect.selectedIndex = i;
            optionFound = true;
            break;
        }
    }
    
    if (!optionFound && detectedState) {
        for (let i = 0; i < stateSelect.options.length; i++) {
            if (stateSelect.options[i].value.includes(detectedState) || detectedState.includes(stateSelect.options[i].value)) {
                stateSelect.selectedIndex = i;
                break;
            }
        }
    }
    
    // Hide suggestions
    if (suggestionsDiv) {
        suggestionsDiv.style.display = 'none';
    }
}

// ===================================
// REGISTRATION - GET CURRENT LOCATION
// ===================================
// Note: This uses the global getCurrentLocation function name
// The registration page calls it directly via onclick="getCurrentLocation()"

// ==========================================
// ADDRESS FORM PAGE (Add/Edit Address)
// ==========================================

function initAddressForm() {
    const addressForm = document.getElementById('addressForm');
    const addressInput = document.getElementById('address');
    const addressVerified = document.getElementById('address_verified');
    const addressHint = document.getElementById('address-hint');
    const isEditMode = document.getElementById('edit_mode');
    
    if (!addressForm || !addressInput) return;
    
    const editMode = isEditMode && isEditMode.value === '1';
    
    // Create autocomplete results container
    const resultsDiv = document.createElement('div');
    resultsDiv.className = 'address-autocomplete-results';
    addressInput.parentElement.appendChild(resultsDiv);
    addressInput.parentElement.style.position = 'relative';
    
    // Sync state select and hidden input in edit mode
    const stateSelect = document.getElementById('state');
    const stateHidden = document.getElementById('state_hidden');
    
    if (editMode && stateSelect && stateHidden) {
        stateSelect.addEventListener('change', function() {
            stateHidden.value = this.value;
        });
    }
    
    // Form submission validation
    addressForm.addEventListener('submit', function(e) {
        // Edit mode: Allow save
        // Add mode: Must verify
        if (!editMode && addressVerified.value !== '1') {
            e.preventDefault();
            if (addressHint) addressHint.style.display = 'block';
            addressInput.focus();
            alert('⚠️ Please select an address from the dropdown list or use "Get Current Location" button.');
            return false;
        }
    });
    
    // Address autocomplete
    let autocompleteTimeout;
    
    addressInput.addEventListener('input', function() {
        clearTimeout(autocompleteTimeout);
        const query = this.value.trim();
        
        // Only reset verification flag in add mode
        if (!editMode) {
            addressVerified.value = '0';
            if (addressHint) addressHint.style.display = 'none';
        }
        
        if (query.length < 3) {
            resultsDiv.style.display = 'none';
            resultsDiv.innerHTML = '';
            return;
        }
        
        // Debounce: Call API after 500ms delay
        autocompleteTimeout = setTimeout(() => {
            searchAddressForForm(query, resultsDiv, addressVerified);
        }, 500);
    });
    
    // Click outside to close
    document.addEventListener('click', function(e) {
        if (!addressInput.parentElement.contains(e.target)) {
            resultsDiv.style.display = 'none';
        }
    });
}

function searchAddressForForm(query, resultsDiv, addressVerified) {
    const url = `https://nominatim.openstreetmap.org/search?` + 
                `format=json&q=${encodeURIComponent(query)}&` +
                `countrycodes=my&addressdetails=1&limit=5&accept-language=en`;
    
    fetch(url, {
        headers: {
            'User-Agent': 'HomeZ Shopping App'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data && data.length > 0) {
            displayAddressFormResults(data, resultsDiv);
        } else {
            resultsDiv.innerHTML = '<div class="autocomplete-item" style="color: #999; cursor: default;">No matching addresses found. Try different keywords or use "Get Current Location"</div>';
            resultsDiv.style.display = 'block';
            addressVerified.value = '0';
        }
    })
    .catch(error => {
        console.error('Address search error:', error);
        resultsDiv.style.display = 'none';
    });
}

function displayAddressFormResults(results, resultsDiv) {
    resultsDiv.innerHTML = '';
    
    results.forEach(result => {
        const item = document.createElement('div');
        item.className = 'autocomplete-item';
        item.textContent = result.display_name;
        
        item.addEventListener('click', function() {
            selectAddressForForm(result, resultsDiv);
        });
        
        resultsDiv.appendChild(item);
    });
    
    resultsDiv.style.display = 'block';
}

function selectAddressForForm(place, resultsDiv) {
    const addressInput = document.getElementById('address');
    const cityInput = document.getElementById('city');
    const stateSelect = document.getElementById('state');
    const postcodeInput = document.getElementById('postcode');
    const addressVerified = document.getElementById('address_verified');
    const addressHint = document.getElementById('address-hint');
    
    const addr = place.address;
    
    // Fill address
    let addressParts = [];
    if (addr.house_number) addressParts.push(addr.house_number);
    if (addr.road) addressParts.push(addr.road);
    if (addr.neighbourhood) addressParts.push(addr.neighbourhood);
    if (addr.suburb) addressParts.push(addr.suburb);
    
    if (addressParts.length > 0) {
        addressInput.value = addressParts.join(', ');
    } else {
        const parts = place.display_name.split(',').slice(0, 3);
        addressInput.value = parts.join(',').trim();
    }
    
    // Fill city
    cityInput.value = addr.city || addr.town || addr.village || addr.municipality || addr.county || '';
    cityInput.removeAttribute('readonly');
    
    // Fill postcode
    postcodeInput.value = addr.postcode || '';
    postcodeInput.removeAttribute('readonly');
    
    // Fill state with mapping
    let detectedState = addr.state || '';
    const stateMapping = {
        "Penang": "Pulau Pinang", "Pulau Pinang": "Pulau Pinang",
        "Malacca": "Melaka", "Melaka": "Melaka",
        "Johor": "Johor", "Kedah": "Kedah", "Kelantan": "Kelantan",
        "Negeri Sembilan": "Negeri Sembilan", "Pahang": "Pahang",
        "Perak": "Perak", "Perlis": "Perlis", "Sabah": "Sabah",
        "Sarawak": "Sarawak", "Selangor": "Selangor", "Terengganu": "Terengganu",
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
    
    for (let i = 0; i < stateSelect.options.length; i++) {
        if (stateSelect.options[i].value === mappedState || 
            (mappedState && stateSelect.options[i].value.includes(mappedState))) {
            stateSelect.selectedIndex = i;
            const stateHidden = document.getElementById('state_hidden');
            if (stateHidden) {
                stateHidden.value = stateSelect.options[i].value;
            }
            break;
        }
    }
    
    // Mark as verified
    addressVerified.value = '1';
    if (addressHint) addressHint.style.display = 'none';
    
    // Hide results
    resultsDiv.style.display = 'none';
}

// ===================================
// INITIALIZE ON PAGE LOAD
// ===================================

document.addEventListener('DOMContentLoaded', function() {
    // Initialize profile page features
    initModalEventListeners();
    initGeolocation();
    checkAndOpenModals();
    
    // Initialize setup page features (if elements exist)
    initSetupPage();
    
    // Initialize registration page features (if elements exist)
    initDragAndDrop();
    initRegistrationAddressAutocomplete();
    
    // Initialize address form page features (if elements exist)
    initAddressForm();
});